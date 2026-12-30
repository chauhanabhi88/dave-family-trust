<?php

namespace Modules\Member\Imports;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Member\Models\MemberFamily;
use Modules\Member\Models\MemberProfile;
use Modules\Member\Services\ProfileSnapshot;
use Modules\Member\Support\ProfileRules;

/**
 * Finds the member an import row is about and works out what the file would change.
 *
 * A row is matched by email address; failing that by the export's `id` with the same name, or by
 * name and mobile number. A blank cell never clears a saved value, and nothing is ever removed.
 */
class ExistingMembers
{
    /** @var Collection<int, MemberProfile> keyed by id */
    private Collection $profiles;

    /** @var Collection<string, MemberProfile> */
    private Collection $byEmail;

    /** @var Collection<string, Collection<int, MemberProfile>> */
    private Collection $byNameAndMobile;

    /** @var array<int, true> */
    private array $matched = [];

    public function __construct(private ProfileSnapshot $snapshot)
    {
        $this->profiles = MemberProfile::query()->with(['customer', 'family'])->withExists([
            'changeRequests as has_pending_changes' => fn ($query) => $query->pending(),
        ])->get()
            // A deleted account is never matched, so the import cannot revive or edit it.
            ->filter(fn (MemberProfile $profile) => $profile->customer !== null)
            ->keyBy('id');

        $this->byEmail = $this->profiles->keyBy(fn (MemberProfile $profile) => mb_strtolower($profile->customer->email));
        $this->byNameAndMobile = $this->profiles
            ->filter(fn (MemberProfile $profile) => (string) $profile->customer->contact_number !== '')
            ->groupBy(fn (MemberProfile $profile) => $this->nameAndMobile(
                $profile->customer->first_name,
                $profile->customer->last_name,
                $profile->customer->contact_number,
            ));
    }

