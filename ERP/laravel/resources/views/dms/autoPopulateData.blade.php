@extends('dms.base');
@section('title', 'Manage Users')
@section('body')
<div class="container">
    <div class="card mt-4">
        <div class="card-body">
            <h3 class="mb-4 d-flex justify-content-between">
                Auto Populate Mappings
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMappingModal">
                    <i class="fas fa-plus"></i> Add Mapping
                </button>
            </h3>

            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Relation Type</th>
                        <th>Document Type</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($mappings as $mapping)
                        <tr>
                            <td>{{ $mapping->relationType->full_name ?? 'N/A' }}</td>
                            <td>{{ $mapping->documentType->name ?? 'N/A' }}</td>
                            <td>
                                <form method="POST" action="{{ route('smart-pro.doc-data-populate.delete', $mapping->id) }}" class="delete-form">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center">No mappings found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="addMappingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Document Mapping</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">

                <!-- Upload Form -->
                <form id="uploadForm" enctype="multipart/form-data">
                    @csrf
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label>Relation Type</label>
                            <select id="relationshipType" class="form-select" required>
                                <option value="">-- Select --</option>
                                @foreach($relationTypes as $type)
                                    <option value="{{ $type->id }}">{{ $type->full_name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label>Document Type</label>
                            <select id="documentType" class="form-select" required>
                                <option value="">-- Select --</option>
                                @foreach($documentTypes as $doc)
                                    <option value="{{ $doc->id }}">{{ $doc->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label>Upload Document</label>
                            <input type="file" id="document" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                        </div>
                    </div>

                    <div class="text-end">
                        <button type="button" id="extractBtn" class="btn btn-primary">Extract Document Fields</button>
                    </div>
                </form>

                <!-- Mapping Section -->
                <div id="mappingSection" class="mt-4" style="display:none;">
                    <h6>Map Document Keys to Relation Fields</h6>
                    <form id="mappingForm">
                        <div id="fieldMappings"></div>
                        <button type="submit" class="btn btn-success mt-3">Save Mapping</button>
                    </form>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
document.getElementById('extractBtn').addEventListener('click', function () {
    const file = document.getElementById('document').files[0];
    const relationshipType = document.getElementById('relationshipType').value;
    const documentType = document.getElementById('documentType').value;

    if (!file || !relationshipType || !documentType) {
        alert('Please select Relation Type, Document Type, and upload a file.');
        return;
    }
    
    Swal.fire({
            title: 'Extracting fields...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading()
            }
        });

    const formData = new FormData();
    formData.append('file', file);
    formData.append('relationshipType', relationshipType);
    formData.append('documentType', documentType);

    $.ajax({
        url: "{{ route('smart-pro.doc-data-populate') }}",
        type: "POST",
        data: formData,
        processData: false,
        contentType: false,
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            Swal.close();
            if (response.success) {
                toastr.success(response.message);
                const documentKeys = response.keys || [];
                populateMapping(documentKeys, response.fields);
            } else {
                toastr.error(response.message || 'Import failed');
            }
        },
        error: function(xhr) {
            Swal.close();
            let errorMessage = 'An error occurred during import';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMessage = xhr.responseJSON.message;
            } else if (xhr.statusText) {
                errorMessage = xhr.statusText;
            }
            toastr.error(errorMessage);
        }
    });
});

 $('form.delete-form').on('submit', function (e) {
        e.preventDefault();
        const form = this;

        Swal.fire({
            title: 'Are you sure?',
            text: 'This mapping will be permanently deleted.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e3342f',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });

function populateMapping(documentKeys, relationFields) {
    const mappingContainer = document.getElementById('fieldMappings');
    mappingContainer.innerHTML = '';

    relationFields.forEach(field => {
        const group = document.createElement('div');
        group.className = 'mb-3 row';

        const label = document.createElement('label');
        label.className = 'col-sm-4 col-form-label';
        label.textContent = field.placeholder;

        const selectWrapper = document.createElement('div');
        selectWrapper.className = 'col-sm-8';

        const select = document.createElement('select');
        select.name = `mapping[${field.keyword}]`;
        select.className = 'form-select';

        const defaultOption = document.createElement('option');
        defaultOption.value = '';
        defaultOption.textContent = '-- Select Document Field --';
        select.appendChild(defaultOption);

        documentKeys.forEach(key => {
            const option = document.createElement('option');
            option.value = key;
            option.textContent = key;
            select.appendChild(option);
        });

        selectWrapper.appendChild(select);
        group.appendChild(label);
        group.appendChild(selectWrapper);
        mappingContainer.appendChild(group);
    });

    document.getElementById('mappingSection').style.display = 'block';
    
    
    $('#mappingForm').on('submit', function (e) {
        e.preventDefault();


        const relationType = $('#relationshipType').val();
        const documentType = $('#documentType').val();

        const mappings = {};
        $('#fieldMappings select').each(function () {
            const fieldId = $(this).attr('name').match(/\[(.*?)\]/)[1];
            const selectedKey = $(this).val();
            if (selectedKey) {
                mappings[fieldId] = selectedKey;
            }
        });

        $.ajax({
            url: "{{ route('smart-pro.doc-data-populate.store') }}",
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                relation_type_id: relationType,
                document_type_id: documentType,
                mappings: mappings
            },
            success: function (response) {
                if (response.success) {
                    toastr.success('Mapping saved successfully.');
                    $('#addMappingModal').modal('hide');
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    toastr.error(response.message || 'Failed to save mapping.');
                }
            },
            error: function (xhr) {
                toastr.error(xhr.responseJSON?.message || 'Error occurred while saving.');
            }
        });
    });

    
}
</script>

@endpush
