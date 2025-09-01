@extends('dms.base');
@section('title', 'Customer Relationship Types')
@section('body')
@push('styles')
<style>
.readonly {
    background-color: #f0f0f0; 
    color: #777; 
    pointer-events: none; 
    border: 1px solid #ddd; 
}

.readonly input,
.readonly select {
    cursor: not-allowed; 
}

</style>
@endpush
<div class="container">
    <div>
        <h1 class="d-inline-block my-10">Manage Customer Relationship Type</h1>
        <button id="addNewBtn" class="btn btn-primary float-end my-10">
            <span class="fa fa-plus mx-2"></span> Add New Customer Relationship Type
        </button>
    </div>
    <div class="card mt-10">
        <div class="card-body">
            <div class="w-100 table-responsive">
                <table id="customerRelationshipTypes-table" class="table-striped table w-100 table-row-bordered g-3 text-nowrap thead-strong">
                    <thead>
                        <tr>
                            <th>Type Name</th>
                            <th>Parent</th>
                            <th></th>
                        </tr>
                    <thead>
                </table>
            </div>
        </div>
    </div>

    <form id="CustRelationTypeForm">
        <div class="modal fade" id="RelationshipTypeModal" tabindex="-1" aria-labelledby="TypeModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <input type="hidden" name="RelationshipTypeId" id="RelationshipTypeId" class="form-control" value="">

                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title" id="TypeModalLabel">Edit Customer Relationship Type</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body p-5 bg-light" style="max-height: 70vh; overflow-y: auto;">
                        <div class="form-group row mt-5">
                            <label class="col-sm-2 col-form-label" for="name">Name:</label>
                            <div class="col-sm-9">
                                <input
                                    type="text"
                                    name="name"
                                    data-parsley-pattern2="/^[\p{L}\p{M}\p{N}_\- ]+$/u"
                                    data-parsley-pattern2-message="The name must only contains alphabets,spaces"
                                    id="name"
                                    class="form-control"
                                    value=""
                                    required>
                            </div>
                        </div>
                        <div class="form-group row mt-5">
                            <label class="col-sm-2 col-form-label" for="parent">Parent:</label>
                            <div class="col-sm-9">
                                <select name="parent" id="parent" class="form-select" data-control="select2">
                                    <option value="">-- select --</option>
                                    @foreach($relationTypes as $type)
                                        <option value="{{$type->id}}">{{$type->name}}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-group row mt-5">
                            <label class="col-sm-2 col-form-label" for="name">Custom Fields:</label>
                            <div class="col-sm-9">
                            <button type="button" id="addAttrBtn" class="btn btn-primary">Add</button>
                            </div>
                        </div>
                        <div id="form-container">
                             
                        <div class="form-group row mt-5 d-flex justify-content-center d-none attributes-section">
                            <div class="col-sm-2">
                            <label class="col-sm-2 col-form-label" for="field-name">Name:</label> 
                                <input
                                    type="text"
                                    name="custom_fields[0][field_name]"
                                    data-parsley-pattern2="^[a-zA-Z0-9\s]+$"
                                    data-parsley-pattern2-message="The name must only contains alphabets, numbers,spaces"                                    
                                    class="form-control field-name"
                                    value=""
                                    >
                            </div>                           
                            <div class="col-sm-2">
                            <label class="col-sm-3 col-form-label" for="input_type">Type:</label>     
                            <select name="custom_fields[0][type]" class="form-select input_type">
                                    <option value="">-- select type --</option>
                                    @foreach($input_types as $key=>$type)
                                        <option value="{{$key}}">{{ucfirst($type)}}</option>
                                    @endforeach
                            </select>
                            </div>                        
                        <div class="col-sm-2">
                            <label class="col-sm-2 col-form-label" for="placeholder">Placeholder:</label> 
                                <input
                                    type="text"
                                    name="custom_fields[0][placeholder]"
                                    data-parsley-pattern2="/^[\p{L}\p{M}\p{N}_\- ]+$/u"
                                    data-parsley-pattern2-message="The name must only contains alphabets, numbers, dashes, underscore or spaces"
                                    id="placeholder"
                                    class="form-control place_holder"
                                    value="">
                                    
                        </div>
                        <div class="col-sm-1">
                            <label class="col-sm-1 col-form-label" for="order">Order:</label></br>      
                            <input type="number" name="custom_fields[0][order]" class="form-control order" data-parsley-is-order-unique="true">
                        </div>    
                        <div class="col-sm-1">
                            <label class="col-sm-1 col-form-label" for="required">Required:</label></br>      
                            <input type="checkbox" name="custom_fields[0][is_required]" class="form-check-input is_required">
                        </div>
                        <div class="col-sm-1">
                            <label class="col-sm-1 col-form-label" for="show_in_table">List:</label></br>      
                            <input type="checkbox" name="custom_fields[0][show_in_table]" class="form-check-input show_in_table" value="0">
                        </div>
                        <div class="col-sm-1">
                            <label class="col-sm-1 col-form-label" for="inactive">Inactive:</label></br>      
                            <input type="checkbox" name="custom_fields[0][inactive]" class="form-check-input inactive" value="0">
                        </div>
                        <input type="hidden" name="custom_fields[0][keyword]" value="" class="keyword">                        
                        <div class="col-sm-1" data-container="action-btns">
                        <button type="button" class="btn ps-2 pe-0 addNewField">
                                <span class="fa fa-2x fa-plus-circle text-primary" style="margin-top: 36px;"></span>
                        </button>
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
route.push('customer-relationship-types.store', "{{ route('customer-relationship-types.store') }}");
route.push('customer-relationship-types.update', "{{ rawRoute('customer-relationship-types.update') }}");
route.push('customer-relationship-types.destroy', "{{ rawRoute('customer-relationship-types.destroy') }}");

      
    $(function() {

        $('#parent').select2({
        width: '100%',
        placeholder: '-- Select --',
        allowClear: true,
        dropdownParent: $('#RelationshipTypeModal')  
        });

        var div_len = 0;

        $('#addNewBtn').on('click', () => {
            $('#parent').prop('disabled', false);
            $('#TypeModalLabel').text('Add New Customer Relationship Type');
            $('#submitBtn').text('Save');
            $('#RelationshipTypeId').val('');
            $('.attributes-section').addClass('d-none'); 
            $('#form-container').find('[data-cloned="true"]').remove();     
            $('#RelationshipTypeModal').modal('show');
        });
        const table = $('#customerRelationshipTypes-table').DataTable({
            ajax: ajaxRequest({
                url: "{{ route('api.dataTable.customer-relationship-types') }}",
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
                    data: 'parent_name',
                    title: 'Parent',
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

        $('#customerRelationshipTypes-table').on('click', '[data-action="edit"]', function (event) {
            const editBtn = event.target;
            const relationType = { ...table.row(editBtn.closest('tr')).data() };
            const form = parsleyForm.element;
            const isUsed = relationType.has_customer == 1;


            $('#TypeModalLabel').text(`Update Customer Relationship Type (${relationType.name})`);
            $('#submitBtn').text('Update');

            // Populate form values
            form.elements.RelationshipTypeId.value = relationType.id;
            form.elements.name.value = relationType.name;
            form.elements.name.readOnly = isUsed;

            // Set parent field
            $('#parent').val(JSON.parse(relationType.parent_id)).trigger('change.select2');
            $('#parent').prop('disabled', isUsed); // Make select disabled if used

            $('.attributes-section .select2-hidden-accessible').select2('destroy');
            let template = $('.attributes-section').clone().removeClass('d-none');
            // let template = $('.attributes-section').clone();
            $('.attributes-section').remove(); // Clear previous sections

            const loopData = JSON.parse(relationType.field_attributes);

            if (loopData.length >=1) {
                loopData.forEach((field, index) => {
                    let $newSection = template.clone().removeClass('d-none');

                    // Set field values
                    $newSection.find('input[name$="[field_name]"]').val(field.field_name);
                    $newSection.find('select[name$="[type]"]').val(field.type).trigger('change.select2');
                    $newSection.find('input[name$="[placeholder]"]').val(field.placeholder);
                    $newSection.find('input[name$="[order]"]').val(field.order);
                    $newSection.find('input[name$="[is_required]"]').prop('checked', field.is_required == 1);
                    $newSection.find('input[name$="[keyword]"]').val(field.keyword);
                    $newSection.find('input[name$="[show_in_table]"]').prop('checked', field.show_in_table == 1);
                    $newSection.find('input[name$="[inactive]"]').prop('checked', field.inactive == 1);

                    // Re-index name attributes
                    $newSection.find('input, select').each(function () {
                        let $input = $(this);
                        let name = $input.attr('name');
                        if (name) {
                            let newName = name.replace(/\[\d+\]/, `[${index}]`);
                            $input.attr('name', newName);
                        }
                    });

                    if (field.field_name === 'name') {
                        $newSection.find('input, select').prop('disabled', true).prop('readonly', true);
                    } else if (isUsed) {
                        $newSection.find('.field-name, .input_type').prop('disabled', true).prop('readonly', true);
                    }

                    $('#form-container').append($newSection);
                });

                $('.attributes-section:not(:last-child) [data-container="action-btns"] button.addNewField').remove();
            }else{
                let $newSection = template.clone();   
                $newSection.removeClass('d-none');          
                      
                $newSection.find('input[name="custom_fields[0][field_name]"]').val('name');
                $newSection.find('select[name="custom_fields[0][type]"]').val(<?=TEXT?>).trigger('change');
                $newSection.find('input[name="custom_fields[0][placeholder]"]').val('Name');
                $newSection.find('input[name="custom_fields[0][order]"]').val(1);
                $newSection.find('input[name="custom_fields[0][is_required]"]').prop('checked',true);
                $newSection.find('input[name="custom_fields[0][show_in_table]"]').prop('checked',true); 
                $newSection.find('input[name="custom_fields[0][inactive]"]').prop('checked',true);               
                $('#form-container').append($newSection);
                
            }

            findDivCount();

            $('#RelationshipTypeModal').modal('show');
        });


        $('#customerRelationshipTypes-table').on('click', '[data-action="delete"]', function (event) {
            const relationType = table.row(event.target.closest('tr')).data();
            var delete_url = "{{ route('customer-relationship-types.update', ['id' => '']) }}" .replace(/\/$/, '') + '/' + relationType.id;
            
            Swal.fire({
                title: 'Are you sure?',
                html: `You are about to delete this Relationship Type: '${relationType.name}'. <br>This process cannot be reversed!`,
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
                    data: {
                        '_method': 'delete'
                    }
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

        const parsleyForm = $('#CustRelationTypeForm').parsley();
        
        parsleyForm.on('form:submit', function() {

            var RelationshipTypeId = $('#RelationshipTypeId').val() || '';                  
            var update_url = "{{ route('customer-relationship-types.update', ['customer_relationship_type' => '']) }}".replace(/\/$/, '') + '/' + RelationshipTypeId;; 
            var actionUrl = RelationshipTypeId.length 
                ? update_url
                : route('customer-relationship-types.store');                
           
            //if(RelationshipTypeId ==''){
                $('.attributes-section').each(function(i,obj) {
                let name = $(this).find('.field-name').val().toLowerCase();
                var generate_key = name.replace(/\s+/g, '_');
                $(this).find('.keyword').val(generate_key);
                });
            //}
            
            $('input:checkbox').on('change', function(){
                this.value = this.checked ? 1 : 0;
            }).change();
            let customFieldErrors = [];
            $('.attributes-section').each(function (i, obj) {
                const rowIndex = i + 1;

                const fieldName = $(this).find('.field-name').val()?.trim();
                const fieldType = $(this).find('.input_type').val()?.trim();
                const placeholder = $(this).find('.place_holder').val()?.trim();
                const order = $(this).find('.order').val()?.trim();

                const isEmptyRow = !fieldName && !fieldType && !placeholder && !order;
                const isPartiallyFilled = !isEmptyRow && (!fieldName || !fieldType || !placeholder || !order);

                if (isPartiallyFilled) {
                    if (!fieldName) customFieldErrors.push(`Name is required.`);
                    if (!fieldType) customFieldErrors.push(`Type is required.`);
                    if (!placeholder) customFieldErrors.push(`Placeholder is required.`);
                    if (!order) customFieldErrors.push(`Order is required.`);
                }

                if (isEmptyRow) {
                    customFieldErrors.push(`Name, Type, Placeholder, and Order are required in Row ${rowIndex}.`);
                }
            });

            if (customFieldErrors.length > 0) {
                customFieldErrors.forEach(msg => toastr.error(msg));
                return false; // Prevent submission
            }

            const disabledFields = parsleyForm.element.querySelectorAll(':disabled');
            disabledFields.forEach(el => el.disabled = false);

            var formData = new FormData(parsleyForm.element);
            disabledFields.forEach(el => el.disabled = true);
            if (RelationshipTypeId.length) {               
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
                    RelationshipTypeId.length && $('#RelationshipTypeModal').modal('hide');
                    table.ajax.reload();
                    return;
                }

                defaultErrorHandler()
            }).fail(defaultErrorHandler)

            return false;
        })

        $('#RelationshipTypeModal').on('hidden.bs.modal', () => {                  
            resetForm();           
            $('#RelationshipTypeModal .attributes-section:not(:last-child)').remove();
            reindexRows();         

            
        });

        function resetForm() {
            parsleyForm.element.reset();
            parsleyForm.reset();
            parsleyForm.element.elements.RelationshipTypeId.value = '';
            parsleyForm.element.elements.name.readOnly = false;
            $('#parent').val(['']).trigger('change.select2');
            $('select[name^="custom_fields"][name$="[type]"]').val(null).trigger('change');

            $('#form-container').find('input, select').prop('readonly', false).prop('disabled', false);
        }


        $('#addAttrBtn').on('click', function () {
            // Show the first attribute section
            $('.attributes-section').removeClass('d-none');

            // Set default values before disabling
            const $section = $('.attributes-section');
            // Select element
            const $typeSelect = $section.find('select[name="custom_fields[0][type]"]');

            // Set value and trigger change on initialized select2
            $typeSelect.val('<?= TEXT ?>').trigger('change.select2');

            // Set other inputs
            $('input[name="custom_fields[0][field_name]"]').val('name');
            $('input[name="custom_fields[0][placeholder]"]').val('Name');
            $('input[name="custom_fields[0][order]"]').val(1);
            $('input[name="custom_fields[0][is_required]"]').prop('checked', true);
            $('input[name="custom_fields[0][show_in_table]"]').prop('checked', true);
            $('input[name="custom_fields[0][inactive]"]').prop('checked', false);

            $section.find('input, select, textarea').prop('readonly', true).prop('disabled', true);
            $typeSelect.select2('destroy').prop('disabled', true).select2();
        });
        

        $(document).on("click", ".addNewField", function () {
            div_len++;
            var $clone = $(".attributes-section").first().clone();

            // Clear input/select values and reset disabled/readonly flags
            $clone.find('input').val('').prop('checked', false).prop('disabled', false).prop('readonly', false);
            $clone.find('select').val('').prop('disabled', false);

            // Update names with new index
            $clone.find('.field-name').attr('name', `custom_fields[${div_len}][field_name]`);
            $clone.find('.input_type').attr('name', `custom_fields[${div_len}][type]`);
            $clone.find('.place_holder').attr('name', `custom_fields[${div_len}][placeholder]`);
            $clone.find('.order').attr('name', `custom_fields[${div_len}][order]`);
            $clone.find('.is_required').attr('name', `custom_fields[${div_len}][is_required]`);
            $clone.find('.show_in_table').attr('name', `custom_fields[${div_len}][show_in_table]`);
            $clone.find('.inactive').attr('name', `custom_fields[${div_len}][inactive]`);
            $clone.find('.keyword').attr('name', `custom_fields[${div_len}][keyword]`);

            $('.addNewField').remove();

            const $btnGroup = $clone.find('[data-container="action-btns"]');
            if ($btnGroup.length) {
                $btnGroup.html(`<button type="button" class="btn ps-2 pe-0 addNewField">
                                        <span class="fa fa-2x fa-plus-circle text-primary" style="margin-top: 36px;"></span>`);
            }

            $clone.find('select').select2();

            $('#form-container').append($clone);
        });



    function reindexRows() {   
        const rows = document.querySelectorAll('#CustRelationTypeForm .attributes-section'); 
        
        rows.forEach((row, index) => {
            const inputs = row.querySelectorAll('input,select');
            inputs.forEach((input) => {        
            input.name = input.name.replace(/\[\d+\]/, `[${index}]`);
            });
        });
    }
 
    
    function findDivCount(){
        div_len = $('#RelationshipTypeModal .attributes-section:not(.d-none)').length-1;      
    }

    // Add custom validator for checking if the order for custom fields is unique
    
    window.Parsley.addValidator('isOrderUnique', {
    messages: {
        en: 'Already Exists.',
    },
    validateString: function(value, requirement) {
        return new Promise(function (resolve, reject) {
            // Get all existing values from input fields
            let values = [];
            document.querySelectorAll('.order').forEach(function (input) {
                let inputValue = input.value;
                if (inputValue && input !== document.activeElement) { // Exclude the current input being validated
                    values.push(inputValue);
                }
            });

            // Check uniqueness within the current form
            let isUnique = (new Set(values)).size === values.length;
            if (isUnique) {
                resolve();
            } else {
                reject();
            }
        });
    },
    requirementType: 'string'
    });
 
    
    });
</script>        
@endpush