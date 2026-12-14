@php
    $colors = ['text-primary', 'text-success', 'text-warning', 'text-danger', 'text-info'];
@endphp
<div class="row">
    <div class="col-lg-12">
        <div class="ot-card">
            <div class="d-flex justify-content-start align-items-center gap-2 mb-20"><span><x-common.icons
                        name="timer_circle" class="text-primary" size="20" stroke-width="2" /></span>
                <span class="card-title text-title mb-0">{{ _trans('common.Leave Summary') }}</span>
            </div>
            <div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20">
                @foreach ($leaveSummary as $key => $leave)
                    @php
                        $colorClass = $colors[$loop->index % count($colors)];
                    @endphp
                    <div class="user-related-info-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <h6 class="title {{ $colorClass }} text-20 fw-bold mb-8">
                                {{ $leave['remaining_days'] . '/' . $leave['assigns_days'] }}</h6>
                            <p class="paragraph mb-0 text-title text-14 text-capitalize fw-semibold">
                                {{ $leave['type'] }}</p>
                            <p class="paragraph text-14 text-subtitle text-capitalize  mb-0 ">
                                {{ $leave['status'] }} | {{ $leave['role'] }}
                            </p>
                        </div>
                    </div>
                    @if (!$loop->last)
                        <span class="line-style d-none d-sm-block"></span>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
</div>
