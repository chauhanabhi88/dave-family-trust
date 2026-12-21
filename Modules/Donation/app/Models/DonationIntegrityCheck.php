<?php

namespace Modules\Donation\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Log of the payment-details checks. Values are stored masked.
 */
class DonationIntegrityCheck extends Model
{
    public const OK = 1;

    public const WARNING = 2;

    public const MISMATCH = 3;

    protected $table = 'donation_integrity_check';

    public $timestamps = false;

    protected $fillable = ['checked_at', 'trigger', 'result', 'fingerprint', 'details', 'alerted_at'];

    protected $casts = [
        'checked_at' => 'datetime',
        'result' => 'integer',
        'details' => 'array',
        'alerted_at' => 'datetime',
    ];

    /**
     * The latest check, when it found a mismatch. Shown as a banner on the donation screens.
     */
    public static function currentMismatch(): ?self
    {
        $latest = self::query()->latest('id')->first();

        return $latest && (int) $latest->result === self::MISMATCH ? $latest : null;
    }
}
