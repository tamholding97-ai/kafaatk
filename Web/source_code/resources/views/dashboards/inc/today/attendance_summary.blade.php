<div class="row g-y-16 mb-16">
    <div class="col-lg-12">
        <div class="ot-card">
            <h3 class="card-title d-flex align-items-center gap-10 mb-25">
                <div class="icon icon-size-22 text-primary line-height-1">
                    <x-common.icons name="calendar" class="text-primary" size="20" stroke-width="1.5" />
                </div>
                <span>{{ _trans('common.Today Attendance Summary') }}</span>
            </h3>

            <div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20">
                @php
                    $summaryItems = [
                        ['value' => $totalEmployee, 'label' => _trans('common.Today Scheduled')],
                        ['value' => $lateCount, 'label' => _trans('common.Today Late')],
                        ['value' => $absentCount, 'label' => _trans('common.Today Absence')],
                        ['value' => $presentCount, 'label' => _trans('common.Today Present')],
                        ['value' => $pendingLeaveCount, 'label' => _trans('common.Pending Leave')],
                        ['value' => $earlyLeaveCount, 'label' => _trans('common.Early Leave')],
                        ['value' => $leaveCount, 'label' => _trans('common.Today Leave')],
                    ];
                @endphp

                @foreach ($summaryItems as $item)
                    <div class="user-related-info-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <h6 class="title fw-bold mb-6 text-18">{{ $item['value'] }}</h6>
                            <p class="paragraph text-14 mb-0 text-subtitle fw-semibold text-capitalize">{{ $item['label'] }}</p>
                        </div>
                    </div>
                    @if (!$loop->last)
                        <span class="line-style"></span>
                    @endif
                @endforeach

            </div>
        </div>
    </div>
</div>


