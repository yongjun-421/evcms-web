<?php

namespace App\Http\Controllers\Api\Admin\Promotion;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Services\Admin\VoucherService;
use App\Http\Resources\Admin\VoucherResource;
use App\Http\Requests\Admin\Promotion\StoreVoucherRequest;
use App\Http\Requests\Admin\Promotion\UpdateVoucherRequest;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    /**
     * Dependency Injection of the Service Layer.
     */
    public function __construct(protected VoucherService $voucherService) {}

    /**
     * Display a listing of vouchers.
     * GET /api/admin/promotions/vouchers
     */
    public function index(Request $request)
    {
        $vouchers = $this->voucherService->listVouchers($request);

        // Eager load relationships for the list view column.
        // can show "Gold, Silver" instead of just IDs.
        $vouchers->getCollection()->load([
            'eligibilities.tier',
            'eligibilities.plan'
        ]);

        return VoucherResource::collection($vouchers);
    }

    /**
     * Store a newly created voucher.
     * POST /api/admin/promotions/vouchers
     */
    public function store(StoreVoucherRequest $request)
    {
        $voucher = $this->voucherService->createVoucher($request->validated());

        $voucher->load([
            'eligibilities.member',
            'eligibilities.tier',
            'eligibilities.plan'
        ]);

        return (new VoucherResource($voucher))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified voucher.
     * GET /api/admin/promotions/vouchers/{voucher}
     */
    public function show(Voucher $voucher)
    {
        // Eager load necessary relationships for the edit form
        // 'eligibilities.eligible' is needed to get Member names for specific_members targeting
        $voucher->load([
            'eligibilities.member',
            'eligibilities.tier',
            'eligibilities.plan'
        ]);

        return new VoucherResource($voucher);
    }

    /**
     * Update the specified voucher.
     * PUT /api/admin/promotions/vouchers/{voucher}
     */
    public function update(UpdateVoucherRequest $request, Voucher $voucher)
    {
        $updatedVoucher = $this->voucherService->updateVoucher($voucher, $request->validated());

        // Reload relationships to reflect changes
        $updatedVoucher->load([
            'eligibilities.member',
            'eligibilities.tier',
            'eligibilities.plan'
        ]);

        return new VoucherResource($updatedVoucher);
    }

    /**
     * Remove the specified voucher.
     * DELETE /api/admin/promotions/vouchers/{voucher}
     */
    public function destroy(Voucher $voucher)
    {
        // Service handles protection logic (e.g., checks if active)
        $this->voucherService->deleteVoucher($voucher);
        return response()->noContent();
    }

    /**
     * Bulk delete vouchers.
     * DELETE /api/admin/promotions/vouchers
     */
    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:vouchers,id'
        ]);

        $this->voucherService->bulkDeleteVouchers($request->input('ids'));
        return response()->noContent();
    }

    /**
     * Generate a unique random voucher code.
     * POST /api/admin/promotions/vouchers/generate-code
     */
    public function generateCode()
    {
        $code = $this->voucherService->generateUniqueCode();
        return response()->json(['code' => $code]);
    }

    /**
     * Get a list of vouchers for dropdowns.
     * GET /api/admin/promotions/all-vouchers
     */
    public function all(Request $request)
    {
        $vouchers = $this->voucherService->getAllVouchers($request);
        return response()->json($vouchers);
    }
}
