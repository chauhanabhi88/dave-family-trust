<?php

namespace Modules\Member\Services;

use Carbon\Carbon;
use Modules\Member\Models\MemberChangeRequest;
use Modules\Member\Models\MemberFamily;
use Modules\Member\Models\MemberProfile;

/**
 * Compares the live data of a member with what is waiting for approval.
 */
class ProfileSnapshot
{
    public const CUSTOMER_FIELDS = ['first_name', 'middle_name', 'last_name', 'contact_number'];

    public const PROFILE_FIELDS = [
        'gender', 'date_of_birth', 'marital_status', 'gotra', 'home_address', 'alternate_mobile',
        'education', 'occupation', 'designation', 'employer_name',
        'business_address', 'business_phone', 'about_me',
    ];

    /** A pending entry without one of these keys leaves the live value alone. */
    public const FAMILY_OPTIONAL_FIELDS = ['marital_status', 'education', 'occupation'];

    public const FAMILY_FIELDS = ['name', 'relationship', 'date_of_birth', ...self::FAMILY_OPTIONAL_FIELDS];

    public function __construct(private MemberPhotos $photos) {}

    /**
     * @return array<string, mixed> every editable field as a plain value, dates as Y-m-d
     */
    public function live(MemberProfile $profile): array
    {
        $values = [];
        foreach (self::CUSTOMER_FIELDS as $field) {
            $values[$field] = $profile->customer?->{$field};
        }
        foreach (self::PROFILE_FIELDS as $field) {
            $value = $profile->{$field};
            $values[$field] = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value;
        }

        return $values;
    }

    /**
     * Live values overlaid with the pending changes: what the member sees in their own forms.
     *
     * @return array<string, mixed>
     */
    public function proposed(MemberProfile $profile, ?MemberChangeRequest $request): array
    {
        $payload = $request?->payload ?? [];
        $values = array_merge($this->live($profile), $payload['customer'] ?? [], $payload['profile'] ?? []);
        unset($values['photo']);

        return $values;
    }

    public function proposedPhotoUrl(MemberProfile $profile, ?MemberChangeRequest $request): ?string
    {
        $photo = $request?->payload['profile']['photo'] ?? null;

        if (is_array($photo)) {
            return $this->photos->url($photo['path']);
        }

        return $photo === 'remove' ? null : $profile->photo_url;
    }

