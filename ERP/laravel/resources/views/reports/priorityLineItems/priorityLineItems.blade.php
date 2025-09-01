@extends('layout.app')

@section('title', 'Priority Transactions Report')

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
    </style>
@endpush

@section('page')

<div class="container-fluid">
    <h1 class="mb-10">Priority Transactions</h1>

    <form method="get" id="filter_form" enctype="multipart/form-data">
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
        <table id="priority-line-items" class="table details-table table-striped table-bordered table-hover gx-3 w-100 text-nowrap thead-strong">
                <thead>
                <tr>
                    <th>SL No</th>
                    <th>Reference</th>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Service Name</th>
                    <th>Assignee</th>
                    <th>Priority</th>
                    <th>Estimated Time</th>
                    <th>Time Taken</th>
                    <th>Status</th>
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
<script>
    $(document).ready(function () {
            const table = $('#priority-line-items').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('reports.priorityLineItems.detailed') }}",
                    type: 'GET',
                    data: function (data) {
                        const formData = new FormData(document.getElementById('filter_form'));
                        return Object.assign(data, Object.fromEntries(formData.entries()));
                    },
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                },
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
                        data: 'service',
                        name: 'service'
                    },
                    {
                        data: 'assignee',
                        name: 'assignee'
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
                            const time = data ?? '';
                            return `<span class="px-3 py-1 rounded fw-bold" 
                                        style="background-color: #ffe8cc; color: #7f4f24; display: inline-block;">
                                        ${time}
                                    </span>`;
                        },
                    },
                    { 
                        data: 'total_duration', 
                        name: 'total_duration',
                        render: function (data, type, row) {
                            const time = data ?? '';
                            return `<span class="px-3 py-1 rounded fw-bold" 
                                        style="background-color: #d0ebff; color: #084298; display: inline-block;">
                                        ${time}
                                    </span>`;
                        },
                    },
                    {
                        data: 'status',
                        name: 'status',
                        render: function(data, type, row) {
                            let color = '#198754';

                            if (data === 'Delayed') {
                                color = '#dc3545'; 
                            } else if (data === 'In Progress') {
                                color = '#0d6efd'; 
                            }

                            return `<span class="fw-bold px-2 py-1 rounded" style="color: #fff; background-color: ${color};">
                                        ${data}
                                    </span>`;
                        }
                    }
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
