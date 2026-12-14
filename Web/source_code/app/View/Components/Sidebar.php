<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\View\Component;

class Sidebar extends Component
{
    public $menus;

    public function __construct($menus = null)
    {
        $this->menus = $menus ?? $this->buildDynamicMenus();
    }

    public function render(): View|Closure|string
    {
        return view('components.sidebar', ['menus' => $this->menus]);
    }

    /**
     * Build dynamic menus by merging default menus with active module menus
     */
    private function buildDynamicMenus(): array
    {
        return Cache::flexible('sidebar_menus_'.Auth::id(), [3600, 7200], function () {
            $baseMenus = $this->getDefaultMenus();
            $baseMenus = $this->filterMenusByPermission($baseMenus);
            $activeModules = $this->getActiveModules();
            foreach ($activeModules as $moduleName) {
                $moduleMenus = $this->getModuleMenus($moduleName);
                if ($moduleMenus) {
                    $moduleMenus = $this->filterMenusByPermission($moduleMenus);

                    $baseMenus = $this->mergeModuleMenus($baseMenus, $moduleMenus);
                }
            }

            return $this->sortMenus($baseMenus);
        });
    }

    /**
     * Filter menus based on user permissions
     */
    private function filterMenusByPermission(array $menus): array
    {
        return collect($menus)->map(function ($group) {
            // Filter group if it has a permission requirement
            if (isset($group['permission']) && ! hasPermission($group['permission'])) {
                return null;
            }

            // Filter group items
            if (isset($group['items'])) {
                $group['items'] = collect($group['items'])->filter(function ($item) {
                    // Check single permission
                    if (isset($item['permission']) && ! hasPermission($item['permission'])) {
                        return false;
                    }
                    // Check anyPermissions
                    if (isset($item['anyPermissions']) && ! empty($item['anyPermissions']) && ! hasAnyPermission($item['anyPermissions'])) {
                        return false;
                    }
                    // Recursively filter sub-items
                    if (isset($item['items'])) {
                        $item['items'] = collect($item['items'])->filter(function ($subItem) {
                            return ! isset($subItem['permission']) || hasPermission($subItem['permission']);
                        })->values()->all();

                        // Exclude item if it has sub-items but none are permitted
                        return ! empty($item['items']);
                    }

                    return true;
                })->values()->all();
            }

            return $group;
        })->filter()->values()->all();
    }

    /**
     * Get active modules from modules_statuses.json
     */
    private function getActiveModules(): array
    {
        $statusFile = base_path('modules_statuses.json');

        if (! File::exists($statusFile)) {
            return [];
        }

        try {
            $statuses = json_decode(File::get($statusFile), true);

            return collect($statuses)
                ->filter(function ($isActive) {
                    return $isActive === true;
                })
                ->keys()
                ->toArray();
        } catch (\Exception $e) {
            \Log::warning('Could not read modules_statuses.json: '.$e->getMessage());

            return [];
        }
    }

    /**
     * Get sidebar menu from a specific module
     */
    private function getModuleMenus(string $moduleName): ?array
    {
        $menuFile = module_path($moduleName, 'sidebar-menu.json');

        if (! File::exists($menuFile)) {
            return null;
        }

        try {
            $menuContent = File::get($menuFile);

            return json_decode($menuContent, true);
        } catch (\Exception $e) {
            \Log::warning("Could not read sidebar menu for module {$moduleName}: ".$e->getMessage());

            return null;
        }
    }

    /**
     * Merge module menus with base menus
     */
    private function mergeModuleMenus(array $baseMenus, array $moduleMenus): array
    {
        foreach ($moduleMenus as $moduleGroup) {
            $groupName = $moduleGroup['group'] ?? null;

            if (! $groupName) {
                continue;
            }

            // Skip empty groups
            if (empty($moduleGroup['items'])) {
                continue;
            }

            // Find existing group in base menus
            $existingGroupIndex = $this->findGroupIndex($baseMenus, $groupName);

            if ($existingGroupIndex !== null) {
                // Merge items into existing group
                $baseMenus[$existingGroupIndex]['items'] = $this->mergeMenuItems(
                    $baseMenus[$existingGroupIndex]['items'],
                    $moduleGroup['items'] ?? []
                );
            } else {
                // Add new group
                $baseMenus[] = $moduleGroup;
            }
        }

        return $baseMenus;
    }

