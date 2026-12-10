@extends('backend.app')

@section('title', 'Create Role')

@section('content')
    <main class="app-content content">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <h4>
                                <a href="" class="btn btn-danger float-end">Back</a>
                            </h4>
                        </div>
                        <div class="card-body">
                            <form action="{{route('admin.role.store')}}" method="post">
                                @csrf
                                <div class="mb-3">
                                    <label for="name" class="form-label">Role Name</label>
                                    <input type="text" class="form-control" id="name" name="name" placeholder="Enter role name">
                                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Module Permissions</label>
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
                                                                        <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->name }}" id="create_perm_{{ $permission->id }}">
                                                                        <label class="form-check-label small" for="create_perm_{{ $permission->id }}">{{ $permission->name }}</label>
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
