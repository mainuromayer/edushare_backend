<button class="btn btn-primary btn-icon scroll-top" type="button"><i data-feather="arrow-up"></i></button>
<!-- END: Footer-->


<!-- BEGIN: Vendor JS-->
<script src="{{ asset('backend/app-assets/vendors/js/vendors.min.js') }}"></script>
<!-- BEGIN Vendor JS-->

<!-- BEGIN: Page Vendor JS-->
<script src="{{ asset('backend/app-assets/vendors/js/charts/apexcharts.min.js') }}"></script>
{{-- <script src="{{ asset('backend/app-assets/vendors/js/extensions/toastr.min.js') }}"></script> --}}
<!-- END: Page Vendor JS-->

<!-- BEGIN: Theme JS-->
<script src="{{ asset('backend/app-assets/js/core/app-menu.js') }}"></script>
<script src="{{ asset('backend/app-assets/js/core/app.js') }}"></script>
<!-- END: Theme JS-->

<!-- BEGIN: Page JS-->
<script src="{{ asset('backend/app-assets/js/scripts/pages/dashboard-ecommerce.js') }}"></script>
<!-- END: Page JS-->

<script src="{{ asset('backend/assets/js/alert.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.0/dist/sweetalert2.all.min.js"
    integrity="sha256-BpyIV7Y3e2pnqy8TQGXxsmOiQ4jXNDTOTBGL2TEJeDY=" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/notyf/notyf.min.js"></script>
<link href="{{ asset('vendor/flasher/flasher.min.js') }}" rel="stylesheet">

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="{{ asset('backend/assets/datatable/js/datatables.min.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.full.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.9.0/dist/summernote-lite.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Dropify/0.2.2/js/dropify.min.js"></script>
{{-- sweetalert --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    $(window).on('load', function() {
        if (feather) {
            feather.replace({
                width: 14,
                height: 14
            });
        }
    })
    // bulk checked
    function select_all() {
        if ($('#select_all:checked').length == 1) {
            $('.select_data').prop('checked', true);
            if ($('.select_data:checked').length >= 1) {
                $('.delete_btn').removeClass('d-none');
            }
        } else {
            $('.select_data').prop('checked', false);
            $('.delete_btn').addClass('d-none');
        }
    }

    // single checkbox
    function select_single_item(id) {
        var total = $('.select_data').length; //count total checkbox
        var total_checked = $('.select_data:checked').length; //count total checked checkbox
        (total == total_checked) ? $('#select_all').prop('checked', true): $('#select_all').prop('checked', false);
        (total_checked > 0) ? $('.delete_btn').removeClass('d-none'): $('.delete_btn').addClass('d-none');
    }


    // multi delete
    function bulk_delete(ids, url, rows, table) {
        Swal.fire({
            title: 'Are you sure to delete all checked data?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            cancelButtonText: 'Cancel',
            confirmButtonText: 'Confirm',
            reverseButtons: true
        }).then((result) => {
            if (result.value) {
                $.ajax({
                    url: url,
                    type: "POST",
                    data: {
                        ids: ids,
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    dataType: "JSON",
                }).done(function(response) {
                    if (response.success) {
                        Swal.fire("Deleted", response.message, "success").then(function() {
                            table.rows(rows).remove().draw(false);
                            $('#select_all').prop('checked', false);
                            $('.delete_btn').addClass('d-none');
                            table.DataTable().ajax.reload();
                        });
                    } else {
                        Swal.fire('Oops...', response.message, "error");
                    }
                }).fail(function() {
                    Swal.fire('Oops...', "Somthing went wrong with ajax!", "error");
                });
            }
        });
    }
</script>

<script type="text/javascript">
    setInterval(function() {
        var currentTime = new Date();
        var currentHours = currentTime.getHours();
        var currentMinutes = currentTime.getMinutes();
        var currentSeconds = currentTime.getSeconds();
        currentMinutes = (currentMinutes < 10 ? "0" : "") + currentMinutes;
        currentSeconds = (currentSeconds < 10 ? "0" : "") + currentSeconds;
        var timeOfDay = currentHours < 12 ? "AM" : "PM";
        currentHours = currentHours > 12 ? currentHours - 12 : currentHours;
        currentHours = currentHours == 0 ? 12 : currentHours;
        var currentTimeString = currentHours + ":" + currentMinutes + ":" + currentSeconds + " " + timeOfDay;
        document.getElementById("timer").innerHTML = currentTimeString;
    }, 1000);
</script>

<!-- Toast Alert Script -->
<script>
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer)
            toast.addEventListener('mouseleave', Swal.resumeTimer)
        }
    })

    @if (session('success'))
        Toast.fire({
            icon: 'success',
            title: '{{ session('success') }}',
        })
    @endif

    @if (session('error'))
        alert('yo');
        Toast.fire({
            icon: 'error',
            title: '{{ session('error') }}',
        })
    @endif

    $(".del").click(function() {
        let url = $(this).attr("name")
        deleteData(url);
    })

    function deleteData(url) {
        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                var link = url;
                window.location.href = link;
            }
        })
    }