    /**
     * Find group index by name
     */
    private function findGroupIndex(array $menus, string $groupName): ?int
    {
        foreach ($menus as $index => $menu) {
            if (isset($menu['group']) && $menu['group'] === $groupName) {
                return $index;
            }
        }

        return null;
    }

    /**
     * Merge menu items, handling both direct items and nested items
     */
    private function mergeMenuItems(array $baseItems, array $moduleItems): array
    {
        foreach ($moduleItems as $moduleItem) {
            $existingItemIndex = $this->findMenuItemIndex($baseItems, $moduleItem['title'] ?? '');

            if ($existingItemIndex !== null && isset($moduleItem['items'])) {
                // Merge sub-items into existing menu item
                $baseItems[$existingItemIndex]['items'] = array_merge(
                    $baseItems[$existingItemIndex]['items'] ?? [],
                    $moduleItem['items']
                );
            } else {
                // Add new menu item
                $baseItems[] = $moduleItem;
            }
        }

        return $baseItems;
    }

    /**
     * Find menu item index by title
     */
    private function findMenuItemIndex(array $items, string $title): ?int
    {
        foreach ($items as $index => $item) {
            if (isset($item['title']) && $item['title'] === $title) {
                return $index;
            }
        }

        return null;
    }

    /**
     * Recursively sort menus and items by position
     */
    private function sortMenus(array $menus): array
    {
        // Sort groups by position
        $menus = collect($menus)->sortBy('position')->values()->map(function ($group) {
            if (isset($group['items'])) {
                // Sort items inside group
                $group['items'] = collect($group['items'])
                    ->sortBy('position')
                    ->values()
                    ->map(function ($item) {
                        if (isset($item['items'])) {
                            // Recursively sort sub-items
                            $item['items'] = collect($item['items'])
                                ->sortBy('position')
                                ->values()
                                ->all();
                        }

                        return $item;
                    })
                    ->all();
            }

            return $group;
        })->all();

        return $menus;
    }

