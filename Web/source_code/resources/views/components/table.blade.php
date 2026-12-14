@props([
    'defaultOption' => true,
    'exportOption' => true,
    'bulkAction' => true,
    'bulkActionOptions' => ['active', 'inactive', 'delete'],
    'bulkActionModel' => null,
    'searchBox' => true,
    'searchButton' => true,
    'searchPlaceholder' => _trans('common.Enter keyword..'),
    'searchButtonTitle' => _trans('common.Search'),
    'buttonTitle' => _trans('common.create'),
    'buttonRoute' => '',
    'buttonType' => 'link',
    'modalId' => '',
    'permission' => 'create',
    'tableResponsive' => true,
    'class' => '',
    'filterClearRoute' => '',
    'paginationSize' => [10, 25, 50, 100, 500, 1000],
])

@php
    $excludedParams = ['id', 'limit', 'page'];
    $hasOtherQueryParams = collect(request()->query())
        ->reject(function ($value, $key) use ($excludedParams) {
            return in_array($key, $excludedParams) || is_null($value) || $value === '';
        })
        ->isNotEmpty();

    $filterClearRoute = $filterClearRoute ? $filterClearRoute : url()->current();
@endphp
<!-- toolbar table start -->

<!-- assing bulk action route for bulk action js -->
<input type="hidden" id="bulkActionRoute" value="{{ route('bulk.action') }}">

