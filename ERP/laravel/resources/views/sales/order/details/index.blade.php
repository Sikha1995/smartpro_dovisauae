@extends('layout.app')

@section('title', 'Sales Order - Line Details')

@push('styles')
    <style>
        .details-table th, .details-table td {
            padding-left: 0.75rem;
            padding-right: 1.5rem !important;
        }

        .details-table th {
            height: initial !important;
            vertical-align: bottom;
        }

        .details-table td {
            height: initial !important;
            vertical-align: middle;
        }

        .details-table tr {
            position: relative;
        }

        .details-table thead th {
            background: #fff;,
            color: #181C32;
        }

        .details-table tbody tr:nth-child(odd) td {
            background-color: var(--bs-table-striped-bg);
            color: var(--bs-table-striped-color);
        }

        .details-table tbody tr:nth-child(even) td {
            background: #fff;
        }

        .details-table thead th:last-child,
        .details-table tbody td:last-child {
            position: sticky;
            z-index: 1;
            right: -1px;
        }
        #statusHistoryTable th {
            font-weight: bold;
        }
        #document-table th {
            font-weight: bold;
        }
    </style>
@endpush

@section('page')

<div class="container-fluid">
    <h1 class="mb-10">Job Order - Transactions</h1>
    <div id="globalTimerContainer" class="d-none mb-3 d-flex align-items-center">
        <div class="d-flex align-items-center shadow-sm border p-2 bg-dark text-white rounded">
            <i class="fas fa-stopwatch fa-lg me-2"></i>
            <span id="globalTimerDisplay" class="me-3">00:00:00</span>
            <button id="stopGlobalTimer" class="btn btn-sm btn-danger">
                <i class="fas fa-stop"></i>
            </button>
        </div>
    </div>
    <form action="{{ route('sales.orders.details.index') }}" method="get" id="filter_form" enctype="multipart/form-data">
        <div class="row">
            <div class="form-group col-md-6 col-lg-3 col-xl-2 mt-5">
                <label for="line_reference">Line #</label>
                <input class="form-control" type="text" name="line_reference" id="line_reference" value="{{ $inputs['line_reference'] }}">
            </div>

            <div class="form-group col-md-6 col-lg-3 col-xl-2 mt-5">
                <label for="order_reference">Order #</label>
                <input class="form-control" type="text" name="order_reference" id="order_reference" value="{{ $inputs['order_reference'] }}">
            </div>

            <div class="form-group col-md-6 col-lg-3 col-xl-2 mt-5">
                <label for="debtor_no">Customer</label>
                <select class="form-select" name="debtor_no" id="debtor_no">
                    <option value="">-- select --</option>
                    @if ($inputs['debtor_no'] && ($customer = \App\Models\Sales\Customer::find($inputs['debtor_no'])))
                    <option value="{{ $customer->debtor_no }}" selected>{{ $customer->formatted_name }}</option>
                    @endif
                </select>
            </div>

            <div class="form-group col-md-6 col-lg-3 col-xl-2 mt-5">
                <label for="salesman_id">Salesman</label>
                <select class="form-select" name="salesman_id" id="salesman_id">
                    <option value="">-- select --</option>
                    @foreach ($salesMans as $key => $value)
                    <option value="{{ $key }}" @if ($key == $inputs['salesman_id']) selected @endif>
                        {{ $value }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group col-md-6 col-lg-3 col-xl-2 mt-5">
                <label for="assignee_id">Assignee</label>
                <select class="form-select" name="assignee_id" id="assignee_id">
                    <option value="">-- select --</option>
                    @foreach ($assignees as $key => $value)
                    <option value="{{ $key }}" @if ($key == $inputs['assignee_id']) selected @endif>
                        {{ $value }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group col-md-6 col-lg-3 col-xl-2 mt-5">
                <label for="category_id">Category</label>
                <select class="form-select" name="category_id" id="category_id" data-control="select2">
                    <option value="">-- select --</option>
                    @foreach ($categories as $key => $value)
                        <option value="{{ $key }}" @if ($key == $inputs['category_id']) selected @endif>{{ $value }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group col-md-6 col-lg-3 col-xl-2 mt-5">
                <label for="stock_id">Item</label>
                <select class="form-select" name="stock_id" id="stock_id" data-control="select2">
                    <option value="">-- select --</option>
                    @foreach ($stockItems as $key => $value)
                        <option value="{{ $key }}" @if ($key == $inputs['stock_id']) selected @endif>{{ $value }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group col-md-6 col-lg-3 col-xl-2 mt-5">
                <label for="transaction_status">Status</label>
                <select class="form-select" name="transaction_status" id="transaction_status" data-control="select2">
                    <option value="">-- select --</option>
                    @foreach ($statuses as $key)
                    <option value="{{ $key }}" @if ($key == $inputs['transaction_status']) selected @endif>{{ $key }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group col-md-6 col-lg-3 col-xl-2 mt-5">
                <label for="invoice_status">Inv Status</label>
                <select class="form-select" name="invoice_status" id="invoice_status" data-control="select2">
                    <option value="">-- select --</option>
                    @foreach ($invStatuses as $key)
                    <option value="{{ $key }}" @if ($key == $inputs['invoice_status']) selected @endif>{{ $key }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group col-md-6 col-lg-3 col-xl-2 mt-5">
                <label for="order_date_range"><?= trans('Order Date') ?>:</label>
                <div
                    id="order_date_range"
                    class="input-group input-daterange"
                    data-control='bsDatepicker'
                    data-date-keep-empty-values="true"
                    data-date-clear-btn="true">
                    <input
                        type="text"
                        name="order_date_from"
                        id="order_date_from"
                        class="form-control"
                        autocomplete="off"
                        placeholder="<?= (new \DateTime('2024-01-01'))->format(dateformat()) ?>"
                        value="<?= $inputs['order_date_from'] ?>">
                    <div class="input-group-text input-group-addon px-4 rounded-0 border-left-0 border-right-0">to</div>
                    <input
                        type="text"
                        name="order_date_till"
                        id="order_date_till"
                        class="form-control"
                        autocomplete="off"
                        value="<?= $inputs['order_date_till'] ?>"
                        placeholder="<?= (new \DateTime('2024-01-01'))->format(dateformat()) ?>">
                </div>
            </div>

            <div class="form-group col-md-6 col-lg-3 col-xl-2 mt-5">
                <label for="line_narration">Narration</label>
                <input class="form-control" type="text" name="line_narration" id="line_narration" value="{{ $inputs['line_narration'] }}">
            </div>
            
            <div class="form-group col-md-6 col-lg-3 col-xl-2 mt-5">
                <label for="priority">Priority</label>
                <select class="form-select" name="priority" id="priority" data-control="select2">
                    <option value="">-- select --</option>
                    @foreach ($priority as $key => $name)
                    <option value="{{ $key }}" @if ($key == $inputs['priority']) selected @endif>{{ $name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 text-end">
                <button name="submit" type="submit" class="btn btn-primary btn-sm-block mx-2">Submit</button>
            </div>
        </div>
    </form>

    <div class="mw-100 p-2 bg-white rounded mt-2">
        <table id="order-details-table" class="table details-table table-striped table-bordered table-hover gx-3 w-100 text-nowrap thead-strong">
            <!-- Generated by Data Table -->
        </table>
    </div>

    <!-- Modal for Updating Status -->
    <div class="modal fade" id="updateStatusModal" tabindex="-1" role="dialog" aria-labelledby="updateStatusModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="updateStatusModalLabel">Update Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Status Dropdown -->
                    <div class="form-group">
                        <label for="statusDropdown">Select Status</label>
                        <select id="statusDropdown" class="form-control">
                            <!-- Options will be populated from the backend -->
                        </select>
                    </div>

                    <!-- Custom Remark Textbox -->
                    <div class="form-group">
                        <label for="remarkInput">Remarks</label>
                        <textarea id="remarkInput" class="form-control" rows="3" placeholder="Enter custom remark..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="saveStatusButton" data-edit-id="" >Save Changes</button>
                </div>
                <div class="modal-body pt-0">
                    <hr>
                    <h5>Status:</h5>
                    <table class="table table-bordered" id="statusHistoryTable">
                        <thead>
                        <tr>
                            <th>Status</th>
                            <th>Remark</th>
                            <th>Date Updated</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <!-- Table rows will be populated dynamically here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

     <!--Documents Modal HTML -->
     <div class="modal fade" id="documentDetailsModal" tabindex="-1" role="dialog" aria-labelledby="documentDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header d-flex justify-content-between align-items-center">
                    <h5 class="modal-title mb-0" id="documentDetailsModalLabel">Document Details</h5> 
                    <div class="d-flex align-items-center ms-auto">
                        <button id="downloadAllBtn" class="btn btn-sm btn-primary me-2" title="Download All">
                            <i class="fa fa-download"></i> Download All
                        </button>
                        <button id="downloadAllZipBtn" class="btn btn-sm btn-success me-2" title="Download All as ZIP">
                            <i class="fa fa-file-archive"></i>Download ZIP
                        </button>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>
                <div class="modal-body">
                    <table class="table table-bordered table-striped" id="document-table">
                        <thead>
                        <tr>
                            <th>Document Type</th>
                            <th>Reference</th>
                            <th>type</th>
                            <th class="text-center">Action</th>
                        </tr>
                        </thead>
                        <tbody id="document-list">
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>


    <!-- Applicant & Sponsor Data Modal -->
    <div class="modal fade" id="applicantSponsorModal" tabindex="-1" aria-labelledby="applicantSponsorModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title" id="applicantSponsorModalLabel">Applicant & Sponsor Data</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body" id="applicantSponsorModalBody">

        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        </div>
        </div>
    </div>
    </div>

    <div class="modal fade" id="timerControlModal" tabindex="-1" role="dialog" aria-labelledby="timerControlLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="text-center mb-2">
                        <strong>Total Time Logged:</strong>
                        <span id="totalTimerDisplay" style="font: bold;">00:00:00</span>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <div id="sameTimerMessage" class="alert alert-warning d-none">
                        This line item is already running.
                    </div>
                    <div id="timerConflictMessage" class="alert alert-warning text-center d-none" role="alert">
                        A timer is already running. Please stop it before starting a new one.
                    </div>
                    <h4 id="liveTimerDisplay">00:00:00</h4>
                    <button class="btn btn-success" id="startTimerBtn">Start</button>
                    <button class="btn btn-danger" id="stopTimerBtn">Stop</button>
                </div>
                <div class="px-3 pb-3">
                    <hr>
                <h6 class="text-start">Timesheet</h6>
                <table class="table table-bordered table-sm" id="timerHistoryTable">
                    <thead>
                        <tr>
                            <th>Start Time</th>
                            <th>End Time</th>
                            <th>Duration</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="3" class="text-muted text-center">Loading...</td></tr>
                    </tbody>
                </table>
                <div class="text-center">
                    <button class="btn btn-sm btn-link d-none" id="loadMoreHistory">Load More</button>
                </div>
            </div>
            </div>
            
        </div>
    </div>

    <!-- Modal for File Upload -->
    <div class="modal fade" id="fileUploadModal" tabindex="-1" role="dialog" aria-labelledby="fileUploadModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="fileUploadModalLabel">Upload Documents</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="fileUploadForm" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="fileDescription">Description</label>
                            <input type="text" class="form-control" id="fileDescription" name="description" placeholder="Enter file description">
                        </div>
                        <div class="form-group">
                            <label for="fileInput">Choose file</label>
                            <input type="file" class="form-control" id="fileInput" name="files[]" multiple required>
                        </div>
                        <button type="submit" class="btn btn-primary mt-2">Upload File</button>
                    </form>

                    <!-- List of Uploaded Documents -->
                    <hr>
                    <h5>Uploaded Documents:</h5>
                    <ul id="uploadedDocumentsList" class="list-group">
                        <!-- List items will be populated here -->
                    </ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>


    <div class="modal fade" id="commentsModal" tabindex="-1" role="dialog" aria-labelledby="commentsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="commentsModalLabel">Comments</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <!-- Load More Indicator -->
                <div id="loadMoreContainer" class="text-center my-2">
                    <div id="loadMoreSpinner" class="spinner-border spinner-border-sm text-primary d-none" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
                <div class="modal-body">
                    <!-- Comments List -->
                    <div class="comments-list mb-3" id="commentsContainer" style="height: 40vh; overflow-y: auto; padding: 1rem;">
                        <!-- Comments will be loaded here dynamically -->
                        <div class="text-center py-3">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>

                    <!-- Comment Input Area -->
                    <div class="comment-input mt-4">
                        <form id="commentForm">
                            <div class="mb-3">
                                <textarea class="form-control" id="commentText" rows="3" placeholder="Write your comment here..." required></textarea>
                            </div>
                            <div class="mb-3 d-flex align-items-center gap-2">
                                <label class="btn btn-secondary btn-sm mb-0">
                                    <i class="fa fa-paperclip"></i> Attach
                                    <input type="file" id="commentFile" name="file" class="d-none" accept="image/*,.pdf,.doc,.docx">
                                </label>
                                <span class="text-danger small ms-2">Max size: 5MB</span>
                                <span id="fileStatus" class="text-muted small">No file attached</span>
                                
                                
                                <img id="filePreview" src="" alt="Preview" class="d-none" style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px;">
                                <button type="button" id="removeFileBtn" class="btn btn-sm btn-link text-danger p-0 d-none" title="Remove file">
                                    &times;
                                </button>
                            </div>

                            <button type="submit" class="btn btn-primary" id="submitCommentBtn">
                                <span class="submit-text">Post Comment</span>
                                <span class="spinner-border spinner-border-sm d-none" id="commentSpinner"></span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

@include('sales.order.details._markCompleted');
@include('sales.order.details._addExpense');
@include('sales.order.details._showExpenses');

@endsection

@push('scripts')

@if ($canAssignUser)
    <script>
            const canAssignUser = true;
            console.log(canAssignUser)
    </script>
@else
    <script>
            const canAssignUser = false;
            console.log(canAssignUser)
    </script>
@endif

<script>
window.AuthUser = {
    canViewGL: {{ intval(authUser()->hasPermission('SA_GLTRANSVIEW')) }}
}
$(function () {
    const dateFormat = '{{ dateformat('momentJs') }}';
    const numberFormatter = new Intl.NumberFormat('en-US', {
        minimumFractionDigits: {{ user_price_dec() }},
        maximumFractionDigits: {{ user_price_dec() }},
    });

    route.push('salesOrder.view', '/ERP/sales/view/view_sales_order.php?trans_no={trans_no}&trans_type={type}');

    route.push('invoice.view', '/ERP/sales/view/view_invoice.php?trans_no={trans_no}&trans_type={type}');
    route.push('suppInvoice.view', '/ERP/purchasing/view/view_supp_invoice.php?trans_no={trans_no}');
    route.push('glTrans.view', '/ERP/gl/view/gl_trans_view.php?type_id={type}&trans_no={trans_no}');

    let columns = [];

    if (canAssignUser) {
        columns.push({
            data: null,
            defaultContent: '',
            title: canAssignUser
                ? '<input type="checkbox" class="assign-section" id="select-all" />'
                : '',
            orderable: false,
            searchable: false,
            className: 'dt-checkboxes' ,
            width: '20px',
            render: (data, type, row) => {
                if (type === 'display') {
                    if (row._assignUser) {
                    return `<input type="checkbox" class="row-checkbox assign-section" value="${row.id}" />`;
                }
            }
                return '';
            }
        });
    }
    columns.push(
            {
                data: 'line_reference',
                title: 'Ref',
                responsivePriority: 2,
            },
            {
                data: 'order_date',
                title: 'Order Date',
                searchable: false,
                render: {
                    display: data => moment(data).format(dateFormat)
                },
                responsivePriority: 0,
            },
            {
                data: 'order_reference',
                title: 'Order #',
                render: {
                    display: (data, type, row) => {
                        return `<button type="button" data-href="${route('salesOrder.view', {trans_no: row.order_no, type: row.trans_type})}" class="btn btn-sm p-0 text-info">${data}</button>`
                    }
                },
                responsivePriority: 0,
            },
            {
                defaultContent: '',
                title: 'Supplier #',
                render: {
                    display: (data, type, row) => {
                        let links = row.supp_references.map(inv => {
                            return `<button type="button" data-href="${route('suppInvoice.view', {trans_no: inv.trans_no})}" class="btn btn-sm p-0 text-primary">${inv.reference}</button>`
                        });

                        return links.join('<br>');
                    }
                },
                responsivePriority: 0,
            },
            {
                data: 'formatted_assignee_name',
                title: 'Assignee',
                className: 'text-wrap min-w-175px w-175px',
                responsivePriority: 1,
            },
            {
                data: 'formatted_stock_name',
                title: 'Service',
                className: 'text-wrap min-w-175px w-175px',
                responsivePriority: 1,
            },
            {
                data: 'formatted_customer_name',
                title: 'Customer',
                className: 'text-wrap min-w-175px w-175px',
                responsivePriority: 1,
            },
            {
                data: 'salesman_name',
                title: 'Salesman',
                className: 'text-wrap min-w-175px w-175px',
                responsivePriority: 1,
            },
            {
                 data: 'priority_level',
                 title: 'Priority',
                 render: {
                    display: function(data, type, row) {
                            if (!data) return '';

                            // Use priority_color from row data, or fallback to light gray
                            const bgColor = row.priority_color || '#f0f0f0';

                            return `<span class="fw-bolder p-1 px-2 rounded" style="background-color: ${bgColor};">
                                        ${data}
                                    </span>`;
                        }
                    },
                responsivePriority: 1,
            },
            {
                data: 'category_name',
                title: 'Category',
                className: 'text-wrap min-w-175px w-175px',
                responsivePriority: 2,
            },
            {
                data: 'smartpro_comments',
                title: 'Comments',
                responsivePriority: 2,
                className: 'text-wrap min-w-175px w-175px',
            },
            {
                data: 'line_narration',
                title: 'Narration',
                responsivePriority: 2,
                className: 'text-wrap min-w-175px w-175px',
            },
            {
                data: 'total',
                title: 'Total',
                class: 'text-end',
                render: {
                    display: data => numberFormatter.format(data)
                },
                responsivePriority: 0,
            },
            {
                data: 'total_expense',
                title: 'Expense',
                class: 'text-end',
                render: {
                    display: data => numberFormatter.format(data)
                },
                responsivePriority: 0,
            },
            {
                data: 'profit',
                title: 'Profit',
                class: 'text-end',
                render: {
                    display: data => {
                        let profit = parseFloat(data) || 0;
                        return `<span class="text-${profit > 0 ? 'primary' : 'danger'}">${numberFormatter.format(profit)}</span>`
                    }
                },
                responsivePriority: 0,
            },
            {
                data: 'status',
                title: 'Status',
                render: {
                    display: data => {
                        let classNames = {
                            'Completed': 'text-success',
                            'Work in Progress': 'text-warning',
                            'Pending': 'text-danger',
                            'Partially Completed': 'text-accent'
                        }

                        return `<span class="${classNames[data] || 'text-muted'} fw-bolder">${data}</span>`
                    }
                },
                responsivePriority: 0,
            },
            {
                data: 'inv_status',
                title: 'Inv Status',
                render: {
                    display: (data, type, row) => {
                        let classNames = {
                            'Invoiced': 'text-success',
                            'Not Invoiced': 'text-danger',
                        }

                        let className = classNames[data] || 'text-muted';
                        let links = row.inv_references.map(inv => {
                            return `<button type="button" data-href="${route('invoice.view', {type: inv.type, trans_no: inv.trans_no})}" class="btn btn-sm p-0 ${className}">${inv.reference}</button>`
                        });
                        let text = data == 'Not Invoiced' ? data : links.join('<br>')

                        return `<span class="${className}" fw-bolder">${text}</span>`
                    }
                },
                responsivePriority: 0,
            },
            {
                data: null,
                defaultContent: '',
                title: '',
                width: '20px',
                searchable: false,
                orderable: false,
                responsivePriority: 0,
                render: (data, type, row) => {
                    if (type != 'display') {
                        return null;
                    }

                    const actions = [];

                    if (row._canSeeExpenses) {
                        actions.push(
                            `<button
                                type="Button"
                                data-action="viewExpense"
                                title="View the expenses against this transaction"
                                class="btn btn-text-primary px-2 py-0 fs-3">
                                <span class="fa fa-chart-line"></span>
                            </button>`
                        );
                    }

                    if (row._isCompletable) {
                        actions.push(
                            `<button
                                type="Button"
                                data-action="complete"
                                title="Mark transaction as completed"
                                class="btn btn-text-primary px-2 py-0 fs-3">
                                <span class="fa fa-edit"></span>
                            </button>`
                        );
                    }

                    if (row._isExpenseAddable) {
                        actions.push(
                            `<button
                                type="Button"
                                data-action="addExpense"
                                title="Add Expense against transaction"
                                class="btn btn-text-info px-2 py-0 fs-3">
                                <span class="fa fa-dollar-sign"></span>
                            </button>`
                        );
                    }

                    actions.push(
                            `<button
                                type="Button"
                                data-action="viewDocuments"
                                title="View  Document against Request"
                                class="btn btn-sm btn-info" data-smartpro-req-id = ${data.smart_pro_req_id} data-smartpro-line-id = ${data.smart_pro_req_line_id} >
                                <i class="fa fa-file" aria-hidden="true"></i>
                            </button>`
                    );
                    actions.push(
                        `<button
                            type="button"
                            class="btn btn-sm btn-light timer-btn"
                            data-action="openTimerPopup"
                            data-trans-type="${data.trans_type}"
                            data-line-id="${data.id}"
                            id="timer-btn-${data.id}">
                            <i class="fas fa-clock"></i>
                        </button>`
                    );
                    if (row._addCustomStatus) {
                        actions.push(
                                `<button
                                    type="Button"
                                    data-action="updateStatus"
                                    title="Add Status against Request"
                                    class="btn btn-sm btn-primary" data-smartpro-req-id = ${data.smart_pro_req_id} data-smartpro-line-id = ${data.smart_pro_req_line_id} style= "background-color:${data.status_color}" >
                                    ${data.custom_work_status || 'Pending'}
                                </button>`
                        );
                    }

                    actions.push(
                            `<button
                                type="Button"
                                data-action="uploadDocument"
                                title="Upload  Document against Request"
                                class="btn btn-sm btn-danger" data-smartpro-req-id = ${data.smart_pro_req_id} data-smartpro-line-id = ${data.smart_pro_req_line_id} >
                                <i class="fa fa-upload" aria-hidden="true"></i>
                            </button>`
                    );

                    if (row._addComments) {
                        actions.push(
                            `<button
                            type="button"
                            data-action="addComments"
                            title="Add Comments against Request"
                            class="btn btn-sm btn-primary">
                            <i class="bi bi-chat-square-text-fill"></i>
                        </button>`
                        );
                    }
                   const makeInvoiceUrl = `${erpBaseUrl}/ERP/sales/customer_invoice.php?InvoicePrepayments=${data.order_no}&lineId=${data.id}`;
                   if(row._makeInvoice && data.quantity > data.invoiced){
                    actions.push(
                        `<a
                            href="${makeInvoiceUrl}"
                            target="_blank"
                            title="Make invoice against line item"
                            class="btn btn-sm btn-info">
                            Make Invoice
                        </a>`
                    );
                   }

                  actions.push(
                        `<button
                            type="button"
                            data-action="showApplicantSponsor"
                            title="Show Applicant & Sponsor Data"
                            class="btn btn-sm btn-warning"
                            data-applicant-sponsor='${JSON.stringify(row.applicant_sponsor_fields || [])}'>
                            <i class="fa fa-users"></i>
                        </button>`
                    );

                    return actions.join("\n");
                }
            },
    );
    let defaultOrder = canAssignUser
    ? [[1, 'desc'], [0, 'desc']]  
    : [[0, 'desc'], [1, 'desc']];
    const table = $('#order-details-table').DataTable({
        ajax: ajaxRequest({
            url: '{{ route('api.dataTable.salesOrderDetails') }}',
            method: 'post',
            processData: false,
            contentType: false,
            data: function (data) {
                return buildURLQuery(data, null, new FormData(document.querySelector('#filter_form')))
            },
            eject: true,
        }),
        processing: true,
        serverSide: true,
        buttons: ['excel'],
        dom:
            "<'row'<'col-sm-6 d-flex align-items-center justify-content-start'B><'col-sm-6 d-flex align-items-center justify-content-end'f>>" +
            "<'table-responsive't>" +
            "<r>" +
            "<'row'" +
            "<'col-sm-12 col-md-5 d-flex align-items-center justify-content-center justify-content-md-start'li>" +
            "<'col-sm-12 col-md-7 d-flex align-items-center justify-content-center justify-content-md-end'p>" +
            ">",
        paging: true,
        searchDelay: 500,
        ordering: true,
        order: defaultOrder,
        rowId: 'line_reference',
        columns: columns,
    })

    $(document).on('change', '#select-all', function () {
        const checked = this.checked;
        $('.row-checkbox').prop('checked', checked);
    });

    $(document).on('change', '.row-checkbox', function () {
        if (!this.checked) {
            $('#select-all').prop('checked', false);
        }
    });
    table.on('init.dt', function () {
        const $btns = $(table.buttons().container());
        $btns.addClass('d-flex align-items-center gap-2');

        if (canAssignUser) {
        if (!$('#bulk-assign-wrap').length) {
            $btns.append(`
                <div id="bulk-assign-wrap" class="d-flex align-items-center ms-2 assign-section">
                    <select id="bulk-assignee" class="form-select form-select-sm" style="min-width:220px">
                        <option value="">-- Assign User --</option>
                        @foreach ($assignees as $key => $value)
                            <option value="{{ $key }}">{{ $value }}</option>
                        @endforeach
                    </select>
                    <button id="bulk-assign-btn" class="btn btn-sm btn-primary ms-2">Assign</button>
                </div>
            `);
        }
        }
    });

    $(document).on('click', '#bulk-assign-btn', function () {
        const assigneeId = $('#bulk-assignee').val();
        if (!assigneeId) return toastr.error('Please select a user to assign.');

        const selectedIds = $('#order-details-table .row-checkbox:checked')
            .map(function(){ return this.value; })
            .get();

        if (!selectedIds.length) return toastr.error('Please select at least one item.');

        $.ajax({
            url: "{{ route('user.bulkAssign') }}", 
            method: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                assignee_id : assigneeId,
                ids         : selectedIds
            },
            success: function () {
                $('#select-all').prop('checked', false);
                $('#bulk-assignee').val('');
                table.ajax.reload(null, false);
                toastr.success('User assigned successfully.');
            },
            error: function () {
                alert('Assignment failed. Please try again.');
            }
        });
    });

    table.on('draw', function () {
        if (activeTimerId) {
            $('.timer-btn').removeClass('btn-primary').addClass('btn-light');

            const $btn = $(`#timer-btn-${activeTimerId}`);
            if ($btn.length) {
                $btn.removeClass('btn-light').addClass('btn-primary');
            }
        }
    });
    const erpBaseUrl = "{{ erp_url() }}";

    $('#order-details-table').on('click', '[data-action="viewExpense"]', function (ev) {
        let transaction = table.row(ev.target.closest('tr')).data()
        window.Transaction.viewExpenses(transaction);
    })

    $('#order-details-table').on('click', '[data-action="showApplicantSponsor"]', function (ev) {
    const transaction = table.row(ev.target.closest('tr')).data();
    const smartProReqId = transaction.smart_pro_req_id;

        if (!smartProReqId) {
            $('#applicantSponsorModalBody').html('<p class="text-muted">No applicant or sponsor data found.</p>');
            $('#applicantSponsorModal').modal('show');
            return;
        }

        $.ajax({
            url: "{{ route('sales.dmsRequests.getApplicantSponsorFields') }}",
            method: "POST",
            data: {
                id: smartProReqId,
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                let data = response.data.applicant_sponsor_fields || [];
                let html = '';

                if (!data.length) {
                    html = '<p class="text-muted">No applicant or sponsor data found.</p>';
                } else {
                    data.forEach(entry => {
                        html += `<div class="mb-3">
                            <h6 class="mb-2 text-primary text-capitalize">${entry.type}</h6>
                            <table class="table table-bordered table-sm mb-0">
                                <tbody>
                                    ${entry.fields.map(f => {
                                        let label = f.keyword.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                                        return `<tr><th style="width:40%">${label}</th><td>${f.value ?? '-'}</td></tr>`;
                                    }).join('')}
                                </tbody>
                            </table>
                        </div>`;
                    });
                }

                $('#applicantSponsorModalBody').html(html);
                $('#applicantSponsorModal').modal('show');
            },
            error: function() {
                $('#applicantSponsorModalBody').html('<p class="text-danger">Failed to load data.</p>');
                $('#applicantSponsorModal').modal('show');
            }
        });
    });

    $('#order-details-table').on('click', '[data-action="addExpense"]', function (ev) {
        let transaction = table.row(ev.target.closest('tr')).data()
        window.Transaction.initiateExpenseAdditionProcess(transaction);
    })

    $('#order-details-table').on('click', '[data-action="complete"]', function (ev) {
        let transaction = table.row(ev.target.closest('tr')).data()
        window.Transaction.initiateCompletionProcess(transaction);
    })

    $(document).on('click', 'button[data-href]', function () {
        createPopup(this.dataset.href);
    })

    initializeCustomersSelect2('#debtor_no', {
        except: ['{{ \App\Models\Sales\Customer::WALK_IN_CUSTOMER }}']
    });


    $('#filter_form').on('submit', function (e) {
        e.preventDefault();
        table.ajax.reload();
    })

    let currentFiles = [];

    $('#order-details-table').on('click', '[data-action="viewDocuments"]', function (ev) {
        let transaction = table.row(ev.target.closest('tr')).data()
        var post_url = '';
        if (transaction.smart_pro_req_id){
            post_url = "{{ route('sales.dmsRequests.viewDocuments') }}" ;
        }else{
            if (transaction.order_no){
                post_url = "{{ route('sales.orders.details.viewDocuments') }}" ;
            }
            return
        }

        console.log(transaction);
                $.ajax({
                    url: post_url,
                    method: 'POST',
                    data: {
                        id: transaction.smart_pro_req_id,
                        job_id:transaction.order_no,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        // Handle the successful response from the API
                        $('#document-list').empty();
                        currentFiles = [];

                        if (response.data && (response.data.documents.length > 0 || response.data.attachments.length > 0)) {
                            // Combine both documents and attachments into a single array with type indicators
                            const allFiles = [];

                            // Add documents with type 'CP'
                            if (response.data.documents.length > 0) {
                                response.data.documents.forEach(doc => {
                                    allFiles.push({
                                        type: 'CP',
                                        name: doc.document_type || 'Document',
                                        reference: doc.reference || 'N/A',
                                        url: doc.document_url ?? [],
                                    });
                                    doc.document_url.forEach(f => {
                                        currentFiles.push({ url: f.url, name: f.url.split('/').pop() });
                                    });
                                });
                            }

                            // Add attachments with type 'SR'
                            if (response.data.attachments.length > 0) {
                                response.data.attachments.forEach(att => {
                                    allFiles.push({
                                        type: 'SR',
                                        name: att.filename || 'Attachment',
                                        reference: att.description || 'N/A',
                                        url: att.document_url ? [{ url: att.document_url }] : [],
                                    });
                                    if (att.document_url) {
                                        currentFiles.push({ url: att.document_url, name: att.document_url.split('/').pop() });
                                    }
                                });
                            }

                            // Display all items in the table
                            allFiles.forEach((file, index) => {
                            // Attach URLs to a data attribute in JSON format
                            console.log(file);

                            const urlsJson = encodeURIComponent(JSON.stringify(file.url));

                                const buttonsHtml = `
                                    <div class="d-flex justify-content-center gap-2 flex-wrap">
                                        <a href="#" class="btn btn-sm btn-primary view-multiple-docs" data-urls="${urlsJson}" title="View ${file.url.length} document(s)">
                                            <span class="fas fa-eye"></span> (${file.url.length})
                                        </a>
                                        <a href="#" class="btn btn-sm btn-success download-multiple-docs" data-urls="${urlsJson}" title="Download">
                                            <span class="fas fa-download"></span>
                                        </a>
                                    </div>
                                `;

                            const rowHtml = `
                                <tr>
                                    <td>${file.name}</td>
                                    <td>${file.reference}</td>
                                    <td>${file.type}</td>
                                    <td>${buttonsHtml}</td>
                                </tr>
                            `;
                            $('#document-list').append(rowHtml);
                            });


                            // Show the modal after updating content
                            $('#documentDetailsModal').modal('show');
                        } else {
                            $('#document-list').append('<p>No documents found.</p>');
                            $('#documentDetailsModal').modal('show');
                        }

                    },
                    error: function(xhr, status, error) {
                        // Handle the error (e.g., show a message to the user)
                        console.error('API call failed:', error);
                        alert('There was an error fetching the document.');
                    }
                });
    });


            $('#downloadAllBtn').on('click', function () {
                if (currentFiles.length === 0) return;
                currentFiles.forEach(file => {
                    const a = document.createElement('a');
                    a.href = file.url;
                    a.download = file.name;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                });
            });

            $('#downloadAllZipBtn').on('click', function () {
                if (currentFiles.length === 0) return;

                const zip = new JSZip();
                const folder = zip.folder("all_documents"); 
                let requests = [];

                currentFiles.forEach(file => {
                    requests.push(
                        fetch(file.url)
                            .then(res => res.blob())
                            .then(blob => {
                                folder.file(file.name, blob);
                            })
                    );
                });

                Promise.all(requests).then(() => {
                    zip.generateAsync({ type: "blob" }).then(function (content) {
                        saveAs(content, "all_documents.zip");
                    });
                });
            });


            $(document).on('click', '.view-multiple-docs', function (e) {
                e.preventDefault();
                const urls = JSON.parse(decodeURIComponent($(this).data('urls')));
                console.log('Opening URLs:', urls);
                if (Array.isArray(urls)) {
                    urls.forEach(doc => {
                        console.log(doc.url);

                        if (doc.url) {
                            window.open(doc.url, '_blank');
                        }
                    });
                }
            });

            $(document).off('click', '.download-multiple-docs').on('click', '.download-multiple-docs', function (e) {
                e.preventDefault();

                const urls = JSON.parse(decodeURIComponent($(this).data('urls')));

                if (Array.isArray(urls)) {
                    urls.forEach(doc => {
                        if (doc.url) {
                            const link = document.createElement('a');
                            link.href = doc.url;
                            link.download = doc.url.split('/').pop();
                            document.body.appendChild(link);
                            link.click();
                            document.body.removeChild(link);
                        }
                    });
                }
            });
           
        const rowTimers = {};
        let currentTimerLineId = null;
        let activeTimerId = null;
        let liveTimerIntervalId = null;
        $('#order-details-table').on('click', '[data-action="openTimerPopup"]', function () {
            $('#timerConflictMessage').addClass('d-none');
            $('#sameTimerMessage').addClass('d-none');
            currentTimerLineId = $(this).data('line-id');
            trans_type = $(this).data('trans-type');
            if (liveTimerIntervalId) {
                clearInterval(liveTimerIntervalId);
                liveTimerIntervalId = null;
            }

            if (rowTimers[currentTimerLineId]) {
                // Start live ticking
                $('#liveTimerDisplay').text(formatTime(rowTimers[currentTimerLineId].elapsed));
                
                liveTimerIntervalId = setInterval(() => {
                    if (rowTimers[currentTimerLineId]) {
                        $('#liveTimerDisplay').text(formatTime(rowTimers[currentTimerLineId].elapsed));
                    }
                }, 1000);
            } else {
                $('#liveTimerDisplay').text('00:00:00');
            }

            $.ajax({
                url: '{{ route('timer.totalDuration') }}',
                type: 'POST',
                data: {
                    trans_id: currentTimerLineId,
                    trans_type: trans_type,
                    _token: '{{ csrf_token() }}'
                },
                success: function (response) {
                    const total = response.total_seconds || 0;
                    $('#totalTimerDisplay').text(formatTime(total));
                },
                error: function () {
                    $('#totalTimerDisplay').text('00:00:00');
                }
            });

            historyPage = 1;
            loadTimerHistory(historyPage);

            $('#timerControlModal').modal('show');
        });

        let historyPage = 1;

        function loadTimerHistory(page = 1, append = false) {
            $.ajax({
                url: '{{ route('timer.history') }}',
                method: 'POST',
                data: {
                    trans_id: currentTimerLineId,
                    trans_type: trans_type,
                    page: page,
                    _token: '{{ csrf_token() }}'
                },
                success: function (res) {
                    const tbody = $('#timerHistoryTable tbody');
                    if (!append) tbody.empty();

                    if (res.data.length === 0 && !append) {
                        tbody.append(`<tr><td colspan="3" class="text-muted text-center">No history found.</td></tr>`);
                        $('#loadMoreHistory').addClass('d-none');
                        return;
                    }

                    res.data.forEach(row => {
                        const start = row.start_time || '-';
                        const end = row.end_time || '-';
                        const duration = formatTime(row.duration || 0);
                        tbody.append(`<tr><td>${start}</td><td>${end}</td><td>${duration}</td></tr>`);
                    });

                    if (res.next_page) {
                        $('#loadMoreHistory').removeClass('d-none').data('page', res.next_page);
                    } else {
                        $('#loadMoreHistory').addClass('d-none');
                    }
                },
                error: function () {
                    $('#timerHistoryTable tbody').html(`<tr><td colspan="3" class="text-danger text-center">Failed to load history</td></tr>`);
                }
            });
        }

        $('#loadMoreHistory').on('click', function () {
            const nextPage = $(this).data('page');
            if (nextPage) {
                loadTimerHistory(nextPage, true);
            }
        });

        $('#timerControlModal').on('hidden.bs.modal', function () {
            if (liveTimerIntervalId) {
                clearInterval(liveTimerIntervalId);
                liveTimerIntervalId = null;
            }
        });

        function formatTime(seconds) {
            const h = String(Math.floor(seconds / 3600)).padStart(2, '0');
            const m = String(Math.floor((seconds % 3600) / 60)).padStart(2, '0');
            const s = String(seconds % 60).padStart(2, '0');
            return `${h}:${m}:${s}`;
        }

        function updateTimerDisplay(lineId, seconds) {
            $(`#timer-display-${lineId}`).text(formatTime(seconds));
            if (currentTimerLineId === lineId) {
                $('#liveTimerDisplay').text(formatTime(seconds));
            }
        }

        $('#startTimerBtn').on('click', function () {
            const transType = trans_type;
            const transId = currentTimerLineId;
            if (activeTimerId !== null) {
                if (activeTimerId === transId) {
                    $('#sameTimerMessage').removeClass('d-none');
                    setTimeout(() => {
                        $('#sameTimerMessage').addClass('d-none');
                    }, 4000);
                } else {
                    $('#timerConflictMessage').removeClass('d-none');
                    setTimeout(() => {
                        $('#timerConflictMessage').addClass('d-none');
                    }, 4000);
                }
                return;
            }
            $('.timer-btn').removeClass('btn-primary').addClass('btn-light');
            $(`#timer-btn-${transId}`).removeClass('btn-light').addClass('btn-primary');
            
            rowTimers[transId] = {
                elapsed: 0,
                intervalId: setInterval(() => {
                    rowTimers[transId].elapsed++;
                    $('#globalTimerDisplay').text(formatTime(rowTimers[transId].elapsed));
                }, 1000)
            };

            activeTimerId = transId;

            $('#globalTimerContainer').removeClass('d-none');
            saveTimerToDB(transType, transId, 'start');
            $('#timerControlModal').modal('hide');
        });

        $('#stopTimerBtn').on('click', function () {
            const transType = trans_type;
            const transId = currentTimerLineId;
            if (activeTimerId !== transId || !rowTimers[transId]) return;
            if (rowTimers[transId]) {
                clearInterval(rowTimers[transId].intervalId);
                updateTimerDisplay(transId, rowTimers[transId].elapsed || 0);
                delete rowTimers[transId];

                saveTimerToDB(transType, transId, 'stop');
                $('#globalTimerDisplay').text('00:00:00');
                $('#globalTimerContainer').addClass('d-none');
                $('.timer-btn').removeClass('btn-primary').addClass('btn-light');
                activeTimerId = null;
            }
        });

        $('#stopGlobalTimer').on('click', function () {
            if (!activeTimerId || !rowTimers[activeTimerId]) return;
            const transId = activeTimerId;
            const transType = trans_type;

            if (rowTimers[transId]) {
                clearInterval(rowTimers[transId].intervalId);
                const elapsed = rowTimers[transId].elapsed;

                saveTimerToDB(transType, transId, 'stop', elapsed);
                delete rowTimers[transId];

                $('#globalTimerDisplay').text('00:00:00');
                $('#globalTimerContainer').addClass('d-none');
                $('.timer-btn').removeClass('btn-primary').addClass('btn-light');
                activeTimerId = null;
            }
        });

        $(document).ready(function () {
            $.ajax({
                url: '{{ route('sales.order.timer.running') }}',
                method: 'GET',
                success: function (data) {
                    if (!data) {
                        console.log("No running timer found.");
                        return;
                    }

                    const { trans_type: fetchedType, trans_id: fetchedId, start_time } = data;

                    const start = new Date(start_time);
                    const now = new Date();

                    if (isNaN(start.getTime())) {
                        return;
                    }

                    const elapsedSeconds = Math.floor((now - start) / 1000);

                    trans_type = fetchedType;
                    currentTimerLineId = fetchedId;
                    activeTimerId = fetchedId;
                    rowTimers[fetchedId] = {
                        elapsed: elapsedSeconds,
                        intervalId: setInterval(() => {
                            rowTimers[fetchedId].elapsed++;
                            $('#globalTimerDisplay').text(formatTime(rowTimers[fetchedId].elapsed));
                        }, 1000)
                    };

                    $('#globalTimerDisplay').text(formatTime(elapsedSeconds));
                    $('#globalTimerContainer').removeClass('d-none');

                    setTimeout(() => {
                        const $btn = $(`#timer-btn-${fetchedId}`);
                        if ($btn.length) {
                            $btn.removeClass('btn-light').addClass('btn-primary');
                        }
                    }, 1000);
                },
                error: function (xhr) {
                    console.warn('Failed to load running timer.', xhr.responseText);
                }
            });
        });

        function saveTimerToDB(transType, transId, action, elapsed = 0) {
            $.ajax({
                url: '{{ route('sales.order.timer.store') }}',
                method: 'POST',
                data: {
                    trans_type: transType,
                    trans_id: transId,
                    action: action,
                    duration: elapsed,
                    _token: '{{ csrf_token() }}'
                },
                success: function (response) {
                    console.log('Timer saved');
                },
                error: function () {
                    alert('Failed to save timer data.');
                }
            });
        }


    $('#order-details-table').on('click', '[data-action="updateStatus"]', function (ev) {
        let transaction = table.row(ev.target.closest('tr')).data()
        $('#statusDropdown').empty();
        $('#remarkInput').val('');
        $('#statusDropdown').append('<option value="">Select Status</option>');
        $('#statusHistoryTable tbody').empty();
        $.ajax({
            url: '{{ route('customWorkStatus.getCustomStatusOptions') }}',
            method: 'GET',
            data: { id: transaction.smart_pro_req_id },
            success: function(data) {

                data.statuses.forEach(function(status) {
                    $('#statusDropdown').append('<option value="' + status.id + '">' + status.name + '</option>');
                });

                fetchStatusHistory(transaction.smart_pro_req_id,transaction.smart_pro_req_line_id);
            },
            error: function(err) {
                console.error("Failed to fetch statuses", err);
            }
        });

        $('#saveStatusButton').data('smartpro-req-id', transaction.smart_pro_req_id);
        $('#saveStatusButton').data('smartpro-line-id', transaction.smart_pro_req_line_id);
        $('#updateStatusModal').modal('show');
    })


    $('#saveStatusButton').on('click', function () {
        const id = $(this).data('smartpro-req-id');
        const line_id = $(this).data('smartpro-line-id');
        const statusId = $(this).data('edit-id');
        const selectedStatus = $('#statusDropdown').val();
        const remark = $('#remarkInput').val();
        console.log(id,line_id)
        $.ajax({
            url: '{{ route('sales.dmsRequest.updateStatus') }}',
            method: 'POST',
            data: {
                id: id,
                status: selectedStatus,
                remark: remark,
                edit_id: statusId,
                line_id: line_id,
                _token: '{{ csrf_token() }}'
            },
            success: function (response) {
                if (response.success) {
                    $('#updateStatusModal').modal('hide');
                    toastr.success('Status updated successfully.');
                    $('#statusDropdown').val('');
                    $('#remarkInput').val('');
                    $('#saveStatusButton').data('edit-id', null);
                } else {
                    toastr.error('Failed to update status. Please try again.');
                }
            },
            error: function (err) {
                console.error('Error updating status:', err);
                toastr.error('An error occurred while updating the status.');
            }
        });
    });

    function fetchStatusHistory(request_id,line_id){
        $.ajax({
            url: '{{ route('sales.dmsRequest.getStatusHistory') }}',
            method: 'GET',
            data: { id: request_id , line_id : line_id },
            success: function (response) {
                $('#statusHistoryTable tbody').empty();

                response.data.forEach(function (status) {
                    var row = '<tr>';
                    row += '<td>' + status.name + '</td>';
                    row += '<td>' + (status.remark || 'No remark') + '</td>';
                    row += '<td>' + status.formatted_created_at + '</td>';
                    row += '<td><button class="btn btn-text-primary px-2 py-0 fs-3 edit-status" data-edit-id="' + status.id + '" data-status-line-id="' + status.line_id + '"  data-status-id="' + status.status + '" data-remark="' + status.remark + '" style="cursor: pointer;">' +
                        '<i class="fas fa-pencil-alt"></i>' +
                        '</button></td>';
                    row += '</tr>';
                    $('#statusHistoryTable tbody').append(row);
                });
            },
            error: function (err) {
                console.error('Error fetching status history:', err);
            }
        });
    }

    $('#statusHistoryTable').on('click', '.edit-status', function () {
        const statusId = $(this).data('status-id');
        const remark = $(this).data('remark');
        const editId = $(this).data('edit-id');
        const lineId = $(this).data('status-line-id');

        $('#statusDropdown').val(statusId);
        $('#remarkInput').val(remark);

        $('#saveStatusButton').data('edit-id', editId);
        $('#saveStatusButton').data('smartpro-line-id', lineId);
    });

    $('#updateStatusModal').on('hidden.bs.modal', function () {
        $('#saveStatusButton').data('edit-id', null);
        $('#saveStatusButton').data('smartpro-line-id', null);
    });

    $('#commentsModal').on('hidden.bs.modal', function () {
        $('#submitCommentBtn').data('order-no',null);
        $('#submitCommentBtn').data('line-id',null);
    });

    $('#order-details-table').on('click', '[data-action="uploadDocument"]', function (ev) {
        let transaction = table.row(ev.target.closest('tr')).data()
        console.log(transaction);
        const id = transaction.id;
        const smart_pro_req_id = transaction.smart_pro_req_id;
        $('#fileUploadModal').data('job-details-id', id);
        $('#fileUploadModal').data('smart-pro-req-id', smart_pro_req_id);
        $('#fileUploadModal').modal('show');
        $('#fileDescription').val('');
        updateUploadedFilesList(id,smart_pro_req_id);
    });


    $('#fileUploadForm').on('submit', function (e) {
        e.preventDefault();
        const id = $('#fileUploadModal').data('job-details-id');
        const smart_pro_req_id = $('#fileUploadModal').data('smart-pro-req-id');
        const description = $('#fileDescription').val();
        var formData = new FormData(this);
        formData.append('job_details_id', id);
        formData.append('description', description);
        $.ajax({
            url: '{{ route('sales.orders.details.uploadDocuments') }}',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')  // Send CSRF token in the header
            },
            success: function (response) {
                toastr.success('File uploaded successfully.');
                updateUploadedFilesList(id,smart_pro_req_id);
                $('#fileInput').val('');
                $('#fileDescription').val('');
            },
            error: function (err) {
                console.error('File upload failed', err);
                toastr.error('An error occurred while uploading the file.');
            }
        });
    });

    function updateUploadedFilesList(id,smart_pro_req_id) {
        $.ajax({
            url: '{{ route('sales.orders.details.getUploadDocuments') }}',
            method: 'GET',
            data: { id: id , smart_pro_request_id: smart_pro_req_id },
            success: function (response) {
                $('#uploadedDocumentsList').empty();

                // Create the table header
                var table = '<table class="table table-bordered">';
                table += '<thead><tr>';
                table += '<th>File Name</th>';
                table += '<th>Description</th>';
                table += '<th>Actions</th>';
                table += '</tr></thead><tbody>';

                // Loop through each uploaded file and create table rows
                response.uploadedFiles.forEach(function (file) {
                    table += '<tr>';
                    table += '<td><a href="' + file.url + '" target="_blank">' + file.name + '</a></td>';
                    table += '<td>' + (file.description || 'No description available') + '</td>'; // Add description or fallback message
                    table += '<td><button class="btn btn-danger btn-sm delete-file" data-file-id="' + file.id + '">Delete</button></td>';
                    table += '</tr>';
                });

                table += '</tbody></table>';

                $('#uploadedDocumentsList').append(table);

                $('.delete-file').on('click', function () {
                    var fileId = $(this).data('file-id');
                    deleteFile(fileId,smart_pro_req_id);
                });
            },
            error: function (err) {
                console.error('Failed to fetch uploaded files', err);
            }
        });
    }

    function deleteFile(fileId,smart_pro_req_id) {
        route.push('sales.dmsRequests.deleteFile', '{{ rawRoute("sales.dmsRequest.deleteFile") }}');
        const id = $('#fileUploadModal').data('job-details-id');
        Swal.fire({
            title: 'Are you sure?',
            html: `Your are about to delete the attachment against transaction. <br>This process cannot be reversed!`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (!result.value) {
                return;
            }
            console.log(123);

            ajaxRequest({
                method: 'delete',
                url: route('sales.dmsRequests.deleteFile', { id: fileId }),
                data: {
                    '_method': 'delete'
                }
            }).done(resp => {
                if (resp && resp.message) {
                    Swal.fire(resp.message, '', 'success');
                    updateUploadedFilesList(id,smart_pro_req_id);
                    return;
                }

                defaultErrorHandler();
            }).fail(defaultErrorHandler);
        });
    }

    $('#order-details-table').on('click', '[data-action="addComments"]', function(ev) {
        $('#submitCommentBtn').data('order-no','');
        $('#submitCommentBtn').data('line-id','');
        let transaction = table.row(ev.target.closest('tr')).data();
        let currentOrderNo = transaction.order_no;
        let currentLineId = transaction.id;

        $('#submitCommentBtn').data('order-no', currentOrderNo);
        $('#submitCommentBtn').data('line-id', currentLineId);

        allCommentsLoaded = false;
        fetchComments(currentOrderNo, currentLineId, true);

        $('#commentsModal').modal('show');
    });

    let isLoading = false;
    let allCommentsLoaded = false;
    let currentPage = 1;

    function fetchComments(order_no, line_id, reset = true) {
        if (isLoading || allCommentsLoaded) return;
        isLoading = true;

        // Reset pagination if this is a fresh load
        if (reset) {
            currentPage = 1;
            allCommentsLoaded = false;
            $('#commentsContainer').html(`
            <div class="text-center py-3">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        `);
        } else {
            $('#loadMoreBtn').prop('disabled', true)
                .html(`Loading... <span class="spinner-border spinner-border-sm"></span>`);
        }

        $.ajax({
            url: '{{ route('sales.orders.details.getComments') }}',
            method: 'GET',
            data: {
                order_no: order_no,
                line_id: line_id,
                page: currentPage,
                per_page: 10
            },
            success: function(response) {
                if (response.data.length > 0) {
                    let commentsHtml = '';

                    // Render comments (newest first)
                    response.data.reverse().forEach(comment => {

                         let fileHtml = '';
                        if (comment.file_url) {
                            if (comment.is_image) {
                                fileHtml = `
                                    <div class="mt-2">
                                        <a href="${comment.file_url}" target="_blank" download>
                                            <img src="${comment.file_url}" 
                                                alt="Attachment" 
                                                style="max-width:80px; max-height:80px; border-radius:4px; object-fit:cover;">
                                        </a>
                                    </div>
                                `;
                            } else {
                                let iconClass = 'fa-file-o';
                                const ext = comment.file.split('.').pop().toLowerCase();

                                if (ext === 'pdf') iconClass = 'fa-file-pdf-o';
                                else if (['doc', 'docx'].includes(ext)) iconClass = 'fa-file-word-o';

                                fileHtml = `
                                    <div class="mt-2">
                                        <a href="${comment.file_url}" target="_blank" download class="text-decoration-none">
                                            <i class="fa ${iconClass}" aria-hidden="true"></i> ${comment.file}
                                        </a>
                                    </div>
                                `;
                            }
                        }

                        commentsHtml += `
                    <div class="comment-item mb-3 border-bottom pb-2">
                        <div class="d-flex justify-content-between">
                            <strong class="text-primary">${comment.creator_name}</strong>
                            <small class="text-muted">${formatDate(comment.created_at)}</small>
                        </div>
                        <p class="mb-0 mt-1">${comment.comment}</p>
                        ${fileHtml}
                    </div>
                    `;
                    });

                    // Initial load: replace container
                    if (reset) {
                        $('#commentsContainer').html(commentsHtml);
                        setTimeout(() => {
                            $('#commentsContainer').scrollTop($('#commentsContainer')[0].scrollHeight);
                        }, 50);
                    }
                    // Load more: append older comments below existing ones
                    else {
                        $('#commentsContainer').prepend(commentsHtml);
                    }

                    // Remove existing load more button if it exists
                    $('#loadMoreContainer').remove();

                    $('#commentFile').val('');
                    $('#fileStatus').text('No file attached')
                            .removeClass('text-success')
                            .addClass('text-muted');
                    $('#filePreview').addClass('d-none').attr('src', '');
                    $('#removeFileBtn').addClass('d-none');

                    // Add new load more button if there are more pages
                    if (currentPage < response.meta.last_page) {
                        $('#commentsContainer').prepend(`
                        <div class="text-center mb-3" id="loadMoreContainer">
                            <button id="loadMoreBtn" class="btn btn-outline-primary">
                                <span class="btn-text">Load Older Comments</span>
                                <span class="spinner-border spinner-border-sm d-none"></span>
                            </button>
                        </div>
                    `);

                        $('#loadMoreBtn').off('click').on('click', () => {
                            currentPage++; // Increment before fetching next page
                            fetchComments(order_no, line_id, false);
                        });
                    } else {
                        allCommentsLoaded = true;
                    }
                }
                // No comments found (initial load)
                else if (reset) {
                    $('#commentsContainer').html('<p class="text-muted text-center">No comments found</p>');
                }
            },
            error: function(err) {
                console.error('Failed to fetch comments', err);
                if (reset) {
                    $('#commentsContainer').html(`
                <div class="alert alert-danger">
                    Failed to load comments. Please try again.
                </div>
                `);
                }
                $('#loadMoreBtn').prop('disabled', false)
                    .html('<span class="btn-text">Load Older Comments</span>');
            },
            complete: function() {
                isLoading = false;
            }
        });
    }

    function formatDate(dateString) {
        const options = {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        };
        return new Date(dateString).toLocaleDateString('en-US', options);
    }

    $('#commentForm').on('submit', function(e) {
        e.preventDefault();

        const commentText = $('#commentText').val().trim();

        const currentOrderNo =  $('#submitCommentBtn').data('order-no');
        const currentLineId = $('#submitCommentBtn').data('line-id');
        const fileInput = $('#commentFile')[0].files[0];
        const maxSize = 5 * 1024 * 1024; 

        if (fileInput && fileInput.size > maxSize) {
            alert('Attachment size must be 5 MB or less.');
            return;
        }

        if (!commentText) return;

        const submitBtn = $('#submitCommentBtn');
        submitBtn.prop('disabled', true);
        $('#commentSpinner').removeClass('d-none');
        $('.submit-text').text('Posting...');

        let formData = new FormData();
        formData.append('order_no', currentOrderNo);
        formData.append('line_id', currentLineId);
        formData.append('comment', commentText);
        formData.append('_token', '{{ csrf_token() }}');
        if (fileInput) {
            formData.append('file', fileInput);
        }

        $.ajax({
            url: '{{ route("sales.orders.details.postComments") }}',
            method: 'POST',
            data: formData,
            processData: false, 
            contentType: false,
            success: function(response) {
                // Clear input
                $('#commentText').val('');
                isLoading = false;
                allCommentsLoaded = false;
                currentPage = 1;
                fetchComments(currentOrderNo, currentLineId);

            },
            error: function(xhr) {
                
               let res = xhr.responseJSON;
                if (res && res.messages && res.messages.file) {
                    alert(res.messages.file[0]);
                } else {
                    alert('Failed to post comment. Please try again.');
                }
            },
            complete: function() {
                submitBtn.prop('disabled', false);
                $('#commentSpinner').addClass('d-none');
                $('.submit-text').text('Post Comment');
            }
        });
    });

       $('#commentFile').on('change', function () {
            let fileStatus = $('#fileStatus');
            let removeBtn = $('#removeFileBtn');
            let previewImg = $('#filePreview');

            if (this.files.length > 0) {
                let file = this.files[0];
                let fileName = file.name;
                let fileExt = file.name.split('.').pop().toLowerCase();

                fileStatus.text(`Attached: ${fileName}`).removeClass('text-muted').addClass('text-success');
                removeBtn.removeClass('d-none');
                if (['jpg', 'jpeg', 'png', 'gif', 'svg'].includes(fileExt)) {
                    let reader = new FileReader();
                    reader.onload = function (e) {
                        previewImg.attr('src', e.target.result).removeClass('d-none');
                    };
                    reader.readAsDataURL(file);
                } else {
                    previewImg.addClass('d-none').attr('src', '');
                }
            } else {
                fileStatus.text('No file attached').removeClass('text-success').addClass('text-muted');
                removeBtn.addClass('d-none');
                previewImg.addClass('d-none').attr('src', '');
            }
        });

        $('#removeFileBtn').on('click', function () {
            $('#commentFile').val('');
            $('#fileStatus').text('No file attached').removeClass('text-success').addClass('text-muted');
            $('#filePreview').addClass('d-none').attr('src', '');
            $(this).addClass('d-none');
        });

    // Expose the table
    window.OrderDetailsDataTable = table;
});
</script>
@endpush