    /**
     * @param  array<string, mixed>  $data  a normalised, valid member row
     * @param  list<array<string, mixed>>  $family  normalised relatives of the row
     * @return array{status: string, errors: list<string>, changes: list<string>, update: array<string, mixed>|null}|null null when the row is about nobody we have
     */
    public function match(array $data, string $id, array $family): ?array
    {
        $email = mb_strtolower((string) $data['email']);
        $profile = $email !== '' ? $this->byEmail->get($email) : null;

        if ($profile) {
            // One address shared by two people must not rename the first of them.
            if (! $this->same($profile->customer->first_name, $data['first_name'])
                && ! $this->same($profile->customer->last_name, $data['last_name'])) {
                return $this->skip('other_name', ['name' => $profile->customer->full_name]);
            }
        } else {
            $profile = $this->byId($id, $data);

            if (! $profile) {
                $candidates = $this->byNameAndMobile($data);
                if ($candidates->count() > 1) {
                    return $this->skip('ambiguous');
                }
                $profile = $candidates->first();
            }
            if (! $profile) {
                return null;
            }
            if ($email !== '' && ! $this->hasPlaceholderEmail($profile)) {
                return $this->skip('other_email', ['email' => $profile->customer->email]);
            }
        }

        if (! $profile->approved_at) {
            return $this->skip('awaiting_approval');
        }
        if (isset($this->matched[$profile->id])) {
            return $this->skip('repeated');
        }
        $this->matched[$profile->id] = true;

        return $this->compare($profile, $data, $family);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $family
     * @return array{status: string, errors: list<string>, changes: list<string>, update: array<string, mixed>|null}
     */
    private function compare(MemberProfile $profile, array $data, array $family): array
    {
        $live = $this->snapshot->live($profile) + [
            'family_number' => $profile->family_number,
            'email' => $profile->customer->email,
        ];

        $values = ProfileRules::values($data);
        $values['family_number'] = $data['family_number'];
        // A real address is the member's login and is not replaced; a placeholder one is.
        if ($data['email'] && $this->hasPlaceholderEmail($profile)) {
            $values['email'] = $data['email'];
        }

        $update = ['profile_id' => $profile->id, 'customer' => [], 'profile' => [], 'family' => []];
        $changes = [];

        foreach ($values as $field => $value) {
            if ($value === null || $value === '' || $this->identical($value, $live[$field] ?? null)) {
                continue;
            }
            $section = $field === 'email' || in_array($field, ProfileSnapshot::CUSTOMER_FIELDS, true) ? 'customer' : 'profile';
            $update[$section][$field] = $value;
            $changes[] = $this->describe(trans('member::member.labels.'.$field), $field, $live[$field] ?? null, $value);
        }

        $available = $profile->family->keyBy('id');
        foreach ($family as $relative) {
            $saved = $this->findRelative($available, $relative);

            if (! $saved) {
                $update['family'][] = ['id' => null, 'data' => $relative];
                $changes[] = trans('member::import.family_add', ['name' => $relative['name']]);

                continue;
            }
            $available->forget($saved->id);

            $changed = [];
            foreach (ProfileSnapshot::FAMILY_FIELDS as $field) {
                $value = $relative[$field] ?? null;
                $old = $field === 'date_of_birth' ? $saved->date_of_birth?->format('Y-m-d') : $saved->{$field};

                if ($value === null || $value === '' || $this->identical($value, $old)) {
                    continue;
                }
                $changed[$field] = $value;
                $label = $saved->name.' – '.trans('member::member.labels.'.$field);
                $changes[] = $this->describe($label, $field, $old, $value);
            }
            if ($changed !== []) {
                $update['family'][] = ['id' => $saved->id, 'data' => $changed];
            }
        }

        if ($changes === []) {
            return ['status' => 'unchanged', 'errors' => [], 'changes' => [], 'update' => null];
        }

        return [
            'status' => 'update',
            'errors' => $profile->has_pending_changes ? [trans('member::import.pending_changes')] : [],
            'changes' => $changes,
            'update' => $update,
        ];
    }

    /**
     * By name, then by relationship or date of birth when two relatives share the name.
     *
     * @param  Collection<int, MemberFamily>  $available  not yet claimed by another row
     * @param  array<string, mixed>  $relative
     */
    private function findRelative(Collection $available, array $relative): ?MemberFamily
    {
        $named = $available->filter(fn (MemberFamily $saved) => $this->same($saved->name, $relative['name']));

        if ($named->count() > 1) {
            $related = $named->where('relationship', $relative['relationship']);
            $named = $related->isNotEmpty() ? $related : $named;
        }

        return $named->first(fn (MemberFamily $saved) => $saved->date_of_birth?->format('Y-m-d') === $relative['date_of_birth'])
            ?? $named->first();
    }

    /**
     * The export's `id` column. It counts only with the same name, because another list numbers
     * its rows its own way.
     *
     * @param  array<string, mixed>  $data
     */
    private function byId(string $id, array $data): ?MemberProfile
    {
        $profile = ctype_digit($id) ? $this->profiles->get((int) $id) : null;

        return $profile
            && $this->same($profile->customer->first_name, $data['first_name'])
            && $this->same($profile->customer->last_name, $data['last_name']) ? $profile : null;
    }

    /**
     * Members with this name and mobile who could be the person in the row.
     *
     * @param  array<string, mixed>  $data
     * @return Collection<int, MemberProfile>
     */
    private function byNameAndMobile(array $data): Collection
    {
        if (! $data['contact_number']) {
            return collect();
        }

        $key = $this->nameAndMobile($data['first_name'], $data['last_name'], $data['contact_number']);

        return $this->byNameAndMobile->get($key, collect())->filter(
            fn (MemberProfile $profile) => ($data['email'] === null || $this->hasPlaceholderEmail($profile))
                && (! $data['middle_name'] || ! $profile->customer->middle_name
                    || $this->same($profile->customer->middle_name, $data['middle_name']))
        )->values();
    }

    private function nameAndMobile(string $first, string $last, string $mobile): string
    {
        return $this->key($first).'|'.$this->key($last).'|'.preg_replace('/\D/', '', $mobile);
    }

    private function hasPlaceholderEmail(MemberProfile $profile): bool
    {
        return Str::endsWith($profile->customer->email, config('member.placeholder_email_suffix'));
    }

    private function describe(string $label, string $field, mixed $old, mixed $new): string
    {
        if ($field === 'relationship') {
            [$old, $new] = [MemberFamily::relationshipLabelFor($old), MemberFamily::relationshipLabelFor($new)];
        } else {
            [$old, $new] = [$this->snapshot->display($field, $old), $this->snapshot->display($field, $new)];
        }

        return trans('member::import.change', ['field' => $label, 'old' => $old === '' ? '—' : $old, 'new' => $new]);
    }

    /** Whether two values would be saved alike: line endings and outer spaces do not count. */
    private function identical(mixed $a, mixed $b): bool
    {
        $clean = fn (mixed $value) => trim(str_replace("\r\n", "\n", (string) ($value ?? '')));

        return $clean($a) === $clean($b);
    }

    /** Whether two names mean the same person: case and spacing do not count. */
    private function same(?string $a, ?string $b): bool
    {
        return $this->key($a) === $this->key($b);
    }

    private function key(?string $value): string
    {
        return mb_strtolower(Str::squish((string) $value));
    }

    /**
     * @param  array<string, string>  $replace
     * @return array{status: string, errors: list<string>, changes: list<string>, update: null}
     */
    private function skip(string $reason, array $replace = []): array
    {
        return ['status' => 'skip', 'errors' => [trans('member::import.'.$reason, $replace)], 'changes' => [], 'update' => null];
    }
}
