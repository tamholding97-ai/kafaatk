(function ($) {
    "use strict";

    /*--------------------------------
        Update Count
    --------------------------------*/
    function updateCount() {
        let count = $(".column_id:checked").length;
        $(".dropdown-menu .count").text(`(${count})`);
    }

    $("#all_check").on("change", function () {
        $(".column_id").prop("checked", $(this).prop("checked"));
        updateCount();
    });

    $(document).on("change", ".column_id", function () {
        if ($(".column_id:checked").length === $(".column_id").length) {
            $("#all_check").prop("checked", true);
        } else {
            $("#all_check").prop("checked", false);
        }
        updateCount();
    });

    /*--------------------------------
        Bulk Action Click
    --------------------------------*/
    function tableAction(action, model) {
        let selectedIds = $(".column_id:checked").map(function () {
            return $(this).val();
        }).get();

        if (selectedIds.length === 0) {
            Toast.fire({
                icon: 'warning',
                title: 'Please select at least one row!'
            });
            return;
        }

        Swal.fire({
            title: 'Are you sure?',
            text: 'You want to perform this action on selected records?',
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: 'Yes',
            cancelButtonText: 'Cancel',
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
        }).then((result) => {
            if (!result.isConfirmed) return;

            const route = $('#bulkActionRoute').val();

            $.post(route, {
                model: model,
                action: action,
                ids: selectedIds,
            })
            .done(function (response) {

                if (response.status === 'success') {
                    Toast.fire({
                        icon: 'success',
                        title: response.message
                    });
                    location.reload();
                } else {
                    Toast.fire({
                        icon: 'error',
                        title: response.message
                    });
                }

            })
            .fail(function (xhr) {

                let errorMsg = "Something went wrong!";

                if (xhr.responseJSON && xhr.responseJSON.message) {
                    if (!xhr.responseJSON.message.toLowerCase().includes("sqlstate")) {
                        errorMsg = xhr.responseJSON.message;
                    }
                }

                Toast.fire({
                    icon: 'error',
                    title: errorMsg
                });

            });

        });
    }

    // Expose tableAction to global scope for inline onclick handlers
    window.tableAction = tableAction;

})(jQuery);
