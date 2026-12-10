@extends('backend.app')

@section('title', 'Dynamic Page Edit')

@push('style')
@endpush
@section('content')
    <div class="app-content content ">
        <!-- General setting Form section start -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Dynamic Page Edit</h3>
                <div>
                    <a href="{{ route('dynamicpages.index') }}" class="btn btn-primary" type="button">
                        <span>Dynamic Page List</span>
                    </a>
                </div>

            </div>
            <div class="card-body">

                <form action="{{ route('dynamicpages.update', $data->id) }}" method="POST" class="tm-form">
                    @csrf
                    <div class="form-field-wrapper">
                        {{-- page title input field --}}
                        <div class="form-group">
                            <label for="page_title">Page Title</label>
                            <input type="text" name="page_title"
                                class="form-control @error('page_title') is-invalid @enderror" required
                                placeholder="Enter page title"
                                value="{{ old('page_title') ?? ($data->page_title ?? '') }}">
                            @error('page_title')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>

                    </div>
                    <div class="form-field-wrapper">
                        {{-- page_content input field --}}
                        <div class="form-group">
                            <label for="page_content">Page Content</label>
                            <textarea name="page_content" rows="8" placeholder="Enter page content" class="form-control @error('page_content') is-invalid @enderror"
                                id="page_content">{{ old('page_content') ?? ($data->page_content ?? '') }}</textarea>
                            @error('page_content')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>

                    </div>

                    <div class="col-12 mt-3">
                        <div class="text-end">
                            <button type="submit" class="btn btn-primary mr-1">Update</button>
                        </div>
                    </div>

                </form>
            </div>
        </div>
    </div>
@endsection
@push('script')
@endpush
