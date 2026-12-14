@props([
    'title' => '',
    'class' => 'mb-3',
    'cardClass' => 'h-calc',
    'id' => '',
    'style' => '',
    'tag' => 'div',
    'attributes' => [],
    'permission' => 'create',

    'buttonTitle' => 'Create',
    'buttonRoute' => '',
    'buttonType' => 'link',
    'modalId' => '',
])

<div class="ot-card {{ $cardClass }}">
    <div class="d-flex justify-content-between align-items-center flex-wrap {{ $class }}">
        <div class="card-title d-flex gap-10 align-items-center mb-0 flex-wrap">

            {{ @$beforeTitle }}

            @if (strtolower($buttonTitle) === 'back')
                <a href="{{ $buttonRoute }}" class="line-height-1">
                    <span class="action-icon rounded-circle" variant="primary" size="icon">
                        <x-common.icons name="arrow-left" class="text-white" size="18" stroke-width="1.5" />
                    </span>
                </a>
            @endif

            <span>{{ @$title }}</span>

            {{ @$afterTitle }}
        </div>

        <div class="d-flex gap-2">
            @if (hasPermission($permission))
                @if ($buttonType == 'modal')
                    <button class="btn-primary-fill d-xl-none d-block" type="button" data-bs-toggle="offcanvas"
                        data-bs-target="#{{ $modalId }}" aria-controls="{{ $modalId }}">
                        <x-common.icons name="plus" class="" size="20" stroke-width="2" />
                        <span class="d-none d-md-inline">{{ $buttonTitle }}</span>
                    </button>
                @else
                    @if (!blank($buttonRoute))
                        @if (strtolower($buttonTitle) !== 'back')
                            <a href="{{ $buttonRoute }}" class="btn-primary-fill">
                                <x-common.icons name="plus" class="" size="20" stroke-width="2" />
                                <span class="d-none d-md-inline">{{ $buttonTitle }}</span>
                            </a>
                        @endif
                    @endif
                @endif
            @endif
            {{ @$tableButtons }}
        </div>
    </div>

    {{ $slot }}
</div>


<div class="offcanvas offcanvas-end offcanvas_select2 over-flow-hidden" tabindex="-1" id="mobileFilter"
    aria-labelledby="mobileFilterLabel">
    <div class="offcanvas-header">
        <h5 id="mobileFilterLabel" class="mb-0">Filter</h5>
        <button type="button" class="btn-close btn-canvas text-reset" data-bs-dismiss="offcanvas"
            aria-label="Close"></button>
    </div>
    <div class="offcanvas-body" id="cloneTableSearchForm"></div>
</div>
