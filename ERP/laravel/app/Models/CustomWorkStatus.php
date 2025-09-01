<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomWorkStatus extends Model
{
     /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = '0_custom_work_status';


      /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'custom_remark',
        'email_notification',
        'sms_notification',
        'active',
        'updated_by',
        'is_initial',
        'is_completion',
        'color'
    ];

}
