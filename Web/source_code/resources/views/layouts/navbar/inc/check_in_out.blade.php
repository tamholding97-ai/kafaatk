<div class="header-control-item d-none d-md-flex">
    <div class="item-content d-flex align-items-center">

        <div class="mt-0 d-flex  align-items-between pe-auto cursor-pointer pointer " role="navigation"
            id="topbar_messages" aria-expanded="false">

            {{-- Check-in button --}}
            @if (!attendanceStatus('check_in') && !attendanceStatus('break'))
                <button type="button" id="demo" onclick="viewModal(`{{ route('attendance.checkin.modal') }}`)"
                    data-bs-placement="bottom" data-bs-title="{{ _trans('common.Check In') }}"
                    class="btn-primary-fill checkin d-flex align-items-center chckinout-btn">
                    <span class="flex-fill fw-semibold text-capitalize">{{ _trans('common.Check In') }}</span>
                    <span class="checkin-btn rotate-180 line-height-1">
                        <x-common.icons name="login2" class="line-height-1" size="18" stroke-width="1.8" />
                    </span>
                </button>
            @endif

            @if ((attendanceStatus('check_in') || attendanceStatus('break')) && !attendanceStatus('check_out'))
                <button type="button" onclick="viewModal(`{{ route('attendance.checkout.modal') }}`)"
                    data-bs-title="{{ _trans('common.Check Out') }}"
                    class="btn-primary-fill chckinout-btn  min-w-96 d-flex gap-8 align-items-center">

                    @if (attendanceStatus('break'))
                        <span class="flex-fill text-capitalize fw-semibold">{{ _trans('common.Break End') }}</span>
                    @else
                        <span class="flex-fill text-capitalize fw-semibold">{{ _trans('common.Check Out ') }}</span>
                    @endif
                    <span class="checkout-btn d-flex line-height-1">
                        <x-common.icons name="login2" class="line-height-1" size="18"
                            stroke-width="1.8" />
                    </span>
                </button>
            @endif
        </div>
    </div>
</div>
