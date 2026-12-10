<?php

namespace App\Http\Controllers\Web\backend;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Yajra\DataTables\Facades\DataTables;

class RoleController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Role::with('permissions')->withCount('permissions')->latest();

            return DataTables::of($query)
                ->addColumn('checkbox', function ($role) {
                    $disabled = $role->name === 'admin' ? 'disabled' : '';
                    return '<div class="form-check mb-0"><input class="form-check-input bulk-row-cb" type="checkbox" value="' . $role->id . '" ' . $disabled . '></div>';
                })
                ->editColumn('name', fn ($role) => '<span class="badge ' . ($role->name === 'admin' ? 'bg-danger' : 'bg-primary') . '">' . e(ucfirst($role->name)) . '</span>')
                ->addColumn('permissions_count', fn ($role) => $role->permissions_count)
                ->addColumn('action', function ($role) {
                    $grouped = $role->permissions
                        ->groupBy(fn ($p) => $p->module ?: 'General')
                        ->map(fn ($items) => $items->pluck('name')->values()->all())
                        ->toArray();

                    $detail = htmlspecialchars(json_encode([
                        'role' => ucfirst($role->name),
                        'guard' => $role->guard_name,
                        'module_permissions' => $grouped,
                    ]), ENT_QUOTES, 'UTF-8');

                    $payload = htmlspecialchars(json_encode([
                        'id' => $role->id,
                        'name' => $role->name,
                        'permissions' => $role->permissions->pluck('name')->values(),
                    ]), ENT_QUOTES, 'UTF-8');

                    $btns = '<button type="button" class="btn btn-sm btn-primary me-1" title="Details" onclick="showDetailsModal(this)" data-details="' . $detail . '"><i class="fa-solid fa-eye"></i></button>';
                    $btns .= '<button type="button" class="btn btn-sm btn-info me-1" title="Edit" onclick="openEditRoleModal(this)" data-role="' . $payload . '"><i class="fa-solid fa-pen"></i></button>';

                    if ($role->name !== 'admin') {
                        $btns .= '<button type="button" class="btn btn-sm btn-danger" title="Delete" onclick="deleteRole(' . $role->id . ')"><i class="fa-solid fa-trash"></i></button>';
                    }

                    return $btns;
                })
                ->rawColumns(['checkbox', 'name', 'action'])
                ->make(true);
        }

        $permissions = Permission::orderBy('module')->orderBy('name')->get();
        $permissionGroups = $permissions->groupBy(fn ($p) => $p->module ?: 'General');
        return view('backend.layout.role_permissions.role.index', compact('permissions', 'permissionGroups'));
    }

    public function create()
    {
        $permissions = Permission::orderBy('module')->orderBy('name')->get();
        $permissionGroups = $permissions->groupBy(fn ($p) => $p->module ?: 'General');
        return view('backend.layout.role_permissions.role.create', get_defined_vars());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:roles,name',
            'permissions' => 'nullable|array',
        ]);

        $role = Role::create([
            'name' => strtolower(trim($validated['name'])),
            'guard_name' => 'web',
        ]);
        $role->syncPermissions($validated['permissions'] ?? []);

        ActivityLog::record('ROLE_CREATED', "Created role \"{$role->name}\"");

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Role created successfully!']);
        }

        flash()->success('Role Created Successfully!');
        return redirect()->route('admin.role.list');
    }

    public function edit(string $id)
    {
        $permissions = Permission::orderBy('module')->orderBy('name')->get();
        $permissionGroups = $permissions->groupBy(fn ($p) => $p->module ?: 'General');
        $role = Role::findOrFail($id);
        $rolePermissions = DB::table('role_has_permissions')
            ->where('role_has_permissions.role_id', $role->id)
            ->pluck('role_has_permissions.permission_id', 'role_has_permissions.permission_id')
            ->all();
        return view('backend.layout.role_permissions.role.add_permissions', get_defined_vars());
    }

    public function update(Request $request, string $id)
    {
        $role = Role::findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role->id)],
            'permissions' => 'nullable|array',
        ]);

        if (isset($validated['name']) && $role->name !== 'admin') {
            $role->update(['name' => strtolower(trim($validated['name']))]);
        }

        $role->syncPermissions($validated['permissions'] ?? []);
        ActivityLog::record('ROLE_UPDATED', "Updated role \"{$role->name}\" permissions");

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Role updated successfully!']);
        }

        flash()->success('Role Updated Successfully!');
        return redirect()->route('admin.role.list');
    }

    public function destroy(string $id)
    {
        try {
            $role = Role::find($id);

            if (!$role) {
                return response()->json(['success' => false, 'message' => 'Role not found.'], 404);
            }
            if ($role->name === 'admin') {
                return response()->json(['success' => false, 'message' => 'Cannot delete the system admin role.'], 422);
            }

            $name = $role->name;
            $role->delete();
            ActivityLog::record('ROLE_DELETED', "Deleted role \"{$name}\"");

            return response()->json(['success' => true, 'message' => 'Role deleted successfully!']);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => 'An error occurred while deleting the role.'], 500);
        }
    }

    public function bulkDestroy(Request $request)
    {
        $ids = $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer'])['ids'];
        $roles = Role::whereIn('id', $ids)->where('name', '!=', 'admin')->get();
        $roles->each->delete();
        ActivityLog::record('ROLE_BULK_DELETED', 'Bulk deleted ' . $roles->count() . ' role(s)');
        return response()->json(['success' => true, 'message' => $roles->count() . ' role(s) deleted.']);
    }
}
