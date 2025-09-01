<?php

namespace App\Models\Dms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Requests extends Model
{


     /** @var string DMS REQUEST Transaction Type */
     const DMS_REQUEST = 80;

     const DMS_DIMENSION = 11;

     /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = '0_dms_requests';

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
        return $query->where('status', 1);
    }

    public function getSmartProRequest($id)
    {
        return Db::table('0_dms_requests as r')
            ->leftJoin('0_customer_relationships as cr', 'cr.id', '=', 'r.relation_id')
            ->select('r.*','cr.name','cr.relation_id as parent_id','cr.reference as relation_reference')
            ->where('r.id', $id)->first();
    }

    public function getSmartProReqDetails($id)
    {
        return DB::table('0_dms_requests as r')
            ->leftJoin('0_dms_request_items as items', 'items.request_id', '=', 'r.id')
            ->leftJoin('0_customer_relationships as cr', 'cr.id', '=', 'r.relation_id')
            ->select(
                'items.id', 'r.service_id', 'r.relation_id', 'items.item_code', 'cr.name', 'cr.entity_data', 'r.price',
                DB::raw('JSON_UNQUOTE(JSON_EXTRACT(cr.entity_data, "$.email")) as email'),
                DB::raw('JSON_UNQUOTE(JSON_EXTRACT(cr.entity_data, "$.mobile")) as mobile')
            )
            ->where('r.id', $id)
            ->get();
    }

    public function getRequestItemsPrice($id,$itemCode)
    {
        return DB::table('0_dms_requests as r')
            ->leftJoin('0_dms_item_codes as items', 'items.service_id', '=', 'r.service_id')
            ->select('items.price')
            ->where('r.id', $id)
            ->where('items.item_code', $itemCode)
            ->pluck('price')
            ->first();
    }

}
