<div class="checkout-modal modal lead-modal d-none" id="cameraModal" aria-labelledby="modalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content data">
            <div class="modal-header modal-header-style">
                <h5 class="modal-title text-white">{{ _trans('common.Capture Selfie') }} </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
                    <i class="las la-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div id="cameraError" class="alert alert-danger d-none"></div>
                <video id="videoPreview" autoplay playsinline width="100%" class="rounded"></video>
                <canvas id="snapshotCanvas" style="display:none;"></canvas>

                <div class="modal-footer border-0 m-0 pb-0 p-0 mt-3">
                    <button type="button" class="btn-cancel-soft"
                            data-bs-dismiss="modal">{{ _trans('common.Closed') }}
                    </button>
                    <button id="captureBtn" class="btn-primary-fill">{{ _trans('common.Capture') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>
