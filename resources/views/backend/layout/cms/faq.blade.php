@extends('backend.app')

@section('title', 'CMS — FAQ')

@push('style')
    <link rel="stylesheet" href="{{ asset('backend/assets/datatable/css/datatables.min.css') }}">
@endpush

@section('content')
<div class="app-content content">
    {{-- Section Header Card --}}
    <div class="card mb-3">
        <div class="card-header">
            <h5 class="mb-0">FAQ Section Header</h5>
            <small class="text-muted">Manage the heading and subtitle displayed above the FAQ accordion on the landing page.</small>
        </div>
        <div class="card-body">
            <form id="faqHeaderForm" method="POST" action="{{ route('cms.faq.header') }}">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label" for="faq_header_title">Section Title</label>
                        <input type="text" id="faq_header_title" name="title" class="form-control" maxlength="180" required
                               placeholder="Enter FAQ section title"
                               value="{{ old('title', $header['title'] ?? '') }}">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="faq_header_subtitle">Section Subtitle</label>
                        <input type="text" id="faq_header_subtitle" name="subtitle" class="form-control" maxlength="400" required
                               placeholder="Enter FAQ section subtitle"
                               value="{{ old('subtitle', $header['subtitle'] ?? '') }}">
                    </div>
                    <div class="col-md-2 d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Save
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- FAQ Items DataTable --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0">FAQ Items</h5>
                <small class="text-muted">Create, edit, publish, or delete questions shown on the website.</small>
            </div>
            <div class="d-flex gap-2 align-items-center">
                <button type="button" class="btn btn-sm btn-danger bulk-delete-btn d-none" onclick="executeBulkDelete(this, '{{ route('cms.faq.bulk-delete') }}', dTable)">
                    <i class="fa-solid fa-trash me-1"></i> Bulk Delete
                </button>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addFaqModal" title="Add FAQ">
                    <i class="fa-solid fa-plus"></i> Add FAQ
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="data-table" class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th width="42">
                                <div class="form-check mb-0">
                                    <input type="checkbox" class="form-check-input bulk-select-all">
                                </div>
                            </th>
                            <th>Question</th>
                            <th>Answer</th>
                            <th>Visible</th>
                            <th width="140">Actions</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Add FAQ Modal --}}
<div class="modal fade" id="addFaqModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add FAQ Item</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addFaqForm">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Question</label>
                        <input type="text" name="que" class="form-control" maxlength="255" required placeholder="Enter FAQ question">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Answer</label>
                        <textarea id="addFaqAnswer" name="ans" class="form-control" rows="4" required placeholder="Enter FAQ answer"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save FAQ</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit FAQ Modal --}}
<div class="modal fade" id="editFaqModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit FAQ Item</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editFaqForm">
                @csrf
                <input type="hidden" name="_method" value="PUT">
                <input type="hidden" id="editFaqId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Question</label>
                        <input type="text" id="editFaqQuestion" name="que" class="form-control" maxlength="255" required placeholder="Enter FAQ question">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Answer</label>
                        <textarea id="editFaqAnswer" name="ans" class="form-control" rows="4" required placeholder="Enter FAQ answer"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update FAQ</button>
                </div>
            </form>
        </div>
    </div>
</div>

@include('backend.layout.governance._details-modal')
@endsection

@push('script')
<script src="{{ asset('backend/assets/datatable/js/datatables.min.js') }}"></script>
<script>
    const faqUpdateTemplate = @json(route('cms.faq.update', ['id' => '__ID__']));
    const faqToggleTemplate = @json(route('cms.faq.toggle', ['id' => '__ID__']));
    const faqDestroyTemplate = @json(route('cms.faq.destroy', ['id' => '__ID__']));
    let dTable;

    $(function () {
        dTable = $('#data-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('cms.faq') }}",
            columns: [
                { data: 'checkbox', name: 'checkbox', orderable: false, searchable: false },
                { data: 'que', name: 'que' },
                { data: 'ans_preview', name: 'ans' },
                { data: 'status_switch', name: 'status', orderable: false, searchable: false },
                { data: 'action', name: 'action', orderable: false, searchable: false }
            ]
        });

        $('#faqHeaderForm').on('submit', function (e) {
            e.preventDefault();
            $.ajax({
                url: $(this).attr('action'),
                method: 'POST',
                data: $(this).serialize(),
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                success: function (res) {
                    Toast.fire({ icon: 'success', title: res.message || 'FAQ header updated.' });
                },
                error: function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Failed to update FAQ header.' });
                }
            });
        });

        $('#addFaqForm').on('submit', function (e) {
            e.preventDefault();
            $.ajax({
                url: "{{ route('cms.faq.store') }}",
                method: 'POST',
                data: $(this).serialize(),
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                success: function (res) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('addFaqModal')).hide();
                    $('#addFaqForm')[0].reset();
                    setSummernoteValue('#addFaqAnswer', '');
                    dTable.ajax.reload(null, false);
                    Toast.fire({ icon: 'success', title: res.message || 'FAQ added.' });
                },
                error: function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Failed to add FAQ.' });
                }
            });
        });

        $('#editFaqForm').on('submit', function (e) {
            e.preventDefault();
            const id = $('#editFaqId').val();
            $.ajax({
                url: faqUpdateTemplate.replace('__ID__', id),
                method: 'POST',
                data: $(this).serialize(),
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                success: function (res) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('editFaqModal')).hide();
                    dTable.ajax.reload(null, false);
                    Toast.fire({ icon: 'success', title: res.message || 'FAQ updated.' });
                },
                error: function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Failed to update FAQ.' });
                }
            });
        });
    });

    function openEditFaqModal(btn) {
        const data = JSON.parse($(btn).attr('data-faq'));
        $('#editFaqId').val(data.id);
        $('#editFaqQuestion').val(data.que || '');
        setSummernoteValue('#editFaqAnswer', data.ans || '');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('editFaqModal')).show();
    }

    function toggleFaqStatus(id) {
        $.post(faqToggleTemplate.replace('__ID__', id), { _token: '{{ csrf_token() }}' })
            .done(function (res) {
                Toast.fire({ icon: 'success', title: res.message || 'FAQ status updated.' });
            })
            .fail(function () {
                dTable.ajax.reload(null, false);
                Toast.fire({ icon: 'error', title: 'Could not update status.' });
            });
    }

    function deleteFaq(id) {
        Swal.fire({
            title: 'Delete FAQ item?',
            text: 'This question will be permanently removed from the website.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, delete'
        }).then((result) => {
            if (!result.isConfirmed) return;
            $.ajax({
                url: faqDestroyTemplate.replace('__ID__', id),
                method: 'DELETE',
                data: { _token: '{{ csrf_token() }}' },
                success: function (res) {
                    dTable.ajax.reload(null, false);
                    Toast.fire({ icon: 'success', title: res.message || 'FAQ deleted.' });
                },
                error: function () {
                    Toast.fire({ icon: 'error', title: 'Failed to delete FAQ.' });
                }
            });
        });
    }
</script>
@endpush
