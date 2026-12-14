@php
    $routes = [];
    if (@$user) {
        $routes['employeeSetup'] = route('user.form', ['step' => 'employee-setup', 'process_id' => encrypt($user->id)]);
        $routes['officialSetup'] = route('user.form', ['step' => 'official-setup', 'process_id' => encrypt($user->id)]);
        $routes['personalInfo'] = route('user.form', ['step' => 'personal-info', 'process_id' => encrypt($user->id)]);
        $routes['personalDocument'] = route('user.form', [
            'step' => 'personal-document',
            'process_id' => encrypt($user->id),
        ]);
        $routes['dutyCalender'] = route('user.form', ['step' => 'duty-calender', 'process_id' => encrypt($user->id)]);
        $routes['salaryConfiguration'] = route('user.form', [
            'step' => 'salary-configuration',
            'process_id' => encrypt($user->id),
        ]);
    }
@endphp
<div class="profile-completed-wrapper mb-40 ">
    <div class="profile-card">
        <div class="card-header mb-30">
            <h4 class="profile-title text-capitalize">{{ _trans('common.Complete Profile') }}</h4>
        </div>

        <div class="chart-container">
            <canvas id="completionChart"></canvas>
            <div class="percentage">
                <div class="percentage-value">0%</div>
                <div class="percentage-label">{{ _trans('common.Completed') }}</div>
            </div>
        </div>

        <ul class="checklist">
            <li>
                <a class="checklist-item {{ request('step') === 'employee-setup' || !request('step') ? 'active' : '' }}"
                   href="{{ $routes['employeeSetup'] ?? 'javascript:' }}">
                    <div class="checklist-status">
                        <div class="circle"></div>
                    </div>
                    <div class="checklist-label">{{ _trans('common.Employee Setup') }}</div>
                    <div class="checklist-count">0/9</div>
                </a>
            </li>
            <li>
                <a class="checklist-item {{ request('step') == 'official-setup' && Route::is('user.form') ? 'active' : '' }}"
                   href="{{ $routes['officialSetup'] ?? 'javascript:' }}">
                    <div class="checklist-status">
                        <div class="circle"></div>
                    </div>
                    <div class="checklist-label">{{ _trans('common.Official Setup') }}</div>
                    <div class="checklist-count">0/12</div>
                </a>
            </li>
            <li>
                <a class="checklist-item {{ request('step') == 'personal-info' && Route::is('user.form') ? 'active' : '' }}"
                   href="{{ $routes['personalInfo'] ?? 'javascript:' }}">
                    <div class="checklist-status">
                        <div class="circle"></div>
                    </div>
                    <div class="checklist-label">{{ _trans('common.Personal Info') }}</div>
                    <div class="checklist-count">0/7</div>
                </a>
            </li>
            <li>
                <a class="checklist-item {{ request('step') == 'personal-document' && Route::is('user.form') ? 'active' : '' }}"
                   href="{{ $routes['personalDocument'] ?? 'javascript:' }}">
                    <div class="checklist-status">
                        <div class="circle"></div>
                    </div>
                    <div class="checklist-label">{{ _trans('common.Personal Documents') }}</div>
                    <div class="checklist-count">0/8</div>
                </a>
            </li>
            <li>
                <a class="checklist-item {{ request('step') == 'salary-configuration' && Route::is('user.form') ? 'active' : '' }}"
                   href="{{ $routes['salaryConfiguration'] ?? 'javascript:' }}">
                    <div class="checklist-status">
                        <div class="circle"></div>
                    </div>
                    <div class="checklist-label">{{ _trans('common.Salary Configuration') }}</div>
                    <div class="checklist-count">0/1</div>
                </a>
            </li>
        </ul>
    </div>
</div>

<div class="one"></div>
<div class="two"></div>
<div class="three"></div>
