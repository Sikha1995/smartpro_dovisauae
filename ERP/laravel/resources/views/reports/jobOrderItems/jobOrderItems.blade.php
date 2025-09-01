@extends('layout.app')

@section('title', 'Job Order Time Tracking Report')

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
            background: #fff;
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
        .dt-buttons {
            margin-bottom: 10px;
        }
        .details-table thead th:last-child,
        .details-table tbody td:last-child {
            position: sticky;
            right: 0;
            background: #fff;      
            z-index: 3;            
            min-width: 180px;      
            white-space: nowrap; 
        }
        .details-table thead th:nth-last-child(2),
        .details-table tbody td:nth-last-child(2) {
            background: #fff;
            z-index: 2;
        }
        .details-table thead th:last-child,
        .details-table tbody td:last-child {
            position: static !important;
        }
    </style>
@endpush

@section('page')

<div class="container-fluid">
    <h1 class="mb-10">Job Order Time Tracking Report</h1>

    <form method="get" id="filter_form" enctype="multipart/form-data">
        <div class="row">
            <div class="form-group col-md-6 col-lg-3 col-xl-2 mt-5">
                <label for="order_reference">Order #</label>
                <input class="form-control" type="text" name="order_reference" id="order_reference" value="{{ $inputs['order_reference'] }}">
            </div>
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

               <div class="mw-100 p-2 bg-white rounded mt-2" style="overflow-x:auto;">
                <table id="job-order-line-items"
                    class="table details-table table-striped table-bordered table-hover gx-3 w-100 text-nowrap thead-strong">
                    <thead>
                    <tr>
                    <th>SL No</th>
                    <th>Ref</th>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Assignee</th>
                    <th>Service Name</th>
                    <th>Priority</th>
                    <th>Estimated Time</th>
                    <th>Time Taken</th>
                    <th>Invoice Time</th>
                    <th>Created Time</th>
                    <th>Initial Status Time</th>
                    <th>Completion Status Time</th>
                    <th>Mark as Completed Time</th>
                </tr>
                </thead>
                <tbody>
                <!-- Data will be populated by DataTables -->
                </tbody>
            </table>
    </div>
</div>

@endsection

@push('scripts')
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>

<script>
    $(document).ready(function () {
            const table = $('#job-order-line-items').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('reports.jobOrderLineItem.detailed') }}",
                    type: 'GET',
                    data: function (data) {
                        const formData = new FormData(document.getElementById('filter_form'));
                        return Object.assign(data, Object.fromEntries(formData.entries()));
                    },
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                },
                dom: 'Bfrtip',
                buttons: [
                    {
                        extend: 'excelHtml5',
                        title: 'Job Order Items',
                        text: '<i class="fa fa-file-excel"></i> Export Excel',
                        className: 'btn btn-success'
                    },
                    {
                        extend: 'pdfHtml5',
                        title: 'Job Order Items',
                        text: '<i class="fa fa-file-pdf"></i> Export PDF',
                        className: 'btn btn-danger',
                        orientation: 'landscape',
                        pageSize: 'A4',
                        exportOptions: {
                            columns: ':visible'
                        }
                    }
                ],
                scrollX: true, 
                scrollY: "400px", 
                scrollCollapse: true,
                paging: true,
                columns: [
                    { 
                        data: 'DT_RowIndex', 
                        title: "Sl no", 
                        orderable: false, 
                        searchable: false 
                    },
                    {
                        data: 'line_reference',
                        name: 'line_reference',
                    },
                    {
                        data: 'reference',
                        name: 'reference',
                    },
                    {
                        data: 'customer',
                        name: 'customer',
                    },
                    {
                        data: 'assignee',
                        name: 'assignee',
                    },
                    {
                        data: 'service',
                        name: 'service'
                    },
                    {
                        data: 'priority',
                        name: 'priority' ,
                        render: function (data, type, row) {
                            if (!data) return '';
                            const bgColor = row.priority_color || '#f0f0f0';
                            return `<span class="fw-bolder p-1 px-2 rounded" style="background-color: ${bgColor}; color: #fff;">
                                        ${data}
                                    </span>`;
                        },
                    },
                    {  
                        data: 'estimated_time',
                        name: 'estimated_time',
                        render: function (data, type, row) {
                            if (!data) return '';

                            const totalSeconds = parseInt(data, 10); // assuming backend sends raw seconds
                            const days = Math.floor(totalSeconds / 86400);
                            const hours = Math.floor((totalSeconds % 86400) / 3600);
                            const minutes = Math.floor((totalSeconds % 3600) / 60);
                            const seconds = totalSeconds % 60;

                            const formattedTime = 
                                (days > 0 ? String(days).padStart(2, '0') + 'd ' : '') +
                                String(hours).padStart(2, '0') + ":" +
                                String(minutes).padStart(2, '0') + ":" +
                                String(seconds).padStart(2, '0');

                            return `<span class="px-3 py-1 rounded fw-bold" 
                                        style="background-color: #ffe8cc; color: #7f4f24; display: inline-block;">
                                        ${formattedTime}
                                    </span>`;
                        },
                    },
                    { 
                        data: 'total_duration', 
                        name: 'total_duration',
                        render: function (data, type, row) {
                            if (!data) return '';

                            const totalSeconds = parseInt(data, 10);
                            const days = Math.floor(totalSeconds / 86400);
                            const hours = Math.floor((totalSeconds % 86400) / 3600);
                            const minutes = Math.floor((totalSeconds % 3600) / 60);
                            const seconds = totalSeconds % 60;

                            const formattedTime = 
                                (days > 0 ? String(days).padStart(2, '0') + 'd ' : '') +
                                String(hours).padStart(2, '0') + ":" +
                                String(minutes).padStart(2, '0') + ":" +
                                String(seconds).padStart(2, '0');

                            return `<span class="px-3 py-1 rounded fw-bold" 
                                        style="background-color: #d0ebff; color: #084298; display: inline-block;">
                                        ${formattedTime}
                                    </span>`;
                        },
                    },
                    {
                        data: 'invoice_time',
                        name: 'invoice_time',
                        render: function(data) {
                            return data ? moment(data).format('YYYY-MM-DD HH:mm:ss') : '';
                        }
                    },
                    {
                        data: 'order_date',
                        name: 'order_date',
                    },
                    {
                        data: 'initial_status_time',
                        name: 'initial_status_time',
                        render: function(data) {
                            return data ? moment(data).format('YYYY-MM-DD HH:mm:ss') : '';
                        }
                    },
                    {
                        data: 'completion_status_time',
                        name: 'completion_status_time',
                        render: function(data) {
                            return data ? moment(data).format('YYYY-MM-DD HH:mm:ss') : '';
                        }
                    },
                    {
                        data: 'mark_as_completed_time',
                        name: 'mark_as_completed_time',
                        render: function(data) {
                            return data ? moment(data).format('YYYY-MM-DD HH:mm:ss') : '';
                        }
                    },
                ],
                order: [[1, 'desc']]
            });

            // Reload table on form submit
            $('#filter_form').on('submit', function (e) {
                e.preventDefault();
                table.ajax.reload();
            });
        });
</script>
@endpush
