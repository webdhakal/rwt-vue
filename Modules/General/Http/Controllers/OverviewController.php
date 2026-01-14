<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;
use App\Services\QueryService;
use Illuminate\Http\Request;
use Modules\General\Transformers\OverviewCollection;

class OverviewController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function dashboardOverview()
    {
        $overview = QueryService::dashboardOverview();

        return $this->successResponse($overview);
    }

    public function inventoryTransactions(Request $request)
    {
        $overview = QueryService::getInventoryTransactions($request->year, $request->period);

        return $this->successResponse($overview);
    }
}
