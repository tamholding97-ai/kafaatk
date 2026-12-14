<div class="appointment-schedule ot-card border off-filter-drop-shadow h-calc">
    <h3 class="card-title d-flex align-items-center gap-10">
        <span>{{ _trans('common.Meeting Schedule') }}</span>
    </h3>
    <div class="timeline max-height-300 overflow-y-auto hide-scroll mt-0 p-0">
        @forelse ($meetings ?? [] as $meeting)
            <div class="timeline-item">
                <div class="time">
                    {{ formatTime($meeting->start_at) }}<br><span>{{ $meeting->date }}</span>
                </div>
                <div class="circle"></div>
                <div class="content">
                    <div class="user">

                        <div>
                            <strong>{{ $meeting->title }}</strong><br />
                            <span>{{ $meeting->location }}</span>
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
