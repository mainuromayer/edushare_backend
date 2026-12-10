@extends('backend.app')

@section('title', 'Manage All Content')

@push('style')
    <link rel="stylesheet" href="{{ asset('backend/assets/datatable/css/datatables.min.css') }}">
@endpush

@section('content')
<div class="app-content content">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3 class="card-title mb-0">Academic Content</h3>
            <div class="d-flex gap-2 align-items-center">
                <select id="deptFilter" class="form-select form-select-sm" style="width: 170px;">
                    <option value="all">All Departments</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}">{{ $dept->code }} — {{ $dept->name }}</option>
                    @endforeach
                </select>
                <select id="visFilter" class="form-select form-select-sm" style="width: 140px;">
                    <option value="all">All Visibility</option>
                    <option value="public">Public</option>
                    <option value="restricted">Restricted</option>
                </select>
                <button type="button" class="btn btn-sm btn-danger bulk-delete-btn d-none" onclick="executeBulkDelete(this, '{{ route('governance.resources.bulk-delete') }}', dTable)">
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
                            <th>Title</th>
                            <th>Course</th>
                            <th>Author</th>
                            <th>Visibility</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Resource Details Modal -->
<div class="modal fade" id="resourceDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-bottom bg-light bg-opacity-50 px-4 py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary bg-opacity-10 text-primary p-2 rounded-2">
                        <i class="fa-solid fa-book-open"></i>
                    </span>
                    <h5 class="modal-title fw-bold mb-0" id="resDetailTitle">Resource Details</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="resDetailBody"></div>
            <div class="modal-footer border-top bg-light bg-opacity-50 px-4 py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Resource Modal -->
