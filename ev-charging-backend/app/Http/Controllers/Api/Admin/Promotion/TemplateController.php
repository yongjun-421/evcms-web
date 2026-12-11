<?php

namespace App\Http\Controllers\Api\Admin\Promotion;

use App\Http\Controllers\Controller;
use App\Models\VoucherTemplate;
use App\Services\Admin\VoucherTemplateService;
use App\Http\Resources\Admin\VoucherTemplateResource;
use App\Http\Requests\Admin\Promotion\StoreVoucherTemplateRequest;
use App\Http\Requests\Admin\Promotion\UpdateVoucherTemplateRequest;
use Illuminate\Http\Request;

class TemplateController extends Controller
{
    public function __construct(protected VoucherTemplateService $templateService) {}

    public function index(Request $request)
    {
        $templates = $this->templateService->listTemplates($request);
        // Eager load for list display efficiency
        $templates->getCollection()->load(['eligibilities.tier', 'eligibilities.plan']);
        return VoucherTemplateResource::collection($templates);
    }

    public function store(StoreVoucherTemplateRequest $request)
    {
        $template = $this->templateService->createTemplate($request->validated());
        $template->load(['eligibilities.member', 'eligibilities.tier', 'eligibilities.plan']);
        return (new VoucherTemplateResource($template))->response()->setStatusCode(201);
    }

    public function show(VoucherTemplate $voucherTemplate) // Route param name: 'voucher_template'
    {
        $voucherTemplate->load(['eligibilities.member', 'eligibilities.tier', 'eligibilities.plan']);
        return new VoucherTemplateResource($voucherTemplate);
    }

    public function update(UpdateVoucherTemplateRequest $request, VoucherTemplate $voucherTemplate)
    {
        $updated = $this->templateService->updateTemplate($voucherTemplate, $request->validated());
        $updated->load(['eligibilities.member', 'eligibilities.tier', 'eligibilities.plan']);
        return new VoucherTemplateResource($updated);
    }

    public function destroy(VoucherTemplate $voucherTemplate)
    {
        $this->templateService->deleteTemplate($voucherTemplate);
        return response()->noContent();
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate(['ids' => 'required|array', 'ids.*' => 'integer']);
        $this->templateService->bulkDeleteTemplates($request->input('ids'));
        return response()->noContent();
    }
}