    /**
     * The family as it would look after approval. A removal stays in the list, marked.
     *
     * @return list<array<string, mixed>>
     */
    public function proposedFamily(MemberProfile $profile, ?MemberChangeRequest $request): array
    {
        $changes = collect($request?->payload['family'] ?? [])->keyBy('key');
        $rows = [];

        foreach ($profile->family as $member) {
            $change = $changes->get('m'.$member->id);
            $live = [
                'name' => $member->name,
                'relationship' => $member->relationship,
                'date_of_birth' => $member->date_of_birth?->format('Y-m-d'),
                'marital_status' => $member->marital_status,
                'education' => $member->education,
                'occupation' => $member->occupation,
            ];
            $row = $this->familyRow('m'.$member->id, $member->id, $live, $member->thumb_url);

            if ($change && $change['_action'] === 'delete') {
                $row['pending'] = 'removal';
            } elseif ($change) {
                $row = $this->familyRow('m'.$member->id, $member->id, $change + array_intersect_key($live, array_flip(self::FAMILY_OPTIONAL_FIELDS)), $this->familyPhotoUrl($change, $member));
                $row['pending'] = 'changed';
            }

            $rows[] = $row;
        }

        foreach ($changes->where('_action', 'create') as $change) {
            $row = $this->familyRow($change['key'], null, $change, $this->familyPhotoUrl($change, null));
            $row['pending'] = 'new';
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Drop everything that no longer differs from the live data. Files referred to only by a
     * dropped entry are added to `$discard`.
     *
     * @param  array<string, mixed>  $payload
     * @param  list<string>  $discard
     * @return array<string, mixed>
     */
    public function normalize(MemberProfile $profile, array $payload, array &$discard): array
    {
        $live = $this->live($profile);

        foreach (['customer', 'profile'] as $section) {
            foreach ($payload[$section] ?? [] as $field => $value) {
                $same = $field === 'photo'
                    ? $value === 'remove' && ! $profile->photo
                    : $this->same($value, $live[$field] ?? null);

                if ($same) {
                    unset($payload[$section][$field]);
                }
            }
            if (empty($payload[$section])) {
                unset($payload[$section]);
            }
        }

        $members = $profile->family->keyBy('id');
        $family = [];
        foreach ($payload['family'] ?? [] as $entry) {
            if ($entry['_action'] !== 'create') {
                $member = $members->get($entry['id']);
                // Removed by an admin in the meantime: nothing left to change.
                if (! $member) {
                    if (is_array($entry['photo'] ?? null)) {
                        array_push($discard, $entry['photo']['path'], $entry['photo']['thumb']);
                    }

                    continue;
                }
                if ($entry['_action'] === 'update' && $this->familyUnchanged($entry, $member)) {
                    continue;
                }
            }
            $family[] = $entry;
        }

        if ($family === []) {
            unset($payload['family']);
        } else {
            $payload['family'] = $family;
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<string>
     */
    public function changedFields(array $payload): array
    {
        $fields = array_merge(array_keys($payload['customer'] ?? []), array_keys($payload['profile'] ?? []));

        if (! empty($payload['family'])) {
            $fields[] = 'family';
        }

        return $fields;
    }

    /**
     * Current against proposed, for the admin review screen.
     *
     * @return list<array{field: string, label: string, current: string, proposed: string, changed: bool}>
     */
    public function diff(MemberProfile $profile, MemberChangeRequest $request): array
    {
        $live = $this->live($profile);
        $proposed = $this->proposed($profile, $request);
        $changed = $request->changed_fields ?? [];
        $rows = [];

        foreach (array_merge(self::CUSTOMER_FIELDS, self::PROFILE_FIELDS) as $field) {
            $isChanged = in_array($field, $changed, true);
            $rows[] = [
                'field' => $field,
                'label' => trans('member::member.labels.'.$field),
                'current' => $this->display($field, $live[$field]),
                // A field the member did not touch keeps whatever is live now.
                'proposed' => $this->display($field, $isChanged ? $proposed[$field] : $live[$field]),
                'changed' => $isChanged,
            ];
        }

        return $rows;
    }

    /**
     * Human readable value of one profile field.
     */
    public function display(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return match ($field) {
            'gender' => trans('member::member.genders.'.config('member.genders.'.$value)),
            'date_of_birth' => Carbon::parse($value)->format('d-m-Y'),
            'marital_status' => MemberFamily::maritalStatusLabelFor($value),
            default => (string) $value,
        };
    }

    private function same(mixed $a, mixed $b): bool
    {
        return (string) ($a ?? '') === (string) ($b ?? '');
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    private function familyUnchanged(array $entry, MemberFamily $member): bool
    {
        $photo = $entry['photo'] ?? null;
        if (is_array($photo) || ($photo === 'remove' && $member->photo)) {
            return false;
        }

        foreach (self::FAMILY_OPTIONAL_FIELDS as $field) {
            if (array_key_exists($field, $entry) && ! $this->same($entry[$field], $member->{$field})) {
                return false;
            }
        }

        return $this->same($entry['name'], $member->name)
            && $this->same($entry['relationship'], $member->relationship)
            && $this->same($entry['date_of_birth'], $member->date_of_birth?->format('Y-m-d'));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function familyRow(string $key, ?int $id, array $data, ?string $photoUrl): array
    {
        $birth = $data['date_of_birth'] ?? null;
        $birth = $birth ? Carbon::parse($birth) : null;

        return [
            'key' => $key,
            'id' => $id,
            'name' => (string) ($data['name'] ?? ''),
            'relationship' => (string) ($data['relationship'] ?? ''),
            'date_of_birth' => $birth?->format('Y-m-d'),
            'age' => $birth?->age,
            'marital_status' => $data['marital_status'] ?? null,
            'education' => $data['education'] ?? null,
            'occupation' => $data['occupation'] ?? null,
            'photo_url' => $photoUrl,
            'pending' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $change
     */
    private function familyPhotoUrl(array $change, ?MemberFamily $member): ?string
    {
        $photo = $change['photo'] ?? null;

        if (is_array($photo)) {
            return $this->photos->url($photo['thumb']);
        }

        return $photo === 'remove' ? null : $member?->thumb_url;
    }
}
