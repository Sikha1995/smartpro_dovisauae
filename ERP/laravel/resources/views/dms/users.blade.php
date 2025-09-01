@extends('dms.base');
@section('title', 'Manage Users')
@section('body')
<style>
    .toggle-btn {
    padding: 4px 10px;
    border-radius: 12px;
    cursor: pointer;
    font-size: 0.9rem;
    font-weight: bold;
    display: inline-block;
    text-align: center;
}

.toggle-btn.active {
    background-color: #28a745; 
    color: #fff;
}

.toggle-btn.inactive {
    background-color: #dc3545; 
    color: #fff;
}

    </style>
<div class="container">
    <div>
        <h1 class="d-inline-block my-10">Manage User</h1>
        <button id="addNewBtn" class="btn btn-primary float-end my-10">
            <span class="fa fa-plus mx-2"></span> Add New User
        </button>
    </div>
    <div class="card mt-10">
        <div class="card-body">
            <div class="w-100 table-responsive">
                <table id="users-table" class="table-striped table w-100 table-row-bordered g-3 text-nowrap thead-strong">
                    <thead>
                        <tr>
                            <th>User Login</th>
                            <th>Full Name</th>
                            <th>Relation Type</th>  
                            <th>Access Level</th>
                            <th></th>
                        </tr>
                    <thead>
                </table>
            </div>
        </div>
    </div>

    <form id="userForm">
        <div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <input type="hidden" name="userID" id="userID" class="form-control" value="">
                <input type="hidden" name="path_options" id="path_options">

                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title" id="userModalLabel">Edit User</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body p-5 bg-light">
                        <div class="form-group row mt-5">
                            <label class="col-sm-3 col-form-label" for="user_id">User Login:</label>
                            <div class="col-sm-9">
                                <input
                                    type="text"
                                    name="user_id"
                                    data-parsley-pattern2="/^[\p{L}\p{M}\p{N}_\- ]+$/u"
                                    data-parsley-pattern2-message="The name must only contains alphabets, numbers, dashes, underscore or spaces"
                                    id="user_id"
                                    class="form-control"
                                    value=""
                                    required>
                            </div>
                        </div>
                        
                        <div class="form-group row mt-5">
                            <label class="col-sm-3 col-form-label" for="password">Password:</label>
                            <div class="col-sm-9">
                                <input
                                    type="password"
                                    name="password"
                                    data-parsley-minlength="4"
                                    id="password"
                                    class="form-control"
                                    value=""
                                    required>
                            </div>
                        </div>                        
                        <div class="form-group row mt-5 rel-type">
                            <label class="col-sm-3 col-form-label" for="userRelationshipType">Relation Type:</label>
                            <div class="col-sm-9">
                                <select name="userRelationshipType" id="userRelationshipType" class="form-select relationshipType" data-control="select2">
                                    <option value="">-- select --</option>
                                    @foreach($relationTypes as $type)
                                        <option value="{{$type->id}}">{{$type->path}}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-group row mt-5" id="dropdownContainer">
                           <!-- relatable dropdowns listed here from ajax  -->
                        </div>
                        <div class="form-group row mt-5">
                            <label class="col-sm-3 col-form-label" for="name">Access Level:</label>
                            <div class="col-sm-9">
                            <select name="role_id" id="roleId" class="form-select" data-control="select2" required>
                                    <option value="">-- select --</option>
                                    @foreach($accessRoles as $role)
                                        <option value="{{$role->id}}">{{$role->role}}</option>
                                    @endforeach
                            </select>
                            </div>
                        </div>
                        <div class="form-group row mt-5">
                            <label class="col-sm-3 col-form-label" for="enable_price">Enable Price:</label>
                            <div class="col-sm-9 pt-4">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="enable_price" id="enable_price">
                                    <label class="form-check-label" for="enable_price">Show prices to this user</label>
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

