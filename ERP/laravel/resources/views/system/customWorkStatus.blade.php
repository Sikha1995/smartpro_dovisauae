@extends('layout.app')

@section('title', 'Manage Custom Work Status')

@section('page')
    <div class="container">
        <div>
            <h1 class="d-inline-block my-10">Manage Custom Work Status</h1>
            <button id="addNewTypeBtn" class="btn btn-primary float-end my-10">
                <span class="fa fa-plus mx-2"></span> Add New Status
            </button>
        </div>
        <div class="card mt-10">
            <div class="card-body">
                <div class="w-100 table-responsive">
                    <table id="status-table" class="table-striped table w-100 table-row-bordered g-3 text-nowrap thead-strong">
                        <thead>
                            <tr>
                                <th>Sl No</th>
                                <th>Name</th>
                                <th>Custom Remark</th>
                                <th>Email Notification</th>
                                <th>Sms Notification</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        <thead>
                        <tbody>
                            @foreach ($customWorkStatuses as $index => $status)
                                <tr data-id="{{ $status->id }}">
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $status->name }}</td>
                                    <td>{{ $status->custom_remark }}</td>
                                    <td>
                                        {!! $status->email_notification ? '<span class="text-success">✅</span>' : '<span class="text-danger">❌</span>' !!}
                                    </td>
                                    <td>
                                        {!! $status->sms_notification ? '<span class="text-success">✅</span>' : '<span class="text-danger">❌</span>' !!}
                                    </td>
                                    <td>
                                    @if ($status->active)
                                        <span class="text-success">Active</span>
                                    @else
                                        <span class="text-danger">Inactive</span>
                                    @endif
                                    </td>
                                    <td>
                                        <!-- Action buttons for Edit and Delete -->
                                        <button data-action="edit" class="btn btn-info">Edit</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <form id="updateStatusForm">
            <div class="modal fade" id="editStatusModal" tabindex="-1" aria-labelledby="statusModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <input type="hidden" name="id" id="id" class="form-control" value="">

                    <div class="modal-content">
                        <div class="modal-header">
                            <h2 class="modal-title" id="statusModalLabel">Edit Status</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>

                        <div class="modal-body p-5 bg-light">

                            <div class="form-group row mt-5">
                                <label class="col-sm-3 col-form-label required" for="name">Name:</label>
                                <div class="col-sm-9">
                                    <input
                                        type="text"
                                        name="name"
                                        id="name"
                                        class="form-control"
                                        value=""
                                        required>
                                </div>
                            </div>

                            <div class="form-group row mt-5">
                                <label class="col-sm-3 col-form-label" for="custom_remark">Custom Remark:</label>
                                <div class="col-sm-9">
                                    <textarea
                                        name="custom_remark"
                                        id="custom_remark"
                                        class="form-control"
                                        rows="4"
                                        ></textarea>
                                </div>
                            </div>
                            <div class="form-group row mt-5">
                                <label class="col-sm-3 col-form-label" for="active">Status:</label>
                                <div class="col-sm-9">
                                    <select name="active" id="active" class="form-control">
                                        <option value="1">Active</option>
                                        <option value="0">Inactive</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row mt-5">

                                <div class="col-sm-6">
                                    <div class="form-check">
                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            name="email_notification"
                                            id="email_notification"
                                            value="1">
                                        <label class="form-check-label" for="email_notification">Enable Email Notification</label>
                                    </div>
                                </div>

                                <div class="col-sm-6">
                                    <div class="form-check">
                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            name="sms_notification"
                                            id="sms_notification"
                                            value="1">
                                        <label class="form-check-label" for="sms_notification">Enable SMS Notification</label>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group row mt-5">

                                <div class="col-sm-6">
                                    <div class="form-check">
                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            name="is_initial_status"
                                            id="is_initial_status"
                                            value="1">
                                        <label class="form-check-label" for="is_initial_status">Initial Status</label>
                                    </div>
                                </div>

                                <div class="col-sm-6">
                                    <div class="form-check">
                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            name="is_completion_status"
                                            id="is_completion_status"
                                            value="1">
                                        <label class="form-check-label" for="is_completion_status">Completion Status</label>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group row mt-5 align-items-center">
                                <label for="color" class="col-sm-3 col-form-label">Status Color:</label>

                                <div class="col-sm-3">
                                    <input
                                        type="color"
                                        id="color"
                                        name="color"
                                        class="form-control form-control-color w-100"
                                        value=""
                                    >
                                </div>

                                <div class="col-sm-5">
                                    <div class="form-check">
                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            id="no_color"
                                        >
                                        <label class="form-check-label" for="no_color">No Color</label>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" id="submitBtn" class="btn btn-info">Submit</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
