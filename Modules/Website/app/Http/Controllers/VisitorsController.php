<?php

namespace Modules\Website\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Modules\Website\Services\VisitorCounter;

class VisitorsController extends Controller
{
    public function count(VisitorCounter $counter): JsonResponse
    {
        return response()->json(['count' => $counter->online()])->header('Cache-Control', 'no-store');
    }
}
