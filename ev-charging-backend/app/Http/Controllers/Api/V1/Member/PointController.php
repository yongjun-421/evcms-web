<?php

namespace App\Http\Controllers\Api\V1\Member;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\V1\Member\PointService;

class PointController extends Controller
{
    //
    public function __construct(protected PointService $pointService) {}


    public function myPoints(Request $request)
    {
        try {
            $points = $this->pointService->getBalance(auth()->id());
            return response()->json([
                'message' => 'success',
                'data' => $points,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'error',
                'error' => $e->getMessage(),
            ], 500);
        }
    }   
    public function pointHistory(Request $request)
    {
        try {
            $history = $this->pointService->getPointHistory(auth()->id());
            return response()->json([
                'message' => 'success',
                'data' => $history,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'error',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
