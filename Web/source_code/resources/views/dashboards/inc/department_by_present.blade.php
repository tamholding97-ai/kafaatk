<div class="department-by-present ot-card off-filter-drop-shadow border h-calc">
    <h3 class="card-title d-flex align-items-center gap-10 mb-30">
        <span>{{ _trans('common.Department by Present') }}</span>
    </h3>
    <div
        class="department-by-present-content max-height-335 overflow-y-auto overflow-x-hidden hide-scroll mt-0 pt-20 d-flex flex-column gap-28">

        @forelse($departmentWiseAttendance ?? [] as $department)
            <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                    {{ _trans('common.' . $department['title']) }}
                </h6>
                <div class="progress progress custom-progress">
                    <div class="progress-bar" role="progressbar" style="width: {{ $department['percentage'] }}%;"
                        aria-valuenow="{{ $department['percentage'] }}" aria-valuemin="0" aria-valuemax="100">
                        <span class="total-present">{{ $department['present_employees'] }}</span>
                    </div>
                </div>
                <span class="total-employee">{{ $department['total_employees'] }}</span>
            </div>
        @empty
            <div class="text-center py-4">
                <p class="text-muted">{{ _trans('common.No department data available') }}</p>
            </div>
        @endforelse

    </div>
</div>
