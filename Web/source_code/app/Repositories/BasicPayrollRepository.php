<?php

namespace App\Repositories;

use App\Facades\Pdf;
use App\Models\PaySlip;
use App\Models\SalaryGenerate;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Tardy\Models\TardyRecord;
use Modules\Tardy\Models\TardyRule;

class BasicPayrollRepository
{
    public function getPaginateData($request, $fields = ['*'])
    {
        $department = $request->department_id ?? null;
        $payslipType = $request->payslip_type ?? null;
        $status = $request->status ?? null;
        $search = $request->search ?? null;
        $limit = $request->limit ?? 10;

        return SalaryGenerate::select($fields)
            ->latest()
            ->with([
                'payslips',
                'department:id,title',
                'department.users.salaryConfig',
                'department.users' => function ($q) {
                    $q->whereHas('salaryConfig', function ($q2) {
                        $q2->where('payslip_type', 'monthly');
                    });
                },
            ])
            ->whereHas('department.users.salaryConfig', function ($q) {
                $q->where('payslip_type', 'monthly');
            })
            ->when($department, fn ($q) => $q->where('department_id', $department))
            ->when($payslipType, fn ($q) => $q->where('payslip_type', $payslipType))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%$search%")
                        ->orWhere('uuid', 'like', "%$search%");
                });
            })
            ->paginate($limit);
    }

    public function store($request)
    {
        return DB::transaction(function () use ($request) {
            $uuid = strtoupper($request['payslip_type'][0]).getCompanyId().getBranchId().date('YmdHis');

            $request['uuid'] = $uuid;
            $request['status'] = 'draft';
            $request['created_by'] = Auth::id();
            $request['force_generated'] = $request['force_generated'] ?? 0;

            if ($request['payslip_type'] === 'monthly') {
                $request['start_date'] = Carbon::createFromFormat('Y-m', $request['month'])->startOfMonth()->toDateString();
                $request['end_date'] = Carbon::createFromFormat('Y-m', $request['month'])->endOfMonth()->toDateString();
            } elseif ($request['payslip_type'] === 'weekly') {
                $weekString = $request['week'];

                [$year, $weekNumber] = explode('-W', $weekString);

                $start = Carbon::now()->setISODate($year, $weekNumber)->startOfWeek(Carbon::MONDAY);
                $end = Carbon::now()->setISODate($year, $weekNumber)->endOfWeek(Carbon::SUNDAY);

                $request['start_date'] = $start->toDateString();
                $request['end_date'] = $end->toDateString();
            } elseif ($request['payslip_type'] === 'daily') {
                $request['start_date'] = Carbon::parse($request['date'])->toDateString();
                $request['end_date'] = Carbon::parse($request['date'])->toDateString();
            }

            $exist = SalaryGenerate::where('department_id', $request['department_id'])
                ->where('payslip_type', $request['payslip_type'])
                ->where('start_date', $request['start_date'])
                ->where('end_date', $request['end_date'])
                ->exists();

            if ($exist) {
                throwException('Salary already generated for this period.');
            }

            $users = User::select('id', 'name', 'department_id')
                ->with(['salaryConfig'])
                ->companyBranchFilter()
                ->where('department_id', $request['department_id'])
                ->whereHas('salaryConfig', fn ($query) => $query->where('payslip_type', $request['payslip_type']))
                ->isActive()
                ->get();

            if (count($users) == 0) {
                throwException('This department currently has no employees.');
            }

            $missingSalary = $users->filter(function ($user) {
                return empty(optional($user->salaryConfig)->basic_salary);
            });

            if ($missingSalary->isNotEmpty()) {
                throwException('Please set basic salary first for all employees before generating payslip.');
            }

            $salaryGenerate = SalaryGenerate::create($request);

            $this->actionLog($salaryGenerate, 'Salary Generated for '.Auth::user()->name);

            $payload = $users
                ->map(fn ($user, $key) => [
                    'uuid' => $uuid.$key,
                    'user_id' => $user->id,
                    'salary_generate_id' => $salaryGenerate->id,
                    'type' => $request['payslip_type'],
                    'basic_salary' => @$user->salaryConfig->basic_salary ?? 0,
                    'gross_salary' => @$user->salaryConfig->gross_salary ?? 0,
                ])
                ->toArray();

            PaySlip::insert($payload);

            $this->updatePayslip($salaryGenerate);

            return $salaryGenerate;
        });
    }

    public function update($payload, $id)
    {
        return DB::transaction(function () use ($payload, $id) {
            $salaryGenerate = $this->find($id);

            $payload['created_by'] = Auth::id();
            $payload['force_generated'] = $payload['force_generated'] ?? 0;
            $payload['note'] = $payload['note'];

            $salaryGenerate->update($payload);

            $this->actionLog($salaryGenerate, 'Salary Generate Updated for '.Auth::user()->name);

            return $salaryGenerate;
        });
    }

    public function delete($id)
    {
        $salaryGenerate = $this->find($id);

        if ($salaryGenerate->status == 'draft') {
            PaySlip::where('salary_generate_id', $salaryGenerate->id)->delete();

            return $salaryGenerate->delete();
        }

        throw new Exception('This salary generate can not be deleted');
    }

    public function find($id)
    {
        return SalaryGenerate::findOrFail($id);
    }

    public function findPayslip($id)
    {
        return PaySlip::with([
            'salaryGenerate',
            'user:id,name,department_id,designation_id,employee_id',
            'user.department',
            'user.designation',
            'user.salaryConfig',
        ])->findOrFail($id);
    }

    public function detail($request, $id)
    {
        $status = $request->status ?? null;
        $search = $request->search ?? null;
        $limit = $request->limit ?? 10;

        return PaySlip::with(['user:id,name,employee_id'])
            ->where('salary_generate_id', $id)
            ->when($search, fn ($query) => $query->whereHas('user', fn ($q) => $q->where('name', 'like', "%$search%")))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate($limit);
    }

    public function payslipAddition($request, $id)
    {
        $payslip = $this->findPayslip($id);

        // Reset deduction completely
        $this->resetAdjustment($payslip, 'addition');

        // Apply fresh deductions only
        $this->applyAdjustment($payslip, $request, 'addition');

        $payslip->save();

        return $payslip;
    }

    public function payslipDeduction($request, $id)
    {
        $payslip = $this->findPayslip($id);

        // Reset deduction completely
        $this->resetAdjustment($payslip, 'deduction');

        // Apply fresh deductions only
        $this->applyAdjustment($payslip, $request, 'deduction');

        $payslip->save();

        return $payslip;
    }

    public function updatePayslip($salaryGenerate)
    {
        $salaryDeductionFrom = globalSetting('salary_deduction_from', 'base');

        foreach ($salaryGenerate->payslips as $payslip) {
            $userId = $payslip->user_id;
            $startDate = $salaryGenerate->start_date;
            $endDate = $salaryGenerate->end_date;
            $isForceGenerate = $salaryGenerate->force_generated ?? false;

            // Decide deduction apply on basic or gross salary
            if ($salaryDeductionFrom === 'basic_salary') {
                $deductionApplyOn = $payslip->basic_salary;
            } else {
                $deductionApplyOn = $payslip->gross_salary;
            }

            $attendanceSummary = (new DutyCalendarRepository)->getAttendanceSummary($userId, $startDate, $endDate, $isForceGenerate);

            if ($attendanceSummary['total_present'] == 0) {
                continue;
            }

            $perDayDeduction = $deductionApplyOn / $attendanceSummary['total_working_days'];

            // Get Tardy Deduction
            $summaryArrays = [];
            $tardyDeduction = 0;
            if (isModuleActive('Tardy')) {
                $getTardyDeduction = $this->getTardyDeduction($userId, $startDate, $endDate, $perDayDeduction, $salaryDeductionFrom);
                $tardyDeduction = @$getTardyDeduction['total_deduction'] ?? 0;

                $summaryArrays[] = $getTardyDeduction['summary'] ?? [];
            }

            $absentDeduction = $attendanceSummary['total_absent'] * $perDayDeduction;

            // Calculate total deduction
            $totalDeduction = $tardyDeduction + $absentDeduction;

            // Calculate net salary
            $netSalary = $payslip->gross_salary - $totalDeduction;

            if ($absentDeduction > 0) {
                $absentSummary[] = [
                    'name' => 'Absent',
                    'is_fixed_amount' => true,
                    'amount_rate' => round($perDayDeduction, 2),
                    'amount' => round($absentDeduction, 2),
                    'absent_days' => @$attendanceSummary['total_absent'],
                    'type' => 'pre-tax',
                    'deduction_from' => $salaryDeductionFrom,
                ];
            }

            // collect all possible summary arrays
            $summaryArrays[] = @$absentSummary ?? [];

            // merge all arrays at once
            $deductionSummary = array_merge(...$summaryArrays);

            $updateData = [
                'total_allowance' => 0,
                'total_deduction' => round($totalDeduction),
                'allowance_summary' => [],
                'deduction_summary' => $deductionSummary,
                'attendance_summary' => $attendanceSummary,
                'adjusted_basic' => round($netSalary),
                'net_salary' => round($netSalary),
                'status' => 'reviewed',
            ];

            // Update payslip
            $payslip->update($updateData);
        }

        return true;
    }

    public function downloadPayslipPDF($id)
    {
        $payslip = $this->findPayslip($id);

        $pdf = Pdf::setOptions(['isRemoteEnabled' => true])
            ->setPaper([0, 0, 650, 900], 'portrait')
            ->loadView('payroll.print.payslip', [
                'payslip' => $payslip,
                'isPdf' => true,
            ]);

        return $pdf->download("payslip-$id.pdf");
    }

    private function getTardyDeduction($userId, $startDate, $endDate, $perDayDeduction, $salaryDeductionFrom)
    {
        $totalDeduction = 0;
        $tardySummary = [];

        $tardyRules = TardyRule::active()->get();

        foreach ($tardyRules as $tardyRule) {
            // Count tardy occurrences for this rule
            $violationCount = TardyRecord::where('user_id', $userId)
                ->where('tardy_rule_id', $tardyRule->id)
                ->whereBetween('date', [$startDate, $endDate])
                ->where('exempt_from_penalties', 0)
                ->count();

            if ($violationCount >= $tardyRule->consider_days) {
                // Calculate how many full cycles of violation occurred
                $cycles = floor($violationCount / $tardyRule->consider_days);

                $deductionDays = $cycles * $tardyRule->deduction_days;
                $totalDeduction += $deductionDays * $perDayDeduction;

                $tardySummary[] = [
                    'tardy_rule_id' => $tardyRule->id,
                    'name' => $tardyRule->title,
                    'is_fixed_amount' => true,
                    'amount_rate' => round($perDayDeduction, 2),
                    'amount' => round($deductionDays * $perDayDeduction, 2),
                    'type' => 'pre-tax',
                    'deduction_from' => $salaryDeductionFrom,
                ];
            }
        }

        return [
            'total_deduction' => $totalDeduction,
            'summary' => $tardySummary,
        ];
    }

    private function resetAdjustment($payslip, $type)
    {
        if ($type === 'addition') {
            $payslip->allowance_summary = [];
            $payslip->total_allowance = 0;
        } else {
            $payslip->deduction_summary = [];
            $payslip->total_deduction = 0;
        }
    }

    private function applyAdjustment($payslip, $request, $type)
    {
        $titles = $request->titles ?? [];
        $amounts = $request->amounts ?? [];
        $adjustTypes = $request->adjust_types ?? [];

        $newItems = [];
        $total = 0;

        foreach ($titles as $index => $title) {
            $amount = (float) ($amounts[$index] ?? 0);
            $isFixedAmount = (bool) ($adjustTypes[$index] ?? 1);

            $newItems[] = [
                'name' => $title,
                'amount' => round($amount, 2),
                'amount_rate' => round($amount, 2),
                'is_fixed_amount' => $isFixedAmount,
            ];

            $total += $amount;
        }

        if ($type === 'addition') {
            $payslip->allowance_summary = $newItems;
            $payslip->total_allowance = $total;
        } else {
            $payslip->deduction_summary = $newItems;
            $payslip->total_deduction = $total;
        }
    }

    private function actionLog($model, $action, $message = '')
    {
        $history = json_decode($model->action_log, true) ?? [];

        $array = [
            'action_by' => Auth::id(),
            'action_date' => now()->format('Y-m-d'),
            'action_time' => now()->format('H:i:s'),
            'action' => $action,
            'message' => $model->notes,
            'status' => $model->status,
        ];

        $history[] = $array;

        $model->update(['action_log' => json_encode($history)]);
    }
}
