<?php

namespace App\Models\Dms;

use Illuminate\Database\Eloquent\Model;

class ServiceDocuments extends Model
{
     /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = '0_dms_service_documents';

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
