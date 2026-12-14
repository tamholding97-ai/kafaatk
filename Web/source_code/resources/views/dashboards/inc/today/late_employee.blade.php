<div class="col-xxl-6 col-xl-6">
    <div class="ot-card h-calc">
        <h3 class="card-title d-flex align-items-center gap-10 mb-25">
            <span>{{ _trans('common.Today Late Employee') }}</span>
        </h3>
        <div class=" ">
            <div class="table-responsive  min-height-300 max-height-300 overflow-y-auto hide-scroll">
                <table class="table table-bordered" id="table">
                    <thead class="thead">
                        <tr>
                            <th>{{ _trans('common.Employee') }}</th>
                            <th>{{ _trans('common.Schedule Start') }}</th>
                            <th>{{ _trans('common.Checkin') }}</th>
                        </tr>
                    </thead>
                    <tbody class="tbody">
                        @forelse ($todayLates as $late)
                            <tr>
                                <td>
                                    <x-form.user-info :id="@$late->user->id" :image="getFilePath(@$late->user->image)" :name="$late->user->name" :showEmployeeId="false"
                                        :designation="@$late->user->department->title" />
                                </td>
                                <td>{{ formatTime(@$late->user->attendanceConfig->dutySchedules->first()->start_time) }}
                                </td>
                                <td>{{ formatTime(@$late->check_in) }}</td>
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
