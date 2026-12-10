@extends('backend.app')

@section('title', 'Departments & Courses')

@push('style')
    <link rel="stylesheet" href="{{ asset('backend/assets/datatable/css/datatables.min.css') }}">
@endpush

@section('content')
<div class="app-content content">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <ul class="nav nav-tabs card-header-tabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="courses-tab" data-bs-toggle="tab" href="#coursesPane" role="tab">Courses</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="depts-tab" data-bs-toggle="tab" href="#deptsPane" role="tab">Departments</a>
                </li>
            </ul>
            <div class="d-flex gap-1 align-items-center">
                <button type="button" class="btn btn-sm btn-danger bulk-delete-btn d-none" onclick="bulkDeleteCatalog(this)">
                    <i class="fa-solid fa-trash me-1"></i> Bulk Delete
                </button>
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addDeptModal" title="Add Department">
                    <i class="fa-solid fa-plus"></i> Dept
                </button>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addCourseModal" title="Add Course">
                    <i class="fa-solid fa-plus"></i> Course
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="tab-content pt-2">
                <!-- Courses DataTable -->
                <div class="tab-pane fade show active" id="coursesPane" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover w-100" id="courses-table">
                            <thead>
                                <tr>
                                    <th width="42">
                                        <div class="form-check mb-0">
                                            <input type="checkbox" class="form-check-input bulk-select-all">
                                        </div>
                                    </th>
                                    <th>Code</th>
                                    <th>Course Title</th>
                                    <th>Dept</th>
                                    <th>Semester</th>
                                    <th>Credits</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>

                <!-- Departments DataTable -->
                <div class="tab-pane fade" id="deptsPane" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover w-100" id="depts-table">
                            <thead>
                                <tr>
                                    <th width="42">
                                        <div class="form-check mb-0">
                                            <input type="checkbox" class="form-check-input bulk-select-all">
                                        </div>
                                    </th>
                                    <th>Code</th>
                                    <th>Department Name</th>
                                    <th>Courses</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Department Modal -->
<div class="modal fade" id="addDeptModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="addDeptForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Add Department</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">Department Name</label>
                        <input type="text" name="name" class="form-control" placeholder="Enter department name" required>
                    </div>
                    <div>
                        <label class="form-label">Code</label>
                        <input type="text" name="code" class="form-control text-uppercase" placeholder="Enter department code" required>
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

<!-- Edit Department Modal -->
<div class="modal fade" id="editDeptModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="editDeptForm">
                @csrf
                @method('PUT')
                <input type="hidden" id="editDeptId">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Department</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">Department Name</label>
                        <input type="text" name="name" id="editDeptName" class="form-control" placeholder="Enter department name" required>
                    </div>
                    <div>
                        <label class="form-label">Code</label>
                        <input type="text" name="code" id="editDeptCode" class="form-control text-uppercase" placeholder="Enter department code" required>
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

