<?php

namespace Database\Seeders\Admin;

use App\Models\Role;
use App\Models\RoleWisePermission;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run()
    {
        $input = session()->get('input');

        // Get the first available company ID
        $company_id = $input['company_id'] ?? \App\Models\Company::first()?->id ?? 1;

        $roles = [
            'super-admin' => 'Super admin',
            'hr' => 'HR',
            'staff' => 'Staff',
        ];

        foreach ($roles as $key => $roleName) {
            $role = Role::firstOrCreate([
                'slug' => $key,
                'company_id' => $company_id,
            ], [
                'name' => $roleName,
                'app_login' => 1,
                'web_login' => 1,
            ]);

            // Store role permissions in RoleWisePermission
            RoleWisePermission::updateOrCreate(
                ['role_id' => $role->id],
                ['permissions' => $this->getPermissions($key)]
            );
        }
    }

    public function getPermissions($key)
    {
        switch ($key) {
            case 'super-admin':
                return $this->adminPermissions();
                break;
            case 'hr':
                return $this->hrPermissions();
                break;
            case 'staff':
                return $this->staffPermissions();
                break;
            default:
                return $this->staffPermissions();
        }
    }

    public function adminPermissions(): array
    {
        $permissions = [
            'admin_dashboard',
            'hr_dashboard',
            'staff_dashboard',
            'support_ticket_create',
            'support_ticket_delete',
            'support_ticket_manage',
            'support_ticket_view_all',
            'configuration_read',
            'communication_settings_update',
            'expense_claim_read',
            'expense_claim_create',
            'expense_claim_update',
            'expense_claim_delete',
            'expense_claim_requests',
            'note_read',
            'note_create',
            'note_update',
            'note_delete',
            'branch_read',
            'branch_create',
            'branch_update',
            'branch_delete',
            'branch_switch',
            'role_read',
            'role_create',
            'role_update',
            'role_delete',
            'department_read',
            'department_create',
            'department_update',
            'department_delete',
            'designation_read',
            'designation_create',
            'designation_update',
            'designation_delete',
            'notice_read',
            'notice_create',
            'notice_update',
            'notice_delete',
            'employee_list_read',
            'profile_read',
            'user_create',
            'user_update',
            'user_delete',
            'user_restore',
            'password_update',
            'user_permanent_delete',
            'user_permission_update',
            'password_reset_mail',
            'promotion_read',
            'promotion_create',
            'promotion_update',
            'promotion_delete',
            'resignation_read',
            'resignation_create',
            'resignation_update',
            'resignation_delete',
            'termination_read',
            'termination_create',
            'termination_update',
            'termination_delete',
            'attendance_read',
            'attendance_create',
            'absent_attendance_read',
            'manual_attendance_create',
            'see_others_attendance',
            'leave_type_read',
            'leave_type_create',
            'leave_type_update',
            'leave_type_delete',
            'leave_assign_read',
            'leave_assign_create',
            'leave_assign_update',
            'leave_assign_delete',
            'leave_request_read',
            'leave_request_create',
            'leave_request_update',
            'leave_request_delete',
            'leave_request_approve',
            'leave_request_reject',
            'leave_request_refer',
            'weekend_read',
            'weekend_update',
            'holiday_read',
            'holiday_create',
            'holiday_update',
            'holiday_delete',
            'schedule_read',
            'schedule_create',
            'schedule_update',
            'schedule_delete',
            'leave_report_read',
            'tally_attendance_report_read',
            'monthly_worksheet_report_read',
            'monthly_timesheet_read',
            'general_settings_read',
            'general_settings_update',
            'addon_settings_read',
            'addon_settings_update',
            'addons_read',
            'branding_settings_read',
            'branding_settings_update',
            'integration_settings_read',
            'integration_settings_update',
            'currency_read',
            'currency_create',
            'currency_update',
            'currency_delete',
            'language_read',
            'language_create',
            'language_update',
            'language_delete',
            'language_setup',
            'language_make_default',
            'activation_read',
            'activation_update',
            'attendance_profile',
            'contract_profile',
            'notice_profile',
            'html_component_read',
            'duty_calendar_read',
            'notification_read',
            'notification_create',
            'notification_update',
            'notification_delete',
            'employee_directory_read',

            'handsfree_read',
            'handsfree_update',

            'user_device_read',
            'reset_device',

            // Appointment
            'appointment_create',
            'appointment_read',
            'appointment_update',
            'appointment_delete',

            // Database Backup
            'database_backup_read',
            'database_backup_create',
            'database_backup_download',
            'database_backup_delete',
            'payroll_read',
            'payroll_create',
            'payroll_update',
            'payroll_delete',
        ];

        if (isModuleActive('AreaBasedAttendance')) {
            $permissions[] = 'location_read';
            $permissions[] = 'location_create';
            $permissions[] = 'location_update';
            $permissions[] = 'location_delete';
        }

        if (isModuleActive('AssetManagement')) {
            $permissions[] = 'asset_category_read';
            $permissions[] = 'asset_category_create';
            $permissions[] = 'asset_category_update';
            $permissions[] = 'asset_category_delete';
            $permissions[] = 'asset_read';
            $permissions[] = 'asset_create';
            $permissions[] = 'asset_update';
            $permissions[] = 'asset_delete';
            $permissions[] = 'asset_assign';
            $permissions[] = 'asset_history_read';
        }

        if (isModuleActive('BulkImport')) {
            $permissions[] = 'bulk_import_read';
            $permissions[] = 'bulk_import_create';
            $permissions[] = 'bulk_import_update';
            $permissions[] = 'bulk_import_delete';
        }

        if (isModuleActive('Bulletin')) {
            $permissions[] = 'bulletin_read';
            $permissions[] = 'bulletin_create';
            $permissions[] = 'bulletin_update';
            $permissions[] = 'bulletin_delete';
        }

        if (isModuleActive('Credential')) {
            $permissions[] = 'credential_read';
            $permissions[] = 'credential_create';
            $permissions[] = 'credential_update';
            $permissions[] = 'credential_delete';
        }

        if (isModuleActive('Employee360Evaluation')) {
            // Employee 360 Evaluation Settings
            $permissions[] = 'employee_360_evaluation_settings_read';

            // Employee 360 Evaluation Questions
            $permissions[] = 'evaluation_questions_read';
            $permissions[] = 'evaluation_questions_create';
            $permissions[] = 'evaluation_questions_update';
            $permissions[] = 'evaluation_questions_delete';

            // Employee 360 Evaluation Questions Sets
            $permissions[] = 'evaluation_question_sets_read';
            $permissions[] = 'evaluation_question_sets_create';
            $permissions[] = 'evaluation_question_sets_update';
            $permissions[] = 'evaluation_question_sets_delete';

            // Self Evaluations
            $permissions[] = 'self_evaluations_read';
            $permissions[] = 'self_evaluations_create';

            // Follow-Up Evaluations
            $permissions[] = 'follow_up_evaluations_read';
            $permissions[] = 'follow_up_evaluations_create';
            $permissions[] = 'follow_up_evaluations_update';
        }

        if (isModuleActive('WriteUp')) {
            // Complain Permissions
            $permissions[] = 'complain_read';
            $permissions[] = 'complain_create';
            $permissions[] = 'complain_update';
            $permissions[] = 'complain_delete';
            $permissions[] = 'complain_handleing';
            // Verbal Warning Permissions
            $permissions[] = 'verbal_warning_read';
            $permissions[] = 'verbal_warning_create';
            $permissions[] = 'verbal_warning_update';
            $permissions[] = 'verbal_warning_delete';
        }

        if (isModuleActive('EmployeeDocuments')) {
            $permissions[] = 'official_document_type_read';
            $permissions[] = 'official_document_type_create';
            $permissions[] = 'official_document_type_update';
            $permissions[] = 'official_document_type_delete';

            $permissions[] = 'official_document_request_read';
            $permissions[] = 'official_document_request_show';
            $permissions[] = 'official_document_request_read_all';
            $permissions[] = 'official_document_request_create';
            $permissions[] = 'official_document_request_update';
            $permissions[] = 'official_document_request_delete';

            $permissions[] = 'employee_documents_read';
            $permissions[] = 'employee_documents_create';
            $permissions[] = 'employee_documents_update';
            $permissions[] = 'employee_documents_delete';
        }

        if (isModuleActive('EmployeePerformance')) {
            $permissions[] = 'performance_read';
            $permissions[] = 'performance_create';
            $permissions[] = 'performance_update';
            $permissions[] = 'performance_delete';
        }

        if (isModuleActive('EmployeeRewards')) {
            // Award Type Permissions
            $permissions[] = 'award_type_read';
            $permissions[] = 'award_type_create';
            $permissions[] = 'award_type_update';
            $permissions[] = 'award_type_delete';
            // Award Permissions
            $permissions[] = 'award_read';
            $permissions[] = 'award_create';
            $permissions[] = 'award_update';
            $permissions[] = 'award_delete';
        }

        if (isModuleActive('LiveTracking')) {
            $permissions[] = 'live_tracking_read';
            $permissions[] = 'live_tracking_log_read';
        }

        if (isModuleActive('HolidayApi')) {
            $permissions[] = 'holiday_api_read';
            $permissions[] = 'holiday_api_create';
            $permissions[] = 'holiday_api_update';
            $permissions[] = 'holiday_api_delete';
        }

        if (isModuleActive('HRPolicies')) {
            $permissions[] = 'hr_policies_read';
            $permissions[] = 'hr_policies_create';
            $permissions[] = 'hr_policies_update';
            $permissions[] = 'hr_policies_delete';
            $permissions[] = 'hr_policies_download';
        }

        if (isModuleActive('IpBasedAttendance')) {
            $permissions[] = 'ip_read';
            $permissions[] = 'ip_create';
            $permissions[] = 'ip_update';
            $permissions[] = 'ip_delete';
        }

        if (isModuleActive('LiveChat')) {
            $permissions[] = 'live_chat_read';
            $permissions[] = 'live_chat_create';
            $permissions[] = 'live_chat_update';
            $permissions[] = 'live_chat_delete';
        }

        if (isModuleActive('Meeting')) {
            $permissions[] = 'meeting_read';
            $permissions[] = 'meeting_create';
            $permissions[] = 'meeting_update';
            $permissions[] = 'meeting_delete';
        }

        if (isModuleActive('Payroll')) {
            $permissions[] = 'payslip_read';
            $permissions[] = 'payslip_create';
            $permissions[] = 'payslip_update';
            $permissions[] = 'payslip_delete';

            $permissions[] = 'allowance_type_read';
            $permissions[] = 'allowance_type_create';
            $permissions[] = 'allowance_type_update';
            $permissions[] = 'allowance_type_delete';

            $permissions[] = 'deduction_type_read';
            $permissions[] = 'deduction_type_create';
            $permissions[] = 'deduction_type_update';
            $permissions[] = 'deduction_type_delete';

            $permissions[] = 'tax_slab_read';
            $permissions[] = 'tax_slab_create';
            $permissions[] = 'tax_slab_update';
            $permissions[] = 'tax_slab_delete';

            $permissions[] = 'tax_rebate_slab_read';
            $permissions[] = 'tax_rebate_slab_create';
            $permissions[] = 'tax_rebate_slab_update';
            $permissions[] = 'tax_rebate_slab_delete';

            $permissions[] = 'salary_generate_read';
            $permissions[] = 'salary_generate_create';
            $permissions[] = 'salary_generate_update';
            $permissions[] = 'salary_generate_delete';
        }

        if (isModuleActive('PayrollBenefit')) {
            $permissions[] = 'loan_read';
            $permissions[] = 'loan_create';
            $permissions[] = 'loan_update';
            $permissions[] = 'loan_delete';
            $permissions[] = 'loan_approved';
            $permissions[] = 'loan_pay';
            $permissions[] = 'loan_view_all';

            $permissions[] = 'loan_repay_read';
            $permissions[] = 'loan_repay_view_all';

            $permissions[] = 'pf_slab_read';
            $permissions[] = 'pf_slab_create';
            $permissions[] = 'pf_slab_update';
            $permissions[] = 'pf_slab_delete';

            $permissions[] = 'pf_record_read';
            $permissions[] = 'pf_record_view_all';

            $permissions[] = 'pf_withdrawal_request_read';
            $permissions[] = 'pf_withdrawal_request_create';
            $permissions[] = 'pf_withdrawal_request_update';
            $permissions[] = 'pf_withdrawal_request_delete';
            $permissions[] = 'pf_withdrawal_request_approved';
            $permissions[] = 'pf_withdrawal_request_view_all';
        }

        if (isModuleActive('QrBasedAttendance')) {
            $permissions[] = 'qr_code_read';
            $permissions[] = 'qr_code_create';
            $permissions[] = 'qr_code_update';
            $permissions[] = 'qr_code_delete';
        }

        if (isModuleActive('SelfieBasedAttendance')) {
            $permissions[] = 'selfie_based_attendance_read';
            $permissions[] = 'selfie_based_attendance_create';
            $permissions[] = 'selfie_based_attendance_update';
            $permissions[] = 'selfie_based_attendance_delete';
        }

        if (isModuleActive('SingleDeviceLogin')) {
            $permissions[] = 'ignore_single_device_login';
        }

        if (isModuleActive('SyncAttendanceDevices')) {
            $permissions[] = 'sync_attendance_devices_read';
            $permissions[] = 'sync_attendance_devices_create';
            $permissions[] = 'sync_attendance_devices_update';
            $permissions[] = 'sync_attendance_devices_delete';
            $permissions[] = 'sync_attendance_devices_user';
        }

        if (isModuleActive('SystemGuidelines')) {
            $permissions[] = 'system_guidelines_read';
            $permissions[] = 'system_guidelines_create';
            $permissions[] = 'system_guidelines_update';
            $permissions[] = 'system_guidelines_delete';
        }

        if (isModuleActive('Tardy')) {
            $permissions[] = 'tardy_rule_read';
            $permissions[] = 'tardy_rule_create';
            $permissions[] = 'tardy_rule_update';
            $permissions[] = 'tardy_rule_delete';
            $permissions[] = 'tardy_record_read';
            $permissions[] = 'tardy_record_create';
            $permissions[] = 'tardy_record_update';
            $permissions[] = 'tardy_record_delete';
        }

        if (isModuleActive('SocialNotify')) {
            $permissions[] = 'social_notify_config_read';
            $permissions[] = 'social_notify_config_create';
            $permissions[] = 'social_notify_config_update';
            $permissions[] = 'social_notify_config_delete';
        }

        if (isModuleActive('ProjectManagement')) {
            $permissions[] = 'task_status_read';
            $permissions[] = 'task_status_create';
            $permissions[] = 'task_status_update';
            $permissions[] = 'task_status_delete';

            $permissions[] = 'project_read';
            $permissions[] = 'project_create';
            $permissions[] = 'project_update';
            $permissions[] = 'project_delete';
        }

        return $permissions;
    }

    public function hrPermissions(): array
    {
        return [
            'hr_dashboard',
            'staff_dashboard',
            'support_ticket_create',
            'support_ticket_delete',
            'support_ticket_manage',
            'expense_claim_read',
            'expense_claim_create',
            'expense_claim_update',
            'expense_claim_delete',
            'expense_claim_requests',
            'note_read',
            'note_create',
            'note_update',
            'note_delete',
            'role_read',
            'role_create',
            'role_update',
            'role_delete',
            'department_read',
            'department_create',
            'department_update',
            'department_delete',
            'designation_read',
            'designation_create',
            'designation_update',
            'designation_delete',
            'notice_read',
            'notice_create',
            'notice_update',
            'notice_delete',
            'employee_list_read',
            'profile_read',
            'user_create',
            'user_update',
            'user_delete',
            'user_restore',
            'password_update',
            'user_permission_update',
            'password_reset_mail',
            'promotion_read',
            'promotion_create',
            'promotion_update',
            'promotion_delete',
            'resignation_read',
            'resignation_create',
            'resignation_update',
            'resignation_delete',
            'termination_read',
            'duty_calendar_read',
            'termination_create',
            'termination_update',
            'termination_delete',
            'attendance_read',
            'attendance_create',
            'absent_attendance_read',
            'manual_attendance_create',
            'see_others_attendance',
            'leave_type_read',
            'leave_type_create',
            'leave_type_update',
            'leave_type_delete',
            'leave_assign_read',
            'leave_assign_create',
            'leave_assign_update',
            'leave_assign_delete',
            'leave_request_read',
            'leave_request_create',
            'leave_request_update',
            'leave_request_delete',
            'leave_request_approve',
            'leave_request_reject',
            'leave_request_refer',
            'weekend_read',
            'weekend_update',
            'holiday_read',
            'holiday_create',
            'holiday_update',
            'holiday_delete',
            'schedule_read',
            'schedule_create',
            'schedule_update',
            'schedule_delete',
            'leave_report_read',
            'tally_attendance_report_read',
            'monthly_worksheet_report_read',
            'monthly_timesheet_read',
            'general_settings_read',
            'general_settings_update',
            'activation_read',
            'activation_update',
            'branding_read',
            'branding_update',
            'attendance_profile',
            'contract_profile',
            'notice_profile',

            'user_device_read',
            'reset_device',

            // Appointment
            'appointment_create',
            'appointment_read',
            'appointment_update',
            'appointment_delete',
        ];

        if (isModuleActive('BulkImport')) {
            $permissions[] = 'bulk_import_read';
            $permissions[] = 'bulk_import_create';
            $permissions[] = 'bulk_import_update';
            $permissions[] = 'bulk_import_delete';
        }

        if (isModuleActive('Employee360Evaluation')) {
            // Self Evaluations
            $permissions[] = 'self_evaluations_read';
            $permissions[] = 'self_evaluations_create';

            // Follow-Up Evaluations
            $permissions[] = 'follow_up_evaluations_read';
            $permissions[] = 'follow_up_evaluations_create';
            $permissions[] = 'follow_up_evaluations_update';
        }

        if (isModuleActive('Credential')) {
            $permissions[] = 'credential_read';
            $permissions[] = 'credential_create';
            $permissions[] = 'credential_update';
            $permissions[] = 'credential_delete';
        }

        if (isModuleActive('EmployeeDocuments')) {
            $permissions[] = 'official_document_type_read';
            $permissions[] = 'official_document_type_create';
            $permissions[] = 'official_document_type_update';
            $permissions[] = 'official_document_type_delete';

            $permissions[] = 'official_document_request_read';
            $permissions[] = 'official_document_request_show';
            $permissions[] = 'official_document_request_read_all';
            $permissions[] = 'official_document_request_create';
            $permissions[] = 'official_document_request_update';
            $permissions[] = 'official_document_request_delete';

            $permissions[] = 'employee_documents_read';
            $permissions[] = 'employee_documents_create';
            $permissions[] = 'employee_documents_update';
            $permissions[] = 'employee_documents_delete';
        }

        if (isModuleActive('IpBasedAttendance')) {
            $permissions[] = 'ip_read';
            $permissions[] = 'ip_create';
            $permissions[] = 'ip_update';
            $permissions[] = 'ip_delete';
        }

        if (isModuleActive('Meeting')) {
            $permissions[] = 'meeting_read';
            $permissions[] = 'meeting_create';
            $permissions[] = 'meeting_update';
            $permissions[] = 'meeting_delete';
        }

        if (isModuleActive('LiveTracking')) {
            $permissions[] = 'live_tracking_read';
            $permissions[] = 'live_tracking_log_read';
        }

        if (isModuleActive('HRPolicies')) {
            $permissions[] = 'hr_policies_read';
            $permissions[] = 'hr_policies_create';
            $permissions[] = 'hr_policies_update';
            $permissions[] = 'hr_policies_delete';
            $permissions[] = 'hr_policies_download';
        }

        if (isModuleActive('LiveChat')) {
            $permissions[] = 'live_chat_read';
            $permissions[] = 'live_chat_create';
            $permissions[] = 'live_chat_update';
            $permissions[] = 'live_chat_delete';
        }

        if (isModuleActive('Payroll')) {
            $permissions[] = 'allowance_type_read';
            $permissions[] = 'allowance_type_create';
            $permissions[] = 'allowance_type_update';
            $permissions[] = 'allowance_type_delete';

            $permissions[] = 'deduction_type_read';
            $permissions[] = 'deduction_type_create';
            $permissions[] = 'deduction_type_update';
            $permissions[] = 'deduction_type_delete';

            $permissions[] = 'tax_slab_read';
            $permissions[] = 'tax_slab_create';
            $permissions[] = 'tax_slab_update';
            $permissions[] = 'tax_slab_delete';

            $permissions[] = 'tax_rebate_slab_read';
            $permissions[] = 'tax_rebate_slab_create';
            $permissions[] = 'tax_rebate_slab_update';
            $permissions[] = 'tax_rebate_slab_delete';

            $permissions[] = 'salary_generate_read';
            $permissions[] = 'salary_generate_create';
            $permissions[] = 'salary_generate_update';
            $permissions[] = 'salary_generate_delete';
        }

        if (isModuleActive('PayrollBenefit')) {
            $permissions[] = 'loan_read';
            $permissions[] = 'loan_create';
            $permissions[] = 'loan_update';
            $permissions[] = 'loan_delete';
            $permissions[] = 'loan_approved';
            $permissions[] = 'loan_pay';
            $permissions[] = 'loan_view_all';

            $permissions[] = 'loan_repay_read';
            $permissions[] = 'loan_repay_view_all';

            $permissions[] = 'pf_slab_read';
            $permissions[] = 'pf_slab_create';
            $permissions[] = 'pf_slab_update';
            $permissions[] = 'pf_slab_delete';

            $permissions[] = 'pf_record_read';
            $permissions[] = 'pf_record_view_all';

            $permissions[] = 'pf_withdrawal_request_read';
            $permissions[] = 'pf_withdrawal_request_create';
            $permissions[] = 'pf_withdrawal_request_update';
            $permissions[] = 'pf_withdrawal_request_delete';
            $permissions[] = 'pf_withdrawal_request_approved';
            $permissions[] = 'pf_withdrawal_request_view_all';
        }

        if (isModuleActive('Tardy')) {
            $permissions[] = 'tardy_rule_read';
            $permissions[] = 'tardy_rule_create';
            $permissions[] = 'tardy_rule_update';
            $permissions[] = 'tardy_rule_delete';
            $permissions[] = 'tardy_record_read';
            $permissions[] = 'tardy_record_create';
            $permissions[] = 'tardy_record_update';
            $permissions[] = 'tardy_record_delete';
        }

        if (isModuleActive('ProjectManagement')) {

            $permissions[] = 'task_status_read';
            $permissions[] = 'task_status_create';
            $permissions[] = 'task_status_update';
            $permissions[] = 'task_status_delete';

            $permissions[] = 'project_read';
            $permissions[] = 'project_create';
            $permissions[] = 'project_update';
            $permissions[] = 'project_delete';
        }

        return $permissions;
    }

    public function staffPermissions(): array
    {
        return [
            'staff_dashboard',
            'support_ticket_create',
            'support_ticket_delete',
            'support_ticket_manage',
            'expense_claim_read',
            'expense_claim_create',
            'expense_claim_update',
            'expense_claim_delete',
            'note_read',
            'note_create',
            'note_update',
            'note_delete',
            'duty_calendar_read',

            'notice_read',
            'password_update',
            'attendance_read',
            'attendance_create',
            'leave_request_read',
            'leave_request_create',
            'leave_request_delete',
            'attendance_profile',
            'contract_profile',
            'notice_profile',
            'notification_read',
            'notification_create',
            'notification_update',
            'notification_delete',

            // Appointment
            'appointment_create',
            'appointment_read',
            'appointment_update',
            'appointment_delete',
        ];

        if (isModuleActive('Employee360Evaluation')) {
            // Self Evaluations
            $permissions[] = 'self_evaluations_read';
            $permissions[] = 'self_evaluations_create';

            // Follow-Up Evaluations
            $permissions[] = 'follow_up_evaluations_read';
            $permissions[] = 'follow_up_evaluations_create';
            $permissions[] = 'follow_up_evaluations_update';
        }

        if (isModuleActive('Credential')) {
            $permissions[] = 'credential_read';
            $permissions[] = 'credential_create';
            $permissions[] = 'credential_update';
            $permissions[] = 'credential_delete';
        }

        if (isModuleActive('LiveChat')) {
            $permissions[] = 'live_chat_read';
            $permissions[] = 'live_chat_create';
            $permissions[] = 'live_chat_update';
            $permissions[] = 'live_chat_delete';
        }

        if (isModuleActive('WriteUp')) {
            $permissions[] = 'complain_read';
            $permissions[] = 'complain_create';
        }

        if (isModuleActive('HRPolicies')) {
            $permissions[] = 'hr_policies_read';
        }

        if (isModuleActive('SystemGuidelines')) {
            $permissions[] = 'system_guidelines_read';
        }

        return $permissions;
    }
}
