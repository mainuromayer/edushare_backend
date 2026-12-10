@extends('backend.app')

@section('title', 'Faculty Verification')

@push('style')
    <link rel="stylesheet" href="{{ asset('backend/assets/datatable/css/datatables.min.css') }}">
@endpush

@section('content')
<div class="app-content content">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3 class="card-title mb-0">Faculty Verification</h3>
            <div class="d-flex gap-2 align-items-center">
                <select id="statusFilter" class="form-select form-select-sm" style="width: 160px;">
                    <option value="all">All Faculty</option>
                    <option value="pending">Pending Only</option>
                    <option value="verified">Verified Only</option>
                </select>
                <button type="button" class="btn btn-sm btn-danger bulk-delete-btn d-none" onclick="executeBulkDelete(this, '{{ route('governance.verification.bulk-delete') }}', dTable)">
                    <i class="fa-solid fa-trash me-1"></i> Bulk Delete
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
                            <th>Department</th>
                            <th>Status</th>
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
                url: "{{ route('governance.verification') }}",
                data: function (d) {
                    d.status = $('#statusFilter').val();
                }
            },
            columns: [
                { data: 'checkbox', orderable: false, searchable: false },
                { data: 'name', name: 'name' },
                { data: 'email', name: 'email' },
                { data: 'department_name', orderable: false, searchable: false },
                { data: 'verification_badge', orderable: false, searchable: false },
                { data: 'action', orderable: false, searchable: false }
            ]
        });

        $('#statusFilter').on('change', function () {
            dTable.ajax.reload();
        });
    });

    function approveFaculty(id) {
        Swal.fire({
            title: 'Approve faculty?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Approve'
        }).then((res) => {
            if (!res.isConfirmed) return;
            $.ajax({
                url: "{{ url('/admin/governance/verification') }}/" + id + "/approve",
                type: 'POST',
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

    function rejectFaculty(id) {
        Swal.fire({
            title: 'Reject & remove faculty?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Reject'
        }).then((res) => {
            if (!res.isConfirmed) return;
            $.ajax({
                url: "{{ url('/admin/governance/verification') }}/" + id + "/reject",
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
