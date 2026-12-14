<div class="modal fade" id="awardModal" tabindex="-1" aria-labelledby="awardModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-transparent">
            <div class="modal-body">
                <div class="award-wrapper">
                    <div class="award-content">
                        <button type="button" class="btn-close-award" data-bs-dismiss="modal">X</button>


                        <div class="award-image-wrapper">
                            <img src="{{ Module::asset('employeerewards:award.png') }}" class="award-bg" alt="award">

                            <!-- User Image -->
                            <img src="" id="awardUserImage" class="award-user-img">
                        </div>

                        <p class="pera" id="awardType"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $.ajax({
            url: "{{ route('award.unseen') }}",
            type: "GET",
            dataType: "json",
            success: function(response) {
                if (response.success && response.data) {
                    if (response.data.id) {
                        $("#awardType").text(response.data.type);
                        $("#awardDetailsId").data("award-id", response.data.id);

                        // Update View Details button link
                        let awardViewRoute = "{{ route('award.view', ':id') }}".replace(':id',
                            response
                            .data.id);
                        $("#awardDetailsId").attr("href", awardViewRoute);
                        $('#awardUserImage').attr('src', response.data.image);

                        // Show the modal
                        $('#awardModal').modal('show');
                    }
                }
            },
            error: function(xhr, status, error) {
                console.error("AJAX Error:", error);
            }
        });
    });

    $(document).on("click", "#awardDetailsId", function(e) {
        e.preventDefault();

        let awardId = $(this).data("award-id");
        $('#awardModal').modal('hide');

        $.ajax({
            url: "{{ route('award.seen') }}",
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                id: awardId
            },
            dataType: "json",
            success: function(response) {
                if (response.success) {
                    window.location.href = $("#awardDetailsId").attr("href");
                }
            },
            error: function(xhr, status, error) {
                console.error("Error marking award as seen:", error);
            }
        });
    });
</script>
