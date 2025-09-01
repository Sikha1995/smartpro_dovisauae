<?php

namespace App\Models\Sales;

use Illuminate\Database\Eloquent\Model;

class LineItemTimer extends Model
{
    protected $table = '0_line_item_timer';

    protected $fillable = [
        'trans_type',
        'trans_id',
        'start_time',
        'end_time',
        'duration',
        'created_by',
        'status'
    ];
}
