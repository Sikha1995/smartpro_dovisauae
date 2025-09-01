@extends('dms.base');
@section('title', 'Manage Users')
@section('body')
    <div class="container">
        <div class="card mt-4">
            <div class="card-body">
                <h2 class="mb-4">Import Employee Data</h2>

                <!-- Excel Import Form -->
                <form id="importForm" action="{{ route('smart-pro.import-data') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="path_options" id="path_options">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="form-group row mt-5">
                                <label class="col-sm-3 col-form-label" for="relationshipType">Relation Type:</label>
                                <div class="col-sm-9">
                                    <select name="relationshipType" id="relationshipType" class="form-select relationshipType" data-control="select2" required>
                                        <option value="">-- select --</option>
                                        @foreach($relationTypes as $type)
                                            <option value="{{$type->id}}">{{$type->full_name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row mt-5" id="dropdownContainer">
                                <!-- relatable dropdowns listed here from ajax  -->
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="excelFile">Excel File:</label>
                                <div class="input-group">
                                    <input type="file" class="form-control" id="excelFile" name="file" accept=".xlsx,.xls,.csv" required>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-upload me-2"></i> Import
                                    </button>
                                </div>
                                <small class="text-muted">Upload Excel file with employee data</small>
                            </div>
                        </div>
                    </div>
                </form>

                <!-- Download Template Button -->
                <div class="mt-3" id="templateDownloadSection" style="display: none;">
                    <a href="#" id="downloadTemplateBtn" class="btn btn-outline-secondary" target="_blank">
                        <i class="fas fa-download me-2"></i> Download Template
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    <script src="{{ asset('scripts/dms/customer_relationships.js') }}"></script>
    <script>
        var parentOptionsUrl = "{{ route('loadParentOptions', ['id' => '_id_']) }}";
        var subParentOptionsUrl = "{{ route('loadSubParentOptions', ['id' => '_id_']) }}";
        const downloadTemplateRoute = @json(route('smart-pro.download-template', ['id' => '']) . '/');
        $(function() {
            // Remove the original form submission handler
            $('#importForm').on('submit', function(e) {
                e.preventDefault();
                submitImportForm();
            });
        });

        function submitImportForm() {
            // Get the form element
            const form = document.getElementById('importForm');
            const formData = new FormData(form);

            // Get all dropdown values in hierarchy order
            const hierarchyPath = [];
            $('#dropdownContainer select').each(function() {
                if ($(this).val()) {
                    hierarchyPath.push($(this).val());
                }
            });

            // Get the last selected value (relation_id)
            const lastSelectedValue = hierarchyPath.length > 0
                ? hierarchyPath[hierarchyPath.length - 1]
                : '';

            // Add both to formData
            if (hierarchyPath.length > 0) {
                formData.append('relation_id', lastSelectedValue);
                formData.append('hierarchy_path', hierarchyPath.join(','));
            }

            // Show loading state
            const submitBtn = $('#importForm button[type="submit"]');
            submitBtn.prop('disabled', true);
            submitBtn.html('<i class="fas fa-spinner fa-spin me-2"></i> Importing...');

            // Make AJAX request
            $.ajax({
                url: "{{ route('smart-pro.import-data') }}",
                type: "POST",
                data: formData,
                processData: false,  // Important for file upload
                contentType: false,  // Important for file upload
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response.success) {
                        toastr.success(response.message);
                        // Reset form if needed
                        resetImportForm();
                    } else {
                        toastr.error(response.message || 'Import failed');
                    }
                },
                error: function(xhr) {
                    let errorMessage = 'An error occurred during import';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    } else if (xhr.statusText) {
                        errorMessage = xhr.statusText;
                    }
                    toastr.error(errorMessage);
                },
                complete: function() {
                    // Reset button state
                    submitBtn.prop('disabled', false);
                    submitBtn.html('<i class="fas fa-upload me-2"></i> Import');
                }
            });
        }
        function resetImportForm() {
            // Reset the main form
            document.getElementById('importForm').reset();

            // Clear all dynamic dropdowns
            $('#dropdownContainer').empty();

            // Reset Select2 if used
            if ($().select2) {
                $('#relationshipType').val('');
            }

            // Clear file input (needs special handling)
            $('#excelFile').val('');
        }
        $('#relationshipType').on('change', function () {
            const relationId = $(this).val();
            if (relationId) {
                const url = downloadTemplateRoute + relationId;
                $('#downloadTemplateBtn').attr('href', url);
                $('#templateDownloadSection').show();
            } else {
                $('#templateDownloadSection').hide();
            }
        });
    </script>
@endpush
