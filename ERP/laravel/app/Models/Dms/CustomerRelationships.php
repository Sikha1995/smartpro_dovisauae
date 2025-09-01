<?php

namespace App\Models\Dms;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use App\Traits\CachesSyntheticAttributes;
use App\Traits\Notifiable;
use Staudenmeir\LaravelCte\Query\Builder;
use Str;
class CustomerRelationships extends Model
{

    use CachesSyntheticAttributes,Notifiable;
     /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = '0_customer_relationships';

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
     * List all relationships
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public static function getRelationships($id='',$type='',$relation_id=''){
        $builder = DB::table('0_customer_relationships as cr')->select('cr.id','cr.name','cr.entity_data',
                            'docs.file','ct.field_attributes','docs.reference','dt.name as document_name','docs.issued_on','docs.expires_on','ct.parent','cr.relation_id','cr.inactive',
                            'cr.allowed_categories')
                   ->leftJoin('0_customer_relationship_types as ct','ct.id','cr.type')
                   ->leftJoin('0_document_types_relation_types as dtrt','dtrt.relation_type','ct.id')
                   ->leftJoin('0_dms_document_types as dt','dt.id','dtrt.document_type')
                   ->leftJoin('0_dms_documents as docs','docs.doc_type','dt.id')                   
                   ->groupBy('cr.id')
                   ->orderBy('cr.id','DESC');
                   if($id)
                    $builder->where('cr.id', $id);
                   if($type)
                     $builder->where('type',$type);
                   if($relation_id)
                   $builder->where('cr.relation_id',$relation_id);

        return $builder;


    }

         /**
     * Indicates if the Relation id is already been used
     *
     * @return bool
     */
    public function getIsUsedAttribute()
    {
        return $this->getOrComputeAttribute('is_used', function() {
            return CustomerRelationships::whereRelationId($this->id)->exists();
        });
    }


    public static function getRelationshipHierarchy($relation_ids=[],$inputs = []){        

        $query = new Builder(DB::connection());     
        $relation_ids = (!is_null($relation_ids) && $relation_ids !== '') 
        ? (is_array($relation_ids) ? $relation_ids : [$relation_ids]) 
        : null;
        $members = (clone $query)
            ->from('hierarchy as h')
            ->join('0_customer_relationships as c', 'c.relation_id', 'h.id')
            ->leftJoin('0_customer_relationship_types as t', 't.id', 'c.type')
            ->select(
                'c.id as id',
                'c.name as name',
                'c.reference',
                'c.relation_id as relation_id',
                'c.type as type',
                't.name as type_name',
                'c.entity_data',
                't.field_attributes',
                'c.inactive',
            );

        $hierarchy = (clone $query)
            ->from('0_customer_relationships as r')
            ->leftJoin('0_customer_relationship_types as t', 't.id', 'r.type')
            ->select(
                'r.id as id',
                'r.name as name',
                'r.reference',
                'r.relation_id as relation_id',
                'r.type as type',
                't.name as type_name',
                'r.entity_data',
                't.field_attributes',
                'r.inactive',
            )
//            ->where('r.relation_id', '0')
            ->when(!empty($relation_ids), function ($query) use ($relation_ids) {
                $query->whereIn('r.id', $relation_ids);
            })
            ->unionAll($members);

        $final = (clone $query)
            ->from('hierarchy')
            ->withRecursiveExpression('hierarchy', $hierarchy)
            ->select(
                'id',
                'name',
                'reference',
                'relation_id',
                'type',
                'type_name',
                'entity_data',
                'field_attributes',
                'inactive'
            )
            // Filter by document reference
            ->when(isset($inputs['name']), function ($query) use ($inputs) {
                $search = '%' . strtolower($inputs['name']) . '%';
            
                $query->where(function ($q) use ($search) {
                    $q->whereRaw('LOWER(name) LIKE ?', [$search]);                     
                });
            })
            // Filter by active/inactive
            ->when(isset($inputs['status']), function ($query) use ($inputs) {
                $query->where('inactive', $inputs['status']);
            });

            foreach ($inputs as $key => $value) {
                if (Str::startsWith($key, 'rel_')) {
                    $type_id = Str::after($key, 'rel_');
                    $final->where(function ($query) use ($value, $type_id) {
                        $query->whereIn('hierarchy.relation_id', function ($sub1) use ($value, $type_id) {
                            $sub1->select('id')
                                ->from('0_customer_relationships')
                                ->where('id', $value)
                                ->where('type', $type_id);
                        })->orWhereIn('hierarchy.relation_id', function ($sub2) use ($value, $type_id) {
                            $sub2->select('child.id')
                                ->from('0_customer_relationships as child')
                                ->join('0_customer_relationships as parent', 'child.relation_id', '=', 'parent.id')
                                ->where('parent.id', $value)
                                ->where('parent.type', $type_id);
                        });
                    });
                }
            }
    
            // Move the "type" filter here
            $final->when(isset($inputs['type']), function ($query) use ($inputs) {
                $query->where('hierarchy.type', $inputs['type']);
            });
            if (isset($inputs['search']) && !empty($inputs['search'])) {
            $searchTerm = '%' . strtolower($inputs['search']) . '%';
            $final->where(function ($query) use ($searchTerm) {
                $query->whereRaw('LOWER(name) LIKE ?', [$searchTerm])
                    ->orWhereRaw('LOWER(reference) LIKE ?', [$searchTerm])
                    ->orWhereRaw('LOWER(entity_data) LIKE ?', [$searchTerm]);
            });

        }

        return $final->groupBy('id');
    }


    public static function getAllParents($type,$relation_id,$keyword){
        $relationCondition = $relation_id ? "WHERE id = $relation_id" : "";
        $keywordCondition = $keyword ? ($relationCondition ? " AND name LIKE '%$keyword%'" : "WHERE name LIKE '%$keyword%'") : "";
        $typeCondition = $type ? "AND type = $type" : "";
        $query = "WITH RECURSIVE ParentHierarchy AS (
            -- Anchor member: Get the initial record
            SELECT
                id as value,
                name,
                type,
                relation_id,
                inactive
            FROM
                `0_customer_relationships`
            $relationCondition
            $keywordCondition
            UNION ALL
    
            -- Recursive member: Get the parent records
            SELECT
                r.id,
                r.name,
                r.type,
                r.relation_id,
                r.inactive
            FROM
                `0_customer_relationships` r
            INNER JOIN
                ParentHierarchy ph ON r.id = ph.relation_id  -- Join on relation_id to get parents
        )
        SELECT value, name FROM ParentHierarchy WHERE inactive = 0 $typeCondition GROUP BY value";
        $result = DB::select(DB::raw($query));
        return $result;
    }

}

