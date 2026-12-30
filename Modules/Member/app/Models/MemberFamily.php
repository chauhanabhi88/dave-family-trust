<?php

namespace Modules\Member\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Modules\Member\Database\Factories\MemberFamilyFactory;

class MemberFamily extends Model
{
    use HasFactory;

    protected $table = 'member_family';

    protected $fillable = [
        'member_profile_id', 'name', 'relationship', 'date_of_birth', 'photo', 'photo_thumb', 'sort_order',
        'marital_status', 'education', 'occupation',
    ];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date', 'sort_order' => 'integer', 'marital_status' => 'integer'];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(MemberProfile::class, 'member_profile_id');
    }

    public static function relationshipLabelFor(?string $code): string
    {
        return $code ? trans('member::member.relationships.'.$code) : '';
    }

    /**
     * @return array<string, string> code => label
     */
    public static function relationshipOptions(): array
    {
        return collect(config('member.relationships'))
            ->mapWithKeys(fn (string $code) => [$code => self::relationshipLabelFor($code)])
            ->all();
    }

    public static function maritalStatusLabelFor(int|string|null $key): string
    {
        return $key ? trans('member::member.marital_statuses.'.config('member.marital_statuses.'.$key)) : '';
    }

    /**
     * @return array<int, string> key => label
     */
    public static function maritalStatusOptions(): array
    {
        return collect(config('member.marital_statuses'))
            ->map(fn (string $code) => trans('member::member.marital_statuses.'.$code))
            ->all();
    }

    protected function relationshipLabel(): Attribute
    {
        return Attribute::get(fn () => self::relationshipLabelFor($this->relationship));
    }

    protected function age(): Attribute
    {
        return Attribute::get(fn () => $this->date_of_birth?->age);
    }

    protected function photoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->photo ? Storage::disk('public')->url($this->photo) : null);
    }

    protected function thumbUrl(): Attribute
    {
        return Attribute::get(fn () => $this->photo_thumb ? Storage::disk('public')->url($this->photo_thumb) : $this->photo_url);
    }

    protected static function newFactory(): MemberFamilyFactory
    {
        return MemberFamilyFactory::new();
    }
}
