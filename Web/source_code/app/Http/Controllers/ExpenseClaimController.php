<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExpenseClaimRequest;
use App\Repositories\ExpenseClaimRepository;
use Exception;
use Illuminate\Http\Request;

class ExpenseClaimController extends Controller
{
    public function __construct(
        protected ExpenseClaimRepository $expenseClaimRepository
    ) {}

    public function index(Request $request)
    {
        $data['title'] = _trans('common.Expense Claim');
        $data['formTitle'] = _trans('common.Create Expense Claim');
        $data['collection'] = $this->expenseClaimRepository->getMyPaginateData($request);

        if ($request->filled('id')) {
            $data['formTitle'] = _trans('common.Edit Expense Claim');
            $data['expenseClaim'] = $this->expenseClaimRepository->show($request->id);
        }

        return view('expense-claim.index')->with($data);
    }

    public function store(ExpenseClaimRequest $request)
    {
        try {
            $this->expenseClaimRepository->store($request->validated());

            return redirect()->back()->with('success', _trans('common.Expense claim created successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $this->expenseClaimRepository->update($request, $id);

            return redirect()->route('expense-claim.index')->with('success', _trans('common.Expense claim updated successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function delete($id)
    {
        try {
            $this->expenseClaimRepository->destroy($id);

            return redirect()->back()->with('success', _trans('common.Expense claim deleted successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function allClaims(Request $request)
    {
        $data['title'] = _trans('common.All Expense Claims');
        $data['collection'] = $this->expenseClaimRepository->getPaginateData($request);

        return view('expense-claim.all-claims')->with($data);
    }

    public function edit($id)
    {
        try {
            $data['title'] = _trans('common.Expense Claim');
            $data['formTitle'] = _trans('common.Edit Expense Claim');
            $data['expenseClaim'] = $this->expenseClaimRepository->show($id);

            return view('expense-claim.edit')->with($data);
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function updateAdmin(Request $request, $id)
    {
        try {
            $this->expenseClaimRepository->update($request, $id);

            return redirect()->route('expense-claim.allClaims')->with('success', _trans('common.Expense claim updated successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }
}
