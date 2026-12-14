/*--------------------------------------------------------------------------------------------------------------------------------------------------------
    Index Of JS File
----------------------------------------------------------------------------------------------------------------------------------------------------------

    @Version            : 1.0.0
    @Application Name   : Trusted HRM
    @Application Author : Trusted HRM

    1.  NProgress Setup                                     17. Load & Show Main Modal via AJAX                      33. Time Function
    2.  Sidebar MetisMenu with Intersection Observer        18. Check-in via Geolocation API                         34. Copyable Icon
    3.  Sidebar Toggle (Half Expand & Close)                19. Auto-hide Bootstrap Tooltips after Page Load         35. Get Translate File
    4.  Add Duty Calendar Modal with Date Range             20. Initialize and Handle Date Range Picker              36. Time Picker
    5.  Stop Propagation of Dropdown Menus                  21. Single Date Picker for Start Date                    37. Session Timeout Reloader
    6.  Bootstrap Tooltip Initialization                    22. Single Date Picker for Expire Date                   38. Clear Cache
    7.  Base URL Configuration                              23. Set Formatted Date on Expire Date Picker Apply
    8.  CSRF Token Setup                                    24. Single Time Picker Setup for .s_time Inputs
    9.  Date Range Picker Hide/Show Logic                   25. AJAX Language Change on #change-user-lang Select
    10. SweetAlert2 Toast Setup                             26. Initialize Select2 on .branch-select
    11. Close All Existing Modals and Backdrops             27. File Uploader with Multiple Inputs
    12. Load Modal Content Dynamically via AJAX             28. Restore Employee (SweetAlert2)
    13. Select2 Initialization                              29. No Close On Backdrop for Offcanvas
    14. Department Wise User Selection                      30. Dynamic Custom Tooltip
    15. AJAX-powered Select2 for User Selection             31. Mobile Filter Form Clone
    16. AJAX-powered Select2 for Attendance Method          32. Vanilla Datepicker


----------------------------------------------------------------------------------------------------------------------------------------------------------
    End-of JS File
----------------------------------------------------------------------------------------------------------------------------------------------------------*/

