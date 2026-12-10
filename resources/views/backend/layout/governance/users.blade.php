@extends('backend.app')

@section('title', 'Users')

@push('style')
    <link rel="stylesheet" href="{{ asset('backend/assets/datatable/css/datatables.min.css') }}">
@endpush

@section('content')
<div class="app-content content">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3 class="card-title mb-0">Users</h3>
            <div class="d-flex gap-2 align-items-center">
                <select id="roleFilter" class="form-select form-select-sm" style="width: 150px;">
                    <option value="all">All Roles</option>
                    @foreach($assignableRoles as $r)
                        <option value="{{ $r->name }}">{{ ucfirst($r->name) }}</option>
                    @endforeach
                </select>
                <button type="button" class="btn btn-sm btn-danger bulk-delete-btn d-none" onclick="executeBulkDelete(this, '{{ route('governance.users.bulk-delete') }}', dTable)">
                    <i class="fa-solid fa-trash me-1"></i> Bulk Delete
                </button>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal" title="Add User">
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
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Active</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@include('backend.layout.governance._details-modal')

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="addUserForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Add User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control" placeholder="Enter full name" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="Enter email address" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select" required>
                            @foreach($assignableRoles as $r)
                                <option value="{{ $r->name }}">{{ ucfirst($r->name) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Department</label>
                        <select name="department_id" class="form-select">
                            <option value="">-- Unassigned --</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->code }} — {{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Designation / Student ID</label>
                        <input type="text" name="extra" class="form-control" placeholder="Enter designation or student ID">
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" placeholder="Enter password" required minlength="8">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Confirm</label>
                            <input type="password" name="password_confirmation" class="form-control" placeholder="Confirm password" required minlength="8">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">Create</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="editUserForm">
                @csrf
                @method('PUT')
                <input type="hidden" id="editUserId">
                <div class="modal-header">
                    <h5 class="modal-title">Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" id="editUserName" class="form-control" placeholder="Enter full name" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="editUserEmail" class="form-control" placeholder="Enter email address" required>
                    </div>
                    <div class="mb-2" id="editUserRoleGroup">
                        <label class="form-label">Role</label>
                        <select name="role" id="editUserRole" class="form-select">
                            @foreach($assignableRoles as $r)
                                <option value="{{ $r->name }}">{{ ucfirst($r->name) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Department</label>
                        <select name="department_id" id="editUserDept" class="form-select">
                            <option value="">-- Unassigned --</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->code }} — {{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Designation / Student ID</label>
                        <input type="text" name="extra" id="editUserExtra" class="form-control" placeholder="Enter designation or student ID">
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
            ajax: {
                url: "{{ route('governance.users') }}",
                data: function (d) {
                    d.role = $('#roleFilter').val();
                }
            },
            columns: [
                { data: 'checkbox', orderable: false, searchable: false },
                { data: 'name', name: 'name' },
                { data: 'email', name: 'email' },
                { data: 'role_control', orderable: false, searchable: false },
                { data: 'status_switch', orderable: false, searchable: false },
                { data: 'action', orderable: false, searchable: false }
            ]
        });

        $('#roleFilter').on('change', function () {
            dTable.ajax.reload();
        });

        $('#addUserForm').on('submit', function (e) {
            e.preventDefault();
            $.ajax({
                url: "{{ route('governance.users.store') }}",
                type: 'POST',
                data: $(this).serialize(),
                success: function (r) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('addUserModal')).hide();
                    $('#addUserForm')[0].reset();
                    Toast.fire({ icon: 'success', title: r.message });
                    dTable.ajax.reload(null, false);
                },
                error: function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Create failed' });
                }
            });
        });

        $('#editUserForm').on('submit', function (e) {
            e.preventDefault();
            const id = $('#editUserId').val();
            $.ajax({
                url: "{{ url('/admin/governance/users') }}/" + id,
                type: 'POST',
                data: $(this).serialize(),
                success: function (r) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('editUserModal')).hide();
                    Toast.fire({ icon: 'success', title: r.message });
                    dTable.ajax.reload(null, false);
                },
                error: function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Update failed' });
                }
            });
        });
    });

    function changeUserRole(id, role) {
        $.ajax({
            url: "{{ url('/admin/governance/users') }}/" + id + "/role",
            type: 'PATCH',
            data: { _token: $('meta[name="csrf-token"]').attr('content'), role: role },
            success: function (r) {
                Toast.fire({ icon: 'success', title: r.message });
                dTable.ajax.reload(null, false);
            },
            error: function (xhr) {
                Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Error' });
                dTable.ajax.reload(null, false);
            }
        });
    }

    function toggleUserStatus(id) {
        $.ajax({
            url: "{{ url('/admin/governance/users') }}/" + id + "/toggle-status",
            type: 'POST',
            data: { _token: $('meta[name="csrf-token"]').attr('content') },
            success: function (r) {
                Toast.fire({ icon: 'success', title: r.message });
                dTable.ajax.reload(null, false);
            },
            error: function (xhr) {
                Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Error' });
                dTable.ajax.reload(null, false);
            }
        });
    }

    function openEditUserModal(btn) {
        const u = JSON.parse(btn.getAttribute('data-user'));
        $('#editUserId').val(u.id);
        $('#editUserName').val(u.name || '');
        $('#editUserEmail').val(u.email || '');
        setSelect2Value('#editUserDept', u.department_id || '');
        $('#editUserExtra').val(u.extra || '');

        if (u.is_admin) {
            $('#editUserRoleGroup').hide();
            $('#editUserRole').prop('disabled', true);
        } else {
            $('#editUserRoleGroup').show();
            $('#editUserRole').prop('disabled', false);
            setSelect2Value('#editUserRole', u.role || 'student');
        }

        bootstrap.Modal.getOrCreateInstance(document.getElementById('editUserModal')).show();
    }

    function deleteUserAccount(id) {
        Swal.fire({
            title: 'Delete this user?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Delete'
        }).then((res) => {
            if (!res.isConfirmed) return;
            $.ajax({
                url: "{{ url('/admin/governance/users') }}/" + id,
                type: 'DELETE',
                data: { _token: $('meta[name="csrf-token"]').attr('content') },
                success: function (r) {
                    Toast.fire({ icon: 'success', title: r.message });
                    dTable.ajax.reload(null, false);
                },
                error: function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Error' });
                }
            });
        });
    }
</script>
@endpush
@endsection
