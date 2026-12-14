@extends('layouts.app')
@section('title', @$title)
@section('content')
    <x-container :title="$title" buttonTitle="Back" buttonRoute="{{ route('payrolls.index') }}">

        <div class="row">
            <div class="col-lg-8">
                <form method="POST" action="{{ route('payrolls.update', ['id' => $salaryGenerate->id]) }}" class="">
                    @csrf
                    @method('PUT')

                    <div class="row g-y-16">
                        <x-form.input type="text" column="col-lg-6" name="title" label="Payroll Title" :value="$salaryGenerate->title"
                            :required="true" />

                        <x-form.select column="col-lg-6" label="Status" name="status" :required="true">
                            <option value="draft"
                                {{ old('status', @$salaryGenerate->status) == 'draft' ? 'selected' : '' }}>
                                {{ _trans('common.Draft') }}</option>
                            <option value="approved"
                                {{ old('status', @$salaryGenerate->status) == 'approved' ? 'selected' : '' }}>
                                {{ _trans('common.Approved') }}</option>
                            <option value="rejected"
                                {{ old('status', @$salaryGenerate->status) == 'rejected' ? 'selected' : '' }}>
                                {{ _trans('common.Rejected') }}</option>
                        </x-form.select>

                        <x-form.textarea column="col-lg-12" name="note" label="Note" :value="$salaryGenerate->note" />

                        <x-form.checkbox name="force_generated"
                            label="Force Genarated ( If salary generate before the month ends, the system will automatically calculate the remaining working days as present. )"
                            :checked="$salaryGenerate->force_generated" column="col-lg-12" />

                        <x-form.button></x-form.button>
                    </div>
                </form>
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
    </x-container>
@endsection
