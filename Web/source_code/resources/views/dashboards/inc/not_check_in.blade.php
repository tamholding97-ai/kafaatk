<div class="not-checked-in ot-card off-filter-drop-shadow border h-calc">
    <h3 class="card-title d-flex align-items-center gap-10">
        <span>{{ _trans('common.Not Checked In') }}</span>
    </h3>
    <div class="timeline max-height-335 overflow-y-auto hide-scroll mt-0 p-0 min-w-auto mb-0">
        @foreach ($todayAbsents ?? [] as $absent)
            <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                <a href="{{ route('user.profile', 'setting') }}" class="content m-0 p-0">
                    <div class="user">
                        <img src=" {{ $absent->avatar }}" alt="trustedhrm" width="40">
                        <div>
                            <strong>{{ $absent->name }}</strong><br />
                            <span>{{ @$absent->department->title }}</span>
                        </div>
                    </div>
                    <x-common.tyne-badge :data="['Absent' => 'destructive']" :status="'Absent'" variant="destructive" />
                </a>
            </div>
        @endforeach
    </div>
</div>
