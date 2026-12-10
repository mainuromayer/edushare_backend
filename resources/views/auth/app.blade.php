<!DOCTYPE html>
<html class="loading" lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-textdirection="ltr">
<!-- BEGIN: Head-->

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <meta name="description"
        content="EduShare — Academic Resource Platform authentication gateway.">
    <meta name="keywords"
        content="EduShare, Academic Resource Platform, CSE, login">
    <meta name="author" content="EduShare">
    <title>@hasSection('title')@yield('title') — {{ $setting->system_title ?? 'EduShare' }}@else{{ $setting->system_title ?? 'EduShare' }}@endif</title>
    <link rel="apple-touch-icon" href="{{ asset(!empty($setting?->admin_favicon) ? $setting->admin_favicon : 'uploads/systems/favicon/favico.png') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('uploads/systems/favicon/edushare-favicon.svg') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset(!empty($setting?->admin_favicon) ? $setting->admin_favicon : 'uploads/systems/favicon/favico.png') }}">


    @include('auth.partials.style')
</head>

<body class="vertical-layout vertical-menu-modern blank-page navbar-floating footer-static  " data-open="click"
    data-menu="vertical-menu-modern" data-col="blank-page">
    
    @yield('content')

    @include('auth.partials.script')
</body>
<!-- END: Body-->

</html>
