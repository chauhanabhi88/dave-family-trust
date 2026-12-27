<?php

namespace Modules\Donation\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;
use Modules\Donation\Database\Factories\DonationFactory;
use Modules\User\Models\User;

/**
 * A financial record: it is never deleted, and after verification the facts on the receipt
 * cannot change.
 */
class Donation extends Model
{
    use HasFactory;

    protected $table = 'donation';

    protected $fillable = [
        'uuid', 'reference', 'donor_name', 'donor_email', 'donor_phone', 'donor_address', 'customer_id',
        'amount', 'amount_corrected_from', 'currency', 'payment_method', 'upi_reference', 'upi_reference_normalized',
        'payment_date', 'screenshot_path', 'screenshot_hash', 'donor_message', 'consent_show_name',
        'consent_show_amount', 'donor_photo_path', 'status', 'verified_at', 'verified_by', 'rejected_at',
        'rejected_by', 'rejection_reason', 'admin_note', 'receipt_no', 'receipt_file', 'receipt_emailed_at',
        'receipt_email_count', 'refunded_at', 'refunded_by', 'refund_note', 'ip_address', 'user_agent',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'amount' => 'decimal:2',
        'amount_corrected_from' => 'decimal:2',
        'payment_method' => 'integer',
        'payment_date' => 'date',
        'consent_show_name' => 'integer',
        'consent_show_amount' => 'integer',
        'status' => 'integer',
        'verified_at' => 'datetime',
        'rejected_at' => 'datetime',
        'receipt_emailed_at' => 'datetime',
        'receipt_email_count' => 'integer',
        'refunded_at' => 'datetime',
    ];

    /**
     * Columns that are frozen once a donation is verified or refunded.
     *
     * @var list<string>
     */
    protected const LOCKED = [
        'uuid', 'reference', 'amount', 'upi_reference', 'upi_reference_normalized', 'payment_date', 'receipt_no',
        'consent_show_name', 'consent_show_amount', 'donor_message', 'screenshot_path', 'screenshot_hash', 'donor_photo_path',
    ];

    protected static function booted(): void
    {
        static::updating(function (Donation $donation) {
            $locked = [config('donation.status.verified'), config('donation.status.refunded')];

            if (in_array((int) $donation->getOriginal('status'), $locked, true) && $donation->isDirty(self::LOCKED)) {
                throw new LogicException('A verified donation cannot be changed.');
            }
        });

        static::deleting(function () {
            throw new LogicException('Donations are financial records and are never deleted.');
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * @return HasOne<DonorStory, $this>
     */
    public function story(): HasOne
    {
        return $this->hasOne(DonorStory::class, 'donation_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', config('donation.status.pending'));
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('status', config('donation.status.verified'));
    }

    public function scopeBetween(Builder $query, string $from, string $to): Builder
    {
        return $query->whereBetween('payment_date', [$from, $to]);
    }

    public function isPending(): bool
    {
        return $this->status === config('donation.status.pending');
    }

    public function isVerified(): bool
    {
        return $this->status === config('donation.status.verified');
    }

    /**
     * A donor story needs a verified donation and the donor's consent.
     */
    public function canHaveStory(): bool
    {
        return $this->isVerified() && $this->consent_show_name === (int) config('core.yes');
    }

    /**
     * Other donations that look like this one: same mobile, amount and payment date, or the same
     * transaction ID. Rejected ones do not count.
     *
     * @return Builder<Donation>
     */
    public function duplicates(): Builder
    {
        return static::query()
            ->whereKeyNot($this->getKey())
            ->where('status', '!=', config('donation.status.rejected'))
            ->where(function (Builder $query) {
                $query->where(fn (Builder $same) => $same
                    ->where('donor_phone', $this->donor_phone)
                    ->where('amount', $this->amount)
                    ->whereDate('payment_date', $this->payment_date));

                if ($this->upi_reference_normalized) {
                    $query->orWhere('upi_reference_normalized', $this->upi_reference_normalized);
                }
            });
    }

    public static function normalizeReference(?string $reference): ?string
    {
        $normalized = strtoupper((string) preg_replace('/[\s\-]+/', '', (string) $reference));

        return $normalized === '' ? null : $normalized;
    }

    protected function statusKey(): Attribute
    {
        return Attribute::get(fn () => array_search($this->status, config('donation.status'), true) ?: 'pending');
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn () => trans('donation::donation.status.'.$this->status_key));
    }

    protected function paymentMethodLabel(): Attribute
    {
        return Attribute::get(fn () => trans('donation::donation.methods.'.(array_search($this->payment_method, config('donation.payment_methods'), true) ?: 'upi')));
    }

    protected function maskedEmail(): Attribute
    {
        return Attribute::get(function () {
            [$name, $domain] = array_pad(explode('@', (string) $this->donor_email, 2), 2, '');

            return mb_substr($name, 0, 2).str_repeat('*', max(1, mb_strlen($name) - 2)).'@'.$domain;
        });
    }

    protected function firstName(): Attribute
    {
        return Attribute::get(fn () => explode(' ', trim((string) $this->donor_name))[0]);
    }

    protected static function newFactory(): DonationFactory
    {
        return DonationFactory::new();
    }
}
