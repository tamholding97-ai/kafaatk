<div id="General-0">
    <fieldset class="form-group mb-5">
        <div class="row">
            <div class="col-md-12">

                <div class="form-group row">
                    <label class="col-sm-3 text-capitalize">{{ _trans('common.Working Days') }}</label>
                    <div class="col-sm-9">
                        {{ $monthlySummary['working_days'] }}
                    </div>
                </div>
                <hr>
                <div class="form-group row">
                    <label class="col-sm-3 text-capitalize">{{ _trans('common.Present') }}</label>
                    <div class="col-sm-9">
                        {{ $monthlySummary['present'] }}
                    </div>
                </div>
                <hr>
                <div class="form-group row">
                    <label class="col-sm-3 text-capitalize">{{ _trans('common.Work Time') }}</label>
                    <div class="col-sm-9">
                        {{ $monthlySummary['work_time'] }}
                    </div>
                </div>
                <hr>
                <div class="form-group row">
                    <div class="col-md-3">{{ _trans('common.Absent') }}</div>
                    <div class="col-md-9">
                        {{ $monthlySummary['absent'] }}
                    </div>
                </div>
                <hr>
                <div class="form-group row">
                    <div class="col-md-3">{{ _trans('common.On Leave') }}</div>
                    <div class="col-md-9">
                        {{ $monthlySummary['total_leave'] }}
                    </div>
                </div>
                <hr>
                <div class="form-group row">
                    <div class="col-md-3">{{ _trans('common.On Time') }}</div>
                    <div class="col-md-9">
                        {{ $monthlySummary['total_on_time_in'] }}
                    </div>
                </div>
                <hr>
                <div class="form-group row">
                    <div class="col-md-3">{{ _trans('common.Early') }}</div>
                    <div class="col-md-9">
                        {{ $monthlySummary['total_early_in'] }}
                    </div>
                </div>
                <hr>
                <div class="form-group row">
                    <div class="col-md-3">{{ _trans('common.Late') }}</div>
                    <div class="col-md-9">
                        {{ $monthlySummary['total_late_in'] }}
                    </div>
                </div>
                <hr>

                <div class="form-group row">
                    <div class="col-md-3">{{ _trans('common.Left Timely') }}</div>
                    <div class="col-md-9">
                        {{ $monthlySummary['total_left_timely'] }}
                    </div>
                </div>
                <hr>
                <div class="form-group row">
                    <div class="col-md-3">{{ _trans('common.Left Early') }}</div>
                    <div class="col-md-9">
                        {{ $monthlySummary['total_left_early'] }}
                    </div>
                </div>
                <hr>
                <div class="form-group row">
                    <div class="col-md-3">{{ _trans('common.Left Later') }}</div>
                    <div class="col-md-9">
                        {{ $monthlySummary['total_left_later'] }}
                    </div>
                </div>
            </div>
        </div>
    </fieldset>
</div>
