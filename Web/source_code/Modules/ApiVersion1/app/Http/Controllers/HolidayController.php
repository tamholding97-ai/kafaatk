<?php

namespace Modules\ApiVersion1\Http\Controllers;

use App\Repositories\HolidayRepository;
use Illuminate\Routing\Controller;

class HolidayController extends Controller
{
    public function __construct(protected HolidayRepository $repository) {}

    public function index()
    {
        return view('apiversion1::index');
    }

    public function list()
    {
        $data = $this->repository->getAll();

        return successResponse('Holiday List', $data);
    }
}
