<script>
    $(document).ready(function () {
        $('#createDesignationForm').on('submit', function (e) {
            e.preventDefault();

            const $form = $(this);
            const formData = $form.serialize();

            $.ajax({
                url: $form.attr('action'),
                type: 'POST',
                data: formData,
                success: function (response) {
                    if (response.success) {
                        // Show success toast
                        Toast.fire({
                            icon: 'success',
                            title: 'Designation added successfully!'
                        });

                        // Add and select the new option
                        const newOption = new Option(response.data.title, response.data.id, true, true);
                        $('#designationId').append(newOption).trigger('change');

                        // Reset and close offcanvas
                        $form[0].reset();

                        const offcanvasEl = document.getElementById('designation_create');
                        if (offcanvasEl) {
                            let offcanvas = bootstrap.Offcanvas.getInstance(offcanvasEl);
                            if (!offcanvas) {
                                offcanvas = new bootstrap.Offcanvas(offcanvasEl);
                            }
                            offcanvas.hide();
                        }

                    } else {
                        // Show error toast
                        Toast.fire({
                            icon: 'error',
                            title: 'Failed to add designation.'
                        });
                    }
                },
                error: function (xhr) {
                    if (xhr.status === 422) {
                        const errors = xhr.responseJSON.errors;
                        let messages = Object.values(errors).map(err => err.join('<br>')).join('<br>');
                        Toast.fire({
                            icon: 'error',
                            title: messages,
                        });
                    } else {
                        Toast.fire({
                            icon: 'error',
                            title: 'Server error. Please try again.'
                        });
                    }
                },
            });
        });
    });
</script>
