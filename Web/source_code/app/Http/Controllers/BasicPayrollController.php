<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaySlipAdjustRequest;
use App\Http\Requests\SalaryGenerateCreateRequest;
use App\Http\Requests\SalaryGenerateUpdateRequest;
use App\Models\Department;
use App\Repositories\BasicPayrollRepository;
use Illuminate\Http\Request;
use Throwable;

class BasicPayrollController extends Controller
{
    public function __construct(protected BasicPayrollRepository $repository) {}

    public function index(Request $request)
    {
        $data['title'] = _trans('common. Salary Generates');
        $data['collections'] = $this->repository->getPaginateData($request);
        $data['departments'] = Department::active()->get(['id', 'title']);

        return view('payroll.index')->with($data);
    }

    public function create()
    {
        $data['title'] = _trans('common.Generate');
        $data['departments'] = Department::active()->get(['id', 'title']);

        return view('payroll.create')->with($data);
    }

    public function store(SalaryGenerateCreateRequest $request)
    {
        try {
            $this->repository->store($request->validated());

            return redirect()->route('payrolls.index')->with('success', _trans('common.Generated Successfully'));
        } catch (Throwable $th) {
            return catchHandler($th);
        }
    }

    public function edit($id)
    {
        $data['title'] = _trans('common.Edit');
        $data['salaryGenerate'] = $this->repository->find($id);

        return view('payroll.edit')->with($data);
    }

    public function update(SalaryGenerateUpdateRequest $request, $id)
    {
        try {
            $this->repository->update($request->validated(), $id);

            return redirect()->route('payrolls.index')->with('success', _trans('common.Updated Successfully'));
        } catch (Throwable $th) {
            return catchHandler($th);
        }
    }

    public function destroy($id)
    {
        try {
            $this->repository->delete($id);

            return redirect()->route('payrolls.index')->with('success', _trans('common.Deleted Successfully'));
        } catch (Throwable $th) {
            return catchHandler($th);
        }
    }

    public function detail(Request $request, $id)
    {
        $data['title'] = _trans('common.Details');
        $data['details'] = $this->repository->detail($request, $id);
        $data['salaryGenerate'] = $this->repository->find($id);

        return view('payroll.detail')->with($data);
    }

    public function payslipAdjustment($id)
    {
        $data['title'] = _trans('common.Adjustment');
        $data['payslip'] = $this->repository->findPayslip($id);

        return view('payroll.adjustment')->with($data);
    }

    public function payslipAddition(PaySlipAdjustRequest $request, $id)
    {
        $data['title'] = _trans('common.Adjust');

        $payslip = $this->repository->payslipAddition($request, $id);

        return redirect()->route('payrolls.detail', $payslip->salaryGenerate->id)->with('success', _trans('common.Adjusted Successfully'));
    }

    public function payslipDeduction(PaySlipAdjustRequest $request, $id)
    {
        $data['title'] = _trans('common.Adjust');

        $payslip = $this->repository->payslipDeduction($request, $id);

        return redirect()->route('payrolls.detail', $payslip->salaryGenerate->id)->with('success', _trans('common.Adjusted Successfully'));
    }

    public function payslipDetail($id)
    {
        $data['title'] = _trans('common.Payslip Details');
        $data['payslip'] = $this->repository->findPayslip($id);

        return view('payroll.payslip-details')->with($data);
    }

    public function printPayslip($id)
    {
        $data['isPdf'] = false;
        $data['title'] = _trans('common.Payslip');
        $data['payslip'] = $this->repository->findPayslip($id);

        return view('payroll.print.payslip')->with($data);
    }

    public function downloadPayslip($id)
    {
        try {
            return $this->repository->downloadPayslipPDF($id);
        } catch (Throwable $th) {
            return catchHandler($th);
        }
    }
}
