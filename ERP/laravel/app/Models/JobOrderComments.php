<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobOrderComments extends Model
{
    protected $table = '0_job_order_comments';

    protected $fillable = [
        'trans_no',
        'type',
        'line_id',
        'comment',
        'file', 
        'active',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'active' => 'boolean',
    ];
}
