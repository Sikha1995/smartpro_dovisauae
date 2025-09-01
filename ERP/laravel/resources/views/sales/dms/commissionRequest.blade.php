@extends('layout.app')

@section('title', 'SMART PRO - Commission Requests')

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
        #document-table th {
            font-weight: bold;
        }
        #request-items-table th {
            font-weight: bold;
        }
         #statusHistoryTable th {
             font-weight: bold;
         }
    </style>
@endpush

@section('page')

    <div class="container-fluid">
        <h1 class="mb-10">{{trans('SMART PRO Commission Requests')}}</h1>
        <div id="filter-commission" class="filter-tab-content">
        <form action="{{ route('sales.commissionRequests.data') }}" method="POST" id="filter_form_requests" enctype="multipart/form-data">
            <div class="row">

                <div class="form-group col-md-6 col-lg-3 col-xl-2 mt-5">
                    <label for="order_date_range"><?= trans('Request Date') ?>:</label>
                    <div
                        id="order_date_range"
                        class="input-group input-daterange"
                        data-control='bsDatepicker'
                        data-date-keep-empty-values="true"
                        data-date-clear-btn="true">
                        <input
                            type="text"
                            name="req_date_from"
                            id="req_date_from"
                            class="form-control"
                            autocomplete="off"
                            placeholder="<?= (new \DateTime('2024-01-01'))->format(dateformat()) ?>"
                            value="<?= $inputs['req_date_from'] ?>">
                        <div class="input-group-text input-group-addon px-4 rounded-0 border-left-0 border-right-0">to</div>
                        <input
                            type="text"
                            name="req_date_till"
                            id="req_date_till"
                            class="form-control"
                            autocomplete="off"
                            value="<?= $inputs['req_date_till'] ?>"
                            placeholder="<?= (new \DateTime('2024-01-01'))->format(dateformat()) ?>">
                    </div>
                </div>

                <div class="form-group col-md-6 col-lg-3 col-xl-2 mt-5">
                    <label for="debtor_no">Customer</label>
                    <select class="form-select" name="debtor_no" id="debtor_no">
                        <option value="">-- select --</option>
                        @foreach ($customers as $key => $value)
                            <option value="{{ $key }}" @if ($key == $inputs['debtor_no']) selected @endif>{{ $value }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 text-end">
                    <button name="submit" type="submit" id="filter_requests_btn" class="btn btn-primary btn-sm-block mx-2">Filter Requests</button>
                </div>
            </div>
        </form>
        </div>
        <div id="filter-redeem" class="filter-tab-content d-none">
            <form action="{{ route('sales.commissionRequests.data') }}" method="POST" id="filter_form_redeem" enctype="multipart/form-data">
                <div class="row">

                    <div class="form-group col-md-6 col-lg-3 col-xl-2 mt-5">
                        <label for="order_date_range"><?= trans('Request Date') ?>:</label>
                        <div
                            id="order_date_range"
                            class="input-group input-daterange"
                            data-control='bsDatepicker'
                            data-date-keep-empty-values="true"
                            data-date-clear-btn="true">
                            <input
                                type="text"
                                name="req_date_from"
                                id="req_date_from"
                                class="form-control"
                                autocomplete="off"
                                placeholder="<?= (new \DateTime('2024-01-01'))->format(dateformat()) ?>"
                                value="<?= $inputs['req_date_from'] ?>">
                            <div class="input-group-text input-group-addon px-4 rounded-0 border-left-0 border-right-0">to</div>
                            <input
                                type="text"
                                name="req_date_till"
                                id="req_date_till"
                                class="form-control"
                                autocomplete="off"
                                value="<?= $inputs['req_date_till'] ?>"
                                placeholder="<?= (new \DateTime('2024-01-01'))->format(dateformat()) ?>">
                        </div>
                    </div>

                    <div class="form-group col-md-6 col-lg-3 col-xl-2 mt-5">
                        <label for="debtor_no">Customer</label>
                        <select class="form-select" name="debtor_no" id="debtor_no">
                            <option value="">-- select --</option>
                            @foreach ($customers as $key => $value)
                                <option value="{{ $key }}" @if ($key == $inputs['debtor_no']) selected @endif>{{ $value }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 text-end">
                        <button name="submit" type="submit" id="filter_redeem_btn" class="btn btn-primary btn-sm-block mx-2">Filter Redeem</button>
                    </div>
                </div>
            </form>
        </div>
        <div class="modal fade" id="confirmStatusModal" tabindex="-1" aria-labelledby="confirmStatusModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Confirmation</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p id="confirmStatusText">Are you sure?</p>
                        <input type="hidden" id="confirmStatusId">
                        <input type="hidden" id="confirmStatusValue">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" id="confirmStatusBtn">Yes, Confirm</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="redeemModal" tabindex="-1" aria-labelledby="redeemModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <form id="redeemForm" enctype="multipart/form-data">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Redeem Commission</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>

                        <div class="modal-body">
                            <input type="hidden" id="redeem_request_id" name="request_id">

                            <div class="mb-3">
                                <label for="trans_date" class="form-label">Transaction Date</label>
                                <input type="date" name="trans_date" id="trans_date" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label for="amount" class="form-label">Amount</label>
                                <input type="number" name="amount" id="amount" step="0.01" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label for="trans_mode" class="form-label">Transaction Mode</label>
                                <select name="trans_mode" id="trans_mode" class="form-control">
                                    @foreach ($transactionModes as $label => $value)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="trans_id" class="form-label">Transaction ID</label>
                                <input type="text" name="trans_id" id="trans_id" class="form-control">
                            </div>

                            <div class="mb-3">
                                <label for="trans_file" class="form-label">Upload File</label>
                                <input type="file" name="trans_file" id="trans_file" class="form-control">
                            </div>

                            <div class="mb-3">
                                <label for="comments" class="form-label">Comments</label>
                                <textarea name="comments" id="comments" class="form-control" rows="3"></textarea>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success">Redeem</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>


        <ul class="nav nav-tabs mt-4" id="commissionTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-current" data-bs-toggle="tab" data-bs-target="#tab-current-pane" type="button" role="tab" aria-controls="tab-current-pane" aria-selected="true">
                    Commission Requests
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-second" data-bs-toggle="tab" data-bs-target="#tab-second-pane" type="button" role="tab" aria-controls="tab-second-pane" aria-selected="false">
                    Redeemed history
                </button>
            </li>
        </ul>

        <div class="tab-content mt-3" id="commissionTabContent">
            <div class="tab-pane fade show active" id="tab-current-pane" role="tabpanel" aria-labelledby="tab-current">
                <!-- Existing Table -->
                <div class="mw-100 p-2 bg-white rounded mt-2">
                    <table id="commission-details-table" class="table details-table table-striped table-bordered table-hover gx-3 w-100 text-nowrap thead-strong">
                        <thead>
                            <tr>
                                <th>SL No</th>
                                <th>Reference</th>
                                <th>Customer name</th>
                                <th>Commission</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <div class="tab-pane fade" id="tab-second-pane" role="tabpanel" aria-labelledby="tab-second">
                <div class="mw-100 p-2 bg-white rounded mt-2">
                    <table id="redeem-details-table" class="table details-table table-striped table-bordered table-hover gx-3 w-100 text-nowrap thead-strong">
                        <thead>
                            <tr>
                                <th>SL No</th>
                                <th>Reference</th>
                                <th>Transaction Date</th>
                                <th>Amount</th>
                                <th>Transaction Mode</th>
                                <th>Transaction ID</th>
                                <th>Comments</th>
                                <th>File</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    $(document).ready(function () {
        const table = $('#commission-details-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('sales.commissionRequests.data') }}",
                type: 'POST',
                data: function (data) {
                    const formData = new FormData(document.getElementById('filter_form_requests'));
                    return Object.assign(data, Object.fromEntries(formData.entries()));
                },
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            },
            columns: [
                {
                    data: null,
                    name: 'sl_no',
                    orderable: false,
                    searchable: false,
                    render: function (data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                },
                { data: 'reference', name: 'cr.reference' },
                { data: 'relation_name', name: 'cr.name' },
                { data: 'commission', name: 'cc.commission' },
                { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-center' }
            ],
            order: [[1, 'desc']]
        });

        $('#filter_requests_btn').on('click', function (e) {
            e.preventDefault();
            table.ajax.reload(); // only reload commission requests
        });

        $('#filter_redeem_btn').on('click', function (e) {
            e.preventDefault();
            secondTable.ajax.reload(); // only reload redeem table
        });
        // Handle Approve and Reject buttons
        $(document).on('click', '.approve-btn, .reject-btn', function () {
            const id = $(this).data('id');
            const isApprove = $(this).hasClass('approve-btn');
            const status = isApprove ? 1 : 2;
            const actionText = isApprove ? 'approve' : 'reject';

            $('#confirmStatusId').val(id);
            $('#confirmStatusValue').val(status);
            $('#confirmStatusText').text(`Are you sure you want to ${actionText} this request?`);

            $('#confirmStatusModal').modal('show');
        });

        // Confirm button inside modal
        $('#confirmStatusBtn').on('click', function () {
            const id = $('#confirmStatusId').val();
            const status = $('#confirmStatusValue').val();

            $.ajax({
                url: "{{ route('commissionRequests.updateStatus') }}",
                type: 'POST',
                data: {
                    id: id,
                    status: status
                },
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                success: function (response) {
                    $('#confirmStatusModal').modal('hide');
                    $('#commission-details-table').DataTable().ajax.reload(null, false);
                },
                error: function (xhr) {
                    $('#confirmStatusModal').modal('hide');
                    alert(xhr.responseJSON?.message || 'Something went wrong.');
                }
            });
        });
        $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
            const target = $(e.target).data('bsTarget');

            if (target === '#tab-current-pane') {
                $('#filter-commission').removeClass('d-none');
                $('#filter-redeem').addClass('d-none');
            } else if (target === '#tab-second-pane') {
                $('#filter-commission').addClass('d-none');
                $('#filter-redeem').removeClass('d-none');
            }
        });
    });
    // Open redeem modal
    $(document).on('click', '.redeem-btn', function () {
        const requestId = $(this).data('id');
        $('#redeem_request_id').val(requestId);
        $('#redeemForm')[0].reset();
        $('#redeemModal').modal('show');
    });

    $(document).ready(function () {
        $('#redeemForm').on('submit', function (e) {
            e.preventDefault();
            // Clear previous errors
            $('.text-danger').remove();

            const request_id = $('#redeem_request_id').val();
            const trans_date = $('#trans_date').val();
            const amount = $('#amount').val();
            const trans_mode = $('#trans_mode').val();
            const trans_id = $('#trans_id').val();
            const comments = $('#comments').val();
            const fileInput = $('#trans_file')[0];
            
            // Frontend validation
            let hasError = false;
            if (!trans_date) {
                $('#trans_date').after('<div class="text-danger">Transaction date is required</div>');
                hasError = true;
            }
            if (!amount) {
                $('#amount').after('<div class="text-danger">Amount is required</div>');
                hasError = true;
            }
            if (!trans_mode) {
                $('#trans_mode').after('<div class="text-danger">Transaction mode is required</div>');
                hasError = true;
            }
            if (hasError) return;

            let formData = new FormData();
            formData.append('request_id', request_id);
            formData.append('trans_date', trans_date);
            formData.append('amount', amount);
            formData.append('trans_mode', trans_mode);
            formData.append('trans_id', trans_id);
            formData.append('comments', comments);
            if (fileInput.files.length > 0) {
                formData.append('trans_file', fileInput.files[0]);
            }
            $.ajax({
                url: "{{ route('commissionRequests.redeem') }}",
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                success: function (response) {
                    $('#redeemModal').modal('hide');
                    $('#commission-details-table').DataTable().ajax.reload(null, false);
                    toastr.success(response.message || 'Commission redeemed successfully.');
                },
                error: function (xhr) {
                    const errors = xhr.responseJSON.errors || {};
                    for (let key in errors) {
                        $(`#${key}`).after(`<div class="text-danger">${errors[key][0]}</div>`);
                    }
                }
            });
        });
    });
    const secondTable = $('#redeem-details-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('commissionRequests.history') }}",
            type: 'POST',
            data: function (data) {
                const formData = new FormData(document.getElementById('filter_form_redeem'));
                return Object.assign(data, Object.fromEntries(formData.entries()));
            },
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        },
        columns: [
            {
                data: null,
                name: 'sl_no',
                orderable: false,
                searchable: false,
                render: function (data, type, row, meta) {
                    return meta.row + meta.settings._iDisplayStart + 1;
                }
            },
            { data: 'reference', name: 'cc.reference' },
            { data: 'trans_date', name: 'r.trans_date' },
            { data: 'amount', name: 'r.amount' },
            { data: 'trans_mode', name: 'r.trans_mode' },
            { data: 'trans_id', name: 'r.trans_id' },
            { data: 'comments', name: 'r.comments' },
            {
                data: 'trans_file',
                name: 'r.trans_file',
                render: function (data) {
                    if (!data) return '';
                    return `<a href="${data}" target="_blank">View</a>`;
                }
            }
        ],
        order: [[2, 'desc']]
    });
    const activeTab = $('.nav-link.active').data('bsTarget');
    if (activeTab === '#tab-second-pane') {
        $('#filter-commission').addClass('d-none');
        $('#filter-redeem').removeClass('d-none');
    } else {
        $('#filter-commission').removeClass('d-none');
        $('#filter-redeem').addClass('d-none');
    }
</script>

@endpush
