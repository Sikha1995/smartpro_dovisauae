<?php

namespace App\Models\Dms;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;

class Documents extends Model
{
     /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = '0_dms_documents';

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
     * The attributes that should be mutated to dates.
     *
     * @var array
     */
    protected $dates = [
        'expires_on',
        'issued_on'
    ];
    protected $casts = [
        'expires_on' => 'date:Y-m-d',
        'issued_on' => 'date:Y-m-d',

    ];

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
     * Scope a query to only include the document types of specified relation.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  mixed  $entity
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOfEntity($query, $relationId) {
        return $query->where([
            ['relation_id','=', $relationId]

        ]);
    }

        /**
     * Scopes this query with the type of document
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $type
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOfType($query, $type) {
        return $query->where('doc_type', $type);
    }

          /**
     * Scopes this query with all expired documents
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $type
     * @return \Illuminate\Database\Eloquent\Builder
     */
     public static function getExpiredDocuments($relation_id='',$is_count=false){
        $builder = DB::table('0_dms_documents as docs')
                ->select('docs.id','docs.issued_on','docs.expires_on','docs.reference',
                        'doc_types.name as document_type_name',
                        'cr.name as entity_name','docs.file','rt.name as entity_type')
                ->leftJoin('0_dms_document_types as doc_types','doc_types.id','docs.doc_type')
                ->leftJoin('0_document_types_relation_types as dt_rt','dt_rt.document_type','doc_types.id')
                ->leftJoin('0_customer_relationship_types as rt','rt.id','dt_rt.relation_type')
                ->leftJoin('0_customer_relationships as cr','cr.id','docs.relation_id')
                ->where(function($query) {
                    $query->where('docs.expires_on', '<', DB::raw('NOW()')); // Expired documents


                })

       ->orderBy('cr.name','asc');

       if($relation_id)
       $builder->where('docs.relation_id',$relation_id);
       if($is_count){
        return $builder->distinct()->count('docs.id');
       }
        return $builder->get();
     }


