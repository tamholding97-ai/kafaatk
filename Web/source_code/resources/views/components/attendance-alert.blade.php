@props([
    'modal' => '',
])

@if ($isReasonRequired)
    <div class="my-3">
        <textarea name="reason" id="reason" data-modal="{{ $modal }}"
            class="form-control col-lg-12 col-md-12 late_or_early_reason{{ $modal }}" placeholder="Reason"
            style="display: none;">{{ old('reason') }}</textarea>
    </div>
@endif

<div class="p-3 bg-primary radius-8 mt-10">
    <div class="user-related-info">
        <div class="contents text-center d-flex align-items-center gap-8 flex-wrap justify-content-center">
            <x-common.icons name="time" class="text-subtitle" size="20" stroke-width="2" />

            <p class="paragraph text-16 text-sm-14 fw-semibold line-height-1 {{ $textColor }} mb-0">
                {{ $text }}

                @if ($type == 'break_end')
                    <span>{{ _trans('common.Break is running...') }}</span>
                @endif
            </p>
        </div>
    </div>
</div>
