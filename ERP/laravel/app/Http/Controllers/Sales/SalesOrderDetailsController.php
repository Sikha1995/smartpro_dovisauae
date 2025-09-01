<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Dms\Requests;
use App\Models\Inventory\StockCategory;
use App\Models\Inventory\StockItem;
use App\Models\Priority;
use App\Models\Sales\Customer;
use App\Models\Sales\CustomerTransaction;
use App\Models\Sales\LineItemTimer;
use App\Models\Sales\SalesMan;
use App\Models\Sales\SalesOrder;
use App\Models\Sales\SalesOrderDetail;
use App\Models\System\Attachment;
use App\Models\System\User;
use App\Permissions;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Str;
use stdClass;
use Yajra\DataTables\QueryDataTable;
use Carbon\Carbon;
use DataTables;

class SalesOrderDetailsController extends Controller {
    /**
     * Shows the index for the sales order details report
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        abort_unless(
            authUser()->hasAnyPermission(
                Permissions::SA_SALES_LINE_VIEW,
                Permissions::SA_SALES_LINE_VIEW_OWN,
                Permissions::SA_SALES_LINE_VIEW_DEP,
            ),
            403
        );

        $salesMans = SalesMan::pluck('salesman_name', 'salesman_code')->toArray();
        $categories = StockCategory::pluck('description', 'category_id')->toArray();
        $stockItems = StockItem::pluck('description', 'stock_id')->toArray();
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
        $assignees = User::authorized(
                [
                    'ALL' => authUser()->hasPermission(Permissions::SA_SALES_LINE_VIEW),
                    'OWN' => authUser()->hasPermission(Permissions::SA_SALES_LINE_VIEW_OWN),
                    'DEP' => authUser()->hasPermission(Permissions::SA_SALES_LINE_VIEW_DEP)
                ]
            )
            ->select('id', 'user_id', 'real_name')
            ->get()
            ->map->append('formatted_name')
            ->pluck('formatted_name', 'id')
            ->toArray();
            
        $priority = Priority::pluck('name', 'id')->toArray();
        $canAssignUser = authUser()->hasPermission(Permissions::SA_ASSIGN_USER_JOB_ORDER_ITEM);

        $inputs = [
            'line_reference' => '',
            'order_reference' => '',
            'debtor_no' => '',
            'salesman_id' => '',
            'assignee_id' => '',
            'category_id' => '',
            'stock_id' => '',
            'transaction_status' => '',
            'invoice_status' => '',
            'order_date_from' => Today(),
            'order_date_till' => Today(),
            'line_narration' => '',
            'priority' => ''
        ];

        $inputs = array_merge(
            $inputs,
            $request->validate($this->validationRules())
        );

        return view('sales.order.details.index', compact(
            'salesMans',
            'assignees',
            'categories',
            'stockItems',
            'statuses',
            'invStatuses',
            'inputs',
            'priority',
            'canAssignUser',
        ));
    }

    /**
     * Returns the validation rules for the main inquiry
     *
     * @return array
     */
    public function validationRules()
    {
        return [
            'line_reference' => 'nullable|regex:/[A-Z0-9\/]*/',
            'order_reference' => 'nullable|regex:/^[A-Z0-9\/]*$/',
            'line_narration' => 'nullable',
            'debtor_no' => 'nullable|integer',
            'salesman_id' => 'nullable|integer',
            'assignee_id' => 'nullable|integer',
            'category_id' => 'nullable|integer',
            'stock_id' => 'nullable|regex:/^[A-Z0-9_\-]*$/',
            'transaction_status' => 'nullable|in:Completed,Work in Progress,Pending,Partially Completed',
            'invoice_status' => 'nullable|in:Invoiced,Not Invoiced',
            'order_date_from' => 'nullable|date_format:'. dateformat(),
            'order_date_till' => 'nullable|date_format:'. dateformat(),
            'priority' => 'nullable|integer'
        ];
    }

