@props([
    'data' => [
        'active' => 'success',
        'inactive' => 'destructive',
        'pending' => 'warning',
        'success' => 'success',
        'completed' => 'primary',
        'cancel' => 'destructive',
        'suspended' => 'destructive',
        'terminated' => 'destructive',
        'resign' => 'warning',
        'approved' => 'success',
        'rejected' => 'destructive',
        'info' => 'info',
        'yes' => 'success',
        'no' => 'destructive',
        'open' => 'success',
        'close' => 'destructive',
        'high' => 'success',
        'medium' => 'warning',
        'low' => 'destructive',
        'full' => 'destructive',
    ],
    'icon' => [],
    'status' => 'inactive',
    'class' => '',
    'title' => null,
])

@php
    // Resolved explicitly rather than with `@$data[...] ?? '...'`.
    //
    // A caller passing a status the default map does not know - "Main" from the
    // branches list, for one - emitted "Undefined array key" on every render.
    // Harmless to the output, but it fills the log with noise that hides real
    // errors, and it fires on any page that shows a badge.
    $badgeKey = lcfirst((string) ($status ?? ''));
    $badgeVariant = is_array($data) && array_key_exists($badgeKey, $data)
        ? $data[$badgeKey]
        : 'success';
    $badgeIcon = is_array($icon) ? ($icon[$status] ?? null) : null;
@endphp

<span class="tyne-badge {{ $class }}" variant="{{ $badgeVariant }}" {{ $attributes }}>
    @if ($badgeIcon)
        <x-common.icons :name="$badgeIcon" size="16" stroke-width="1.5" />
    @endif

    {{ formatTitleCase(@$status) }}
</span>
