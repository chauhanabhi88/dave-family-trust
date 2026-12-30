<?php

namespace Modules\Member\Services;

use Closure;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Member\Models\MemberChangeRequest;
use Modules\Member\Models\MemberFamily;
use Modules\Member\Models\MemberProfile;

/**
 * The only way member-side edits are saved: they go into the member's single pending change
 * request, and the public data stays as it is until an admin approves.
 */
class ChangeRequestService
{
    /** Minutes within which further edits do not mail the Trust again. */
    private const QUIET_MINUTES = 30;

    public function __construct(
        private ProfileSnapshot $snapshot,
        private MemberPhotos $photos,
        private MemberNotifier $notifier,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated profile fields, dates as Y-m-d
     */
    public function stageProfile(MemberProfile $profile, array $data, ?UploadedFile $photo = null, bool $removePhoto = false): ?MemberChangeRequest
    {
        return $this->stage($profile, function (array $payload, MemberProfile $profile, MemberChangeRequest $request, array &$discard) use ($data, $photo, $removePhoto) {
            foreach (ProfileSnapshot::CUSTOMER_FIELDS as $field) {
                if (array_key_exists($field, $data)) {
                    $payload['customer'][$field] = $data[$field];
                }
            }
            foreach (ProfileSnapshot::PROFILE_FIELDS as $field) {
                if (array_key_exists($field, $data)) {
                    $payload['profile'][$field] = $data[$field];
                }
            }

            if ($photo || $removePhoto) {
                $this->collectFiles($payload['profile']['photo'] ?? null, $discard);
                $payload['profile']['photo'] = $photo ? $this->photos->store($photo, $request->pendingFolder()) : 'remove';
            }

            return $payload;
        });
    }

    /**
     * Add a family member (`$key` null) or edit one, live or still waiting.
     *
     * @param  array<string, mixed>  $data  ProfileSnapshot::FAMILY_FIELDS, date of birth as Y-m-d
     */
    public function stageFamily(MemberProfile $profile, ?string $key, array $data, ?UploadedFile $photo = null, bool $removePhoto = false): ?MemberChangeRequest
    {
        return $this->stage($profile, function (array $payload, MemberProfile $profile, MemberChangeRequest $request, array &$discard) use ($key, $data, $photo, $removePhoto) {
            $index = $key === null ? null : $this->entryIndex($payload, $key);

            if ($key === null) {
                $entry = ['key' => 'n'.Str::lower(Str::random(8)), 'id' => null, '_action' => 'create'];
            } elseif ($index !== null) {
                $entry = $payload['family'][$index];
                $entry['_action'] = $entry['_action'] === 'create' ? 'create' : 'update';
            } else {
                $entry = ['key' => $key, 'id' => $this->liveMember($profile, $key)->id, '_action' => 'update'];
            }

            $entry['name'] = strip_tags((string) $data['name']);
            $entry['relationship'] = $data['relationship'];
            $entry['date_of_birth'] = $data['date_of_birth'] ?? null;
            foreach (ProfileSnapshot::FAMILY_OPTIONAL_FIELDS as $field) {
                if (array_key_exists($field, $data)) {
                    $entry[$field] = is_string($data[$field]) ? strip_tags($data[$field]) : $data[$field];
                }
            }

            if ($photo || $removePhoto) {
                $this->collectFiles($entry['photo'] ?? null, $discard);
                $entry['photo'] = $photo ? $this->photos->store($photo, $request->pendingFolder(), family: true) : 'remove';
            }

            if ($index === null) {
                $payload['family'][] = $entry;
            } else {
                $payload['family'][$index] = $entry;
            }

            return $payload;
        });
    }

    /**
     * Ask for a family member to be removed. A member that was only waiting to be added is
     * simply taken out of the request.
     */
    public function removeFamily(MemberProfile $profile, string $key): ?MemberChangeRequest
    {
        return $this->stage($profile, function (array $payload, MemberProfile $profile, MemberChangeRequest $request, array &$discard) use ($key) {
            $index = $this->entryIndex($payload, $key);

            if ($index !== null) {
                $entry = $payload['family'][$index];
                $this->collectFiles($entry['photo'] ?? null, $discard);
                array_splice($payload['family'], $index, 1);

                if ($entry['_action'] === 'create') {
                    return $payload;
                }
            }

            $member = $this->liveMember($profile, $key);
            $payload['family'][] = [
                'key' => $key, 'id' => $member->id, '_action' => 'delete',
                'name' => $member->name, 'relationship' => $member->relationship,
            ];

            return $payload;
        });
    }

    /**
     * Drop pending update requests because an admin edited the member directly. A registration
     * waiting for approval is never dropped this way.
     */
    public function supersede(MemberProfile $profile): void
    {
        $requests = $profile->changeRequests()->pending()->where('type', config('member.change_request.type.update'))->get();

        foreach ($requests as $request) {
            $request->update(['status' => config('member.change_request.status.superseded'), 'reviewed_at' => now()]);
            $this->photos->deleteFolder($request->pendingFolder());
        }
    }

    /**
     * @param  Closure  $change  receives the payload, locked profile, request and discard list; returns the new payload
     */
    private function stage(MemberProfile $profile, Closure $change): ?MemberChangeRequest
    {
        $discard = [];
        $notify = false;
        $cancelledFolder = null;

        $request = DB::transaction(function () use ($profile, $change, &$discard, &$notify, &$cancelledFolder) {
            // The profile row is the lock that keeps a member to one pending request.
            $profile = MemberProfile::query()->lockForUpdate()->findOrFail($profile->id);
            $request = $profile->changeRequests()->pending()->lockForUpdate()->latest('id')->first();
            $previous = $request?->submitted_at;

            $request ??= $profile->changeRequests()->create([
                'type' => config('member.change_request.type.'.($profile->approved_at ? 'update' : 'registration')),
                'payload' => [],
                'changed_fields' => [],
                'status' => config('member.change_request.status.pending'),
                'submitted_at' => now(),
            ]);

            $payload = $change($request->payload ?? [], $profile, $request, $discard);
            $payload = $this->snapshot->normalize($profile, $payload, $discard);
            $fields = $this->snapshot->changedFields($payload);

            // Everything was put back the way it is live: there is nothing to review.
            if ($fields === [] && ! $request->isRegistration()) {
                $cancelledFolder = $request->pendingFolder();
                $request->delete();

                return null;
            }

            $request->update(['payload' => $payload, 'changed_fields' => $fields, 'submitted_at' => now()]);
            $notify = ! $request->isRegistration() && ($previous === null || $previous->lt(now()->subMinutes(self::QUIET_MINUTES)));

            return $request;
        });

        $this->photos->delete(...$discard);
        if ($cancelledFolder) {
            $this->photos->deleteFolder($cancelledFolder);
        }
        if ($notify) {
            $this->notifier->changesSubmitted($request);
        }

        return $request;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function entryIndex(array $payload, string $key): ?int
    {
        $index = array_search($key, array_column($payload['family'] ?? [], 'key'), true);

        return $index === false ? null : $index;
    }

    /**
     * The key of a saved family member is `m{id}`, and it must belong to this profile.
     */
    private function liveMember(MemberProfile $profile, string $key): MemberFamily
    {
        if (! preg_match('/^m(\d+)$/', $key, $match)) {
            throw (new ModelNotFoundException)->setModel(MemberFamily::class);
        }

        return $profile->family()->findOrFail((int) $match[1]);
    }

    /**
     * @param  list<string>  $discard
     */
    private function collectFiles(mixed $photo, array &$discard): void
    {
        if (is_array($photo)) {
            array_push($discard, $photo['path'], $photo['thumb']);
        }
    }
}
