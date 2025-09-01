<?php

namespace App\Models\Dms;

use Illuminate\Database\Eloquent\Model;

class DataTypes extends Model
{
     /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = '0_data_types';

    /**
     * The attributes that are guarded from mass assigning.
     *
     * @var array
     */
    protected $guarded = [];

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
     public $timestamps = false;

     
}
