<?php

namespace App\Models\Dms;

use Illuminate\Database\Eloquent\Model;

class MasterDatas extends Model
{
     /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = '0_master_datas';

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
