@extends('layout.app')

@section('title', 'Employees Attendance Report')

@section('page')

<div class="container-fluid">
    <div>
        <h1 class="d-inline-block my-10">Attendance Report</h1>
    </div>
    
    <div class="card">
        <div class="card-body">
            <form id="attendanceReportForm" method="GET">
                <div class="row mb-3">
                    <div class="col-md-2">
                        <label for="w_company" class="form-label">Working Company:</label>
                        <select name="w_company[]" class="form-control" id="w_company" data-control="select2" data-placeholder=" -- Select Working Company -- " multiple >
                            @foreach ($wCompanies as $wCompany)
                                <option value="{{ $wCompany->id }}" {{ (isset($userInputs['w_company']) && in_array($wCompany->id, $userInputs['w_company'])) ? 'selected' : '' }} >{{ $wCompany->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="department_id" class="form-label">Department:</label>
                        <select name="department_id[]" class="form-control" id="department_id" data-control="select2" data-placeholder=" -- Select Department -- " multiple >
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" {{ (isset($userInputs['department_id']) && in_array($department->id, $userInputs['department_id'])) ? 'selected' : '' }} >{{ $department->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="employee_id" class="form-label">Employee:</label>
                        <select name="employee_id[]" class="form-control" id="employee_id" data-control="select2" data-placeholder=" -- Select Employee -- " multiple >
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}" {{ (isset($userInputs['employee_id']) && in_array($employee->id, $userInputs['employee_id'])) ? 'selected' : '' }} >{{ $employee->formatted_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="shift_id" class="form-label">Shift:</label>
                        <select name="shift_id[]" class="form-control" id="shift_id" data-control="select2" data-placeholder=" -- Select Shift -- " multiple >
                            @foreach ($shifts as $shift)
                                <option value="{{ $shift->id }}" {{ (isset($userInputs['shift_id']) && in_array($shift->id, $userInputs['shift_id'])) ? 'selected' : '' }} >{{ $shift->code }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label for="from_date" class="form-label">Date Period:</label>
                            <div
                                id="attendance_from_range"
                                class="input-group input-daterange"
                                data-control='bsDatepicker'
                                data-date-keep-empty-values="true"
                                data-date-clear-btn="true">
                                <input
                                type="text"
                                name="attendance_from_start"
                                id="attendance_from_start"
                                class="form-control"
                                autocomplete="off"
                                placeholder="d-MMM-yyyy"
                                value="{{ (isset($userInputs['attendance_from_start']) && $userInputs['attendance_from_start'] != '') ? date(dateformat(), strtotime($userInputs['attendance_from_start'])) : date(dateformat()) }}">
                                <div class="input-group-text input-group-addon px-4 rounded-0 border-left-0 border-right-0">to</div>
                                <input
                                type="text"
                                name="attendance_from_end"
                                id="attendance_from_end"
                                class="form-control"
                                autocomplete="off"
                                value="{{ (isset($userInputs['attendance_from_end']) && $userInputs['attendance_from_end'] != '') ? date(dateformat(), strtotime($userInputs['attendance_from_end'])) : date(dateformat()) }}"
                                placeholder="d-MMM-yyyy">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label for="order_by" class="form-label">Order By:</label>
                        <select name="order_by" class="form-control" id="order_by" data-control="select2" data-placeholder=" -- Select Group By -- ">
                            <option value="employee_id" {{ (isset($userInputs['order_by']) && $userInputs['order_by'] == 'employee_id') ? 'selected' : '' }}>Employee ID</option>
                            <option value="date" {{ (isset($userInputs['order_by']) && $userInputs['order_by'] == 'date') ? 'selected' : '' }}>Date</option>
                        </select>
                    </div>
                    
                <div class="col-12 mt-6 text-end">
                    <button type="submit" class="btn btn-primary m-2">Filter</button>
                    <button type="button" data-export="xlsx" class="btn btn-primary m-2">Excel</button>
                    <button type="button" data-export="pdf" class="btn btn-primary m-2">PDF</button>
                    <button type="reset" class="btn btn-secondary m-2">Reset</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card mt-10">
        <div class="card-body">
            <div class="w-100 table-responsive">
                <table id="attendance-report-table" class="table-striped table w-100 table-row-bordered g-3 text-nowrap thead-strong">
                    <thead>
                        <tr>
                            <th>Employee Id</th>
                            <th>Employee Name</th>
                            <th>Date</th>
                            <th>Shift</th>
                            <th>Punch In</th>
                            <th>Punch Out</th>
                            <th>Duration</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($resultList as $key => $value) 
                            <tr>
                                <td>{{ $value->employee_ref }}</td>
                                <td>{{ $value->employee_name }}</td>
                                <td>{{ \Carbon\Carbon::parse($value->date)->format('d-M-y') }}</td>
                                <td>{{ $value->shift_code }}</td>
                                <td>{{ $value->punchin ? \Carbon\Carbon::parse($value->punchin)->format('h:i:s A') : '-' }}</td>
                                <td>{{ $value->punchout2 ? \Carbon\Carbon::parse($value->punchout2)->format('h:i:s A') : ( $value->punchout ? \Carbon\Carbon::parse($value->punchout)->format('h:i:s A') : '-' ) }}</td>
                                <td>{{ $value->total_work_duration }}</td>
                                <td>{{ $dutyStatus[$value->duty_status] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-10">
                <p> Page {{ $resultList->currentPage() }} of {{ $resultList->lastPage() }} <br></p>
                <div class="pagination d-flex justify-around">
                    {{ $resultList->appends(request()->query())->links() }}
                </div>
            </div>
        </div>
    </div>
    
</div>

@endsection

@push('scripts')
<script>
    $(document).ready(function() {

        $('#employee_id, #w_company, #department_id, #shift_id, #day_status').select2();

        $('#attendanceReportForm').on('reset', function() {
            setTimeout(() => {
                $('#w_company option, #department_id option, #employee_id option, #shift_id option').removeAttr('selected');
                $('#w_company, #department_id, #employee_id, #shift_id').val('').trigger('change');
                $("input[data-control='bsDatepicker'], [data-control='bsDatepicker'] input").val('').trigger('change');
            })
        });  
        
        $('#attendance-report-table').DataTable({
            paging: false, 
            info: false,
            ordering: false
        });

        route.push('attendanceReport.export', '{{ rawRoute('attendanceReport.export') }}');

        $('button[data-export]').on('click', function(e) {
            const form   = document.querySelector('#attendanceReportForm');
            let formData = new FormData(form);
            const actionType = $(this).data('export');
            formData.append('actionType', actionType);

            ajaxRequest({
                url: '{{ route('attendanceReport.export') }}',
                contentType: false,
                processData: false,
                method: 'POST',
                data: formData
            }).done(resp => {
                if (resp && resp.redirect_to) {
                    window.location = resp.redirect_to;
                } else {
                    defaultErrorHandler();
                }
            }).fail(defaultErrorHandler);
        })

    });
</script>
@endpush