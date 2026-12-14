<?php

namespace Database\Seeders\Leave;

use App\Models\Leave\LeaveAssign;
use App\Models\Leave\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class LeaveRequestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $input = session()->get('input');
        $company_id = @$input['company_id'] ?? 1;
        $branch_id = @$input['branch_id'] ?? 1;

        // Get active users
        $users = User::isActive()
            ->where('company_id', $company_id)
            ->where('branch_id', $branch_id)
            ->get();

        if ($users->isEmpty()) {
            $this->command->info('No active users found. Skipping leave request seeding.');

            return;
        }

        // Get leave assignments
        $leaveAssigns = LeaveAssign::where('status', 'active')
            ->where('company_id', $company_id)
            ->where('branch_id', $branch_id)
            ->with('type')
            ->get();

        if ($leaveAssigns->isEmpty()) {
            $this->command->info('No active leave assignments found. Skipping leave request seeding.');

            return;
        }

        $this->command->info('Creating leave requests...');

        // Status options with weighted probabilities
        $statuses = [
            'approved' => 60, // 60% chance
            'pending' => 20, // 20% chance
            'rejected' => 10, // 10% chance
            'cancelled' => 5, // 5% chance
        ];

        // Generate leave requests for current month and next month
        $startDate = Carbon::now()->subMonth(2)->startOfMonth(); // Start of previous month
        $endDate = Carbon::now()->yesterday(); // End of next month

        // Create leave requests for each day in the date range
        $currentDate = $startDate->copy();

        while ($currentDate->lte($endDate)) {
            // Select 5 random users for this day
            $selectedUsers = $users->random(min(5, $users->count()));

            foreach ($selectedUsers as $user) {
                // Get department-specific leave assignments
                $departmentLeaveAssigns = $leaveAssigns->where('department_id', $user->department_id);

                // Get user-specific leave assignments
                $userLeaveAssigns = $leaveAssigns->where('user_id', $user->id);

                // Combine both types of leave assignments
                $availableLeaveAssigns = $departmentLeaveAssigns->merge($userLeaveAssigns);

                if ($availableLeaveAssigns->isEmpty()) {
                    continue;
                }

                // Select a random leave assignment
                $leaveAssign = $availableLeaveAssigns->random();

                // Create leave for this specific day
                $leaveFrom = $currentDate->copy();
                $leaveTo = $currentDate->copy(); // Single day leave

                // Apply date should be before the leave date
                $applyDate = (clone $leaveFrom)->subDays(rand(5, 15));

                // Get potential substitutes (excluding the user)
                $potentialSubstitutes = $users->where('id', '!=', $user->id)
                    ->where('department_id', $user->department_id);

                $substituteId = $potentialSubstitutes->isNotEmpty()
                    ? $potentialSubstitutes->random()->id
                    : null;

                // Get manager
                $managerId = $user->manager_id ?? ($users->where('is_admin', 1)->first()->id ?? 1);

                // Create action log for approved status
                $actionLog = $this->generateActionLog('approved', $user->id, $managerId);

                // Create the leave request
                LeaveRequest::create([
                    'leave_assign_id' => $leaveAssign->id,
                    'user_id' => $user->id,
                    'apply_date' => $applyDate->format('Y-m-d'),
                    'leave_from' => $leaveFrom->format('Y-m-d'),
                    'leave_to' => $leaveTo->format('Y-m-d'),
                    'days' => 1, // Single day leave
                    'reason' => $this->getRandomReason($leaveAssign->type->name),
                    'response' => $this->getRandomResponse('approved'),
                    'substitute_id' => $substituteId,
                    'attachments' => null,
                    'status' => 'approved',
                    'manager_id' => $managerId,
                    'referred_to' => null,
                    'action_log' => json_encode($actionLog),
                    'company_id' => $company_id,
                    'branch_id' => $branch_id,
                    'created_at' => $applyDate,
                    'updated_at' => $applyDate->addDays(rand(1, 3)),
                ]);
            }

            $currentDate->addDay();
        }

        $this->command->info('Leave requests seeded successfully!');
    }

    /**
     * Generate action log based on status
     *
     * @param  string  $status
     * @param  int  $userId
     * @param  int  $managerId
     * @return array
     */
    private function generateActionLog($status, $userId, $managerId)
    {
        $now = Carbon::now();
        $actionLog = [
            [
                'action_by' => $userId,
                'referred_to' => null,
                'action_date' => $now->format('Y-m-d'),
                'action_time' => $now->format('H:i:s'),
                'action' => 'Applied for Leave',
                'message' => 'Leave request submitted',
                'ref_comment' => '',
            ],
        ];

        if ($status !== 'pending') {
            $actionDate = (clone $now)->addDays(rand(1, 3));

            $actionLog[] = [
                'action_by' => $managerId,
                'referred_to' => $status === 'referred' ? rand(2, 5) : null,
                'action_date' => $actionDate->format('Y-m-d'),
                'action_time' => $actionDate->format('H:i:s'),
                'action' => ucfirst($status),
                'message' => $status === 'referred' ? 'Referred to HR for review' : "Leave request {$status}",
                'ref_comment' => '',
            ];
        }

        return $actionLog;
    }

    /**
     * Generate a random reason based on leave type
     *
     * @param  string  $leaveType
     * @return string
     */
    private function getRandomReason($leaveType)
    {
        $reasons = [
            'Casual Leave' => [
                'Need to attend a family function',
                'Personal errands to take care of',
                'Taking a short break for personal well-being',
                'Family visit planned',
                'Need to attend to some personal matters',
            ],
            'Sick Leave' => [
                'Not feeling well due to fever and body ache',
                'Doctor advised rest due to illness',
                'Down with flu and need rest',
                'Medical appointment scheduled',
                'Recovering from a minor surgery',
            ],
            'Maternity Leave' => [
                'Due date approaching, need time for pre-delivery preparations',
                'Doctor advised rest before delivery',
                'Need time for post-delivery recovery and childcare',
                'Complications requiring extended rest',
                'Prenatal appointments and rest',
            ],
            'Paternity Leave' => [
                'Wife expecting delivery soon',
                'Need to support spouse after childbirth',
                'Family responsibilities after newborn arrival',
                'Need to take care of spouse and newborn',
                'Supporting family during this important time',
            ],
            'Leave Without Pay' => [
                'Extended personal travel planned',
                'Family emergency requiring extended absence',
                'Personal development opportunity',
                'Need extended time off for personal reasons',
                'Attending a family event abroad',
            ],
        ];

        // Get reasons specific to leave type, or use general reasons if type not found
        $typeReasons = $reasons[$leaveType] ?? [
            'Need time off for personal reasons',
            'Require leave for important matters',
            'Planned absence for personal commitments',
            'Taking time off for personal well-being',
            'Need to attend to personal responsibilities',
        ];

        return $typeReasons[array_rand($typeReasons)];
    }

    /**
     * Generate a random response based on status
     *
     * @param  string  $status
     * @return string|null
     */
    private function getRandomResponse($status)
    {
        $responses = [
            'approved' => [
                'Approved as per company policy',
                'Request approved. Enjoy your time off',
                'Leave request granted as requested',
                'Approved based on team availability',
                'Leave approved. Please ensure handover before leaving',
            ],
            'rejected' => [
                'Rejected due to high workload during requested period',
                'Cannot approve due to critical project deadlines',
                'Team is understaffed during requested period',
                'Request denied due to business requirements',
                'Unable to approve due to department constraints',
            ],
            'cancelled' => [
                'Cancelled as per your request',
                'Leave cancelled as discussed',
                'Request cancelled as requested',
                'Leave cancelled due to change in plans',
                'Cancelled based on your notification',
            ],
            'referred' => [
                'Referring to HR for further review',
                'Need additional approval from department head',
                'Forwarded to HR for policy verification',
                'Referring to senior management for approval',
                'Needs further review by HR department',
            ],
        ];

        if (! isset($responses[$status])) {
            return null;
        }

        return $responses[$status][array_rand($responses[$status])];
    }

    /**
     * Get a random status based on weighted probabilities
     *
     * @param  array  $statuses
     * @return string
     */
    private function getRandomWeightedStatus($statuses)
    {
        $total = array_sum($statuses);
        $rand = rand(1, $total);

        $sum = 0;
        foreach ($statuses as $status => $weight) {
            $sum += $weight;
            if ($rand <= $sum) {
                return $status;
            }
        }

        return 'pending'; // Default fallback
    }
}
