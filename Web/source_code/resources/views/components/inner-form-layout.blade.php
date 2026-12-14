@props([
    'title' => null,
    'modalId' => null,
    'permission' => null
])

@if ($permission == null || hasPermission($permission))

    <div class="{{ hasPermission('note_read') ? 'col-xxl-3 col-xl-4 col-lg-6 d-xl-block d-none' : 'col-xxl-3 col-xl-4 col-lg-6 d-xl-block d-none' }}">
        <div class="ot-card h-88vh over-flow-hidden position-relative">
            <h5 class="card-title">{{ $title }}</h5>
            <div id="slot">
                {{ $slot }}
            </div>
        </div>
    </div>
    
    {{-- Mobile Device Edit & Create --}}
    <div class="offcanvas offcanvas-end offcanvas_select2 over-flow-hidden d-xl-none d-block no-backdrop-close" tabindex="-1"
        id="{{ $modalId }}" aria-labelledby="offcanvasRightLabel">
        <div class="offcanvas-header">
            <h5 id="offcanvasRightLabel" class="mb-0">{{ $title }}</h5>
            @if (!request()->has('id'))
                <button type="button" class="btn-close btn-canvas text-reset" data-bs-dismiss="offcanvas"
                    aria-label="Close"></button>
            @endif
        </div>

        <div class="offcanvas-body" id="offcanvas-body"></div>
    </div>
    {{-- / Mobile Device Edit & Create --}}

    @push('script')
        <script>
            $(function() {
                var $offcanvas = $('#{{ $modalId }}');
                var $offcanvasBody = $('#offcanvas-body');

                function appendClonedForm() {
                    const $clonedForm = $('#slot').children('form').clone(false, false);

                    $clonedForm.find('select').each(function() {
                        $(this)
                            .removeClass('select2-hidden-accessible')
                            .removeAttr('data-select2-id')
                            .removeAttr('aria-hidden')
                            .next('.select2').remove();
                    });

                    $offcanvasBody.html($clonedForm);

                    $offcanvasBody.find('select').select2({
                        dropdownParent: $offcanvasBody
                    });
                }

                $offcanvas.on('show.bs.offcanvas', function() {
                    appendClonedForm();
                });

                $offcanvas.on('hide.bs.offcanvas', function() {
                    $offcanvasBody.html('');
                });


                @if ((request()->has('id') || $errors->any()) && isset($modalId))
                    const offcanvasEl = document.getElementById('{{ $modalId }}');
                    if (offcanvasEl && window.getComputedStyle(offcanvasEl).display !== 'none') {
                        const offcanvasInstance = new bootstrap.Offcanvas(offcanvasEl);
                        offcanvasInstance.show();
                        appendClonedForm();
                    }
                @endif
            });
        </script>
    @endpush
@endif
