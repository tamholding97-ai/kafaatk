<?php

namespace Modules\ApiVersion1\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Repositories\DepartmentRepository;
use App\Repositories\DesignationRepository;
use App\Repositories\HolidayRepository;
use App\Repositories\Leave\LeaveRequestRepository;
use App\Repositories\Leave\LeaveTypeRepository;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;
use Illuminate\Http\Request;

class CommonOptionsController extends Controller
{
    public function __construct(
        protected DepartmentRepository $departmentRepository,
        protected DesignationRepository $designationRepository,
        protected RoleRepository $roleRepository,
        protected LeaveTypeRepository $leaveTypeRepository,
        protected LeaveRequestRepository $leaveRequestRepository,
        protected HolidayRepository $holidayRepository,
        protected UserRepository $userRepository
    ) {}

    public function users()
    {
        $users = $this->userRepository->getActiveAll(['id', 'name', 'image']);

        $data = $users->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'avatar' => $user->avatar,
            ];
        });

        return successResponse('User List', $data);
    }

    public function departments()
    {
        $data = $this->departmentRepository->getActiveAll();

        return successResponse('Department List', $data);
    }

    public function designations()
    {
        $data = $this->designationRepository->getActiveAll();

        return successResponse('Designation List', $data);
    }

    public function roles()
    {
        $data = $this->roleRepository->getActiveAll();

        return successResponse('Role List', $data);
    }

    public function leaveTypes()
    {
        $data = $this->leaveTypeRepository->getAll();

        return successResponse('Leave Type List', $data);
    }

    public function assignedLeaves()
    {
        $data = $this->leaveRequestRepository->getLeaveSummary();

        return successResponse('Assign Leave List', $data);
    }

    public function holidays()
    {
        $data = $this->holidayRepository->getAll();

        return successResponse('Holiday List', $data);
    }

    public function privacyPolicyContent(Request $request)
    {
        $data = globalSetting('privacy_policy', 'base');

        return successResponse('Privacy Policy Page', $data);
    }

    public function termsConditionContent(Request $request)
    {
        $data = globalSetting('terms_and_conditions', 'base');

        return successResponse('Terms & Conditions Page', $data);
    }

    public function supportContent()
    {
        $email = globalSetting('company_email', 'brand');
        $website = globalSetting('company_domain', 'brand');
        $support_number = globalSetting('247_support', 'base');

        $html = '
        <div style="padding:20px; text-align:center;">
  <h2>Support 24/7</h2>
  <p>
    We are here to assist you around the clock. If you have any questions, concerns, or need help with our products or services, please don\'t hesitate to reach out to our support team.
  </p>

  <ul style="list-style:none; padding:0; margin:0; border-radius:10px; padding:15px; margin:10px auto;">
    <li style="margin-bottom:15px;">
      <div style="font-size:40px; color:#007bff;">📧</div>
      <h3>Email</h3>
      <p>'.$email.'</p>
    </li>

    <li style="margin-bottom:15px;">
      <div style="font-size:40px; color:#28a745;">🌐</div>
      <h3>Website</h3>
      <p>'.$website.'</p>
    </li>

    <li>
      <div style="font-size:40px; color:#dc3545;">📞</div>
      <h3>Support</h3>
      <p>'.$support_number.'</p>
    </li>
  </ul>
</div>
        ';

        return successResponse('24/7 Support Page', $html);
    }
}
