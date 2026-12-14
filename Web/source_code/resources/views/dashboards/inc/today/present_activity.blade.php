@foreach ($todayPresents ?? [] as $present)
    <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
        <a href="{{ route('user.profile', 'setting') }}" class="content m-0 p-0">
            <div class="user">
                <img src="{{ @$present->user->avatar }}" alt="trustedhrm" width="40">
                <div>
                    <strong>{{ @$present->user->name }}</strong><br />
                    <span>{{ @$present->user->department->title }}</span>
                </div>
            </div>

            <x-common.tyne-badge :data="['Absent' => @$present->variant]" status="Absent" :variant="@$present->variant" class="radius-6 fw-semibold">
                <x-common.icons name="time" size="16" stroke-width="1.5" />
                <span>{{ formatTime(@$present->check_in) }}</span>
            </x-common.tyne-badge>
        </a>
    </div>
@endforeach