     public static function nearExpiryDocuments($relation_id='',$is_count=false){
        $builder = DB::table('0_dms_documents as docs')
                ->select('docs.id','docs.issued_on','docs.expires_on','docs.reference',
                        'doc_types.name as document_type_name',
                        'cr.name as entity_name','docs.file','rt.name as entity_type')
                ->leftJoin('0_dms_document_types as doc_types','doc_types.id','docs.doc_type')
                ->leftJoin('0_document_types_relation_types as dt_rt','dt_rt.document_type','doc_types.id')
                ->leftJoin('0_customer_relationship_types as rt','rt.id','dt_rt.relation_type')
                ->leftJoin('0_customer_relationships as cr','cr.id','docs.relation_id')
                ->where(function($query) {
                          $query->where(function($query) {
                              $query->where('docs.expires_on', '>', DB::raw('NOW()'))
                                    ->where('docs.expires_on', '<=', DB::raw('DATE_ADD(NOW(), INTERVAL 30 DAY)')); // Near expiry documents
                          });

                })

        ->groupBy('docs.id')
        ->orderBy('cr.name','asc');

       if($relation_id)
       $builder->where('docs.relation_id',$relation_id);
       if($is_count){
        return $builder->distinct()->count('docs.id');
       }
       return $builder;
     }

public static function getDocumentsWithRelationship($params){
         
        $relationCondition = !empty($params['entity_id']) ? "WHERE r.id = ".intval($params['entity_id']) : ""; 

        $typeCondition = isset($params['relation_type']) ? "AND h.relation_type = ".intval($params['relation_type']) : "";

        $referenceCondition = !empty($params['reference'])
            ? "AND docs.reference LIKE '%" . addslashes($params['reference']) . "%'"
            : "";

        $docTypeCondition = !empty($params['document_type'])
            ? "AND dt.id = " . intval($params['document_type'])
            : "";

        $fromDateCondition = !empty($params['issue_date_from'])
            ? "AND docs.issued_on >= '" . addslashes($params['issue_date_from']) . "'"
            : "";

        $toDateCondition = !empty($params['issue_date_to'])
            ? "AND docs.issued_on <= '" . addslashes($params['issue_date_to']) . "'"
            : "";

        $expireFromDateCondition = !empty($params['expire_date_from'])
            ? "AND docs.expires_on >= '" . addslashes($params['expire_date_from']) . "'"
            : "";

        $expireToDateCondition = !empty($params['expire_date_to'])
            ? "AND docs.expires_on <= '" . addslashes($params['expire_date_to']) . "'"
            : "";

        $nameCondition = !empty($params['search']) 
            ? "AND (dt.name LIKE '%" . addslashes($params['search']) . "%' OR h.entity_name LIKE '%" . addslashes($params['search']) . "%' OR docs.reference LIKE '%" . addslashes($params['search']) . "%')" 
            : "";

        $today = date('Y-m-d');
        
        $statusCondition = '';
        if (!empty($params['status'])) {
            
            switch ($params['status']) {
                case 'expired':
                    $statusCondition = "AND docs.expires_on < '$today'";
                    break;
                case 'expiry':
                    $statusCondition = "AND docs.expires_on >= '$today' AND (
                        CASE 
                            WHEN dt.notify_before_unit = 'day' THEN docs.expires_on < DATE_ADD('$today', INTERVAL dt.notify_before DAY)
                            WHEN dt.notify_before_unit = 'week' THEN docs.expires_on < DATE_ADD('$today', INTERVAL dt.notify_before WEEK)
                            WHEN dt.notify_before_unit = 'month' THEN docs.expires_on < DATE_ADD('$today', INTERVAL dt.notify_before MONTH)
                            ELSE FALSE
                        END
                    )";
                    break;
                case 'active':
                    $statusCondition = "AND (
                        docs.expires_on IS NULL OR (
                            docs.expires_on >= '$today' AND (
                                CASE 
                                    WHEN dt.notify_before_unit = 'day' THEN docs.expires_on >= DATE_ADD('$today', INTERVAL dt.notify_before DAY)
                                    WHEN dt.notify_before_unit = 'week' THEN docs.expires_on >= DATE_ADD('$today', INTERVAL dt.notify_before WEEK)
                                    WHEN dt.notify_before_unit = 'month' THEN docs.expires_on >= DATE_ADD('$today', INTERVAL dt.notify_before MONTH)
                                    ELSE TRUE
                                END
                            )
                        )
                    )";
                    break;
            }
        }

        // Add inactive filter based on param
        $inactiveCondition = "h.inactive = 0";
        if (isset($params['inactive']) && $params['inactive'] == 1) {
            $inactiveCondition = "h.inactive = 1";
        }

        // Combine all filters in one place
        $commonConditions = "
            AND $inactiveCondition
            $statusCondition
            $referenceCondition
            $docTypeCondition
            $fromDateCondition
            $toDateCondition
            $expireFromDateCondition
            $expireToDateCondition
            $nameCondition
        ";

        $orderBy = (isset($params['latest']) && $params['latest'] == 1) ? "ORDER BY docs.expires_on DESC" : "";  
        $groupBy = (isset($params['latest']) && $params['latest'] == 1) ? "GROUP BY doc_type_id" : "GROUP BY document_id";               
        $query = "WITH RECURSIVE Hierarchy AS (
            -- Anchor member
            SELECT
                r.id AS id,
                r.name AS entity_name,
                r.type AS relation_type,
                t.name AS entity_type_name,
                r.inactive
                
            FROM
                `0_customer_relationships` r
            INNER JOIN `0_customer_relationship_types` t ON r.type = t.id
            
            $relationCondition
            

            UNION ALL

            -- Recursive member
            SELECT
                c.id AS id,
                c.name AS entity_name,
                c.type AS relation_type,
                t.name AS entity_type_name,
                c.inactive
                
            FROM
                `0_customer_relationships` c
            INNER JOIN Hierarchy h ON c.relation_id = h.id
            INNER JOIN `0_customer_relationship_types` t ON c.type = t.id            
            
        )

        SELECT
            h.id,
            entity_name,
            h.relation_type,
            entity_type_name,
            inactive,
            dt.name AS document_type_name,
            docs.id AS document_id,
            file,
            reference,
            issued_on,
            expires_on,
            notify_before,
            notify_before_unit,
            dt.id AS doc_type_id
        FROM
            Hierarchy h
            INNER JOIN `0_dms_documents` docs ON docs.relation_id = h.id
            INNER JOIN `0_dms_document_types` dt ON dt.id = docs.doc_type
            INNER JOIN `0_document_types_relation_types` dtrt ON dtrt.document_type = dt.id
        WHERE 1=1
        $commonConditions
        $typeCondition
        $groupBy
        $orderBy";
        
        $results = DB::select(DB::raw($query));
            $collection = collect($results);
    if (!empty($params['for_export']) || !empty($params['for_total'])) {
        return $collection;
    }
    $perPage = 25;  
            $page = request()->get('page', 1);  // Get the current page from the request        
                    $paginatedResults = new \Illuminate\Pagination\LengthAwarePaginator(
                $collection->forPage($page, $perPage)->values(),
                $collection->count(),
                $perPage,
                $page,
                ['path' => request()->url(), 'query' => request()->query()]
            );

    return $paginatedResults;

     }

    public static function getExpiringDocuments($params)
    {
        // For Super Admin, skip entity condition
        if (isset($params['super_admin']) && $params['super_admin'] === true) {
            $relationCondition = "";  // No WHERE r.id = ...
        } else {
            $relationCondition = $params['entity_id'] ? "WHERE r.id = ".$params['entity_id'] : "";
        }

        $typeCondition  = isset($params['relation_type']) ? "AND r.type = ".$params['relation_type'] : "";

        // New logic: control recursive join
        $recursiveQuery = "";
        if (!isset($params['relation_recursive']) || $params['relation_recursive'] === true) {
            // Include recursive part (for DEP permission)
            $recursiveQuery = "
                UNION ALL
                SELECT
                    c.id AS id,
                    c.name AS entity_name,
                    c.type AS relation_type,
                    t.name AS entity_type_name,
                    c.inactive,
                    dt.name AS document_type_name,
                    docs.id AS document_id,
                    docs.file,
                    docs.reference,
                    docs.issued_on,
                    docs.expires_on,
                    dt.notify_before,
                    dt.notify_before_unit,
                    dt.id AS doc_type_id
                FROM
                    `0_customer_relationships` c
                INNER JOIN Hierarchy h ON c.relation_id = h.id
                INNER JOIN `0_customer_relationship_types` t ON c.type = t.id
                INNER JOIN `0_dms_documents` docs ON docs.relation_id = c.id
                INNER JOIN `0_dms_document_types` dt ON dt.id = docs.doc_type
                INNER JOIN `0_document_types_relation_types` dtrt ON dtrt.document_type = dt.id
            ";
        }
        // Else → skip recursion (for OWN permission)

        $query = "
            WITH RECURSIVE Hierarchy AS (
                SELECT
                    r.id AS id,
                    r.name AS entity_name,
                    r.type AS relation_type,
                    t.name AS entity_type_name,
                    r.inactive,
                    dt.name AS document_type_name,
                    docs.id AS document_id,
                    docs.file,
                    docs.reference,
                    docs.issued_on,
                    docs.expires_on,
                    dt.notify_before,
                    dt.notify_before_unit,
                    dt.id AS doc_type_id
                FROM
                    `0_customer_relationships` r
                INNER JOIN `0_customer_relationship_types` t ON r.type = t.id
                INNER JOIN `0_dms_documents` docs ON docs.relation_id = r.id
                INNER JOIN `0_dms_document_types` dt ON dt.id = docs.doc_type
                INNER JOIN `0_document_types_relation_types` dtrt ON dtrt.document_type = dt.id
                $relationCondition
                $recursiveQuery
            )
            SELECT *
            FROM (
                SELECT 
                    *,
                    ROW_NUMBER() OVER (PARTITION BY document_id ORDER BY expires_on ASC) as rn
                FROM Hierarchy
                WHERE inactive = 0
                $typeCondition
                AND (
                    CASE
                        WHEN notify_before_unit = 'day' THEN expires_on BETWEEN CURDATE() AND CURDATE() + INTERVAL notify_before DAY
                        WHEN notify_before_unit = 'week' THEN expires_on BETWEEN CURDATE() AND CURDATE() + INTERVAL notify_before WEEK
                        WHEN notify_before_unit = 'month' THEN expires_on BETWEEN CURDATE() AND CURDATE() + INTERVAL notify_before MONTH
                        ELSE FALSE
                    END
                )
            ) sub
            WHERE rn = 1
            ORDER BY expires_on ASC
            LIMIT 10
        ";

        $results = DB::select(DB::raw($query));

        return collect($results);
    }
    
    //To fetch the document count on dashboard
    public static function getDocumentStatusCounts($entity_id)
    {
        $params = [
            'entity_id' => $entity_id,
            'for_total' => 1
        ];

        $documents = self::getDocumentsWithRelationship($params);
        $today = date('Y-m-d');

        $expired = $documents->filter(function ($doc) use ($today) {
            return !empty($doc->expires_on) && $doc->expires_on < $today;
        })->count();

        $about_to_expire = $documents->filter(function ($doc) use ($today) {
            if (empty($doc->expires_on) || $doc->expires_on < $today) return false;

            switch ($doc->notify_before_unit) {
                case 'day':
                    $cutoff = date('Y-m-d', strtotime("+{$doc->notify_before} days", strtotime($today)));
                    return $doc->expires_on < $cutoff;
                case 'week':
                    $cutoff = date('Y-m-d', strtotime("+{$doc->notify_before} weeks", strtotime($today)));
                    return $doc->expires_on < $cutoff;
                case 'month':
                    $cutoff = date('Y-m-d', strtotime("+{$doc->notify_before} months", strtotime($today)));
                    return $doc->expires_on < $cutoff;
                default:
                    return false;
            }
        })->count();

        $new = $documents->filter(function ($doc) use ($today) {
            if (empty($doc->expires_on)) return true;

            $future = null;
            switch ($doc->notify_before_unit) {
                case 'day':
                    $future = date('Y-m-d', strtotime("+{$doc->notify_before} days", strtotime($today)));
                    break;
                case 'week':
                    $future = date('Y-m-d', strtotime("+{$doc->notify_before} weeks", strtotime($today)));
                    break;
                case 'month':
                    $future = date('Y-m-d', strtotime("+{$doc->notify_before} months", strtotime($today)));
                    break;
            }

            return $doc->expires_on >= $today && ($future === null || $doc->expires_on >= $future);
        })->count();

        return (object)[
            'expired_count' => $expired,
            'about_to_expire_count' => $about_to_expire,
            'new_count' => $new,
            'total_count' => $documents->count()
        ];
    }

}
