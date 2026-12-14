/*------------------------------------------------------------------------------------------------------------------
    Index Of JS File
--------------------------------------------------------------------------------------------------------------------
    @Version            : 1.0.0
    @Application Name   : Trusted HRM
    @Application Author : Trusted HRM

    1. initialize leave, app setup, and role management
    2. App Screen Setup (Enable/Disable via AJAX)
    3. Calculate time difference between start and end datetime
    4. Show employee selection section when a department is selected
    5. Hide "select employee" message when a user is selected
    6. Print a specific div content

--------------------------------------------------------------------------------------------------------------------
    End-of JS File
--------------------------------------------------------------------------------------------------------------------*/

(function ($) {
    "use strict";

    var url = $("#url").length ? $("#url").val() : '';
    var _token = $('meta[name="csrf-token"]').attr("content");
    /*---------------------------------------------------------------------
        1. initialize leave, app setup, and role management
    ----------------------------------------------------------------------*/
    $(document).ready(function () {

        let break_time = $("#break_time").length ? $("#break_time").val() : null;
        if (break_time) {
            var today = new Date();
            var current_date =
                today.getFullYear() + "-" + (today.getMonth() + 1) + "-" + today.getDate();
            let current_server_time = new Date().toLocaleTimeString('en-GB', { hour12: false });
            calculateTime(current_date, break_time, current_date, current_server_time);
        }

        /*------------------------------------------------------------------
            2. App Screen Setup (Enable/Disable via AJAX)
        --------------------------------------------------------------------*/
        $(".setup_switch").on("change", function () {
            var id = $(this).data("id");
            var name = $(this).data("name");
            var status = $(this).is(":checked");
            $.ajax({
                url: $("#appScreenSetupUpdate").val(),
                type: "POST",
                data: {
                    id: id,
                    name: name,
                    status: status,
                },
                success: function (data) {
                    if (data.status === 200) {
                        if (typeof toastr !== 'undefined') {
                            toastr.success(data.message, "Success");
                        } else if (typeof Toast !== 'undefined') {
                            Toast.fire({ icon: "success", title: data.message });
                        }
                    } else {
                        if (typeof toastr !== 'undefined') {
                            toastr.error(data.message, "Error");
                        } else if (typeof Toast !== 'undefined') {
                            Toast.fire({ icon: "error", title: data.message });
                        }
                    }
                },
                error: function (data) {
                    const errorMessage = data?.responseJSON?.message ?? "An error occurred";
                    if (typeof Toast !== 'undefined') {
                        Toast.fire({
                            icon: "error",
                            title: errorMessage,
                        });
                    } else {
                        console.error("Setup error:", errorMessage);
                    }
                },
            });
        });

    });


    /*--------------------------------------------------------------------------------------
        3. Calculate time difference between start and end datetime
    ----------------------------------------------------------------------------------------*/
    function calculateTime(start_date, start_time, end_date, end_time) {
        //get values
        var valuestart = start_time;
        var valuestop = end_time;
        //create date format
        var start = new Date(start_date + " " + valuestart);
        var timeStart =
            start_date +
            " " +
            start.getHours() +
            ":" +
            start.getMinutes() +
            ":" +
            start.getSeconds();
        var timeStart = Date.parse(timeStart) / 1000;

        var end = new Date(end_date + " " + valuestop);
        var timeEnd =
            end_date +
            " " +
            end.getHours() +
            ":" +
            end.getMinutes() +
            ":" +
            end.getSeconds();
        var timeEnd = Date.parse(timeEnd) / 1000;

        var hourDiff = timeEnd - timeStart;
        return "diff :" + hourDiff;
    }

    /*-------------------------------------------------------------------------
        4. Show employee selection section when a department is selected
    --------------------------------------------------------------------------*/
    $("#department").on("change", function () {
        let employee_required = $("#visit_employee");
        employee_required.removeClass("d-none");
    });

    /*-------------------------------------------------------------------------
        5. Hide "select employee" message when a user is selected
    --------------------------------------------------------------------------*/
    $("#__user_id").on("change", function () {
        let employee_select_msg = $("#employee_select_msg");
        if (this.value != null) {
            employee_select_msg.addClass("d-none");
        }
    });


    /*-------------------------------------------------------------------------
        6. Print a specific div content
    --------------------------------------------------------------------------*/
    function printDiv(printable_div) {
        var divToPrint = document.getElementById(printable_div);

        var newWin = window.open("", "Print-Window");

        newWin.document.open();

        newWin.document.write(
            '<html><body onload="window.print()">' +
            divToPrint.innerHTML +
            "</body></html>"
        );

        newWin.document.close();

        setTimeout(function () {
            newWin.close();
        }, 10);
    }

})(jQuery);
