@extends('backend.app')

@section('title', 'Edit Permissions')

@section('content')
    <main class="app-content content">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <h4>
                                <a href="javascript:history.back()" class="btn btn-danger float-end">Back</a>
                            </h4>
                        </div>
                        <div class="card-body">
                            <form action="{{route('admin.role.update',$role->id)}}" method="post">
                                @csrf
                                <h4>Role: {{ $role->name }}</h4>
                                <div class="mb-3">
                                    <label for="name" class="form-label fw-bold">Module Permissions</label>
                                    <div class="row g-3">
                                        @foreach ($permissionGroups as $moduleName => $modulePerms)
                                            <div class="col-md-6">
                                                <div class="border rounded-3 overflow-hidden h-100">
                                                    <div class="bg-light px-3 py-2 border-bottom fw-bold text-primary small">
                                                        {{ $moduleName }}
                                                    </div>
                                                    <div class="p-3">
                                                        <div class="row g-2">
                                                            @foreach ($modulePerms as $permission)
                                                                <div class="col-sm-6">
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->name }}"
                                                                               id="edit_page_perm_{{ $permission->id }}"
                                                                               {{ in_array($permission->id, $rolePermissions) ? 'checked' : '' }}>
                                                                        <label class="form-check-label small" for="edit_page_perm_{{ $permission->id }}">{{ $permission->name }}</label>
                                                                    </div>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <button type="submit" class="btn btn-success">Submit</button>

                                </div>
                            </form>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </main>
@endsection
