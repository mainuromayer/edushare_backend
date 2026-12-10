@extends('backend.app')

@section('title', 'CMS — How It Works')

@push('style')
    <link rel="stylesheet" href="{{ asset('backend/assets/datatable/css/datatables.min.css') }}">
@endpush

@section('content')
<div class="app-content content">
    {{-- Section Header Card --}}
    <div class="card mb-3">
        <div class="card-header">
            <h5 class="mb-0">How It Works Header</h5>
            <small class="text-muted">Manage the heading above the feature cards on the landing page.</small>
        </div>
        <div class="card-body">
            <form id="howItWorksHeaderForm" method="POST" action="{{ route('cms.how-it-works.header') }}">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label" for="hiw_title">Section Title</label>
                        <input type="text" id="hiw_title" name="title" class="form-control" maxlength="180" required
                               placeholder="Enter section title"
                               value="{{ old('title', $header['title'] ?? '') }}">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="hiw_subtitle">Section Subtitle</label>
                        <input type="text" id="hiw_subtitle" name="subtitle" class="form-control" maxlength="400" required
                               placeholder="Enter section subtitle"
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

    {{-- Feature Cards DataTable --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0">Feature Cards</h5>
                <small class="text-muted">Manage the highlight cards displayed under How It Works.</small>
            </div>
            <div class="d-flex gap-2 align-items-center">
                <button type="button" class="btn btn-sm btn-danger bulk-delete-btn d-none" onclick="executeBulkDelete(this, '{{ route('cms.features.bulk-delete') }}', dTable)">
                    <i class="fa-solid fa-trash me-1"></i> Bulk Delete
                </button>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addFeatureModal" title="Add Feature">
                    <i class="fa-solid fa-plus"></i> Add Card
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
                            <th>Title</th>
                            <th>Description</th>
                            <th>Theme</th>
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

{{-- Add Feature Modal --}}
<div class="modal fade" id="addFeatureModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Feature Card</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addFeatureForm">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Card Title</label>
                        <input type="text" name="title" class="form-control" maxlength="150" required placeholder="Enter feature card title">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea id="addFeatureDescription" name="description" class="form-control" rows="3" required placeholder="Enter feature description"></textarea>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-5">
                            <label class="form-label">Icon</label>
                            <select name="icon" class="form-select" required>
                                <option value="book-open">Book Open</option>
                                <option value="layers">Layers</option>
                                <option value="users">Users</option>
                                <option value="shield">Shield</option>
                                <option value="sparkles">Sparkles</option>
                                <option value="graduation-cap">Graduation Cap</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Color Theme</label>
                            <select name="color" class="form-select" required>
                                <option value="blue">Blue</option>
                                <option value="indigo">Indigo</option>
                                <option value="emerald">Emerald</option>
                                <option value="amber">Amber</option>
                                <option value="violet">Violet</option>
                                <option value="rose">Rose</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Order</label>
                            <input type="number" name="sort_order" class="form-control" min="0" value="0" placeholder="Enter display order">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Card</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit Feature Modal --}}
