@extends('layout.app')
@section('title', 'Manage Customer Prefix')
@section('page')
<div class="container">
@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
        <div>
            <h1 class="d-inline-block my-10">Manage Customer Prefix</h1>
                <button class="btn btn-primary float-end my-10" data-bs-toggle="modal" data-bs-target="#createModal">
                    <span class="fa fa-plus mx-2"></span> Add Prefix
                </button>
        </div>

    <!-- Table -->
     <div class="w-100 table-responsive">
        <table class="table-striped table w-100 table-row-bordered g-3 text-nowrap thead-strong">
        <thead>
            <tr>
                <th>Prefix</th>
                <th>Last Used Value</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($prefixes as $prefix)
            <tr>
                <td>{{ $prefix->prefix }}</td>
                <td>{{ $prefix->value }}</td>
                <td class="text-{{ $prefix->inactive ? 'danger' : 'success' }}">
                    {{ $prefix->inactive ? 'Inactive' : 'Active' }}
                </td>
                <td>
                    <!-- Edit Button -->
                    <!-- <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editModal{{ $prefix->id }}">
                        Edit
                    </button> -->

                    <!-- Delete Form -->
                    <form method="POST" action="{{ route('customer-prefixes.destroy', $prefix->id) }}" style="display:inline;">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm {{ $prefix->inactive ? 'btn-success' : 'btn-danger' }}"
                                onclick="return confirm('Are you sure you want to {{ $prefix->inactive ? 'activate' : 'deactivate' }} this prefix?')">
                            {{ $prefix->inactive ? 'Activate' : 'Deactivate' }}
                        </button>
                    </form>
                </td>
            </tr>

            <!-- Edit Modal -->
            <!-- <div class="modal fade" id="editModal{{ $prefix->id }}" tabindex="-1" aria-labelledby="editModalLabel{{ $prefix->id }}" aria-hidden="true">
                <div class="modal-dialog">
                    <form method="POST" action="{{ route('customer-prefixes.update', $prefix->id) }}">
                        @csrf
                        @method('PUT')
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Edit Prefix</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <label>Prefix</label>
                                <input type="text" name="prefix" class="form-control" value="{{ $prefix->prefix }}">

                                <label class="mt-2">Last Used Value</label>
                                <input type="number" name="value" class="form-control" value="{{ $prefix->value }}" min="0" required>
                            </div>
                            <div class="modal-footer">
                                <button type="submit" class="btn btn-primary">Update</button>
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div> -->

            @endforeach
        </tbody>
    </table>
     </div>
    
</div>

<!-- Create Modal -->
<div class="modal fade" id="createModal" tabindex="-1" aria-labelledby="createModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('customer-prefixes.store') }}">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Prefix</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label>Prefix</label>
                    <input type="text" name="prefix" id="prefixInput" class="form-control">

                    <label class="mt-2">Starting Value</label>
                    <input type="number" name="value" id="valueInput" class="form-control" value="0" min="0" required>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">Create</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script>
    const checkPrefixUrl = "{{ route('customer-prefixes.check', ['prefix' => '__PREFIX__']) }}";
    document.addEventListener('DOMContentLoaded', function () {
        const prefixInput = document.getElementById('prefixInput');
        const valueInput = document.getElementById('valueInput');

        prefixInput.addEventListener('blur', function () {
            const prefix = prefixInput.value.trim();
            // if (!prefix) return;
            const url = checkPrefixUrl.replace('__PREFIX__', encodeURIComponent(prefix));
            fetch(url)
                .then(res => res.json())
                .then(data => {                       
                        valueInput.value = data.next_value;
                })
                .catch(err => {
                    console.error('Prefix check failed:', err);
                });
        });
    });
</script>
@endpush