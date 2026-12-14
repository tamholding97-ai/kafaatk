<div class="col-xxl-6 col-xl-6">
    <div class="ot-card h-calc">
        <h3 class="card-title d-flex align-items-center gap-10 mb-25">
            <span>{{ _trans('common.Today Early leave') }}</span>
        </h3>
        <div class=" ">
            <div class="table-responsive  min-height-300 max-height-300 overflow-y-auto hide-scroll">
                <table class="table table-bordered" id="table">
                    <thead class="thead">
                        <tr>
                            <th>{{ _trans('common.Employee') }}</th>
                            <th>{{ _trans('common.Schedule End') }}</th>
                            <th>{{ _trans('common.Checkin') }}</th>
                            <th>{{ _trans('common.Checkout') }}</th>
                            <th>{{ _trans('common.Stay') }}</th>
                        </tr>
                    </thead>
                    <tbody class="tbody">
                        @forelse ($todayEarlyLeaves as $earlyLeave)
                            <tr>
                                <td>
                                    <x-form.user-info :id="@$earlyLeave->user->id" :image="getFilePath(@$earlyLeave->user->avatar)" :name="@$earlyLeave->user->name" :showEmployeeId="false"
                                        :showDesignation="false" />
                                </td>
                                <td>{{ formatTime(@$earlyLeave->user->attendanceConfig->dutySchedules?->first()->end_time) }}
                                </td>
                                <td>{{ formatTime(@$earlyLeave->check_in) }}</td>
                                <td>{{ formatTime(@$earlyLeave->check_out) }}</td>
                                <td>{{ timeInHourMinutes(@$earlyLeave->stay_time) }}</td>
                            </tr>
                        @empty
                            <x-table.empty :colspan="10" />
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
