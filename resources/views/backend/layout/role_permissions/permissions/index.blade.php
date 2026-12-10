@extends('backend.app')

@section('title', 'Permissions')

@push('style')
    <link rel="stylesheet" href="{{ asset('backend/assets/datatable/css/datatables.min.css') }}">
@endpush

@section('content')
<div class="app-content content">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Permissions</h3>
            <div class="d-flex gap-2 align-items-center">
                <button type="button" class="btn btn-sm btn-danger bulk-delete-btn d-none" onclick="executeBulkDelete(this, '{{ route('admin.permissions.bulk-delete') }}', dTable)">
                    <i class="fa-solid fa-trash me-1"></i> Bulk Delete
                </button>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addPermissionModal" title="Add Permission">
                    <i class="fa-solid fa-plus"></i>
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="data-table">
                    <thead>
                        <tr>
                            <th width="42">
                                <div class="form-check mb-0">
                                    <input type="checkbox" class="form-check-input bulk-select-all">
                                </div>
                            </th>
                            <th>Module</th>
                            <th>Permission Name</th>
                            <th>Guard</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Permission Modal -->
<div class="modal fade" id="addPermissionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="addPermissionForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Add Permission</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Module</label>
                        <select name="module" class="form-select" data-tags="true" required>
                            @foreach($modules as $mod)
                                <option value="{{ $mod }}">{{ $mod }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Permission Name</label>
                        <input type="text" name="name" class="form-control" placeholder="Enter permission name" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Permission Modal -->
<div class="modal fade" id="editPermissionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="editPermissionForm">
                @csrf
                @method('PUT')
                <input type="hidden" id="editPermId">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Permission</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Module</label>
                        <select name="module" id="editPermModule" class="form-select" data-tags="true" required>
                            @foreach($modules as $mod)
                                <option value="{{ $mod }}">{{ $mod }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Permission Name</label>
                        <input type="text" name="name" id="editPermName" class="form-control" placeholder="Enter permission name" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('script')
<script>
    let dTable;
    $(document).ready(function () {
        dTable = $('#data-table').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            order: [],
            lengthMenu: [[25, 50, 100, -1], [25, 50, 100, "All"]],
            ajax: "{{ route('admin.permissions.list') }}",
            columns: [
                { data: 'checkbox', orderable: false, searchable: false },
                { data: 'module_badge', name: 'module' },
                { data: 'name', name: 'name' },
                { data: 'guard_name', name: 'guard_name' },
                { data: 'action', orderable: false, searchable: false }
            ]
        });

        $('#addPermissionForm').on('submit', function (e) {
            e.preventDefault();
            $.post("{{ route('admin.permissions.store') }}", $(this).serialize())
                .done(function (r) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('addPermissionModal')).hide();
                    $('#addPermissionForm')[0].reset();
                    Toast.fire({ icon: 'success', title: r.message });
                    dTable.ajax.reload(null, false);
                })
                .fail(function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Create failed' });
                });
        });

        $('#editPermissionForm').on('submit', function (e) {
            e.preventDefault();
            const id = $('#editPermId').val();
            $.post("{{ url('/admin/permissions/update') }}/" + id, $(this).serialize())
                .done(function (r) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('editPermissionModal')).hide();
                    Toast.fire({ icon: 'success', title: r.message });
                    dTable.ajax.reload(null, false);
                })
                .fail(function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Update failed' });
                });
        });
    });

    function openEditPermissionModal(btn) {
        const p = JSON.parse(btn.getAttribute('data-permission'));
        $('#editPermId').val(p.id);
        $('#editPermName').val(p.name);
        if ($('#editPermModule option[value="' + p.module + '"]').length === 0) {
            $('#editPermModule').append(new Option(p.module, p.module, true, true));
        }
        setSelect2Value('#editPermModule', p.module || 'General');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('editPermissionModal')).show();
    }

    function deletePermission(id) {
        Swal.fire({
            title: 'Delete this permission?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Delete'
        }).then((res) => {
            if (!res.isConfirmed) return;
            $.ajax({
                url: "{{ url('/admin/permissions/destroy') }}/" + id,
                type: 'DELETE',
                data: { _token: $('meta[name="csrf-token"]').attr('content') },
                success: function (r) {
                    Toast.fire({ icon: 'success', title: r.message });
                    dTable.ajax.reload(null, false);
                },
                error: function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Delete failed' });
                }
            });
        });
    }
</script>
@endpush
@endsection
