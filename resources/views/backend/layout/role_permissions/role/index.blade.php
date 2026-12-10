@extends('backend.app')

@section('title', 'Roles')

@push('style')
    <link rel="stylesheet" href="{{ asset('backend/assets/datatable/css/datatables.min.css') }}">
@endpush

@section('content')
<div class="app-content content">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Roles</h3>
            <div class="d-flex gap-2 align-items-center">
                <button type="button" class="btn btn-sm btn-danger bulk-delete-btn d-none" onclick="executeBulkDelete(this, '{{ route('admin.role.bulk-delete') }}', dTable)">
                    <i class="fa-solid fa-trash me-1"></i> Bulk Delete
                </button>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addRoleModal" title="Add Role">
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
                            <th>Role</th>
                            <th>Permissions</th>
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

<!-- Add Role Modal -->
<div class="modal fade" id="addRoleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form id="addRoleForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Add Role</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Role Name</label>
                        <input type="text" name="name" class="form-control" placeholder="Enter role name" required>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label fw-bold mb-0">Module Permissions</label>
                        <div class="form-check mb-0">
                            <input class="form-check-input master-select-all" type="checkbox" id="addMasterSelectAll">
                            <label class="form-check-label small fw-semibold" for="addMasterSelectAll">Select All Modules</label>
                        </div>
                    </div>

                    <div style="max-height: 430px; overflow-y: auto; padding-right: 4px;">
                        <div class="row g-3">
                            @foreach($permissionGroups as $moduleName => $modulePerms)
                                <div class="col-md-6">
                                    <div class="border rounded-3 overflow-hidden h-100 permission-module-card">
                                        <div class="bg-light px-3 py-2 border-bottom d-flex justify-content-between align-items-center">
                                            <span class="fw-bold text-primary small">
                                                <i class="fa-solid fa-layer-group me-1"></i> {{ $moduleName }}
                                            </span>
                                            <div class="form-check mb-0">
                                                <input class="form-check-input module-select-all" type="checkbox"
                                                       id="add_mod_{{ \Illuminate\Support\Str::slug($moduleName) }}">
                                                <label class="form-check-label small text-muted"
                                                       for="add_mod_{{ \Illuminate\Support\Str::slug($moduleName) }}">All</label>
                                            </div>
                                        </div>
                                        <div class="p-3">
                                            <div class="row g-2">
                                                @foreach($modulePerms as $perm)
                                                    <div class="col-sm-6">
                                                        <div class="form-check">
                                                            <input class="form-check-input perm-checkbox" type="checkbox"
                                                                   name="permissions[]" value="{{ $perm->name }}"
                                                                   id="add_perm_{{ $perm->id }}">
                                                            <label class="form-check-label small" for="add_perm_{{ $perm->id }}">{{ $perm->name }}</label>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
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

