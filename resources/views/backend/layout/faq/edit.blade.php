@extends('backend.app')

@section('title', 'Faq page')

@push('style')
@endpush

@section('content')
    <main class="app-content content">
        <h2 class="section-title">Edit FAQ Page</h2>

        <nav aria-label="breadcrumb tm-breadcumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item tm-breadcumb-item">
                    <a href="{{ route('dynamicpages.index') }}">FAQ Pages</a>
                </li>
                <li class="breadcrumb-item tm-breadcumb-item active" aria-current="page">
                    Create
                </li>
            </ol>
        </nav>

        <div class="addbooking-form-area">

            <form action="{{ route('faq.update', $data->id) }}" method="POST" class="tm-form">
                @csrf
                @method('PUT')
                <div class="form-field-wrapper">
                    {{--  title input field --}}
                    <div class="form-group">
                        <label for="title">Title:</label>
                        <input type="text" name="title"
                            class="form-control @error('title') is-invalid @enderror" required
                            placeholder="Enter FAQ title" value="{{ old('title') ?? $data->title ?? '' }}">
                        @error('title')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>

                </div>
                <div class="form-field-wrapper">
                    {{-- short_description input field --}}
                    <div class="form-group">
                        <label for="short_description">Short Description:</label>
                        <textarea name="short_description" rows="4" placeholder="Enter short description" class="form-control @error('short_description') is-invalid @enderror">{{ old('short_description') ?? $data->short_description ?? '' }}</textarea>
                        @error('short_description')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>

                </div>

                <div class="button-group" style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">Update</button>
                    <a href="{{ route('faq.index') }}" class="btn btn-danger">Cancel</a>
                </div>

            </form>

        </div>

    </main>
@endsection

@push('script')
    <script>
        $(".single-select").select2({
            theme: "classic"
        });
        $(document).ajaxStart(function() {
            NProgress.start();
        });

        $(document).ajaxComplete(function() {
            NProgress.done();
        });
    </script>
@endpush
