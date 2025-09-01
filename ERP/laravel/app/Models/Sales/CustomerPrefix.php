<?php

namespace App\Models\Sales;

use Illuminate\Database\Eloquent\Model;

class CustomerPrefix extends Model
{
    protected $table = '0_debtors_master_prefix';
    protected $fillable = ['prefix', 'value'];
}
