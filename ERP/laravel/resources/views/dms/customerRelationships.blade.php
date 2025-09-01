@extends('dms.base');
@section('title', 'Customer Relationships')
@section('body')
@push('styles')
<style>
    .readonly{
        background-color: #f0f0f0;
        pointer-events: none;
    }
</style>
@endpush
<div class="container">
    <div>
        <h1 class="d-inline-block my-10">Manage Customer Relationships</h1>
        <button id="addNewBtn" class="btn btn-primary float-end my-10">
            <span class="fa fa-plus mx-2"></span> Add New Cusomer Relationship
        </button>
    </div>
    <div class="card mt-10">
        <div class="card-body">
            <div class="w-100 table-responsive">
                <table id="customerRelationships-table" class="table-striped table w-100 table-row-bordered g-3 text-nowrap thead-strong">
                    <thead>
                        <tr>
                            <th>Entity Name</th>
                            <th>Relationship Type</th>
                            <th>Entities</th>
                            <th></th>
                        </tr>
                    <thead>
                </table>
            </div>
        </div>
    </div>

    <form id="CustRelationForm">
        <div class="modal fade" id="RelationshipModal" aria-labelledby="RelationshipModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <input type="hidden" name="RelationshipID" id="RelationshipID" class="form-control" value="">
                <input type="hidden" name="path_options" id="path_options">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title" id="RelationshipModalLabel">Edit Customer Relationship</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body p-5 bg-light">
                        <div class="form-group row mt-5">
                            <label class="col-sm-3 col-form-label" for="name"> Entity Name:</label>
                            <div class="col-sm-9">
                                <input
                                    type="text"
                                    name="name"
                                    data-parsley-pattern2="/^[\p{L}\p{M}\p{N}_\- ]+$/u"
                                    data-parsley-pattern2-message="The name must only contains alphabets, numbers, dashes, underscore or spaces"
                                    id="name"
                                    class="form-control"
                                    value=""
                                    required>
                            </div>
                        </div>
                        <div class="form-group row mt-5">
                            <label class="col-sm-3 col-form-label" for="relationshipType">Relation Type:</label>
                            <div class="col-sm-9">
                                <select name="relationshipType" id="relationshipType" class="form-select relationshipType" data-control="select2" required>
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
                            <label class="col-sm-3 col-form-label" for="name">Remarks:</label>
                            <div class="col-sm-9">
                            <textarea class="form-control" id="remarks" name="remarks" data-parsley-pattern2-message="The remarks must only contains alphabets, numbers, dashes, underscore or spaces"></textarea>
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
route.push('customer-relationships.store', "{{ route('customer-relationships.store') }}");
route.push('customer-relationships.update', "{{ rawRoute('customer-relationships.update') }}");
route.push('customer-relationships.destroy', "{{ rawRoute('customer-relationships.destroy') }}");
route.push('loadParentOptions', '{{ rawRoute("loadParentOptions") }}');
      
    $(function() {
       

        $('#addNewBtn').on('click', () => {
        $('#RelationshipModalLabel').text('Add New Customer Relationship');
        $('#submitBtn').text('Save');
        $('#RelationshipID').val('');
        $('#RelationshipModal').modal('show');
        $('.relationshipType').removeClass('readonly');
        })
        const table = $('#customerRelationships-table').DataTable({
            ajax: ajaxRequest({
                url: "{{ route('api.dataTable.customer-relationships') }}",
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
                    data: 'name',
                    title: 'Name',
                    class: 'text-nowrap'
                },
                {
                    data: 'type',
                    title: 'Relation Type',
                    class: 'text-nowrap',
                    render: (data, type, row) => {
                        if (type != 'display') {
                            return data;
                        }  
                        
                        return data && data.replaceAll(',', '<br>');
                    }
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
                        if (!parseInt(row.is_used)) {
                            actions += '<span data-action="delete" title="Delete" class="text-accent mx-1 fa fs-1 p-2 cursor-pointer fa-trash"></span>';
                        }

                        return actions;
                    }
                },
            ]
        })
       
        $('#customerRelationships-table').on('click', '[data-action="edit"]', function (event) {
            const editBtn = event.target;
            const relationship = {...table.row(editBtn.closest('tr')).data()};
            const form = parsleyForm.element;

            $('#RelationshipModalLabel').text(`Update Customer Relationship(${relationship.name})`);
            $('#submitBtn').text('Update')
            
            form.elements.RelationshipID.value = relationship.id;
            form.elements.name.value = relationship.name;

            if (parseInt(relationship.is_used)) {
                form.elements.name.readOnly = true;
            }
            
            $('#relationshipType').val(JSON.parse(relationship.type_id)).trigger('change.select2'); 
            const path_arr = relationship.path;
            var path_values = path_arr.split('-');
            $('#path_options').val(path_arr); 
            $('#RelationshipModal').modal('show');   
            $('.relationshipType').addClass('readonly');         
            if(relationship.type_id)
            setAndTriggerDropdown();             
            
        });

        $('#customerRelationships-table').on('click', '[data-action="delete"]', function (event) {
            const relationship = table.row(event.target.closest('tr')).data();
            var delete_url = "{{ route('customer-relationships.destroy', ['id' => '']) }}" .replace(/\/$/, '') + '/' + relationship.id;
            
            Swal.fire({
                title: 'Are you sure?',
                html: `You are about to delete this Category: '${relationship.name}'. <br>This process cannot be reversed! Deleting this will also delete all documents associated with this relationship`,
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
                    url:route('customer-relationships.destroy', {customer_relationship: relationship.id}), 
                    data: {
                        '_method': 'delete'
                    },
                    
                }).done(resp => {
                    if (resp && resp.message) {
                        Swal.fire(resp.message, '', 'success');
                        table.ajax.reload();
                        return;
                    }

                    defaultErrorHandler();
                }).fail(defaultErrorHandler);
            })
        });

        const parsleyForm = $('#CustRelationForm').parsley();
        
        parsleyForm.on('form:submit', function() {
            var formData = new FormData(parsleyForm.element);

            //To get the last selected value from the set of dropdowns
            var lastSelectedValue ='';
            $('#dropdownContainer select').each(function() {             
                lastSelectedValue = $(this).val();
            });
            
            formData.append('relation_id',lastSelectedValue);
            var RelationshipID = formData.get('RelationshipID') || ''; 
            var actionUrl = RelationshipID.length 
                ? route('customer-relationships.update', {customer_relationship: RelationshipID})
                : route('customer-relationships.store');
                
            if (RelationshipID.length) {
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
                    var response = data.data;
                    var newOption = new Option(response.name, response.id, false, false);
                    $('#parent').append(newOption).trigger('change');
                    resetForm();
                    RelationshipID.length && $('#RelationshipModal').modal('hide');
                    table.ajax.reload();
                    return;
                }

                defaultErrorHandler()
            }).fail(defaultErrorHandler)

            return false;
        })

        $('#RelationshipModal').on('hidden.bs.modal', resetForm); 

    function resetForm() {
        parsleyForm.element.reset();
        parsleyForm.reset();
        parsleyForm.element.elements.RelationshipID.value = '';
        parsleyForm.element.elements.name.readOnly = false;
        $('#relationshipType').val(['']).trigger('change.select2');
    }

        
    });

    var parentOptionsUrl = "{{ route('loadParentOptions', ['id' => '_id_']) }}";
    var subParentOptionsUrl = "{{ route('loadSubParentOptions', ['id' => '_id_']) }}";
</script>        
@endpush