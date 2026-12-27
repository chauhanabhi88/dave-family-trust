<?php

namespace Modules\Member\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Customer\Models\Customer;
use Modules\Member\Database\Factories\MemberProfileFactory;

/**
 * The public side of a member. Only approved data is stored here.
 */
class MemberProfile extends Model
{
    use HasFactory;

    protected $table = 'member_profile';

    protected $fillable = [
        'customer_id', 'slug', 'photo', 'photo_thumb', 'gender', 'date_of_birth',
        'education', 'occupation', 'designation', 'employer_name',
        'business_address', 'business_phone', 'about_me', 'approval_status', 'approved_at',
        'approved_by', 'imported_at', 'family_number', 'gotra', 'marital_status', 'home_address', 'alternate_mobile',
    ];

    protected function casts(): array
    {
        return [
            'gender' => 'integer',
            'family_number' => 'integer',
            'marital_status' => 'integer',
            'date_of_birth' => 'date',
            'approval_status' => 'integer',
            'approved_at' => 'datetime',
            'imported_at' => 'datetime',
        ];
    }

    /**
     * URL slug from the member's name, with a random tail so names can repeat.
     */
    public static function makeSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'member';

        do {
            $slug = Str::limit($base, 180, '').'-'.Str::lower(Str::random(4));
        } while (static::where('slug', $slug)->exists());

        return $slug;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function family(): HasMany
    {
        return $this->hasMany(MemberFamily::class)->orderBy('sort_order')->orderBy('id');
    }

    public function changeRequests(): HasMany
    {
        return $this->hasMany(MemberChangeRequest::class);
    }

    public function pendingRequest(): ?MemberChangeRequest
    {
        return $this->changeRequests()->pending()->latest('id')->first();
    }

    /**
     * Members who appear on the public website: account enabled and not deleted, and the
     * registration approved.
     */
    public function scopeListed(Builder $query): Builder
    {
        return $query
            ->where($this->getTable().'.approval_status', config('member.approval_status.approved'))
            ->whereNotNull($this->getTable().'.approved_at')
            ->whereHas('customer', fn (Builder $customer) => $customer->where('status', config('core.enabled')));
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

    protected static function newFactory(): MemberProfileFactory
    {
        return MemberProfileFactory::new();
    }
}
