@extends('backend.app')

@section('title', 'CMS — Banner & Footer')

@section('content')
<div class="app-content content">
    <form id="sectionsForm" method="POST" action="{{ route('cms.sections.update') }}">
        @csrf
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0">Course & Resource Section Headings</h5>
                <small class="text-muted">Control the section headers on the landing page.</small>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="popular_courses_title">Popular Courses Title</label>
                        <input type="text" id="popular_courses_title" name="popular_courses_title" class="form-control" maxlength="120" required
                               placeholder="Enter popular courses section title"
                               value="{{ old('popular_courses_title', $sections['popular_courses_title'] ?? '') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="popular_courses_link">Popular Courses Action Link</label>
                        <input type="text" id="popular_courses_link" name="popular_courses_link" class="form-control" maxlength="80" required
                               placeholder="Enter action link text"
                               value="{{ old('popular_courses_link', $sections['popular_courses_link'] ?? '') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="explore_title">Explore Section Title</label>
                        <input type="text" id="explore_title" name="explore_title" class="form-control" maxlength="150" required
                               placeholder="Enter explore section title"
                               value="{{ old('explore_title', $sections['explore_title'] ?? '') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="explore_subtitle">Explore Section Subtitle</label>
                        <input type="text" id="explore_subtitle" name="explore_subtitle" class="form-control" maxlength="255" required
                               placeholder="Enter explore section subtitle"
                               value="{{ old('explore_subtitle', $sections['explore_subtitle'] ?? '') }}">
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0">Bottom Highlight Banner</h5>
                <small class="text-muted">Manage the showcase banner text and pill badges above the footer.</small>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="banner_title">Banner Title</label>
                        <input type="text" id="banner_title" name="banner_title" class="form-control" maxlength="180" required
                               placeholder="Enter highlight banner title"
                               value="{{ old('banner_title', $banner['title'] ?? '') }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="banner_subtitle">Banner Subtitle</label>
                        <textarea id="banner_subtitle" name="banner_subtitle" class="form-control" rows="2" required placeholder="Enter highlight banner subtitle">{{ old('banner_subtitle', $banner['subtitle'] ?? '') }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="banner_badge_1">Badge 1</label>
                        <input type="text" id="banner_badge_1" name="banner_badge_1" class="form-control" maxlength="80" required
                               placeholder="Enter first banner badge text"
                               value="{{ old('banner_badge_1', $banner['badge_1'] ?? '') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="banner_badge_2">Badge 2</label>
                        <input type="text" id="banner_badge_2" name="banner_badge_2" class="form-control" maxlength="80" required
                               placeholder="Enter second banner badge text"
                               value="{{ old('banner_badge_2', $banner['badge_2'] ?? '') }}">
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Footer Content</h5>
                <small class="text-muted">Manage the landing page footer tagline and copyright notice.</small>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="footer_tagline">Footer Tagline</label>
                        <input type="text" id="footer_tagline" name="footer_tagline" class="form-control" maxlength="180" required
                               placeholder="Enter footer tagline"
                               value="{{ old('footer_tagline', $footer['tagline'] ?? '') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="footer_copyright">Copyright Text</label>
                        <input type="text" id="footer_copyright" name="footer_copyright" class="form-control" maxlength="180" required
                               placeholder="Enter copyright notice"
                               value="{{ old('footer_copyright', $footer['copyright_text'] ?? '') }}">
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-end">
                    <button type="submit" id="saveSectionsBtn" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('script')
<script>
    $(function () {
        $('#sectionsForm').on('submit', function (e) {
            e.preventDefault();
            const $btn = $('#saveSectionsBtn');
            $btn.prop('disabled', true);

            $.ajax({
                url: $(this).attr('action'),
                method: 'POST',
                data: $(this).serialize(),
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                success: function (res) {
                    Toast.fire({ icon: 'success', title: res.message || 'Landing sections updated.' });
                },
                error: function (xhr) {
                    const msg = xhr.responseJSON?.message || 'Failed to update sections.';
                    Toast.fire({ icon: 'error', title: msg });
                },
                complete: function () {
                    $btn.prop('disabled', false);
                }
            });
        });
    });
</script>
@endpush
