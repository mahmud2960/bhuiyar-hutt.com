<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Notification;
use App\Models\Order;
use App\Support\OrderStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderStatusController extends Controller
{
    public function editReason(Request $request, Order $order, string $status)
    {
        $this->authorizeOrder($request, $order);
        abort_unless(in_array($status, ['hold', 'cancel'], true), 404);

        return view('admin.customer.hold-cancel-form', compact('order', 'status'));
    }

    public function update(Request $request, Order $order)
    {
        $data = $request->validateWithBag('orderStatus', [
            'status' => ['required', Rule::in(array_keys(OrderStatus::editableOptions()))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $order, $data) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $admin = $this->authorizeOrder($request, $order);
            $this->saveStatus($order, $data['status'], $admin, $data['notes'] ?? null);
        });

        $response = $request->boolean('from_reason_form') ? redirect('/all-orders') : back();

        return $response->with('orderStatusSuccess', 'Order status updated to ' . OrderStatus::label($data['status']) . '.');
    }

    public function bulk(Request $request)
    {
        $statuses = array_keys(OrderStatus::editableOptions());
        $data = $request->validateWithBag('orderStatus', [
            'id' => ['required', 'array', 'min:1', 'max:100'],
            'id.*' => ['required', 'integer', 'distinct', 'min:1'],
            'action' => ['required', Rule::in(array_merge($statuses, ['delete', 'set_status']))],
            'bulk_status' => ['required_if:action,set_status', 'nullable', Rule::in($statuses)],
        ], ['id.required' => 'Select at least one order.', 'bulk_status.required_if' => 'Choose a status for the selected orders.']);
        $status = $data['action'] === 'set_status' ? $data['bulk_status'] : $data['action'];

        DB::transaction(function () use ($request, $data, $status) {
            $orders = Order::whereIn('id', $data['id'])->orderBy('id')->lockForUpdate()->get();
            abort_unless($orders->count() === count($data['id']), 404);

            foreach ($orders as $order) {
                $admin = $this->authorizeOrder($request, $order);
                if ($status === 'delete') {
                    $order->is_deleted = true;
                    $order->save();
                    $this->notify($order, $admin, 'deleted');
                } else {
                    $this->saveStatus($order, $status, $admin);
                }
            }
        });

        return back()->with('orderStatusSuccess', $status === 'delete' ? 'Selected orders deleted.' : 'Selected orders updated to ' . OrderStatus::label($status) . '.');
    }

    private function authorizeOrder(Request $request, Order $order): Admin
    {
        $admin = $request->attributes->get('verified_admin');
        abort_unless($admin instanceof Admin && ($admin->name === 'admin'
            || (int) $order->employee_id === (int) $admin->id), 403);
        abort_if($order->is_deleted, 404);

        return $admin;
    }

    private function saveStatus(Order $order, string $status, Admin $admin, ?string $notes = null): void
    {
        $order->order_status = $status;
        if ($notes !== null && in_array($status, ['cancel', 'hold'], true)) {
            $order->notes = $notes;
        }
        if ($status === 'return' && strcasecmp(trim((string) $order->courier_name), 'Pathao') === 0) {
            $order->pathao_order_status = 'return';
        }
        if ($order->isDirty()) {
            $order->save();
            $this->notify($order, $admin, 'changed to ' . OrderStatus::label($status));
        }
    }

    private function notify(Order $order, Admin $admin, string $action): void
    {
        $notification = new Notification();
        $notification->message = "Order {$order->orderId}: {$action} by {$admin->name}";
        $notification->specific_user_id = $admin->id;
        $notification->notification_for = 'user';
        $order->notification()->save($notification);
    }
}
