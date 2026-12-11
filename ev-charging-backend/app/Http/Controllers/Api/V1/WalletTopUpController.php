<?php
namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\WalletTopUp;
use App\Services\Payments\{StripeWallet, WalletLedger};
use Illuminate\Http\Request;

class WalletTopUpController extends Controller {
    public function pending(Request $request, StripeWallet $service) {
        $row = WalletTopUp::where('member_id', $request->user()->id)->where('status', 'pending')->latest()->first();
        return response()->json(['data' => $row ? $service->view($row) : null]);
    }
    public function create(Request $request, StripeWallet $service) {
        $data = $request->validate(['request_id' => 'required|uuid', 'amount' => 'required|numeric|min:10|max:1000|decimal:0,2']);
        return response()->json(['data' => $service->create($request->user(), $data['request_id'], WalletLedger::cents($data['amount']))]);
    }
    public function check(Request $request, string $id, StripeWallet $service) {
        return response()->json(['data' => $service->check($this->owned($request, $id), true)]);
    }
    public function cancel(Request $request, string $id, StripeWallet $service) {
        return response()->json(['data' => $service->check($this->owned($request, $id), true, true)]);
    }
    private function owned(Request $request, string $id): WalletTopUp {
        return WalletTopUp::where('member_id', $request->user()->id)->findOrFail($id);
    }
}
