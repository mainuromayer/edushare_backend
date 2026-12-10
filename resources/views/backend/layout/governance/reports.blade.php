@extends('backend.app')

@section('title', 'Reported Content')

@push('style')
    <link rel="stylesheet" href="{{ asset('backend/assets/datatable/css/datatables.min.css') }}">
@endpush

@section('content')
<div class="app-content content">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Reported Content</h3>
            <button type="button" class="btn btn-sm btn-danger bulk-delete-btn d-none" onclick="executeBulkDelete(this, '{{ route('governance.reports.bulk-delete') }}', dTable)">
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
                            <th>Resource</th>
                            <th>Reason</th>
                            <th>Reporter</th>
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
            ajax: "{{ route('governance.reports') }}",
            columns: [
                { data: 'checkbox', orderable: false, searchable: false },
                { data: 'resource_title', name: 'resource_title' },
                { data: 'reason', name: 'reason' },
                { data: 'reporter_name', name: 'reporter_name' },
                { data: 'status', name: 'status' },
                { data: 'action', orderable: false, searchable: false }
            ]
        });
    });

    function resolveReport(id, action) {
        const isTakedown = action === 'takedown';
        const run = () => {
            $.ajax({
                url: "{{ url('/admin/governance/reports') }}/" + id + "/resolve",
                type: 'POST',
                data: { _token: $('meta[name="csrf-token"]').attr('content'), action: action },
                success: function (r) {
                    Toast.fire({ icon: 'success', title: r.message });
                    dTable.ajax.reload(null, false);
                },
                error: function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Error' });
                }
            });
        };

        if (isTakedown) {
            Swal.fire({
                title: 'Take down resource & resolve report?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Take Down'
            }).then((res) => { if (res.isConfirmed) run(); });
        } else {
            run();
        }
    }
</script>
@endpush
@endsection
