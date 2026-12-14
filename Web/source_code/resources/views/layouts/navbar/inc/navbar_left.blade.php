<div class="header-content-left d-flex align-items-center gap-23">

    {{-- Arrow Toggle Buttons --}}
    <div class="arrow-toggle-sidebar">
        <button class="half-expand-toggle sidebar-toggle d-none d-lg-block p-0 bg-transparent">
            <div class="icon">
                <x-common.icons name="humberMenu" class="text-title" size="22" stroke-width="1.5" />
            </div>
        </button>
        <button class="close-toggle sidebar-toggle p-0 bg-transparent">
            <div class="icon">
                <x-common.icons name="humberMenu" class="text-title" size="22" stroke-width="1.5" />
            </div>
        </button>
    </div>

    {{-- Cache Clear --}}
    <a href="{{ route('cache.clear') }}" class="cache-btn icon icon-size-20 text-primary">
        <x-common.icons name="bag" class="" size="20" stroke-width="1.5" />
        <span class="text-primary d-none d-xl-block">{{ _trans('common.cache clear') }}</span>
    </a>

    {{-- Chat Bot --}}
    @if (isModuleActive('AIAssistant'))
        <a href="{{ route('ai-assistant.index') }}" class="icon text-22 text-title">
            <img src="{{ asset('assets/images/ai-assistant/bot2.gif') }}" alt="" width="45" height="45">
        </a>
    @endif
</div>
