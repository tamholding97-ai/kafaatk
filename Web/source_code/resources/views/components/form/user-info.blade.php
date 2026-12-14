@props([
    'image' => '',
    'name' => '',
    'id' => auth()->id(),
    'employeeId' => '',
    'designation' => '',
    'enabled' => true,
    'showImage' => true,
    'showEmployeeId' => true,
    'showDesignation' => true,
    'link' => null,
    'alt' => 'avatar',
])

<div class="user_info d-flex align-items-center gap-12 {{ !$enabled ? 'opacity-50' : '' }}">
    @if ($showImage)
        <div class="image-container">
            <img class="object-fit-cover object-p-top rounded-circle w-40 h-40" src="{{ $image }}" alt="{{ $alt }}">
        </div>
    @endif
    @if ($enabled)
        <a href="{{ $link ?? (hasPermission('profile_read') ? route('user.profile', ['id' => $id]) : 'javascript:void(0)') }}" class="attendant_content">
            <h4 class="attendant_name text-14 fw-semibold mb-0 text-nowrap">{{ $name }}</h4>
            @if ($showEmployeeId || $showDesignation)
                <div class="d-flex items-center gap-8 align-items-center">
                    @if ($showEmployeeId)
                        <span class="text-nowrap">{{ $employeeId }}</span>
                    @endif
                    @if ($showEmployeeId && $showDesignation)
                        <div class="horizontal-separator"></div>
                    @endif
                    @if ($showDesignation)
                        <span class="link">{{ $designation }}</span>
                    @endif
                </div>
            @endif
        </a>
    @else
        <div class="attendant_content">
            <h4 class="attendant_name text-14 fw-semibold mb-0 text-nowrap">{{ $name }}</h4>
            @if ($showEmployeeId || $showDesignation)
                <div class="d-flex items-center gap-8 align-items-center">
                    @if ($showEmployeeId)
                        <span class="text-nowrap">{{ $employeeId }}</span>
                    @endif
                    @if ($showEmployeeId && $showDesignation)
                        <div class="horizontal-separator"></div>
                    @endif
                    @if ($showDesignation)
                        <span class="link">{{ $designation }}</span>
                    @endif
                </div>
            @endif
        </div>
    @endif
</div>