<script src="{{ asset('scripts/dms/customer_relationships.js') }}"></script>
<script>
route.push('users.store', "{{ route('users.store') }}");
route.push('users.update', "{{ rawRoute('users.update') }}");
route.push('users.destroy', "{{rawRoute('users.destroy') }}");
$(function() {

     $('#userRelationshipType, #roleId').select2({
        width: '100%',
        placeholder: '-- Select --',
        allowClear: true,
        dropdownParent: $('#userModal')  
        });

    $('#addNewBtn').on('click', () => {
        $('#userModalLabel').text('Add New User');
        $('#submitBtn').text('Save');
        $('.rel-type').removeClass('d-none');
        $('#password').attr('required', 'required');
        $('#password').parsley().reset();
        $('#dropdownContainer').removeClass('d-none').empty();   
        $('#user_id').removeAttr('readonly');     
        $('#userModal').modal('show');
        $('#enable_price').prop('checked', true);

   })

   const table = $('#users-table').DataTable({
            ajax: ajaxRequest({
                url: "{{ route('api.dataTable.users') }}",
                method: 'post',
                eject: true,
            }),
            processing: true,
            serverSide: true,
            paging: true,
            ordering: true,
            rowId: 'id',
            columns: [
                {
                    data: 'user_id',
                    title: 'Login',
                    class: 'text-nowrap'
                },
                {
                    data: 'real_name',
                    title: 'Name',
                    class: 'text-nowrap'
                },
                {
                    data: 'role',
                    title: 'Role',
                    class: 'text-nowrap'
                },
                {
                    data: 'full_name',
                    title: 'Relation Type',
                    class: 'text-nowrap'
                }, 
                                  
                {
                    data: null,
                    defaultContent: '',
                    title: '',
                    width: '20px',
                    searchable: false,
                    orderable: false,
                    render: (data, type, row) => {
                        if (type != 'display') {
                            return null;
                        }
                        
                        let actions = '<span data-action="edit" title="Edit" class="text-warning mx-1 fa fs-1 p-2 cursor-pointer fa-pencil-alt"></span>';

                        if (parseInt(row.inactive)) {
                            actions += '<span data-action="activate" title="Activate" class="toggle-btn inactive">Inactive</span>';
                        } else {
                            actions += '<span data-action="deactivate" title="Deactivate" class="toggle-btn active">Active</span>';
                        }
                        if (!parseInt(row.is_used)) {
                            actions += '<span data-action="delete" title="Delete" class="text-accent mx-1 fa fs-1 p-2 cursor-pointer fa-trash"></span>';
                        }
                        return actions;
                    }
                },
            ]
        })

   const parsleyForm = $('#userForm').parsley();
   parsleyForm.on('form:submit', function() {
            
            var formData = new FormData(parsleyForm.element);
            formData.append('enable_price', $('#enable_price').is(':checked') ? 1 : 0);
             //To get the last selected value from the set of dropdowns
             var lastSelectedValue ='';
            $('#dropdownContainer select').each(function() {             
                lastSelectedValue = $(this).val();
            });
            
            formData.append('relation_id',lastSelectedValue);
            var user = formData.get('userID') || '';       
            var update_url = "{{ route('users.update', ['id' => '']) }}".replace(/\/$/, '') + '/' + user; 
            var actionUrl = user.length 
                ? update_url
                : route('users.store');
                
            if (user.length) {
                formData.set('_method', 'patch');
            }

            ajaxRequest({
                method: 'post',
                url: actionUrl,
                data: formData,
                processData: false,
                contentType: false
            }).done(data => { 
                if (data && data.message) {
                    toastr.success(data.message);                    
                    resetForm();
                    user.length && $('#userModal').modal('hide');
                    table.ajax.reload();
                    return;
                }

                defaultErrorHandler()
            }).fail(defaultErrorHandler)

            return false;
        });

        $('#users-table').on('click', '[data-action="edit"]', function (event) {
            const editBtn = event.target;
            const userRow = {...table.row(editBtn.closest('tr')).data()};
            console.log(userRow);
            const form = parsleyForm.element;

            $('#userModalLabel').text(`Update User(${userRow.real_name})`);
            $('#submitBtn').text('Update')
            
            form.elements.userID.value = userRow.id;
            form.elements.user_id.value = userRow.user_id;
            form.elements.user_id.readOnly = true;            
            const parsedRoleId = String(JSON.parse(userRow.role_id));
            $('#roleId').val(null).trigger('change');
            $('#roleId').val(parsedRoleId).trigger('change');
            form.elements.userRelationshipType.removeAttribute('required');
            $('.rel-type').addClass('d-none');
            $('#dropdownContainer').addClass('d-none').empty();
            $('#enable_price').prop('checked', userRow.enable_smartpro_price == 1);
            $('#password').removeAttr('required');
            $('#password').parsley().reset();
            $('#userModal').modal('show');
           
        });
        const baseSwalOptions = {
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            reverseButtons: true,
        };

        $('#users-table').on('click', '[data-action="delete"]', function (event) {
            const userRow = table.row(event.target.closest('tr')).data();
            var delete_url = "{{ route('users.destroy', ['id' => '']) }}" .replace(/\/$/, '') + '/' + userRow.id;
            
            Swal.fire({
                ...baseSwalOptions,
                title: 'Are you sure?',
                html: `Your are about to delete this User: '${userRow.real_name}'. <br>This process cannot be reversed!`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (!result.value) {
                    return;
                }

                ajaxRequest({
                method: 'post',
                url: delete_url,
                data: { '_method': 'delete' }
                }).done(resp => {
                    if (resp.status === 'has_dependencies') {
                        Swal.fire({
                            ...baseSwalOptions,
                            title: 'Cannot Delete User',
                            html: `${resp.message}<br><br>Would you like to inactivate the user instead?`,
                            icon: 'info',
                            showCancelButton: true,
                            confirmButtonText: 'Yes, inactivate',
                            cancelButtonText: 'Cancel'
                        }).then(result => {
                            if (!result.value) return;

                            ajaxRequest({
                                method: 'post',
                                url: "{{ route('toggleUserStatus') }}",
                                data: {
                                    id: userRow.id,
                                    inactive: 1
                                }
                            }).done(() => {
                                Swal.fire('User Inactivated', '', 'success');
                                table.ajax.reload();
                            }).fail(defaultErrorHandler);
                        });

                    } else {
                        Swal.fire(resp.message, '', 'success');
                        table.ajax.reload();
                    }
                }).fail(defaultErrorHandler);
            });
        });

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        $('#users-table').on('click', '.toggle-btn', function () {
            const $btn = $(this);
            const $row = $btn.closest('tr');
            const rowData = table.row($row).data();

            const userId = rowData.id;
            const currentInactive = parseInt(rowData.inactive);
            const newInactive = currentInactive ? 0 : 1;

            const confirmMsg = newInactive ? 'Mark this user as <strong>inactive</strong>?' : 'Mark this user as <strong>active</strong>?';

            Swal.fire({
                title: 'Are you sure?',
                html: confirmMsg,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: newInactive ? 'Yes, Inactivate' : 'Yes, Activate',
                cancelButtonText: 'Cancel',
                reverseButtons: true
            }).then((result) => {
                if (!result.value) return;

                $.ajax({
                    url: "{{ route('toggleUserStatus') }}",
                    method: 'POST',
                    data: {
                        id: userId,
                        inactive: newInactive
                    },
                    success: function () {
                        Swal.fire({
                            icon: 'success',
                            title: `User ${newInactive ? 'Inactivated' : 'Activated'}!`,
                            showConfirmButton: false,
                            timer: 1500
                        });
                        table.ajax.reload(null, false);
                    },
                    error: function (xhr) {
                        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.message) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Action Failed',
                                text: xhr.responseJSON.message
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'Failed to update status.'
                            });
                        }
                    }
                });
            });
        });



        $('#userModal').on('hidden.bs.modal', resetForm); 
        function resetForm() {
            parsleyForm.element.reset();
            parsleyForm.reset();            
            parsleyForm.element.elements.userID.value = '';
                                   
        }

});

$('#userModal').on('shown.bs.modal', function() {
    $(this).removeAttr('aria-hidden'); 
});

$('#userModal').on('hidden.bs.modal', function() {
    $(this).attr('aria-hidden', 'true');
});

$('#dropdownContainer').on('focus', 'select.common-select-cls', function() {
    if (!$(this).hasClass("select2-hidden-accessible")) {
        $(this).select2({
            width: '100%',
            placeholder: '-- Select --',
            allowClear: true,
            dropdownParent: $('#userModal')
        });
    }
});

var parentOptionsUrl = "{{ route('loadParentOptions', ['id' => '_id_']) }}";
var subParentOptionsUrl = "{{ route('loadSubParentOptions', ['id' => '_id_']) }}";
</script>
@endpush    