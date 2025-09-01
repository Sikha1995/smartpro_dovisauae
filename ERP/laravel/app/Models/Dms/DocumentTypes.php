<?php

namespace App\Models\Dms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Traits\CachesSyntheticAttributes;
class DocumentTypes extends Model
{

    use CachesSyntheticAttributes;
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = '0_dms_document_types';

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

            /**
     * Indicates if the document type is already been used
     *
     * @return bool
     */
    public function getIsUsedAttribute()
    {
        return $this->getOrComputeAttribute('is_used', function() {
            return  data_get(
                DB::selectOne(
                    'select '.static::isUsedQuery('docType.id').' as is_used'
                    . ' from 0_dms_document_types docType'
                    . ' where docType.id = ' . quote($this->id)
                ),
                'is_used'
            );
        });
    }

   /**
     * Returns the conditions for is_used query
     *
     * @param string $onClause
     * @return string
     */
    public static function isUsedQuery($onClause)
    {
        return "("
              . "exists(select 1 from `0_dms_documents` used where used.doc_type = {$onClause})"
            
        .")";
    }

    public function documentTypesRelationTypes()
    {
        return $this->hasMany(DocumentTypesRelationTypes::class, 'document_type', 'id');
    }

}
