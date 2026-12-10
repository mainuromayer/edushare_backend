@extends('backend.app')

@section('title', 'CMS — Hero Section')

@section('content')
<div class="app-content content">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0">Hero Section</h5>
                <small class="text-muted">Manage the main headline, badge, and search bar on the frontend landing page.</small>
            </div>
        </div>
        <div class="card-body">
            <form id="heroForm" method="POST" action="{{ route('cms.hero.update') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="badge">Top Badge Text</label>
                        <input type="text" id="badge" name="badge" class="form-control" maxlength="150" required
                               value="{{ old('badge', $hero['badge'] ?? '') }}"
                               placeholder="Enter top badge text">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="search_button_text">Search Button Label</label>
                        <input type="text" id="search_button_text" name="search_button_text" class="form-control" maxlength="50" required
                               value="{{ old('search_button_text', $hero['search_button_text'] ?? '') }}"
                               placeholder="Enter search button label">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="title">Main Heading (First Part)</label>
                        <input type="text" id="title" name="title" class="form-control" maxlength="150" required
                               value="{{ old('title', $hero['title'] ?? '') }}"
                               placeholder="Enter main heading text">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="highlight_title">Highlighted Heading (Gradient Part)</label>
                        <input type="text" id="highlight_title" name="highlight_title" class="form-control" maxlength="150" required
                               value="{{ old('highlight_title', $hero['highlight_title'] ?? '') }}"
                               placeholder="Enter highlighted heading text">
                    </div>

                    <div class="col-12">
                        <label class="form-label" for="subtitle">Subtitle Description</label>
                        <textarea id="subtitle" name="subtitle" class="form-control" rows="3" required
                                  placeholder="Enter hero subtitle description">{{ old('subtitle', $hero['subtitle'] ?? '') }}</textarea>
                    </div>

                    <div class="col-12">
                        <label class="form-label" for="search_placeholder">Search Input Placeholder</label>
                        <input type="text" id="search_placeholder" name="search_placeholder" class="form-control" maxlength="200" required
                               value="{{ old('search_placeholder', $hero['search_placeholder'] ?? '') }}"
                               placeholder="Enter search bar placeholder text">
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-end">
                    <button type="submit" id="saveHeroBtn" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('script')
<script>
    $(function () {
        $('#heroForm').on('submit', function (e) {
            e.preventDefault();
            const $btn = $('#saveHeroBtn');
            $btn.prop('disabled', true);

            $.ajax({
                url: $(this).attr('action'),
                method: 'POST',
                data: $(this).serialize(),
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                success: function (res) {
                    Toast.fire({ icon: 'success', title: res.message || 'Hero section updated.' });
                },
                error: function (xhr) {
                    const msg = xhr.responseJSON?.message || 'Failed to update Hero section.';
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
