@extends('layout.app')
@section('title', 'Manage Priority')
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
            <h1 class="d-inline-block my-10">Manage Priority</h1>
                <button class="btn btn-primary float-end my-10" data-bs-toggle="modal" data-bs-target="#createModal">
                    <span class="fa fa-plus mx-2"></span> Add Priority
                </button>
        </div>

    <!-- Table -->
     <div class="w-100 table-responsive">
        <table class="table-striped table w-100 table-row-bordered g-3 text-nowrap thead-strong">
        <thead>
            <tr>
                <th>Priority</th>
                <th>Estimated Time</th>
                <th>Color</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($priority as $p)
            <tr>
                <td>{{ $p->name }}</td>
                <td>
                    @php
                        $seconds = (int) $p->estimated_time;
                        $hours = floor($seconds / 3600);
                        $minutes = floor(($seconds % 3600) / 60);
                        $secs = $seconds % 60;
                    @endphp
                    {{ $hours > 0 ? $hours . 'h ' : '' }}
                    {{ $minutes > 0 ? $minutes . 'm ' : '' }}
                    {{ $secs > 0 || ($hours == 0 && $minutes == 0) ? $secs . 's' : '' }}
                </td>
                <td>{{ $p->color }}</td>
                <td>
                    <button class="btn btn-sm btn-warning edit-btn"
                        data-id="{{ $p->id }}"
                        data-name="{{ $p->name }}"
                        data-estimated_time="{{ $p->estimated_time }}"
                        data-color="{{ $p->color }}"
                        data-bs-toggle="modal"
                        data-bs-target="#editModal">
                        Edit
                    </button>
                </td>
            </tr>

            @endforeach
        </tbody>
    </table>
     </div>
    
</div>

<!-- Create Modal -->
<div class="modal fade" id="createModal" tabindex="-1" aria-labelledby="createModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('priority.store') }}">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Priority</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label>Priority</label>
                    <input type="text" name="Priority" id="Priority" class="form-control">

                    <label class="mt-2">Estimate Time :</label>
                    <div class="d-flex gap-2 align-items-center">
                        <div>
                            <label>Hours</label>
                            <input type="number" id="hours" class="form-control" min="0" value="0">
                        </div>
                        <div>
                            <label>Minutes</label>
                            <input type="number" id="minutes" class="form-control" min="0" max="59" value="0">
                        </div>
                        <div>
                            <label>Seconds</label>
                            <input type="number" id="seconds" class="form-control" min="0" max="59" value="0">
                        </div>
                    </div>
                    <input type="hidden" name="estimated_time" id="estimated_time">
                    
                    <label>Color</label>
                    <input
                                        type="color"
                                        id="color"
                                        name="color"
                                        class="form-control form-control-color w-25"
                                        value="#ffffff"
                                    >
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">Create</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('priority.update', ['id' => '__id__']) }}" id="editForm">
            @csrf
            @method('PUT')
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Priority</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label>Priority</label>
                    <input type="text" name="name" id="editName" class="form-control" required>

                    <label class="mt-2">Estimate Time :</label>
                    <div class="d-flex gap-2 align-items-center">
                        <div>
                            <label>Hours</label>
                            <input type="number" id="editHours" class="form-control" min="0">
                        </div>
                        <div>
                            <label>Minutes</label>
                            <input type="number" id="editMinutes" class="form-control" min="0" max="59">
                        </div>
                        <div>
                            <label>Seconds</label>
                            <input type="number" id="editSeconds" class="form-control" min="0" max="59">
                        </div>
                    </div>
                    <input type="hidden" name="estimated_time" id="editEstimatedTime">

                    <label class="mt-2">Color</label>
                    <input type="color" name="color" id="editColor" class="form-control form-control-color w-25" required>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">Update</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script>
    document.querySelectorAll('.edit-btn').forEach(button => {
        button.addEventListener('click', function () {
            const id = this.dataset.id;
            const name = this.dataset.name;
            const totalSeconds = this.dataset.estimated_time;
            const color = this.dataset.color;
            
            // Split total seconds into h:m:s
            const hrs = Math.floor(totalSeconds / 3600);
            const mins = Math.floor((totalSeconds % 3600) / 60);
            const secs = totalSeconds % 60;

            // Fill in modal fields
            document.getElementById('editName').value = name;
            document.getElementById('editHours').value = hrs;
            document.getElementById('editMinutes').value = mins;
            document.getElementById('editSeconds').value = secs;
            document.getElementById('editColor').value = color || "#ffffff";

            // Replace __id__ in form action with the real ID
            const form = document.getElementById('editForm');
            form.action = form.action.replace('__id__', id);
        });
    });
    
    document.querySelector('#editForm').addEventListener('submit', function (e) {
        const hrs = parseInt(document.getElementById('editHours').value) || 0;
        const mins = parseInt(document.getElementById('editMinutes').value) || 0;
        const secs = parseInt(document.getElementById('editSeconds').value) || 0;

        const totalSeconds = hrs * 3600 + mins * 60 + secs;

        document.getElementById('editEstimatedTime').value = totalSeconds;
    });
    
     // Auto-hide alerts after 5 seconds
    window.addEventListener('DOMContentLoaded', () => {
        const alerts = document.querySelectorAll('.alert-dismissible');

        alerts.forEach(alert => {
            setTimeout(() => {
                const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
                bsAlert.close();
            }, 2000); // 5000ms = 5 seconds
        });
    }); 
    
    const createForm = document.querySelector('#createModal form');
    createForm.addEventListener('submit', function (e) {
        const hrs = parseInt(document.getElementById('hours').value) || 0;
        const mins = parseInt(document.getElementById('minutes').value) || 0;
        const secs = parseInt(document.getElementById('seconds').value) || 0;

        const totalSeconds = hrs * 3600 + mins * 60 + secs;

        document.getElementById('estimated_time').value = totalSeconds;
    });
       
</script>
@endpush