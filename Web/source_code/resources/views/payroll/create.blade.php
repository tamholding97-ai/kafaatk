@extends('layouts.app')
@section('title', @$title)
@section('content')
    <div class="row g-y-16 mb-16">
        <div class="col-lg-8">
            <x-container :title="@$title" buttonTitle="Back" buttonRoute="{{ route('payrolls.index') }}">
                <form action="{{ route('payrolls.store') }}" class="row g-y-20" method="POST">
                    @csrf

                    <div class="row g-y-16">
                        <x-form.input type="text" column="col-lg-6" name="title" label="Payroll Title" :value="old('title')"
                            :required="true" />

                        <x-form.select column="col-lg-6" label="Department" name="department_id" :required="true">
                            <option value="">{{ _trans('common.Select') }}</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>{{ $department->title }}
                                </option>
                            @endforeach
                        </x-form.select>

                        <x-form.select column="col-lg-6" label="Payslip Type" name="payslip_type" :required="true">
                            <option value="monthly" @selected(old('payslip_type') == 'monthly')>
                                {{ _trans('common.Monthly') }}
                            </option>
                            <option value="weekly" @selected(old('payslip_type') == 'weekly')>
                                {{ _trans('common.Weekly') }}
                            </option>
                            <option value="daily" @selected(old('payslip_type') == 'daily')>
                                {{ _trans('common.Daily') }}
                            </option>
                        </x-form.select>

                        <x-form.tyne-datepicker comumnId="month_field" column="col-lg-6" name="month" label="Month"
                            placeholder="Select a Month" data-pick-level="2"
                            value="{{ old('month', now()->format('Y-m')) }}" />

                        <x-form.input comumnId="week_field" column="col-lg-6" type="week" name="week" label="Week"
                            placeholder="Select a week" :value="old('week', now()->isoFormat('GGGG-[W]WW'))" />

                        <x-form.tyne-datepicker comumnId="date_field" column="col-lg-6" type="date" name="date"
                            label="{{ _trans('common.Date') }}" value="{{ old('date', now()->format('Y-m-d')) }}" />

                        <x-form.textarea column="col-lg-12" name="note" label="Note" :value="old('note')" />

                        <x-form.checkbox name="force_generated"
                            label="Force Genarated ( If salary generate before the month ends, the system will automatically calculate the remaining working days as present. )"
                            column="col-lg-12" />

                        <x-form.button></x-form.button>
                    </div>

                </form>
            </x-container>
        </div>
        <div class="col-lg-4">
            <div class="ot-card">
                <h5 class="card-title mb-20">{{ _trans('common.Generation Guidelines') }}</h5>
                <div class="what-happens-bg  p-18 radius-8 mb-16">
                    <h4 class="text-title text-16 font-weight-600">{{ _trans('common.What happens next?') }}</h4>

                    <ul class="list-bullet px-4 text-subtitle space-y-12 mb-0 mt-16 text-14">
                        <li>{{ _trans('common.Payroll data will be calculated') }}</li>
                        <li>{{ _trans('common.Employee records will be processed') }}</li>
                        <li>{{ _trans('common.Payslips will be generated') }}</li>
                        <li>{{ _trans('common.Notifications will be sent') }}</li>
                    </ul>
                </div>
                <div class="processing-bg  p-18 radius-8 mb-16">
                    <h4 class="text-title text-16 font-weight-600">{{ _trans('common.Processing Time') }}</h4>

                    <ul class="list-bullet px-4 text-subtitle space-y-12 mb-0 mt-16 text-14">
                        <li>{{ _trans('common.Typical processing time is 5-10 minutes depending on the number of employees') }}
                        </li>
                    </ul>
                </div>
                <div class="quick-tips-bg  p-18 radius-8">
                    <h4 class="text-title text-16 font-weight-600">{{ _trans('common.Quick Tips') }}</h4>

                    <ul class="list-bullet px-4 text-subtitle space-y-12 mb-0 mt-16 text-14">
                        <li>{{ _trans('common.Use descriptive titles for easy identification') }}</li>
                        <li>{{ _trans('common.Double check the date range') }}</li>
                        <li>{{ _trans('common.Review department selection carefully') }}</li>
                        <li>{{ _trans('common.Add notes for future reference') }}</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script>
        $(document).ready(function() {

            function toggleFields() {
                let type = $('select[name="payslip_type"]').val();

                if (type === 'monthly') {
                    $('#month_field').show();
                    $('#week_field').hide();
                    $('#date_field').hide();
                } else if (type === 'weekly') {
                    $('#month_field').hide();
                    $('#week_field').show();
                    $('#date_field').hide();
                } else {
                    // if you want to show single date picker for any other type
                    $('#month_field').hide();
                    $('#week_field').hide();
                    $('#date_field').show();
                }
            }

            // On page load
            toggleFields();

            // On change
            $('select[name="payslip_type"]').on('change', function() {
                toggleFields();
            });
        });
    </script>
@endpush
