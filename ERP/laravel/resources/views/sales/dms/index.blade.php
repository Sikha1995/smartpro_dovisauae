@extends('layout.app')

@section('title', 'SMART PRO - Requests')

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
            background: #fff;,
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
        #document-table th {
            font-weight: bold;
        }
        #request-items-table th {
            font-weight: bold;
        }
         #statusHistoryTable th {
             font-weight: bold;
         }

         .table .btn {
            min-width: 150px;   
        }

    </style>
@endpush

@section('page')

    <div class="container-fluid">
        <h1 class="mb-10">{{trans('SMART PRO Requests')}}</h1>
        <form action="{{ route('sales.dmsRequests.data') }}" method="POST" id="filter_form" enctype="multipart/form-data">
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
                    <label for="converted_to_job">Converted Job</label>
                    <select class="form-select" name="converted_to_job" id="converted_to_job" data-control="select2">
                        <option value="">-- select --</option>
                        <option value="0" selected >Not Converted</option>
                        <option value="1" >Converted</option>
                    </select>
                </div>

                <div class="col-12 text-end">
                    <button name="submit" type="submit" class="btn btn-primary btn-sm-block mx-2">Submit</button>
                </div>
            </div>
        </form>

        <div class="mw-100 p-2 bg-white rounded mt-2">
            <table id="request-details-table" class="table details-table table-striped table-bordered table-hover gx-3 w-100 text-nowrap thead-strong">
                <thead>
                <tr>
                    <th>SL No</th>
                    <th>Request Reference</th>
                    <th>Customer</th>
                    <th>Service Name</th>
                    <th>Price</th>
                    <th>Comments</th>
                    <th class="text-center" style="min-width: 800px;">Action</th>
                </tr>
                </thead>
                <tbody>
                <!-- Data will be populated by DataTables -->
                </tbody>
            </table>
        </div>
    </div>

    <!--Documents Modal HTML -->
    <div class="modal fade" id="documentDetailsModal" tabindex="-1" role="dialog" aria-labelledby="documentDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header d-flex justify-content-between align-items-center">
                    <h5 class="modal-title mb-0" id="documentDetailsModalLabel">Document Details</h5>
                    
                    <div class="d-flex align-items-center ms-auto">
                        <button id="downloadAllBtn" class="btn btn-sm btn-primary me-2" title="Download All">
                            <i class="fa fa-download"></i> Download All
                        </button>
                        <button id="downloadAllZipBtn" class="btn btn-sm btn-success me-2" title="Download All as ZIP">
                            <i class="fa fa-file-archive"></i>Download ZIP
                        </button>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>
                <div class="modal-body">
                    <table class="table table-bordered table-striped" id="document-table">
                        <thead>
                        <tr>
                            <th>Document Type</th>
                            <th>Reference</th>
                            <th>Type</th>
                            <th class="text-center">Action</th>
                        </tr>
                        </thead>
                        <tbody id="document-list">
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!--Request Items Modal HTML -->
    <div class="modal fade" id="requestItemsModal" tabindex="-1" role="dialog" aria-labelledby="requestItemsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-lg" role="treeitem">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="requestItemsModalLabel">Item Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <table class="table table-bordered table-striped" id="request-items-table">
                        <thead>
                        <tr>
                            <th>Sl No</th>
                            <th>Item Code</th>
                            <th class="text-center">Item Name</th>
                        </tr>
                        </thead>
                        <tbody id="request-items-list">
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal for Updating Status -->
    <div class="modal fade" id="updateStatusModal" tabindex="-1" role="dialog" aria-labelledby="updateStatusModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="updateStatusModalLabel">Update Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Status Dropdown -->
                    <div class="form-group">
                        <label for="statusDropdown">Select Status</label>
                        <select id="statusDropdown" class="form-control">
                            <!-- Options will be populated from the backend -->
                        </select>
                    </div>

                    <!-- Custom Remark Textbox -->
                    <div class="form-group">
                        <label for="remarkInput">Remarks</label>
                        <textarea id="remarkInput" class="form-control" rows="3" placeholder="Enter custom remark..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="saveStatusButton" data-edit-id="" >Save Changes</button>
                </div>
                <div class="modal-body pt-0">
                    <hr>
                    <h5>Status:</h5>
                    <table class="table table-bordered" id="statusHistoryTable">
                        <thead>
                        <tr>
                            <th>Status</th>
                            <th>Remark</th>
                            <th>Date Updated</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <!-- Table rows will be populated dynamically here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal for File Upload -->
    <div class="modal fade" id="fileUploadModal" tabindex="-1" role="dialog" aria-labelledby="fileUploadModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="fileUploadModalLabel">Upload Documents</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="fileUploadForm" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="fileDescription">Description</label>
                            <input type="text" class="form-control" id="fileDescription" name="description" placeholder="Enter file description">
                        </div>
                        <div class="form-group">
                            <label for="fileInput">Choose file</label>
                            <input type="file" class="form-control" id="fileInput" name="files[]" multiple required>
                        </div>
                        <button type="submit" class="btn btn-primary mt-2">Upload File</button>
                    </form>

                    <!-- List of Uploaded Documents -->
                    <hr>
                    <h5>Uploaded Documents:</h5>
                    <ul id="uploadedDocumentsList" class="list-group">
                        <!-- List items will be populated here -->
                    </ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>


    <div class="modal fade" id="commentsModal" tabindex="-1" role="dialog" aria-labelledby="commentsModalLabel" aria-hidden="true">
        <div class="modal-dialog  modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="commentsModalLabel">Comments</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <!-- Load More Indicator -->
                <div id="loadMoreContainer" class="text-center my-2">
                    <div id="loadMoreSpinner" class="spinner-border spinner-border-sm text-primary d-none" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
                <div class="modal-body">
                    <!-- Comments List -->
                    <div class="comments-list mb-3" id="commentsContainer" style="height: 40vh; overflow-y: auto; padding: 1rem;">
                        <!-- Comments will be loaded here dynamically -->
                        <div class="text-center py-3">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>

                    <!-- Comment Input Area -->
                    <div class="comment-input mt-4">
                        <form id="commentForm">
                            <div class="mb-3">
                                <textarea class="form-control" id="commentText" rows="3" placeholder="Write your comment here..." required></textarea>
                            </div>
                            <div class="mb-3 d-flex align-items-center gap-2">
                                <label class="btn btn-secondary btn-sm mb-0">
                                    <i class="fa fa-paperclip"></i> Attach
                                    <input type="file" id="commentFile" name="file" class="d-none" accept="image/*,.pdf,.doc,.docx">
                                </label>
                                <span class="text-danger small ms-2">Max size: 5MB</span>
                                <span id="fileStatus" class="text-muted small">No file attached</span>
                                
                                
                                <img id="filePreview" src="" alt="Preview" class="d-none" style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px;">
                                <button type="button" id="removeFileBtn" class="btn btn-sm btn-link text-danger p-0 d-none" title="Remove file">
                                    &times;
                                </button>
                            </div>

                            
                            <button type="submit" class="btn btn-primary" id="submitCommentBtn">
                                <span class="submit-text">Post Comment</span>
                                <span class="spinner-border spinner-border-sm d-none" id="commentSpinner"></span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')

    <script>
        $(document).ready(function () {
            const table = $('#request-details-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('sales.dmsRequests.data') }}",
                    type: 'POST',
                    data: function (data) {
                        const formData = new FormData(document.getElementById('filter_form'));
                        return Object.assign(data, Object.fromEntries(formData.entries()));
                    },
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                },
                columns: [
                    { data: 'sl_no', name: 'sl_no', orderable: false, searchable: false },
                    { data: 'request_reference', name: 'request_reference' },
                    { data: 'customer_name', name: 'customer_name' },
                    { data: 'service_name', name: 'service_name' },
                    { data: 'price', name: 'price', className: '' },
                    { data: 'comments', name: 'comments', className: 'comments-column',
                        render: function (data, type, row) {
                            return `<textarea class="form-control comment-input" rows="2" readonly>${data}</textarea>`;
                        }
                    },
                    { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-center' }
                ],
                order: [[1, 'desc']]
            });

            // Reload table on form submit
            $('#filter_form').on('submit', function (e) {
                e.preventDefault();
                table.ajax.reload();
            });

            $('#request-details-table').on('click', '.convert-job', function () {
                const id = $(this).data('id');
                // alert(`Convert request ${id} to job.`);
                var url = $(this).data('url');
                window.location.href = url;
            });
        
            let currentFiles = [];

            $('#request-details-table').on('click', '.view-document', function () {
                const id = $(this).data('id');
                $.ajax({
                    url: "{{ route('sales.dmsRequests.viewDocuments') }}",
                    method: 'POST',
                    data: {
                        id: id,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        // Handle the successful response from the API
                        $('#document-list').empty();
                        currentFiles = [];
                        if (response.data && (response.data.documents.length > 0 || response.data.attachments.length > 0)) {
                            // Combine both documents and attachments into a single array with type indicators
                            const allFiles = [];

                            // Add documents with type 'CP'
                            if (response.data.documents.length > 0) {
                                response.data.documents.forEach(doc => {
                                    allFiles.push({
                                        type: 'CP',
                                        name: doc.document_type || 'Document',
                                        reference: doc.reference || 'N/A',
                                        url: doc.document_url ?? [],
                                    });
                                    doc.document_url.forEach(f => {
                                        currentFiles.push({ url: f.url, name: f.url.split('/').pop() });
                                    });
                                });
                            }

                            // Add attachments with type 'SR'
                            if (response.data.attachments.length > 0) {
                                response.data.attachments.forEach(att => {
                                    allFiles.push({
                                        type: 'SR',
                                        name: att.filename || 'Attachment',
                                        reference: att.description || 'N/A',
                                        url: att.document_url ? [{ url: att.document_url }] : [],
                                    });
                                    if (att.document_url) {
                                        currentFiles.push({ url: att.document_url, name: att.document_url.split('/').pop() });
                                    }
                                });
                            }


                            // Display all items in the table
                            allFiles.forEach(file => {
                                // if (Array.isArray(file.urls)) {
                                    const urlsJson = encodeURIComponent(JSON.stringify(file.url));
                               const buttonsHtml = `
                                    <div class="d-flex justify-content-center gap-2">
                                        <a href="#" class="btn btn-sm btn-primary view-multiple-docs" data-urls="${urlsJson}" title="View ${file.url.length} document(s)">
                                            <span class="fas fa-eye"></span> (${file.url.length})
                                        </a>
                                        <a href="#" class="btn btn-sm btn-success download-multiple-docs" data-urls="${urlsJson}" title="Download">
                                            <span class="fas fa-download"></span>
                                        </a>
                                    </div>
                                `;

                                const rowHtml = `
                                <tr>
                                    <td>${file.name}</td>
                                    <td>${file.reference}</td>
                                    <td>${file.type}</td>
                                    <td>${buttonsHtml}</td>
                                        </tr>
                                    `;
                                $('#document-list').append(rowHtml);
                            });

                            // Show the modal after updating content
                            $('#documentDetailsModal').modal('show');
                        } else {
                            $('#document-list').append('<p>No documents found.</p>');
                            $('#documentDetailsModal').modal('show');
                        }

                    },
                    error: function(xhr, status, error) {
                        // Handle the error (e.g., show a message to the user)
                        console.error('API call failed:', error);
                        alert('There was an error fetching the document.');
                    }
                });
            });


            $('#downloadAllBtn').on('click', function () {
                if (currentFiles.length === 0) return;
                currentFiles.forEach(file => {
                    const a = document.createElement('a');
                    a.href = file.url;
                    a.download = file.name;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                });
            });


        $('#downloadAllZipBtn').on('click', function () {
            if (currentFiles.length === 0) return;

            const zip = new JSZip();
            const folder = zip.folder("all_documents"); 
            let requests = [];

            currentFiles.forEach(file => {
                requests.push(
                    fetch(file.url)
                        .then(res => res.blob())
                        .then(blob => {
                            folder.file(file.name, blob);
                        })
                );
            });

            Promise.all(requests).then(() => {
                zip.generateAsync({ type: "blob" }).then(function (content) {
                    saveAs(content, "all_documents.zip");
                });
            });
        });



            $(document).on('click', '.view-multiple-docs', function (e) {
                e.preventDefault();
                const urls = JSON.parse(decodeURIComponent($(this).data('urls')));
                console.log('Opening URLs:', urls);
                if (Array.isArray(urls)) {
                    urls.forEach(doc => {
                        console.log(doc.url);

                        if (doc.url) {
                            window.open(doc.url, '_blank');
                        }
                    });
                }
            });

            $(document).off('click', '.download-multiple-docs').on('click', '.download-multiple-docs', function (e) {
                e.preventDefault();

                const urls = JSON.parse(decodeURIComponent($(this).data('urls')));

                if (Array.isArray(urls)) {
                    urls.forEach(doc => {
                        if (doc.url) {
                            const link = document.createElement('a');
                            link.href = doc.url;
                            link.download = doc.url.split('/').pop(); // or use doc.description
                            document.body.appendChild(link);
                            link.click();
                            document.body.removeChild(link);
                        }
                    });
                }
            });


            $('#request-details-table').on('click', '.view-request-items', function () {
                const id = $(this).data('id');
                $.ajax({
                    url: "{{ route('sales.dmsRequests.viewRequestItems') }}",
                    method: 'POST',
                    data: {
                        id: id,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        // Handle the successful response from the API
                        $('#request-items-list').empty();
                        if (response.data && response.data.length > 0) {
                            response.data.forEach(function (items,index) {
                                const itemsHtml = `
                                        <tr>
                                            <td>${index + 1}</td>
                                            <td>${items.item_code}</td>
                                            <td class="text-center">${items.description}</td>
                                        </tr>
                                    `;
                                $('#request-items-list').append(itemsHtml);
                            });

                            // Show the modal after updating content
                            $('#requestItemsModal').modal('show');
                        } else {
                            $('#request-items-list').append('<p>No items found.</p>');
                            $('#requestItemsModal').modal('show');
                        }

                    },
                    error: function(xhr, status, error) {
                        // Handle the error (e.g., show a message to the user)
                        console.error('API call failed:', error);
                        alert('There was an error fetching the document.');
                    }
                });
            });

            $('#request-details-table').on('click', '.update-status', function () {
                const id = $(this).data('id');
                $('#statusDropdown').empty();
                $('#remarkInput').val('');
                $('#statusDropdown').append('<option value="">Select Status</option>');
                $('#statusHistoryTable tbody').empty();
                $.ajax({
                    url: '{{ route('customWorkStatus.getCustomStatusOptions') }}',
                    method: 'GET',
                    data: { id: id },
                    success: function(data) {

                        data.statuses.forEach(function(status) {
                            $('#statusDropdown').append('<option value="' + status.id + '">' + status.name + '</option>');
                        });

                        fetchStatusHistory(id);
                    },
                    error: function(err) {
                        console.error("Failed to fetch statuses", err);
                    }
                });

                $('#saveStatusButton').data('id', id);
                $('#updateStatusModal').modal('show');
            });


            $('#saveStatusButton').on('click', function () {
                const id = $(this).data('id');
                const statusId = $(this).data('edit-id');
                const selectedStatus = $('#statusDropdown').val();
                const remark = $('#remarkInput').val();

                $.ajax({
                    url: '{{ route('sales.dmsRequest.updateStatus') }}',
                    method: 'POST',
                    data: {
                        id: id,
                        status: selectedStatus,
                        remark: remark,
                        edit_id: statusId,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function (response) {
                        if (response.success) {
                            $('#updateStatusModal').modal('hide');
                            toastr.success('Status updated successfully.');
                            $('#statusDropdown').val('');
                            $('#remarkInput').val('');
                            $('#saveStatusButton').data('edit-id', null);
                        } else {
                            toastr.error('Failed to update status. Please try again.');
                        }
                    },
                    error: function (err) {
                        console.error('Error updating status:', err);
                        toastr.error('An error occurred while updating the status.');
                    }
                });
            });

            $('#request-details-table').on('click', '.upload-documents', function () {
                const requestId = $(this).data('id');
                $('#fileUploadModal').data('request-id', requestId);
                $('#fileUploadModal').modal('show');
                $('#fileDescription').val('');
            });

            $('#fileUploadForm').on('submit', function (e) {
                e.preventDefault();
                const requestId = $('#fileUploadModal').data('request-id');
                const description = $('#fileDescription').val();
                var formData = new FormData(this);
                formData.append('request_id', requestId);
                formData.append('description', description);
                $.ajax({
                    url: '{{ route('sales.dmsRequest.uploadDocuments') }}',
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')  // Send CSRF token in the header
                    },
                    success: function (response) {
                        toastr.success('File uploaded successfully.');
                        updateUploadedFilesList(requestId);
                        $('#fileInput').val('');
                        $('#fileDescription').val('');
                    },
                    error: function (err) {
                        console.error('File upload failed', err);
                        toastr.error('An error occurred while uploading the file.');
                    }
                });
            });


            function updateUploadedFilesList(requestId) {
                $.ajax({
                    url: '{{ route('sales.dmsRequest.getUploadDocuments') }}',
                    method: 'GET',
                    data: { request_id: requestId },
                    success: function (response) {
                        $('#uploadedDocumentsList').empty();

                        // Create the table header
                        var table = '<table class="table table-bordered">';
                        table += '<thead><tr>';
                        table += '<th>File Name</th>';
                        table += '<th>Description</th>';
                        table += '<th>Actions</th>';
                        table += '</tr></thead><tbody>';

                        // Loop through each uploaded file and create table rows
                        response.uploadedFiles.forEach(function (file) {
                            table += '<tr>';
                            table += '<td><a href="' + file.url + '" target="_blank">' + file.name + '</a></td>';
                            table += '<td>' + (file.description || 'No description available') + '</td>'; // Add description or fallback message
                            table += '<td><button class="btn btn-danger btn-sm delete-file" data-file-id="' + file.id + '">Delete</button></td>';
                            table += '</tr>';
                        });

                        table += '</tbody></table>';

                        $('#uploadedDocumentsList').append(table);

                        $('.delete-file').on('click', function () {
                            var fileId = $(this).data('file-id');
                            deleteFile(fileId);
                        });
                    },
                    error: function (err) {
                        console.error('Failed to fetch uploaded files', err);
                    }
                });
            }


            function deleteFile(fileId) {
                route.push('sales.dmsRequests.deleteFile', '{{ rawRoute("sales.dmsRequest.deleteFile") }}');
                const requestId = $('#fileUploadModal').data('request-id');
                Swal.fire({
                    title: 'Are you sure?',
                    html: `Your are about to delete the attachment against transaction. <br>This process cannot be reversed!`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (!result.value) {
                        return;
                    }
                    console.log(123);

                    ajaxRequest({
                        method: 'delete',
                        url: route('sales.dmsRequests.deleteFile', { id: fileId }),
                        data: {
                            '_method': 'delete'
                        }
                    }).done(resp => {
                        if (resp && resp.message) {
                            Swal.fire(resp.message, '', 'success');
                            updateUploadedFilesList(requestId);
                            return;
                        }

                        defaultErrorHandler();
                    }).fail(defaultErrorHandler);
                });
            }

            $('#fileUploadModal').on('shown.bs.modal', function () {
                const requestId = $('#fileUploadModal').data('request-id');
                updateUploadedFilesList(requestId);
            });

            function fetchStatusHistory(requestId) {
                $.ajax({
                    url: '{{ route('sales.dmsRequest.getStatusHistory') }}',
                    method: 'GET',
                    data: { id: requestId },
                    success: function (response) {
                        $('#statusHistoryTable tbody').empty();

                        response.data.forEach(function (status) {
                            var row = '<tr>';
                            row += '<td>' + status.name + '</td>';
                            row += '<td>' + (status.remark || 'No remark') + '</td>';
                            row += '<td>' + status.formatted_created_at + '</td>';
                            row += '<td><button class="btn btn-text-primary px-2 py-0 fs-3 edit-status" data-edit-id="' + status.id + '" data-status-id="' + status.status + '" data-remark="' + status.remark + '" style="cursor: pointer;">' +
                                '<i class="fas fa-pencil-alt"></i>' +
                                '</button></td>';
                            row += '</tr>';
                            $('#statusHistoryTable tbody').append(row);
                        });
                    },
                    error: function (err) {
                        console.error('Error fetching status history:', err);
                    }
                });
            }


            $('#statusHistoryTable').on('click', '.edit-status', function () {
                const statusId = $(this).data('status-id');
                const remark = $(this).data('remark');
                const editId = $(this).data('edit-id');

                $('#statusDropdown').val(statusId);
                $('#remarkInput').val(remark);

                $('#saveStatusButton').data('edit-id', editId);
            });

            $('#updateStatusModal').on('hidden.bs.modal', function () {
                $('#saveStatusButton').data('edit-id', null);
            });

            $('#request-details-table').on('click', '.add-comments', function () {
                $('#submitCommentBtn').data('order-no','');
                const id = $(this).data('id');
                $('#submitCommentBtn').data('order-no', id);
                allCommentsLoaded = false;
                fetchComments(id, '', true);

                $('#commentsModal').modal('show');
            });

    let isLoading = false;
    let allCommentsLoaded = false;
    let currentPage = 1;

    function fetchComments(order_no, line_id = null, reset = true) {
        if (isLoading || allCommentsLoaded) return;
        isLoading = true;

        // Reset pagination if this is a fresh load
        if (reset) {
            currentPage = 1;
            allCommentsLoaded = false;
            $('#commentsContainer').html(`
            <div class="text-center py-3">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        `);
        } else {
            $('#loadMoreBtn').prop('disabled', true)
                .html(`Loading... <span class="spinner-border spinner-border-sm"></span>`);
        }

        $.ajax({
            url: '{{ route('sales.dmsRequest.getComments') }}',
            method: 'GET',
            data: {
                req_id: order_no,
                line_id: line_id,
                page: currentPage,
                per_page: 10
            },
            success: function(response) {
                if (response.data.length > 0) {
                    let commentsHtml = '';

                    // Render comments (newest first)
                    response.data.reverse().forEach(comment => {

                        let fileHtml = '';
                        if (comment.file_url) {
                            if (comment.is_image) {
                                fileHtml = `
                                    <div class="mt-2">
                                        <a href="${comment.file_url}" target="_blank" download>
                                            <img src="${comment.file_url}" 
                                                alt="Attachment" 
                                                style="max-width:80px; max-height:80px; border-radius:4px; object-fit:cover;">
                                        </a>
                                    </div>
                                `;
                            } else {
                                let iconClass = 'fa-file-o';
                                const ext = comment.file.split('.').pop().toLowerCase();

                                if (ext === 'pdf') iconClass = 'fa-file-pdf-o';
                                else if (['doc', 'docx'].includes(ext)) iconClass = 'fa-file-word-o';

                                fileHtml = `
                                    <div class="mt-2">
                                        <a href="${comment.file_url}" target="_blank" download class="text-decoration-none">
                                            <i class="fa ${iconClass}" aria-hidden="true"></i> ${comment.file}
                                        </a>
                                    </div>
                                `;
                            }
                        }

                        commentsHtml += `
                    <div class="comment-item mb-3 border-bottom pb-2">
                        <div class="d-flex justify-content-between">
                            <strong class="text-primary">${comment.creator_name}</strong>
                            <small class="text-muted">${formatDate(comment.created_at)}</small>
                        </div>
                        <p class="mb-0 mt-1">${comment.comment}</p>
                        ${fileHtml}
                    </div>
                    `;
                    });

                    // Initial load: replace container
                    if (reset) {
                        $('#commentsContainer').html(commentsHtml);
                        setTimeout(() => {
                            $('#commentsContainer').scrollTop($('#commentsContainer')[0].scrollHeight);
                        }, 50);
                    }
                    // Load more: append older comments below existing ones
                    else {
                        $('#commentsContainer').prepend(commentsHtml);
                    }

                    // Remove existing load more button if it exists
                    $('#loadMoreContainer').remove();

                        $('#commentFile').val('');
                        $('#fileStatus').text('No file attached')
                            .removeClass('text-success')
                            .addClass('text-muted');
                        $('#filePreview').addClass('d-none').attr('src', '');
                        $('#removeFileBtn').addClass('d-none');

                    // Add new load more button if there are more pages
                    if (currentPage < response.meta.last_page) {
                        $('#commentsContainer').prepend(`
                        <div class="text-center mb-3" id="loadMoreContainer">
                            <button id="loadMoreBtn" class="btn btn-outline-primary">
                                <span class="btn-text">Load Older Comments</span>
                                <span class="spinner-border spinner-border-sm d-none"></span>
                            </button>
                        </div>
                    `);

                        $('#loadMoreBtn').off('click').on('click', () => {
                            currentPage++; // Increment before fetching next page
                            fetchComments(order_no, line_id, false);
                        });
                    } else {
                        allCommentsLoaded = true;
                    }
                }
                // No comments found (initial load)
                else if (reset) {
                    $('#commentsContainer').html('<p class="text-muted text-center">No comments found</p>');
                }
            },
            error: function(err) {
                console.error('Failed to fetch comments', err);
                if (reset) {
                    $('#commentsContainer').html(`
                <div class="alert alert-danger">
                    Failed to load comments. Please try again.
                </div>
                `);
                }
                $('#loadMoreBtn').prop('disabled', false)
                    .html('<span class="btn-text">Load Older Comments</span>');
            },
            complete: function() {
                isLoading = false;
            }
        });
    }

    function formatDate(dateString) {
        const options = {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        };
        return new Date(dateString).toLocaleDateString('en-US', options);
    }

    $('#commentForm').on('submit', function(e) {
        e.preventDefault();
        const commentText = $('#commentText').val().trim();
        const currentOrderNo =  $('#submitCommentBtn').data('order-no');
        const fileInput = $('#commentFile')[0].files[0];
        const maxSize = 5 * 1024 * 1024; 

        if (fileInput && fileInput.size > maxSize) {
            alert('Attachment size must be 5 MB or less.');
            return;
        }

        if (!commentText) return;

        const submitBtn = $('#submitCommentBtn');
        submitBtn.prop('disabled', true);
        $('#commentSpinner').removeClass('d-none');
        $('.submit-text').text('Posting...');

        let formData = new FormData();
        formData.append('req_id', currentOrderNo);
        formData.append('comment', commentText);
        formData.append('_token', '{{ csrf_token() }}');
        if (fileInput) {
            formData.append('file', fileInput);
        }


        $.ajax({
            url: '{{ route("sales.dmsRequest.postComments") }}',
            method: 'POST',
            data: formData,
            processData: false, 
            contentType: false,
            success: function(response) {
                // Clear input
                $('#commentText').val('');
                $('#commentFile').val('');
                isLoading = false;
                allCommentsLoaded = false;
                currentPage = 1;
                fetchComments(currentOrderNo);

            },
            error: function(xhr) {
                let res = xhr.responseJSON;
                if (res && res.messages && res.messages.file) {
                    alert(res.messages.file[0]);
                } else {
                    alert('Failed to post comment. Please try again.');
                }
            },
            complete: function() {
                submitBtn.prop('disabled', false);
                $('#commentSpinner').addClass('d-none');
                $('.submit-text').text('Post Comment');
            }
        });
    });


        });

        $('#commentFile').on('change', function () {
            let fileStatus = $('#fileStatus');
            let removeBtn = $('#removeFileBtn');
            let previewImg = $('#filePreview');

            if (this.files.length > 0) {
                let file = this.files[0];
                let fileName = file.name;
                let fileExt = file.name.split('.').pop().toLowerCase();

                fileStatus.text(`Attached: ${fileName}`).removeClass('text-muted').addClass('text-success');
                removeBtn.removeClass('d-none');
                if (['jpg', 'jpeg', 'png', 'gif', 'svg'].includes(fileExt)) {
                    let reader = new FileReader();
                    reader.onload = function (e) {
                        previewImg.attr('src', e.target.result).removeClass('d-none');
                    };
                    reader.readAsDataURL(file);
                } else {
                    previewImg.addClass('d-none').attr('src', '');
                }
            } else {
                fileStatus.text('No file attached').removeClass('text-success').addClass('text-muted');
                removeBtn.addClass('d-none');
                previewImg.addClass('d-none').attr('src', '');
            }
        });

        $('#removeFileBtn').on('click', function () {
            $('#commentFile').val('');
            $('#fileStatus').text('No file attached').removeClass('text-success').addClass('text-muted');
            $('#filePreview').addClass('d-none').attr('src', '');
            $(this).addClass('d-none');
        });

    </script>

@endpush