<div class="modal fade" id="editFeatureModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Feature Card</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editFeatureForm">
                @csrf
                <input type="hidden" name="_method" value="PUT">
                <input type="hidden" id="editFeatureId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Card Title</label>
                        <input type="text" id="editFeatureTitle" name="title" class="form-control" maxlength="150" required placeholder="Enter feature card title">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea id="editFeatureDescription" name="description" class="form-control" rows="3" required placeholder="Enter feature description"></textarea>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-5">
                            <label class="form-label">Icon</label>
                            <select id="editFeatureIcon" name="icon" class="form-select" required>
                                <option value="book-open">Book Open</option>
                                <option value="layers">Layers</option>
                                <option value="users">Users</option>
                                <option value="shield">Shield</option>
                                <option value="sparkles">Sparkles</option>
                                <option value="graduation-cap">Graduation Cap</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Color Theme</label>
                            <select id="editFeatureColor" name="color" class="form-select" required>
                                <option value="blue">Blue</option>
                                <option value="indigo">Indigo</option>
                                <option value="emerald">Emerald</option>
                                <option value="amber">Amber</option>
                                <option value="violet">Violet</option>
                                <option value="rose">Rose</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Order</label>
                            <input type="number" id="editFeatureSortOrder" name="sort_order" class="form-control" min="0" value="0" placeholder="Enter display order">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Card</button>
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
    const featureUpdateTemplate = @json(route('cms.features.update', ['id' => '__ID__']));
    const featureToggleTemplate = @json(route('cms.features.toggle', ['id' => '__ID__']));
    const featureDestroyTemplate = @json(route('cms.features.destroy', ['id' => '__ID__']));
    let dTable;

    $(function () {
        dTable = $('#data-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('cms.how-it-works') }}",
            columns: [
                { data: 'checkbox', name: 'checkbox', orderable: false, searchable: false },
                { data: 'title', name: 'title' },
                { data: 'description', name: 'description' },
                { data: 'badge_color', name: 'color' },
                { data: 'sort_order', name: 'sort_order' },
                { data: 'status_switch', name: 'is_active', orderable: false, searchable: false },
                { data: 'action', name: 'action', orderable: false, searchable: false }
            ]
        });

        $('#howItWorksHeaderForm').on('submit', function (e) {
            e.preventDefault();
            $.ajax({
                url: $(this).attr('action'),
                method: 'POST',
                data: $(this).serialize(),
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                success: function (res) {
                    Toast.fire({ icon: 'success', title: res.message || 'Section header updated.' });
                },
                error: function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Failed to update header.' });
                }
            });
        });

        $('#addFeatureForm').on('submit', function (e) {
            e.preventDefault();
            $.ajax({
                url: "{{ route('cms.features.store') }}",
                method: 'POST',
                data: $(this).serialize(),
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                success: function (res) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('addFeatureModal')).hide();
                    $('#addFeatureForm')[0].reset();
                    setSummernoteValue('#addFeatureDescription', '');
                    dTable.ajax.reload(null, false);
                    Toast.fire({ icon: 'success', title: res.message || 'Feature card added.' });
                },
                error: function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Failed to add feature card.' });
                }
            });
        });

        $('#editFeatureForm').on('submit', function (e) {
            e.preventDefault();
            const id = $('#editFeatureId').val();
            $.ajax({
                url: featureUpdateTemplate.replace('__ID__', id),
                method: 'POST',
                data: $(this).serialize(),
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                success: function (res) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('editFeatureModal')).hide();
                    dTable.ajax.reload(null, false);
                    Toast.fire({ icon: 'success', title: res.message || 'Feature card updated.' });
                },
                error: function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Failed to update feature card.' });
                }
            });
        });
    });

    function openEditFeatureModal(btn) {
        const data = JSON.parse($(btn).attr('data-feature'));
        $('#editFeatureId').val(data.id);
        $('#editFeatureTitle').val(data.title || '');
        setSummernoteValue('#editFeatureDescription', data.description || '');
        setSelect2Value('#editFeatureIcon', data.icon || 'book-open');
        setSelect2Value('#editFeatureColor', data.color || 'blue');
        $('#editFeatureSortOrder').val(data.sort_order ?? 0);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('editFeatureModal')).show();
    }

    function toggleFeatureStatus(id) {
        $.post(featureToggleTemplate.replace('__ID__', id), { _token: '{{ csrf_token() }}' })
            .done(function (res) {
                Toast.fire({ icon: 'success', title: res.message || 'Feature status updated.' });
            })
            .fail(function () {
                dTable.ajax.reload(null, false);
                Toast.fire({ icon: 'error', title: 'Could not toggle status.' });
            });
    }

    function deleteFeature(id) {
        Swal.fire({
            title: 'Delete feature card?',
            text: 'This card will be permanently removed from the landing page.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, delete'
        }).then((result) => {
            if (!result.isConfirmed) return;
            $.ajax({
                url: featureDestroyTemplate.replace('__ID__', id),
                method: 'DELETE',
                data: { _token: '{{ csrf_token() }}' },
                success: function (res) {
                    dTable.ajax.reload(null, false);
                    Toast.fire({ icon: 'success', title: res.message || 'Feature card deleted.' });
                },
                error: function () {
                    Toast.fire({ icon: 'error', title: 'Failed to delete feature card.' });
                }
            });
        });
    }
</script>
@endpush
