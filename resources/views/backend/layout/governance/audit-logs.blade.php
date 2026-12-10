@extends('backend.app')

@section('title', 'Activity Audit Logs')

@push('style')
    <link rel="stylesheet" href="{{ asset('backend/assets/datatable/css/datatables.min.css') }}">
@endpush

@section('content')
<div class="app-content content">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Activity Audit Logs</h3>
            <button type="button" class="btn btn-sm btn-danger bulk-delete-btn d-none" onclick="executeBulkDelete(this, '{{ route('governance.audit-logs.bulk-delete') }}', dTable)">
                <i class="fa-solid fa-trash me-1"></i> Bulk Delete
            </button>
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
                            <th>Action</th>
                            <th>User</th>
                            <th>IP Address</th>
                            <th>Date</th>
                            <th>Details</th>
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
            ajax: "{{ route('governance.audit-logs') }}",
            columns: [
                { data: 'checkbox', orderable: false, searchable: false },
                { data: 'action', name: 'action' },
                { data: 'actor', name: 'user_name' },
                { data: 'ip_address', name: 'ip_address' },
                { data: 'date', orderable: false, searchable: false },
                { data: 'details_btn', orderable: false, searchable: false }
            ]
        });
    });
</script>
@endpush
@endsection
