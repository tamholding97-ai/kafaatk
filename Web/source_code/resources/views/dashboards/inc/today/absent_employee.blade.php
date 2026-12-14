<div class="col-xxl-8 col-xl-6">
    <div class="ot-card h-calc">
        <h3 class="card-title d-flex align-items-center gap-10 mb-25">
            <span>{{ _trans('common.Today Absent Employee') }}</span>
        </h3>
        <div class="table-responsive min-height-300 max-height-400 overflow-y-auto hide-scrolls">
            <table class="table table-bordered" id="table">
                <thead class="thead">
                    <tr class="sticky-column">
                        <th>{{ _trans('common.Employee') }}</th>
                        <th>{{ _trans('common.Shift') }}</th>
                        <th>{{ _trans('common.Duty Time') }}</th>
                    </tr>
                </thead>
                <tbody class="tbody">
                    @foreach ($todayAbsent as $absent)
                        <tr>
                            <td>
                                <x-form.user-info :id="$absent?->id" :image="getFilePath(@$absent?->image)" :name="$absent?->name" :showEmployeeId="false"
                                    :designation="$absent?->department?->title" />
                            </td>
                            <td>
                                <div class="d-flex flex-column align-items-start gap-1">
                                    <span
                                        class="info-status ">{{ @$absent->attendanceConfig->dutySchedules->first()->shift }}</span>
                                </div>
                            </td>
                            <td>
                                {{ formatTime(@$absent->attendanceConfig->dutySchedules->first()->start_time) }} -
                                {{ formatTime(@$absent->attendanceConfig->dutySchedules->first()->end_time) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