(function ($) {
    "use strict";

    /*------------------------------------------------------------------
        1. NProgress Setup
    --------------------------------------------------------------------*/
    $(function () {
        $('body').show();
        if (typeof NProgress !== 'undefined') {
            NProgress.configure({
                showSpinner: false,
                speed: 400
            });
            NProgress.start();
            setTimeout(() => {
                NProgress.done();
                $('.fade').removeClass('out');
            }, 500);
        } else {
            console.warn('NProgress library not loaded');
            $('.fade').removeClass('out');
        }
    });


    /*------------------------------------------------------------------
        2. Sidebar MetisMenu with Intersection Observer
    --------------------------------------------------------------------*/
    let interSectedLastItemOfElement = false;
    const identifyLastItemOfMenuElement = (function () {
        const init = function () {
            createObserver();
        };

        const createObserver = function () {
            let options = {
                root: document.querySelector("#sidebar"),
                rootMargin: "0px 0px -200px 0px",
                threshold: 1.0,
            };

            let observer = new IntersectionObserver(function (entries, observer) {
                handleIntersect(entries, observer);
            }, options);

            let targetElements = document.querySelectorAll(
                ".sidebar-menu-item:last-child"
            );

            targetElements.forEach((targetElement) => {
                observer.observe(targetElement);
            });
        };
        const handleIntersect = function (entries, observer) {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    interSectedLastItemOfElement = true;
                }
            });
        };

        return {
            init,
        };
    })();
    identifyLastItemOfMenuElement.init();
    $(document).ready(function () {
        let sidebarOffsetTop = $(".sidebar-menu").offset().top;
        let scrollTop = sidebarOffsetTop;
        $(".sidebar").on("wheel", function (event) {
            let direction = event.originalEvent.deltaY;

            if (direction > 0) {
                scrollTop = scrollTop - 10;

                if (!interSectedLastItemOfElement) {
                    $(".sidebar-menu").css("top", `${scrollTop}px`);
                }
            } else {
                if (sidebarOffsetTop > scrollTop) {
                    interSectedLastItemOfElement = false;
                    scrollTop = scrollTop + 10;
                    $(".sidebar-menu").css("top", `${scrollTop}px`);
                }
            }
        });
        let current = location.pathname.split("/")[1];
        $(".sidebar-dropdown-menu li a").each(function () {
            let $this = $(this);

            if ($this.attr("href") == current) {
                $this.parents(".child-menu-list").addClass("mm-show");
                $this.parents(".sidebar-menu-item").addClass("mm-active");

                // scroll to selected menu item start

                let $container = $(".sidebar-menu");
                let $scrollTo = $this.parents(".sidebar-menu-item .mm-active");

            }
        });
    });

    // MetisMenu Active
    $(".sidebar-dropdown-menu").metisMenu();


    /*------------------------------------------------------------------
        3. Sidebar Toggle (Half Expand & Close)
    --------------------------------------------------------------------*/
    $(document).on("click", ".half-expand-toggle", function () {
        let scrollTop = $(".sidebar-menu").offset().top;
        $("#layout-wrapper").toggleClass("half-expand");
    });
    $(document).on("click", ".close-toggle", function () {
        $("#layout-wrapper").toggleClass("sidebar-expand");
    });



    /*------------------------------------------------------------------
        4. Add Duty Calendar Modal with Date Range
    --------------------------------------------------------------------*/
    identifyLastItemOfMenuElement.init();
    $(document).ready(function () {
        updateConfigText();

        function updateConfigText() {
            var options = {};
            if ($("#dateLimit").is(":checked")) options.dateLimit = { days: 7 };
            $("#config-text").val(
                "$('#demo').daterangepicker(" +
                JSON.stringify(options, null, "    ") +
                ", function(start, end, label) {\n  console.log(\"New date range selected: ' + start.format('YYYY-MM-DD') + ' to ' + end.format('YYYY-MM-DD') + ' (predefined range: ' + label + ')\");\n});"
            );
        }
        // Modal trigger — initialize when modal is opened
        $("#addDutyCalendarModal").on("shown.bs.modal", function () {
            var options = {};
            if ($("#dateLimit").is(":checked")) options.dateLimit = { days: 7 };

            $(".daterange-table-filter")
                .daterangepicker(options, function (start, end, label) {
                    console.log(
                        "New date range selected: " +
                        start.format("YYYY-MM-DD") +
                        " to " +
                        end.format("YYYY-MM-DD") +
                        " (predefined range: " +
                        label +
                        ")"
                    );
                })
                .click();
        });
    });


    /*------------------------------------------------------------------
        5. Stop Propagation of Dropdown Menus
    --------------------------------------------------------------------*/
    $("body").on("click", function (e) {
        if (
            !$(".dropdown-menu").is(e.target) &&
            $(".dropdown-menu").has(e.target).length === 0
        ) {
        } else {
            e.stopPropagation();
        }
    });


    /*------------------------------------------------------------------
        6. Bootstrap Tooltip Initialization
    --------------------------------------------------------------------*/
    $(document).ready(function () {
        $('[data-bs-toggle="tooltip"]').each(function () {
            new bootstrap.Tooltip(this);
        });
    });


    /*------------------------------------------------------------------
        7. Base URL Configuration
    -------------------------------------------------------------------*/
    var url = $('meta[name="base-url"]').attr("content");


    /*------------------------------------------------------------------
        8. CSRF Token Setup
    -------------------------------------------------------------------*/
    var _token = $('meta[name="csrf-token"]').attr("content");


    /*------------------------------------------------------------------
        9. Date Range Picker Hide/Show Logic
    --------------------------------------------------------------------*/
    window.onload = function () {
        $(".daterangepicker").css("display", "none");
    };
    $(".daterangepicker").on("click", function () {
        $(this).css("display", "block");
    });


    /*------------------------------------------------------------------
        10. SweetAlert2 Toast Setup
    -------------------------------------------------------------------*/
    if (typeof Swal !== 'undefined') {
        window.Toast = Swal.mixin({
            toast: true,
            position: "top",
            // position: "top-right",
            animation: false,
            iconColor: "white",

            showCloseButton: true,
            closeButtonHtml: '<i class="las la-times"></i>',
            customClass: {
                popup: "colored-toast",
                closeButton: "swal2-close-button"
            },
            showConfirmButton: false,
            timer: 1700,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener("mouseenter", Swal.stopTimer);
                toast.addEventListener("mouseleave", Swal.resumeTimer);
            },
        });
    } else {
        console.error('SweetAlert2 (Swal) library not loaded - Toast notifications will not work');
        // Provide a fallback Toast function
        window.Toast = {
            fire: function (options) {
                console.warn('Toast notification (fallback):', options.title);
                return Promise.resolve();
            }
        };
    }


    /*------------------------------------------------------------------
        11. Close All Existing Modals and Backdrops
    --------------------------------------------------------------------*/
    var modalClose = (event) => {
        $(".modal").remove();
        $(".modal-barkdrop").remove();
        $(".modal-backdrop").remove();
        $(".modal-open").removeClass("modal-open");
        $(".modal-backdrop").removeClass("modal-backdrop");
        $(".modal-backdrop").removeClass("modal-backdrop-open");
        $(".modal-backdrop").removeClass("show");
    };


    /*------------------------------------------------------------------
        12. Load Modal Content Dynamically via AJAX
    --------------------------------------------------------------------*/
    window.viewModal = (ur) => {
        modalClose();

        $.get(ur)
            .done(function (data) {
                if (typeof data === "object" && data.result === false) {
                    Toast.fire({
                        icon: "error",
                        title: data.message || "Something went wrong!",
                    });
                    return;
                }

                $(data).appendTo("body");
                $(".modal").modal("show");
            })
            .fail(function (xhr) {
                let message = "Something went wrong!";
                try {
                    const response = JSON.parse(xhr.responseText);
                    message = response.message || message;
                } catch (e) { }

                Toast.fire({
                    icon: "error",
                    title: message,
                });
            });
    };

    $(document).on("click", ".open-modal", function () {
        const url = $(this).data("url");
        viewModal(url);
    });


    /*------------------------------------------------------------------
        13. Select2 Initialization
    --------------------------------------------------------------------*/
    $(".select2").select2({
        placeholder: "Choose one",
        width: "100%",
    });

    $(function () {
        function formatText(icon) {
            return $(
                '<span><i class="' +
                $(icon.element).data("icon") +
                '"></i> ' +
                icon.text +
                "</span>"
            );
        }

        // select2 input with icon
        $(".select2-input-image").select2({
            width: "100%",
            marginBottom: "10px",
            templateSelection: formatText,
            templateResult: formatText,
        });

        // select2 input without image
        $(".select2-input").select2({
            width: "100%",
        });

        // select2 style
        $(".select2.select2-container").css({
            "margin-bottom": "10px",
        });

        $(".select2.select2-selection.select2-selection--single").addClass(
            "ot-input"
        );

        // remove default arrow and add custom arrow start

        $('b[role="presentation"]').hide();
        $(".select2-selection-arrow").append('<i class="las la-angle-down"></i>');

        $(".select2-selection-arrow").css({
            display: "flex",
            "align-items": "center",
            "justify-content": "center",
        });

        // remove default arrow and add custom arrow end
    });


    /*------------------------------------------------------------------
        14. Department Wise User Selection
    ---------------------------------------------------------------------*/
    function selectDepartmentUsers() {
        let department_id = $("#department").select2("val");
        $("#selected_department").val(department_id);
        $("#__user_id").select2({
            placeholder: "Choose User",
            ajax: {
                url: url + "/dashboard/user/get-all-user-by-dep-des",
                data: {
                    department_id: department_id,
                    _token: _token,
                },
                type: "POST",
                delay: 250,
                processResults: function (data) {
                    let users = data.data.users;
                    return {
                        results: $.map(users, function (item) {
                            return {
                                text: item.name,
                                id: item.id,
                            };
                        }),
                    };
                },
                cache: false,
            },
        });
    }



    /*------------------------------------------------------------------
        15. AJAX-powered Select2 for User Selection
    --------------------------------------------------------------------*/
    $("#user_id").select2({
        placeholder: $("#choose_employee_text").val(),
        placement: "bottom",
        ajax: {
            url: $("#get_custom_user_url").val(),
            dataType: "json",
            data: function (params) {
                return {
                    _token: _token,
                    term: params.term, // Pass the typed value as the 'term' parameter
                };
            },
            type: "POST",
            delay: 250,
            processResults: function (data) {
                return {
                    results: $.map(data, function (item) {
                        return {
                            text: item.name,
                            id: item.id,
                        };
                    }),
                };
            },
            cache: false,
        },
    });


    /*------------------------------------------------------------------
        16. AJAX-powered Select2 for Attendance Method
    --------------------------------------------------------------------*/
    $("#attendance_method").select2({
        placeholder: "Choose Attendance Method",
        placement: "bottom",
        ajax: {
            url: $("#get_attendance_method_data").val(),
            dataType: "json",
            data: {
                _token: _token,
            },
            type: "POST",
            delay: 250,
            processResults: function (data) {
                return {
                    results: $.map(data, function (item) {
                        return {
                            text: item.name,
                            id: item.id,
                        };
                    }),
                };
            },
            cache: false,
        },
    });


    /*------------------------------------------------------------------
        17. Load & Show Main Modal via AJAX
    --------------------------------------------------------------------*/
    window.mainModalOpen = (ur) => {
        modalClose();

        $.ajax({
            url: ur,
            method: "GET",
            success: function (data) {
                if (data === "fail") {
                    Toast.fire({
                        title: $("#something_wrong").val(),
                        icon: "error",
                    });
                } else {
                    $(data).appendTo("body");

                    // If Bootstrap 4
                    $(".modal").modal("show");

                    // If Bootstrap 5 (uncomment below instead)
                    // let modalEl = document.querySelector('.modal');
                    // let modal = new bootstrap.Modal(modalEl);
                    // modal.show();
                }
            },
            error: function (err) {
                if (err?.responseJSON?.message) {
                    Toast.fire({
                        iconColor: "white",
                        icon: "error",
                        title: err.responseJSON.message || "Something went wrong!",
                    });
                }
            },
        });
    };




    /*------------------------------------------------------------------
        18. Check-in via Geolocation API
    --------------------------------------------------------------------*/
    let check_url = null; // declared once
    window.checkIn = (url) => {
        check_url = url;

        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                attendanceStore,
                positionError,
                { timeout: 10000 }
            );
        } else {
            $("<div>")
                .text("Geolocation is not supported by this browser.")
                .appendTo("body");
        }
    };


    /*------------------------------------------------------------------
        19. Auto-hide Bootstrap Tooltips after Page Load
    --------------------------------------------------------------------*/
    $(document).ready(function () {
        setTimeout(function () {
            $('[data-toggle="tooltip"]').tooltip("hide", {
                animated: "fade",
                placement: "bottom",
                html: true,
            });
        }, 100);
    });


    /*------------------------------------------------------------------
        20. Initialize and Handle Date Range Picker
    --------------------------------------------------------------------*/
    var __date_range = {};
    $(function () {
        $("#daterange").daterangepicker(
            {
                showDropdowns: false,
                applyButtonClasses: "apply-btn",
                cancelButtonClasses: "cancel-btn",
                locale: {
                    cancelLabel: "Cancel",
                    applyLabel: "Set Data",
                    format: "YYYY-MM-DD",
                },

                ranges: {
                    Today: [moment(), moment()],
                    Yesterday: [moment().subtract(1, "days"), moment().subtract(1, "days")],
                    "Last 7 Days": [moment().subtract(6, "days"), moment()],
                    "Last 30 Days": [moment().subtract(29, "days"), moment()],
                    "This Month": [moment().startOf("month"), moment().endOf("month")],
                    "Last Month": [
                        moment().subtract(1, "month").startOf("month"),
                        moment().subtract(1, "month").endOf("month"),
                    ],
                },
                showCustomRangeLabel: true,
                alwaysShowCalendars: true,
                startDate: moment(),
                endDate: moment(),
                drops: "auto",
            },
            function (start, end) {
                __date_range = {
                    from: start.format("YYYY-MM-DD"),
                    to: end.format("YYYY-MM-DD"),
                };

                $("#daterangeWrapper").append(
                    `<input type="hidden" name="from" value="${start.format(
                        "YYYY-MM-DD"
                    )}">`
                );
                $("#daterangeWrapper").append(
                    `<input type="hidden" name="to" value="${end.format("YYYY-MM-DD")}">`
                );

                if ($("#daterange-input").length > 0) {
                    $("#daterange-input").change();
                }
            }
        );

        $("#daterange").on("cancel.daterangepicker", function (ev, picker) {
            picker.setStartDate(moment());
            picker.setEndDate(moment());
            __date_range = {
                from: "",
                to: "",
            };
            $("#daterange-input").val("");
            $("#daterange-input").trigger("change");
        });

        // cb(start, end);
    });


    /*------------------------------------------------------------------
        21. Single Date Picker for Start Date
    --------------------------------------------------------------------*/
    $(".s_date").daterangepicker({
        singleDatePicker: true,
        showDropdowns: true,
    });


    /*------------------------------------------------------------------
        22. Single Date Picker for Expire Date
    --------------------------------------------------------------------*/
    $(".expire-date").daterangepicker({
        singleDatePicker: true,
        showDropdowns: true,
        autoUpdateInput: false,
        locale: {
            cancelLabel: "Clear",
        },
    });


    /*------------------------------------------------------------------
        23. Set Formatted Date on Expire Date Picker Apply
    --------------------------------------------------------------------*/
    $(".expire-date").on("apply.daterangepicker", function (ev, picker) {
        $(this).val(picker.startDate.format("MM/DD/YYYY"));
    });


    /*------------------------------------------------------------------
        24. Single Time Picker Setup for .s_time Inputs
    --------------------------------------------------------------------*/
    $(function () {
        $(".s_time")
            .daterangepicker({
                timePicker: true,
                singleDatePicker: true,
                timePicker24Hour: $("#time_format").val() == "h" ? false : true,
                timePickerIncrement: 1,
                timePickerSeconds: true,
                locale: {
                    format: "HH:mm:ss",
                },
            })
            .on("show.daterangepicker", function (ev, picker) {
                picker.container.find(".calendar-table").hide();
            });
    });


    /*------------------------------------------------------------------
        25. AJAX Language Change on #change-user-lang Select
    --------------------------------------------------------------------*/
    const progress = document.querySelector("input[type=range]");
    $("#change-user-lang").on("change", function () {
        let selected_lang = $(this).val();
        $.ajax({
            url: $("#change_lang_url").val(),
            type: "POST",
            data: {
                lang: selected_lang,
                _token: _token,
            },
            success: function (data) {
                if (data.success) {
                    //page reload
                    location.reload();
                    toastr.success(data.message, "Success");
                } else {
                    toastr.error(data.message, "Error");
                }
            },
        });
    });


    /*------------------------------------------------------------------
        26. Initialize Select2 on .branch-select
    --------------------------------------------------------------------*/
    if ($(".branch-select").length > 0) {
        $select_branch = $(".branch-select").select2({});
        $select_branch
            .data("select2")
            .$container.addClass("language-select-container");
    }


    /*------------------------------------------------------------------
        27. File Uploader with Multiple Inputs
    --------------------------------------------------------------------*/
    document.addEventListener("DOMContentLoaded", function () {
        for (let i = 0; i < 20; i++) {
            const fileInput = document.getElementById(`fileBrouse${i}`);
            if (fileInput) {
                fileInput.addEventListener("change", function (event) {
                    const fileName = event.target.files[0]?.name; // Ensure file is selected
                    const placeholder = document.getElementById(`placeholder${i}`);
                    if (fileName && placeholder) {
                        placeholder.value = fileName; // Use `.value` instead of `.placeholder`
                    }
                });
            }
        }
    });


    /*------------------------------------------------------------------
        28. Restore Employee (SweetAlert2)
    --------------------------------------------------------------------*/
    window.RestoreEmployee = (url) => {
        Swal.fire({
            title: "Are you sure to restore this Employee?",
            icon: "success",
            showCancelButton: true,
            confirmButtonText: "Yes",
            cancelButtonText: "No",
            reverseButtons: true,
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `${url}`;
            }
        });
    };


    /*------------------------------------------------------------------
        29. No Close On Backdrop for Offcanvas
    --------------------------------------------------------------------*/
    $(document).ready(function () {
        $(".no-backdrop-close")
            .on({
                "show.bs.offcanvas": function () {
                    $(this).one("shown.bs.offcanvas", () => {
                        setTimeout(() => {
                            $(".offcanvas-backdrop")
                                .off("click.nbc")
                                .on("click.nbc", (e) => {
                                    e.preventDefault();
                                    e.stopImmediatePropagation();
                                    $(this).addClass("backdrop-blocked");
                                    setTimeout(() => $(this).removeClass("backdrop-blocked"), 200);
                                    return false;
                                });
                        }, 10);
                    });
                },
                "hidden.bs.offcanvas": () => $(".offcanvas-backdrop").off("click.nbc"),
                "hide.bs.offcanvas": function (e) {
                    if (
                        !$(this).data("manual-close") &&
                        !$(document.activeElement).closest(
                            '[data-bs-dismiss="offcanvas"], .btn-close'
                        ).length
                    ) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        $(this).addClass("backdrop-blocked");
                        setTimeout(() => $(this).removeClass("backdrop-blocked"), 200);
                        return false;
                    }
                },
            })
            .attr("data-bs-backdrop", "true");
        // Handle close button clicks
        $(document).on(
            "click",
            '.no-backdrop-close [data-bs-dismiss="offcanvas"], .no-backdrop-close .btn-close',
            function () {
                $(this).closest(".no-backdrop-close").data("manual-close", true);
                setTimeout(
                    () => $(this).closest(".no-backdrop-close").removeData("manual-close"),
                    100
                );
            }
        );
    });



    /*------------------------------------------------------------------
        30. Dynamic Custom Tooltip
    --------------------------------------------------------------------*/
    (function () {
        // Create tooltip
        const tooltip = document.createElement('div');
        tooltip.id = 'custom-tooltip';
        tooltip.innerHTML = `
        <div id="tooltip-image-wrapper" class="tooltip-image-wrapper" style="display: none;">
        <img id="tooltip-img" src="" alt="tooltip image" />
        <span id="tooltip-label" class="tooltip-label" style="display: none;"></span>
        </div>
        <div class="tooltip-box">
        <h3 id="tooltip-title"></h3>
        <p id="tooltip-description"></p>
        <a id="tooltip-link" href="#" target="_blank" style="display: none;">Learn More</a>
        </div>
    `;
        tooltip.style.display = 'none';
        document.body.appendChild(tooltip);

        const titleEl = tooltip.querySelector('#tooltip-title');
        const descEl = tooltip.querySelector('#tooltip-description');
        const linkEl = tooltip.querySelector('#tooltip-link');
        const imgEl = tooltip.querySelector('#tooltip-img');
        const labelEl = tooltip.querySelector('#tooltip-label');
        const imageWrapperEl = tooltip.querySelector('#tooltip-image-wrapper');

        let hideTimeout;

        document.querySelectorAll('.custom-tooltip-trigger').forEach(elem => {
            elem.addEventListener('mouseenter', () => {
                clearTimeout(hideTimeout);

                // Get all data attributes
                const title = elem.getAttribute('data-title');
                const desc = elem.getAttribute('data-description');
                const image = elem.getAttribute('data-image');
                const label = elem.getAttribute('data-label');
                const link = elem.getAttribute('data-link');

                // Set text content
                titleEl.textContent = title || '';
                descEl.textContent = desc || '';

                // Image logic
                if (image) {
                    imgEl.src = image;
                    imageWrapperEl.style.display = 'block';
                } else {
                    imageWrapperEl.style.display = 'none';
                }

                // Label logic
                if (label) {
                    labelEl.textContent = label;
                    labelEl.style.display = 'inline-block';
                } else {
                    labelEl.style.display = 'none';
                }

                // Link logic
                if (link) {
                    linkEl.href = link;
                    linkEl.style.display = 'inline-block';
                } else {
                    linkEl.style.display = 'none';
                }

                // Position tooltip
                const rect = elem.getBoundingClientRect();
                const scrollTop = window.scrollY || document.documentElement.scrollTop;
                const scrollLeft = window.scrollX || document.documentElement.scrollLeft;

                tooltip.style.display = 'block';
                tooltip.style.top = `${rect.bottom + scrollTop + 10}px`;
                tooltip.style.left = `${rect.left + scrollLeft}px`;
            });

            elem.addEventListener('mouseleave', () => {
                hideTimeout = setTimeout(() => {
                    tooltip.style.display = 'none';
                }, 150);
            });
        });

        // Keep tooltip open if hovered
        tooltip.addEventListener('mouseenter', () => clearTimeout(hideTimeout));
        tooltip.addEventListener('mouseleave', () => {
            tooltip.style.display = 'none';
        });

    })();

    /*------------------------------------------------------------------
        31. Mobile Filter Form Clone
    --------------------------------------------------------------------*/
    $('#mobileFilter').on('show.bs.offcanvas', function () {
        const $clonedForm = $('#tableSearchForm').children('form').clone(false, false);

        // Clean Select2 artifacts
        $clonedForm.find('select').each(function () {
            const $select = $(this);
            $select.removeClass('select2-hidden-accessible')
                .removeAttr('data-select2-id')
                .removeAttr('aria-hidden')
                .next('.select2').remove();
        });

        // // Inject the clone
        $('#cloneTableSearchForm').html($clonedForm);
        $('#cloneTableSearchForm').find('select').select2({
            dropdownParent: $('#mobileFilter')
        });
    });

    /*------------------------------------------------------------------
           32. Vanilla Datepicker
    --------------------------------------------------------------------*/
    $(document).ready(function () {
        if ($(".tyne-datepicker").length) {
            $(".tyne-datepicker").each(function () {
                const $elem = $(this);
                const DATE_FORMAT = "yyyy-mm-dd";
                const PICK_LEVEL = $elem.data("pick-level") || 0;

                let datepickerOptions = {
                    container: $elem.closest(".tyne-datepicker-container")[0],
                    inputClass: "form-control ot-form-control ot-input",
                    format: DATE_FORMAT,
                    autoclose: true,
                    todayHighlight: false,
                    language: "br",
                    weekStart: 1,
                    inline: true,
                    clearButton: true,
                    startDate: new Date(),
                    prevArrow:
                        '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>',
                    nextArrow:
                        '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>',
                };

                /** ------------------------------------------------------------------
                 * YEAR PICKER (pick-level = 3)
                 * ------------------------------------------------------------------ */
                if (PICK_LEVEL === 3) {
                    datepickerOptions.format = "yyyy";
                    datepickerOptions.startView = 2;
                    datepickerOptions.viewMode = 2;
                    datepickerOptions.minViewMode = 2;
                    datepickerOptions.maxViewMode = 2;
                    datepickerOptions.pickLevel = 2;
                }

                /** ------------------------------------------------------------------
                 * MONTH PICKER (pick-level = 2)
                 * Returns value: YYYY-MM
                 * ------------------------------------------------------------------ */
                if (PICK_LEVEL === 2) {
                    datepickerOptions.format = "yyyy-mm"; // return YYYY-MM
                    datepickerOptions.startView = 1;
                    datepickerOptions.viewMode = 1;
                    datepickerOptions.minViewMode = 1;
                    datepickerOptions.maxViewMode = 1;
                    datepickerOptions.pickLevel = 1;

                    // override onSelect after init
                    datepickerOptions.onSelect = (instance, date) => {
                        if (date) {
                            const year = date.getFullYear();
                            const month = String(date.getMonth() + 1).padStart(2, "0");
                            $elem.val(`${year}-${month}`);
                        }
                    };
                }

                const datepicker = new Datepicker(this, datepickerOptions);

                /** ------------------------------------------------------------------
                 * CLICK ON ICON TO TOGGLE DATEPICKER
                 * ------------------------------------------------------------------ */
                const $dateIcon = $elem.closest(".tyne-datepicker-container").find(".date-icon");
                if ($dateIcon.length) {
                    $dateIcon.on("click", function () {
                        if (datepicker.isOpen) {
                            datepicker.hide();
                        } else {
                            datepicker.show();
                        }
                    });
                }
            });
        }


        if ($(".tyne-datepicker-inline").length) {
            $(".tyne-datepicker-inline").each(function () {
                const $elem = $(this);
                const DATE_FORMAT = $elem.data("date-format") || "dd-mm-yyyy";
                const PICK_LEVEL = $elem.data("pick-level") || 0;
                const TITLE = $elem.data("title") || "Title here";
                const HIGHLIGHTED_DATES = $elem.data("highlighted-dates") || [];
                const WEEKEND_DATES = $elem.data("weekend-dates") || [];

                // Configure datepicker options based on pick level
                let datepickerOptions = {
                    container: $elem.closest(".tyne-datepicker-container")[0],
                    inputClass: "form-control ot-form-control ot-input",
                    format: DATE_FORMAT,
                    autoclose: true,
                    todayHighlight: false,
                    language: "br", // en, ar
                    weekStart: 1,
                    todayButton: true,
                    inline: true,
                    type: 'inline',
                    clearButton: true,
                    startDate: new Date(),
                    prevArrow:
                        '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>',
                    nextArrow:
                        '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>',
                };
                if (TITLE) {
                    datepickerOptions.title = TITLE;
                }
                if ((HIGHLIGHTED_DATES && HIGHLIGHTED_DATES.length > 0) || (WEEKEND_DATES && WEEKEND_DATES.length > 0)) {
                    const highlightDates = HIGHLIGHTED_DATES.map(date => {
                        const parts = date.split('-');
                        return new Date(parts[2], parts[1] - 1, parts[0]);
                    });
                    const weekendDates = WEEKEND_DATES.map(date => {
                        const parts = date.split('-');
                        return new Date(parts[2], parts[1] - 1, parts[0]);
                    });

                    datepickerOptions.beforeShowDay = function (date) {
                        const isHoliday = WEEKEND_DATES && WEEKEND_DATES.length > 0 && highlightDates.some(highlightDate =>
                            highlightDate.getTime() === date.getTime()
                        );
                        const isWeekend = WEEKEND_DATES && WEEKEND_DATES.length > 0 && weekendDates.some(weekendDate =>
                            weekendDate.getTime() === date.getTime()
                        );
                        const isMeeting = (!WEEKEND_DATES || WEEKEND_DATES.length === 0) && highlightDates.some(highlightDate =>
                            highlightDate.getTime() === date.getTime()
                        );

                        if (isHoliday) {
                            return {
                                enabled: true,
                                classes: 'holiday',
                                content: ''
                            };
                        } else if (isWeekend) {
                            return {
                                enabled: true,
                                classes: 'weekend',
                                content: ''
                            };
                        } else if (isMeeting) {
                            return {
                                enabled: true,
                                classes: 'highlighted',
                                content: ''
                            };
                        }
                        return true;
                    };
                }

                // If pick level is 3 (year only), configure for year view
                if (PICK_LEVEL === 3) {
                    datepickerOptions.format = "yyyy";
                    datepickerOptions.startView = 2;
                    datepickerOptions.viewMode = 2;
                    datepickerOptions.minViewMode = 2;
                    datepickerOptions.maxViewMode = 2;
                    datepickerOptions.pickLevel = 2;
                }
                if (PICK_LEVEL === 2) {
                    datepickerOptions.format = "mm";
                    datepickerOptions.startView = 1;
                    datepickerOptions.viewMode = 1;
                    datepickerOptions.minViewMode = 1;
                    datepickerOptions.maxViewMode = 1;
                    datepickerOptions.pickLevel = 1;
                }

                const datepicker = new Datepicker(this, datepickerOptions);
                const INITIAL_VALUE = $elem.attr('value');
                if (INITIAL_VALUE && INITIAL_VALUE.trim()) {
                    const dateParts = INITIAL_VALUE.split('-');
                    if (dateParts.length === 3) {
                        const initialDate = new Date(dateParts[2], dateParts[1] - 1, dateParts[0]);
                        if (!isNaN(initialDate.getTime())) {
                            datepicker.setDate(initialDate);
                        }
                    }
                }

                $elem.on('changeDate', function (e) {
                    if (WEEKEND_DATES && WEEKEND_DATES.length > 0) {
                        const selectedDate = e.detail.date;
                        const day = String(selectedDate.getDate()).padStart(2, '0');
                        const month = String(selectedDate.getMonth() + 1).padStart(2, '0');
                        const year = selectedDate.getFullYear();
                        const formattedDate = `${day}-${month}-${year}`;
                        return;
                    }
                    if (e.detail && e.detail.date) {
                        const selectedDate = e.detail.date;
                        const day = String(selectedDate.getDate()).padStart(2, '0');
                        const month = String(selectedDate.getMonth() + 1).padStart(2, '0');
                        const year = selectedDate.getFullYear();
                        const formattedDate = `${day}/${month}/${year}`;

                        const currentUrl = new URL(window.location.href);
                        currentUrl.searchParams.set('date', formattedDate);
                        window.location.href = currentUrl.toString();
                    }
                });

                $elem.on('click', '.clear-button', function (e) {
                    if (WEEKEND_DATES && WEEKEND_DATES.length > 0) {
                        return;
                    }

                    e.preventDefault();
                    const currentUrl = new URL(window.location.href);
                    currentUrl.searchParams.delete('date');
                    window.location.href = currentUrl.toString();
                });

                const $dateIcon = $elem.closest(".tyne-datepicker-container").find(".date-icon");
                if ($dateIcon.length) {
                    $dateIcon.on("click", function () {
                        if (datepicker.isOpen) {
                            datepicker.hide();
                        } else {
                            datepicker.show();
                        }
                    });
                }
            });
        }
    });

    /*------------------------------------------------------------------
           33. Time Function
    --------------------------------------------------------------------*/
    var userTimezone = $('meta[name="timezone"]').attr("content");
    function currentTimeUI() {
        let date = new Date();
        // Format with Intl API
        let options = {
            timeZone: userTimezone,
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: true
        };

        let formatter = new Intl.DateTimeFormat([], options);
        let parts = formatter.formatToParts(date);

        let hh = parts.find(p => p.type === "hour").value;
        let mm = parts.find(p => p.type === "minute").value;
        let ss = parts.find(p => p.type === "second").value;
        let session = parts.find(p => p.type === "dayPeriod").value.toUpperCase();

        $("#clock .session").text(session);
        $("#clock .hour").text(hh);
        $("#clock .minute").text(mm);
        $("#clock .second").text(ss);

        setTimeout(currentTimeUI, 1000);
    }
    currentTimeUI();


    /*------------------------------------------------------------------
        34. Copyable Icon
    --------------------------------------------------------------------*/
    $(document).on("click", ".copyable-icon", function () {
        const copyUrl = $(this).data("copy-url");
        if (copyUrl) {
            navigator.clipboard.writeText(copyUrl).then(() => {
                Toast.fire({
                    icon: 'success',
                    title: 'Copied to clipboard',
                    timer: 1500,
                })
            }).catch(err => {
                Toast.fire({
                    icon: 'error',
                    title: 'Failed to copy',
                    timer: 1500,
                })
            });
        }
    });


    /*------------------------------------------------------------------
        35. Get Translate File
    --------------------------------------------------------------------*/
    function get_translate_file() {
        $('#translate_form').empty();
        var file_name = $('#file_name').val();
        var id = $('#id').val();
        var translate_file = $('.translate_file').val();

        $.post(`${translate_file}`, {
            _token: $('meta[name="csrf-token"]').attr('content'),
            file_name: file_name,
            id: id
        }, function (data) {
            $('#translate_form').html(data);
            let translate_form = $('#translate_form').html();
        });
    }


    /*------------------------------------------------------------------
        36. Time Picker
    --------------------------------------------------------------------*/

    if ($(".tyne-timepicker").length) {
        $(".tyne-timepicker").each(function () {
            const $input = $(this);
            const $container = $input.closest('.tyne-timepicker-container');

            // Get data attributes or set defaults
            const TIME_FORMAT = $input.data('time-format') || 'h:mm p';
            const INTERVAL = $input.data('interval') || 15;
            const MIN_TIME = $input.data('min-time') || '00:00';
            const MAX_TIME = $input.data('max-time') || '23:59';
            const DEFAULT_TIME = $input.data('default-time') || 'now';
            const START_TIME = $input.data('start-time') || '00:00';
            const DYNAMIC = $input.data('dynamic') !== false;
            const DROPDOWN = $input.data('dropdown') !== false;
            const SCROLLBAR = $input.data('scrollbar') !== false;

            // Initialize timepicker
            $input.timepicker({
                timeFormat: TIME_FORMAT,
                interval: INTERVAL,
                minTime: MIN_TIME,
                maxTime: MAX_TIME,
                defaultTime: DEFAULT_TIME,
                startTime: START_TIME,
                dynamic: DYNAMIC,
                dropdown: DROPDOWN,
                scrollbar: SCROLLBAR
            });

            // Handle icon click
            const $timeIcon = $container.find('.date-icon');
            if ($timeIcon.length) {
                $timeIcon.on('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    $input.focus();
                    $input.timepicker('show');
                });
            }
        });
    }

    /*------------------------------------------------------------------
        37. Session Timeout Reloader
    --------------------------------------------------------------------*/
    window.addEventListener("load", function () {
        let inactivityTimer;
        let inactive = false;

        function startInactivityTimer() {
            clearTimeout(inactivityTimer);
            inactive = false;
            inactivityTimer = setTimeout(function () {
                inactive = true;
            }, 1800000);
        }

        function handleReturn() {
            if (inactive) {
                inactive = false;
                location.reload();
            }
            startInactivityTimer();
        }
        $(window).on("mousemove click keydown scroll focus", handleReturn);
        $(window).on("blur", startInactivityTimer);
        startInactivityTimer();
    });


    /*------------------------------------------------------------------
        38. Clear Cache
    --------------------------------------------------------------------*/
    window.clearAllIndexedDB = async function clearAllIndexedDB() {

        if ('indexedDB' in window) {
            const dbs = await indexedDB.databases();
            for (const db of dbs) {
                indexedDB.deleteDatabase(db.name);
            }
        }
    }

    /*------------------------------------------------------------------
        39. Fallback Image Placeholder
    --------------------------------------------------------------------*/
    window.addEventListener("load", function () {
        const placeholder = "/assets/images/avatars/default-fallback-image.png";

        document.querySelectorAll("img").forEach(img => {
            if (!img.complete || img.naturalWidth === 0) {
                img.src = placeholder;
            }
        });
    });

})(jQuery);
