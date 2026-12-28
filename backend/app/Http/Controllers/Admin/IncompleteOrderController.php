<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IncompleteOrder;
use App\Models\LandingPage;
use App\Services\OrderCreationService;
use DomainException;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class IncompleteOrderController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['active', 'converted', 'dismissed', 'all'], true)
            ? $request->query('status')
            : 'active';
        $search = trim((string) $request->query('q'));

        $query = IncompleteOrder::with('order:id,orderId')
            ->orderByDesc('last_activity_at')
            ->orderByDesc('id');

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $query->where(function ($builder) use ($escaped) {
                $builder->where('name', 'like', '%' . $escaped . '%')
                    ->orWhere('phone', 'like', '%' . $escaped . '%')
                    ->orWhereHas('order', function ($order) use ($escaped) {
                        $order->where('orderId', 'like', '%' . $escaped . '%');
                    });
            });
        }

        $drafts = $query->paginate(30)->appends($request->query());
        $counts = IncompleteOrder::selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('admin.incomplete-orders.index', compact('drafts', 'counts', 'status', 'search'));
    }

    public function edit(IncompleteOrder $incompleteOrder)
    {
        $incompleteOrder->load('landingPage:id,title,slug,sections');

        return view('admin.incomplete-orders.edit', compact('incompleteOrder'));
    }

    public function convert(Request $request, IncompleteOrder $incompleteOrder, OrderCreationService $orders)
    {
        if ($incompleteOrder->status !== 'active') {
            return redirect()->route('admin.incomplete-orders.index')
                ->with('incomplete_error', 'This incomplete order has already been processed.');
        }

        $items = array_values($incompleteOrder->items ?: []);
        $validator = Validator::make($request->all(), [
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'regex:/^01[3-9][0-9]{8}$/'],
            'customer_address' => ['required', 'string', 'max:2000'],
            'delivery_area' => ['required', 'in:60,120'],
            'quantities' => ['required', 'array', 'size:' . count($items)],
            'quantities.*' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $data = $validator->validate();

        foreach ($items as $index => &$item) {
            $item['qty'] = (int) $data['quantities'][$index];
        }
        unset($item);

        try {
            $order = Cache::lock('incomplete-order-convert:' . $incompleteOrder->getKey(), 60)
                ->block(5, function () use ($incompleteOrder, $orders, $data, $items) {
                    $draft = IncompleteOrder::whereKey($incompleteOrder->getKey())->firstOrFail();

                    if ($draft->status !== 'active') {
                        throw new DomainException('This incomplete order has already been processed.');
                    }

                    $landingPage = $draft->landing_page_id
                        ? LandingPage::find($draft->landing_page_id)
                        : null;
                    $order = $orders->create([
                        'customer_name' => trim($data['customer_name']),
                        'customer_phone' => $data['customer_phone'],
                        'customer_address' => trim($data['customer_address']),
                        'delivery_area' => $landingPage && $landingPage->hasFreeDelivery()
                            ? null
                            : (int) $data['delivery_area'],
                        'order_type' => $draft->source === 'landing_page' ? 'landing_page' : 'Website',
                    ], $items, $landingPage, $draft->ip);

                    $draft->update([
                        'active_key' => null,
                        'status' => 'converted',
                        'order_id' => $order->getKey(),
                        'converted_at' => now(),
                        'last_activity_at' => now(),
                        'name' => trim($data['customer_name']),
                        'phone' => $data['customer_phone'],
                        'address' => trim($data['customer_address']),
                        'delivery_area' => (int) $order->area,
                        'items' => $items,
                        'estimated_total' => (float) $order->price,
                    ]);

                    return $order;
                });

            return redirect()->route('customer.products.order.view', $order->getKey())
                ->with('success', 'Incomplete order converted successfully.');
        } catch (LockTimeoutException $exception) {
            return back()->withInput()->with('incomplete_error', 'This order is being processed. Please try again.');
        } catch (DomainException $exception) {
            return back()->withInput()->with('incomplete_error', $exception->getMessage());
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput()->with('incomplete_error', 'Order could not be created. Please try again.');
        }
    }

    public function dismiss(IncompleteOrder $incompleteOrder)
    {
        if ($incompleteOrder->status === 'active') {
            $incompleteOrder->update([
                'active_key' => null,
                'status' => 'dismissed',
                'last_activity_at' => now(),
            ]);
        }

        return redirect()->route('admin.incomplete-orders.index')
            ->with('incomplete_status', 'Incomplete order dismissed.');
    }
}
