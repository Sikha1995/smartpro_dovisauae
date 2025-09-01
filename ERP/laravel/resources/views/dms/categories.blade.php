@extends('dms.base');
@section('title', 'Category')
@section('body')
<div class="container">
    <div>
        <h1 class="d-inline-block my-10">Manage Category</h1>
        <button id="addNewBtn" class="btn btn-primary float-end my-10">
            <span class="fa fa-plus mx-2"></span> Add New Category
        </button>
    </div>
    <div class="card mt-10">
        <div class="card-body">
            <div class="w-100 table-responsive">
                <table id="categories-table" class="table-striped table w-100 table-row-bordered g-3 text-nowrap thead-strong">
                    <thead>
                        <tr>
                            <th>Category Name</th>
                            <th></th>
                        </tr>
                    <thead>
                </table>
            </div>
        </div>
    </div>

    <form id="categoryForm">
        <div class="modal fade" id="categoryModal" tabindex="-1" aria-labelledby="categoryModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <input type="hidden" name="categoryID" id="categoryID" class="form-control" value="">

                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title" id="categoryModalLabel">Edit Category</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body p-5 bg-light">
                        <div class="form-group row mt-5">
                            <label class="col-sm-3 col-form-label" for="name">Category Name:</label>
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
                            <label class="col-sm-3 col-form-label" for="display_name">Display Name:</label>
                            <div class="col-sm-9">
                                <input
                                    type="text"
                                    name="display_name"
                                    data-parsley-pattern2="/^[\p{L}\p{M}\p{N}_\- ]+$/u"
                                    data-parsley-pattern2-message="The display name must only contains alphabets, numbers, dashes, underscore or spaces"
                                    id="display_name"
                                    class="form-control"
                                    value=""
                                    required>
                            </div>
                        </div>
                        
                        <div class="form-group row mt-5">
                            <label class="col-sm-3 col-form-label" for="type">Type:</label>
                            <div class="col-sm-3">
                                <div class="form-check form-check-inline">
                                    <input type="radio" name="type" id="individual" class="form-check-input" value="{{INDIVIDUAL}}">
                                    <label class="form-check-label" for="individual">Individual</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input type="radio" name="type" id="company" class="form-check-input" value="{{COMPANY}}">
                                    <label class="form-check-label" for="company">Company</label>
                                </div>
                            </div>
                        </div>
                        <div class="form-group row mt-5">
                                <label class="col-sm-3 col-form-label" for="tags">Tags:</label>
                                <div class="col-sm-9">
                                    <select name="tags[]" id="tags" class="form-select" data-placeholder="-- Select --" data-control="select2" multiple>                                        
                                        @foreach($cat_tags as $tag)
                                            <option value="{{$tag->id}}">{{$tag->tag_name}}</option>
                                        @endforeach
                                    </select>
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
route.push('categories.store', "{{ route('categories.store') }}");
route.push('categories.update', "{{ rawRoute('categories.update') }}");
route.push('categories.destroy', "{{rawRoute('categories.destroy') }}");

$(function() {
    $('#addNewBtn').on('click', () => {
        $('#categoryModalLabel').text('Add New Category');
        $('#submitBtn').text('Save');
        $('#categoryID').val('');        
        $('#categoryModal').modal('show');
   });

   const table = $('#categories-table').DataTable({
            ajax: ajaxRequest({
                url: "{{ route('api.dataTable.categories') }}",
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
        });

   const parsleyForm = $('#categoryForm').parsley();
   parsleyForm.on('form:submit', function() {
            var formData = new FormData(parsleyForm.element);
            var categoryID = formData.get('categoryID') || '';       
            var update_url = "{{ route('categories.update', ['id' => '']) }}".replace(/\/$/, '') + '/' + categoryID; 
            var actionUrl = categoryID.length 
                ? update_url
                : route('categories.store');
                
            if (categoryID.length) {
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
                    categoryID.length && $('#categoryModal').modal('hide');
                    table.ajax.reload();
                    return;
                }

                defaultErrorHandler()
            }).fail(defaultErrorHandler)

            return false;
        });

        $('#categoryModal').on('hidden.bs.modal', resetForm);

        const type_constants = {!! json_encode($type_constants) !!};
        
        $('#categories-table').on('click', '[data-action="edit"]', function (event) {
            const editBtn = event.target;
            const category = {...table.row(editBtn.closest('tr')).data()};
            const form = parsleyForm.element;

            $('#categoryModalLabel').text(`Update Category(${category.name})`);
            $('#submitBtn').text('Update')            
            type_constants.forEach(key => { 
                if (form.elements['type']) {
            [...form.elements['type']].forEach(input => {
                input.checked = (input.value === category.type.trim()); // ✅ This will now compare exact values
            });
            }
            });

            form.elements.categoryID.value = category.id;
            form.elements.name.value = category.name;
            if (parseInt(category.is_used)) {
                form.elements.name.readOnly = true;
            }
            form.elements.display_name.value = category.display_name;
            var selectedTags = category.tags ? category.tags.split(',') : [];
                $('#tags').val(selectedTags);
                $('#tags').trigger('change.select2');      
            
            $('#categoryModal').modal('show');
        });

        $('#categories-table').on('click', '[data-action="delete"]', function (event) {
            const category = table.row(event.target.closest('tr')).data();
            var delete_url = "{{ route('categories.destroy', ['id' => '']) }}" .replace(/\/$/, '') + '/' + category.id;
            
            Swal.fire({
                title: 'Are you sure?',
                html: `Your are about to delete this Category: '${category.name}'. <br>This process cannot be reversed!`,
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

        function resetForm() {
            parsleyForm.element.reset();
            parsleyForm.reset();
            parsleyForm.element.elements.categoryID.value = '';           
            parsleyForm.element.elements.name.readOnly = false;
        }

});

</script>
@endpush    