<div class="modal fade" id="editResourceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="editResourceForm">
                @csrf
                @method('PUT')
                <input type="hidden" id="editResId">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Resource</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" id="editResTitle" class="form-control" placeholder="Enter resource title" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Course Code</label>
                        <input type="text" name="course_code" id="editResCourseCode" class="form-control" placeholder="Enter course code" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Topic</label>
                        <input type="text" name="topic" id="editResTopic" class="form-control" placeholder="Enter resource topic" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="editResDesc" rows="3" class="form-control" placeholder="Enter resource description"></textarea>
                    </div>
                    <div>
                        <label class="form-label">Visibility</label>
                        <select name="visibility" id="editResVisibility" class="form-select">
                            <option value="public">Public</option>
                            <option value="restricted">Restricted</option>
                        </select>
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
                url: "{{ route('governance.resources') }}",
                data: function (d) {
                    d.department_id = $('#deptFilter').val();
                    d.visibility = $('#visFilter').val();
                }
            },
            columns: [
                { data: 'checkbox', orderable: false, searchable: false },
                { data: 'title', name: 'title' },
                { data: 'course_badge', name: 'course_code' },
                { data: 'author_name', orderable: false, searchable: false },
                { data: 'visibility_toggle', orderable: false, searchable: false },
                { data: 'action', orderable: false, searchable: false }
            ]
        });

        $('#deptFilter, #visFilter').on('change', function () {
            dTable.ajax.reload();
        });

        $('#editResourceForm').on('submit', function (e) {
            e.preventDefault();
            const id = $('#editResId').val();
            $.ajax({
                url: "{{ url('/admin/governance/resources') }}/" + id,
                type: 'POST',
                data: $(this).serialize(),
                success: function (r) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('editResourceModal')).hide();
                    Toast.fire({ icon: 'success', title: r.message });
                    dTable.ajax.reload(null, false);
                },
                error: function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Error' });
                }
            });
        });
    });

    function showResourceDetails(btn) {
        const data = JSON.parse(btn.getAttribute('data-details'));
        document.getElementById('resDetailTitle').textContent = data.title || 'Resource Details';
        const body = document.getElementById('resDetailBody');
        body.innerHTML = '';

        // Header summary card
        const headerCard = document.createElement('div');
        headerCard.className = 'p-3 mb-3 rounded-3 border bg-light bg-opacity-50 d-flex justify-content-between align-items-start flex-wrap gap-2';

        const headerLeft = document.createElement('div');
        const courseEl = document.createElement('div');
        courseEl.className = 'text-primary fw-bold small mb-1';
        courseEl.textContent = data.course || '';
        const titleEl = document.createElement('h5');
        titleEl.className = 'fw-bold text-dark mb-1';
        titleEl.textContent = data.title || 'Untitled Resource';
        const facultyEl = document.createElement('div');
        facultyEl.className = 'text-muted small';
        facultyEl.textContent = 'Uploaded by ' + (data.faculty || 'Unknown') + (data.department ? ' • ' + data.department : '');

        headerLeft.appendChild(courseEl);
        headerLeft.appendChild(titleEl);
        headerLeft.appendChild(facultyEl);
        headerCard.appendChild(headerLeft);

        if (data.type) {
            const typeBadge = document.createElement('span');
            typeBadge.className = 'badge bg-primary px-3 py-2 rounded-pill';
            typeBadge.textContent = data.type;
            headerCard.appendChild(typeBadge);
        }
        body.appendChild(headerCard);

        // Clean metadata cards
        const metaFields = [
            ['Topic', data.topic],
            ['File Info', data.file],
            ['Engagement', data.stats],
        ].filter(([, v]) => v);

        if (metaFields.length > 0) {
            const grid = document.createElement('div');
            grid.className = 'row g-2 mb-3';
            metaFields.forEach(([label, val]) => {
                const col = document.createElement('div');
                col.className = 'col-md-4';
                const card = document.createElement('div');
                card.className = 'p-3 rounded-3 border bg-white h-100';
                const lbl = document.createElement('div');
                lbl.className = 'text-muted text-uppercase fw-semibold mb-1';
                lbl.style.cssText = 'font-size: 11px; letter-spacing: 0.04em;';
                lbl.textContent = label;
                const valEl = document.createElement('div');
                valEl.className = 'fw-semibold text-dark';
                valEl.textContent = val;
                card.appendChild(lbl);
                card.appendChild(valEl);
                col.appendChild(card);
                grid.appendChild(col);
            });
            body.appendChild(grid);
        }

        // Description section
        if (data.description) {
            const descBox = document.createElement('div');
            descBox.className = 'p-3 rounded-3 border bg-white mb-3';
            const lbl = document.createElement('div');
            lbl.className = 'text-muted text-uppercase fw-semibold mb-2';
            lbl.style.cssText = 'font-size: 11px; letter-spacing: 0.04em;';
            lbl.textContent = 'Description';
            const txt = document.createElement('div');
            txt.style.cssText = 'white-space: pre-wrap; line-height: 1.65;';
            txt.textContent = data.description;
            descBox.appendChild(lbl);
            descBox.appendChild(txt);
            body.appendChild(descBox);
        }

        // Content Preview section
        if (data.preview) {
            const prevBox = document.createElement('div');
            prevBox.className = 'p-3 rounded-3 border bg-light bg-opacity-50';
            const lbl = document.createElement('div');
            lbl.className = 'text-muted text-uppercase fw-semibold mb-2';
            lbl.style.cssText = 'font-size: 11px; letter-spacing: 0.04em;';
            lbl.textContent = 'Preview Content';
            const txt = document.createElement('div');
            txt.className = 'text-body';
            txt.style.cssText = 'white-space: pre-wrap; line-height: 1.65;';
            txt.textContent = data.preview;
            prevBox.appendChild(lbl);
            prevBox.appendChild(txt);
            body.appendChild(prevBox);
        }

        bootstrap.Modal.getOrCreateInstance(document.getElementById('resourceDetailsModal')).show();
    }

    function toggleResourceVisibility(id) {
        $.ajax({
            url: "{{ url('/admin/governance/resources') }}/" + id + "/toggle-visibility",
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
    }

    function openEditResourceModal(btn) {
        const r = JSON.parse(btn.getAttribute('data-resource'));
        $('#editResId').val(r.id);
        $('#editResTitle').val(r.title || '');
        $('#editResCourseCode').val(r.course_code || '');
        $('#editResTopic').val(r.topic || '');
        setSummernoteValue('#editResDesc', r.description || '');
        setSelect2Value('#editResVisibility', r.visibility || 'public');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('editResourceModal')).show();
    }

    function takedownResource(id) {
        Swal.fire({
            title: 'Take down resource?',
            input: 'text',
            inputLabel: 'Reason',
            inputValue: 'Administrative compliance / copyright review',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Take Down'
        }).then((res) => {
            if (!res.isConfirmed) return;
            $.ajax({
                url: "{{ url('/admin/governance/resources') }}/" + id,
                type: 'DELETE',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    reason: res.value || 'Administrative takedown'
                },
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
