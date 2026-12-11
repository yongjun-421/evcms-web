<?php

namespace App\Http\Controllers\Api\V1\Feedback;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Feedback\StoreReviewRequest;
use App\Models\Review;
class ReviewController extends Controller
{
    //
    public function index($stationId)
    {
        $reviews = Review::where('station_id', $stationId)->with('member')->latest()->limit(3)->get();
        // $reviews = Review::where('staion_id', $stationId)
        //                 ->with('member')
        //                 ->latest()
        //                 ->get();

        return response()->json($reviews,200);
    }



    public function store(StoreReviewRequest $request)
    {
        //
        $data = $request->validated();
        $data['member_id'] = auth()->id() ?? 1;

        $review = Review::create($data);

        return response()->json($review, 200);
    }
}
