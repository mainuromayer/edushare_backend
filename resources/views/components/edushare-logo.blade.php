@props([
    'size' => 'md', // 'sm', 'md', 'lg'
    'sidebar' => false, // adds Vuexy .brand-text class so sidebar collapse hides text
])

@php
    $iconSizes = [
        'sm' => ['box' => '38px', 'radius' => '10px', 'svg' => '20'],
        'md' => ['box' => '46px', 'radius' => '12px', 'svg' => '23'],
        'lg' => ['box' => '52px', 'radius' => '14px', 'svg' => '26'],
    ];
    $dim = $iconSizes[$size] ?? $iconSizes['md'];
    $titleSize = match($size) {
        'sm' => '19px',
        'lg' => '26px',
        default => '23px',
    };
    $subSize = match($size) {
        'sm' => '10.5px',
        'lg' => '13px',
        default => '12px',
    };
@endphp

@once
<style>
    .edushare-brand-wrap {
        display: inline-flex;
        align-items: center;
        gap: 11px;
        text-decoration: none !important;
        line-height: 1.15;
    }
    .edushare-brand-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        background: linear-gradient(to top right, #2563eb, #4f46e5, #7c3aed);
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.28);
    }
    .edushare-brand-text-group {
        display: flex;
        flex-direction: column;
        padding-left: 0 !important;
        margin: 0 !important;
    }
    .edushare-brand-title-row {
        display: flex;
        align-items: center;
    }
    .edushare-brand-name {
        font-weight: 700;
        letter-spacing: -0.02em;
        color: #0f172a;
    }
    .edushare-brand-name .edushare-accent {
        color: #2563eb;
    }
    .edushare-brand-sub {
        color: #64748b;
        margin: 2px 0 0 0;
        font-weight: 400;
        white-space: nowrap;
    }

    /* Dark layout / dark navbar overrides */
    body.dark-layout .edushare-brand-wrap .edushare-brand-name,
    .navbar-custom .edushare-brand-wrap .edushare-brand-name {
        color: #ffffff;
    }
    body.dark-layout .edushare-brand-wrap .edushare-brand-name .edushare-accent,
    .navbar-custom .edushare-brand-wrap .edushare-brand-name .edushare-accent {
        color: #60a5fa;
    }
    body.dark-layout .edushare-brand-wrap .edushare-brand-sub,
    .navbar-custom .edushare-brand-wrap .edushare-brand-sub {
        color: #94a3b8;
    }

    /* Vuexy sidebar collapsed state compatibility */
    .vertical-layout.vertical-menu-modern.menu-collapsed .main-menu:not(.expanded) .edushare-brand-text-group.brand-text {
        display: none !important;
    }
    .vertical-layout.vertical-menu-modern.menu-collapsed .main-menu.expanded .edushare-brand-text-group.brand-text {
        display: flex !important;
    }
</style>
@endonce

<span {{ $attributes->merge(['class' => 'edushare-brand-wrap']) }}>
    <span class="edushare-brand-icon" style="width: {{ $dim['box'] }}; height: {{ $dim['box'] }}; border-radius: {{ $dim['radius'] }};">
        <svg xmlns="http://www.w3.org/2000/svg" width="{{ $dim['svg'] }}" height="{{ $dim['svg'] }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
        </svg>
    </span>
    <span class="edushare-brand-text-group {{ $sidebar ? 'brand-text' : '' }}">
        <span class="edushare-brand-title-row">
            <span class="edushare-brand-name" style="font-size: {{ $titleSize }};">
                Edu<span class="edushare-accent">Share</span>
            </span>
        </span>
        <span class="edushare-brand-sub" style="font-size: {{ $subSize }};">
            Academic Resource Platform
        </span>
    </span>
</span>
