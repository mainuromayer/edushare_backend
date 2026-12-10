<?php

namespace App\Http\Controllers\Web\backend;

use App\Http\Controllers\Controller;
use App\Models\AcademicResource;
use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Course;
use App\Models\Department;
use App\Models\ResourceReport;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Yajra\DataTables\Facades\DataTables;

class GovernanceController extends Controller
{
    private function respondSuccess(Request $request, string $message)
    {
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }
        return redirect()->back()->with('success', $message);
    }

    private function respondError(Request $request, string $message, int $code = 422)
    {
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $message], $code);
        }
        return redirect()->back()->with('error', $message);
    }

    /* =========================================================================
     * 1. FACULTY ACCOUNT VERIFICATION QUEUE
     * ========================================================================= */
    public function facultyVerification(Request $request)
    {
        if ($request->ajax()) {
            $statusFilter = $request->query('status', 'all');
            $query = User::with('department')->where('user_type', 'faculty');

            if ($statusFilter === 'pending') {
                $query->where('is_verified', false);
            } elseif ($statusFilter === 'verified') {
                $query->where('is_verified', true);
            }

            $query->orderBy('is_verified', 'asc')->latest();

            return DataTables::of($query)
                ->addColumn('checkbox', fn ($u) => '<div class="form-check mb-0"><input class="form-check-input bulk-row-cb" type="checkbox" value="' . $u->id . '"></div>')
                ->addColumn('department_name', fn ($u) => $u->department?->code ?? 'N/A')
                ->addColumn('verification_badge', function ($u) {
                    return $u->is_verified
                        ? '<span class="badge bg-success">Verified</span>'
                        : '<span class="badge bg-warning text-dark">Pending</span>';
                })
                ->addColumn('action', function ($u) {
                    $detail = htmlspecialchars(json_encode([
                        'name' => $u->name,
                        'email' => $u->email,
                        'designation' => $u->designation ?? 'Instructor',
                        'department' => $u->department?->name ?? 'Unassigned',
                        'bio' => $u->bio ?? 'No bio provided.',
                        'status' => $u->is_verified ? 'Verified' : 'Pending Verification',
                        'joined' => $u->created_at?->format('Y-m-d') ?? '-',
                    ]), ENT_QUOTES, 'UTF-8');

                    $btns = '<button type="button" class="btn btn-sm btn-primary me-1" title="Details" onclick="showDetailsModal(this)" data-details="' . $detail . '"><i class="fa-solid fa-eye"></i></button>';

                    if (!$u->is_verified) {
                        $btns .= '<button type="button" class="btn btn-sm btn-success me-1" title="Approve Faculty" onclick="approveFaculty(' . $u->id . ')"><i class="fa-solid fa-check"></i></button>';
                        $btns .= '<button type="button" class="btn btn-sm btn-danger" title="Reject" onclick="rejectFaculty(' . $u->id . ')"><i class="fa-solid fa-xmark"></i></button>';
                    }

                    return $btns;
                })
                ->rawColumns(['checkbox', 'verification_badge', 'action'])
                ->make(true);
        }

        return view('backend.layout.governance.verification');
    }

    public function approveFaculty(Request $request, $id)
    {
        $faculty = User::findOrFail($id);
        $faculty->update(['is_verified' => true, 'status' => 'active']);

        AppNotification::create([
            'user_id' => $faculty->id,
            'title' => 'Faculty Account Verified',
            'message' => 'Congratulations! Your faculty credentials have been verified by System Administration.',
            'type' => 'faculty_verified',
        ]);

        ActivityLog::record('FACULTY_VERIFIED', "Admin verified faculty account for {$faculty->name}");

        return $this->respondSuccess($request, "Approved faculty account for {$faculty->name}.");
    }

    public function rejectFaculty(Request $request, $id)
    {
        $faculty = User::findOrFail($id);
        if ($faculty->id === Auth::id()) {
            return $this->respondError($request, 'Cannot delete your own account.');
        }

        $name = $faculty->name;
        $faculty->delete();

        ActivityLog::record('FACULTY_REJECTED', "Admin rejected and removed faculty registration for {$name}");

        return $this->respondSuccess($request, "Rejected registration for {$name}.");
    }

    /* =========================================================================
     * 2. USER DIRECTORY & ROLE GOVERNANCE
     * ========================================================================= */
    public function usersDirectory(Request $request)
    {
        $assignableRoles = Role::where('name', '!=', 'admin')->orderBy('name')->get();

        if ($request->ajax()) {
            $role = (string) $request->query('role', 'all');
            $query = User::with('department')->latest();

            if ($role !== 'all') {
                $query->where('user_type', $role);
            }

            return DataTables::of($query)
                ->addColumn('checkbox', function ($u) {
                    $disabled = ($u->id === Auth::id() || $u->is_admin || $u->user_type === 'admin') ? 'disabled' : '';
                    return '<div class="form-check mb-0"><input class="form-check-input bulk-row-cb" type="checkbox" value="' . $u->id . '" ' . $disabled . '></div>';
                })
                ->addColumn('role_control', function ($u) use ($assignableRoles) {
                    if ($u->is_admin || $u->user_type === 'admin' || $u->id === Auth::id()) {
                        return '<span class="badge bg-danger">Admin</span>';
                    }

                    $current = $u->getRoleNames()->first() ?? ($u->user_type ?: 'student');
                    $options = '';
                    foreach ($assignableRoles as $r) {
                        $selected = $current === $r->name ? 'selected' : '';
                        $options .= '<option value="' . e($r->name) . '" ' . $selected . '>' . e(ucfirst($r->name)) . '</option>';
                    }

                    return '<select class="form-select form-select-sm" style="width:120px;" onchange="changeUserRole(' . $u->id . ', this.value)">' . $options . '</select>';
                })
                ->addColumn('status_switch', function ($u) {
                    $isSelf = $u->id === Auth::id();
                    $checked = $u->status !== 'suspended' ? 'checked' : '';
                    $disabled = $isSelf ? 'disabled' : '';
                    return '<div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" ' . $checked . ' ' . $disabled . ' onchange="toggleUserStatus(' . $u->id . ')">
                            </div>';
                })
                ->addColumn('action', function ($u) {
                    $isSelf = $u->id === Auth::id();
                    $isTargetAdmin = $u->is_admin || $u->user_type === 'admin';
                    $roleVal = $isTargetAdmin ? 'admin' : ($u->getRoleNames()->first() ?? ($u->user_type ?: 'student'));
                    $extra = in_array($roleVal, ['faculty', 'admin'], true) ? ($u->designation ?? '') : ($u->student_id ?? '');

                    $detail = htmlspecialchars(json_encode([
                        'name' => $u->name,
                        'email' => $u->email,
                        'role' => ucfirst($roleVal),
                        'department' => $u->department?->name ?? 'Unassigned',
                        'identifier' => $extra ?: ($u->semester ?? 'N/A'),
                        'verified' => $u->is_verified ? 'Yes' : 'Pending',
                        'status' => ucfirst($u->status ?? 'active'),
                        'joined' => $u->created_at?->format('Y-m-d') ?? '-',
                    ]), ENT_QUOTES, 'UTF-8');

                    $editPayload = htmlspecialchars(json_encode([
                        'id' => $u->id,
                        'name' => $u->name,
                        'email' => $u->email,
                        'role' => $roleVal,
                        'is_admin' => $isTargetAdmin,
                        'department_id' => $u->department_id,
                        'extra' => $extra,
                    ]), ENT_QUOTES, 'UTF-8');

                    $btns = '<button type="button" class="btn btn-sm btn-primary me-1" title="Details" onclick="showDetailsModal(this)" data-details="' . $detail . '"><i class="fa-solid fa-eye"></i></button>';
                    $btns .= '<button type="button" class="btn btn-sm btn-info me-1" title="Edit" onclick="openEditUserModal(this)" data-user="' . $editPayload . '"><i class="fa-solid fa-pen"></i></button>';

                    if (!$isSelf) {
                        $btns .= '<button type="button" class="btn btn-sm btn-danger" title="Delete" onclick="deleteUserAccount(' . $u->id . ')"><i class="fa-solid fa-trash"></i></button>';
                    }

                    return $btns;
                })
                ->rawColumns(['checkbox', 'role_control', 'status_switch', 'action'])
                ->make(true);
        }

        $departments = Department::orderBy('code')->get();
        return view('backend.layout.governance.users', compact('departments', 'assignableRoles'));
    }

    public function storeGovernanceUser(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:250',
            'email' => 'required|email|max:255|unique:users,email',
            'role' => ['required', 'string', Rule::notIn(['admin']), Rule::exists('roles', 'name')],
            'department_id' => 'nullable|exists:departments,id',
            'extra' => 'nullable|string|max:255',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $role = $validated['role'];
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'user_type' => $role,
            'department_id' => $validated['department_id'] ?? null,
            'designation' => $role === 'faculty' ? ($validated['extra'] ?: 'Instructor') : null,
            'student_id' => $role === 'student' ? ($validated['extra'] ?: null) : null,
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(),
            'is_admin' => false,
            'is_verified' => true,
            'status' => 'active',
        ]);
        $user->syncRoles([$role]);

        ActivityLog::record('ADMIN_USER_CREATED', "Admin created user \"{$user->name}\" with role " . strtoupper($role));

        return $this->respondSuccess($request, "User {$user->name} created.");
    }

    public function updateUserRole(Request $request, $id)
    {
        $target = User::findOrFail($id);
        if ($target->id === Auth::id() || $target->is_admin || $target->user_type === 'admin') {
            return $this->respondError($request, 'Cannot modify an admin account role.');
        }

        $validated = $request->validate([
            'role' => ['required', 'string', Rule::notIn(['admin']), Rule::exists('roles', 'name')],
        ]);

        $newRole = $validated['role'];
        $target->update([
            'user_type' => $newRole,
            'is_admin' => false,
            'is_verified' => $newRole === 'faculty' ? true : $target->is_verified,
        ]);
        $target->syncRoles([$newRole]);

        AppNotification::create([
            'user_id' => $target->id,
            'title' => 'Institutional Role Modified',
            'message' => 'Your account role has been updated to "' . strtoupper($newRole) . '" by System Administration.',
            'type' => 'system',
        ]);

        ActivityLog::record('ADMIN_ROLE_CHANGE', "System Admin updated user \"{$target->name}\" role to " . strtoupper($newRole));

        return $this->respondSuccess($request, "Updated {$target->name}'s role to " . ucfirst($newRole) . '.');
    }

    public function toggleUserStatus(Request $request, $id)
    {
        $target = User::findOrFail($id);
        if ($target->id === Auth::id()) {
            return $this->respondError($request, 'Cannot suspend your own account.');
        }

        $nextStatus = $target->status === 'suspended' ? 'active' : 'suspended';
        $target->update(['status' => $nextStatus]);

        ActivityLog::record('ADMIN_USER_STATUS', "Admin set user \"{$target->name}\" status to " . strtoupper($nextStatus));

        return $this->respondSuccess($request, "{$target->name} is now {$nextStatus}.");
    }

    public function toggleUserVerification(Request $request, $id)
    {
        $target = User::findOrFail($id);
        $next = !$target->is_verified;
        $target->update(['is_verified' => $next]);

        ActivityLog::record('ADMIN_USER_VERIFICATION', "Admin set verification for \"{$target->name}\" to " . ($next ? 'VERIFIED' : 'PENDING'));

        return $this->respondSuccess($request, "{$target->name} verification updated.");
    }

    public function updateGovernanceUser(Request $request, $id)
    {
        $target = User::findOrFail($id);
        $isTargetAdmin = $target->is_admin || $target->user_type === 'admin';

        $rules = [
            'name' => 'required|string|max:250',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target->id)],
            'department_id' => 'nullable|exists:departments,id',
            'extra' => 'nullable|string|max:255',
        ];
        if (!$isTargetAdmin) {
            $rules['role'] = ['required', 'string', Rule::notIn(['admin']), Rule::exists('roles', 'name')];
        }

        $validated = $request->validate($rules);

        $newRole = $isTargetAdmin ? 'admin' : $validated['role'];
        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'department_id' => $validated['department_id'] ?? $target->department_id,
            'designation' => in_array($newRole, ['faculty', 'admin'], true) ? ($validated['extra'] ?: ($newRole === 'admin' ? 'Administrator' : 'Instructor')) : null,
            'student_id' => $newRole === 'student' ? ($validated['extra'] ?: $target->student_id) : null,
        ];

        if (!$isTargetAdmin && $target->id !== Auth::id()) {
            $updateData['user_type'] = $newRole;
            $updateData['is_admin'] = false;
            $target->syncRoles([$newRole]);
        }

        $target->update($updateData);

        ActivityLog::record('ADMIN_USER_UPDATED', "Admin updated profile for user \"{$target->name}\"");

        return $this->respondSuccess($request, "Profile updated for {$target->name}.");
    }

    public function deleteGovernanceUser(Request $request, $id)
    {
        $target = User::findOrFail($id);
        if ($target->id === Auth::id()) {
            return $this->respondError($request, 'Cannot delete your own account.');
        }

        $name = $target->name;
        $target->delete();

        ActivityLog::record('USER_DELETED', "Deleted user account \"{$name}\" (ID: {$id})");

        return $this->respondSuccess($request, "Removed user account {$name}.");
    }

    /* =========================================================================
     * 3. MANAGE ALL UNIVERSITY ACADEMIC RESOURCES
     * ========================================================================= */
    public function resourcesIndex(Request $request)
    {
        if ($request->ajax()) {
            $departmentId = (string) $request->query('department_id', 'all');
            $visibility = (string) $request->query('visibility', 'all');

            $query = AcademicResource::with(['faculty', 'department'])->latest();

            if ($departmentId !== 'all') {
                $query->where('department_id', $departmentId);
            }
            if ($visibility !== 'all') {
                $query->where('visibility', $visibility);
            }

            return DataTables::of($query)
                ->addColumn('checkbox', fn ($r) => '<div class="form-check mb-0"><input class="form-check-input bulk-row-cb" type="checkbox" value="' . $r->id . '"></div>')
                ->editColumn('title', fn ($r) => Str::limit($r->title, 48))
                ->addColumn('course_badge', fn ($r) => '<span class="badge bg-light-primary text-primary">' . e($r->course_code) . '</span>')
                ->addColumn('author_name', fn ($r) => e($r->faculty?->name ?? 'Unknown'))
                ->addColumn('visibility_toggle', function ($r) {
                    $isPublic = $r->visibility === 'public';
                    $cls = $isPublic ? 'btn-success' : 'btn-warning';
                    $icon = $isPublic ? 'fa-globe' : 'fa-lock';
                    $label = ucfirst($r->visibility);
                    return '<button type="button" class="btn btn-sm ' . $cls . '" title="Toggle Visibility" onclick="toggleResourceVisibility(' . $r->id . ')">
                                <i class="fa-solid ' . $icon . '"></i> ' . $label . '
                            </button>';
                })
                ->addColumn('action', function ($r) {
                    $detail = htmlspecialchars(json_encode([
                        'title' => $r->title,
                        'course' => $r->course_code . ' — ' . $r->course_name,
                        'department' => $r->department?->name ?? 'N/A',
                        'faculty' => $r->faculty?->name ?? 'Unknown',
                        'type' => strtoupper($r->resource_type),
                        'topic' => $r->topic,
                        'file' => ($r->file_name ?? 'N/A') . ' (' . ($r->file_size ?? 'N/A') . ')',
                        'stats' => $r->views_count . ' views / ' . $r->downloads_count . ' downloads',
                        'description' => trim(strip_tags($r->description ?? '')),
                        'preview' => $r->preview_content ?? '',
                    ]), ENT_QUOTES, 'UTF-8');

                    $editPayload = htmlspecialchars(json_encode([
                        'id' => $r->id,
                        'title' => $r->title,
                        'course_code' => $r->course_code,
                        'topic' => $r->topic,
                        'description' => $r->description,
                        'visibility' => $r->visibility,
                    ]), ENT_QUOTES, 'UTF-8');

                    $btns = '<button type="button" class="btn btn-sm btn-primary me-1" title="Details" onclick="showResourceDetails(this)" data-details="' . $detail . '"><i class="fa-solid fa-eye"></i></button>';
                    $btns .= '<button type="button" class="btn btn-sm btn-info me-1" title="Edit" onclick="openEditResourceModal(this)" data-resource="' . $editPayload . '"><i class="fa-solid fa-pen"></i></button>';
                    $btns .= '<button type="button" class="btn btn-sm btn-danger" title="Take Down" onclick="takedownResource(' . $r->id . ')"><i class="fa-solid fa-trash"></i></button>';

                    return $btns;
                })
                ->rawColumns(['checkbox', 'course_badge', 'visibility_toggle', 'action'])
                ->make(true);
        }

        $departments = Department::orderBy('code')->get();
        return view('backend.layout.governance.resources', compact('departments'));
    }

    public function toggleResourceVisibility(Request $request, $id)
    {
        $res = AcademicResource::findOrFail($id);
        $next = $res->visibility === 'public' ? 'restricted' : 'public';
        $res->update(['visibility' => $next]);

        AppNotification::create([
            'user_id' => $res->faculty_id,
            'title' => 'Resource Moderated by Admin',
            'message' => "Your resource \"{$res->title}\" visibility was changed to " . strtoupper($next) . ' by Administration.',
            'type' => 'system',
        ]);

        ActivityLog::record('ADMIN_RESOURCE_MODIFIED', "Admin changed \"{$res->title}\" visibility to " . strtoupper($next));

        return $this->respondSuccess($request, "Resource visibility set to {$next}.");
    }

    public function updateResource(Request $request, $id)
    {
        $res = AcademicResource::findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'course_code' => 'required|string|max:30',
            'topic' => 'required|string|max:255',
            'description' => 'nullable|string',
            'visibility' => ['required', Rule::in(['public', 'restricted'])],
        ]);

        $res->update($validated);

        AppNotification::create([
            'user_id' => $res->faculty_id,
            'title' => 'Resource Moderated by Admin',
            'message' => "Your resource \"{$res->title}\" metadata was updated by University Administration.",
            'type' => 'system',
        ]);

        ActivityLog::record('ADMIN_RESOURCE_MODIFIED', "Admin updated resource \"{$res->title}\" metadata/visibility.");

        return $this->respondSuccess($request, 'Academic resource metadata updated.');
    }

    public function destroyResource(Request $request, $id)
    {
        $res = AcademicResource::findOrFail($id);
        $reason = trim((string) $request->input('reason', 'Administrative compliance / copyright review'));
        $title = $res->title;
        $facultyId = $res->faculty_id;

        $res->delete();

        AppNotification::create([
            'user_id' => $facultyId,
            'title' => 'Resource Removed by Admin',
            'message' => "Your uploaded material \"{$title}\" was taken down by Administration. Reason: {$reason}",
            'type' => 'system',
        ]);

        ActivityLog::record('ADMIN_RESOURCE_PURGED', "Admin purged resource \"{$title}\". Reason: {$reason}");

        return $this->respondSuccess($request, "Resource \"{$title}\" has been taken down.");
    }

    /* =========================================================================
     * 4. DEPARTMENTS & ACADEMIC COURSE CATALOG
     * ========================================================================= */
    public function catalogIndex(Request $request)
    {
        if ($request->ajax()) {
            $type = $request->query('type', 'courses');

            if ($type === 'departments') {
                $query = Department::withCount('courses')->orderBy('code');

                return DataTables::of($query)
                    ->addColumn('checkbox', fn ($d) => '<div class="form-check mb-0"><input class="form-check-input bulk-row-cb" type="checkbox" value="' . $d->id . '"></div>')
                    ->editColumn('code', fn ($d) => '<span class="badge bg-primary">' . e($d->code) . '</span>')
                    ->addColumn('action', function ($d) {
                        $payload = htmlspecialchars(json_encode([
                            'id' => $d->id,
                            'name' => $d->name,
                            'code' => $d->code,
                        ]), ENT_QUOTES, 'UTF-8');

                        return '<button type="button" class="btn btn-sm btn-info me-1" title="Edit" onclick="openEditDeptModal(this)" data-dept="' . $payload . '"><i class="fa-solid fa-pen"></i></button>
                                <button type="button" class="btn btn-sm btn-danger" title="Delete" onclick="deleteDepartment(' . $d->id . ')"><i class="fa-solid fa-trash"></i></button>';
                    })
                    ->rawColumns(['checkbox', 'code', 'action'])
                    ->make(true);
            }

            $query = Course::with('department')->orderBy('code');

            return DataTables::of($query)
                ->addColumn('checkbox', fn ($c) => '<div class="form-check mb-0"><input class="form-check-input bulk-row-cb" type="checkbox" value="' . $c->id . '"></div>')
                ->editColumn('code', fn ($c) => '<span class="badge bg-light-primary text-primary">' . e($c->code) . '</span>')
                ->addColumn('department_code', fn ($c) => e($c->department?->code ?? 'N/A'))
                ->addColumn('action', function ($c) {
                    $payload = htmlspecialchars(json_encode([
                        'id' => $c->id,
                        'code' => $c->code,
                        'name' => $c->name,
                        'department_id' => $c->department_id,
                        'semester' => $c->semester,
                        'credits' => $c->credits,
                    ]), ENT_QUOTES, 'UTF-8');

                    return '<button type="button" class="btn btn-sm btn-info me-1" title="Edit" onclick="openEditCourseModal(this)" data-course="' . $payload . '"><i class="fa-solid fa-pen"></i></button>
                            <button type="button" class="btn btn-sm btn-danger" title="Delete" onclick="deleteCourse(' . $c->id . ')"><i class="fa-solid fa-trash"></i></button>';
                })
                ->rawColumns(['checkbox', 'code', 'action'])
                ->make(true);
        }

        $departments = Department::orderBy('code')->get();
        return view('backend.layout.governance.catalog', compact('departments'));
    }

    public function storeDepartment(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:20|unique:departments,code',
        ]);

        $dept = Department::create([
            'name' => $validated['name'],
            'code' => strtoupper(trim($validated['code'])),
        ]);

        ActivityLog::record('DEPT_CREATED', "Added department {$dept->name} ({$dept->code})");

        return $this->respondSuccess($request, "Department {$dept->code} added.");
    }

    public function updateDepartment(Request $request, $id)
    {
        $dept = Department::findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['required', 'string', 'max:20', Rule::unique('departments', 'code')->ignore($dept->id)],
        ]);

        $dept->update([
            'name' => $validated['name'],
            'code' => strtoupper(trim($validated['code'])),
        ]);

        ActivityLog::record('DEPT_UPDATED', "Admin updated department {$dept->code} ({$dept->name})");

        return $this->respondSuccess($request, "Department {$dept->code} updated.");
    }

    public function destroyDepartment(Request $request, $id)
    {
        $dept = Department::findOrFail($id);
        $label = "{$dept->name} ({$dept->code})";
        $dept->delete();

        ActivityLog::record('DEPT_DELETED', "Admin deleted department {$label}");

        return $this->respondSuccess($request, "Department {$label} deleted.");
    }

    public function storeCourse(Request $request)
    {
        $validated = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'code' => 'required|string|max:30',
            'name' => 'required|string|max:255',
            'semester' => 'required|string|max:50',
            'credits' => 'required|numeric|min:0.5|max:12',
        ]);

        $course = Course::create([
            'department_id' => $validated['department_id'],
            'code' => strtoupper(trim($validated['code'])),
            'name' => $validated['name'],
            'semester' => $validated['semester'],
            'credits' => $validated['credits'],
        ]);

        ActivityLog::record('COURSE_CREATED', "Added course {$course->code} - {$course->name}");

        return $this->respondSuccess($request, "Course {$course->code} added.");
    }

    public function updateCourse(Request $request, $id)
    {
        $course = Course::findOrFail($id);
        $validated = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'code' => 'required|string|max:30',
            'name' => 'required|string|max:255',
            'semester' => 'required|string|max:50',
            'credits' => 'required|numeric|min:0.5|max:12',
        ]);

        $course->update([
            'department_id' => $validated['department_id'],
            'code' => strtoupper(trim($validated['code'])),
            'name' => $validated['name'],
            'semester' => $validated['semester'],
            'credits' => $validated['credits'],
        ]);

        ActivityLog::record('COURSE_UPDATED', "Admin updated course {$course->code} - {$course->name}");

        return $this->respondSuccess($request, "Course {$course->code} updated.");
    }

    public function destroyCourse(Request $request, $id)
    {
        $course = Course::findOrFail($id);
        $label = "{$course->code} - {$course->name}";
        $course->delete();

        ActivityLog::record('COURSE_DELETED', "Admin deleted course {$label}");

        return $this->respondSuccess($request, "Course {$label} deleted.");
    }

    /* =========================================================================
     * 5. REPORTED MATERIALS & MODERATION QUEUE
     * ========================================================================= */
    public function reportsIndex(Request $request)
    {
        if ($request->ajax()) {
            $query = ResourceReport::orderByRaw("FIELD(status, 'pending', 'resolved', 'dismissed')")->latest();

            return DataTables::of($query)
                ->addColumn('checkbox', fn ($rep) => '<div class="form-check mb-0"><input class="form-check-input bulk-row-cb" type="checkbox" value="' . $rep->id . '"></div>')
                ->editColumn('resource_title', fn ($rep) => Str::limit($rep->resource_title, 42))
                ->editColumn('reason', fn ($rep) => '<span class="badge bg-danger text-uppercase">' . e($rep->reason) . '</span>')
                ->editColumn('status', function ($rep) {
                    $cls = $rep->status === 'pending' ? 'bg-warning text-dark' : ($rep->status === 'resolved' ? 'bg-success' : 'bg-secondary');
                    return '<span class="badge ' . $cls . ' text-uppercase">' . e($rep->status) . '</span>';
                })
                ->addColumn('action', function ($rep) {
                    $detail = htmlspecialchars(json_encode([
                        'resource' => $rep->resource_title,
                        'reason' => strtoupper($rep->reason),
                        'reporter' => $rep->reporter_name . ' (' . $rep->reporter_role . ')',
                        'status' => ucfirst($rep->status),
                        'description' => $rep->description,
                        'date' => $rep->created_at?->format('Y-m-d H:i') ?? '-',
                    ]), ENT_QUOTES, 'UTF-8');

                    $btns = '<button type="button" class="btn btn-sm btn-primary me-1" title="Details" onclick="showDetailsModal(this)" data-details="' . $detail . '"><i class="fa-solid fa-eye"></i></button>';

                    if ($rep->status === 'pending') {
                        $btns .= '<button type="button" class="btn btn-sm btn-danger me-1" title="Take Down Resource" onclick="resolveReport(' . $rep->id . ', \'takedown\')"><i class="fa-solid fa-ban"></i></button>';
                        $btns .= '<button type="button" class="btn btn-sm btn-success me-1" title="Mark Resolved" onclick="resolveReport(' . $rep->id . ', \'resolved\')"><i class="fa-solid fa-check"></i></button>';
                        $btns .= '<button type="button" class="btn btn-sm btn-secondary" title="Dismiss" onclick="resolveReport(' . $rep->id . ', \'dismissed\')"><i class="fa-solid fa-xmark"></i></button>';
                    }

                    return $btns;
                })
                ->rawColumns(['checkbox', 'reason', 'status', 'action'])
                ->make(true);
        }

        return view('backend.layout.governance.reports');
    }

    public function resolveReport(Request $request, $id)
    {
        $report = ResourceReport::findOrFail($id);
        $action = $request->validate([
            'action' => ['required', Rule::in(['takedown', 'resolved', 'dismissed'])],
        ])['action'];

        if ($action === 'takedown') {
            if ($report->resource) {
                $res = $report->resource;
                $reason = "Removed following report: {$report->reason} - {$report->description}";
                $facultyId = $res->faculty_id;
                $title = $res->title;
                $res->delete();

                AppNotification::create([
                    'user_id' => $facultyId,
                    'title' => 'Resource Removed by Admin',
                    'message' => "Your uploaded material \"{$title}\" was taken down by Administration. Reason: {$reason}",
                    'type' => 'system',
                ]);

                ActivityLog::record('ADMIN_RESOURCE_PURGED', "Admin purged resource \"{$title}\". Reason: {$reason}");
            }
            $report->update(['status' => 'resolved']);
            ActivityLog::record('REPORT_RESOLVED', "Took down resource & marked report #{$report->id} as resolved");

            return $this->respondSuccess($request, 'Resource taken down and report resolved.');
        }

        $report->update(['status' => $action]);
        ActivityLog::record('REPORT_RESOLVED', "Marked report #{$report->id} ({$report->resource_title}) as {$action}");

        return $this->respondSuccess($request, "Report marked as {$action}.");
    }

    /* =========================================================================
     * 6. IMMUTABLE SYSTEM ACTIVITY & SECURITY AUDIT LOGS
     * ========================================================================= */
    public function auditLogsIndex(Request $request)
    {
        if ($request->ajax()) {
            $query = ActivityLog::latest();

            return DataTables::of($query)
                ->addColumn('checkbox', fn ($log) => '<div class="form-check mb-0"><input class="form-check-input bulk-row-cb" type="checkbox" value="' . $log->id . '"></div>')
                ->editColumn('action', fn ($log) => '<span class="badge bg-light-primary text-primary">' . e($log->action) . '</span>')
                ->addColumn('actor', fn ($log) => e($log->user_name))
                ->addColumn('date', fn ($log) => $log->created_at?->format('Y-m-d H:i') ?? '-')
                ->addColumn('details_btn', function ($log) {
                    $detail = htmlspecialchars(json_encode([
                        'action' => $log->action,
                        'actor' => $log->user_name . ' (' . $log->user_role . ')',
                        'ip' => $log->ip_address ?? '-',
                        'date' => $log->created_at?->format('Y-m-d H:i:s') ?? '-',
                        'details' => $log->details,
                    ]), ENT_QUOTES, 'UTF-8');

                    return '<button type="button" class="btn btn-sm btn-primary" title="Details" onclick="showDetailsModal(this)" data-details="' . $detail . '"><i class="fa-solid fa-eye"></i></button>';
                })
                ->rawColumns(['checkbox', 'action', 'details_btn'])
                ->make(true);
        }

        return view('backend.layout.governance.audit-logs');
    }

    public function bulkRejectFaculty(Request $request)
    {
        $ids = $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer'])['ids'];
        $users = User::whereIn('id', $ids)->where('user_type', 'faculty')->where('is_admin', false)->where('id', '!=', Auth::id())->get();
        $users->each->delete();
        ActivityLog::record('FACULTY_BULK_REJECTED', 'Bulk rejected ' . $users->count() . ' faculty verification record(s)');
        return $this->respondSuccess($request, $users->count() . ' faculty record(s) removed.');
    }

    public function bulkDestroyUsers(Request $request)
    {
        $ids = $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer'])['ids'];
        $users = User::whereIn('id', $ids)->where('is_admin', false)->where('user_type', '!=', 'admin')->where('id', '!=', Auth::id())->get();
        $users->each->delete();
        ActivityLog::record('ADMIN_USER_BULK_DELETED', 'Bulk deleted ' . $users->count() . ' user(s)');
        return $this->respondSuccess($request, $users->count() . ' user(s) deleted.');
    }

    public function bulkDestroyResources(Request $request)
    {
        $ids = $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer'])['ids'];
        $resources = AcademicResource::whereIn('id', $ids)->get();
        foreach ($resources as $res) {
            AppNotification::create([
                'user_id' => $res->faculty_id,
                'title' => 'Resource Removed by Admin',
                'message' => "Your uploaded material \"{$res->title}\" was removed during bulk moderation.",
                'type' => 'system',
            ]);
            $res->delete();
        }
        ActivityLog::record('ADMIN_RESOURCE_BULK_PURGED', 'Bulk deleted ' . $resources->count() . ' academic resource(s)');
        return $this->respondSuccess($request, $resources->count() . ' resource(s) deleted.');
    }

    public function bulkDestroyDepartments(Request $request)
    {
        $ids = $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer'])['ids'];
        $count = Department::whereIn('id', $ids)->delete();
        ActivityLog::record('DEPT_BULK_DELETED', "Bulk deleted {$count} department(s)");
        return $this->respondSuccess($request, "{$count} department(s) deleted.");
    }

    public function bulkDestroyCourses(Request $request)
    {
        $ids = $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer'])['ids'];
        $count = Course::whereIn('id', $ids)->delete();
        ActivityLog::record('COURSE_BULK_DELETED', "Bulk deleted {$count} course(s)");
        return $this->respondSuccess($request, "{$count} course(s) deleted.");
    }

    public function bulkDestroyReports(Request $request)
    {
        $ids = $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer'])['ids'];
        $count = ResourceReport::whereIn('id', $ids)->delete();
        ActivityLog::record('REPORT_BULK_DELETED', "Bulk deleted {$count} report(s)");
        return $this->respondSuccess($request, "{$count} report(s) deleted.");
    }

    public function bulkDestroyAuditLogs(Request $request)
    {
        $ids = $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer'])['ids'];
        $count = ActivityLog::whereIn('id', $ids)->delete();
        return $this->respondSuccess($request, "{$count} audit log(s) deleted.");
    }
}
