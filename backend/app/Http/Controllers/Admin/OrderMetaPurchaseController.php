<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderMetaPurchase;
use App\Services\MetaPurchaseSender;
use App\Support\MetaPurchaseRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderMetaPurchaseController extends Controller
{
    public function send(Request $request, Order $order, MetaPurchaseSender $sender)
    {
        if (!MetaPurchaseRecord::available()) {
            return $this->respond($request, false, 'Meta tracking tables have not been installed.');
        }
        [$ok, $message] = $sender->send($order->id, $request->attributes->get('verified_admin')->id);

        return $this->respond($request, $ok, $message);
    }

    public function block(Request $request, Order $order)
    {
        if (!MetaPurchaseRecord::available()) {
            return $this->respond($request, false, 'Meta tracking tables have not been installed.');
        }
        $admin = $request->attributes->get('verified_admin');
        $block = $request->validate(['blocked' => ['required', 'boolean']])['blocked'];
        [$ok, $message] = DB::transaction(function () use ($order, $admin, $block) {
            Order::lockForUpdate()->findOrFail($order->id);
            $record = OrderMetaPurchase::whereKey($order->id)->lockForUpdate()->first();
            if (!$record || $record->state === 'sent' || MetaPurchaseSender::isProcessing($record)) {
                return [false, 'This Meta tracking record cannot be changed.'];
            }
            $record->forceFill(['blocked_by' => $block ? $admin->id : null])->save();

            return [true, $block ? 'Order blocked from Meta.' : 'Meta block removed. No event was sent.'];
        });

        return $this->respond($request, $ok, $message);
    }

    private function respond(Request $request, bool $ok, string $message)
    {
        $request->session()->flash('orderMetaFeedback', ['success' => $ok, 'orderId' => (int) $request->route('order')->id, 'message' => $message]);
        return back();
    }
}
