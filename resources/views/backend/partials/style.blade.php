<link rel="apple-touch-icon" href="{{ asset(!empty($setting?->admin_favicon) ? $setting->admin_favicon : 'uploads/systems/favicon/favico.png') }}">
<link rel="icon" type="image/svg+xml" href="{{ asset('uploads/systems/favicon/edushare-favicon.svg') }}">
<link rel="shortcut icon" type="image/png" href="{{ asset(!empty($setting?->admin_favicon) ? $setting->admin_favicon : 'uploads/systems/favicon/favico.png') }}">

<link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500;1,600" rel="stylesheet">

<!-- BEGIN: Vendor CSS-->
<link rel="stylesheet" type="text/css" href="{{ asset('backend/app-assets/vendors/css/vendors.min.css') }}">
<link rel="stylesheet" type="text/css" href="{{ asset('backend/app-assets/vendors/css/charts/apexcharts.css') }}">
<link rel="stylesheet" type="text/css" href="{{ asset('backend/app-assets/vendors/css/extensions/toastr.min.css') }}">
<link rel="stylesheet" type="text/css"
    href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<link rel="stylesheet" type="text/css"
    href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">
<!-- END: Vendor CSS-->

<!-- BEGIN: Font awesome cdn-->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.1/css/all.min.css" />
<!-- END: Font awesome cdn-->
<!-- Remix Icons -->
<link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
<!-- MDI Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.4.47/css/materialdesignicons.min.css" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/light-font@0.2.63/css/materialdesignicons-light.min.css" />
<!-- MDI Icons End -->

<!-- BEGIN: Theme CSS-->
<link rel="stylesheet" type="text/css" href="{{ asset('backend/app-assets/css/bootstrap.css') }}">
<link rel="stylesheet" type="text/css" href="{{ asset('backend/app-assets/css/bootstrap-extended.css') }}">
<link rel="stylesheet" type="text/css" href="{{ asset('backend/app-assets/css/colors.css') }}">
<link rel="stylesheet" type="text/css" href="{{ asset('backend/app-assets/css/components.css') }}">
<link rel="stylesheet" type="text/css" href="{{ asset('backend/app-assets/css/themes/dark-layout.css') }}">
<link rel="stylesheet" type="text/css" href="{{ asset('backend/app-assets/css/themes/bordered-layout.css') }}">
<link rel="stylesheet" type="text/css" href="{{ asset('backend/app-assets/css/themes/semi-dark-layout.css') }}">

<!-- BEGIN: Page CSS-->
<link rel="stylesheet" type="text/css"
    href="{{ asset('backend/app-assets/css/core/menu/menu-types/vertical-menu.css') }}">
<link rel="stylesheet" type="text/css" href="{{ asset('backend/app-assets/css/pages/dashboard-ecommerce.css') }}">
<link rel="stylesheet" type="text/css" href="{{ asset('backend/app-assets/css/plugins/charts/chart-apex.css') }}">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/notyf/notyf.min.css">
<!-- END: Page CSS-->

<!-- BEGIN: Custom CSS-->
<link rel="stylesheet" type="text/css" href="{{ asset('backend/assets/css/style.css') }}">
<link rel="stylesheet" type="text/css" href="{{ asset('backend/assets/css/custom.css') }}">
<!-- END: Custom CSS-->

<!-- plugins css-->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.css" />
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.0/dist/sweetalert2.min.css" rel="stylesheet">
<link href="{{ asset('vendor/flasher/flasher.min.css') }}" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('backend/assets/datatable/css/datatables.min.css') }}">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/summernote@0.9.0/dist/summernote-lite.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/Dropify/0.2.2/css/dropify.min.css" />
{{-- <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.css" /> --}}
<script src="https://ajax.googleapis.com/ajax/libs/jquery/1.11.3/jquery.min.js"></script>

<link href='https://cdn.jsdelivr.net/npm/sweetalert2@10.10.1/dist/sweetalert2.min.css'>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@10.16.6/dist/sweetalert2.all.min.js"></script>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css">
<style>
    .main-menu a {
        text-decoration: none !important;
    }

    .main-menu a:hover {
        text-decoration: none !important;
    }

    .main-menu .nav-item a.active {
        text-decoration: none !important;
    }

    .dropify-wrapper {
        border-radius: 0.5rem;
    }

    .dropify-wrapper .dropify-message p {
        font-size: 16px;
    }

    .note-editor.note-frame {
        border: 1px solid #d8d6de;
        border-radius: 0.357rem;
        background: #fff;
    }

    .note-editor.note-frame .note-editing-area .note-editable {
        background: #fff;
        color: #333;
        min-height: 110px;
    }

    .note-modal-backdrop {
        z-index: 1055 !important;
    }

    @media (min-width: 768px) {
        .modal-dialog {
            max-width: 720px;
        }

        .modal-dialog.modal-lg {
            max-width: 900px;
        }

        .modal-dialog.modal-xl {
            max-width: 1140px;
        }
    }

    .card-body {
        padding: 24px 22px;
    }

    .card .card-title {
        font-weight: 600;
        font-size: 23px;
    }

    .dt-length {
        margin-bottom: 15px;
    }

    .dt-length label {
        text-transform: capitalize;
    }

    input#select_all {
        padding: 6px;
        margin-left: 1px;
    }

    .select_data {
        margin-left: 1px;
    }

    .select2-container--bootstrap-5 .select2-selection {
        border-color: #d8d6de;
    }

    .select2-container--open {
        z-index: 1065 !important;
    }

    .select2-container--bootstrap-5 .select2-dropdown {
        z-index: 1065 !important;
    }
</style>
<style>
    .dashboard-date {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 16px;
        font-weight: 600;
        color: #333;
        background: #f8f9fa;
        padding: 8px 15px;
        border-radius: 8px;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    }

    .dashboard-date i {
        color: #007bff;
        font-size: 18px;
        padding-top: 2px;
    }

    #timer {
        font-weight: bold;
        color: #d9534f;
    }
</style>


@stack('style')
