<?php

namespace App\Http\Controllers\Api\V1\Member;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Services\V1\Member\VoucherService;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    //
    public function __construct(protected VoucherService $voucherService) {}

    public function getVoucherDetails($voucherId)
    {

        try {
            $voucher = $this->voucherService->getVoucherDetails($voucherId);
            return response()->json([
                'message' => 'success',
                'data' => $voucher,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'error',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    //Claimed Vouchers
    public function myVouchers(Request $request)
    {
        try {
            $vouchers = $this->voucherService->myVouchers(auth()->id());
            return response()->json([
                'message' => 'success',
                'data' => $vouchers,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'error',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function myActiveVouchers(Request $request)
    {
        try {
            $vouchers = $this->voucherService->myActiveVouchers(auth()->id());

            return response()->json([
                'message' => 'success',
                'data' => $vouchers,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'error',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function claimVoucher(Request $request)
    {
        $request->validate(['voucher_id' => 'required|integer|exists:vouchers,id',]);
        try {
            $claim = $this->voucherService->claimVoucher(auth()->id(), $request->voucher_id);
            return response()->json([
                'message' => 'Voucher claimed successfully!',
                'data' => $claim
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to claim voucher',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function redeemVoucher(Request $request)
    {
        $request->validate([
            'voucher_claim_id' => 'required|integer|exists:voucher_claims,id',
        ]);

        try {
            $claim = $this->voucherService->redeemVoucher(auth()->id(), $request->voucher_claim_id);

            return response()->json([
                'message' => 'Voucher redeemed successfully!',
                'data' => $claim
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to redeem voucher',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function availableVouchers(Request $request)
    {
        try {
            $vouchers = $this->voucherService->getAvailableVouchers(auth()->id());
            return response()->json([
                'message' => 'success',
                'data' => $vouchers,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'error',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
