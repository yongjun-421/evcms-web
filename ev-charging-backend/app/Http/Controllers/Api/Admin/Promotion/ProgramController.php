<?php

namespace App\Http\Controllers\Api\Admin\Promotion;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Services\Admin\ProgramService;
use App\Http\Resources\Admin\ProgramResource;
use App\Http\Requests\Admin\Promotion\StoreProgramRequest;
use App\Http\Requests\Admin\Promotion\UpdateProgramRequest;
use Illuminate\Http\Request;

class ProgramController extends Controller
{
    /**
     * Inject the ProgramService to handle business logic.
     */
    public function __construct(protected ProgramService $programService) {}

    /**
     * Display a listing of the programs.
     * GET /api/admin/promotions/programs
     */
    public function index(Request $request)
    {
        $programs = $this->programService->listPrograms($request);
        return ProgramResource::collection($programs);
    }

    /**
     * Store a newly created program in storage.
     * POST /api/admin/promotions/programs
     */
    public function store(StoreProgramRequest $request)
    {
        // Service creates program and auto-determines program_type
        $program = $this->programService->createProgram($request->validated());

        return (new ProgramResource($program))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified program.
     * GET /api/admin/promotions/programs/{program}
     */
    public function show(Program $program)
    {
        // Eager load the voucher to display reward details in the UI
        $program->load('rewardVoucher')->loadCount('trackers');

        return new ProgramResource($program);
    }

    /**
     * Update the specified program in storage.
     * PUT /api/admin/promotions/programs/{program}
     */
    public function update(UpdateProgramRequest $request, Program $program)
    {
        // Service handles update logic
        $updatedProgram = $this->programService->updateProgram($program, $request->validated());

        return new ProgramResource($updatedProgram);
    }

    /**
     * Remove the specified program from storage.
     * DELETE /api/admin/promotions/programs/{program}
     */
    public function destroy(Program $program)
    {
        // Service handles protection logic (e.g., cannot delete Active programs)
        $this->programService->deleteProgram($program);

        return response()->noContent();
    }

    /**
     * Bulk delete programs.
     * DELETE /api/admin/promotions/programs
     */
    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:programs,id'
        ]);

        $this->programService->bulkDeletePrograms($request->input('ids'));

        return response()->noContent();
    }
}
