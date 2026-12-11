<?php

namespace App\Http\Controllers\Api\V1\Feedback;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Feedback\StoreFeedbackRequest;
use Illuminate\Http\Request;
use App\Models\Feedback;

class FeedbackController extends Controller
{
    //
    public function index()
    {
        $feedbacks = Feedback::all();
        return response()->json($feedbacks);
    }
    
    public function store(StoreFeedbackRequest $request)
    {
        $data = $request->validated();
        $data['member_id'] = auth()->id();
        $feedback = Feedback::create($data);

        return response()->json($feedback, 200);
    }
}