</script>

<script>
    window.initSummernoteFields = function ($scope) {
        const $root = $scope ? $($scope) : $(document);
        $root.find('textarea:not(.no-summernote):not(.swal2-textarea):not(.note-codable)').each(function () {
            const $ta = $(this);
            if ($ta.next('.note-editor').length) return;
            const rows = parseInt($ta.attr('rows') || '3', 10);
            const height = rows >= 5 ? 240 : (rows >= 3 ? 140 : 100);
            $ta.summernote({
                height: height,
                placeholder: $ta.attr('placeholder') || 'Write content here...',
                dialogsInBody: true,
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'italic', 'underline', 'clear']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['insert', ['link']],
                    ['view', ['codeview']]
                ],
                callbacks: {
                    onChange: function (contents) {
                        $ta.val(contents);
                    }
                }
            });
        });
    };

    window.setSummernoteValue = function (selector, value) {
        const $ta = $(selector);
        if (!$ta.length) return;
        const val = value || '';
        $ta.val(val);
        if ($ta.next('.note-editor').length) {
            $ta.summernote('code', val);
        }
    };

    window.initDropifyFields = function ($scope) {
        const $root = $scope ? $($scope) : $(document);
        $root.find('.dropify').each(function () {
            if ($(this).closest('.dropify-wrapper').length) return;
            $(this).dropify();
        });
    };

    window.resetDropifyInput = function (selector, defaultFileUrl) {
        const $input = $(selector);
        if (!$input.length) return;
        const dr = $input.data('dropify');
        if (dr) {
            dr.destroy();
        }
        $input.val('');
        $input.removeData('default-file');
        $input.removeData('dropify');
        if (defaultFileUrl) {
            $input.attr('data-default-file', defaultFileUrl);
        } else {
            $input.removeAttr('data-default-file');
        }
        $input.dropify({
            defaultFile: defaultFileUrl || ''
        });
    };

    window.initSelect2Fields = function ($scope) {
        if (!$.fn.select2) return;
        const $root = $scope ? $($scope) : $(document);
        $root.find('select:not(.no-select2):not([name$="_length"]):not(.dt-input):not(.note-codable)').each(function () {
            const $sel = $(this);
            if ($sel.hasClass('select2-hidden-accessible')) return;
            const $modal = $sel.closest('.modal');
            const styleAttr = $sel.attr('style') || '';
            const widthMatch = styleAttr.match(/width\s*:\s*([^;]+)/i);
            const inInputGroup = $sel.parent().hasClass('input-group');
            const width = widthMatch ? widthMatch[1].trim() : (inInputGroup ? 'auto' : '100%');
            const isSmall = $sel.hasClass('form-select-sm') || $sel.hasClass('form-control-sm');

            $sel.select2({
                theme: 'bootstrap-5',
                width: width,
                tags: $sel.attr('data-tags') === 'true',
                minimumResultsForSearch: 0,
                selectionCssClass: isSmall ? 'select2--small' : '',
                dropdownCssClass: isSmall ? 'select2--small' : '',
                dropdownParent: $modal.length ? $modal : $(document.body),
            });
        });
    };

    window.setSelect2Value = function (selector, value) {
        const $sel = $(selector);
        if (!$sel.length) return;
        $sel.val(value);
        if ($sel.hasClass('select2-hidden-accessible')) {
            $sel.trigger('change.select2');
        }
    };

    window.syncBulkDeleteUI = function (target) {
        const $el = $(target);
        if (!$el.length) return;
        const $card = $el.hasClass('card') ? $el : $el.closest('.card');
        if (!$card.length) return;
        const $activePane = $card.find('.tab-pane.active');
        const $table = $activePane.length ? $activePane.find('table').first() : $el.closest('table');
        const $targetTable = $table.length ? $table : $card.find('table').first();
        if (!$targetTable.length) return;

        const $all = $targetTable.find('tbody .bulk-row-cb:not(:disabled)');
        const $checked = $all.filter(':checked');
        const $master = $targetTable.find('thead .bulk-select-all');

        $master.prop('checked', $all.length > 0 && $checked.length === $all.length);
        $master.prop('indeterminate', $checked.length > 0 && $checked.length < $all.length);

        const $btn = $card.find('.bulk-delete-btn');
        if ($checked.length > 0) {
            $btn.removeClass('d-none');
        } else {
            $btn.addClass('d-none');
        }
    };

    window.executeBulkDelete = function (btn, url, tableInstance, confirmText) {
        const $card = $(btn).closest('.card');
        const $activePane = $card.find('.tab-pane.active');
        const $table = $activePane.length ? $activePane.find('table').first() : $card.find('table').first();
        const ids = $table.find('tbody .bulk-row-cb:checked').map(function () {
            return $(this).val();
        }).get();

        if (!ids.length) return;

        Swal.fire({
            title: 'Delete selected items?',
            text: confirmText || (ids.length + ' selected item(s) will be permanently deleted.'),
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, Bulk Delete'
        }).then((result) => {
            if (!result.isConfirmed) return;
            $.ajax({
                url: url,
                method: 'POST',
                data: {
                    ids: ids,
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: function (res) {
                    $table.find('thead .bulk-select-all').prop('checked', false).prop('indeterminate', false);
                    $card.find('.bulk-delete-btn').addClass('d-none');
                    if (tableInstance && tableInstance.ajax) {
                        tableInstance.ajax.reload(null, false);
                    }
                    Toast.fire({ icon: 'success', title: res.message || 'Selected items deleted.' });
                },
                error: function (xhr) {
                    Toast.fire({ icon: 'error', title: xhr.responseJSON?.message || 'Bulk delete failed.' });
                }
            });
        });
    };

    $(function () {
        window.initSummernoteFields();
        window.initDropifyFields();
        window.initSelect2Fields();
    });

    $(document).on('change', '.bulk-select-all', function () {
        const $table = $(this).closest('table');
        $table.find('tbody .bulk-row-cb:not(:disabled)').prop('checked', $(this).is(':checked'));
        window.syncBulkDeleteUI($table);
    });

    $(document).on('change', '.bulk-row-cb', function () {
        window.syncBulkDeleteUI($(this).closest('table'));
    });

    $(document).on('shown.bs.tab', 'a[data-bs-toggle="tab"]', function () {
        window.syncBulkDeleteUI($(this).closest('.card'));
    });

    $(document).on('select2:open', function () {
        setTimeout(function () {
            const field = document.querySelector('.select2-container--open .select2-search__field');
            if (field) field.focus();
        }, 10);
    });

    $(document).on('draw.dt', function (e, settings) {
        if (settings && settings.nTable) {
            window.initSelect2Fields($(settings.nTable));
            window.syncBulkDeleteUI($(settings.nTable));
        }
    });

    $(document).on('reset', 'form', function () {
        const $form = $(this);
        setTimeout(function () {
            $form.find('select.select2-hidden-accessible').trigger('change.select2');
        }, 0);
    });
</script>

@stack('script')
