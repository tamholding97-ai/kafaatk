@props([
    'class' => '',
    'title' => '',
    'icon' => 'chart-analytics',
    'value' => '',
])

<div class="d-flex align-items-start gap-15 {{ $class }}">
    <x-common.icons name="{{ $icon }}" class="text-subtitle flex-shrink-0 mt-1" size="20" stroke-width="1.5" />
    <span class="on-half-expanded fw-medium">
        <span class="text-subtitle fw-regular line-height-1">{{ _trans('common.' . $title) }}</span><br>
        <span class="text-capitalize text-14 fw-semibold line-height-1">{{ $value ?? 'N/A' }}</span>
    </span>
</div>
