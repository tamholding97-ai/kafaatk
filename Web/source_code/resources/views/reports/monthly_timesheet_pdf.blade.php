<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ _trans('common.Monthly Timesheet Report') }}</title>
    <style>
        /* Prevent page breaks in critical sections */
        .header,
        .employee-info,
        .summary {
            page-break-inside: avoid;
        }

        /* Table styling for better PDF rendering */
        table {
            page-break-inside: auto;
        }

        tr {
            page-break-inside: avoid;
            page-break-after: auto;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo {
            max-width: 150px;
            height: auto;
        }

        .company-info {
            margin-top: 10px;
            font-size: 12px;
            color: #666;
        }

        .divider {
            border-bottom: 2px solid #eaeaea;
            margin: 20px 0;
        }

        .report-title {
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            margin: 20px 0;
            text-transform: capitalize;
        }

        .employee-info {
            margin-bottom: 20px;
        }

        .info-row {
            display: flex;
            margin-bottom: 5px;
        }

        .info-label {
            font-weight: bold;
            min-width: 120px;
            text-transform: capitalize;
        }

        .info-value {
            text-transform: capitalize;
        }

        .table-container {
            margin-bottom: 30px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }

        th {
            background-color: #f8f9fa;
            font-weight: bold;
        }

        .summary {
            margin-bottom: 20px;
        }

        .summary-row {
            display: flex;
            margin-bottom: 5px;
        }

        .summary-label {
            font-weight: bold;
            min-width: 150px;
            text-transform: capitalize;
        }

        .signature-section {
            margin-top: 50px;
            page-break-inside: avoid;
            width: 100%;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
        }

        .signature-table td {
            width: 50%;
            /* text-align: center; */
            vertical-align: top;
            /* padding: 0 20px; */
            border: none;
        }

        .signature {
            text-align: start;
            page-break-inside: avoid;
        }

        .signature-line {
            border-bottom: 1px solid #eaeaea;
            margin-bottom: 10px;
            height: 1px;
            width: 100%;
        }

        .signature-title {
            font-weight: bold;
            margin-bottom: 5px;
            white-space: nowrap;
        }

        .signature-company {
            font-size: 12px;
            color: #666;
            white-space: nowrap;
        }

        .text-center {
            text-align: center;
        }
    </style>
</head>

<body>
    <!-- Header -->
    <div class="header">
        @if (globalSetting('logo', 'brand'))
            <img src="{{ globalSetting('logo', 'brand') }}" alt="Company Logo" class="logo">
        @else
            <h2>{{ globalSetting('company_name', 'brand') }}</h2>
        @endif
        <div class="company-info">
            <p>{{ globalSetting('company_address', 'brand') }}</p>
            <p>{{ _trans('common.Call:') }} {{ globalSetting('company_phone', 'brand') }} |
                {{ _trans('common.Email:') }}
                {{ globalSetting('company_email', 'brand') }} | {{ _trans('common.Web:') }}
                {{ globalSetting('company_domain', 'brand') }}</p>
        </div>
    </div>

    <div class="divider"></div>

    <!-- Report Title -->
    <h3 class="report-title">{{ _trans('common.Monthly Timesheet Report') }}</h3>

    <!-- Employee Information -->
    <div class="employee-info">
        <div class="info-row">
            <span class="info-label">{{ _trans('common.Name : ') }}</span>
            <span class="info-value">{{ $collection['name'] }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">{{ _trans('common.Designation : ') }}</span>
            <span class="info-value">{{ $collection['designation'] }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">{{ _trans('common.Month:') }}</span>
            <span class="info-value">{{ $collection['month'] }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">{{ _trans('common.Schedule : ') }}</span>
            <span class="info-value">{{ $collection['duty_schedule'] }}</span>
        </div>
    </div>

    <!-- Attendance Table -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>{{ _trans('common.Day') }}</th>
                    <th>{{ _trans('common.Date') }}</th>
                    <th>{{ _trans('common.Check In') }}</th>
                    <th>{{ _trans('common.Check Out') }}</th>
                    <th>{{ _trans('common.Late') }}</th>
                    <th>{{ _trans('common.Early Exit') }}</th>
                    <th>{{ _trans('common.Stay Time') }}</th>
                    <th>{{ _trans('common.Break') }}</th>
                    <th>{{ _trans('common.Worked Time') }}</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($collection['data'] as $row)
                    @if ($row['is_holiday'])
                        <tr>
                            <td>{{ $row['day'] }}</td>
                            <td>{{ $row['date'] }}</td>
                            <td colspan="7" class="text-center">{{ _trans('common.Holiday') }}</td>
                        </tr>
                    @elseif ($row['is_leave'])
                        <tr>
                            <td>{{ $row['day'] }}</td>
                            <td>{{ $row['date'] }}</td>
                            <td colspan="7" class="text-center">
                                {{ _trans('common.Leave') }}
                            </td>
                        </tr>
                    @else
                        <tr>
                            <td>{{ $row['day'] }}</td>
                            <td>{{ $row['date'] }}</td>
                            <td>{{ $row['check_in'] }}</td>
                            <td>{{ $row['check_out'] }}</td>
                            <td>{{ $row['late_time'] }}</td>
                            <td>{{ $row['early_exit_time'] }}</td>
                            <td>{{ $row['stay_time'] }}</td>
                            <td>
                                {{ $row['break_time'] }}
                                @if ($row['break_count'] > 0)
                                    - ({{ $row['break_count'] }})
                                @else
                                    {{ '' }}
                                @endif
                            </td>
                            <td>{{ $row['worked_time'] }}</td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center;">{{ _trans('common.No data available') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Summary -->
    <div class="summary">
        <div class="summary-row">
            <span class="summary-label">{{ _trans('common.Attendance: ') }}</span>
            <span>{{ $collection['attendance'] }} % </span>
        </div>
        <div class="summary-row">
            <span class="summary-label">{{ _trans('common.Total Working Hours :') }}</span>
            <span>{{ $collection['total_working_hours'] }}</span>
        </div>
        <div class="summary-row">
            <span class="summary-label">{{ _trans('common.Total Working Days:') }}</span>
            <span>{{ $collection['total_working_days'] }}</span>
        </div>
    </div>

    <!-- Signature Section -->
    <div class="signature-section">
        <table class="signature-table">
            <tr>
                <td>
                    <div class="signature">
                        <div class="signature-line"></div>
                        <div class="signature-title">{{ _trans('common.Managing Director') }}</div>
                        <div class="signature-company">{{ globalSetting('company_name', 'brand') }}</div>
                    </div>
                </td>
                <td>&nbsp;</td>
                <td>
                    <div class="signature">
                        <div class="signature-line"></div>
                        <div class="signature-title">{{ _trans('common.Employee') }}</div>
                        <div class="signature-company">{{ $collection['name'] }}</div>
                    </div>
                </td>
            </tr>
        </table>
    </div>
</body>

</html>