@push('scripts')
    <script>
        const storeRoute = '{{ route('customWorkStatus.store') }}';
        const updateRoute = '{{ route('customWorkStatus.update', ':id') }}';

        $(function() {

            const table = $('#status-table').DataTable();
            const parsleyForm = $('#updateStatusForm').parsley();

            $('#addNewTypeBtn').on('click', () => {
                $('#statusModalLabel').text('Add New Status');
                $('#submitBtn').text('Save')
                $('#editStatusModal').modal('show');
                resetForm();
            })

            $('#status-table').on('click', '[data-action="edit"]', function(event) {
                const row = $(this).closest('tr');
                const statusId = row.data('id');

                // Fetch data via API call
                $.get('{{ route("customWorkStatus.show", ":id") }}'.replace(':id', statusId), function(statusData) {
                    $('#statusModalLabel').text(`Update Status (${statusData.name})`);
                    $('#submitBtn').text('Update');

                    // Populate form fields with the API data
                    $('#id').val(statusData.id);
                    $('#name').val(statusData.name);
                    $('#custom_remark').val(statusData.custom_remark);
                    $('#email_notification').prop('checked', statusData.email_notification);
                    $('#sms_notification').prop('checked', statusData.sms_notification);
                    $('#is_initial_status').prop('checked', statusData.is_initial);
                    $('#is_completion_status').prop('checked', statusData.is_completion);
                    $('#active').val(statusData.active);
                    $('#color').val(statusData.color);
                    if(statusData.color == null){
                        $('#no_color').prop('checked', true);
                    }
                    // Show the modal
                    $('#editStatusModal').modal('show');
                }).fail(function() {
                    toastr.error('Failed to fetch data');
                });
            });

            $('#color').on('input', function () {
                $('#no_color').prop('checked', false);
            });
            
            parsleyForm.on('form:submit', function() {
            const formData = new FormData(parsleyForm.element);
                if ($('#no_color').is(':checked')) {
                    formData.set('color', '');
                }
            const typeId = formData.get('id') || '';
            const actionUrl = typeId.length
                ? updateRoute.replace(':id', typeId)
                : storeRoute;

            if (typeId.length) {
                formData.set('_method', 'PUT');
            }

            ajaxRequest({
                method: 'POST',
                url: actionUrl,
                data: formData,
                processData: false,
                contentType: false
            }).done(data => {
                if (data && data.message) {
                    toastr.success(data.message);
                    resetForm();
                    $('#editStatusModal').modal('hide');
                    location.reload();
                    return;
                }

                defaultErrorHandler();
            }).fail(function() {
                defaultErrorHandler();
            });

            return false;
            });

            $('#editStatusModal').on('hidden.bs.modal', resetForm);

            function resetForm() {
            parsleyForm.element.reset();
            parsleyForm.reset();
            parsleyForm.element.elements.id.value = '';
            $('#email_notification').prop('checked', false);
            $('#sms_notification').prop('checked', false);
            $('#is_initial_status').prop('checked', false);
            $('#is_completion_status').prop('checked', false);
            $('#no_color').prop('checked', false);
            $('#color').val('#000000').prop('disabled', false);
            }
            
            $('#no_color').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#color').prop('disabled', true);
                } else {
                    $('#color').prop('disabled', false);
                }
            });

            $('#is_initial_status').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#is_completion_status').prop('checked', false);
                }
            });

            $('#is_completion_status').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#is_initial_status').prop('checked', false);
                }
            });

        });
    </script>
@endpush