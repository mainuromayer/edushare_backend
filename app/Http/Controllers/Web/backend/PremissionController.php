<?php

namespace App\Http\Controllers\Web\backend;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Yajra\DataTables\Facades\DataTables;

class PremissionController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Permission::orderBy('module')->orderBy('name');

            return DataTables::of($query)
                ->addColumn('checkbox', fn ($p) => '<div class="form-check mb-0"><input class="form-check-input bulk-row-cb" type="checkbox" value="' . $p->id . '"></div>')
                ->addColumn('module_badge', function ($permission) {
                    return '<span class="badge bg-light text-primary border">' . e($permission->module ?: 'General') . '</span>';
                })
                ->addColumn('action', function ($permission) {
                    $payload = htmlspecialchars(json_encode([
                        'id' => $permission->id,
                        'name' => $permission->name,
                        'module' => $permission->module ?: 'General',
                    ]), ENT_QUOTES, 'UTF-8');

                    return '<button type="button" class="btn btn-sm btn-info me-1" title="Edit" onclick="openEditPermissionModal(this)" data-permission="' . $payload . '"><i class="fa-solid fa-pen"></i></button>
                            <button type="button" class="btn btn-sm btn-danger" title="Delete" onclick="deletePermission(' . $permission->id . ')"><i class="fa-solid fa-trash"></i></button>';
                })
                ->rawColumns(['checkbox', 'module_badge', 'action'])
                ->make(true);
        }

        $modules = $this->availableModules();
        return view('backend.layout.role_permissions.permissions.index', compact('modules'));
    }

    private function availableModules(): array
    {
        $defaults = [
            'Dashboard Overview',
            'Faculty Verification',
            'Users Management',
            'Academic Resources',
            'Departments & Courses',
            'Content Reports',
            'Audit Logs',
            'Landing Page CMS',
            'Roles & Permissions',
            'System Settings',
        ];

        $existing = Permission::whereNotNull('module')->distinct()->pluck('module')->toArray();
        return array_values(array_unique(array_merge($defaults, $existing)));
    }

    public function create()
    {
        $modules = $this->availableModules();
        return view('backend.layout.role_permissions.permissions.create', compact('modules'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150|unique:permissions,name',
            'module' => 'required|string|max:100',
        ]);

        $permission = Permission::create([
            'name' => strtolower(trim($validated['name'])),
            'module' => trim($validated['module']),
            'guard_name' => 'web',
        ]);

        ActivityLog::record('PERMISSION_CREATED', "Created permission \"{$permission->name}\"");

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Permission created successfully!']);
        }

        return redirect()->route('admin.permissions.list')->with('success', 'Permission created successfully!');
    }

    public function update(Request $request, string $id)
    {
        $permission = Permission::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('permissions', 'name')->ignore($permission->id)],
            'module' => 'required|string|max:100',
        ]);

        $permission->update([
            'name' => strtolower(trim($validated['name'])),
            'module' => trim($validated['module']),
        ]);

        ActivityLog::record('PERMISSION_UPDATED', "Updated permission \"{$permission->name}\"");

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Permission updated successfully!']);
        }

        return redirect()->route('admin.permissions.list')->with('success', 'Permission updated successfully!');
    }

    public function destroy(string $id)
    {
        try {
            $permission = Permission::find($id);
            if (!$permission) {
                return response()->json(['success' => false, 'message' => 'Permission not found.'], 404);
            }

            $name = $permission->name;
            $permission->delete();
            ActivityLog::record('PERMISSION_DELETED', "Deleted permission \"{$name}\"");

            return response()->json(['success' => true, 'message' => 'Permission deleted successfully!']);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to delete permission.'], 500);
        }
    }

    public function bulkDestroy(Request $request)
    {
        $ids = $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer'])['ids'];
        $perms = Permission::whereIn('id', $ids)->get();
        $perms->each->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        ActivityLog::record('PERMISSION_BULK_DELETED', 'Bulk deleted ' . $perms->count() . ' permission(s)');
        return response()->json(['success' => true, 'message' => $perms->count() . ' permission(s) deleted.']);
    }
}