<!-- Edit Role Modal -->
<div class="modal fade" id="editRoleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form id="editRoleForm">
                @csrf
                @method('PUT')
                <input type="hidden" id="editRoleId">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Role</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Role Name</label>
                        <input type="text" name="name" id="editRoleName" class="form-control" placeholder="Enter role name" required>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label fw-bold mb-0">Module Permissions</label>
                        <div class="form-check mb-0">
                            <input class="form-check-input master-select-all" type="checkbox" id="editMasterSelectAll">
                            <label class="form-check-label small fw-semibold" for="editMasterSelectAll">Select All Modules</label>
                        </div>
                    </div>

                    <div style="max-height: 430px; overflow-y: auto; padding-right: 4px;">
                        <div class="row g-3">
                            @foreach($permissionGroups as $moduleName => $modulePerms)
                                <div class="col-md-6">
                                    <div class="border rounded-3 overflow-hidden h-100 permission-module-card">
                                        <div class="bg-light px-3 py-2 border-bottom d-flex justify-content-between align-items-center">
                                            <span class="fw-bold text-primary small">
                                                <i class="fa-solid fa-layer-group me-1"></i> {{ $moduleName }}
                                            </span>
                                            <div class="form-check mb-0">
                                                <input class="form-check-input module-select-all" type="checkbox"
                                                       id="edit_mod_{{ \Illuminate\Support\Str::slug($moduleName) }}">
                                                <label class="form-check-label small text-muted"
                                                       for="edit_mod_{{ \Illuminate\Support\Str::slug($moduleName) }}">All</label>
                                            </div>
                                        </div>
                                        <div class="p-3">
                                            <div class="row g-2">
                                                @foreach($modulePerms as $perm)
                                                    <div class="col-sm-6">
                                                        <div class="form-check">
                                                            <input class="form-check-input perm-checkbox edit-role-perm" type="checkbox"
                                                                   name="permissions[]" value="{{ $perm->name }}"
                                                                   id="edit_perm_{{ $perm->id }}">
                                                            <label class="form-check-label small" for="edit_perm_{{ $perm->id }}">{{ $perm->name }}</label>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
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

    function syncPermissionModuleState($modal) {
        $modal.find('.permission-module-card').each(function () {
            const $card = $(this);
            const total = $card.find('.perm-checkbox').length;
            const checked = $card.find('.perm-checkbox:checked').length;
            const $modAll = $card.find('.module-select-all');
            $modAll.prop('checked', total > 0 && checked === total);
            $modAll.prop('indeterminate', checked > 0 && checked < total);
        });

        const totalAll = $modal.find('.perm-checkbox').length;
        const checkedAll = $modal.find('.perm-checkbox:checked').length;
        const $master = $modal.find('.master-select-all');
        $master.prop('checked', totalAll > 0 && checkedAll === totalAll);
        $master.prop('indeterminate', checkedAll > 0 && checkedAll < totalAll);
    }

    $(document).ready(function () {
        dTable = $('#data-table').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            order: [],
            lengthMenu: [[25, 50, 100, -1], [25, 50, 100, "All"]],
            ajax: "{{ route('admin.role.list') }}",
            columns: [
                { data: 'checkbox', orderable: false, searchable: false },
                { data: 'name', name: 'name' },
                { data: 'permissions_count', searchable: false },
                { data: 'action', orderable: false, searchable: false }
            ]
        });

        $(document).on('change', '.master-select-all', function () {
            const $modal = $(this).closest('.modal');
            $modal.find('.perm-checkbox').prop('checked', $(this).is(':checked'));
            syncPermissionModuleState($modal);
        });

        $(document).on('change', '.module-select-all', function () {
            const $card = $(this).closest('.permission-module-card');
            $card.find('.perm-checkbox').prop('checked', $(this).is(':checked'));
            syncPermissionModuleState($(this).closest('.modal'));
        });

        $(document).on('change', '.perm-checkbox', function () {
            syncPermissionModuleState($(this).closest('.modal'));
        });

        $('#addRoleForm').on('submit', function (e) {
            e.preventDefault();
            $.post("{{ route('admin.role.store') }}", $(this).serialize())
                .done(function (r) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('addRoleModal')).hide();
                    $('#addRoleForm')[0].reset();
                    syncPermissionModuleState($('#addRoleModal'));
                    Toast.fire({ icon: 'success', title: r.message });
                    dTable.ajax.reload(null, false);
                })
                .fail(function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Create failed' });
                });
        });

        $('#editRoleForm').on('submit', function (e) {
            e.preventDefault();
            const id = $('#editRoleId').val();
            $.post("{{ url('/admin/role/update') }}/" + id, $(this).serialize())
                .done(function (r) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('editRoleModal')).hide();
                    Toast.fire({ icon: 'success', title: r.message });
                    dTable.ajax.reload(null, false);
                })
                .fail(function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Update failed' });
                });
        });
    });

    function openEditRoleModal(btn) {
        const role = JSON.parse(btn.getAttribute('data-role'));
        $('#editRoleId').val(role.id);
        $('#editRoleName').val(role.name).prop('readonly', role.name === 'admin');
        $('.edit-role-perm').prop('checked', false);
        (role.permissions || []).forEach((p) => {
            $('.edit-role-perm[value="' + p + '"]').prop('checked', true);
        });
        syncPermissionModuleState($('#editRoleModal'));
        bootstrap.Modal.getOrCreateInstance(document.getElementById('editRoleModal')).show();
    }

    function deleteRole(id) {
        Swal.fire({
            title: 'Delete this role?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Delete'
        }).then((res) => {
            if (!res.isConfirmed) return;
            $.ajax({
                url: "{{ url('/admin/role/destroy') }}/" + id,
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
