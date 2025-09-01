<?php

namespace App\Models\Dms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Traits\CachesSyntheticAttributes;

class CustomerRelationshipType extends Model
{
    use CachesSyntheticAttributes;
     /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = '0_customer_relationship_types';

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
     public $timestamps = true;

     /**
     * Scopes this query with status active
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query)
    {
        return $query->where('inactive', 0);
    }

     /**
     * common function for getting relationship types
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    protected static function relationshipTypes($parent_id=''){ 
        $parentCondition = $parent_id ? "WHERE id = $parent_id" : "";    
        $query = "
                WITH RECURSIVE Hierarchy AS (
                    SELECT
                        id,
                        name,
                        parent,
                        CAST(name AS CHAR(255)) AS path
                    FROM
                        `0_customer_relationship_types`
                    WHERE
                        parent = 0 
    
                    UNION ALL
                
                    SELECT
                        c.id,
                        c.name,
                        c.parent,
                        CONCAT(h.path, '-', c.name) AS path
                    FROM
                        `0_customer_relationship_types` c
                    INNER JOIN
                        Hierarchy h
                    ON
                        c.parent = h.id
                )
            
                SELECT
                    id,
                    path
                FROM
                    Hierarchy
                $parentCondition    
                ORDER BY
                    path;
                ";

        $results = DB::select(DB::raw($query));
        return $results;
    }

      /**
     * Scopes this query with all relationships active
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */

     public static function getAllRelationshipTypes()
     {
        $query = DB::table('0_customer_relationship_types as type')->select('type.name', DB::raw('COUNT(rl.id) as type_count'))
                ->leftJoin('0_customer_relationships as rl','rl.type','type.id')
                ->where('type.inactive','0')->where('type.parent',0)->groupBy('type.name')->get();
        return $query;

     }
     
     /**
     * Indicates if the Relation type is already been used
     *
     * @return bool
     */
    public function getIsUsedAttribute()
    {
        return $this->getOrComputeAttribute('is_used', function() {
            return CustomerRelationships::whereType($this->id)->exists();
        });
    }
    
    protected static function getRelationshipTypesHierarchy($parentType){
        $parentCondition = $parentType ? "WHERE id != $parentType" : "";    
        $query = "
                WITH RECURSIVE Hierarchy AS (
                        SELECT
                            id,
                            name,
                            parent
                        FROM
                            `0_customer_relationship_types`
                        WHERE
                            id = ".$parentType."  

                        UNION ALL

                        SELECT
                            c.id,
                            c.name,
                            c.parent
                        FROM
                            `0_customer_relationship_types` c
                        INNER JOIN
                            Hierarchy h
                        ON
                            c.parent = h.id
                    )

                    SELECT
                        id,
                        name
                    FROM
                        Hierarchy
                        $parentCondition
                ";

        $results = DB::select(DB::raw($query));
        return $results;
    }

}
