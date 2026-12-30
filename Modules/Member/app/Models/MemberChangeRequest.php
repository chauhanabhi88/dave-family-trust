<?php

namespace Modules\Member\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Member\Database\Factories\MemberChangeRequestFactory;
use Modules\User\Models\User;

/**
 * What a member has asked to change. The payload holds only the changes:
 * `{customer: {...}, profile: {..., photo}, family: [{key, id, _action, ...}]}`.
 */
class MemberChangeRequest extends Model
{
    use HasFactory;

    protected $table = 'member_change_request';

    protected $fillable = [
        'member_profile_id', 'type', 'payload', 'changed_fields', 'status', 'submitted_at',
        'reviewed_by', 'reviewed_at', 'admin_note', 'verified_override',
    ];

    protected function casts(): array
    {
        return [
            'type' => 'integer',
            'status' => 'integer',
            'payload' => 'array',
            'changed_fields' => 'array',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(MemberProfile::class, 'member_profile_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where($this->getTable().'.status', config('member.change_request.status.pending'));
    }

    public function isPending(): bool
    {
        return $this->status === config('member.change_request.status.pending');
    }

    public function isRegistration(): bool
    {
        return $this->type === config('member.change_request.type.registration');
    }

    /**
     * What the request touches, in words: "Occupation", "Photo", "Family +2 −1".
     *
     * @return list<string>
     */
    public function changeLabels(): array
    {
        $labels = [];
        foreach ($this->changed_fields ?? [] as $field) {
            if ($field !== 'family') {
                $labels[] = trans('member::member.labels.'.$field);

                continue;
            }

            $counts = array_count_values(array_column($this->payload['family'] ?? [], '_action'));
            $parts = [trans('member::member.labels.family')];
            foreach (['create' => '+', 'update' => '~', 'delete' => '−'] as $action => $sign) {
                if (! empty($counts[$action])) {
                    $parts[] = $sign.$counts[$action];
                }
            }
            $labels[] = implode(' ', $parts);
        }

        return $labels;
    }

    /**
     * Folder on the public disk that holds the photos waiting with this request.
     */
    public function pendingFolder(): string
    {
        return 'member/pending/'.$this->id;
    }

    protected static function newFactory(): MemberChangeRequestFactory
    {
        return MemberChangeRequestFactory::new();
    }
}
