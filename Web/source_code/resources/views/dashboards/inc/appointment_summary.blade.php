<div class="appointment-schedule ot-card off-filter-drop-shadow border h-calc">
    <h3 class="card-title d-flex align-items-center gap-10">
        <span>{{ _trans('common.Appointment Schedule') }}</span>
    </h3>
    <div class="timeline max-height-300 overflow-y-auto hide-scroll mt-0 p-0">
        @forelse ($appointments ?? [] as $appointment)
            <div class="timeline-item">
                <div class="time">
                    {{ formatTime(@$appointment->start_time) }}<br><span>{{ $appointment->date }}</span>
                </div>
                <div class="circle"></div>
                <div class="content">
                    <div class="user">

                        <div>
                            <strong>{{ $appointment->title }}</strong><br />
                            <span>{{ $appointment->location }}</span>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="no-data-found-wrapper text-center mt-40">
                <img src="{{ asset('assets/images/empty.png') }}" alt="trustedhrm" class="mb-primary empty-table">
            </div>
        @endforelse
    </div>
</div>