    /**
     * Returns the dataTable api for this resource.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function dataTable(Request $request)
    {
        abort_unless(authUser()->hasAnyPermission(
            Permissions::SA_SALES_LINE_VIEW,
            Permissions::SA_SALES_LINE_VIEW_OWN,
            Permissions::SA_SALES_LINE_VIEW_DEP
        ), 403);

        $inputs = $request->validate($this->validationRules());
        $inputs['auth'] = true;
        $dataTable = (new QueryDataTable(DB::query()->fromSub($this->getBuilder($inputs), 't')))
            ->addColumn('total_expense', function ($order) {
                if ($order->qty_not_sent > 0) {
                    return 0;
                }

                return $this->getExpenseFromOrderLine($order);
            })
            ->addColumn('profit', function($order) {
                if ($order->qty_not_sent > 0 || $order->qty_credited > 0) {
                    return 0;
                }

                return $order->total - $this->getExpenseFromOrderLine($order);
            })
            ->addColumn('supp_references', function($order) {
                $references = $this->getExpenses($order)
                    ->map(function ($inv) {
                        return [
                            'type' => $inv->type,
                            'trans_no' => $inv->trans_no,
                            'reference' => $inv->reference,
                        ];
                    })
                    ->toArray();

                return $references;
            })
            ->addColumn('inv_references', function ($order) {
                if ($order->inv_status == 'Not Invoiced') {
                    return [];
                }

                $references = $this->getInvoices($order)
                    ->map(function ($inv) {
                        return [
                            'type' => $inv->type,
                            'trans_no' => $inv->trans_no,
                            'reference' => $inv->reference,
                        ];
                    })
                    ->unique('reference')
                    ->toArray();

                return $references;
            })
            ->addColumn('_isCompletable', function($order) {
                return (
                    authUser()->hasPermission(Permissions::SA_SALESDELIVERY)
                    && $order->qty_not_sent > 0
                    && $order->qty_credited == 0
                );
            })
            ->addColumn('_isExpenseAddable', function($order) {
                return (
                    authUser()->hasPermission(Permissions::SA_SUPPLIERINVOICE)
                    && $order->costing_method == COSTING_METHOD_EXPENSE
                    && $order->qty_not_sent > 0
                    && $order->qty_expensed == 0
                    && $order->qty_credited == 0
                );
            })
            ->addColumn('_canSeeExpenses', function($order) {
                return (
                    authUser()->hasPermission(Permissions::SA_SUPPTRANSVIEW)
                    && $order->qty_expensed > 0
                );
            })
            ->addColumn('_addCustomStatus',function(){
                return (
                    authUser()->hasPermission(Permissions::SA_DMS_CUSTOM_WORK_STATUS_ON_SALES_ORDER_DETAILS)
                );
            })
            ->addColumn('_addComments',function(){
                return (
                authUser()->hasPermission(Permissions::SA_COMMENTS_ON_SALES_ORDER_DETAILS)
                );
            })
            ->addColumn('_makeInvoice',function(){
                return (
                authUser()->hasPermission(Permissions::SA_SALES_LINE_CREATE_INVOICE)
                );
            })
            ->addColumn('_assignUser',function(){
                return (
                authUser()->hasPermission(Permissions::SA_ASSIGN_USER_JOB_ORDER_ITEM)
                );
            })
            ->rawColumns(['supp_references', 'inv_references']);

        return $dataTable->toJson();
    }

    /**
     * Returns the sales report data
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function salesReport(Request $request)
    {
        $inputs = $request->validate($this->validationRules());
        $user = authUser();
        $canAddStatus = $user->hasPermission(Permissions::SA_DMS_CUSTOM_WORK_STATUS_ON_SALES_ORDER_DETAILS);
        $data = $this->getSalesOrderReportData($inputs);
        return response()->json([
            'data' => $data,
            'permissions' => [
                'canAddStatus' => $canAddStatus,
            ],
        ]);
    }

    private function getSalesOrderReportData(array $inputs)
    {
        $inputs['auth'] = false; 
        $builder = $this->getBuilder($inputs);

        $perPage = $inputs['per_page'] ?? 12;


        
        $paginator = DB::query()
            ->fromSub($builder, 't')
            ->paginate($perPage);

        $paginator->getCollection()->transform(function ($order) {
            $order->total_expense = $order->qty_not_sent > 0 ? 0 : $this->getExpenseFromOrderLine($order);

            $order->profit = ($order->qty_not_sent > 0 || $order->qty_credited > 0)
                ? 0
                : $order->total - $this->getExpenseFromOrderLine($order);

            $order->supp_references = $this->getExpenses($order)->map(function ($inv) {
                return [
                    'type' => $inv->type,
                    'trans_no' => $inv->trans_no,
                    'reference' => $inv->reference,
                ];
            })->toArray();

            $order->inv_references = $order->inv_status === 'Not Invoiced'
                ? []
                : $this->getInvoices($order)->map(function ($inv) {
                    return [
                        'type' => $inv->type,
                        'trans_no' => $inv->trans_no,
                        'reference' => $inv->reference,
                    ];
                })->unique('reference')->toArray();

            return $order;
        });

        return $paginator;
    }

    
    /**
     * Get the expense from the order line
     *
     * @param  stdClass $line
     * @return float
     */
    public function getExpenseFromOrderLine($line)
    {
        if ($line->costing_method == COSTING_METHOD_EXPENSE) {
            return $this->getExpenses($line)->sum('total_tax_free_price') ?: 0;
        }

        else if ($line->mb_flag == STOCK_TYPE_SERVICE) {
            return $line->expense;
        }

        else if ($line->mb_flag != STOCK_TYPE_FIXED_ASSET) {
            return $line->qty_not_sent > 0
                ? 0
                : ($this->getCompletions($line)->sum('total_standard_cost') ?: 0);
        }

        return 0;
    }

