<?php

namespace App\Http\Controllers;

use App\Models\Dms\Requests;
use App\Models\JobOrderComments;
use App\Models\Sales\SalesOrderDetail;
use Auth;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class JobOrderCommentsController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'req_id' => 'required|integer',
            'line_id' => 'nullable|integer',
            'per_page' => 'sometimes|integer|min:1|max:100'
        ]);

        try {

            $smartProType = Requests::DMS_REQUEST;
            $salesOrderDetailsType = SalesOrderDetail::ORDER_LINE_ITEM;
            $lineIds = [];
            $salesOrderDetailsQuery = DB::table('0_sales_orders as s')
                ->leftJoin('0_sales_order_details as sod', 'sod.order_no', '=', 's.order_no')
                ->where('s.smart_pro_req_id', $request->req_id);
                if ($request->line_id) {
                    $salesOrderDetailsQuery->where('sod.smart_pro_req_line_id', $request->line_id);
                }
                $salesOrderDetailsQuery->select('s.order_no as trans_no', 'sod.id as line_id');
            if ($request->line_id){
                $salesOrderDetails = $salesOrderDetailsQuery->first();
            }else{
                $salesOrderDetails = $salesOrderDetailsQuery->get();
                $lineIds = $salesOrderDetails->pluck('line_id')
                    ->filter()
                    ->unique()
                    ->values()
                    ->toArray();
            }

            // Build the comments query
            $commentsQuery = DB::table('0_job_order_comments as j')
                ->leftJoin('0_users as u', 'u.id', '=', 'j.created_by')
                ->leftJoin('0_dms_request_items as ri', 'ri.id', '=', 'j.line_id')
                ->leftJoin('0_stock_master as sm', 'sm.stock_id', '=', 'ri.item_code')
                ->when($salesOrderDetails, function($query) use ($salesOrderDetailsType) {
                    $query->leftJoin('0_sales_order_details as sod', function($join) use ($salesOrderDetailsType) {
                        $join->on('sod.id', '=', 'j.trans_no')
                            ->where('j.type', $salesOrderDetailsType);
                    })
                        ->leftJoin('0_stock_master as sm2', 'sm2.stock_id', '=', 'sod.item_code');
                })
                ->select('j.*', 'u.real_name as creator_name',
                    DB::raw("DATE_FORMAT(j.updated_at, '%d-%m-%Y %h:%i %p') as formatted_created_at"),
                    DB::raw($salesOrderDetails
                        ? "COALESCE(sm2.description, sm.description) as item_name"
                        : "sm.description as item_name"
                    )
                )
                ->where(function($query) use ($smartProType, $request) {
                    $query->where('j.type', $smartProType)
                        ->where('j.trans_no', $request->req_id);
                        if ($request->line_id) {
                            $query->where('j.line_id', $request->line_id);
                        }
                });

                // Add the OR condition if sales order details exist
            if ($salesOrderDetails) {
                $commentsQuery->orWhere(function($query) use ($salesOrderDetailsType, $salesOrderDetails, $request, $lineIds) {
                    $query->where('j.type', $salesOrderDetailsType);
                    if ($request->line_id) {
                        $query->where('j.trans_no', $salesOrderDetails->line_id);
                    }elseif (!empty($lineIds)) {
                        $query->whereIn('j.trans_no', $lineIds);
                    } else {
                        // prevent returning all records
                        $query->whereRaw('1 = 0'); // Force no results
                    }
                });
            }

            // Apply pagination
            $perPage = $request->per_page ?? 10;
            $comments = $commentsQuery->orderBy('created_at', 'desc')->paginate($perPage);

            $comments->getCollection()->transform(function ($comment) {
                    if (!empty($comment->file)) {
                        $extension = strtolower(pathinfo($comment->file, PATHINFO_EXTENSION));

                        if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'svg'])) {
                            $comment->file_url = asset('storage/comments/' . $comment->file);
                            $comment->is_image = true;
                        } else {
                            $comment->file_url = asset('storage/comments/' . $comment->file); 
                            $comment->is_image = false;
                        }
                    } else {
                        $comment->file_url = null;
                        $comment->is_image = false;
                    }

                    return $comment;
                });

            return response()->json([
                'data' => $comments->items(),
                'meta' => [
                    'total' => $comments->total(),
                    'per_page' => $comments->perPage(),
                    'current_page' => $comments->currentPage(),
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch comments',
                'message' => 'Failed to fetch comments'
            ], 500);
        }
    }


    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'req_id' => 'required|integer',
                'line_id' => 'nullable|integer',
                'comment' => 'required|string|max:500',
                'file' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx,gif,svg|max:5120',
            ]);

            $type = Requests::DMS_REQUEST;
            $filePath = null;
            if ($request->hasFile('file')) {
                $filename = Str::uuid() . '.' . $request->file('file')->getClientOriginalExtension();
                $request->file('file')->storeAs('comments', $filename, 'public');
                $filePath = $filename; 
            }
            
            JobOrderComments::create([
                'trans_no' => $validated['req_id'],
                'type' => $type,
                'line_id' => $validated['line_id'] ?? null,
                'comment' => $validated['comment'],
                'file' => $filePath,
                'active' => true,
                'created_by' => Auth::user()->id
            ]);

            return response()->json([
                'message' => 'Comment created successfully'
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to create comment',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function getSalesOrderDetailsComments(Request $request)
    {
        $request->validate([
            'order_no' => 'required|integer',
            'line_id' => 'required|integer',
            'per_page' => 'sometimes|integer|min:1|max:100'
        ]);

        try {

            $smartProType = Requests::DMS_REQUEST;
            $salesOrderDetailsType = SalesOrderDetail::ORDER_LINE_ITEM;

            $smartproDetails = DB::table('0_sales_orders as s')
                ->leftJoin('0_sales_order_details as sod', 'sod.order_no', '=', 's.order_no')
                ->where('s.order_no', $request->order_no)
                ->where('sod.id', $request->line_id)
                ->select('s.smart_pro_req_id', 'sod.smart_pro_req_line_id')
                ->first();

            // Build the comments query
            $commentsQuery = DB::table('0_job_order_comments as j')
                ->leftJoin('0_users as u', 'u.id', '=', 'j.created_by')
                ->select('j.*', 'u.real_name as creator_name')
                ->where(function($query) use ($salesOrderDetailsType, $request) {
                    $query->where('j.type', $salesOrderDetailsType)
                        ->where('j.trans_no', $request->line_id);
                });

            // Add the OR condition if sales order details exist
            if ($smartproDetails) {
                $commentsQuery->orWhere(function($query) use ($smartProType, $smartproDetails) {
                    $query->where('j.type', $smartProType)
                        ->where('j.trans_no', $smartproDetails->smart_pro_req_id)
                        ->where('j.line_id', $smartproDetails->smart_pro_req_line_id);
                });
            }

            // Apply pagination
            $perPage = $request->per_page ?? 10;
            $comments = $commentsQuery->orderBy('created_at', 'desc')->paginate($perPage);
            $comments->getCollection()->transform(function ($comment) {
                    if (!empty($comment->file)) {
                        $extension = strtolower(pathinfo($comment->file, PATHINFO_EXTENSION));

                        if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'svg'])) {
                            $comment->file_url = asset('storage/comments/' . $comment->file);
                            $comment->is_image = true;
                        } else {
                            $comment->file_url = asset('storage/comments/' . $comment->file); 
                            $comment->is_image = false;
                        }
                    } else {
                        $comment->file_url = null;
                        $comment->is_image = false;
                    }

                    return $comment;
                });

            return response()->json([
                'data' => $comments->items(),
                'meta' => [
                    'total' => $comments->total(),
                    'per_page' => $comments->perPage(),
                    'current_page' => $comments->currentPage(),
                    'last_page' => $comments->lastPage(),
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch comments',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function storeSalesOrderDetailsComments(Request $request)
    {
        try {
            $validated = $request->validate([
                'line_id' => 'required|integer',
                'comment' => 'required|string|max:500',
                'file' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx,gif,svg|max:5120',
            ]);

            $type = SalesOrderDetail::ORDER_LINE_ITEM;
            $filePath = null;
            if ($request->hasFile('file')) {
                $filename = Str::uuid() . '.' . $request->file('file')->getClientOriginalExtension();
                $request->file('file')->storeAs('comments', $filename, 'public');
                $filePath = $filename; 
            }
            $comment = JobOrderComments::create([
                'trans_no' => $validated['line_id'],
                'type' => $type,
                'line_id' => null,
                'comment' => $validated['comment'],
                'file' => $filePath,
                'active' => true,
                'created_by' => Auth::user()->id
            ]);

            return response()->json([
                'message' => 'Comment created successfully'
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to create comment',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function storeSmartProRequestComments(Request $request)
    {
        try {
            $validated = $request->validate([
                'req_id' => 'required|integer',
                'comment' => 'required|string|max:500',
                'file' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx,gif,svg|max:5120',
            ]);

            $type = Requests::DMS_REQUEST;
            $filePath = null;
            if ($request->hasFile('file')) {
                $filename = Str::uuid() . '.' . $request->file('file')->getClientOriginalExtension();
                $request->file('file')->storeAs('comments', $filename, 'public');
                $filePath = $filename; 
            }
            $comment = JobOrderComments::create([
                'trans_no' => $validated['req_id'],
                'type' => $type,
                'line_id' => null,
                'comment' => $validated['comment'],
                'file' => $filePath,
                'active' => true,
                'created_by' => Auth::user()->id
            ]);

            return response()->json([
                'message' => 'Comment created successfully'
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to create comment',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function getUserRelatedComments(Request $request)
    {
        try {
            $userId = Auth::id();
            $smartProType = Requests::DMS_REQUEST;
            $comments = DB::table('0_job_order_comments as joc')
                ->leftJoin('0_users as u', 'u.id', '=', 'joc.created_by')
                ->leftJoin('0_dms_requests as dr', function($join) use ($smartProType) {
                    $join->on('dr.id', '=', 'joc.trans_no')
                        ->where('joc.type', '=', $smartProType);
                })
                ->select(
                    'joc.*',
                    'u.real_name as creator_name',
                    DB::raw("DATE_FORMAT(joc.updated_at, '%d-%m-%Y %h:%i %p') as formatted_created_at"),
                    'dr.created_by as request_creator_id',
                    'dr.relation_id as request_relation_id',
                    DB::raw("IF(dr.created_by = $userId, 1, 0) as is_my_request"),
                    DB::raw("IF(dr.relation_id = $userId, 1, 0) as is_request_to_me"),
                    DB::raw("IF(joc.created_by = $userId, 1, 0) as is_my_comment")
                )
                ->where(function($query) use ($userId) {
                    $query->where('dr.created_by', $userId)
                        ->orWhere('dr.relation_id', $userId);
                })
                ->orderBy('joc.created_at', 'desc')
                ->take(10)
                ->get()
                ->map(function ($comment) {
                    $comment->is_my_request = (bool) $comment->is_my_request;
                    $comment->is_request_to_me = (bool) $comment->is_request_to_me;
                    $comment->is_my_comment = (bool) $comment->is_my_comment;
                    return $comment;
                });
                
            if ($comments->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'message' => 'No comments found.',
                    'data' => [],
                ], 200);
            }

            return response()->json([
                'success' => true,
                'data' => $comments,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to fetch comments'
            ], 500);
        }
    }
    
}
