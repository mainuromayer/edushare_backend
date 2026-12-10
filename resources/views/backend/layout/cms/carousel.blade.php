@extends('backend.app')

@section('title', 'CMS — Carousel Slides')

@push('style')
    <link rel="stylesheet" href="{{ asset('backend/assets/datatable/css/datatables.min.css') }}">
@endpush

@section('content')
<div class="app-content content">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0">Carousel Slides</h5>
                <small class="text-muted">Manage the featured slides shown in the landing page showcase carousel.</small>
            </div>
            <div class="d-flex gap-2 align-items-center">
                <button type="button" class="btn btn-sm btn-danger bulk-delete-btn d-none" onclick="executeBulkDelete(this, '{{ route('cms.carousel.bulk-delete') }}', dTable)">
                    <i class="fa-solid fa-trash me-1"></i> Bulk Delete
                </button>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addSlideModal" title="Add Slide">
                    <i class="fa-solid fa-plus"></i> Add Slide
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
                            <th>Preview</th>
                            <th>Badge</th>
                            <th>Title</th>
                            <th>Order</th>
                            <th>Visible</th>
                            <th width="140">Actions</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Add Slide Modal --}}
<div class="modal fade" id="addSlideModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Carousel Slide</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addSlideForm" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Badge Label</label>
                            <input type="text" name="badge" class="form-control" maxlength="100" required placeholder="Enter badge label">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Sort Order</label>
                            <input type="number" name="sort_order" class="form-control" min="0" value="0" placeholder="Enter display order">
                        </div>
                    </div>
                    <div class="mt-3 mb-3">
                        <label class="form-label">Slide Title</label>
                        <input type="text" name="title" class="form-control" maxlength="200" required placeholder="Enter slide title">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subtitle</label>
                        <textarea id="addSlideSubtitle" name="subtitle" class="form-control" rows="2" placeholder="Enter slide subtitle"></textarea>
                    </div>
                    <div>
                        <label class="form-label">Slide Image</label>
                        <input type="file" id="addSlideImage" name="image" class="form-control dropify" data-height="180" data-allowed-file-extensions="jpg jpeg png webp" accept="image/jpeg,image/png,image/webp" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Slide</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit Slide Modal --}}
<div class="modal fade" id="editSlideModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Carousel Slide</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editSlideForm" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" value="PUT">
                <input type="hidden" id="editSlideId">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Badge Label</label>
                            <input type="text" id="editBadge" name="badge" class="form-control" maxlength="100" required placeholder="Enter badge label">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Sort Order</label>
                            <input type="number" id="editSortOrder" name="sort_order" class="form-control" min="0" value="0" placeholder="Enter display order">
                        </div>
                    </div>
                    <div class="mt-3 mb-3">
                        <label class="form-label">Slide Title</label>
                        <input type="text" id="editTitle" name="title" class="form-control" maxlength="200" required placeholder="Enter slide title">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subtitle</label>
                        <textarea id="editSubtitle" name="subtitle" class="form-control" rows="2" placeholder="Enter slide subtitle"></textarea>
                    </div>
                    <div>
                        <label class="form-label">Slide Image (Drop to replace)</label>
                        <input type="file" id="editSlideImage" name="image" class="form-control dropify" data-height="180" data-allowed-file-extensions="jpg jpeg png webp" accept="image/jpeg,image/png,image/webp">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Slide</button>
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
    const carouselUpdateTemplate = @json(route('cms.carousel.update', ['id' => '__ID__']));
    const carouselToggleTemplate = @json(route('cms.carousel.toggle', ['id' => '__ID__']));
    const carouselDestroyTemplate = @json(route('cms.carousel.destroy', ['id' => '__ID__']));
    let dTable;

    $(function () {
        dTable = $('#data-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('cms.carousel') }}",
            columns: [
                { data: 'checkbox', name: 'checkbox', orderable: false, searchable: false },
                { data: 'preview_img', name: 'preview_img', orderable: false, searchable: false },
                { data: 'badge', name: 'badge' },
                { data: 'title', name: 'title' },
                { data: 'sort_order', name: 'sort_order' },
                { data: 'status_switch', name: 'is_active', orderable: false, searchable: false },
                { data: 'action', name: 'action', orderable: false, searchable: false }
            ]
        });

        $('#addSlideForm').on('submit', function (e) {
            e.preventDefault();
            const formData = new FormData(this);
            $.ajax({
                url: "{{ route('cms.carousel.store') }}",
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function (res) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('addSlideModal')).hide();
                    $('#addSlideForm')[0].reset();
                    setSummernoteValue('#addSlideSubtitle', '');
                    resetDropifyInput('#addSlideImage', '');
                    dTable.ajax.reload(null, false);
                    Toast.fire({ icon: 'success', title: res.message || 'Slide added.' });
                },
                error: function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Failed to add slide.' });
                }
            });
        });

        $('#editSlideForm').on('submit', function (e) {
            e.preventDefault();
            const id = $('#editSlideId').val();
            const formData = new FormData(this);
            $.ajax({
                url: carouselUpdateTemplate.replace('__ID__', id),
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function (res) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('editSlideModal')).hide();
                    dTable.ajax.reload(null, false);
                    Toast.fire({ icon: 'success', title: res.message || 'Slide updated.' });
                },
                error: function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Failed to update slide.' });
                }
            });
        });
    });

    function openEditSlideModal(btn) {
        const data = JSON.parse($(btn).attr('data-slide'));
        $('#editSlideId').val(data.id);
        $('#editBadge').val(data.badge || '');
        $('#editTitle').val(data.title || '');
        setSummernoteValue('#editSubtitle', data.subtitle || '');
        $('#editSortOrder').val(data.sort_order ?? 0);
        resetDropifyInput('#editSlideImage', data.image_url || '');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('editSlideModal')).show();
    }

    function toggleSlideStatus(id) {
        $.post(carouselToggleTemplate.replace('__ID__', id), { _token: '{{ csrf_token() }}' })
            .done(function (res) {
                Toast.fire({ icon: 'success', title: res.message || 'Slide visibility updated.' });
            })
            .fail(function () {
                dTable.ajax.reload(null, false);
                Toast.fire({ icon: 'error', title: 'Could not toggle status.' });
            });
    }

    function deleteSlide(id) {
        Swal.fire({
            title: 'Delete slide?',
            text: 'This carousel slide will be permanently removed.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, delete'
        }).then((result) => {
            if (!result.isConfirmed) return;
            $.ajax({
                url: carouselDestroyTemplate.replace('__ID__', id),
                method: 'DELETE',
                data: { _token: '{{ csrf_token() }}' },
                success: function (res) {
                    dTable.ajax.reload(null, false);
                    Toast.fire({ icon: 'success', title: res.message || 'Slide deleted.' });
                },
                error: function () {
                    Toast.fire({ icon: 'error', title: 'Failed to delete slide.' });
                }
            });
        });
    }
</script>
@endpush