    /**
     * Returns the dataTable api for this resource.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function expensesDataTable(Request $request)
    {
        abort_unless(
            authUser()->hasPermission(Permissions::SA_SUPPTRANSVIEW),
            403
        );

        $inputs = $request->validate([
            'line_reference' => 'required|regex:/^[A-Z0-9\/]*/',
        ]);

        $dataTable = (new QueryDataTable(DB::query()->fromSub($this->expenseQuery($inputs), 't')));

        return $dataTable->toJson();
    }

    /**
     * Get expenses against the row if any
     *
     * @param stdClass $row
     * @return stdClass[]|\Illuminate\Support\Collection
     */
    private function getExpenses($row)
    {
        return Cache::store('array')->rememberForever(
            "order.details.{$row->line_reference}.expenses",
            function () use ($row) {
                return $this->expenseQuery(['line_reference' => $row->line_reference])->get();
            }
        );
    }

    /**
     * Get the completions against the row if any
     *
     * @param stdClass $row
     * @return stdClass[]|\Illuminate\Support\Collection
     */
    private function getCompletions($row)
    {
        return Cache::store('array')->rememberForever(
            "order.details.{$row->line_reference}.completions",
            function () use ($row) {
                return $this->completionQuery(['line_reference' => $row->line_reference])->get();
            }
        );
    }

    /**
     * Get the invoices against the row if any
     *
     * @param stdClass $row
     * @return stdClass[]|\Illuminate\Support\Collection
     */
    private function getInvoices($row)
    {
        return Cache::store('array')->rememberForever(
            "order.details.{$row->line_reference}.invoices",
            function () use ($row) {
                return $this->invoicesQuery(['line_reference' => $row->line_reference])->get();
            }
        );
    }

    /**
     * Returns the builder instance for querying sales order details
     *
     * @param array $filters
     * @return \Illuminate\Database\Query\Builder
     */
    public function getBuilder($filters = [])
    {
        $query = DB::table('0_sales_order_details as sod')
            ->leftJoin('0_sales_orders as so', function (JoinClause $join) {
                $join->on('so.order_no', 'sod.order_no')
                    ->on('so.trans_type', 'sod.trans_type');
            })
            ->leftJoin('0_debtors_master as dm', 'dm.debtor_no', 'so.debtor_no')
            ->leftJoin('0_stock_master as sm', 'sm.stock_id', 'sod.stk_code')
            ->leftJoin('0_stock_category as sc', 'sm.category_id', 'sc.category_id')
            ->leftJoin('0_salesman as salesman', 'salesman.salesman_code', 'dm.salesman_id')
            ->leftJoin('0_debtor_trans_details as inv', function ($join) {
                $join->on('inv.line_reference', 'sod.line_reference')
                    ->where('inv.debtor_trans_type', CustomerTransaction::INVOICE)
                    ->where('inv.quantity', '<>', '0');
            })
            ->leftJoin('0_users as asgn', function ($join) {
                $join->whereRaw('ifnull(sod.assignee_id, sod.created_by) = asgn.id');
            })
            ->leftJoin(DB::raw("(SELECT line_id, MAX(id) as max_id 
                    FROM 0_custom_status_updates 
                    WHERE type = " . Requests::DMS_REQUEST . " 
                    GROUP BY line_id) as latest_csu_line"), function ($join) {
                $join->on('latest_csu_line.line_id', '=', 'sod.smart_pro_req_line_id');
            })
            ->leftJoin('0_custom_status_updates as csu_line', 'csu_line.id', '=', 'latest_csu_line.max_id')
            ->leftJoin('0_custom_work_status as cws_line', function ($join) {
                $join->on('cws_line.id', '=', 'csu_line.status')
                    ->where('cws_line.active', '=', 1);
            })
            ->leftJoin('0_dms_requests as dms', 'dms.id','so.smart_pro_req_id')
            ->leftJoin('0_priority_levels as pl', 'pl.id','sod.priority')
            ->where('sod.quantity', '<>', 0)
            ->where('so.reference', '<>', 'auto')
            ->where('sod.trans_type', SalesOrder::ORDER)
            ->groupBy('sod.id');

        $query->addSelect(
            'sod.*',
            'inv.qty_done as qty_credited',
            'sm.costing_method',
            'sm.mb_flag',
            'sc.dflt_pending_cogs_act as deferred_cogs_account',
            'sod.stk_code as stock_id',
            'so.dimension_id',
            'so.ord_date as order_date',
            'so.reference as order_reference',
            'sod.ref_name as line_narration',
            'sm.description as stock_name',
            DB::raw("concat_ws(' - ', asgn.user_id, nullif(asgn.real_name, '')) as formatted_assignee_name"),
            DB::raw("concat_ws(' - ', sod.stk_code, sm.description) as formatted_stock_name"),
            'sc.description as category_name',
            'dm.debtor_ref as customer_ref',
            'dm.name as customer_name',
            DB::raw("concat_ws(' - ', dm.debtor_ref, dm.name) as formatted_customer_name"),
            'salesman.salesman_name',
            'so.transacted_at',
            DB::raw(
                "("
                    . "("
                        . "+ sod.unit_price"
                        . "+ sod.returnable_amt"
                        . "+ sod.extra_srv_chg"
                        . "- if(so._tax_included, sod._unit_tax, 0)"
                    . ") * sod.quantity"
                .") as taxable_amount"
            ),
            DB::raw(
                "("
                    . "("
                        . "+ sod.govt_fee"
                        . "+ sod.bank_service_charge"
                        . "+ sod.bank_service_charge_vat"
                        . "- sod.returnable_amt"
                    . ") * sod.quantity"
                .") as non_taxable_amount"
            ),
            DB::raw(
                "("
                    . "("
                        . "+ sod.govt_fee"
                        . "+ sod.bank_service_charge"
                        . "+ sod.bank_service_charge_vat"
                        . "+ sod.pf_amount"
                        . "- sod.returnable_amt"
                        . "- sod.receivable_commission_amount"
                    . ") * sod.quantity"
                .") as expense"
            ),
            DB::raw(
                "("
                    . "("
                        . "+ sod.unit_price"
                        . "+ sod.govt_fee"
                        . "+ sod.bank_service_charge"
                        . "+ sod.bank_service_charge_vat"
                        . "- if(so._tax_included, sod._unit_tax, 0)"
                    . ") * sod.quantity"
                .") as total"
            ),
            DB::raw(
                "("
                    . " CASE"
                        . " WHEN inv.qty_done > 0 THEN 'Cancelled'"
                        . " WHEN sod.qty_not_sent = 0 THEN 'Completed'"
                        . " WHEN sod.qty_expensed > 0 THEN 'Work in Progress'"
                        . " WHEN sod.qty_sent = 0 THEN 'Pending'"
                        . " WHEN sod.qty_sent > 0 and sod.qty_not_sent != 0 THEN 'Partially Completed'"
                    . " END"
                .") as status"
            ),
            DB::raw("if(count(inv.id) > 0, 'Invoiced', 'Not Invoiced') as inv_status"),
            'so.smart_pro_req_id','dms.comments as smartpro_comments',
            'dms.reference as reference',
            DB::raw("cws_line.name as custom_work_status"),
            DB::raw("cws_line.color as status_color"),
            'pl.name as priority_level','pl.color as priority_color'
        );

        if (!empty($filters['line_reference'])) {
            $query->where('sod.line_reference', $filters['line_reference']);
        }

        if (!empty($filters['order_reference'])) {
            $query->where('so.reference', $filters['order_reference']);
        }

        if(empty($filters['line_reference']) && empty($filters['order_reference']))
        {
            if (!empty($filters['debtor_no'])) {
                $query->where('so.debtor_no', $filters['debtor_no']);
            }

            if (!empty($filters['salesman_id'])) {
                $query->where('dm.salesman_id', $filters['salesman_id']);
            }

            if (!empty($filters['order_date_from'])) {
                $query->where('so.ord_date', '>=', date2sql($filters['order_date_from']));
            }

            if (!empty($filters['order_date_till'])) {
                $query->where('so.ord_date', '<=', date2sql($filters['order_date_till']));
            }

        }

        if(empty($filters['line_reference'])) {

            if (!empty($filters['category_id'])) {
                $query->where('sc.category_id', $filters['category_id']);
            }

            if (!empty($filters['stock_id'])) {
                $query->where('sod.stk_code', $filters['stock_id']);
            }

            if (!empty($filters['line_narration'])) {
                $query->where('sod.ref_name', 'like', '%'.$filters['line_narration'].'%');
            }

            if (!empty($filters['transaction_status'])) {
                switch ($filters['transaction_status']) {
                    case 'Completed':
                        $query->where('sod.qty_not_sent', 0);
                        break;
                    case 'Partially Completed':
                        $query->whereRaw('(sod.qty_sent > 0 and sod.qty_not_sent != 0)');
                        break;
                    case 'Work in Progress':
                        $query->whereRaw('(sod.qty_expensed > 0 and sod.qty_sent = 0)');
                        break;
                    case 'Pending':
                        $query->whereRaw('(sod.qty_sent = 0 and sod.qty_expensed = 0)');
                        break;
                }
            }

            if (!empty($filters['invoice_status'])) {
                switch ($filters['invoice_status']) {
                    case 'Invoiced':
                    case 'Not Invoiced':
                        $query->having('inv_status', $filters['invoice_status']);
                        break;
                }
            }

            if (!empty($filters['assignee_id'])) {
                $query->whereRaw('ifnull(sod.assignee_id, sod.created_by) = ?', [$filters['assignee_id']]);
            }
        }

        if (!empty($filters['auth'])) {
            $authUser = authUser();

            $canAccess = [
                'ALL' => $authUser->hasPermission(Permissions::SA_SALES_LINE_VIEW),
                'OWN' => $authUser->hasPermission(Permissions::SA_SALES_LINE_VIEW_OWN),
                'DEP' => $authUser->hasPermission(Permissions::SA_SALES_LINE_VIEW_DEP),
            ];

            if (!$canAccess['ALL']) {
                $query->whereRaw(
                    'ifnull(sod.assignee_id, sod.created_by) in (select id from 0_users where dflt_dimension_id = ?)',
                    [$authUser->dflt_dimension_id]
                );

                if (!$canAccess['DEP']) {
                    $query->whereRaw(
                        'ifnull(sod.assignee_id, sod.created_by) = ?',
                        [$authUser->id, $authUser->id]
                    );
                }
            }
        }
        
        if (!empty($filters['priority'])) {
                $query->where('sod.priority', [$filters['priority']]);
            }

        return $query;
    }

    /**
     * Returns the builder instance for querying expense
     *
     * @param array $filters
     * @return \Illuminate\Database\Query\Builder
     */
    public function expenseQuery($filters = [])
    {
        $query = DB::table('0_supp_invoice_items as inv_item')
            ->leftJoin('0_supp_trans as inv', function (JoinClause $join) {
                $join->on('inv_item.supp_trans_type', 'inv.type')
                    ->whereColumn('inv_item.supp_trans_no', 'inv.trans_no');
            })
            ->leftJoin('0_suppliers as supp', 'supp.supplier_id', 'inv.supplier_id')
            ->leftJoin('0_stock_master as sm', 'sm.stock_id', 'inv_item.stock_id')
            ->leftJoin('0_stock_category as sc', 'sc.category_id', 'sm.category_id')
            ->where('inv_item.quantity', '<>', 0)
            ->select(
                "inv.type",
                "inv.trans_no",
                "inv.reference",
                "inv.supp_reference",
                "inv.tran_date",
                "inv_item.stock_id",
                DB::raw("concat_ws(' - ', supp.supp_ref, supp.supp_name) as formatted_supplier_name"),
                "sm.mb_flag",
                "inv_item.description as stock_description",
                DB::raw(
                    "("
                        . " + inv_item.unit_price"
                        . " - if(inv.tax_included, inv_item.unit_tax, 0)"
                    . ") as tax_free_unit_price"
                ),
                "inv_item.quantity",
                DB::raw(
                    "("
                        . "("
                            . " + inv_item.unit_price"
                            . " - if(inv.tax_included, inv_item.unit_tax, 0)"
                        . ") * inv_item.quantity"
                    .") as total_tax_free_price"
                )
            );

        if (!empty($filters['line_reference'])) {
            $query->where('inv_item.so_line_reference', $filters['line_reference']);
        }

        return $query;
    }

    /**
     * Returns the builder instance for querying completions
     *
     * @param array $filters
     * @return \Illuminate\Database\Query\Builder
     */
    public function completionQuery($filters = [])
    {
        $query = DB::table('0_debtor_trans_details as dtd')
            ->leftJoin('0_debtor_trans as dt', function (JoinClause $join) {
                $join->on('dt.type', 'dtd.debtor_trans_type')
                    ->whereColumn('dt.trans_no', 'dtd.debtor_trans_no');
            })
            ->where('dtd.quantity', '<>', 0)
            ->where('dtd.debtor_trans_type', CustomerTransaction::DELIVERY);

        $query->select(
            'dtd.*',
            'dt.type',
            'dt.trans_no',
            'dt.tran_date',
            'dt.reference',
            DB::raw(
                "("
                    . "("
                        . "+ dtd.unit_price"
                        . "+ dtd.returnable_amt"
                        . "+ dtd.extra_srv_chg"
                        . "- if(dt.tax_included, dtd.unit_tax, 0)"
                    . ") * dtd.quantity"
                .") as taxable_amount"
            ),
            DB::raw(
                "("
                    . "("
                        . "+ dtd.govt_fee"
                        . "+ dtd.bank_service_charge"
                        . "+ dtd.bank_service_charge_vat"
                        . "- dtd.returnable_amt"
                    . ") * dtd.quantity"
                .") as non_taxable_amount"
            ),
            DB::raw(
                "("
                    . "("
                        . "+ dtd.unit_price"
                        . "+ dtd.govt_fee"
                        . "+ dtd.bank_service_charge"
                        . "+ dtd.bank_service_charge_vat"
                        . "- if(dt.tax_included, dtd.unit_tax, 0)"
                    . ") * dtd.quantity"
                .") as tax_free_total"
            ),
            DB::raw("(dtd.standard_cost * dtd.quantity) as total_standard_cost"),
        );

        if ($filters['line_reference']) {
            $query->where('dtd.line_reference', $filters['line_reference']);
        }

        return $query;
    }

    /**
     * Returns the builder instance for querying invoices
     *
     * @param array $filters
     * @return \Illuminate\Database\Query\Builder
     */
    public function invoicesQuery($filters = [])
    {
        $query = DB::table('0_debtor_trans_details as dtd')
            ->leftJoin('0_debtor_trans as dt', function (JoinClause $join) {
                $join->on('dt.type', 'dtd.debtor_trans_type')
                    ->whereColumn('dt.trans_no', 'dtd.debtor_trans_no');
            })
            ->where('dtd.quantity', '<>', 0)
            ->where('dtd.debtor_trans_type', CustomerTransaction::INVOICE);

        $query->select(
            'dtd.*',
            'dt.type',
            'dt.trans_no',
            'dt.tran_date',
            'dt.reference',
            DB::raw(
                "("
                    . "("
                        . "+ dtd.unit_price"
                        . "+ dtd.returnable_amt"
                        . "+ dtd.extra_srv_chg"
                        . "- if(dt.tax_included, dtd.unit_tax, 0)"
                    . ") * dtd.quantity"
                .") as taxable_amount"
            ),
            DB::raw(
                "("
                    . "("
                        . "+ dtd.govt_fee"
                        . "+ dtd.bank_service_charge"
                        . "+ dtd.bank_service_charge_vat"
                        . "- dtd.returnable_amt"
                    . ") * dtd.quantity"
                .") as non_taxable_amount"
            ),
            DB::raw(
                "("
                    . "("
                        . "+ dtd.unit_price"
                        . "+ dtd.govt_fee"
                        . "+ dtd.bank_service_charge"
                        . "+ dtd.bank_service_charge_vat"
                        . "- if(dt.tax_included, dtd.unit_tax, 0)"
                    . ") * dtd.quantity"
                .") as tax_free_total"
            )
        );

        if ($filters['line_reference']) {
            $query->where('dtd.line_reference', $filters['line_reference']);
        }

        return $query;
    }

    /**
     * Find the undelivered order items
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function undeliveredOrderItemsSelect2(Request $request)
    {
        $inputs = $request->validate([
            'term' => 'nullable',
            'page' => 'nullable|integer|min:1'
        ]);

        $pageLength = 25;
        $page = $inputs['page'] ?? 1;
        $builder = DB::query()
            ->select(
                'sod.line_reference as id',
                DB::raw(
                    "concat_ws("
                        . "' - '"
                        . ", nullif(sod.line_reference, '')"
                        . ", nullif(so.reference, '')"
                        . ", nullif(dm.debtor_ref, '')"
                        . ", nullif(so.contact_phone, '')"
                        . ", ifnull(nullif(so.display_customer, ''), nullif(dm.name, ''))"
                        . ", nullif(sod.stk_code, '')"
                        . ", nullif(round("
                            . "  sod.unit_price"
                            . "+ sod.returnable_amt"
                            . "+ sod.receivable_commission_amount"
                            . ", 2), ''"
                        . ")"
                        . ", nullif(round("
                            . "    sod.govt_fee"
                            . "+ sod.bank_service_charge"
                            . "+ sod.bank_service_charge_vat"
                            . ", 2), ''"
                        . ")"
                        . ", nullif(sod.description, '')"
                    . ") as `text`"
                )
            )
            ->from('0_sales_order_details as sod')
            ->leftJoin('0_sales_orders as so', function (JoinClause $join) {
                $join->on('so.order_no', 'sod.order_no')
                    ->on('so.trans_type', 'sod.trans_type');
            })
            ->leftJoin('0_stock_master as sm', 'sm.stock_id', 'sod.stk_code')
            ->leftJoin('0_debtors_master as dm', 'dm.debtor_no', 'so.debtor_no')
            ->where('sod.quantity', '<>', 0)
            ->where('sod.qty_sent', 0)
            ->where('sm.costing_method', COSTING_METHOD_EXPENSE)
            ->where('sod.trans_type', SalesOrder::ORDER);

        if (!empty($inputs['term'])) {
            $q = "%{$inputs['term']}%";
            $q2 = "\\b{$inputs['term']}";
            $builder->where(function ($query) use ($q, $q2) {
                $query->where('sod.line_reference', 'like', $q)
                    ->orWhere('dm.debtor_ref', 'like', $q)
                    ->orWhere('so.contact_phone', 'like', $q)
                    ->orWhere('sod.stk_code', 'like', $q)
                    ->orWhereRaw('`sod`.`description` REGEXP ?', [$q2])
                    ->orWhereRaw("ifnull(nullif(`so`.`display_customer`, ''), `dm`.`name`) REGEXP ?", [$q2]);
            });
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

    public function uploadDocuments(Request $request)
    {
        $validated = $request->validate([
            'files.*' => 'required|file|mimes:jpeg,jpg,png,gif,pdf|max:2048',
            'job_details_id' => 'required|integer',
            'description' => 'nullable|string',
        ]);
         if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {

                $uniqueName = Str::random(40) . '.' . $file->getClientOriginalExtension();

                // Insert the document record into the database
                Attachment::create([
                    'description' => $validated['description'] ?? '',
                    'type_no' => SalesOrderDetail::ORDER_LINE_ITEM,
                    'trans_no' => $validated['job_details_id'],
                    'tran_date' => now(),
                    'unique_name' => $uniqueName,
                    'filename' => $file->getClientOriginalName(),
                    'filesize' => $file->getSize(),
                    'filetype' => $file->getMimeType(),
                    'created_by' => Auth::user()->id,
                    'created_at' => now()
                ]);

                // Store the file in the storage folder, using public disk for public storage
                $path = $file->storeAs('attachments', $uniqueName, 'public');
            }
            return response()->json([
                'success' => true,
                'status' => 200,
                'message' => 'Document uploaded successfully.',
            ], 200);

        }else{
            return response()->json([
                'success' => false,
                'status' => 422,
                'error' => 'Please upload file'
            ], 422);
        }
    }


    public function getUploadedFiles(Request $request)
    {
        $type = SalesOrderDetail::ORDER_LINE_ITEM;
        $request->validate([
            'id' => 'required|integer',
        ]);
        $transNo = $request->input('id');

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

        return response()->json(['uploadedFiles' => $files]);
    }

    public function viewDocuments(Request $request){

        $detailsType = SalesOrderDetail::ORDER_LINE_ITEM;
        $orderType = SalesOrder::ORDER;
        $validated = $request->validate([
            'job_id' => 'required|integer',
        ]);
        $jobId = $validated['job_id'];
        $orderDetailIds = DB::table('0_sales_order_details as s')
            ->where('s.order_no', $jobId)
            ->pluck('id')
            ->implode(',');
        $idsArray = explode(',', $orderDetailIds);
        $attachment = DB::table('0_attachments as a')
            ->where(function($query) use ($jobId,$orderType) {
                $query->where('a.type_no', $orderType)
                    ->where('a.trans_no', $jobId);
            })
            ->orWhere(function($query) use ($idsArray,$detailsType) {
                $query->where('a.type_no', $detailsType)
                    ->whereIn('a.trans_no', $idsArray);
            })
            ->get();
        $attachments = [];
        if ($attachment->isNotEmpty()) {
            $attachments = $attachment->map(function ($doc) {
                $doc->document_url =asset('storage/attachments/' . $doc->unique_name);
                return $doc;
            });
        }
        $response = [
            'attachments' => $attachments,
            'documents' => '', //to handle for both smart_pro and job order in frontend
        ];

        return response()->json([
            'success' => true,
            'message' => 'Documents retrieved successfully',
            'data' => $response
        ]);

    }

    public function storeTimer(Request $request)
    {
        $request->validate([
            'trans_type' => 'required|integer',
            'trans_id'   => 'required|integer',
            'action'     => 'required|in:start,stop',
        ]);

        $transType = $request->trans_type;
        $transId = $request->trans_id;
        $userId = auth()->id();

        if ($request->action === 'start') {
            $timer = LineItemTimer::create([
                'trans_type' => $transType,
                'trans_id'   => $transId,
                'start_time' => now(),
                'status'     => 'Running',
                'created_by' => $userId,
            ]);

            return response()->json(['status' => 'started', 'timer_id' => $timer->id]);
        }

        if ($request->action === 'stop') {
            $timer = LineItemTimer::where([
                    ['trans_type', '=', $transType],
                    ['trans_id', '=', $transId],
                    ['created_by', '=', $userId],
                ])
                ->whereNull('end_time')
                ->orderByDesc('start_time')
                ->first();

            if (!$timer) {
                return response()->json(['status' => 'error', 'message' => 'No active timer found.'], 404);
            }

            $now = Carbon::now();
            $start = Carbon::parse($timer->start_time);
            $duration = $start->diffInSeconds($now);

            $timer->update([
                'end_time' => $now,
                'duration' => $duration,
                'status'   => 'Stopped',
            ]);

            return response()->json([
                'status' => 'stopped',
                'duration' => gmdate("H:i:s", $duration),
            ]);
        }
    }

    public function getRunningTimer(Request $request)
    {
        $runningTimer = LineItemTimer::where('created_by', auth()->id())
            ->where('status', 'Running')
            ->orderByDesc('start_time')
            ->first();

        if (!$runningTimer) {
            return response()->json(null);
        }

        return response()->json([
            'trans_type' => $runningTimer->trans_type,
            'trans_id'   => $runningTimer->trans_id,
            'start_time' => $runningTimer->start_time,
        ]);
    }

    public function getTotalDuration(Request $request)
    {
        $request->validate([
            'trans_id' => 'required|integer',
            'trans_type' => 'required|integer',
        ]);

        $totalSeconds = DB::table('0_line_item_timer')
            ->where('created_by', auth()->id())
            ->where('trans_id', $request->trans_id)
            ->where('trans_type', $request->trans_type)
            ->where('status', 'Stopped')
            ->sum('duration');

        return response()->json([
            'total_seconds' => $totalSeconds
        ]);
    }
    public function history(Request $request)
    {
        $request->validate([
            'trans_id' => 'required|integer',
            'trans_type' => 'required|integer',
        ]);

        $history = DB::table('0_line_item_timer')
                ->where('created_by', auth()->id())
                ->where('trans_id', $request->trans_id)
                ->where('trans_type', $request->trans_type)
                ->where('status', 'Stopped')
                ->orderByDesc('start_time')
                ->paginate();

        return response()->json([
            'data' => $history->items(),
            'next_page' => $history->currentPage() < $history->lastPage() ? $history->currentPage() + 1 : null
        ]);
    }
    public function priorityLineItems(Request $request)
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_MANAGE_PRIORITY_ITEM_LIST_ON_ERP),403);
        $date = $request->input('priorityDate') ?? now()->format('d-M-Y');
        $formattedDate = date2sql($date);
        $lineItemDurations = DB::table('0_line_item_timer')
            ->select('trans_type', 'trans_id', DB::raw('SUM(duration) as total_duration'))
            ->groupBy('trans_type', 'trans_id');

        $salesOrderDetails = DB::table('0_sales_order_details as sod')
            ->select('sod.*')
            ->when(authUser()->hasPermission(Permissions::SA_MANAGE_PRIORITY_TRANSACTION_OWN), function ($q) {
                $q->where('sod.assignee_id', authUser()->id);
            });

        $query = DB::table('0_priority_levels as pl')
            ->leftJoinSub($salesOrderDetails, 'sod', 'sod.priority', '=', 'pl.id')
            ->leftJoin('0_sales_orders as so', 'so.order_no', '=', 'sod.order_no')
            ->leftJoinSub($lineItemDurations, 'lit_sum', function ($join) {
                $join->on('lit_sum.trans_type', '=', 'sod.trans_type')
                    ->on('lit_sum.trans_id', '=', 'sod.id');
            });
            
        $results = $query->select(
            'pl.id',
            'pl.name as priority',
            'pl.color as color',
            DB::raw("
                COUNT(DISTINCT CASE 
                    WHEN DATE(so.ord_date) = '$formattedDate' THEN sod.id 
                    ELSE NULL 
                END) as line_items_count
            "),
            DB::raw("
                COUNT(DISTINCT CASE 
                    WHEN DATE(so.ord_date) = '$formattedDate' 
                        AND lit_sum.total_duration > pl.estimated_time 
                    THEN sod.id 
                    ELSE NULL 
                END) as exceeded
            ")
        )
        ->groupBy('pl.id', 'pl.name', 'pl.estimated_time')
        ->get();

        return response()->json(['data'=>$results]);
    }

    public function detailsPage(Request $request)
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_MANAGE_PRIORITY_ITEM_LIST_REPORT_ON_ERP),403);
        $priority = Priority::pluck('name', 'id')->toArray();
        $customers = Customer::pluck('name','debtor_ref')->toArray();
        $date = $request->input('date') ?? Today();
        $inputs = [
            'debtor_no' => '',
            'req_date_from' => $date,
            'req_date_till' => $date,
            'priority' => ''
        ];

        $inputs = array_merge(
            $inputs,
            $request->validate($this->validationRules())
        );
        
        return view('reports.priorityLineItems.priorityLineItems', compact(
            'inputs',
            'priority',
            'date',
            'customers'
        ));
    }
    
    public function priorityLineItemsDetailed(Request $request)
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_MANAGE_PRIORITY_ITEM_LIST_REPORT_ON_ERP),403);

        $from = $request->input('req_date_from');
        $till = $request->input('req_date_till');
        $debtorNo = $request->input('debtor_no');
        $priority = $request->input('priority');

        // Subquery for summing durations
        $lineItemDurations = DB::table('0_line_item_timer')
            ->select(
                'trans_type',
                'trans_id',
                DB::raw("
                    SUM(
                        CASE 
                            WHEN end_time IS NOT NULL 
                                THEN TIMESTAMPDIFF(SECOND, start_time, end_time)
                            ELSE TIMESTAMPDIFF(SECOND, start_time, '" . now()->toDateTimeString() . "')
                        END
                    ) as total_duration
                "),
                DB::raw("
                    SUM(CASE WHEN end_time IS NULL THEN 1 ELSE 0 END) as running_flag
                ")
            )
            ->groupBy('trans_type', 'trans_id');

        $sodSubquery = DB::table('0_sales_order_details as sod')
            ->when(authUser()->hasPermission(Permissions::SA_MANAGE_PRIORITY_TRANSACTION_OWN), function ($q) {
                $q->where('sod.assignee_id', authUser()->id);
            });

        $baseQuery = DB::query()->fromSub($sodSubquery, 'sod')
            ->join('0_sales_orders as so', function ($join) {
                $join->on('so.order_no', '=', 'sod.order_no')
                    ->on('so.trans_type', '=', 'sod.trans_type');
            })
            ->join('0_debtors_master as dm', 'dm.debtor_no', '=', 'so.debtor_no')
            ->leftJoin('0_stock_master as sm', 'sm.stock_id', '=', 'sod.stk_code')
            ->leftJoin('0_users as u', DB::raw('IFNULL(sod.assignee_id, sod.created_by)'), '=', 'u.id')
            ->leftJoin('0_priority_levels as pl', 'pl.id', '=', 'sod.priority')
            ->leftJoinSub($lineItemDurations, 'lit_sum', function ($join) {
                $join->on('lit_sum.trans_type', '=', 'sod.trans_type')
                    ->on('lit_sum.trans_id', '=', 'sod.id');
            })
            ->where('so.trans_type', SalesOrder::ORDER)
            ->whereNotNull('sod.priority');
            if (!empty($from)) {
                $baseQuery->where('so.ord_date', '>=', date2sql($from));
            }

            if (!empty($till)) {
                $baseQuery->where('so.ord_date', '<=', date2sql($till));
            }

            if ($debtorNo) {
                $baseQuery->where('dm.debtor_ref', $debtorNo);
            }

            if ($priority) {
                $baseQuery->where('sod.priority', $priority);
            }
            $baseQuery->select([
                'so.reference',
                'sod.line_reference',
                DB::raw("CONCAT(dm.debtor_ref, ' - ', dm.name) as customer"),
                DB::raw("CONCAT(sod.stk_code, ' - ', sm.description) as service"),
                DB::raw("CONCAT(u.user_id, ' - ', IFNULL(u.real_name, '')) as assignee"),
                'pl.name as priority',
                'pl.color as priority_color',
                'pl.estimated_time',
                DB::raw("IFNULL(lit_sum.total_duration, 0) as total_duration"),
                DB::raw("
                    CASE 
                        WHEN lit_sum.running_flag > 0 THEN 'In Progress'
                        WHEN IFNULL(lit_sum.total_duration, 0) > pl.estimated_time THEN 'Delayed'
                        ELSE 'On Time'
                    END as status
                ")
            ]);

        $query = DB::table(DB::raw("({$baseQuery->toSql()}) as sub"))
            ->mergeBindings($baseQuery);
           
        return DataTables::of($query)
            ->addIndexColumn()
            ->editColumn('estimated_time', function($row) {
                $seconds = $row->estimated_time ?? 0;
                $days = floor($seconds / 86400);
                $time = gmdate("H:i:s", $seconds % 86400);

                return ($days > 0 ? str_pad($days, 2, '0', STR_PAD_LEFT) . 'd ' : '') . $time;
            })
            ->editColumn('total_duration', function($row) {
                $seconds = $row->total_duration ?? 0;
                $days = floor($seconds / 86400);
                $time = gmdate("H:i:s", $seconds % 86400);
                return ($days > 0 ? str_pad($days, 2, '0', STR_PAD_LEFT) . 'd ' : '') . $time;
            })
            ->filterColumn('customer', function ($query, $keyword) {
                $query->whereRaw("LOWER(customer) LIKE ?", ["%" . strtolower($keyword) . "%"]);
            })
            ->filterColumn('service', function ($query, $keyword) {
                $query->whereRaw("LOWER(service) LIKE ?", ["%" . strtolower($keyword) . "%"]);
            })
            ->filterColumn('assignee', function ($query, $keyword) {
                $query->whereRaw("LOWER(assignee) LIKE ?", ["%" . strtolower($keyword) . "%"]);
            })
            ->filterColumn('priority', function ($query, $keyword) {
                $query->whereRaw("LOWER(priority) LIKE ?", ["%" . strtolower($keyword) . "%"]);
            })
            ->filterColumn('status', function ($query, $keyword) {
                $query->whereRaw("LOWER(status) LIKE ?", ["%" . strtolower($keyword) . "%"]);
            })
            ->make(true);
    }

    public function jobOrderItemdetailsPage(Request $request)
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_MANAGE_PRIORITY_ITEM_LIST_REPORT_ON_ERP),403);
        $priority = Priority::pluck('name', 'id')->toArray();
        $customers = Customer::pluck('name','debtor_ref')->toArray();
        $date = $request->input('date') ?? Today();
        $inputs = [
            'debtor_no' => '',
            'req_date_from' => $date,
            'req_date_till' => $date,
            'priority' => '',
            'assignee_id' => '',
            'line_reference' => '',
            'order_reference' => '',
        ];
        $assignees = User::authorized(
                        [
                            'ALL' => authUser()->hasPermission(Permissions::SA_SALES_LINE_VIEW),
                            'OWN' => authUser()->hasPermission(Permissions::SA_SALES_LINE_VIEW_OWN),
                            'DEP' => authUser()->hasPermission(Permissions::SA_SALES_LINE_VIEW_DEP)
                        ]
                    )
                    ->select('id', 'user_id', 'real_name')
                    ->get()
                    ->map->append('formatted_name')
                    ->pluck('formatted_name', 'id')
                    ->toArray();

        $inputs = array_merge(
            $inputs,
            $request->validate($this->validationRules())
        );
         
        return view('reports.jobOrderItems.jobOrderItems', compact(
            'inputs',
            'priority',
            'date',
            'customers',
            'assignees'
        ));
    }

    public function jobOrderItemsDetailed(Request $request)
    {
        $from = $request->input('req_date_from');
        $till = $request->input('req_date_till');
        $debtorNo = $request->input('debtor_no');
        $priority = $request->input('priority');
        $orderReference = $request->input('order_reference');
        $assignee_id = $request->input('assignee_id');

        // Subquery for summing durations
        $lineItemDurations = DB::table('0_line_item_timer')
            ->select('trans_type', 'trans_id', DB::raw('SUM(duration) as total_duration'))
            ->groupBy('trans_type', 'trans_id');

        $latestInitialStatus = DB::table('0_custom_status_updates as csu')
            ->join('0_custom_work_status as cws', 'cws.id', '=', 'csu.status')
            ->select('csu.line_id', DB::raw('MIN(csu.id) as initial_id'))
            ->where('csu.type', Requests::DMS_REQUEST)
            ->where('cws.is_initial', 1)
            ->groupBy('csu.line_id');

        $latestCompletionStatus = DB::table('0_custom_status_updates as csu')
            ->join('0_custom_work_status as cws', 'cws.id', '=', 'csu.status')
            ->select('csu.line_id', DB::raw('MAX(csu.id) as completion_id'))
            ->where('csu.type', Requests::DMS_REQUEST)
            ->where('cws.is_completion', 1)
            ->groupBy('csu.line_id');
                
        $sodSubquery = DB::table('0_sales_order_details as sod')
            ->when(authUser()->hasPermission(Permissions::SA_MANAGE_PRIORITY_TRANSACTION_OWN), function ($q) {
                $q->where('sod.assignee_id', authUser()->id);
            });

        $baseQuery = DB::query()->fromSub($sodSubquery, 'sod')
            ->join('0_sales_orders as so', function ($join) {
                $join->on('so.order_no', '=', 'sod.order_no')
                    ->on('so.trans_type', '=', 'sod.trans_type');
            })
            ->join('0_debtors_master as dm', 'dm.debtor_no', '=', 'so.debtor_no')
            ->leftJoin('0_stock_master as sm', 'sm.stock_id', '=', 'sod.stk_code')
            ->leftJoin('0_users as u', DB::raw('IFNULL(sod.assignee_id, sod.created_by)'), '=', 'u.id')
            ->leftJoin('0_priority_levels as pl', 'pl.id', '=', 'sod.priority')
            ->leftJoin('0_debtor_trans_details as inv', function ($join) {
                $join->on('inv.line_reference', '=', 'sod.line_reference')
                    ->where('inv.debtor_trans_type', CustomerTransaction::INVOICE)
                    ->where('inv.quantity', '<>', '0');
                })
            ->leftJoin('0_debtor_trans_details as mark_as_completed', function ($join) {
                $join->on('mark_as_completed.line_reference', '=', 'sod.line_reference')
                    ->on('mark_as_completed.debtor_trans_type', '=', DB::raw(CustomerTransaction::DELIVERY));
            })
            ->leftJoin('0_debtor_trans as dts', function ($join) {
                $join->on('dts.trans_no', '=', 'mark_as_completed.debtor_trans_no')
                    ->on('dts.type', '=', 'mark_as_completed.debtor_trans_type');
            })
            ->leftJoin('0_debtor_trans as dt', function ($join) {
                $join->on('dt.trans_no', '=', 'inv.debtor_trans_no')
                    ->on('dt.type', '=', 'inv.debtor_trans_type');
                })
            ->leftJoinSub($lineItemDurations, 'lit_sum', function ($join) {
                $join->on('lit_sum.trans_type', '=', 'sod.trans_type')
                    ->on('lit_sum.trans_id', '=', 'sod.id');
                })
                ->leftJoinSub($latestInitialStatus, 'latest_initial', function ($join) {
                    $join->on('latest_initial.line_id', '=', 'sod.smart_pro_req_line_id');
                })
                ->leftJoin('0_custom_status_updates as initial_status', function ($join) {
                    $join->on('initial_status.id', '=', 'latest_initial.initial_id');
                })
                ->leftJoinSub($latestCompletionStatus, 'latest_completion', function ($join) {
                    $join->on('latest_completion.line_id', '=', 'sod.smart_pro_req_line_id');
                })
                ->leftJoin('0_custom_status_updates as completion_status', function ($join) {
                    $join->on('completion_status.id', '=', 'latest_completion.completion_id');
                })

            ->where('so.trans_type', SalesOrder::ORDER);
            if (!empty($from)) {
                $baseQuery->where('so.ord_date', '>=', date2sql($from));
            }

            if (!empty($till)) {
                $baseQuery->where('so.ord_date', '<=', date2sql($till));
            }

            if ($debtorNo) {
                $baseQuery->where('dm.debtor_ref', $debtorNo);
            }

            if ($priority) {
                $baseQuery->where('sod.priority', $priority);
            }

            if ($orderReference) {
                $baseQuery->where('so.reference', $orderReference);
            }
            if ($assignee_id) {
                $baseQuery->whereRaw('ifnull(sod.assignee_id, sod.created_by) = ?', [$assignee_id]);
            }
            $baseQuery->select([
                'so.reference',
                'sod.line_reference',
                'so.ord_date as order_date',
                DB::raw("CONCAT(dm.debtor_ref, ' - ', dm.name) as customer"),
                DB::raw("CONCAT(sod.stk_code, ' - ', sm.description) as service"),
                DB::raw("CONCAT(u.user_id, ' - ', IFNULL(u.real_name, '')) as assignee"),
                'pl.name as priority',
                'pl.color as priority_color',
                'pl.estimated_time',
                DB::raw("
                    TIMESTAMPDIFF(
                        SECOND,
                        initial_status.created_at,
                        IFNULL(completion_status.created_at, '" . now()->toDateTimeString() . "')
                    ) as total_duration
                "),
                DB::raw("dt.created_at as invoice_time"),
                'dts.created_at as mark_as_completed_time',
                'initial_status.created_at as initial_status_time',
                'completion_status.created_at as completion_status_time',
            ]);
        $query = DB::table(DB::raw("({$baseQuery->toSql()}) as sub"))
            ->mergeBindings($baseQuery);

        return DataTables::of($query)
            ->addIndexColumn()
            ->editColumn('estimated_time', fn($row) => $row->estimated_time ?? 0)
            ->editColumn('total_duration', fn($row) => $row->total_duration ?? 0)
            ->filterColumn('customer', function ($query, $keyword) {
                $query->whereRaw("LOWER(customer) LIKE ?", ["%" . strtolower($keyword) . "%"]);
            })
            ->filterColumn('service', function ($query, $keyword) {
                $query->whereRaw("LOWER(service) LIKE ?", ["%" . strtolower($keyword) . "%"]);
            })
            ->filterColumn('assignee', function ($query, $keyword) {
                $query->whereRaw("LOWER(assignee) LIKE ?", ["%" . strtolower($keyword) . "%"]);
            })
            ->make(true);
    }
    public function userbulkAssign(Request $request)
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_ASSIGN_USER_JOB_ORDER_ITEM),403);
        $request->validate([
            'assignee_id' => 'required|exists:0_users,id',
            'ids' => 'required|array',
        ]);

        SalesOrderDetail::whereIn('id', $request->ids)
            ->update(['assignee_id' => $request->assignee_id]);

        return response()->json(['success' => true]);
    }
}
