<?php

namespace Modules\Donation\Models;

use Illuminate\Database\Eloquent\Model;

class DonationReceiptSequence extends Model
{
    protected $table = 'donation_receipt_sequence';

    protected $primaryKey = 'financial_year';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['financial_year', 'last_number'];

    protected $casts = ['last_number' => 'integer'];
}
