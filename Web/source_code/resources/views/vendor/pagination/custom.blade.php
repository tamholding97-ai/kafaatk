@if ($paginator->hasPages())
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 my-3">
        <p class="small text-title m-0">
            {!! _trans('common.Showing') !!}
            <span class="fw-semibold text-primary">{{ $paginator->firstItem() }}</span>
            {!! _trans('common.to') !!}
            <span class="fw-semibold text-primary">{{ $paginator->lastItem() }}</span>
            {!! _trans('common.of') !!}
            <span class="fw-semibold text-primary">{{ $paginator->total() }}</span>
            {!! _trans('common.results') !!}
        </p>
        <nav>
            <ul class="pagination mb-0 justify-content-center align-items-center">

                {{-- Previous --}}
                <li class="page-item {{ $paginator->onFirstPage() ? 'disabled' : '' }}">
                    <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">
                        <x-common.icons name="arrow-left" class="text-title" size="18" stroke-width="1.5"/>
                    </a>
                </li>

                @php
                    $current = $paginator->currentPage();
                    $last = $paginator->lastPage();
                @endphp

                {{-- Always show first 2 pages --}}
                @for ($i = 1; $i <= 2; $i++)
                    @if ($i > $last)
                        @break
                    @endif
                    <li class="page-item {{ $current == $i ? 'active' : '' }}">
                        <a class="page-link" href="{{ $paginator->url($i) }}">{{ $i }}</a>
                    </li>
                @endfor

                {{-- Left ... if current > 5 --}}
                @if ($current > 5)
                    <li class="page-item disabled"><span class="page-link">
                            <x-common.icons name="arrow_left" class="text-secondary-soft " size="20" stroke-width="1.5"/>
                        </span></li>
                @endif

                {{-- Middle dropdown replacing middle pages --}}
                @if ($last > 6)
                    <li class="page-item select2-h-30">
                        <select class="form-select form-select-sm select2" onchange="window.location.href=this.value"
                                style="width: auto;">
                            @for ($i = 3; $i <= $last - 2; $i++)
                                <option value="{{ $paginator->url($i) }}" {{ $i == $current ? 'selected' : '' }}>
                                    Page {{ $i }}
                                </option>
                            @endfor
                        </select>
                    </li>
                @endif

                {{-- Right ... if current < last - 4 --}}
                @if ($current < $last - 4)
                    <li class="page-item disabled"><span class="page-link">
                            <i class="las la-ellipsis-h"></i>
                        </span></li>
                @endif

                {{-- Always show last 2 pages --}}
                @for ($i = $last - 1; $i <= $last; $i++)
                    @if ($i <= 2)
                        @continue
                    @endif
                    <li class="page-item {{ $current == $i ? 'active' : '' }}">
                        <a class="page-link" href="{{ $paginator->url($i) }}">{{ $i }}</a>
                    </li>
                @endfor

                {{-- Next --}}
                <li class="page-item {{ !$paginator->hasMorePages() ? 'disabled' : '' }}">
                    <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">
                        <x-common.icons name="arrow_right" class="text-title" size="18" stroke-width="1.5"/>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
@endif
