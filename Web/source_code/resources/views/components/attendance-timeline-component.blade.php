@props([
    'details' => false,
])


{{-- Attendance Timeline Component --}}
<div class="single-days-time-log">
    <div class="d-flex align-items-center justify-content-between gap-10 {{ @$details ? 'mb-10' : 'mb-20' }}">
        @if (!@$details)
            <h5 class="card-title mb-0">
                {{ date('Y-m-d', strtotime($row->date ?? now()->format('Y-m-d'))) === date('Y-m-d') ? _trans('common.Today') : date('d M, Y', strtotime($row->date ?? @$row->check_in)) }}
            </h5>
        @endif
        @if (@$details)
            <div class="d-flex align-items-center gap-10">
                <img src="{{ @$row->user->avatar }}"
                    alt="" class="rounded-circle object-fit-cover" width="40" height="40">
                <div class="div">
                    <h5 class="card-title text-14 mb-0">
                        {{ @$row->user->name }}
                    </h5>
                    <div class="text-subtitle">
                        <span class="text-primary">{{ date('Y-m-d', strtotime($row->date ?? @$row->check_in)) === date('Y-m-d') ? _trans('common.Today') : date('d M, Y', strtotime($row->date ?? @$row->check_in)) }}</span>
                        | {{ @$row->user->designation->title }}
                    </div>
                </div>
            </div>
        @endif
        <span class="fw-semibold">{{ _trans('common.Total In Time') }} : <span
                class="text-success">{{ @$totalWorking }}</span></span>
    </div>
    <div class="attendance-summary p-3 border off-filter-drop-shadow radius-8">
        <div class="time-section check-in">
            <strong>{{ @$row->check_in == null ? '-' : formatTime(date('H:i:s', strtotime(@$row->check_in))) }}</strong>
            <span>{{ _trans('common.Check In') }}</span>
        </div>
        <span class="line-style2"></span>

        <div class="flex-fill">
            <div class="timeline pl-0 flex w-full pt-0 bg-primary p-0">
                @if (count($timeline) > 0)
                    @foreach ($timeline as $log)
                        <div class="time-slot block cursor-pointer {{ $log['class'] }}"
                            style="width: {{ $log['percent'] }}%;" data-bs-toggle="tooltip" data-bs-placement="top"
                            title="{{ $log['title'] . ' : ' . $log['start_time'] . ' to ' . $log['end_time'] }}">
                            {{ Str::limit($log['title'], max(1, floor($log['percent'])), '...') }}
                        </div>
                    @endforeach
                @else
                    <div class="block bg-primary-soft w-100" ata-bs-toggle="tooltip" data-bs-placement="top"
                        title="{{ _trans('common.No data') }}">
                        <div class="d-flex align-items-center gap-10">
                            <span class="text-title">{{ _trans('common.No Data') }}</span>
                        </div>
                    </div>
                @endif
            </div>

            <div class="time-labels flex justify-between text-xs mt-2">
                @foreach ($times as $time)
                    <span>{{ $time }}</span>
                @endforeach
            </div>
        </div>

        <span class="line-style2"></span>
        <div class="time-section check-out">
            <strong>{{ @$row->check_out ? formatTime(date('H:i:s', strtotime(@$row->check_out))) : '-' }}</strong>
            <span>{{ _trans('common.Check Out') }}</span>
        </div>
        <span class="line-style2 d-none d-xl-block"></span>
        <div class="time-section duration d-none d-xl-block">
            <strong>{{ $duration }}</strong>
            <span>{{ _trans('common.Work Duration') }}</span>
        </div>
    </div>
</div>
{{-- /Attendance Timeline Component --}}
