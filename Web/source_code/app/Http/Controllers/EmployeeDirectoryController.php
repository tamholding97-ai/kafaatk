<?php

namespace App\Http\Controllers;

use App\Repositories\DepartmentRepository;
use App\Repositories\DesignationRepository;
use App\Repositories\EmployeeDirectoryRepository;
use App\Repositories\UserRepository;
use Illuminate\Http\Request;

use function view;

class EmployeeDirectoryController extends Controller
{
    public function __construct(
        protected EmployeeDirectoryRepository $repository,
        protected UserRepository $userRepository,
        protected DepartmentRepository $departmentRepository,
        protected DesignationRepository $designationRepository
    ) {}

    public function index(Request $request)
    {
        $data['title'] = _trans('common.Employee Directory');
        $data['collection'] = $this->repository->getPaginateData($request);
        $data['departments'] = $this->departmentRepository->getActiveAll();
        $data['designations'] = $this->designationRepository->getActiveAll();

        return view('employee_directory.index')->with($data);
    }
}
