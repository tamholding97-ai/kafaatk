"use strict";
var url = $("#url").length ? $("#url").val() : '';
var _token = $('meta[name="csrf-token"]').attr("content");

function breakBtnHold() {
    let duration = 1600,
        success = (button) => {
            //Success function
            $(".progress").hide();
            button.classList.add("success");
            const breakUrl = $("#breakStartEndUrl").val();
            if (breakUrl) {
                takeBreak(breakUrl);
            } else {
                console.error("Break URL not found");
            }
        };

    const buttons = document.querySelectorAll(".break-button-hold");
    if (!buttons.length) {
        return; // Exit if no buttons found
    }

    buttons.forEach((button) => {
        button.style.setProperty("--duration", duration + "ms");
        ["mousedown", "touchstart", "keypress"].forEach((e) => {
            button.addEventListener(e, (ev) => {
                if (
                    e != "keypress" ||
                    (e == "keypress" &&
                        ev.which == 32 &&
                        !button.classList.contains("process"))
                ) {
                    button.classList.add("process");
                    button.timeout = setTimeout(success, duration, button);
                }
            });
        });
        ["mouseup", "mouseout", "touchend", "keyup"].forEach((e) => {
            button.addEventListener(
                e,
                (ev) => {
                    if (e != "keyup" || (e == "keyup" && ev.which == 32)) {
                        button.classList.remove("process");
                        clearTimeout(button.timeout);
                    }
                },
                false
            );
        });
    });
}

// Initialize break button hold functionality if document is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', breakBtnHold);
} else {
    breakBtnHold();
}

var takeBreak = (url) => {
    $(".processing-overlay").show();

    $.ajax({
        type: "POST",
        url: url,
        data: {
            remark: $("#reason").val() || '',
        },
        success: function (data) {
            if (data?.success) {
                $(".processing-overlay").hide();
                if (typeof Toast !== 'undefined') {
                    Toast.fire({
                        icon: "success",
                        title: data.message,
                        timer: 1500,
                    });
                }
                setTimeout(function () {
                    location.reload();
                }, 1500);
            }
        },
        error: function (data) {
            $(".processing-overlay").hide();
            const errorMessage = data?.responseJSON?.message ?? "Something went wrong.";

            if (typeof Toast !== 'undefined') {
                Toast.fire({
                    icon: "error",
                    title: errorMessage,
                });
            } else {
                console.error("Break error:", errorMessage);
            }

            $(".progress").show();
            $("#break-button-hold").removeClass("success");
        },
    });
};