<div
    class="table-toolbar d-flex flex-wrap gap-2 flex-xl-row justify-content-start justify-content-xxl-between align-content-center pb-3">
    {{-- Desktop Device Table Filter --}}
    <div class="align-self-center d-none d-xl-flex d-flex">
        <div class="d-flex flex-wrap gap-2 flex-lg-row justify-content-center align-content-center gap-lg-20">
            <!-- Show Per Page -->
            <!-- Search -->
            <div class="align-self-center w-lg-100 d-flex align-items-center gap-1 flex-wrap" id="tableSearchForm">
                <form action="" method="get" class="d-flex align-baseline flex-wrap gap-2 gap-lg-20 mb-0">
                    @if (!empty($paginationSize))
                        <div class="max-width-100 w-lg-100">
                            <select class="form-select select2-input ot-input " id="entries" name="limit">
                                @foreach ($paginationSize as $size)
                                    <option value="{{ $size }}"
                                        {{ request('limit') == $size ? 'selected' : '' }}>
                                        {{ $size }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    @if ($searchBox)
                        <div class="search-box d-flex position-relative w-lg-100">
                            <input class="form-control radius-4" value="{{ request('search') }}"
                                placeholder="{{ $searchPlaceholder }}" name="search" autocomplete="off">
                            <span class="icon">
                                <x-common.icons name="search1" class="text-subtitle" size="18" stroke-width="2" />
                            </span>
                        </div>
                    @endif

                    {{-- Show others filter from component --}}
                    <div class="w-lg-100 d-flex align-items-center gap-2 flex-wrap">
                        {{ $filters ?? '' }}
                    </div>

                    @if ($hasOtherQueryParams)
                        <a href="{{ $filterClearRoute }}" class="btn-cancel-soft px-3 text-18 d-none d-xl-block"
                            title="{{ _trans('common.Clear filters') }}">
                            <i class="las la-times"></i>
                        </a>
                    @endif

                    @if ($searchButton)
                        <button type="submit"
                            class="btn-primary-fill d-none d-xl-block">{{ $searchButtonTitle }}</button>
                    @endif


                    {{-- Form Buttons --}}
                    <div class="position-absolute bottom-0 end-0 start-0 border-top pt-0 bg-white d-block d-xl-none">
                        <div class="mx-3 d-flex gap-3 justify-content-end pt-16 pb-16">

                            @if ($hasOtherQueryParams)
                                <a href="{{ url()->current() }}" class="btn-cancel-soft px-3 text-18"
                                    title="{{ _trans('common.Clear filters') }}">
                                    <i class="las la-times"></i>
                                </a>
                            @endif
                            @if ($searchButton)
                                <button type="submit" class="btn-primary-fill">
                                    <x-common.icons name="search1" class="" size="16"
                                        stroke-width="2" />{{ $searchButtonTitle }}</button>
                            @endif
                        </div>
                    </div>

                    <input type="hidden" name="view" value="{{ request('view') }}">
                </form>
            </div>

            <!-- Dropdown Action -->
            @if ($bulkAction)
                <div class="align-self-center d-flex">
                    <div class="dropdown dropdown-action">
                        <button type="button" class="btn-dropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="las la-ellipsis-h"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <h4
                                class="text-16 text-title mb-18 fw-semibold border-0 border-bottom pb-10 border-style-dashed">
                                Bulk Action
                            </h4>
                            @if (in_array('active', $bulkActionOptions))
                                <li>
                                    <a class="dropdown-item" href="#"
                                        onclick="tableAction('active', `{{ $bulkActionModel }}`)">

                                        <div class="d-flex align-items-center gap-8">
                                            <x-common.icons name="arrow_up" class="text-subtitle" size="20"
                                                stroke-width="1.5" />
                                            {{ _trans('common.Activate') }}
                                        </div>
                                        <span class="count text-16">0</span>
                                    </a>
                                </li>
                            @endif
                            @if (in_array('inactive', $bulkActionOptions))
                                <li>
                                    <a class="dropdown-item" href="#"
                                        onclick="tableAction('inactive', `{{ $bulkActionModel }}`)">

                                        <div class="d-flex align-items-center gap-8">
                                            <x-common.icons name="ShieldSlash" class="text-title" size="18"
                                                stroke-width="1.5" />
                                            {{ _trans('common.Inactive') }}
                                        </div>
                                        <span class="count text-16">0</span>
                                    </a>
                                </li>
                            @endif
                            @if (in_array('delete', $bulkActionOptions))
                                <li>
                                    <a class="dropdown-item" href="#"
                                        onclick="tableAction('delete', `{{ $bulkActionModel }}`)">
                                        <div class="d-flex align-items-center gap-8">
                                            <x-common.icons name="trash" class="text-title" size="18"
                                                stroke-width="1.5" />
                                            {{ _trans('common.Delete') }}
                                        </div>
                                        <span class="count text-16">0</span>
                                    </a>
                                </li>
                            @endif

                            @if (in_array('approved', $bulkActionOptions))
                                <li>
                                    <a class="dropdown-item" href="#"
                                        onclick="tableAction('approved', `{{ $bulkActionModel }}`)">
                                        <div class="d-flex align-items-center gap-8">
                                            <x-common.icons name="plus3" class="text-subtitle" size="20"
                                                stroke-width="1.5" />
                                            {{ _trans('common.Approved') }}
                                        </div>
                                        <span class="count text-16">0</span>
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </div>
                </div>
            @endif
        </div>
    </div>
    {{-- /Desktop Device Table Filter --}}

    <div class="d-flex align-items-center gap-10 ">

        {{-- Mobile  Filter --}}
        <a href="" class="btn-primary-outline d-xl-none d-flex" data-bs-toggle="offcanvas"
            data-bs-target="#mobileFilter">
            <x-common.icons name="filter" class="" size="20" stroke-width="1.5" />
            <span class="d-nonse d-md-inline">{{ _trans('common.Filter') }}</span>
        </a>
        {{-- /Mobile  Filter --}}


        {{-- Right side buttons --}}
        @if (isset($rightButtons) && !empty($rightButtons))
            <div class="w-lg-100 d-flex align-items-center gap-2 flex-wrap ">
                {{ $rightButtons ?? '' }}
            </div>
        @endif
        {{-- /Right side buttons --}}

        {{-- Export --}}
        @if ($exportOption)
            <x-table.export />
        @endif
        {{-- /Export --}}

        {{-- Create --}}
        @if (hasPermission($permission))
            @if ($buttonType == 'modal')
                <button class="btn-primary-fill d-block d-xl-none" type="button" data-bs-toggle="offcanvas"
                    data-bs-target="#{{ $modalId }}" aria-controls="{{ $modalId }}">
                    <x-common.icons name="plus" class="" size="20" stroke-width="2" />
                    <span class="d-nones d-md-inline">{{ $buttonTitle }}</span>
                </button>
            @else
                @if (!blank($buttonRoute))
                    @if (strtolower($buttonTitle) !== 'back')
                        <a href="{{ $buttonRoute }}" class="btn-primary-fill">
                            <x-common.icons name="plus" class="" size="20" stroke-width="2" />
                            <span class="d-nones d-md-inline">{{ $buttonTitle }}</span>
                        </a>
                    @endif
                @endif
            @endif
        @endif
        {{-- /Create --}}

    </div>
    {{-- / Create & Export --}}

</div>

<!-- Toolbar table end -->
@if ($tableResponsive ?? true)
    <div class="table-responsive min-height-300 {{ $tableResponsiveClass ?? '' }} {{ $class }}">
        {{ $slot }}
    </div>
@else
    <div class="{{ $class }}">
        {{ $slot }}
    </div>
@endif

<div class="ot-pagination">
    {{ $pagination ?? '' }}
</div>

{{-- Update pagination size --}}
@push('script')
    <script>
        $(document).ready(function() {
            $('#entries').on('change', function() {
                var limit = $(this).val();
                var url = "{{ url()->current() }}";
                if (limit) {
                    url += "?limit=" + limit;
                }
                window.location.href = url;
            });
        });
    </script>
@endpush
