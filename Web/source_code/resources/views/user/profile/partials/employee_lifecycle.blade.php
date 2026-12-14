<div class="row g-x-60 g-y-40">
    <div class="col-xxl-8 col-xl-7 col-lg-6">
        <h3 class="card-title d-flex align-items-center gap-10 mb-25">
            employee lifecycle
        </h3>
        <div class="timeline ml-100 ml-lg-0 pb-0">
            {{-- Steps --}}
            @foreach ($employeeLifecycle ?? [] as $timeline)
                <div class="timeline-entry">
                    <span class="timeline-date">{{ formatDate($timeline->created_at) }}</span>
                    <div class="timeline-content">
                        <h4>{{ $timeline->key }}</h4>
                        @foreach ($timeline->data as $key => $value)
                            <p>{{ $key }} : {{ $value ?? 'N/A' }}</p>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
