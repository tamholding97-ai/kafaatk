{{-- Attendance Report Component --}}
<div class="attendance-report-container mb-3">
    <div class="ot-card">
        <div class="d-flex flex-column gap-10 align-items-center justify-content-center mb-20">
            <h3 class="card-title d-flex align-items-center gap-10 mb-2">
                Attendance Report - August 2025
            </h3>
            <p class="text-14 fw-normal text-muted mb-2">Generated at: 01 August 2025, 02:30PM by Super Admin</p>
            <div class="d-flex gap-10 flex-wrap mb-10 align-items-center">
                <span class="tag-variant"> <span class="badge" variant="success"></span> P = Present</span>
                <div class="horizontal-separator"></div>
                <span class="tag-variant"> <span class="badge" variant="danger"></span> A = Absent</span>
                <div class="horizontal-separator"></div>
                <span class="tag-variant"> <span class="badge" variant="secondary"></span> W = Weekend</span>
                <div class="horizontal-separator"></div>
                <span class="tag-variant"> <span class="badge" variant="info"></span> H = Holiday</span>
                <div class="horizontal-separator"></div>
                <span class="tag-variant"> <span class="badge" variant="warning"></span> L = Leave</span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered tyne-bordered-table">
                <thead>
                    <tr>
                        <th>Employee List</th>
                        <th colspan="8" class="text-center">01 August 2025</th>
                        <th colspan="8" class="text-center">02 August 2025</th>
                        <th colspan="2" class="text-center" rowspan="1">
                            <span class="tag-variant"> <span class="badge" variant="secondary"></span> W =
                                Weekend</span>
                        </th>
                        <th colspan="1" class="text-center" rowspan="1">
                            <span class="tag-variant"> <span class="badge" variant="info"></span> H = Holiday</span>
                        </th>
                        {{-- absent-cell  --}}
                        <th colspan="1" class="text-center" rowspan="1">
                            <span class="tag-variant"> <span class="badge" variant="danger"></span> A = Absent</span>
                        </th>
                        {{-- present-cell  --}}
                        <th colspan="1" class="text-center" rowspan="1">
                            <span class="tag-variant"> <span class="badge" variant="success"></span> P = Present</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {{-- // first row  --}}
                    <tr>
                        <th rowspan="2" valign="middle">Attendance Information</th>
                        {{-- // day wise it will  repeat as per date wise   --}}
                        <th rowspan="2" valign="middle" class="text-center">Check In</th>
                        <th rowspan="2" valign="middle" class="text-center">Check Out</th>
                        <th rowspan="2" valign="middle" class="text-center">Total Hours</th>
                        <th colspan="2" class="text-center">Entry</th>
                        <th colspan="2" class="text-center">Exit</th>
                        <th rowspan="2" valign="middle" class="text-center">Net Hours</th>
                        {{-- // day wise it will  repeat as per date wise   --}}
                        {{-- // day wise it will  repeat as per date wise   --}}
                        <th rowspan="2" valign="middle" class="text-center">Check In</th>
                        <th rowspan="2" valign="middle" class="text-center">Check Out</th>
                        <th rowspan="2" valign="middle" class="text-center">Total Hours</th>
                        <th colspan="2" class="text-center">Entry</th>
                        <th colspan="2" class="text-center">Exit</th>
                        <th rowspan="2" valign="middle" class="text-center">Net Hours</th>
                        {{-- // day wise it will  repeat as per date wise   --}}
                        {{-- weekend  --}}
                        <th rowspan="3" class="text-center weekend-cell">
                            <span class="d-block text-14 fw-normal">w</span>
                            <span class="d-block text-14 fw-normal">03 Aug 2025</span>
                        </th>
                        {{-- weekend-cell  --}}
                        <th rowspan="3" class="text-center weekend-cell">
                            <span class="d-block text-14 fw-normal day_indicator">w</span>
                            <span class="d-block text-14 fw-normal">04 Aug 2025</span>
                        </th>
                        {{-- holiday-cell  --}}
                        <th rowspan="3" class="text-center holiday-cell">
                            <span class="d-block text-14 fw-normal day_indicator">H</span>
                            <span class="d-block text-14 fw-normal">05 Aug 2025</span>
                        </th>
                        <th class="text-center cell_bg_gray" colspan="1" rowspan="2">Total Absent</th>
                        <th class="text-center cell_bg_gray" colspan="1" rowspan="2">Total Present</th>
                    </tr>
                    <tr>
                        <th class="text-center">Early</th>
                        <th class="text-center">late</th>
                        <th class="text-center">Early</th>
                        <th class="text-center">late</th>
                        <th class="text-center">Early</th>
                        <th class="text-center">late</th>
                        <th class="text-center">Early</th>
                        <th class="text-center">late</th>
                    </tr>
                    {{-- for each employee  --}}
                    <tr>
                        <td>
                            <div class="attendant_report_info">
                                <div class="avatar_img overflow-hidden rounded-circle">
                                    <img class="img-fluid rounded-circle"
                                        src="{{ asset('assets/images/avatar.png') }}" alt="avater">
                                </div>
                                <a href="#" class="attendant_content">
                                    <h4 class="attendant_name text-14 fw-semibold mb-0 text-nowrap">Alamin Hossain</h4>
                                    <div class="d-flex items-center gap-8 align-items-center">
                                        <span class="text-nowrap">STF-6320</span>
                                        <div class="horizontal-separator"></div>
                                        <span class="link">Account</span>
                                    </div>
                                </a>
                            </div>
                        </td>
                        {{-- // day wise   --}}
                        <td class="text-center">10:00 AM</td>
                        <td class="text-center">06:30 PM</td>
                        <td class="text-center">08h:30m</td>
                        <td class="text-center text-success">+00:00</td>
                        <td class="text-center">--</td>
                        <td class="text-center text-danger">01:30</td>
                        <td class="text-center">--</td>
                        <td class="text-center text-success">+01:24</td>

                        {{-- // day wise   --}}
                        <td class="text-center">10:00 AM</td>
                        <td class="text-center">06:30 PM</td>
                        <td class="text-center">08h:30m</td>
                        <td class="text-center text-success">+00:00</td>
                        <td class="text-center">--</td>
                        <td class="text-center text-danger">01:30</td>
                        <td class="text-center">--</td>
                        <td class="text-center text-success">+01:24</td>
                        <td class="text-center text-danger cell_bg_gray">
                            <div class="d-block">
                                <span class="text-14 fw-normal d-block font-semibold">2</span>
                                <span class="text-14 fw-normal text-muted">Days</span>
                            </div>
                        </td>
                        <td class="text-center text-success cell_bg_gray">
                            <div class="d-block">
                                <span class="text-14 fw-normal d-block font-semibold">10</span>
                                <span class="text-14 fw-normal text-muted">Days</span>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>


{{-- Attendance Report Component --}}
<div class="attendance-report-container mb-3">
    <div class="ot-card">
        <div class="d-flex flex-column gap-10 align-items-center justify-content-center mb-20">
            <h3 class="card-title d-flex align-items-center gap-10 mb-2">
                Attendance Report - August 2025
            </h3>
            <p class="text-14 fw-normal text-muted mb-2">Generated at: 01 August 2025, 02:30PM by Super Admin</p>
            <div class="d-flex gap-10 flex-wrap mb-10 align-items-center">
                <span class="tag-variant"> <span class="badge" variant="success"></span> P = Present</span>
                <div class="horizontal-separator"></div>
                <span class="tag-variant"> <span class="badge" variant="danger"></span> A = Absent</span>
                <div class="horizontal-separator"></div>
                <span class="tag-variant"> <span class="badge" variant="secondary"></span> W = Weekend</span>
                <div class="horizontal-separator"></div>
                <span class="tag-variant"> <span class="badge" variant="info"></span> H = Holiday</span>
                <div class="horizontal-separator"></div>
                <span class="tag-variant"> <span class="badge" variant="warning"></span> L = Leave</span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered tyne-bordered-table">
                <thead>
                    <tr>
                        <th>Employee List</th>
                        @for ($i = 1; $i <= 30; $i++)
                            <th class="text-center">{{ $i }}</th>
                        @endfor
                        <th colspan="1" class="text-center cell_bg_gray" rowspan="1">
                            TA
                        </th>
                        <th colspan="1" class="text-center cell_bg_gray" rowspan="1">
                            TP
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="attendant_report_info">
                                <div class="avatar_img overflow-hidden rounded-circle">
                                    <img class="img-fluid rounded-circle"
                                        src="{{ asset('assets/images/avatar.png') }}" alt="avater">
                                </div>
                                <a href="#" class="attendant_content">
                                    <h4 class="attendant_name text-14 fw-semibold mb-0 text-nowrap">Alamin Hossain</h4>
                                    <div class="d-flex items-center gap-8 align-items-center">
                                        <span class="text-nowrap">STF-6320</span>
                                        <div class="horizontal-separator"></div>
                                        <span class="link">Account</span>
                                    </div>
                                </a>
                            </div>
                        </td>
                        @for ($i = 1; $i <= 30; $i++)
                            @php
                                $dayOfWeek = ($i - 1) % 7;
                                $isWeekend = $dayOfWeek == 5 || $dayOfWeek == 6;

                                if (!$isWeekend) {
                                    $isPresent = rand(0, 1);
                                }
                            @endphp
                            <td class="text-center {{ $isWeekend ? 'weekend-cell' : '' }}">
                                @if ($isWeekend)
                                    <span class="text-secondary text-14 fw-semibold font-semibold">W</span>
                                @elseif ($isPresent)
                                    <span class="text-success text-14 fw-semibold font-semibold">P</span>
                                @else
                                    <span class="text-danger text-14 fw-semibold font-semibold">A</span>
                                @endif
                            </td>
                        @endfor
                        <td class="text-center cell_bg_gray text-14 fw-semibold text-danger ">25</td>
                        <td class="text-center cell_bg_gray text-14 fw-semibold text-success">5</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
