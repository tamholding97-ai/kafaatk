<?php

namespace Modules\ApiVersion1\Http\Controllers;

use App\Repositories\DepartmentRepository;
use Illuminate\Routing\Controller;

class DepartmentController extends Controller
{
    public function __construct(protected DepartmentRepository $repository) {}

    public function index()
    {
        return view('apiversion1::index');
    }

    public function list()
    {
        $data = $this->repository->getActiveAll();

        return successResponse('Department List', $data);
    }
}
