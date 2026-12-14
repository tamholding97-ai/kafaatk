<?php

namespace Modules\ApiVersion1\Http\Controllers;

use App\Repositories\RoleRepository;
use Illuminate\Routing\Controller;

class RoleController extends Controller
{
    public function __construct(protected RoleRepository $repository) {}

    public function index()
    {
        return view('apiversion1::index');
    }

    public function list()
    {
        $data = $this->repository->getActiveAll();

        return successResponse('Role List', $data);
    }
}
