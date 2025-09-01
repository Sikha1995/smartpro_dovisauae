<?php

namespace App\Http\Controllers\Dms;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Sales\CustomersController;
use App\Http\Requests\StoreCustomerCommissionRequest;
use App\Http\Resources\CustomerCommissionRequestResource;
use App\Models\Dms\CustomerCommissionRequest;
use App\Models\Dms\CustomerRelationships;
use App\Models\Entity;
use App\Models\MetaReference;
use App\Models\Sales\Customer;
use App\Permissions;
use App\Traits\CommissionQueryBuilder;
use Auth;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade as PDF;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerCommissionRequestController extends Controller
{
    use CommissionQueryBuilder;

    public function index(Request $request)
    {
        $user = Auth::user();
        $entityId = $user->entity_id;
        $query = $this->buildCommissionQuery();
        
        if (is_null($entityId) && $user->type == Entity::RELATIONSHIP && $user->hasPermission(Permissions::SHOW_ALL_CUSTOMER_COMMISSION_REQUESTS)) {
            if ($request->filled('relation_id')) {
                $query->where('cc.relation_id', $request->input('relation_id'));
            }
        }
        else if(!is_null($entityId) && $user->type == Entity::RELATIONSHIP && $user->hasPermission(Permissions::SA_MANAGE_COMMISSION_REQUEST_LIST_SMARTPRO)) {
            $query->where('cc.relation_id', $entityId);
        }
        else {
            abort(403);
        }

        if ($request->filled('requested_date_from')) {
            $query->whereDate('cc.created_at', '>=', $request->input('requested_date_from'));
        }

        if ($request->filled('requested_date_to')) {
            $query->whereDate('cc.created_at', '<=', $request->input('requested_date_to'));
        }

        $commissions = $query->paginate($request->input('per_page', 15));

        $commissions->getCollection()->transform(function ($item) {
            if ($item->status == 0) {
                $item->status_label = 'Pending';
            } elseif ($item->status == 1) {
                $item->status_label = 'Approved';
            } else {
                $item->status_label = 'Rejected';
            }
            return $item;
        });
        return response()->json(['success' => true,'message' => 'Commission data','data' => $commissions]);
    }

    public function store(StoreCustomerCommissionRequest $request)
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_ADD_UPDATE_DELETE_COMMISSION_REQUEST), 403);
        $data = $request->validated();
        $relation = CustomerRelationships::where('id', $request->relation_id)->first();

        if (!$relation) {
            return response()->json([
                'success' => false,
                'message' => 'The selected relation ID is not a valid customer.',
            ], 422);
        }

        $customer = Customer::where('debtor_ref', $relation->reference)->first();
        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer record not found.',
            ], 422);
        }

        $customersController = app(CustomersController::class);
        $commissionData = $customersController->buildCustomerCommissionData($relation->id, $customer);
        if ($request->commission > $commissionData['balance_commission_to_request']) {
            return response()->json([
                'success' => false,
                'message' => 'Commission amount exceeds the remaining balance available for request.',
                'available_commission' => $commissionData['balance_commission_to_request'],
            ], 422);
        }
        $data['debtor_master_id'] = $customer->debtor_no;
        $data['created_by'] = auth()->user()->id;
        $data['reference'] = MetaReference::getNext(
            CustomerCommissionRequest::CUSTOMER_COMMISSION_REQUEST,
            null,
            [
                'date' => today(),
                'dimension' => 0
            ],
            true
        );
        $commission = CustomerCommissionRequest::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Commission created successfully.',
            'data' => $commission
        ], 201);
    }

    public function update(StoreCustomerCommissionRequest $request, $id)
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_ADD_UPDATE_DELETE_COMMISSION_REQUEST), 403);
        $commission = CustomerCommissionRequest::findOrFail($id);
         if (in_array($commission->status, [APPROVED, REJECTED])) {
            return response()->json([
                'success' => false,
                'message' => 'Approved or Rejected requests cannot be updated.'
            ], 403);
        }

        // Disallow update if any redeem transaction exists
        $redeemExists = DB::table('0_commission_request_redeem')
            ->where('request_id', $commission->id)
            ->exists();

        if ($redeemExists) {
            return response()->json([
                'success' => false,
                'message' => 'This commission request has already been redeemed and cannot be updated.'
            ], 403);
        }
        $data = $request->validated();

        $relation = CustomerRelationships::where('id', $request->relation_id)->first();

        if (!$relation) {
            return response()->json([
                'success' => false,
                'message' => 'The selected relation ID is not a valid customer.',
            ], 422);
        }

        $customer = Customer::where('debtor_ref', $relation->reference)->first();

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer record not found.',
            ], 422);
        }

        $customersController = app(CustomersController::class);
        $commissionData = $customersController->buildCustomerCommissionData($relation->id, $customer);
        $holdCommission = DB::table('0_customer_commission_request')
        ->where('debtor_master_id', $customer->debtor_no)
        ->whereIn('status', [PENDING, APPROVED])
        ->sum('commission');

        $adjustedHold = $holdCommission - $commission->commission;

        $balanceCommissionToRequest = $commissionData['commision_payable'] - $adjustedHold;

        if ($request->commission > $balanceCommissionToRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Commission amount exceeds the remaining payable commission.',
                'available_commission' => $balanceCommissionToRequest,
            ], 422);
        }

        $data['debtor_master_id'] = $customer->debtor_no;
        $commission->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Commission updated successfully.',
            'data' => $commission
        ]);
    }

    public function destroy($id)
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_ADD_UPDATE_DELETE_COMMISSION_REQUEST), 403);
        $commission = CustomerCommissionRequest::findOrFail($id);
        if ($commission->status == APPROVED) {
            return response()->json([
                'success' => false,
                'message' => 'Approved requests cannot be deleted.'
            ], 403);
        }

        if ($commission->status == REJECTED) {
            return response()->json([
                'success' => false,
                'message' => 'Rejected requests cannot be deleted.'
            ], 403);
        }

        // Disallow update if any redeem transaction exists
        $redeemExists = DB::table('0_commission_request_redeem')
            ->where('request_id', $commission->id)
            ->exists();

        if ($redeemExists) {
            return response()->json([
                'success' => false,
                'message' => 'This commission request has already been redeemed and cannot be updated.'
            ], 403);
        }
        
        $commission->delete();
        return response()->json(['success' => true,'message' => 'Commission Request Deleted successfully']);
    }

    public function commissionReport(Request $request)
    {
        $user = Auth::user();
        $canViewAll = $user->hasPermission(Permissions::SHOW_ALL_CUSTOMER_COMMISSION_REQUESTS);
        $canViewOwn = $user->hasPermission(Permissions::SA_MANAGE_COMMISSION_REQUEST_REPORT_SMARTPRO);

        if (!$canViewAll && !$canViewOwn) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to access this data.'
            ], 403);
        }
        $params['can_view_all'] = $canViewAll;
        $params['entity_id'] = auth()->user()->entity_id;
        $perPage = $request->input('per_page', 15);

        $data = $this->getRedeemHistoryQuery($params)
                ->orderByDesc('redeem.created_at')
                ->paginate($perPage);

        return response()->json(['success' => true,
            'message' => 'Commission Request','data' => $data]);
    }

    public function exportRedeemHistory(Request $request)
    {
        try {
            $user = Auth::user();
            $canViewAll = $user->hasPermission(Permissions::SHOW_ALL_CUSTOMER_COMMISSION_REQUESTS);
            $canViewOwn = $user->hasPermission(Permissions::SA_MANAGE_COMMISSION_REQUEST_REPORT_SMARTPRO);

            if (!$canViewAll && !$canViewOwn) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to access this data.'
                ], 403);
            }
            $params = $request->all();
            $params['can_view_all'] = $canViewAll;
            $params['entity_id'] = $user->entity_id;

            $records = $this->getRedeemHistoryQuery($params)
                        ->orderByDesc('redeem.created_at')
                        ->get();

            $exportType = $params['export_type'] ?? 'csv';
            $includeSlNo = $exportType === 'pdf';
            $data = [];
            foreach ($records as $i=>$rec) {
                $row = [
                    'Requested Date'     => $rec->requested_date,
                    'Reference'          => $rec->reference,
                    'Requested Amount'   => $rec->requested_amount,
                    'Transferred Amount' => $rec->transferred_amount,
                    'Transferred Date'   => $rec->transferred_date,
                    'Trans Mode'         => $rec->trans_mode,
                    'Transaction ID'     => $rec->transaction_id,
                    'Transaction File'   => $rec->transaction_file,
                    'Comments'           => $rec->comments,
                ];
                if ($includeSlNo) {
                    $row = ['Sl No' => $i + 1] + $row;
                }
                $data[] = $row;
            }

            

            if ($exportType === 'pdf') {
                $pdf = PDF::loadView('exports.redeem_history_pdf', compact('data'));
                return $pdf->download('redeem_history.pdf');
            } else {
                $response = new StreamedResponse(function () use ($data) {
                    $handle = fopen('php://output', 'w');

                    // Dynamically create headers
                    $headers = [];
                    foreach ($data as $row) {
                        $headers = array_merge($headers, array_keys($row));
                    }
                    $headers = array_unique($headers);

                    fputcsv($handle, $headers);

                    foreach ($data as $row) {
                        $csvRow = [];
                        foreach ($headers as $header) {
                            $csvRow[] = $row[$header] ?? '';
                        }
                        fputcsv($handle, $csvRow);
                    }

                    fclose($handle);
                });

                $response->headers->set('Content-Type', 'text/csv');
                $response->headers->set('Content-Disposition', 'attachment; filename="redeem_history.csv"');

                return $response;
            }

        } catch (\Exception $e) {
            return response()->json(['error' => 'An error occurred while exporting.'], 500);
        }
    }

    public function getRedeemHistoryQuery(array $params = [])
    {
        $entityId = $params['entity_id'] ?? auth()->user()->entity_id;

        $query = DB::table('0_commission_request_redeem as redeem')
            ->join('0_customer_commission_request as request', 'redeem.request_id', '=', 'request.id')
            ->join('0_customer_relationships as cr', 'cr.id', '=', 'request.relation_id')
            ->select([
                DB::raw("DATE_FORMAT(request.created_at, '%Y-%m-%d') as requested_date"),
                'request.reference',
                'cr.name as customer_name',
                'request.commission as requested_amount',
                'redeem.amount as transferred_amount',
                'redeem.trans_date as transferred_date',
                DB::raw("CASE WHEN redeem.trans_mode = 0 THEN 'Cash' WHEN redeem.trans_mode = 1 THEN 'Bank' ELSE 'Unknown' END as trans_mode"),
                'redeem.trans_id as transaction_id',
                'redeem.trans_file as transaction_file',
                'redeem.comments'
            ]);
        if (empty($params['can_view_all'])) {
            $query->where('request.relation_id', $entityId);
        }
        return $query;
    }
}
