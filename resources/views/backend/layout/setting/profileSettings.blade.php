@extends('backend.app')

@section('title', 'My Profile')

@push('style')
    <style>
        .nav-tabs.nav-justified {
            width: 400px;
        }

        .profile-img-main {
            width: 120px;
            height: 120px;
            overflow: hidden;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .profile-img-main img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
    </style>
@endpush

@section('content')
    <!--app-content open-->
    <div class="app-content content">
        <div class="side-app">
            <div class="main-container container-fluid">
                <div class="row" id="user-profile">
                    <div class="col-lg-12">
                        <div class="card">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-xl-7">
                                        <div class="d-flex align-items-center gap-4 flex-wrap">
                                            <div class="profile-img-main rounded-circle overflow-hidden shrink-0">
                                                <img src="{{ asset(Auth::user()->avatar) }}" alt="Profile Picture"
                                                    class="img-fluid">
                                            </div>
                                            <div>
                                                <h4 class="mb-1">{{ Auth::user()->name ?? 'N/A' }}</h4>
                                                <p class="text-muted mb-0">{{ Auth::user()->email ?? 'N/A' }}</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-xl-5 mt-3 mt-xl-0">
                                        <form id="profilePictureForm" enctype="multipart/form-data">
                                            @csrf
                                            <label class="form-label mb-1">Update Profile Picture</label>
                                            <input type="file" name="avatar" id="profile_picture_input"
                                                class="form-control dropify" data-height="120"
                                                data-allowed-file-extensions="jpg jpeg png webp gif svg"
                                                accept="image/*"
                                                @if(!empty(Auth::user()->avatar)) data-default-file="{{ asset(Auth::user()->avatar) }}" @endif>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="border-top">
                                <ul class="nav nav-tabs nav-justified">
                                    <li class="nav-item">
                                        <a class="nav-link {{ session('type') ? session('type') == 'profile' ? 'active' : '' : 'active' }}"
                                            data-bs-toggle="tab" href="#editProfile">Edit Profile</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link {{ session('type') ? session('type') == 'password' ? 'active' : '' : '' }}"
                                            data-bs-toggle="tab" href="#updatePassword">Update Password</a>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <div class="tab-content mt-4">
                            <div class="tab-pane fade {{ session('type') ? session('type') == 'profile' ? 'show active' : '' : 'show active' }}"
                                id="editProfile">
                                <div class="card">
                                    <div class="card-body">
                                        <form method="post" action="{{ route('profile.update') }}">
                                            @csrf
                                            <div class="mb-3">
                                                <label for="first_name" class="form-label">Name</label>
                                                <input type="text" class="form-control @error('name') is-invalid @enderror"
                                                    name="name" id="name" value="{{ Auth::user()->name }}"
                                                    placeholder="Enter your name">
                                                @error('name')
                                                    <div class="text-danger">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            <div class="mb-3">
                                                <label for="email" class="form-label">Email</label>
                                                <input type="email"
                                                    class="form-control @error('email') is-invalid @enderror" name="email"
                                                    id="email" value="{{ Auth::user()->email }}"
                                                    placeholder="Enter your email">
                                                @error('email')
                                                    <div class="text-danger">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            <button type="submit" class="btn btn-primary">Update</button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="tab-pane fade {{ session('type') ? session('type') == 'password' ? 'show active' : '' : '' }}"
                                id="updatePassword">
                                <div class="card">
                                    <div class="card-body">
                                        <form method="post" action="{{ route('profile.update.password') }}">
                                            @csrf
                                            <div class="mb-3">
                                                <label for="old_password" class="form-label">Current Password</label>
                                                <input type="password"
                                                    class="form-control @error('old_password') is-invalid @enderror"
                                                    name="old_password" id="old_password"
                                                    placeholder="Enter current password">
                                                @error('old_password')
                                                    <div class="text-danger">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            <div class="row justify-content-center align-items-center g-2">
                                                <div class="mb-3 col-md-6">
                                                    <label for="password" class="form-label">New Password</label>
                                                    <input type="password"
                                                        class="form-control @error('password') is-invalid @enderror"
                                                        name="password" id="password" placeholder="Enter new password">
                                                    @error('password')
                                                        <div class="text-danger">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                                <div class="mb-3 col-md-6">
                                                    <label for="password_confirmation" class="form-label">Confirm
                                                        Password</label>
                                                    <input type="password"
                                                        class="form-control @error('password_confirmation') is-invalid @enderror"
                                                        name="password_confirmation" id="password_confirmation"
                                                        placeholder="Confirm new password">
                                                    @error('password_confirmation')
                                                        <div class="text-danger">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                            </div>
                                            <button type="submit" class="btn btn-primary">Update</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script>
        $(document).ready(function () {
            $('#profile_picture_input').on('change', function (e) {
                const file = e.target.files[0];
                if (!file) return;

                const formData = new FormData();
                formData.append('avatar', file);
                formData.append('_token', '{{ csrf_token() }}');

                $.ajax({
                    url: "{{ route('profile.update.profile.picture') }}",
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function (response) {
                        if (response.success) {
                            $('.profile-img-main img').attr('src', response.image_url);
                            Toast.fire({ icon: 'success', title: response.message || 'Profile picture updated successfully.' });
                        } else {
                            Toast.fire({ icon: 'error', title: response.message || 'Failed to upload profile picture.' });
                        }
                    },
                    error: function (xhr) {
                        const errorMessage = xhr.responseJSON?.message || 'An error occurred while uploading the image.';
                        Toast.fire({ icon: 'error', title: errorMessage });
                    }
                });
            });
        });
    </script>
@endpush