    /**
     * Default menu structure if none provided
     */
    private function getDefaultMenus(): array
    {
        return [
            [
                'group' => 'common',
                'position' => 1,
                'items' => [
                    [
                        'icon' => 'grid',
                        'title' => 'Dashboard',
                        'position' => 1,
                        'permission' => null,
                        'items' => [
                            [
                                'route' => 'staff.dashboard',
                                'position' => 1,
                                'activeRoutes' => ['staff.dashboard'],
                                'label' => 'Staff Dashboard',
                                'single_item_label' => 'Dashboard',
                                'permission' => 'staff_dashboard',
                            ],
                            [
                                'route' => 'hr.dashboard',
                                'position' => 2,
                                'activeRoutes' => [],
                                'label' => 'HR Dashboard',
                                'single_item_label' => 'Dashboard',
                                'permission' => 'hr_dashboard',
                            ],
                            [
                                'route' => 'admin.dashboard',
                                'position' => 3,
                                'activeRoutes' => [],
                                'label' => 'Admin Dashboard',
                                'single_item_label' => 'Dashboard',
                                'permission' => 'admin_dashboard',
                            ],
                        ],
                    ],
                    [
                        'icon' => 'help',
                        'position' => 2,
                        'title' => 'Employee Directory',
                        'route' => 'employee-directory.index',
                        'activeRoutes' => [],
                        'permission' => 'employee_directory_read',
                    ],
                    [
                        'icon' => 'user-profile',
                        'title' => 'Self Service',
                        'position' => 5,
                        'permission' => null,
                        'items' => [
                            [
                                'route' => 'supportTicket.self',
                                'position' => 1,
                                'activeRoutes' => [],
                                'label' => 'Help Center',
                                'single_item_label' => 'Tickets',
                                'permission' => 'support_ticket_create',
                            ],
                            [
                                'route' => 'expense-claim.index',
                                'position' => 2,
                                'activeRoutes' => [],
                                'label' => 'Claim Expense',
                                'single_item_label' => 'Expense Claims',
                                'permission' => 'expense_claim_read',
                            ],
                        ],
                    ],
                    [
                        'icon' => 'users',
                        'title' => 'Communications',
                        'position' => 6,
                        'permission' => null,
                        'items' => [
                            [
                                'route' => 'appointment.index',
                                'position' => 1,
                                'activeRoutes' => ['appointment.index', 'appointment.create', 'appointment.edit', 'appointment.show', 'appointment.update'],
                                'label' => 'Appointments',
                                'permission' => 'appointment_read',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'group' => 'HRM',
                'position' => 2,
                'items' => [
                    [
                        'icon' => 'users',
                        'title' => 'Employees',
                        'position' => 1,
                        'route' => 'user.index',
                        'activeRoutes' => ['user.form', 'user.profile', 'user.permission_edit.profile', 'user.payslip'],
                        'permission' => 'employee_list_read',
                    ],
                    [
                        'icon' => 'qr-code',
                        'title' => 'Attendance',
                        'position' => 2,
                        'permission' => 'attendance_read',
                        'anyPermissions' => ['attendance_read'],
                        'items' => [
                            [
                                'route' => 'attendance.index',
                                'position' => 1,
                                'activeRoutes' => [],
                                'label' => 'Present',
                                'single_item_label' => 'Attendance',
                                'permission' => 'attendance_read',
                            ],
                            [
                                'route' => 'attendance.absentUser',
                                'position' => 2,
                                'activeRoutes' => [],
                                'label' => 'Absent',
                                'single_item_label' => 'Absents',
                                'permission' => 'absent_attendance_read',
                            ],
                            [
                                'route' => 'attendance.manual.create',
                                'position' => 3,
                                'activeRoutes' => [],
                                'label' => 'Manual',
                                'permission' => 'manual_attendance_create',
                            ],
                        ],
                    ],
                    [
                        'icon' => 'external_link',
                        'title' => 'Leave',
                        'position' => 3,
                        'permission' => null,
                        'anyPermissions' => ['leave_request_read'],
                        'items' => [
                            [
                                'route' => 'leave.request.index',
                                'position' => 1,
                                'activeRoutes' => ['leave.request.action'],
                                'label' => 'Leave Requests',
                                'permission' => 'leave_request_read',
                            ],
                            [
                                'route' => 'leave.request.leaveLog',
                                'position' => 2,
                                'activeRoutes' => ['leave.request.create', 'leave.request.view'],
                                'label' => 'My Leave Log',
                                'permission' => 'leave_request_read',
                            ],
                        ],
                    ],
                    [
                        'icon' => 'wallet_check',
                        'title' => config('app.app_demo') ? 'Basic Payroll' : 'Payroll',
                        'position' => 4,
                        'route' => 'payrolls.index',
                        'activeRoutes' => [
                            'payrolls.create',
                            'payrolls.detail',
                            'payrolls.payslip-adjustment',
                            'payrolls.payslip.detail',
                        ],
                        'permission' => 'payroll_create',
                    ],
                    [
                        'icon' => 'dollar-circle',
                        'title' => 'Expense Claims',
                        'position' => 14,
                        'route' => 'expense-claim.allClaims',
                        'activeRoutes' => [],
                        'permission' => 'expense_claim_requests',
                    ],
                    [
                        'position' => 15,
                        'icon' => 'help',
                        'title' => 'Support Tickets',
                        'route' => 'supportTicket.index',
                        'activeRoutes' => [],
                        'permission' => 'support_ticket_manage',
                    ],
                    [
                        'icon' => 'calendar',
                        'title' => 'Notice Board',
                        'position' => 11,
                        'activeRoutes' => ['notice.show'],
                        'route' => 'notice.index',
                        'permission' => 'notice_read',
                        'hasFeature' => 'notice',
                    ],
                    [
                        'icon' => 'profile-edit',
                        'title' => 'Document Requests',
                        'position' => 7,
                        'route' => 'document-request.followup',
                        'activeRoutes' => [],
                        'permission' => 'official_document_request_read',
                        'isProAddon' => true,
                    ],
                ],
            ],
            [
                'group' => 'Administration',
                'position' => 3,
                'items' => [
                    [
                        'position' => 1,
                        'icon' => 'cpu',
                        'title' => 'HRM Setup',
                        'permission' => null,
                        'items' => [
                            [
                                'position' => 2,
                                'route' => 'department.index',
                                'activeRoutes' => [],
                                'label' => 'Departments',
                                'permission' => 'department_read',
                            ],
                            [
                                'position' => 3,
                                'route' => 'designation.index',
                                'activeRoutes' => [],
                                'label' => 'Designations',
                                'permission' => 'designation_read',
                            ],
                            [
                                'position' => 4,
                                'route' => 'roles.index',
                                'activeRoutes' => ['roles.*'],
                                'label' => 'Roles',
                                'permission' => 'role_read',
                            ],
                            [
                                'position' => 5,
                                'route' => 'branches.index',
                                'activeRoutes' => ['branches.*'],
                                'label' => 'Branches',
                                'permission' => 'branch_read',
                            ],
                            [
                                'position' => 6,
                                'route' => 'weekendSetup.index',
                                'activeRoutes' => [],
                                'label' => 'Weekend Setup',
                                'permission' => 'weekend_read',
                            ],
                            [
                                'position' => 7,
                                'route' => 'holiday.index',
                                'activeRoutes' => [],
                                'label' => 'Holiday Setup',
                                'permission' => 'holiday_read',
                            ],
                            [
                                'position' => 8,
                                'route' => 'dutySchedule.index',
                                'activeRoutes' => ['dutySchedule.create', 'dutySchedule.edit'],
                                'label' => 'Duty Schedule',
                                'permission' => 'schedule_read',
                            ],
                            [
                                'position' => 9,
                                'route' => 'leave.type.index',
                                'activeRoutes' => [],
                                'label' => 'Leave Type',
                                'permission' => 'leave_type_read',
                            ],
                            [
                                'position' => 10,
                                'route' => 'leave.assign.index',
                                'activeRoutes' => [],
                                'label' => 'Leave Assign',
                                'permission' => 'leave_assign_read',
                            ],
                        ],
                    ],
                    [
                        'icon' => 'profile-edit',
                        'title' => 'Employee Actions',
                        'position' => 2,
                        'permission' => null,
                        'items' => [
                            [
                                'route' => 'promotion.index',
                                'position' => 1,
                                'activeRoutes' => [],
                                'label' => 'Promotion',
                                'permission' => 'promotion_read',
                            ],
                            [
                                'route' => 'resignation.index',
                                'position' => 2,
                                'activeRoutes' => [],
                                'label' => 'Resignation',
                                'permission' => 'resignation_read',
                            ],
                            [
                                'route' => 'termination.index',
                                'position' => 3,
                                'activeRoutes' => [],
                                'label' => 'Termination',
                                'permission' => 'termination_read',
                            ],
                            [
                                'route' => 'salary-review.index',
                                'position' => 4,
                                'activeRoutes' => [],
                                'label' => 'Probation & Salary Review',
                                'permission' => 'probation_salary_review_read',
                            ],
                        ],
                    ],
                    [
                        'icon' => 'bookmark',
                        'title' => 'Recruitment',
                        'position' => 3,
                        'permission' => null,
                        'isProAddon' => true,
                        'items' => [
                            [
                                'label' => 'My Dashboard',
                                'route' => 'recruitment.dashboard.index',
                                'position' => 1,
                                'permission' => '',
                            ],
                            [
                                'label' => 'Career',
                                'route' => 'recruitment.career.index',
                                'position' => 2,
                                'permission' => '',
                            ],
                            [
                                'label' => 'Custom Questions',
                                'route' => 'recruitment.questions.index',
                                'position' => 3,
                                'permission' => '',
                            ],
                            [
                                'label' => 'Jobs',
                                'route' => 'recruitment.jobs.index',
                                'position' => 4,
                                'permission' => '',
                            ],
                            [
                                'label' => 'Create Job',
                                'route' => 'recruitment.jobs.create',
                                'position' => 5,
                                'permission' => '',
                            ],
                            [
                                'label' => 'Job Applications',
                                'route' => 'recruitment.applications.index',
                                'position' => 6,
                                'permission' => '',
                            ],
                            [
                                'label' => 'Job Candidates',
                                'route' => 'recruitment.candidates.index',
                                'position' => 7,
                                'permission' => '',
                            ],
                            [
                                'label' => 'Interview Schedule',
                                'route' => 'recruitment.interviews.index',
                                'position' => 8,
                                'permission' => '',
                            ],
                            [
                                'label' => 'Job Onboarding',
                                'route' => 'recruitment.onboarding.index',
                                'position' => 9,
                                'permission' => '',
                            ],
                        ],
                    ],
                    [
                        'icon' => 'bookmark',
                        'title' => 'Training',
                        'position' => 4,
                        'permission' => null,
                        'items' => [
                            [
                                'label' => 'Trainers',
                                'route' => 'trainers.index',
                                'position' => 1,
                                'permission' => '',
                            ],
                            [
                                'label' => 'Training Type',
                                'route' => 'training_type.index',
                                'position' => 2,
                                'permission' => '',
                            ],
                            [
                                'label' => 'Training List',
                                'route' => 'training.index',
                                'position' => 3,
                                'permission' => '',
                            ],
                        ],
                    ],
                    [
                        'icon' => 'server',
                        'title' => 'Backup',
                        'position' => 6,
                        'route' => 'backup',
                        'permission' => '',
                    ],
                    [
                        'position' => 10,
                        'icon' => 'chart-analytics',
                        'title' => 'Reports',
                        'permission' => null,
                        'items' => [
                            [
                                'position' => 1,
                                'label' => 'Leave Report',
                                'route' => 'reports.leave',
                                'permission' => 'leave_report_read',
                            ],
                            [
                                'label' => 'Tally Attendance',
                                'route' => 'reports.attendance',
                                'position' => 2,
                                'permission' => 'tally_attendance_report_read',
                            ],
                            [
                                'position' => 3,
                                'label' => 'Monthly WorkSheet',
                                'route' => 'reports.attendance.details',
                                'permission' => 'monthly_worksheet_report_read',
                            ],
                            [
                                'position' => 4,
                                'label' => 'Monthly Timesheet',
                                'route' => 'reports.monthly.timesheet',
                                'permission' => 'monthly_timesheet_read',
                            ],
                        ],
                    ],
                    [
                        'position' => 11,
                        'icon' => 'settings',
                        'title' => 'Settings',
                        'permission' => null,
                        'items' => [
                            [
                                'position' => 1,
                                'route' => 'manage.settings.view',
                                'label' => 'General Settings',
                                'permission' => 'general_settings_read',
                            ],
                            [
                                'position' => 2,
                                'route' => 'manage.addonSettings.view',
                                'label' => 'Addon Settings',
                                'permission' => 'addon_settings_read',
                            ],
                            [
                                'position' => 3,
                                'route' => 'manage.brandSetting.view',
                                'label' => 'Brand Setting',
                                'permission' => 'branding_settings_read',
                            ],
                            [
                                'position' => 4,
                                'route' => 'manage.integrations.view',
                                'label' => 'Integrations',
                                'permission' => 'integration_settings_read',
                            ],
                            [
                                'position' => 5,
                                'route' => 'settings.currencies.index',
                                'label' => 'Currency',
                                'permission' => 'currency_read',
                            ],
                            [
                                'position' => 6,
                                'route' => 'language.index',
                                'activeRoutes' => ['language.index', 'language.setup'],
                                'label' => 'Language',
                                'permission' => 'language_read',
                            ],
                            [
                                'position' => 7,
                                'route' => 'addons.index',
                                'label' => 'Addons',
                                'permission' => 'addons_read',
                            ],
                            [
                                'position' => 8,
                                'route' => 'manage.communicationSettings.view',
                                'label' => 'Communications',
                                'permission' => 'communication_settings_read',
                            ],
                            [
                                'position' => 9,
                                'route' => 'database.backup.index',
                                'label' => 'Database Backup',
                                'permission' => 'database_backup_read',
                            ],
                            /*
                             * Both of these shipped without a sidebar entry and
                             * were reachable only by typing the URL - a feature
                             * nobody can find is a feature nobody has.
                             */
                            [
                                'position' => 10,
                                'route' => 'company-qr.index',
                                'label' => 'Company QR Code',
                                'permission' => 'general_settings_read',
                                'activeRoutes' => ['company-qr.index', 'company-qr.print'],
                            ],
                            [
                                'position' => 11,
                                'route' => 'billing.index',
                                'label' => 'Billing',
                                'permission' => 'billing_read',
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
