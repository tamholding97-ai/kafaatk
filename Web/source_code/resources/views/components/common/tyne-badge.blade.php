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
        'Resign' => 'warning',
        'custom' => 'primary',
        'new' => 'success',
        'urgent' => 'destructive',
        'info' => 'info',
        'secondary' => 'secondary',
        'warning' => 'warning',
        'danger' => 'destructive',
        'overdue' => 'destructive',
        // Tardy rule types
        'checkout' => 'destructive',
        'break' => 'warning',
        'checkin' => 'success',
    ],
    'status' => 'inactive',
    'variant' => null,
    'size' => null,
    'title' => null,
])

@php
    // Map old badge classes to new variant names
    $badgeClassMap = [
        'badge-primary' => 'primary',
        'badge-secondary' => 'secondary',
        'badge-success' => 'success',
        'badge-danger' => 'destructive',
        'badge-warning' => 'warning',
        'badge-info' => 'info',
        'badge-light' => 'secondary',
        'badge-dark' => 'secondary',
    ];

    // Extract variant from class if present
    $variantFromClass = null;
    foreach ($badgeClassMap as $oldClass => $newVariant) {
        if ($attributes->has('class') && str_contains($attributes->get('class'), $oldClass)) {
            $variantFromClass = $newVariant;
            break;
        }
    }

    // If variant is provided directly, use it, otherwise look it up in the data array
    $badgeVariant = $variant ?? ($variantFromClass ?? ($data[strtolower($status)] ?? 'primary'));

    // Add any additional classes based on size
    $classes = ['tyne-badge'];
    if ($size === 'icon') {
        $classes[] = 'icon';
    }
@endphp

<span {{ $attributes->merge(['class' => implode(' ', $classes)])->except(['variant']) }} variant="{{ $badgeVariant }}"
    @if ($size) size="{{ $size }}" @endif title="{{ $title }}"> {{ @$icon }}
    {{ $slot->isEmpty() ? ucfirst($status) : $slot }}
</span>