<!-- Add Course Modal -->
<div class="modal fade" id="addCourseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="addCourseForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Add Course</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">Course Code</label>
                        <input type="text" name="code" class="form-control text-uppercase" placeholder="Enter course code" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Course Title</label>
                        <input type="text" name="name" class="form-control" placeholder="Enter course title" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Department</label>
                        <select name="department_id" class="form-select" required>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->code }} — {{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <label class="form-label">Semester</label>
                            <input type="text" name="semester" class="form-control" value="3rd Semester" placeholder="Enter semester name" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Credits</label>
                            <input type="number" step="0.5" name="credits" class="form-control" value="3.0" placeholder="Enter credit hours" required>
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

<!-- Edit Course Modal -->
<div class="modal fade" id="editCourseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="editCourseForm">
                @csrf
                @method('PUT')
                <input type="hidden" id="editCourseId">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Course</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">Course Code</label>
                        <input type="text" name="code" id="editCourseCode" class="form-control text-uppercase" placeholder="Enter course code" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Course Title</label>
                        <input type="text" name="name" id="editCourseName" class="form-control" placeholder="Enter course title" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Department</label>
                        <select name="department_id" id="editCourseDeptId" class="form-select" required>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->code }} — {{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <label class="form-label">Semester</label>
                            <input type="text" name="semester" id="editCourseSemester" class="form-control" placeholder="Enter semester name" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Credits</label>
                            <input type="number" step="0.5" name="credits" id="editCourseCredits" class="form-control" placeholder="Enter credit hours" required>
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
    let coursesTable, deptsTable;
    $(document).ready(function () {
        coursesTable = $('#courses-table').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            order: [],
            ajax: "{{ route('governance.catalog') }}?type=courses",
            columns: [
                { data: 'checkbox', orderable: false, searchable: false },
                { data: 'code', name: 'code' },
                { data: 'name', name: 'name' },
                { data: 'department_code', orderable: false, searchable: false },
                { data: 'semester', name: 'semester' },
                { data: 'credits', name: 'credits' },
                { data: 'action', orderable: false, searchable: false }
            ]
        });

        deptsTable = $('#depts-table').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            order: [],
            ajax: "{{ route('governance.catalog') }}?type=departments",
            columns: [
                { data: 'checkbox', orderable: false, searchable: false },
                { data: 'code', name: 'code' },
                { data: 'name', name: 'name' },
                { data: 'courses_count', searchable: false },
                { data: 'action', orderable: false, searchable: false }
            ]
        });

        $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function () {
            coursesTable.columns.adjust();
            deptsTable.columns.adjust();
        });

        $('#addDeptForm').on('submit', function (e) {
            e.preventDefault();
            $.post("{{ route('governance.departments.store') }}", $(this).serialize())
                .done(function (r) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('addDeptModal')).hide();
                    $('#addDeptForm')[0].reset();
                    Toast.fire({ icon: 'success', title: r.message });
                    deptsTable.ajax.reload(null, false);
                })
                .fail(function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Error' });
                });
        });

        $('#editDeptForm').on('submit', function (e) {
            e.preventDefault();
            const id = $('#editDeptId').val();
            $.post("{{ url('/admin/governance/departments') }}/" + id, $(this).serialize())
                .done(function (r) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('editDeptModal')).hide();
                    Toast.fire({ icon: 'success', title: r.message });
                    deptsTable.ajax.reload(null, false);
                })
                .fail(function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Error' });
                });
        });

        $('#addCourseForm').on('submit', function (e) {
            e.preventDefault();
            $.post("{{ route('governance.courses.store') }}", $(this).serialize())
                .done(function (r) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('addCourseModal')).hide();
                    $('#addCourseForm')[0].reset();
                    Toast.fire({ icon: 'success', title: r.message });
                    coursesTable.ajax.reload(null, false);
                })
                .fail(function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Error' });
                });
        });

        $('#editCourseForm').on('submit', function (e) {
            e.preventDefault();
            const id = $('#editCourseId').val();
            $.post("{{ url('/admin/governance/courses') }}/" + id, $(this).serialize())
                .done(function (r) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('editCourseModal')).hide();
                    Toast.fire({ icon: 'success', title: r.message });
                    coursesTable.ajax.reload(null, false);
                })
                .fail(function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Error' });
                });
        });
    });

    function bulkDeleteCatalog(btn) {
        const isDepts = $('#deptsPane').hasClass('active');
        const url = isDepts ? "{{ route('governance.departments.bulk-delete') }}" : "{{ route('governance.courses.bulk-delete') }}";
        const tbl = isDepts ? deptsTable : coursesTable;
        executeBulkDelete(btn, url, tbl);
    }

    function openEditDeptModal(btn) {
        const d = JSON.parse(btn.getAttribute('data-dept'));
        $('#editDeptId').val(d.id);
        $('#editDeptName').val(d.name);
        $('#editDeptCode').val(d.code);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('editDeptModal')).show();
    }

    function deleteDepartment(id) {
        Swal.fire({
            title: 'Delete department?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Delete'
        }).then((res) => {
            if (!res.isConfirmed) return;
            $.ajax({
                url: "{{ url('/admin/governance/departments') }}/" + id,
                type: 'DELETE',
                data: { _token: $('meta[name="csrf-token"]').attr('content') },
                success: function (r) {
                    Toast.fire({ icon: 'success', title: r.message });
                    deptsTable.ajax.reload(null, false);
                    coursesTable.ajax.reload(null, false);
                }
            });
        });
    }

    function openEditCourseModal(btn) {
        const c = JSON.parse(btn.getAttribute('data-course'));
        $('#editCourseId').val(c.id);
        $('#editCourseCode').val(c.code);
        $('#editCourseName').val(c.name);
        setSelect2Value('#editCourseDeptId', c.department_id);
        $('#editCourseSemester').val(c.semester);
        $('#editCourseCredits').val(c.credits);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('editCourseModal')).show();
    }

    function deleteCourse(id) {
        Swal.fire({
            title: 'Delete course?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Delete'
        }).then((res) => {
            if (!res.isConfirmed) return;
            $.ajax({
                url: "{{ url('/admin/governance/courses') }}/" + id,
                type: 'DELETE',
                data: { _token: $('meta[name="csrf-token"]').attr('content') },
                success: function (r) {
                    Toast.fire({ icon: 'success', title: r.message });
                    coursesTable.ajax.reload(null, false);
                }
            });
        });
    }
</script>
@endpush
@endsection
