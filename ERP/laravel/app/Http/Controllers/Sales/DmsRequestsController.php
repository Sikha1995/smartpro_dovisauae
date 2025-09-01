<?php

namespace App\Http\Controllers\Sales;

use App\Models\CustomStatusUpdates;
use App\Models\Dms\Requests;
use App\Models\Inventory\StockCategory;
use App\Models\Inventory\StockItem;
use App\Models\Sales\Customer;
use App\Models\Sales\SalesMan;
use App\Models\Sales\SalesOrder;
use App\Models\Sales\SalesOrderDetail;
use App\Models\System\Attachment;
use App\Permissions;
use Exception;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Dms\CommissionRequestRedeem;
use App\Models\Dms\CustomerCommissionRequest;
use App\Traits\CommissionQueryBuilder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Str;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class DmsRequestsController extends Controller
{
    use CommissionQueryBuilder;
    public function index(){
        $salesMans = SalesMan::pluck('salesman_name', 'salesman_code')->toArray();
        $categories = StockCategory::pluck('description', 'category_id')->toArray();
        $stockItems = StockItem::pluck('description', 'stock_id')->toArray();
        $customers = Customer::pluck('name','debtor_ref')->toArray();
        $statuses = [
            'Pending',
            'Completed',
            'Work in Progress',
        ];
        $statuses = array_combine($statuses, $statuses);
        $invStatuses = [
            'Invoiced',
            'Not Invoiced'
        ];
        $invStatuses = array_combine($invStatuses, $invStatuses);
        $inputs = [
            'order_reference' => '',
            'debtor_no' => '',
            'category_id' => '',
            'req_date_from' => Today(),
            'req_date_till' => Today(),
        ];
        return view('sales.dms.index', compact(
            'salesMans',
            'categories',
            'stockItems',
            'statuses',
            'invStatuses',
            'inputs',
            'customers'
        ));
    }

    public function getRequests(Request $request)
    {
        $user = Auth::user();
        if (!$user->hasPermission(Permissions::SA_DMS_LIST_REQUEST)) {
            return response()->json(['errors' => 'No permission for Menus'], 403);
        }

        $query = $this->buildDmsRequestQuery($request);
        // Use the DataTables facade
        return DataTables::of($query)
            ->filterColumn('request_reference', function($query, $keyword) {
                $query->where('req.reference', 'like', "%{$keyword}%");
            })
            ->filterColumn('customer_name', function($query, $keyword) {
                $query->where('r.name', 'like', "%{$keyword}%");
            })
            ->filterColumn('service_name', function($query, $keyword) {
                $query->where('svce.name', 'like', "%{$keyword}%");
            })
            ->filterColumn('price', function($query, $keyword) {
                $query->where('req.price', 'like', "%{$keyword}%");
            })
            ->filterColumn('comments', function($query, $keyword) {
                $query->where('req.comments', 'like', "%{$keyword}%");
            })
            ->addColumn('action', function ($row) {
                $convertJobUrl = erp_url() . '/ERP/sales/sales_order_entry.php' . '?dim_id='. Requests::DMS_DIMENSION .'&SmartProReqId=' . $row->id;

                $actionButtons = '<div class="d-flex justify-content-center flex-nowrap gap-2">';

                $actionButtons .= '<button class="btn btn-danger btn-sm view-request-items" data-id="' . $row->id . '">View Request Items</button>';
                $actionButtons .= '<button class="btn btn-info btn-sm view-document" data-id="' . $row->id . '">View Document</button>';

                if (Auth::user()->hasPermission(Permissions::SA_DMS_MANAGE_REQUEST_TO_JOB) && $row->converted_to_job != 1) {
                    $actionButtons .= '<button class="btn btn-primary btn-sm convert-job" data-id="' . $row->id . '" data-url="' . $convertJobUrl . '">Convert to Job</button>';
                }

                if (Auth::user()->hasPermission(Permissions::SA_DMS_CUSTOM_WORK_STATUS_ON_REQUEST)) {
                    $statusName = $row->latest_status_name ?? 'Pending';
                    $actionButtons .= '<button class="btn btn-secondary btn-sm update-status" data-id="' . $row->id . '" style="background-color: '. $row->status_color .'">' . htmlspecialchars($statusName) . '</button>';
                }

                $actionButtons .= '<button class="btn btn-success btn-sm upload-documents" data-id="' . $row->id . '">Upload Documents</button>';

                if (Auth::user()->hasPermission(Permissions::SA_COMMENTS_ON_DMS_REQUESTS)) {
                    $actionButtons .= '<button type="button" class="btn btn-sm btn-primary add-comments" data-id="' . $row->id . '"><i class="bi bi-chat-square-text-fill"></i></button>';
                }

                $actionButtons .= '</div>';

                return $actionButtons;
            })
            ->make(true);
    }

    public function commissionRequestsIndex(){
        $customers = Customer::pluck('name','debtor_ref')->toArray();
        $inputs = [
            'debtor_no' => '',
            'req_date_from' => Today(),
            'req_date_till' => Today(),
        ];
        $transactionModes = [
            'CASH' => CASH,
            'BANK' => BANK,
        ];
        return view('sales.dms.commissionRequest', compact(
            'inputs',
            'customers',
            'transactionModes'
        ));
    }

    public function getCommissionRequests(Request $request)
    {
        $user = Auth::user();
        if (!$user->hasPermission(Permissions::SHOW_ALL_CUSTOMER_COMMISSION_REQUESTS)) {
            return response()->json(['errors' => 'No permission for Menus'], 403);
        }

        $query = $this->buildCommissionQuery($request);

        if ($request->filled('debtor_no')) {
            $query->where('cr.reference', $request->input('debtor_no'));
        }

        if ($request->filled('req_date_from')) {
            $query->whereDate('cc.created_at', '>=', date2sql($request->input('req_date_from')));
        }

        if ($request->filled('req_date_till')) {
            $query->whereDate('cc.created_at', '<=', date2sql($request->input('req_date_till')));
        }

        return DataTables::of($query)
            ->filterColumn('relation_name', function ($query, $keyword) {
                $query->where('cr.name', 'like', "%{$keyword}%");
            })
            ->filterColumn('reference', function ($query, $keyword) {
                $query->where('cr.reference', 'like', "%{$keyword}%");
            })
            ->filterColumn('commission', function ($query, $keyword) {
                $query->where('cc.commission', 'like', "%{$keyword}%");
            })
            ->addColumn('action', function ($row) {
                if ($row->status == PENDING) {
                    if (Auth::user()->hasPermission(Permissions::SHOW_ALL_CUSTOMER_COMMISSION_REQUESTS)) {
                        $approveBtn = '<button class="btn btn-sm btn-success approve-btn" data-id="' . $row->id . '">Approve</button>';
                        $rejectBtn  = '<button class="btn btn-sm btn-danger reject-btn" data-id="' . $row->id . '">Reject</button>';
                        $redeemBtn = '<button class="btn btn-sm btn-warning redeem-btn" data-id="' . $row->id . '">Redeem</button>';
                        return $approveBtn . ' ' . $rejectBtn . ' ' . $redeemBtn;
                    }
                }
                if ($row->status == APPROVED) {
                    $redeemBtn='';
                    if (Auth::user()->hasPermission(Permissions::SHOW_ALL_CUSTOMER_COMMISSION_REQUESTS)) {
                        $redeemBtn = '<button class="btn btn-sm btn-warning redeem-btn" data-id="' . $row->id . '">Redeem</button>';
                    }
                    return '<span class="badge bg-success">Approved</span>'. $redeemBtn;
                }

                if ($row->status == REJECTED) {
                    return '<span class="badge bg-danger">Rejected</span>';
                }
                return '-';
            })
        ->rawColumns(['action'])
        ->make(true);
    }
    
    public function getCommissionRequestHistory(Request $request)
    {
        $user = Auth::user();
        if (!$user->hasPermission(Permissions::SHOW_ALL_CUSTOMER_COMMISSION_REQUESTS)) {
            return response()->json(['errors' => 'No permission for Menus'], 403);
        }
        $query = DB::table('0_commission_request_redeem as r')
            ->join('0_customer_commission_request as cc', 'cc.id', '=', 'r.request_id')
            ->join('0_customer_relationships as cr', 'cc.relation_id', '=', 'cr.id')
            ->select(
                'cc.reference',
                'r.trans_date',
                'r.amount',
                'r.trans_mode',
                'r.trans_id',
                'r.comments',
                'r.trans_file',
            );

        if ($request->filled('req_date_from')) {
            $query->whereDate('r.created_at', '>=', date2sql($request->req_date_from));
        }
        if ($request->filled('req_date_till')) {
            $query->whereDate('r.created_at', '<=', date2sql($request->req_date_till));
        }
        if ($request->filled('debtor_no')) {
            $query->where('cr.reference', $request->debtor_no);
        }

        return DataTables::of($query)
        ->editColumn('trans_mode', function ($row) {
            if ($row->trans_mode == CASH) return 'Cash';
            if ($row->trans_mode == BANK) return 'Bank';
            return 'Unknown';
        })
        ->editColumn('trans_file', function ($row) {
            return $row->trans_file ? Storage::disk('public')->url($row->trans_file) : null;
        })
        ->make(true);
    }

    public function redeemCommission(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'request_id'  => 'required|exists:0_customer_commission_request,id',
            'trans_date'  => 'required|date',
            'amount'      => 'required|numeric|min:1',
            'trans_mode'  => 'required|in:' . implode(',', [CASH, BANK]),
            'trans_id'    => 'nullable|string|max:255',
            'trans_file'  => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'comments'    => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();

        $requestRecord = CustomerCommissionRequest::find($data['request_id']);
        if (!$requestRecord) {
            return response()->json(['errors' => ['request_id' => ['Invalid commission request']]], 422);
        }

        $totalCommission = $requestRecord->commission;
        $alreadyRedeemed = CommissionRequestRedeem::where('request_id', $data['request_id'])->sum('amount');

        $remaining = $totalCommission - $alreadyRedeemed;

        if ($data['amount'] > $remaining) {
            return response()->json([
                'errors' => [
                    'amount' => ["You can only redeem up to $remaining remaining from the total commission."]
                ]
            ], 422);
        }

        if ($request->hasFile('trans_file')) {
            $file = $request->file('trans_file');
            $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('commission_redeem_files', $filename, 'public');
            $data['trans_file'] = $path;
        }

        $data['created_by'] = auth()->user()->id;

        CommissionRequestRedeem::create($data);

        return response()->json(['success' => true, 'message' => 'Commission redeem successfully saved.']);
    }
    public function updateCommissionRequestStatus(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:0_customer_commission_request,id',
            'status' => 'required|in:1,2',
        ]);

        $commission = CustomerCommissionRequest::findOrFail($request->id);

        if ($commission->status != 0) {
            return response()->json(['message' => 'Already processed.'], 400);
        }

        $commission->status = $request->status;
        $commission->save();

        return response()->json(['success' => true, 'message' => 'Status updated successfully.']);
    }
    public function getDmsRequests(Request $request)
    {
        $user = Auth::user();
        if (!$user->hasPermission(Permissions::SA_DMS_LIST_REQUEST)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to view requests.',
                'data' => [],
            ], 403);
        }

        $query = $this->buildDmsRequestQuery($request);
        $perPage = $request->input('per_page', 12);
        $page = $request->input('page', 1);
        $paginated = $query->paginate($perPage, ['*'], 'page', $page);
        $data = $paginated->items();

        if (empty($data)) {
            return response()->json([
                'success' => true,
                'message' => 'No request records found for the given filters.',
                'data' => [],
                'pagination' => [
                    'total' => 0,
                    'per_page' => $perPage,
                    'current_page' => $page,
                    'last_page' => 0,
                ]
            ]);
        }

        $userPermissions = [
            'can_convert_to_job'   => $user->hasPermission(Permissions::SA_DMS_MANAGE_REQUEST_TO_JOB),
            'can_update_status'    => $user->hasPermission(Permissions::SA_DMS_CUSTOM_WORK_STATUS_ON_REQUEST),
            'can_add_comments'     => $user->hasPermission(Permissions::SA_COMMENTS_ON_DMS_REQUESTS)
        ];

        return response()->json([
            'success' => true,
            'message' => 'Request list fetched successfully.',
            'data' => $data,
            'pagination' => [
                'total' => $paginated->total(),
                'per_page' => $paginated->perPage(),
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
            ],
            'permissions' => $userPermissions,
        ]);
        
    }   


    private function buildDmsRequestQuery(Request $request): \Illuminate\Database\Query\Builder
    {
        $query = DB::table('0_dms_requests as req')
            ->select(
                DB::raw('ROW_NUMBER() OVER (ORDER BY req.id) AS sl_no'),
                'req.reference as request_reference',
                'cr.name as relationship_name',
                'svce.name as service_name',
                DB::raw('ROUND(req.price, 2) as price'),
                'req.id',
                'req.relation_id',
                'cr.hierarchy_parent_ids',
                'r.name AS customer_name',
                'req.comments',
                'req.converted_to_job',
                'cws.name as latest_status_name',
                'cws.color as status_color'
            )
            ->leftJoin('0_dms_services as svce', 'svce.id', '=', 'req.service_id')
            ->leftJoin('0_customer_relationships as cr', 'cr.id', '=', 'req.relation_id')
            ->leftJoin(DB::raw("(
                SELECT csu.trans_no, MAX(csu.id) as max_id
                FROM 0_custom_status_updates csu
                WHERE csu.type = " . Requests::DMS_REQUEST . "
                AND csu.line_id IS NULL
                GROUP BY csu.trans_no
            ) as latest_csu"), function ($join) {
                $join->on('latest_csu.trans_no', '=', 'req.id');
            })
            ->leftJoin('0_custom_status_updates as csu', 'csu.id', '=', 'latest_csu.max_id')
            ->leftJoin('0_custom_work_status as cws', function ($join) {
                $join->on('cws.id', '=', 'csu.status')->where('cws.active', '=', 1);
            })
            ->leftJoin('0_customer_relationships as r', function ($join) {
                $join->on(DB::raw('FIND_IN_SET(r.id, cr.hierarchy_parent_ids)'), '>', DB::raw('0'))
                    ->where('r.relation_id', 0)
                    ->orWhere(function ($query) {
                        $query->where('r.id', '=', DB::raw('req.relation_id'))
                            ->where('r.relation_id', '=', 0);
                    });
            })
            ->where('req.status', 1);

        // Filters
        if ($request->filled('debtor_no')) {
            $query->where('r.reference', $request->input('debtor_no'));
        }
        if ($request->filled('req_date_from')) {
            $query->whereDate('req.created_at', '>=', date2sql($request->input('req_date_from')));
        }
        if ($request->filled('req_date_till')) {
            $query->whereDate('req.created_at', '<=', date2sql($request->input('req_date_till')));
        }
        if ($request->filled('converted_to_job')) {
            $query->where('req.converted_to_job', $request->input('converted_to_job'));
        }

        $query->groupBy('req.id');

        return $query;
    }


    public function viewDocuments(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|integer'
        ]);
        $transNo = $request->input('id');
        $document = DB::table('0_dms_request_documents as rd')
            ->leftJoin('0_dms_documents as d', 'd.id', '=', 'rd.document_id')
            ->leftJoin('0_dms_document_types as dt', 'dt.id', '=', 'd.doc_type')
            ->where('rd.request_id', $transNo)
            ->groupBy('d.id')
            ->select('d.*','dt.name as document_type')
            ->get();

        $type = Requests::DMS_REQUEST;

        $query = Attachment::where(function($query) use ($type, $transNo) {
            $query->where('type_no', $type)
                ->where('trans_no', $transNo);
        });

        $salesOrderDetail = SalesOrder::where('smart_pro_req_id', $transNo)->first();
        if ($salesOrderDetail) {
            $salesOrderDetailsId = $salesOrderDetail->order_no;
            $salesOrderDetailType = SalesOrderDetail::ORDER_LINE_ITEM;
            $detailIds = SalesOrderDetail::where('order_no', $salesOrderDetailsId)
                ->pluck('id')
                ->implode(',');

            if (!empty($detailIds)) {
                $query->orWhere(function($query) use ($salesOrderDetailType, $detailIds) {
                    $query->where('type_no', $salesOrderDetailType)
                        ->whereRaw("FIND_IN_SET(trans_no, ?)", [$detailIds]);
                });
            }
        }
        $attachment = $query->get();

        if ($document->isEmpty() && $attachment->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No documents or attachments found'
            ], 404);
        }

        $documents = [];
        if ($document->isNotEmpty()) {
            $documents = $document->map(function ($doc) {
                $files = json_decode($doc->file, true); // Decode JSON to array
                $doc->document_url = [];

                if (is_array($files)) {
                    foreach ($files as $file) {
                        $doc->document_url[] = [
                            'url' => route('file.view', ['type' => 'document', 'file' => $file['path']]),
                            'description' => $file['description'] ?? null,
                        ];
                    }
                }

                return $doc;
            });
        }

        $attachments = [];
        if ($attachment->isNotEmpty()) {
            $attachments = $attachment->map(function ($doc) {
                $doc->document_url =asset('storage/attachments/' . $doc->unique_name);
                return $doc;
            });
        }

        $response = [
            'documents' => $documents,
            'attachments' => $attachments
        ];

        return response()->json([
            'success' => true,
            'message' => 'Documents retrieved successfully',
            'data' => $response
        ]);

    }


    public function viewRequestItems(Request $request)
    {
        $request->validate([
            'id' => 'required|integer'
        ]);
        $id = $request->input('id');
        $requestItems = DB::table('0_dms_request_items as i')
            ->leftJoin('0_stock_master as s','s.stock_id','=','i.item_code')
            ->where('i.request_id', $id)
            ->select('i.item_code','s.description')
            ->get();
        if ($requestItems->isNotEmpty()) {
            return response()->json([
                'success' => true,
                'message' => 'Request items found.',
                'data' => $requestItems,
            ], 200);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'No request items found.',
                'data' => [],
            ], 404);
        }

    }

    public function updateStatus(Request $request)
    {
        $validatedData = $request->validate([
            'status' => 'required|exists:0_custom_work_status,id',
            'remark' => 'nullable|string|max:255',
        ]);

        $id = $request->input('id');
        $statusId = $request->input('status');
        $remark = $request->input('remark');
        $existingStatusId = $request->input('edit_id');
        $lineId = $request->input('line_id');

        if ($existingStatusId) {
            $status = CustomStatusUpdates::find($existingStatusId);

            if ($status) {
                $status->type = Requests::DMS_REQUEST;
                $status->trans_no = $id;
                $status->line_id = $lineId;
                $status->status = $statusId;
                $status->remark = $remark;
                $status->updated_by = auth()->id();
                $status->save();

                return response()->json(['success' => true, 'message' => 'Status updated successfully.']);
            } else {
                return response()->json(['success' => false, 'message' => 'Status not found.'], 404);
            }
        } else {
            CustomStatusUpdates::create([
                'type' => Requests::DMS_REQUEST,
                'trans_no' => $id,
                'line_id' => $lineId,
                'status' => $statusId,
                'remark' => $remark,
                'created_by' => auth()->id(),
            ]);

            return response()->json(['success' => true, 'message' => 'Status created successfully.']);
        }
    }

    public function uploadDocuments(Request $request)
    {
        $validated = $request->validate([
            'files.*' => 'required|file|mimes:jpeg,jpg,png,gif,pdf|max:2048',
            'request_id' => 'required|integer', // Ensure request_id is passed
            'description' => 'nullable|string', // Description can be nullable
        ]);
          
        // Check if a file was uploaded
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {

                $uniqueName = Str::random(40) . '.' . $file->getClientOriginalExtension();

                // Insert the document record into the database
                Attachment::create([
                    'description' => $validated['description'] ?? '',
                    'type_no'     => Requests::DMS_REQUEST,
                    'trans_no'    => $validated['request_id'], // Use the request_id from the validated data
                    'tran_date'   => now(),
                    'unique_name' => $uniqueName,
                    'filename'    => $file->getClientOriginalName(),
                    'filesize'    => $file->getSize(),
                    'filetype'    => $file->getMimeType(),
                    'created_by'  => authUser()->id
                ]);

                // Store the file in the storage folder, using public disk for public storage
                $path = $file->storeAs('attachments', $uniqueName, 'public');
            }
            return response()->json([
                'status'  => 200,
                'message' => 'Document uploaded successfully.',
            ], 200);
        }

        // If no file was uploaded, return an error message
        return response()->json([
            'status'  => 422,
            'message' => 'No file uploaded.',
        ], 422);
    }

    public function getUploadedFiles(Request $request)
    {

        $validated = $request->validate([
            'request_id' => 'required|integer', // Ensure request_id is passed
        ]); 
        $type = Requests::DMS_REQUEST;
        $transNo = $request->input('request_id');

        $query = Attachment::where(function($query) use ($type, $transNo) {
            $query->where('type_no', $type)
                ->where('trans_no', $transNo)
                ->where('created_by', Auth::user()->id);
        });

        $files = $query->get()->map(function ($file) {
            return [
                'id' => $file->id,
                'name' => $file->filename,
                'description' => $file->description,
                'url' => asset('storage/attachments/' . $file->unique_name),
            ];
        });

        if ($files->isEmpty()) {
            return response()->json([
                'success' => true,
                'message' => 'No uploaded files found.',
                'uploadedFiles' => [],
            ], 200);
        }

        return response()->json(['uploadedFiles' => $files]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\System\Attachment $attachment
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteAttachment($id)
    {

        try {
            $attachment = Attachment::findOrFail($id);
            $filePath = 'attachments/' . $attachment->unique_name;

            if (Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }else{
                return response()->json(['error' => 'unable to find the Document'], 404);
            }
            $attachment->delete();
            return response()->json([
                'success' => true,
                'status'  => 200,
                'message' => 'Document attachment deleted successfully.',
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Attachment not found.',
            ], 404);
        } catch (Exception $e) {
            return response()->json([
                'status'  => 500,
                'message' => 'An error occurred while deleting the attachment.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    function getStatusHistory(Request $request)
    {
        $validatedData = $request->validate([
            'id' => 'required|integer',
            'line_id' => 'nullable|integer',
        ]);
        $id = $request->input('id');
        $lineId = $request->input('line_id');
        $type = Requests::DMS_REQUEST;
        $log = (new \App\Models\CustomStatusUpdates)->getStatusLog($id,$type,$lineId);
        if ($log->isNotEmpty()) {
            return response()->json(['message' => 'Request item Status found', 'data' => $log], 200);
        }else{
            return response()->json(['message' => 'Request item Status not found', 'data' => $log]);
        }
    }

    public function getDocuments(Request $request)
    {
        try {
            $validated = $request->validate([
                'id' => 'required|integer'
            ]);

            $type = Requests::DMS_REQUEST;
            $transNo = $validated['id']; // Use validated data

            // Base query for attachments
            $query = Attachment::query()
                ->where('type_no', $type)
                ->where('trans_no', $transNo);

            // Check for related sales order attachments
            $salesOrderDetail = SalesOrder::where('smart_pro_req_id', $transNo)->first();

            if ($salesOrderDetail) {
                $orderNo = $salesOrderDetail->order_no;
                $detailType = SalesOrderDetail::ORDER_LINE_ITEM;

                $detailIds = SalesOrderDetail::where('order_no', $orderNo)
                    ->pluck('id')
                    ->implode(',');

                if ($detailIds) {
                    $query->orWhere(function($q) use ($detailType, $detailIds) {
                        $q->where('type_no', $detailType)
                            ->whereRaw("FIND_IN_SET(trans_no, ?)", [$detailIds]);
                    });
                }
            }

            $files = $query->get()->map(function ($file) {
                return [
                    'id' => $file->id,
                    'name' => $file->filename,
                    'description' => $file->description,
                    'url' => asset('storage/attachments/' . $file->unique_name),
                ];
            });

            return response()->json([
                'success' => true,
                'uploadedFiles' => $files
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve documents',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    public function getApplicantSponsorFields(Request $request)
    {
        $id = $request->input('id');
        $requestRow = \DB::table('0_dms_requests')->where('id', $id)->first();

        if (!$requestRow) {
            return response()->json(['success' => false, 'message' => 'Request not found.'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'applicant_sponsor_fields' => json_decode($requestRow->applicant_sponsor_fields, true),
            ]
        ]);
    }

}
