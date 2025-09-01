@extends('layout.app')

@section('title', 'View/Manage Validation Patterns')

@section('page')
<div class="container">
    <div>
        <h1 class="d-inline-block my-10">Manage Validation Patterns</h1>
        <button id="addNewPatternBtn" class="btn btn-primary float-end my-10">
            <span class="fa fa-plus mx-2"></span> Add New Pattern
        </button>
    </div>
    <div class="card mt-10">
        <div class="card-body">
            <div class="w-100 table-responsive">
                <table id="patterns-table" class="table-striped table w-100 table-row-bordered g-3 text-nowrap thead-strong">
                    <thead>
                        <tr>
                            <th>Pattern</th>
                            <th>Description</th>
                            <th>Tag</th>
                            <th></th>
                        </tr>
                    <thead>
                </table>
            </div>
        </div>
    </div>

    <form id="updatePatternForm">
        <div class="modal fade" id="editPatternModal" tabindex="-1" aria-labelledby="patternModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <input type="hidden" name="pattern_id" id="pattern_id" class="form-control" value="">

                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title" id="patternModalLabel">Edit Pattern</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body p-5 bg-light">
                        <div class="form-group row mt-5">
                            <label class="col-sm-3 col-form-label" for="pattern">Pattern:</label>
                            <div class="col-sm-9">
                                <input
                                    type="text"
                                    name="pattern"
                                    id="pattern"
                                    class="form-control"
                                    value=""
                                    required>
                            </div>
                        </div>
                        <div class="form-group row mt-5">
                            <label class="col-sm-3 col-form-label" for="description">Description:</label>
                            <div class="col-sm-9">
                                <input
                                    type="text"
                                    name="description"
                                    id="description"
                                    class="form-control"
                                    value=""
                                    required>
                            </div>
                        </div>
                        <div class="form-group row mt-5">
                            <label class="col-sm-3 col-form-label" for="tag">Tag:</label>
                            <div class="col-sm-9">
                                <input
                                    type="text"
                                    name="tag"
                                    id="tag"
                                    class="form-control"
                                    value=""
                                    required>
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
    route.push('validationPatterns.store', '{{ route('validationPatterns.store') }}');
    route.push('validationPatterns.update', '{{ rawRoute('validationPatterns.update') }}');
    route.push('validationPatterns.destroy', '{{ rawRoute('validationPatterns.destroy') }}');

    $(function() {
        const table = $('#patterns-table').DataTable({
            ajax: ajaxRequest({
                url: '{{ route('api.dataTable.validationPatterns') }}',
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
                    data: 'pattern',
                    title: 'Pattern',
                    class: 'text-nowrap'
                },
                {
                    data: 'description',
                    title: 'Description',
                    class: 'text-nowrap'
                },
                {
                    data: 'tag',
                    title: 'Tag',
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
                        
                        return (
                              '<span data-action="edit" title="Edit" class="text-warning mx-1 fa fs-1 p-2 cursor-pointer fa-pencil-alt"></span>'
                            + '<span data-action="delete" title="Delete" class="text-accent mx-1 fa fs-1 p-2 cursor-pointer fa-trash"></span>'
                        )
                    }
                },
            ]
        })

        const parsleyForm = $('#updatePatternForm').parsley();

        $('#addNewPatternBtn').on('click', () => {
            $('#patternModalLabel').text('Add New Pattern');
            $('#submitBtn').text('Save');
            $('#pattern_id').val('');
            $('#editPatternModal').modal('show');
        })

        $('#patterns-table').on('click', '[data-action="edit"]', function (event) {
            const editBtn = event.target;
            const pattern = {...table.row(editBtn.closest('tr')).data()};
            const form = parsleyForm.element;

            $('#patternModalLabel').text(`Update Pattern (${pattern.tag})`);
            $('#submitBtn').text('Update')
            
            form.elements.pattern_id.value = pattern.id;
            form.elements.pattern.value = pattern.pattern;
            form.elements.description.value = pattern.description;
            form.elements.tag.value = pattern.tag;
            $('#editPatternModal').modal('show');
        });

        $('#patterns-table').on('click', '[data-action="delete"]', function (event) {
            const pattern = table.row(event.target.closest('tr')).data();

            Swal.fire({
                title: 'Are you sure?',
                html: `Your are about to delete this pattern: '${pattern.tag}'. <br>This process cannot be reversed!`,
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
                    url: route('validationPatterns.destroy', {validationPattern: pattern.id}),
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

        parsleyForm.on('form:submit', function() {
            var formData = new FormData(parsleyForm.element);
            var patternId = formData.get('pattern_id') || '';
            var actionUrl = patternId.length 
                ? route('validationPatterns.update', {validationPattern: patternId})
                : route('validationPatterns.store');
            
            if (patternId.length) {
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
                    patternId.length && $('#editPatternModal').modal('hide');
                    table.ajax.reload();
                    return;
                }

                defaultErrorHandler()
            }).fail(defaultErrorHandler)

            return false;
        })

        $('#editPatternModal').on('hidden.bs.modal', resetForm);

        function resetForm() {
            parsleyForm.element.reset();
            parsleyForm.reset();
        }
    });
</script>
@endpush