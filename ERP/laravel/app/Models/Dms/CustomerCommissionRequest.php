<?php

namespace App\Models\Dms;

use Illuminate\Database\Eloquent\Model;

class CustomerCommissionRequest extends Model
{
    protected $table = '0_customer_commission_request';
    protected $fillable = [
        'relation_id',
        'debtor_master_id',
        'commission',
        'created_by',
        'reference',
    ];
    const CUSTOMER_COMMISSION_REQUEST = 100;
}
