<?php

namespace Modules\ApiVersion1\Http\Controllers;

use App\Repositories\DesignationRepository;
use Illuminate\Routing\Controller;

class DesignationController extends Controller
{
    public function __construct(protected DesignationRepository $repository) {}

    public function index()
    {
        return view('apiversion1::index');
    }

    public function list()
    {
        $data = $this->repository->getActiveAll();

        return successResponse('Designation List', $data);
    }
}
