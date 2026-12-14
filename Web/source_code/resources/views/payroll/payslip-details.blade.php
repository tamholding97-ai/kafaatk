@extends('layouts.app')

@section('title', @$title)

@section('content')
    <div class="row">
        {{-- Payslip --}}
        <div class="col-lg-6 mx-auto">
            <div class="ot-card mb-3">
                <div class="text-center">
                    <div class="d-flex justify-content-center">
                        <a href="{{ route('staff.dashboard') }}" class="img-tag sidebar_logo">
                            <img class="full-logo" src="{{ @globalSetting('logo', 'brand') }}" alt="logo">
                        </a>
                    </div>
                    <p class="text-subtitle text-14 fw-normal text-capitalize mb-0">
                        {{ globalSetting('company_address', 'brand') }}
                    </p>
                </div>
                <div class="border-bottom border-primary mb-20 mt-20 w-full"></div>
                <div class="title_text text-center">
                    <h3 class="text-title text-30 fw-semibold text-capitalize mb-16">{{ _trans('common.Pay Slip') }}</h3>
                </div>
                <div class="d-flex justify-content-between mb-24">
                    <span class="text-subtitle text-14 fw-normal text-capitalize">
                        {{ _trans('common.Pay Slip Number : ') }} {{ $payslip->uuid }}
                    </span>
                    <span class="text-subtitle text-14 fw-normal text-capitalize">
                        {{ _trans('common.Date : ') }} {{ formatDate(now()) }}
                    </span>
                </div>

                <div class="d-flex justify-content-between bg-primary p-16 mb-20">
                    <h4 class="text-20 font-semibold text-capitalize mb-0">
                        {{ _trans('common.Bank Nme:') }} {{ @$payslip->user->salaryConfig->bank_name }}
                    </h4>
                    <h4 class="text-20 font-semibold text-capitalize mb-0">
                        {{ _trans('common.Account Number : ') }} {{ @$payslip->user->salaryConfig->bank_account }}
                    </h4>
                </div>
                {{-- employee information --}}
                <h3 class="text-title text-20 fw-semibold text-capitalize mb-20">
                    {{ _trans('common.Employee Information') }}
                </h3>

                <div class="row mb-24">
                    <div class="col-md-6">
                        <div class="employee-information">
                            <div class="info_item mb-10">
                                <span class="text-subtitle text-14 fw-normal text-capitalize d-block mb-10">
                                    <strong>{{ _trans('common.Employee ID : ') }}</strong>
                                    {{ @$payslip->user->employee_id }}
                                </span>
                            </div>
                            <div class="info_item mb-10">
                                <span class="text-subtitle text-14 fw-normal text-capitalize d-block mb-10">
                                    <strong>{{ _trans('common.Employee Name : ') }}</strong>
                                    {{ @$payslip->user->name }}
                                </span>
                            </div>
                            <div class="info_item mb-10">
                                <span class="text-subtitle text-14 fw-normal text-capitalize d-block mb-10">
                                    <strong>{{ _trans('common.Department : ') }}</strong>
                                    {{ @$payslip->user->department->title }}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="employee-information">
                            <div class="info_item mb-16">
                                <span class="text-subtitle text-14 fw-normal text-capitalize d-block mb-10">
                                    <strong>{{ _trans('common.Designation : ') }}</strong>
                                    {{ @$payslip->user->designation->title }}
                                </span>
                            </div>
                            <div class="info_item mb-10">
                                <span class="text-subtitle text-14 fw-normal text-capitalize d-block mb-10">
                                    <strong>{{ _trans('common.Type : ') }}</strong>
                                    {{ $payslip->type }}
                                </span>
                            </div>
                            <div class="info_item mb-10">
                                <span class="text-subtitle text-14 fw-normal text-capitalize d-block mb-10">
                                    <strong>{{ _trans('common.Date Of Joining : ') }}</strong>
                                    {{ formatDate(@$payslip->user->salaryConfig->joining_date) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <thead>
                                <tr class="bg-primary">
                                    <th class="text-14 fw-semibold text-capitalize">{{ _trans('common.Additions') }}</th>
                                    <th class="text-14 fw-semibold text-capitalize text-end">{{ _trans('common.Amount') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($payslip->allowance_summary ?? [] as $allowanceSummary)
                                    <tr>
                                        <td>{{ $allowanceSummary['name'] }}</td>
                                        <td class="text-end"> + {{ showAmount($allowanceSummary['amount']) }}
                                        </td>
                                    </tr>
                                @endforeach
                                <tr class="fw-bold bg-light">
                                    <td>{{ _trans('common.Total Addition') }}</td>
                                    <td class="text-end">+{{ showAmount($payslip->total_allowance) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <thead>
                                <tr class="bg-primary">
                                    <th class="text-14 fw-semibold text-capitalize">{{ _trans('common.Deductions') }}</th>
                                    <th class="text-14 fw-semibold text-capitalize text-end">{{ _trans('common.Amount') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {{-- Common deduction --}}
                                @foreach ($payslip->deduction_summary ?? [] as $deductionSummary)
                                    <tr>
                                        <td>{{ $deductionSummary['name'] }}</td>
                                        <td class="text-end"> - {{ showAmount($deductionSummary['amount']) }}
                                        </td>
                                    </tr>
                                @endforeach

                                <tr class="fw-bold bg-light">
                                    <td>{{ _trans('common.Total Deduction') }}</td>
                                    <td class="text-end"> - {{ showAmount($payslip->total_deduction) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-primary p-16 mt-24">
                    {{-- Basic Salary --}}
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="text-16 font-semibold mb-0">{{ _trans('common.Basic Salary') }}</h5>
                        <h5 class="text-16 font-semibold mb-0">{{ showAmount($payslip->basic_salary) }}</h5>
                    </div>

                    {{-- Total Addition --}}
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="text-16 font-semibold mb-0">{{ _trans('common.Total Addition') }}</h5>
                        <h5 class="text-16 font-semibold mb-0"> + {{ showAmount($payslip->total_allowance) }}</h5>
                    </div>

                    {{-- Total Deduction --}}
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="text-16 font-semibold mb-0">{{ _trans('common.Total Deduction') }}</h5>
                        <h5 class="text-16 font-semibold mb-0"> - {{ showAmount($payslip->total_deduction) }}</h5>
                    </div>

                    {{-- Income tax --}}
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="text-16 font-semibold mb-0">{{ _trans('common.Income tax') }}</h5>
                        <h5 class="text-16 font-semibold mb-0"> - {{ showAmount($payslip->income_tax) }}</h5>
                    </div>
                    <hr>

                    {{-- Total Net Pay --}}
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="text-16 font-semibold mb-0">{{ _trans('common.Total Net Pay') }}</h5>
                        <h5 class="text-16 font-semibold mb-0">{{ showAmount($payslip->net_salary) }}</h5>
                    </div>
                </div>

                <div class="mt-3">
                    <p>
                        <strong>{{ _trans('common.N.B ') }}</strong>
                        {{ _trans('common.This payslip is computer generated and does not require any signature') }}
                    </p>
                </div>
            </div>
            <div class="d-flex justify-content-center gap-23 align-items-center mt-32 mb-30">
                <a href="{{ route('payrolls.print.payslip', $payslip->id) }}" class="btn-primary-outline" target="_blank">
                    <span>{{ _trans('common.Print') }}</span>
                </a>
                <a href="{{ route('payrolls.download.payslip', $payslip->id) }}" class="btn-primary-fill">
                    <x-common.icons name="download" class="" size="16" stroke-width="1.5" />
                    <span>{{ _trans('common.Download') }}</span>
                </a>
            </div>
        </div>
    </div>
@endsection
