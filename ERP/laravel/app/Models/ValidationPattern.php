<?php

namespace App\Models;

use App\Models\Inventory\StockCategory;
use App\Traits\CachesSyntheticAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ValidationPattern extends Model
{
    use CachesSyntheticAttributes;
    
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = '0_validation_patterns';

    /**
     * The attributes that are guarded from mass assigning.
     *
     * @var array
     */
    protected $guarded = [];

    /**
     * Indicates if the department is already been used
     *
     * @return bool
     */
    public function getIsUsedAttribute()
    {
        return $this->getOrComputeAttribute('is_used', function() {
            return  data_get(
                DB::selectOne(
                    'select '.$this->isUsedQuery(quote($this->id)).' as is_used'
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
        return "(" ."exists(select 1 from `0_stock_category` used where used.application_id_pattern_id = {$onClause} or used.transaction_id_pattern_id = {$onClause} limit 1)". ")";
    }
}