<?php

namespace App\Models\Dms;

use Illuminate\Database\Eloquent\Model;

class CommissionRequestRedeem extends Model
{
    protected $table = '0_commission_request_redeem';

    protected $fillable = [
        'request_id',
        'trans_date',
        'amount',
        'trans_mode',
        'trans_id',
        'trans_file',
        'comments',
        'created_by',
    ];

    // Enable timestamps
    public $timestamps = true;
}
