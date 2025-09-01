<?php

namespace App\Http\Controllers\Sales;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Accounting\LedgerTransaction;
use App\Models\Entity;
use App\Models\Sales\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\Sales\CustomerTransaction;
use App\Permissions;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class CustomersController extends Controller
{
    public function select2(Request $request) {
        $inputs = $request->validate([
            'term' => 'nullable',
            'page' => 'nullable|integer|min:1',
            'except' => 'nullable|array',
            'except.*' => 'integer',
            'account' => 'nullable|integer',
            'showInactive' => 'nullable|integer'
        ]);

        $pageLength = 25;
        $page = $inputs['page'] ?? 1;
        $builder = Customer::selectRaw("debtor_no as id, concat_ws(' - ', nullif(debtor_ref, ''), nullif(mobile, ''), nullif(name, '')) as text");

        if (!empty($inputs['term'])) {
            $q = "%{$inputs['term']}%";
            $q2 = "\\b{$inputs['term']}";
            $builder->where(function ($query) use ($q, $q2) {
                $query->where('debtor_ref', 'like', $q)
                    ->orWhere('mobile', 'like', $q)
                    ->orWhereRaw('`name` REGEXP ?', [$q2]);
            });
        }

        if (!empty($inputs['except'])) {
            $builder->whereNotIn('debtor_no', $inputs['except']);
        }

        if (!empty($inputs['account']) && $inputs['account'] != pref('axispro.customer_commission_payable_act')) {
            $builder->whereHas('branches', function ($query) use ($inputs) {
                $query->where('receivables_account', $inputs['account']);
            });
        }

        if (empty($inputs['showInactive'])) {
            $builder->active();
        }

        $totalFiltered = $builder->count();
        $results = $builder->orderBy('name')
            ->offset(($page - 1) * $pageLength)
            ->limit($pageLength)
            ->get();

        return response()->json([
            'results' => $results->toArray(),
            'totalRecords' => $totalFiltered,
            'pagination' => [
                'more' => $totalFiltered > $page * $pageLength
            ]
        ]);
    }

    public function getCustomer(Request $request, Customer $customer) {
        $customer->append('formatted_name');
        return compact('customer');
    }

    public function commissionPayable(Customer $customer)
    {
        $balance = !$customer ? 0 : (
            LedgerTransaction::wherePersonId($customer->debtor_no)
                ->wherePersonTypeId(PT_CUSTOMER)
                ->whereAccount(pref('axispro.customer_commission_payable_act', -1))
                ->where('amount', '<>', 0)
                ->sum('amount') ?: 0
        );

        return compact('balance');
    }

    public function addCustomer(Request $request)
    {
            $data = $request->all();
            return Customer::registerDmsCustomer($data);
    }

    public function updateCustomer(Request $request)
    {
        $data = $request->all();
        return Customer::updateDmsCustomer($data);
    }

    public function customerCommission(Request $request)
    {
        $user = Auth::user();
        abort_unless(authUser()->hasPermission(Permissions::SA_MANAGE_COMMISSION_REQUEST_LIST_SMARTPRO), 403);
        $entityId = $user->entity_id ?? null;

        if (!$entityId) {
            return response()->json([
                'success' => false,
                'message' => 'Customer relationship not found.',
            ], 422);
        }

        $relation = DB::table('0_customer_relationships')
                    ->where('id', $entityId)
                    ->where('relation_id', 0)
                    ->first();

        if (!$relation) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found.',
            ], 422);
        }

        $customer = Customer::where('debtor_ref', $relation->reference)->first();

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer record not found.',
            ], 422);
        }

        $commissionData = $this->buildCustomerCommissionData($relation->id, $customer);

        return response()->json([
            'success' => true,
            'message' => 'Customer commission fetched successfully.',
            'data' => $commissionData
        ]);

    }


    public function customerCommissionReport(Request $request)
    {
        $user = Auth::user();
        $entityId = $user->entity_id;
        if (is_null($entityId) && $user->type == Entity::RELATIONSHIP && $user->hasPermission(Permissions::SHOW_ALL_CUSTOMER_COMMISSION_REQUESTS)) {
            if ($request->filled('entity_id')) {
                $entityId = $request->input('entity_id');
            }
        }
        else if(!is_null($entityId) && $user->type == Entity::RELATIONSHIP && $user->hasPermission(Permissions::SA_MANAGE_COMMISSION_REQUEST_LIST_SMARTPRO)) {
            $entityId = $user->entity_id;
        }
        else {
            abort(403);
        }
        $reference = $request->input('reference');
        $customerName = $request->input('search');
        $perPage = $request->input('per_page', 12);

        $query = DB::table('0_customer_relationships as cr')
            ->join('0_debtors_master as dm', 'cr.reference', '=', 'dm.debtor_ref')
            ->where('cr.relation_id', 0);

        if ($entityId) {
            $query->where('cr.id', $entityId);
        }

        if ($reference) {
            $query->where('cr.reference', 'like', "%{$reference}%");
        }

        if ($customerName) {
            $query->where('dm.name', 'like', "%{$customerName}%");
        }

        $relations = $query
            ->select(
                'cr.id as entity_id',
                'cr.reference',
                'dm.debtor_no',
                'dm.name'
            )
            ->paginate($perPage);
        
        if (($entityId || $reference) && $relations->total() === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found.',
            ], 422);
        }


        $transformed = $relations->getCollection()->map(function ($relation) {
            $customer = new Customer([
                'debtor_no' => $relation->debtor_no,
                'name' => $relation->name,
                'debtor_ref' => $relation->reference,
            ]);

            return $this->buildCustomerCommissionData($relation->entity_id, $customer);
        });

        $paginated = new LengthAwarePaginator(
            $transformed,
            $relations->total(),
            $relations->perPage(),
            $relations->currentPage(),
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Customer commission report fetched successfully.',
            'data' => $paginated->items(),
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'last_page' => $paginated->lastPage(),
            ]
        ]);
    }

    public function buildCustomerCommissionData($entityId, Customer $customer)
    {
        $customerId = $customer->debtor_no;
        $commissionPayable = $this->commissionPayable($customer);

        $commission = DB::table('0_debtor_trans as dt')
            ->join('0_debtor_trans_details as dtd', function ($join) {
                $join->on('dt.trans_no', '=', 'dtd.debtor_trans_no')
                    ->on('dt.type', '=', 'dtd.debtor_trans_type');
            })
            ->leftJoin('0_voided as v', function ($join) {
                $join->on('v.type', '=', 'dt.type')
                    ->on('v.id', '=', 'dt.trans_no');
            })
            ->where('dt.debtor_no', $customerId)
            ->whereNull('v.date_')
            ->whereIn('dt.type', [CustomerTransaction::INVOICE, CustomerTransaction::CREDIT])
            ->selectRaw("
                SUM(
                    IF(dtd.debtor_trans_type = " . CustomerTransaction::CREDIT . ", -1, 1) * dtd.customer_commission * dtd.quantity
                ) as total_commission
            ")
            ->value('total_commission');

        $total = round(floatval($commission), 2);
        $balance = round(abs(floatval($commissionPayable['balance'])), 2);
        $retrieved = round($total - $balance, 2);

        $holdCommission = DB::table('0_customer_commission_request')
            ->where('debtor_master_id', $customerId)
            ->whereIn('status', [PENDING, APPROVED])
            ->sum('commission');
        $balanceCommissionToRequest = $balance - $holdCommission;
        return [
            'entity_id' => $entityId,
            'customer_id' => $customerId,
            'reference' => $customer->debtor_ref,
            'customer_name' => $customer->name ?? 'N/A',
            'total_commission' => $total,
            'commission_payed' => $retrieved,
            'commision_payable' => $balance,
            'hold_commission' => round($holdCommission, 2),
            'balance_commission_to_request' => round(max(0, $balanceCommissionToRequest), 2),
        ];
    }

}
