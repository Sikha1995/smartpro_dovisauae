<?php

namespace App\Models\Dms;

use Illuminate\Database\Eloquent\Model;

class DocumentTypesRelationTypes extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = '0_document_types_relation_types';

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
    
    public function documentRelationType()
    {
        return $this->belongsTo(CustomerRelationshipType::class, 'relation_type');
    }
}
