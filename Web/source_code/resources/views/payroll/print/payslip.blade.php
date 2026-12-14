<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <title>{{ _trans('common.Payslip') }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            color: #161F2B;
        }

        .payslip-container {
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background: #fff;
        }

        .text-center {
            text-align: center;
        }

        .text-end {
            text-align: right;
        }

        .w-full {
            width: 100%;
        }

        .mb-16 {
            margin-bottom: 16px;
        }

        .mb-20 {
            margin-bottom: 20px;
        }

        .mb-24 {
            margin-bottom: 24px;
        }

        .mt-24 {
            margin-top: 24px;
        }

        .mt-40 {
            margin-top: 40px;
        }

        .mt-4 {
            margin-top: 16px;
        }

        .text-14 {
            font-size: 14px;
        }

        .text-16 {
            font-size: 16px;
        }

        .text-20 {
            font-size: 20px;
        }

        .text-30 {
            font-size: 30px;
        }

        .text-title {
            color: #333;
        }

        .text-subtitle {
            color: #666;
        }

        .fw-semibold {
            font-weight: 600;
        }

        .fw-bold {
            font-weight: 700;
        }

        .bg-primary {
            background: #f8f8f8;
        }

        .bg-light {
            background: #f0f0f0;
        }

        .border-bottom {
            border-bottom: 1px solid #e0e0e0;
        }

        .p-box {
            padding: 12px;
        }

        /* Two-column layout using table cells */
        .col-50 {
            width: 50%;
            vertical-align: top;
            margin: 10px;
        }

        /* Info Blocks */
        .info_item {
            margin-bottom: 14px;
        }

        .label {
            display: block;
            color: #666;
            font-size: 14px;
            margin-bottom: 4px;
        }

        .value {
            font-size: 16px;
            color: #333;
        }

        /* Tables */
        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th,
        .table td {
            padding: 8px;
            border-bottom: 1px solid #f0f0f0;
        }

        .table thead tr {
            background: #f8f8f8;
        }

        /* Logo */
        .full-logo {
            width: 150px;
            height: auto;
            margin-bottom: 5px;
        }

        .text-left {
            text-align: left
        }

        .mt-20 {
            margin-top: 20px;
        }

        .title-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Print button */
        .print-btn {
            background: #5641f3;
            color: #ffffff;
            border: none;
            padding: 8px 14px;
            font-size: 14px;
            border-radius: 4px;
            cursor: pointer;
            transition: background 0.2s ease-in-out;
        }

        .print-btn:hover {
            background: #4330e0;
        }

        /* Hide on print */
        @media print {
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>

<body>
    <div class="payslip-container">
        <!-- Header -->
        <table class="w-full text-center">
            <tr>
                <td>
                    <img class="full-logo" src="{{ @globalSetting('logo', 'brand') }}" alt="logo">
                </td>
            </tr>
            <tr>
                <td class="text-14 text-subtitle">
                    {{ globalSetting('company_address', 'brand') }}
                </td>
            </tr>
        </table>

        <div class="border-bottom mb-20 mt-20"></div>

        <!-- Title -->
        @if (empty($isPdf))
            <div class="no-print title-row mb-16">
                <h3 class="text-title text-30">
                    {{ _trans('common.Pay Slip') }}
                </h3>

                <button onclick="window.print()" class="print-btn">
                    🖨️ {{ _trans('common.Print Payslip') }}
                </button>
            </div>
        @else
            <h3 class="text-center text-title text-30 mb-16">
                {{ _trans('common.Pay Slip') }}
            </h3>
        @endif

        <!-- Payslip Number & Date -->
        <table class="w-full mb-24">
            <tr>
                <td class="text-14 text-subtitle">
                    {{ _trans('common.Payslip Number: ') }} {{ $payslip->uuid }}
                </td>

                <td class="text-14 text-subtitle text-end">
                    {{ _trans('common.Date: ') }} {{ formatDate(now()) }}
                </td>
            </tr>
        </table>

        <!-- Bank Information -->
        <table class="w-full bg-primary p-box mb-20">
            <tr>
                <td class="text-20 fw-semibold">
                    {{ _trans('common.Bank Name: ') }} {{ $payslip->user->salaryConfig->bank_name }}
                </td>
                <td class="text-end text-20 fw-semibold">
                    {{ _trans('common.Account Number: ') }} {{ @$payslip->user->salaryConfig->bank_account }}
                </td>
            </tr>
        </table>

        <!-- Employee Information -->
        <h3 class="text-title text-20 fw-semibold mb-20">
            {{ _trans('common.Employee Information') }}
        </h3>

        <table class="w-full mb-24" cellspacing="0" cellpadding="0">
            <tr>
                <!-- LEFT -->
                <td class="col-50">
                    <div class="info_item">
                        <span class="label">
                            <strong>{{ _trans('common.Employee ID : ') }}</strong>
                            {{ @$payslip->user->employee_id }}
                        </span>
                    </div>

                    <div class="info_item">
                        <span class="label">
                            <strong>{{ _trans('common.Employee Name : ') }}</strong>
                            {{ @$payslip->user->name }}
                        </span>
                    </div>

                    <div class="info_item">
                        <span class="label">
                            <strong>{{ _trans('common.Department : ') }}</strong>
                            {{ @$payslip->user->department->title }}
                        </span>
                    </div>
                </td>

                <!-- RIGHT -->
                <td class="col-50">
                    <div class="info_item">
                        <span class="label">
                            <strong>{{ _trans('common.Designation : ') }}</strong>
                            {{ @$payslip->user->designation->title }}
                        </span>
                    </div>

                    <div class="info_item">
                        <span class="label">
                            <strong>{{ _trans('common.Type : ') }}</strong>
                            {{ $payslip->type }}
                        </span>
                    </div>

                    <div class="info_item">
                        <span class="label">
                            <strong>{{ _trans('common.Date Of Joining : ') }}</strong>
                            {{ formatDate($payslip->user->salaryConfig->joining_date) }}
                        </span>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Earnings & Deductions -->
        <table class="w-full mt-4">
            <tr>
                <!-- Addition -->
                <td class="col-50">
                    <table class="table">
                        <thead>
                            <tr class="bg-primary">
                                <th class="text-left">{{ _trans('common.Additions') }}</th>
                                <th class="text-end">{{ _trans('common.Amount') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($payslip->allowance_summary ?? [] as $allow)
                                <tr>
                                    <td>{{ $allow['name'] }}</td>
                                    <td class="text-end">+ {{ showAmount($allow['amount']) }}</td>
                                </tr>
                            @endforeach
                            <tr class="fw-bold bg-light">
                                <td>{{ _trans('common.Total Addition') }}</td>
                                <td class="text-end">+ {{ showAmount($payslip->total_allowance) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </td>
                <td style="width: 20px;"></td>
                <!-- Deduction -->
                <td class="col-50">
                    <table class="table">
                        <thead>
                            <tr class="bg-primary">
                                <th class="text-left">{{ _trans('common.Deductions') }}</th>
                                <th class="text-end">{{ _trans('common.Amount') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($payslip->deduction_summary ?? [] as $deduct)
                                <tr>
                                    <td>{{ $deduct['name'] }}</td>
                                    <td class="text-end">- {{ showAmount($deduct['amount']) }}</td>
                                </tr>
                            @endforeach
                            <tr class="fw-bold bg-light">
                                <td>{{ _trans('common.Total Deduction') }}</td>
                                <td class="text-end">- {{ showAmount($payslip->total_deduction) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>

        <!-- Salary Summary -->
        <table class="w-full bg-primary p-box mt-24 mb-24">
            <tr>
                <td>{{ _trans('common.Basic Salary') }}</td>
                <td class="text-end">{{ showAmount($payslip->basic_salary) }}</td>
            </tr>

            <tr>
                <td>{{ _trans('common.Total Addition') }}</td>
                <td class="text-end">+ {{ showAmount($payslip->total_allowance) }}</td>
            </tr>

            <tr>
                <td>{{ _trans('common.Total Deduction') }}</td>
                <td class="text-end">- {{ showAmount($payslip->total_deduction) }}</td>
            </tr>

            <tr>
                <td><b>{{ _trans('common.Net Salary') }}</b></td>
                <td class="text-end"><b>{{ showAmount($payslip->net_salary) }}</b></td>
            </tr>
        </table>

        <p>
            <strong>{{ _trans('common.N.B : ') }} </strong>
            {{ _trans('common.This payslip is computer generated and does not require any signature.') }}
        </p>
    </div>
</body>

</html>
