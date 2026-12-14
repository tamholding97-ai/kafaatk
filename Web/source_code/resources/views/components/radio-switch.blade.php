@props([
    'checkId' => 'modal_check',
    'breakId' => 'modal_break',
    'leaveId' => 'modal_leave',
    'name' => 'place_mode',
])

<div class="form-group">
    <div class="place-switch">
        <div class="switch-field">

            {{-- Check --}}
            <input type="radio" id="{{ $checkId }}" name="{{ $name }}" value="1" checked="">
            <label for="{{ $checkId }}">
                <div class="icon icon-size-20">
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24"
                        fill="none">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10zM8.5 12h6">
                        </path>
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M12.5 15l3-3-3-3">
                        </path>
                    </svg>
                </div>
                <p class="on-half-expanded">{{ _trans('common.Check') }}</p>
            </label>

            {{-- Break --}}
            <input type="radio" id="{{ $breakId }}" name="{{ $name }}" value="0">
            <label for="{{ $breakId }}">
                <x-common.icons name="coffee" class="" size="20" stroke-width="1.5" />
                <p class="on-half-expanded">{{ _trans('common.Break') }}</p>
            </label>

            {{-- Leave --}}
            <input type="radio" id="{{ $leaveId }}" name="{{ $name }}" value="2">
            <label for="{{ $leaveId }}" class="hide-large-device">
                <div class="icon icon-size-20">
                    <x-common.icons name="login" class="" size="20" stroke-width="1.5"
                        class="rotate-180" />
                </div>
                <p class="on-half-expanded">{{ _trans('common.Leave') }}</p>
            </label>

        </div>
    </div>
</div>
