<?php
namespace App\Traits;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

trait CommissionQueryBuilder
{
    public function buildCommissionQuery(Request $request = null)
    {
        $query = DB::table('0_customer_commission_request as cc')
            ->join('0_customer_relationships as cr', 'cc.relation_id', '=', 'cr.id')
            ->select(
                'cc.id',
                'cc.relation_id',
                'cc.reference',
                'cr.name as relation_name',
                'cc.debtor_master_id',
                'cc.commission',
                'cc.created_by',
                'cc.status',
                'cc.created_at',
                'cc.updated_at'
            );

        return $query;
    }
}