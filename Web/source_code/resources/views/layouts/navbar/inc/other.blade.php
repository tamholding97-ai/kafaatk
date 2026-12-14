@if (hasPermission('note_read'))
    {{-- Sticky Note --}}
    <div class="header-control-item">
        <div class="item-content">
            <a href="{{ route('sticky-note.index') }}"
                class="{{ request()->routeIs('sticky-note.index') ? 'active' : '' }}">
                <x-common.icons name="notes6" class="text-subtitle" size="22" stroke-width="1.5" />
            </a>
        </div>
    </div>
@endif


@if (isModuleActive('LiveChat'))
    {{-- Live Chat --}}
    <div class="header-control-item">
        <div class="item-content position-relative">
            <span id="unread-notification"
                class="{{ ($liveChatUnreadMsg ?? 0) > 0 ? '' : 'd-none' }} notification-badge">
                {{ $liveChatUnreadMsg ?? 0 }}
            </span>
            <a href="{{ route('livechat.index') }}" class="{{ request()->routeIs('livechat.*') ? 'active' : '' }}">
                <x-common.icons name="chat6" class="text-subtitle" size="22" stroke-width="1.5" />
            </a>
        </div>
    </div>
@endif

@if (hasPermission('addons_read'))
    {{-- Addons --}}
    <div class="header-control-item">
        <div class="item-content">
            {{-- when this route is explore need to be add a class like active --}}
            <a href="{{ route('addons.index') }}" class="{{ request()->routeIs('addons.index') ? 'active' : '' }}">
                <x-common.icons name="grid" class="text-subtitle" size="20" stroke-width="1.5" />
            </a>
        </div>
    </div>
@endif
