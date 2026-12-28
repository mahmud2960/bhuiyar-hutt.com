<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Order;
use App\Models\OrderDetails;
use App\Models\Product;
use App\Models\SteadfastSetting;
use App\Services\SteadfastDeliverySync;
use App\Services\SteadfastTrackingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Codeboxr\PathaoCourier\Facade\PathaoCourier;
use Illuminate\Support\Facades\Log;
use Session;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

class ReportController extends Controller
{
    public function ordersReport(Request $request)
    {
        $sql = OrderDetails::with('product', 'order')->where('is_deleted', '!=', true)->orderBy('created_at', 'desc');

        if (isset($request->from)) {
            $sql->whereDate('created_at', '>=', $request->from);
        }
        if (isset($request->to)) {
            $sql->whereDate('created_at', '<=', $request->to);
        }

        $ordersReports = $sql->paginate(10);
        return view('admin.customer.report', compact('ordersReports'));
    }

    public function ordersCancel(Request $request){
         if(session('name') == 'admin'){
            $sql = Order::with('product', 'orderDetails')->where('order_status', 'cancel')->where('is_deleted', '!=', true)->orderBy('created_at', 'desc');
            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                });
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
            if(isset($request->user_id)){
                $sql->where('employee_id', (int)$request->user_id);
            }
        }

        else{
            $employee_id = Session::get('id');
            $sql = Order::with('orderDetails', 'admin')
            ->where('employee_id', $employee_id)
            ->where('order_status', 'cancel')
            ->where('is_deleted', '!=', true)
            ->orderBy('created_at', 'desc');

            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                });
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
        }
        $cancel_orders = $sql->paginate(50);
        $users = Admin::orderBy('id', 'desc')->where('id', '!=', session()->get('id'))->get();
        return view('admin.customer.order-cancel', compact('cancel_orders', 'users'));
    }

    public function ordersHold(Request $request){
        $sql = Order::with('product', 'orderDetails')->where('order_status', 'hold')->where('is_deleted', '!=', true)->orderBy('created_at', 'desc');

        if (isset($request->search)) {
            $searchTerm = $request->search;
            $sql->where(function ($query) use ($searchTerm) {
            $query->orWhere('phone', $searchTerm)
            ->orWhere('orderId', $searchTerm);
            })->get();
            //$sql->orWhere('orderId', $request->search)->orWhere('phone', $request->search);
        }

        $hold_orders = $sql->paginate(50);
        return view('admin.customer.order-hold', compact('hold_orders'));
    }

    public function ordersPending(Request $request){
        if(session('name') == 'admin'){
            $sql = Order::with('orderDetails', 'admin')->orderBy('id', 'desc')->where('order_status', 'pending')->where('is_deleted', '!=', true);
            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
                //$sql->orWhere('orderId', $request->search)->orWhere('phone', $request->search);
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
            if(isset($request->user_id)){
                $sql->where('employee_id', (int)$request->user_id);
            }
        }
        else{
            $employee_id = Session::get('id');
            $sql = Order::with('orderDetails', 'admin')
            ->where('employee_id', $employee_id)
            ->where('order_status', 'pending')
            ->where('is_deleted', '!=', true)
            ->orderBy('created_at', 'desc');

            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
        }

        $orders = $sql->paginate(50);
        $users = Admin::orderBy('id', 'desc')->where('id', '!=', session()->get('id'))->get();
        return view('admin.customer.order-pending', compact('orders', 'users'));
    }

    public function ordersComplete(Request $request){
        $sql = Order::with('orderDetails', 'admin')->where('order_status', 'complete')
            ->where('is_deleted', false)->orderByDesc('created_at');
        if ($request->attributes->get('verified_admin')->name !== 'admin') {
            $sql->where('employee_id', $request->attributes->get('verified_admin')->id);
        }

        if (isset($request->search)) {
            $sql->where(fn ($query) => $query->where('orderId', $request->search)->orWhere('phone', $request->search));
        }
        if ($request->filled('from')) $sql->whereDate('created_at', '>=', $request->from);
        if ($request->filled('to')) $sql->whereDate('created_at', '<=', $request->to);
        $complete_orders = $sql->paginate(50);
        return view('admin.customer.order-complete', compact('complete_orders'));
    }

    public function ordersDelivery(Request $request){
        if(session('name') == 'admin'){
            $sql = Order::with('orderDetails', 'admin')->orderBy('id', 'desc')->where('order_status', 'delivered')
                ->where('is_deleted', '!=', true);
            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
                //$sql->orWhere('orderId', $request->search)->orWhere('phone', $request->search);
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
        }
        else{
            $employee_id = Session::get('id');
            $sql = Order::with('orderDetails', 'admin')
            ->where('employee_id', $employee_id)
            ->where('order_status', 'delivered')
            ->where('is_deleted', '!=', true)
            ->orderBy('created_at', 'desc');

            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
        }

        $delivered_orders = $sql->paginate(50);
        // dd($delivered_orders);
        return view('admin.customer.delivery-order-list', compact('delivered_orders'));
    }

    public function pendingPaymentOrder (Request $request)
    {
        if(session('name') == 'admin'){
            $sql = Order::with('orderDetails', 'admin')->orderBy('id', 'desc')->where('order_status', 'pending payment')->where('is_deleted', '!=', true);
            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
                //$sql->orWhere('orderId', $request->search)->orWhere('phone', $request->search);
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
        }
        else{
            $employee_id = Session::get('id');
            $sql = Order::with('orderDetails', 'admin')
            ->where('employee_id', $employee_id)
            ->where('order_status', 'pending payment')
            ->where('is_deleted', '!=', true)
            ->orderBy('created_at', 'desc');

            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
        }

        $pending_payment_orders = $sql->paginate(50);
        return view('admin.customer.pending-payment-order-list', compact('pending_payment_orders'));
    }

    public function invoiceList (Request $request)
    {
        if(session('name') == 'admin'){
            $sql = Order::with('orderDetails', 'admin')->orderBy('id', 'desc')->where('order_status', 'complete')->where('is_deleted', '!=', true);
            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
                //$sql->orWhere('orderId', $request->search)->orWhere('phone', $request->search);
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            if(isset($request->user_id)){
                $sql->where('employee_id', (int)$request->user_id);
            }
            //Searching...
        }
        else{
            $employee_id = Session::get('id');
            $sql = Order::with('orderDetails', 'admin')
            ->where('employee_id', $employee_id)
            ->where('order_status', 'complete')
            ->where('is_deleted', '!=', true)
            ->orderBy('created_at', 'desc');

            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
        }

        $orders = $sql->paginate(100);
        $users = Admin::orderBy('id', 'desc')->where('id', '!=', session()->get('id'))->get();
        return view('admin.customer.invoice_orders', compact('orders', 'users'));
    }

    public function allOrders(Request $request)
    {
        $sql = Order::with('orderDetails', 'admin')->where('is_deleted', '!=', true);
        if (session('name') === 'admin') {
            $sql->latest('id');
            if ($request->filled('user_id')) {
                $sql->where('employee_id', (int) $request->user_id);
            }
        } else {
            $sql->where('employee_id', session('id'))->latest('created_at');
        }

        $search = $request->query('search');
        if (is_string($search) && ($search = trim($search)) !== '') {
            $pattern = '%' . strtr(mb_strtolower($search), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $digits = preg_replace('/[+\s().-]+/u', '', strtr($search, [
                '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
                '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
            ]));

            $sql->where(function ($query) use ($pattern, $digits) {
                $query->whereRaw("LOWER(orders.name) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(orders.orderId) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("orders.phone LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(orders.address) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('orderDetails.product', fn ($products) =>
                        $products->whereRaw("LOWER(products.name) LIKE ? ESCAPE '!'", [$pattern]));

                if ($digits !== null && ctype_digit($digits)) {
                    $phonePart = str_starts_with($digits, '8801') ? substr($digits, 2) : $digits;
                    $query->orWhereRaw(
                        "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(orders.phone, '+', ''), ' ', ''), '-', ''), '(', ''), ')', ''), '.', '') LIKE ?",
                        ['%' . $phonePart . '%']
                    );
                }
            });
        }
        if ($request->filled('from')) {
            $sql->whereDate('created_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $sql->whereDate('created_at', '<=', $request->to);
        }
        $all_orders = $sql->paginate(100)->withQueryString();
        $users = Admin::orderBy('id', 'desc')->where('id', '!=', session()->get('id'))->get();

        $type = 'allOrders';
        return view('admin.customer.order-list', compact('all_orders', 'users', 'type'));
    }

    public function transferredOrders(Request $request)
    {
        if(session('name') == 'admin'){
            $sql = Order::with('orderDetails', 'admin')->where('order_status', 'transferred')->orderBy('id', 'desc')->where('is_deleted', '!=', true);

            //Searching...
            if (isset($request->search)) {
                $sql->orWhere('orderId', $request->search)->orWhere('phone', $request->search);
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
            if(isset($request->user_id)){
                $sql->where('employee_id', (int)$request->user_id);
            }

        }
        else{
            $employee_id = Session::get('id');
            $sql = Order::with('orderDetails', 'admin')
            ->where('employee_id', $employee_id)
            ->where('is_transferred', true)
            ->orderBy('created_at', 'desc')->where('is_deleted', '!=', true);

            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
        }
        $all_orders = $sql->paginate(100);
        //dd($all_orders);
        $users = Admin::orderBy('id', 'desc')->where('id', '!=', session()->get('id'))->get();

        $type = 'transferredOrders';
        return view('admin.customer.order-list', compact('all_orders', 'users', 'type'));
    }

        public function deletedOrder (Request $request)
    {
        if(session('name') == 'admin'){
            $sql = Order::with('orderDetails', 'admin')->where('is_deleted', true)->orderBy('id', 'desc');

            //Searching...
            if (isset($request->search)) {
                $sql->orWhere('orderId', $request->search)->orWhere('phone', $request->search);
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
            if(isset($request->user_id)){
                $sql->where('employee_id', (int)$request->user_id);
            }

        }
        else{
            $employee_id = Session::get('id');
            $sql = Order::with('orderDetails', 'admin')
            ->where('employee_id', $employee_id)
            ->where('is_deleted', true)
            ->orderBy('created_at', 'desc');

            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
        }
        $orders = $sql->paginate(100);
        $users = Admin::orderBy('id', 'desc')->where('id', '!=', session()->get('id'))->get();
        return view('admin.customer.deleted-orders', compact('orders', 'users'));
    }


    public function userOrderUpdate(Request $request, $id, SteadfastDeliverySync $steadfastSync)
    {
        $validated = $request->validate([
            'items' => 'sometimes|array',
            'items.*' => 'required|integer|min:1|max:9999',
            'unit_prices' => 'sometimes|array',
            'unit_prices.*' => 'required|numeric|min:0',
            'area' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'advance' => 'nullable|numeric|min:0',
            'courier' => 'nullable|in:Steadfast,Pathao,Others',
        ]);
        $product = Product::find($request->related_product_id);

        DB::transaction(function () use ($request, $id, $validated, $product) {
            $order = Order::lockForUpdate()->findOrFail($id);
            $admin = $request->attributes->get('verified_admin');
            abort_unless($admin && ($admin->name === 'admin' || (int) $order->employee_id === (int) $admin->id), 403);
            abort_if($order->is_deleted, 404);
            $details = $order->orderDetails()->get();
            foreach ($details as $detail) {
                $detail->qty = $validated['items'][$detail->id] ?? $detail->qty;
                $detail->price = $validated['unit_prices'][$detail->id] ?? $detail->price;
                if ($detail->isDirty()) {
                    $detail->save();
                }
            }

            if ($product) {
                $productOrder = new OrderDetails();
                $productOrder->order_id = $order->id;
                $productOrder->product_id = $product->id;
                $productOrder->qty = 1;
                $productOrder->price = $product->discount_price ?? $product->regular_price;
                $productOrder->save();
                $details->push($productOrder);
            }

            $order->name = $request->name;
            $order->phone = $request->phone;
            if ($request->has('email')) {
                $order->email = $request->email;
            }
            $order->address = $request->address;
            $order->area = $validated['area'] ?? 0;
            $order->discount = $validated['discount'] ?? null;
            $order->advance = $validated['advance'] ?? null;
            $order->qty = $details->sum('qty');
            $subtotal = $details->sum(fn ($detail) => $detail->qty * $detail->price);
            $order->price = round(max(0, $subtotal + $order->area - $order->discount - $order->advance), 2);
            $order->save();
        });

        $orderDetails = Order::findOrFail($id);
        $courier = $validated['courier'] ?? $orderDetails->courier_name;
        $sameCourier = strcasecmp(trim((string) $orderDetails->courier_name), (string) $courier) === 0;
        $consignmentId = $sameCourier ? $orderDetails->consignmentId : null;
        $bookedSteadfastStatus = null;

        // Only book a parcel when this courier has no consignment for the order yet.
        if ($request->courier === 'Pathao' && empty($consignmentId)) {
            $response = PathaoCourier::order()
                        ->create([
                            "store_id"            => "184689", // Find in store list,
                            "merchant_order_id"   => $orderDetails->orderId, // Unique order id
                            "recipient_name"      => $orderDetails->name, // Customer name
                            "recipient_phone"     => $orderDetails->phone, // Customer phone
                            "recipient_address"   => $orderDetails->address, // Customer address
                            "recipient_city"      => $request->city, // Find in city method
                            "recipient_zone"      => $request->zone, // Find in zone method
                            //"recipient_area"      => "5166", // Find in Area method
                            "delivery_type"       => "48", // 48 for normal delivery or 12 for on demand delivery
                            "item_type"           => "2", // 1 for document,2 for parcel
                            "special_instruction" => $request->pathao_special_note,
                            "item_quantity"       => "1", // item quantity
                            "item_weight"         => "0.5", // parcel weight
                            "amount_to_collect"   => (int) $orderDetails->price, // amount to collect
                            "item_description"    => "Not any" // product details
                        ]);
            $responseArray = json_decode(json_encode($response), true);
            $consignmentId = $responseArray['consignment_id'] ?? null;
            if (! $consignmentId) {
                return back()->with('error', 'Pathao did not return a consignment ID.');
            }
        }

//Courier api credential start
        if ($request->courier === 'Steadfast' && empty($consignmentId)) {
                // API endpoint
                $apiEndpoint = SteadfastTrackingService::BASE_URL . '/create_order';

                // API-Key and Secret-Key
                $steadfastCredentials = SteadfastSetting::credentials();
                $apiKey = $steadfastCredentials['api_key'];
                $secretKey = $steadfastCredentials['secret_key'];

                if (!$apiKey || !$secretKey) {
                    return redirect()->back()->with('error', 'Steadfast credentials are not configured.');
                }

                // The request parameters
                $invoice           = $orderDetails->orderId;
                $cod_amount        = (int) $orderDetails->price;
                $recipient_name    = $orderDetails->name;
                $recipient_phone   = $orderDetails->phone;
                $recipient_address = $orderDetails->address;
                $note              = $request->notes;


                // The headers
                $headers = [
                    'Api-Key' => $apiKey,
                    'Secret-Key' => $secretKey,
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ];

                // The request payload
                $payload = [
                    'invoice'           => $invoice,
                    'cod_amount'        => $cod_amount,
                    'recipient_name'    => $recipient_name,
                    'recipient_phone'   => $recipient_phone,
                    'recipient_address' => $recipient_address,
                    'note'              => $note,
                    // Add any other parameters as needed
                ];

                try {
                    // ✅ Send the POST request
                    $response = Http::withHeaders($headers)->post($apiEndpoint, $payload);

                    // ✅ Check if request was successful
                    if ($response->successful()) {
                        $responseData = $response->json();

                        if (! empty($responseData['consignment']['consignment_id'])) {
                            $consignmentId = $responseData['consignment']['consignment_id'];
                            $bookedSteadfastStatus = $responseData['consignment']['delivery_status'] ?? $responseData['consignment']['status'] ?? null;
                        } else {
                            return response()->json(['error' => 'Consignment ID not found in response'], 422);
                        }
                    } else {
                        return response()->json([
                            'error' => 'API call failed',
                            'status' => $response->status(),
                            'body' => $response->body()
                        ], 500);
                    }
                }
                catch (\Exception $e) {
                    return response()->json(['error' => $e->getMessage()], 500);
                }
        }
//Courier api credential end
        //Update Order with pathao details...
        if (! $sameCourier) {
            $orderDetails->pathao_order_status = null;
        }
        $orderDetails->consignmentId = $consignmentId;
        $orderDetails->courier_name = $courier;
        $orderDetails->pathao_city_id = $request->city;
        $orderDetails->pathao_zone_id = $request->zone;
        $orderDetails->pathao_city_name = $request->city_name;
        $orderDetails->pathao_zone_name = $request->zone_name;
        $orderDetails->pathao_special_note = $request->pathao_special_note;
        $orderDetails->otherCourierDetails = $request->otherCourierDetails;
        $orderDetails->delivery_charge_type = $request->delivery_charge_type;
        $orderDetails->save();
        if ($bookedSteadfastStatus !== null) {
            $steadfastSync->applyStatus((string) $consignmentId, (string) $orderDetails->orderId, $bookedSteadfastStatus);
        }

        $this->setSuccessMessage('Order has been updated');
        return new \Illuminate\Http\RedirectResponse(route('customer.products.order.view', ['id' => $id], false));
    }

//    public function userDropshippingOrderTransfer(Request $request, $id)
//    {
//        $action = $request->action;
//        if($action == 'update'){
//            $product = Product::find($request->related_product_id);
//            if($product){
//                $orderProduct = Order::find($id);
//                $orderProduct->name = $request->name;
//                $orderProduct->phone = $request->phone;
//                $orderProduct->email = $request->email;
//                $orderProduct->area = $request->area;
//                $orderProduct->qty = $orderProduct->qty + 1;
//                if($product->discount_price == null){
//                    $orderProduct->price = $orderProduct->price + $product->regular_price;
//                }
//                if($product->discount_price != null){
//                    $orderProduct->price = $orderProduct->price + $product->discount_price;
//                }
//                $orderProduct->address = $request->address;
//                $orderProduct->save();
//
//                $productOrder = new OrderDetails();
//                $productOrder->order_id = $orderProduct->id;
//                $productOrder->product_id = $request->related_product_id;
//                $productOrder->qty = 1;
//                $productOrder->size = $request->size;
//                $productOrder->color = $request->color;
//                if($product->discount_price == null){
//                    $productOrder->price = $product->regular_price;
//                }
//                if($product->discount_price != null){
//                    $productOrder->price = $product->discount_price;
//                }
//                $productOrder->save();
//            } else {
//                $order = Order::find($id);
//                $order->name = $request->name;
//                $order->phone = $request->phone;
//                $order->email = $request->email;
//                $order->area = $request->area;
//                $order->price = $request->total_price;
//                if($request->filled('discount')){
//                    $order->discount = $request->discount;
//                }
//                if($request->filled('advance')){
//                    $order->advance = $request->advance;
//                }
//                $order->address = $request->address;
//                $order->save();
//            }
//
//            //Update Order with other details...
//            $orderDetails = Order::find($id);
//            $orderDetails->pathao_special_note = $request->pathao_special_note;
//            $orderDetails->delivery_charge_type = $request->delivery_charge_type;
//            $orderDetails->payment_gateway = $request->payment_gateway;
//            $orderDetails->transaction_id = $request->transaction_id;
//            $orderDetails->save();
//
//            $this->setSuccessMessage('Order has been updated');
//            return redirect()->back();
//        }
//
//        if ($action == 'transfer') {
//            $orderDetails = Order::where('id', $id)->with('orderDetails')->first();
//
//            // API endpoint
//            $apiEndpoint = 'https://backend.droploo.com/api/product/create-order';
//
//            // Request parameters from order
//            $invoice_number    = $orderDetails->orderId;
//            $customer_name     = $orderDetails->name;
//            $customer_phone    = $orderDetails->phone;
//            $delivery_area_raw = $orderDetails->area; // This is your reference
//            $customer_address  = $orderDetails->address;
//            $price             = (int) $orderDetails->price;
//            $discount          = (int) $orderDetails->discount;
//            $advance           = (int) $orderDetails->advance;
//            $product_quantity  = $orderDetails->qty;
//            $payment_type      = 'cod';
//            $order_type        = 'Dropshipping';
//            $special_notes     = $orderDetails->pathao_special_note;
//            $payment_gateway   = $orderDetails->payment_gateway;
//            $transaction_id    = $orderDetails->transaction_id;
//
//            // Product details
//            $products = [];
//            foreach ($orderDetails->orderDetails as $detail) {
//                $products[] = [
//                    'id'    => $detail->product->b_product_id,
//                    'price' => $detail->price,
//                    'color' => $detail->color,
//                    'size'  => $detail->size,
//                    'qty'   => $detail->qty,
//                ];
//            }
//
//            // Get dropshipper info
//            $appKey = config('services.droploo.app_key');
//            $appSecret = config('services.droploo.app_secret');
//            $userName = config('services.droploo.username');
//            $apiUrl = 'http://dropshipper.droploo.com/api/dropshipper/info';
//
//            $response = Http::withHeaders([
//                'App-Secret' => $appSecret,
//                'App-Key' => $appKey,
//                'Username' => $userName,
//            ])->get($apiUrl);
//
//            $responseData = $response->json();
//            $dropshipper = $responseData['dropshipper'];
//
//            // Determine delivery area and delivery cost based on $orderDetails->area
//            if ((int)$delivery_area_raw <= 80) {
//                $delivery_area = 'Inside-Dhaka';
//                $deliveryCost = 60;
//            } else {
//                $delivery_area = 'Outside-Dhaka';
//                $deliveryCost = 120;
//            }
//
//            // Check dropshipper balance
//            if ((int)$dropshipper['balance'] < $deliveryCost) {
//                return redirect()->back()->with('error', 'Order transfer failed! Insufficient balance for this delivery area.');
//            }
//
//            // Prepare payload
//            $payload = [
//                'invoice_number'   => $invoice_number,
//                'customer_name'    => $customer_name,
//                'customer_phone'   => $customer_phone,
//                'delivery_area'    => $delivery_area,
//                'customer_address' => $customer_address,
//                'price'            => $price,
//                'discount'         => $discount,
//                'dropshipper_id'   => $dropshipper['id'],
//                'advance'          => $advance,
//                'product_quantity' => $product_quantity,
//                'payment_type'     => $payment_type,
//                'order_type'       => $order_type,
//                'special_notes'    => $special_notes,
//                'payment_gateway'  => $payment_gateway,
//                'transaction_id'   => $transaction_id,
//                'products'         => $products,
//            ];
//
//            try {
//                $response = Http::post($apiEndpoint, $payload);
//
//                if ($response->successful()) {
//                    $responseData = $response->json();
//
//                    if (isset($responseData['message']) && $responseData['message'] == 'Order has been created') {
//                        $orderDetails->order_status = 'transferred';
//                        $orderDetails->is_transferred = true;
//                        $orderDetails->save();
//
//                        return redirect()->back()->with('success', 'Order has been transferred!');
//                    } else {
//                        return redirect()->back()->with('success', 'Order has been transferred!');
//                    }
//                } else {
//                    return response()->json([
//                        'status' => 'error',
//                        'message' => 'API call failed: ' . $response->status(),
//                        'body' => $response->body(),
//                    ], 500);
//                }
//            } catch (\Exception $e) {
//            }
//        }
//    }
    public function userDropshippingOrderTransfer(Request $request, $id)
    {
        $action = $request->action;
        if($action == 'update'){
            $product = Product::find($request->related_product_id);
            if($product){
                $orderProduct = Order::find($id);
                $orderProduct->name = $request->name;
                $orderProduct->phone = $request->phone;
                $orderProduct->email = $request->email;
                $orderProduct->area = $request->area;
                $orderProduct->qty = $orderProduct->qty + 1;
                if($product->discount_price == null){
                    $orderProduct->price = $orderProduct->price + $product->regular_price;
                }
                if($product->discount_price != null){
                    $orderProduct->price = $orderProduct->price + $product->discount_price;
                }
                $orderProduct->address = $request->address;
                $orderProduct->save();

                $productOrder = new OrderDetails();
                $productOrder->order_id = $orderProduct->id;
                $productOrder->product_id = $request->related_product_id;
                $productOrder->qty = 1;
                $productOrder->size = $request->size;
                $productOrder->color = $request->color;
                if($product->discount_price == null){
                    $productOrder->price = $product->regular_price;
                }
                if($product->discount_price != null){
                    $productOrder->price = $product->discount_price;
                }
                $productOrder->save();
            } else {
                $order = Order::find($id);
                $order->name = $request->name;
                $order->phone = $request->phone;
                $order->email = $request->email;
                $order->area = $request->area;
                $order->price = $request->total_price;
                if($request->filled('discount')){
                    $order->discount = $request->discount;
                }
                if($request->filled('advance')){
                    $order->advance = $request->advance;
                }
                $order->address = $request->address;
                $order->save();
            }

            //Update Order with other details...
            $orderDetails = Order::find($id);
            $orderDetails->pathao_special_note = $request->pathao_special_note;
            $orderDetails->delivery_charge_type = $request->delivery_charge_type;
            $orderDetails->payment_gateway = $request->payment_gateway;
            $orderDetails->transaction_id = $request->transaction_id;
            $orderDetails->save();

            $this->setSuccessMessage('Order has been updated');
            return redirect()->back();
        }

        if ($action == 'transfer') {
            $orderDetails = Order::with('orderDetails.product')->find($id);

            if (!$orderDetails) {
                return redirect()->back()->with('error', 'Order not found.');
            }

            if ($orderDetails->is_transferred || $orderDetails->is_deleted || $orderDetails->consignmentId) {
                return back()->with('error', 'This order has already been transferred, booked with a courier, or deleted.');
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('nittoz_products')
                && \Illuminate\Support\Facades\DB::table('nittoz_products')->whereIn('product_id', $orderDetails->orderDetails->pluck('product_id'))->exists()) {
                return back()->with('error', 'This order contains Nittoz products. It cannot be transferred to Droploo.');
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('nittoz_transfers')
                && \Illuminate\Support\Facades\DB::table('nittoz_transfers')->where('order_id', $id)->exists()) {
                return back()->with('error', 'A Nittoz transfer record already exists for this order.');
            }

            $appKey = config('services.droploo.app_key');
            $appSecret = config('services.droploo.app_secret');
            $userName = config('services.droploo.username');

            $apiEndpoint = 'https://backend.droploo.com/api/product/create-order';

            $payload = [
                'invoice_number'        => $orderDetails->orderId,
                'customer_name'         => $orderDetails->name,
                'customer_phone'        => $orderDetails->phone,
                'delivery_cost'         => (int)$orderDetails->area,
                'customer_address'      => $orderDetails->address,
                'price'                 => (int)$orderDetails->price,
                'discount'              => (int)$orderDetails->discount,
                'advance'               => (int)$orderDetails->advance,
                'product_quantity'      => $orderDetails->qty ?? $orderDetails->orderDetails->sum('qty'),
                'delivery_charge_type'  => $orderDetails->delivery_charge_type,
                'payment_type'          => 'cod',
                'order_type'            => 'Dropshipping',
                'special_notes'         => $orderDetails->pathao_special_note,
                'payment_gateway'       => $orderDetails->payment_gateway,
                'transaction_id'        => $orderDetails->transaction_id,
                'products'              => $orderDetails->orderDetails->map(function ($detail) {
                    return [
                        'id'    => optional($detail->product)->b_product_id,
                        'price' => $detail->price,
                        'color' => $detail->color,
                        'size'  => $detail->size,
                        'qty'   => $detail->qty,
                    ];
                })->filter(fn($p) => $p['id'])->values()->all(),
            ];

            try {
                $response = Http::withHeaders([
                    'App-Secret' => $appSecret,
                    'App-Key'    => $appKey,
                    'Username'   => $userName,
                ])->post($apiEndpoint, $payload);

                if ($response->successful()) {
                    $orderDetails->order_status   = 'transferred';
                    $orderDetails->is_transferred = true;
                    $orderDetails->save();

                    return redirect()->back()->with('success', 'Order has been transferred successfully!');
                } else {
                    $errorResponse = $response->json();
                    return redirect()->back()->with('error', $errorResponse['message'] ?? 'Unknown error from API.');
                }
            } catch (\Exception $e) {
                return redirect()->back()->with('error', 'Exception occurred: ' . $e->getMessage());
            }
        }
    }

    public function orderDetailsDelete($id)
    {
        $orderDeleteFromAdminPanel = OrderDetails::find($id);
        $order = Order::where('id', $orderDeleteFromAdminPanel->order_id)->first();
        $orderDeleteFromAdminPanel->delete();

        $this->setSuccessMessage('Order has been deleted');
        return redirect()->back();
    }

    public function todayManual (Request $request)
    {
        if(session('name') == 'admin'){
            $sql = Order::whereDate('created_at', \Illuminate\Support\Carbon::today())->with('orderDetails', 'admin')->orderBy('id', 'desc')->where('order_type', 'Manual')->where('is_deleted', '!=', true);
            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
                //$sql->orWhere('orderId', $request->search)->orWhere('phone', $request->search);
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
            if(isset($request->user_id)){
                $sql->where('employee_id', (int)$request->user_id);
            }
        }
        else{
            $employee_id = Session::get('id');
            $sql = Order::with('orderDetails', 'admin')
            ->whereDate('created_at', \Illuminate\Support\Carbon::today())
            ->where('employee_id', $employee_id)
            ->where('order_type', 'Manual')
            ->where('is_deleted', '!=', true)
            ->orderBy('created_at', 'desc');

            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
        }

        $orders = $sql->paginate(50);
        $users = Admin::orderBy('id', 'desc')->where('id', '!=', session()->get('id'))->get();
        return view('admin.customer.order-manual-list', compact('orders', 'users'));
    }

    public function todayOrders (Request $request)
    {
        if(session('name') == 'admin'){
            $sql = Order::whereDate('created_at', \Illuminate\Support\Carbon::today())->with('orderDetails', 'admin')->orderBy('id', 'desc')->where('is_deleted', '!=', true);
            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
                //$sql->orWhere('orderId', $request->search)->orWhere('phone', $request->search);
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
            if(isset($request->user_id)){
                $sql->where('employee_id', (int)$request->user_id);
            }
        }
        else{
            $employee_id = Session::get('id');
            $sql = Order::with('orderDetails', 'admin')
            ->whereDate('created_at', \Illuminate\Support\Carbon::today())
            ->where('employee_id', $employee_id)
            ->where('is_deleted', '!=', true)
            ->orderBy('created_at', 'desc');

            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
        }

        $orders = $sql->paginate(50);
        $users = Admin::orderBy('id', 'desc')->where('id', '!=', session()->get('id'))->get();
        return view('admin.customer.order-today-list', compact('orders', 'users'));
    }

    public function allManual (Request $request)
    {
        $currentMonth = Carbon::now()->format('m');
        if(session('name') == 'admin'){
            $sql = Order::whereYear('created_at', Carbon::now()->year)
            ->whereMonth('created_at', $currentMonth)
            ->with('orderDetails', 'admin')->orderBy('id', 'desc')
            ->where('is_deleted', '!=', true)
            ->where('order_type', 'Manual');
            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
                //$sql->orWhere('orderId', $request->search)->orWhere('phone', $request->search);
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
            if(isset($request->user_id)){
                $sql->where('employee_id', (int)$request->user_id);
            }
        }
        else{
            $employee_id = Session::get('id');
            $sql = Order::with('orderDetails', 'admin')
            ->whereYear('created_at', Carbon::now()->year)
            ->whereMonth('created_at', $currentMonth)
            ->where('employee_id', $employee_id)
            ->where('order_type', 'Manual')
            ->where('is_deleted', '!=', true)
            ->orderBy('created_at', 'desc');

            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
        }

        $orders = $sql->paginate(50);
        $users = Admin::orderBy('id', 'desc')->where('id', '!=', session()->get('id'))->get();
        return view('admin.customer.order-manual-list', compact('orders', 'users'));
    }

    public function allWebsite (Request $request)
    {
        $currentMonth = Carbon::now()->format('m');
        if(session('name') == 'admin'){
            $sql = Order::whereYear('created_at', Carbon::now()->year)
            ->whereMonth('created_at', $currentMonth)
            ->with('orderDetails', 'admin')->orderBy('id', 'desc')
            ->where('is_deleted', '!=', true)
            ->where('order_type', 'Website');
            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
                //$sql->orWhere('orderId', $request->search)->orWhere('phone', $request->search);
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
            if(isset($request->user_id)){
                $sql->where('employee_id', (int)$request->user_id);
            }
        }
        else{
            $employee_id = Session::get('id');
            $sql = Order::with('orderDetails', 'admin')
            ->whereYear('created_at', Carbon::now()->year)
            ->whereMonth('created_at', $currentMonth)
            ->where('employee_id', $employee_id)
            ->where('order_type', 'Website')
            ->where('is_deleted', '!=', true)
            ->orderBy('created_at', 'desc');

            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
        }

        $orders = $sql->paginate(50);
        $users = Admin::orderBy('id', 'desc')->where('id', '!=', session()->get('id'))->get();
        return view('admin.customer.order-website-list', compact('orders', 'users'));
    }

    public function todayCancel (Request $request)
    {
        if(session('name') == 'admin'){
            $sql = Order::whereDate('updated_at', \Illuminate\Support\Carbon::today())->with('orderDetails', 'admin')->orderBy('id', 'desc')->where('order_status', 'cancel')->where('is_deleted', '!=', true);
            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
                //$sql->orWhere('orderId', $request->search)->orWhere('phone', $request->search);
            }
            if (isset($request->from)) {
                $sql->whereDate('updated_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('updated_at', '<=', $request->to);
            }
            //Searching...
            if(isset($request->user_id)){
                $sql->where('employee_id', (int)$request->user_id);
            }
        }
        else{
            $employee_id = Session::get('id');
            $sql = Order::with('orderDetails', 'admin')
            ->whereDate('updated_at', \Illuminate\Support\Carbon::today())
            ->where('employee_id', $employee_id)
            ->where('order_status', 'cancel')
            ->where('is_deleted', '!=', true)
            ->orderBy('updated_at', 'desc');

            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
            }
            if (isset($request->from)) {
                $sql->whereDate('updated_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('updated_at', '<=', $request->to);
            }
            //Searching...
        }

        $orders = $sql->paginate(50);
        $users = Admin::orderBy('id', 'desc')->where('id', '!=', session()->get('id'))->get();
        return view('admin.customer.order-cancel-today-list', compact('orders', 'users'));
    }

    public function todayHold (Request $request)
    {
        if(session('name') == 'admin'){
            $sql = Order::whereDate('updated_at', \Illuminate\Support\Carbon::today())->with('orderDetails', 'admin')->orderBy('id', 'desc')->where('order_status', 'hold')->where('is_deleted', '!=', true);
            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
                //$sql->orWhere('orderId', $request->search)->orWhere('phone', $request->search);
            }
            if (isset($request->from)) {
                $sql->whereDate('updated_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('updated_at', '<=', $request->to);
            }
            //Searching...
            if(isset($request->user_id)){
                $sql->where('employee_id', (int)$request->user_id);
            }
        }
        else{
            $employee_id = Session::get('id');
            $sql = Order::with('orderDetails', 'admin')
            ->whereDate('updated_at', \Illuminate\Support\Carbon::today())
            ->where('employee_id', $employee_id)
            ->where('order_status', 'hold')
            ->where('is_deleted', '!=', true)
            ->orderBy('updated_at', 'desc');

            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
            }
            if (isset($request->from)) {
                $sql->whereDate('updated_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('updated_at', '<=', $request->to);
            }
            //Searching...
        }

        $orders = $sql->paginate(50);
        $users = Admin::orderBy('id', 'desc')->where('id', '!=', session()->get('id'))->get();
        return view('admin.customer.order-hold-today-list', compact('orders', 'users'));
    }

    public function todayPending (Request $request)
    {
        if(session('name') == 'admin'){
            $sql = Order::whereDate('updated_at', \Illuminate\Support\Carbon::today())->with('orderDetails', 'admin')->orderBy('id', 'desc')->where('order_status', 'pending')->where('is_deleted', '!=', true);
            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
                //$sql->orWhere('orderId', $request->search)->orWhere('phone', $request->search);
            }
            if (isset($request->from)) {
                $sql->whereDate('updated_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('updated_at', '<=', $request->to);
            }
            //Searching...
            if(isset($request->user_id)){
                $sql->where('employee_id', (int)$request->user_id);
            }
        }
        else{
            $employee_id = Session::get('id');
            $sql = Order::with('orderDetails', 'admin')
            ->whereDate('updated_at', \Illuminate\Support\Carbon::today())
            ->where('employee_id', $employee_id)
            ->where('order_status', 'pending')
            ->where('is_deleted', '!=', true)
            ->orderBy('updated_at', 'desc');

            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
            }
            if (isset($request->from)) {
                $sql->whereDate('updated_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('updated_at', '<=', $request->to);
            }
            //Searching...
        }

        $orders = $sql->paginate(50);
        $users = Admin::orderBy('id', 'desc')->where('id', '!=', session()->get('id'))->get();
        return view('admin.customer.order-pending', compact('orders', 'users'));
    }

    public function todayDelivered (Request $request)
    {
        if(session('name') == 'admin'){
            $sql = Order::whereDate('updated_at', \Illuminate\Support\Carbon::today())->with('orderDetails', 'admin')->orderBy('id', 'desc')->where('order_status', 'delivered')
            ->where('is_deleted', '!=', true);
            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
                //$sql->orWhere('orderId', $request->search)->orWhere('phone', $request->search);
            }
            if (isset($request->from)) {
                $sql->whereDate('updated_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('updated_at', '<=', $request->to);
            }
            //Searching...
            if(isset($request->user_id)){
                $sql->where('employee_id', (int)$request->user_id);
            }
        }
        else{
            $employee_id = Session::get('id');
            $sql = Order::with('orderDetails', 'admin')
            ->whereDate('updated_at', \Illuminate\Support\Carbon::today())
            ->where('employee_id', $employee_id)
            ->where('order_status', 'delivered')
            ->where('is_deleted', '!=', true)
            ->orderBy('updated_at', 'desc');

            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
            }
            if (isset($request->from)) {
                $sql->whereDate('updated_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('updated_at', '<=', $request->to);
            }
            //Searching...
        }

        $delivered_orders = $sql->paginate(50);
        $users = Admin::orderBy('id', 'desc')->where('id', '!=', session()->get('id'))->get();
        return view('admin.customer.delivery-order-list', compact('delivered_orders', 'users'));
    }

    public function orderReturnList(Request $request)
    {
        if(session('name') == 'admin'){
            $sql = Order::with('orderDetails', 'admin')->where('order_status', 'return')->orderBy('id', 'desc');

            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
            if(isset($request->user_id)){
                $sql->where('employee_id', (int)$request->user_id);
            }

        }
        else{
            $employee_id = Session::get('id');
            $sql = Order::with('orderDetails', 'admin')
            ->where('employee_id', $employee_id)
            ->where('order_status', 'return')
            ->orderBy('created_at', 'desc');

            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
        }
        $orders = $sql->paginate(50);
        $users = Admin::orderBy('id', 'desc')->where('id', '!=', session()->get('id'))->get();
        return view('admin.customer.order-return', compact('orders', 'users'));
    }

    public function orderDamageList(Request $request)
    {
        if(session('name') == 'admin'){
            $sql = Order::with('orderDetails', 'admin')->where('order_status', 'damage')->orderBy('id', 'desc');

            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
            if(isset($request->user_id)){
                $sql->where('employee_id', (int)$request->user_id);
            }

        }
        else{
            $employee_id = Session::get('id');
            $sql = Order::with('orderDetails', 'admin')
            ->where('employee_id', $employee_id)
            ->where('order_status', 'damage')
            ->orderBy('created_at', 'desc');

            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
        }
        $orders = $sql->paginate(50);
        $users = Admin::orderBy('id', 'desc')->where('id', '!=', session()->get('id'))->get();
        return view('admin.customer.order-damage', compact('orders', 'users'));
    }

    public function orderMissingList(Request $request)
    {
        if(session('name') == 'admin'){
            $sql = Order::with('orderDetails', 'admin')->where('order_status', 'missing')->orderBy('id', 'desc');

            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
            if(isset($request->user_id)){
                $sql->where('employee_id', (int)$request->user_id);
            }

        }
        else{
            $employee_id = Session::get('id');
            $sql = Order::with('orderDetails', 'admin')
            ->where('employee_id', $employee_id)
            ->where('order_status', 'missing')
            ->orderBy('created_at', 'desc');

            //Searching...
            if (isset($request->search)) {
                $searchTerm = $request->search;
                $sql->where(function ($query) use ($searchTerm) {
                $query->where('phone', $searchTerm)
                ->orWhere('orderId', $searchTerm);
                })->get();
            }
            if (isset($request->from)) {
                $sql->whereDate('created_at', '>=', $request->from);
            }
            if (isset($request->to)) {
                $sql->whereDate('created_at', '<=', $request->to);
            }
            //Searching...
        }
        $orders = $sql->paginate(50);
        $users = Admin::orderBy('id', 'desc')->where('id', '!=', session()->get('id'))->get();
        return view('admin.customer.order-missing', compact('orders', 'users'));
    }

    //Pathao Webhook Implementation for Order Status....
    public function webHookForOrderStatus (Request $request)
    {
        $secret = config('services.pathao.webhook_secret');
        $signature = (string) $request->header('X-Webhook-Signature');
        $expected = $secret
            ? hash_hmac('sha256', $request->getContent(), $secret)
            : '';

        if (!$secret || !$signature || !hash_equals($expected, $signature)) {
            return response('Invalid webhook signature.', 401);
        }

        // Parse the JSON payload from the webhook request
        $payload = json_decode($request->getContent(), true);

        $validator = \Validator::make($payload ?: [], [
            'consignment_id' => 'required',
            'merchant_order_id' => 'required|string|max:191',
            'order_status' => 'required|string|max:100',
        ]);

        if ($validator->fails()) {
            return response('Invalid webhook payload.', 422);
        }

        // Extract relevant data from the payload
        $consignmentId = $payload['consignment_id'];
        $orderStatus = $payload['order_status'];
        $merchantOrderId = $payload['merchant_order_id'];

        // Find the order in your database by matching merchant_order_id
        $order = Order::where('orderId', $merchantOrderId)
            ->where('consignmentId', $consignmentId)->where('courier_name', 'Pathao')
            ->where('is_deleted', false)->first();

        if ($order) {
            // Update the order status based on the payload order_status
            $order->pathao_order_status = $orderStatus;
            if($orderStatus == 'Return'){
                $order->order_status = 'return';
            }
            elseif($orderStatus == 'Delivered'){
                $order->order_status = 'delivered';
            }
            $order->save();

            // Optionally, you can perform additional actions or logging here
        }

        // Respond with a success message to the webhook provider
        return response('Webhook received and processed.', 200);
    }
    //Pathao Webhook Implementation for Order Status....
}
