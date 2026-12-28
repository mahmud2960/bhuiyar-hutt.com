@extends('admin.master')

@push('style')
    <style type="text/css">
        .input-group-wrap {
            margin-bottom: 15px;
        }
        .input-group-wrap label {
            font-size: 15px;
            font-weight: 500;
            color: #000;
            margin-bottom: 3px;
        }
        .table td, .table th{
            vertical-align: middle;
            padding: 5px;
        }
    </style>
@endpush

@section('content')
    @php
        $nittozItems = \Illuminate\Support\Facades\Schema::hasTable('nittoz_products')
            ? \Illuminate\Support\Facades\DB::table('nittoz_products')->whereIn('product_id', $order->orderDetails->pluck('product_id'))->count() : 0;
        $nittozTransfer = $nittozItems && \Illuminate\Support\Facades\Schema::hasTable('nittoz_transfers')
            ? \Illuminate\Support\Facades\DB::table('nittoz_transfers')->where('order_id', $order->id)->first() : null;
        $canEditNittozTransfer = $nittozItems > 0 && !$order->is_transferred
            && !$order->is_deleted && !$order->consignmentId
            && !$order->orderDetails->contains(fn ($item) => !$item->product_id)
            && $nittozItems === $order->orderDetails->pluck('product_id')->unique()->count()
            && (!$nittozTransfer || $nittozTransfer->state === 'rejected')
            && request()->attributes->get('verified_admin')?->name === 'admin';
        $sum = $order->orderDetails->sum(fn ($item) => $item->qty * $item->price);
        $area = $canEditNittozTransfer ? old('area', $order->area) : $order->area;
        $discount = $canEditNittozTransfer ? old('discount', $order->discount) : $order->discount;
        $displayTotal = !$canEditNittozTransfer && $order->advance !== null && $discount === null
            ? $order->price : $sum + (float) $area - (float) $discount - (float) $order->advance;
    @endphp
    @if ($feedback = session('nittozTransfer'))
        <div class="alert {{ $feedback['ok'] ? 'alert-success' : 'alert-warning' }}" role="status">{{ $feedback['message'] }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
<div class="page-wrapper">
    <div class="page-content">
        <form id="dropshipping-order-edit" action="{{ $canEditNittozTransfer ? route('admin.nittoz.orders.update', $order->id, false) : url('/user/dropshipping-order/transfer/'.$order->id) }}" method="post" class="order-details-form form-group">
            @csrf
            <div class="row">
                <div class="col-md-4">
                    <div class="customer-details-wrap card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <strong>Customer Details </strong>
                            @include('admin.customer.partials.order-status', ['order' => $order])
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="input-group-wrap">
                                        <label for="invoice">
                                            Invoice <span style="color: red;">*</span>
                                        </label>
                                        <input type="text" name="invoice" class="form-control" value="{{ $order->orderId ?? 'Orderid' }}" readonly>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-group-wrap">
                                        <label for="c_name">
                                            Customer Name <span style="color: red;">*</span>
                                        </label>
                                        <input type="text" name="name" class="form-control" value="{{ old('name', $order->name) }}" @if ($canEditNittozTransfer) required @endif>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-group-wrap">
                                        <label for="c_phone">
                                            Customer Phone <span style="color: red;">*</span>
                                        </label>
                                        <input type="text" name="phone" class="form-control" value="{{ old('phone', $order->phone) }}" @if ($canEditNittozTransfer) required @endif>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="input-group-wrap">
                                        <label for="c_address">
                                            Customer Full Address <span style="color: red;">*</span>
                                        </label>
                                        <textarea class="form-control" rows="4" name="address" @if ($canEditNittozTransfer) required @endif>{{ old('address', $order->address) }}</textarea>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="input-group-wrap">
                                        <label for="pathao_special_note">
                                            Special Notes
                                        </label>
                                        <textarea class="form-control" rows="4" id="pathao_special_note" name="pathao_special_note" placeholder="No notes">{{ old('pathao_special_note', $order->pathao_special_note) }}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-8">
                    <div class="order-details-wrap card">
                        <div class="card-header">
                            <strong>Order Details</strong>
                        </div>
                        <div class="card-body">
                            <table class="table table-bordered table-striped">
                                <tr>
                                    <th style="width: 20%;">Name</th>
                                    <th style="width: 20%;">Color</th>
                                    <th style="width: 20%;">Size</th>
                                    <th style="width: 15%;">Qty</th>
                                    <th style="width: 20%;">{{ $canEditNittozTransfer ? 'Nittoz Unit Price (৳)' : 'Price' }}</th>
                                    <th style="width: 5%;">Action</th>
                                </tr>
                                @foreach ($order->orderDetails as $orderDetail)
                                    <tr>
                                        <td>
                                            <img src="{{ asset('/product/images/' .$orderDetail->product?->image) }}" height="40" width="40"/><br>
                                            {{ $orderDetail->product?->name ?? 'Product name' }}
                                        </td>
                                        <td>
                                            @if ($canEditNittozTransfer)
                                            {{ $orderDetail->color ?: 'No Color' }}
                                            @else
                                            <select class="form-control" name="color" id="color-{{ $orderDetail?->id }}" onchange="productColor({{ $orderDetail }})">
                                                @if ($orderDetail->color == null || $orderDetail->color == 'No color')
                                                    <option selected disabled>No Color</option>
                                                    @foreach ($orderDetail->product?->colors as $color)
                                                    <option value="{{ $color->color }}">{{ $color->color }}</option>
                                                    @endforeach
                                                @else
                                                    @foreach ($orderDetail->product?->colors as $color)
                                                    <option value="{{ $color->color }}" {{ $color->color == $orderDetail->color ? 'selected' : '' }}>{{ $color->color }}</option>
                                                    @endforeach
                                                @endif
                                            </select>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($canEditNittozTransfer)
                                            @php
                                                $sizes = $orderDetail->product?->sizes?->pluck('size')->filter()->values() ?? collect();
                                            @endphp
                                            @if ($sizes->isNotEmpty())
                                                <select class="form-control" name="nittoz_sizes[{{ $orderDetail->id }}]" required>
                                                    <option value="">Select variant</option>
                                                    @foreach ($sizes as $size)
                                                        <option value="{{ $size }}" @if (old('nittoz_sizes.'.$orderDetail->id, $orderDetail->size) === $size) selected @endif>{{ $size }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                {{ $orderDetail->size ?: 'No Size' }}
                                                <input type="hidden" name="nittoz_sizes[{{ $orderDetail->id }}]" value="{{ $orderDetail->size }}">
                                            @endif
                                            @else
                                            <select class="form-control" name="size" id="size-{{ $orderDetail?->id }}" onchange="productSize({{ $orderDetail }})">
                                                @foreach ($orderDetail->product?->sizes as $size)
                                                    @if($size->size != null)
                                                        <option value="{{ $size->size }}" {{ $size->size == $orderDetail->size ? 'selected' : '' }}>{{ $size->size }}</option>
                                                    @endif
                                                @endforeach
                                            </select>
                                            @endif
                                        </td>
                                        <td>
                                           @if ($canEditNittozTransfer)
                                           <input type="number" name="nittoz_quantities[{{ $orderDetail->id }}]" id="nittoz-qty-{{ $orderDetail->id }}" value="{{ old('nittoz_quantities.'.$orderDetail->id, $orderDetail->qty) }}" min="1" max="9999" step="1" required aria-label="Quantity" class="form-control" />
                                           @else
                                           <span class="badge rounded-pill bg-primary">{{ $totalProductQty = $orderDetail?->qty }}</span>
                                           <input type="number" name="qty" id="qty-{{ $orderDetail?->id }}" onblur="productQty({{ $orderDetail }})"  value="" placeholder="Qty" style="width:80px;"/>
                                           @endif
                                        </td>
                                        <td>
                                            @if ($canEditNittozTransfer)
                                                <input type="number" name="nittoz_unit_prices[{{ $orderDetail->id }}]"
                                                    value="{{ old('nittoz_unit_prices.'.$orderDetail->id, $orderDetail->price) }}"
                                                    min="0" max="999999.99" step="0.01" data-nittoz-qty="nittoz-qty-{{ $orderDetail->id }}"
                                                    aria-label="Nittoz unit price for {{ $orderDetail->product?->name ?? 'order item' }}" class="form-control" required>
                                            @else
                                                <input type="number" name="regular_price" id="regular_price-{{ $orderDetail?->id }}" onblur="productPrice({{ $orderDetail }})" value="{{ $orderDetail->qty * $orderDetail->price }}" class="form-control"/>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ url('/order/delete/'.$orderDetail->id) }}" class="btn btn-sm btn-danger delete-btn">
                                                <i class="bx bx-trash-alt"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </table>
                            @unless ($canEditNittozTransfer)
                            <label style="padding-bottom: 5px;font-weight: 600;font-size: 15px;letter-spacing: 1px;">Related Product</label>
                            <select class="form-control mb-3" name="related_product_id">
                                <option value="AL">Select A Related Product</option>
                                  @foreach(\App\Models\Product::orderBy('created_at', 'desc')->where('b_product_id', '!=', null)->get() as $product)
                                      <option value="{{ $product->id }}">
                                        {{ $product->name }}
                                      </option>
                                  @endforeach
                            </select>
                            @endunless
                            <div class="mt-3 mb-3">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Sub Total</strong>
                                    </div>
                                    <div class="col-md-6">
                                        <input class="form-control" type="number" readonly name="price" id="sub_total" value="{{ $sum }}">
                                    </div>
                                </div>
                            </div>
                            <div class="mt-3 mb-3">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Delivery Charge</strong>
                                    </div>
                                    <div class="col-md-6">
                                        <input class="form-control" type="number" name="area" id="area" value="{{ $area }}"
                                            @if ($canEditNittozTransfer) min="0" max="999999" step="1" required aria-describedby="nittoz-delivery-help" @endif>
                                        @if ($canEditNittozTransfer)
                                            <small id="nittoz-delivery-help" class="text-muted">Nittoz requires at least ৳60. Review the customer's COD before changing a free-delivery order.</small>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="mt-3 mb-3">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Charge Type</strong>
                                    </div>
                                    <div class="col-md-6">
                                        <select name="delivery_charge_type" id="delivery_charge_type" class="form-control" @unless ($canEditNittozTransfer) required @endunless>
                                            <option value="" selected disabled>-- Select delivery charge type --</option>
                                            <option value="COD" @if (old('delivery_charge_type', $order->delivery_charge_type) === 'COD') selected @endif>COD</option>
                                            <option value="Advance" @if (old('delivery_charge_type', $order->delivery_charge_type) === 'Advance') selected @endif>Advance</option>
                                            <option value="Others" @if (old('delivery_charge_type', $order->delivery_charge_type) === 'Others') selected @endif>Others</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-3 mb-3">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Discount</strong>
                                    </div>
                                    <div class="col-md-6">
                                        <input class="form-control" type="{{ $canEditNittozTransfer ? 'number' : 'text' }}" name="discount" id="discount"
                                            value="{{ $discount }}" placeholder="Enter Discount Price"
                                            @if ($canEditNittozTransfer) min="0" max="999999.99" step="0.01" @else onkeyup="orderDiscount(this.value)" @endif>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-3 mb-3">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Advance</strong>
                                    </div>
                                    <div class="col-md-6">
                                        <input class="form-control" type="text" name="advance" id="advance" value="{{ $order->advance ?? '' }}" placeholder="Enter Advance Price" @if ($canEditNittozTransfer) readonly @else onkeyup="orderAdvance(this.value)" @endif>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-3 mb-3">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Total</strong>
                                    </div>
                                    <div class="col-md-6">
                                        <input class="form-control total_price" type="text" name="total_price" id="total_price"
                                            value="{{ $displayTotal }}" @if ($canEditNittozTransfer) readonly @endif>

                                    </div>
                                </div>
                            </div>
                            <div class="mt-3 mb-3">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Payment Gateway</strong>
                                    </div>
                                    <div class="col-md-6">
                                        <select name="payment_gateway" id="payment_gateway" class="form-control" @if ($canEditNittozTransfer) disabled @else required @endif>
                                            <option selected disabled>-- Select Payment Gateway--</option>
{{--                                            <option value="01814812233(bkash)" @if ($order->payment_gateway == "01814812233(bkash)") selected @endif>01814812233(bkash)</option>--}}
{{--                                            <option value="01841539963(nagad)" @if ($order->payment_gateway == "01841539963(nagad)") selected @endif>01841539963(nagad)</option>--}}
                                            <option value="wallet" @if ($order->payment_gateway == "wallet") selected @endif>wallet</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
{{--                            <div class="mt-3 mb-3">--}}
{{--                                <div class="row">--}}
{{--                                    <div class="col-md-6">--}}
{{--                                        <strong>Transaction ID</strong>--}}
{{--                                    </div>--}}
{{--                                    <div class="col-md-6">--}}
{{--                                        <input class="form-control" type="text" name="transaction_id" id="transaction_id" value="{{$order->transaction_id}}" placeholder="Enter TransactionID">--}}
{{--                                    </div>--}}
{{--                                </div>--}}
{{--                            </div>--}}
                        </div>
                        <div class="card-footer text-center">
                            <button type="submit" id="submit" name="action" value="update" class="btn btn-primary btn-sm">Update Order</button>
                        </div>
                        <div class="card-footer text-center">
                            @if ($order->is_transferred || $nittozTransfer?->state === 'sent')
                                <span class="badge bg-success">Already transferred</span>
                            @elseif (in_array($nittozTransfer?->state, ['processing', 'unconfirmed'], true))
                                <span class="text-warning">Check invoice {{ $nittozTransfer->invoice }} in Nittoz before attempting another transfer.</span>
                            @elseif ($nittozItems)
                                @if ($order->orderDetails->contains(fn ($item) => !$item->product_id) || $nittozItems !== $order->orderDetails->pluck('product_id')->unique()->count())
                                    <span class="text-warning">Mixed-provider orders cannot be sent to Nittoz.</span>
                                @elseif ($canEditNittozTransfer)
                                    <div class="mb-2 fw-semibold">
                                        Nittoz COD:
                                        <output id="nittoz-cod-preview">—</output>
                                    </div>
                                    <p class="small text-muted mb-2">Click Update Order to save your changes. Transfer sends only the saved order details.</p>
                                    <button type="submit" id="nittoz-transfer" form="nittoz-transfer-form" class="btn btn-warning btn-sm">{{ $nittozTransfer ? 'Retry Nittoz Transfer' : 'Transfer to Nittoz' }}</button>
                                @else
                                    <span>Ask a super admin to transfer this Nittoz order.</span>
                                @endif
                            @else
                                <button type="submit" name="action" value="transfer" class="btn btn-warning btn-sm" onclick="return confirm('Transfer this legacy order to Droploo?')">Transfer to Droploo</button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </form>
        @if ($canEditNittozTransfer)
            <form id="nittoz-transfer-form" method="post" action="{{ route('admin.nittoz.transfer', $order->id, false) }}">
                @csrf
            </form>
        @endif
    </div>
</div>
@endsection

@push('script')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        let orderId = {{ $order->id }};
        const nittozCodPreview = document.getElementById('nittoz-cod-preview');
        if (nittozCodPreview) {
            const transfer = document.getElementById('nittoz-transfer');
            const editForm = document.getElementById('dropshipping-order-edit');
            const prices = Array.from(editForm.querySelectorAll('[data-nittoz-qty]'));
            const qtyFor = input => document.getElementById(input.dataset.nittozQty);
            const delivery = document.getElementById('area');
            const discount = document.getElementById('discount');
            const subtotal = document.getElementById('sub_total');
            const total = document.getElementById('total_price');
            const advance = Math.round(Number(document.getElementById('advance').value) * 100);
            const snapshot = () => JSON.stringify([...new FormData(editForm)].filter(([key]) => !['_token', 'price', 'total_price'].includes(key)));
            const initial = snapshot();
            const unsaved = @json(session()->hasOldInput('nittoz_unit_prices'));
            const updateNittozCod = () => {
                const itemCents = prices.reduce((sum, input) => sum + Math.round(input.valueAsNumber * 100) * qtyFor(input).valueAsNumber, 0);
                const cents = itemCents + Math.round(delivery.valueAsNumber * 100) - Math.round(Number(discount.value) * 100) - advance;
                subtotal.value = Number.isFinite(itemCents) ? (itemCents / 100).toFixed(2) : '';
                total.value = Number.isFinite(cents) ? (cents / 100).toFixed(2) : '';
                const valid = Number.isFinite(cents) && cents >= 0 && cents <= 99999999;
                nittozCodPreview.textContent = valid ? '৳' + (cents / 100).toLocaleString('en-BD', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : '—';
                return valid;
            };
            editForm.addEventListener('input', updateNittozCod);
            transfer.form.addEventListener('submit', event => {
                if (unsaved || snapshot() !== initial) {
                    event.preventDefault();
                    window.alert('Click Update Order to save your changes before transferring to Nittoz.');
                } else if (delivery.valueAsNumber < 60) {
                    event.preventDefault();
                    window.alert('Nittoz requires a delivery charge of at least ৳60. The order has not been sent.');
                    delivery.focus();
                } else if (!updateNittozCod()) {
                    event.preventDefault();
                    window.alert('Review the unit prices, delivery charge and discount. The COD total is invalid.');
                } else if (!window.confirm('Transfer this order with COD ' + nittozCodPreview.textContent + '? This may deduct from your Nittoz balance.')) {
                    event.preventDefault();
                }
            });
            updateNittozCod();
        }
        function deliveryCharge(e){
            axios.post('/api/order/delivery/charge/update/' + orderId, {
                area: e
            })
                .then(response => {
                    if(response.status == 200){
                        //alert('Delivery charge has been updated.')
                        location.reload()
                    }
                }).catch(error => {
                return confirm('Something is wrong, Please try again')
            })
        }

        function productPrice(orderDetailPrice){
            let price = document.getElementById('regular_price-' + orderDetailPrice.id).value;
            axios.post('/api/order/price/update/' + orderDetailPrice.id, {
                regular_price: price
            })
                .then(response => {
                    if(response.status == 200){
                        //alert('Order Price has been updated.')
                        location.reload()
                    }
                }).catch(error => {
                return confirm('Something is wrong, Please try again')
            })
        }

        function productQty(orderDetail){
            let qty = document.getElementById('qty-' + orderDetail.id).value;
            axios.post('/api/order/product/qty/update/' + orderDetail.id, {
                qty: qty
            })
                .then(response => {
                    if(response.status == 200){
                        //alert('Qty has been updated.')
                        location.reload()
                    }
                }).catch(error => {
                return confirm('Something is wrong, Please try again')
            })
        }

        function productColor(orderDetail){
            let color = document.getElementById('color-' + orderDetail.id).value;
            axios.post('/api/order/product/color/update/' + orderDetail.id, {
                color: color
            })
                .then(response => {
                    if(response.status == 200){
                        Swal.fire('Product color has been updated')
                    }
                }).catch(error => {
                    Swal.fire('Something is wrong, Please try again')
            })
        }

        function productSize(orderDetail){
            let size = document.getElementById('size-' + orderDetail.id).value;
            axios.post('/api/order/product/size/update/' + orderDetail.id, {
                size: size
            })
                .then(response => {
                    if(response.status == 200){
                        Swal.fire('Product size has been updated')
                    }
                }).catch(error => {
                    Swal.fire('Something is wrong, Please try again')
            })
        }

        let totalCost = document.getElementById('total_price').value;
        let showCost = document.getElementById('total_price');
        function orderAdvance(advance){
            let afterAdvanceCost = parseInt(totalCost) - parseInt(advance);
            showCost.value = afterAdvanceCost;
        }

        let totalCostForDiscount = document.getElementById('total_price').value;
        let showDiscountCost = document.getElementById('total_price');
        function orderDiscount(discount){
            let afterDiscountCost = parseInt(totalCostForDiscount) - parseInt(discount);
            showDiscountCost.value = afterDiscountCost;
        }

        //Code for fetching zone list....
        document.addEventListener("DOMContentLoaded", function() {
            const citySelect = document.getElementById("city");
            const zoneSelect = document.getElementById("zone");
            if (!citySelect || !zoneSelect) return;

            citySelect.addEventListener("change", function() {
                const selectedCityId = this.value;
                if (selectedCityId) {
                    fetch(`/get-zones/${selectedCityId}`)
                        .then(response => response.json())
                        .then(data => {
                            const zonesData = data.zones.data;

                            // Clear existing options
                            zoneSelect.innerHTML = '<option selected disabled>-- Select Zone --</option>';

                            // Add new zone options
                            zonesData.forEach(zone => {
                                const option = document.createElement("option");
                                option.value = zone.zone_id;
                                option.textContent = zone.zone_name;
                                zoneSelect.appendChild(option);
                            });
                        })
                        .catch(error => console.error(error));
                } else {
                    // Reset zone select if no city is selected
                    zoneSelect.innerHTML = '<option selected disabled>-- Select Zone --</option>';
                }
            });
        });
        //Code for fetching zone list....

        //Code For set city_name in input field...

        const citySelect = document.getElementById('city');
        const cityInput = document.getElementById('city_name');

        citySelect?.addEventListener('change', function() {
            const selectedOption = citySelect.options[citySelect.selectedIndex];
            cityInput.value = selectedOption.text;
        });
        //Code For set city_name in input field...

        //Code For set zone_name in input field...

        const zoneSelect = document.getElementById('zone');
        const zoneInput = document.getElementById('zone_name');

        zoneSelect?.addEventListener('change', function() {
            const selectedOption = zoneSelect.options[zoneSelect.selectedIndex];
            zoneInput.value = selectedOption.text;
        });
        //Code For set zone_name in input field...

        //If Courier is Othres then City & Zone Will be hidden...
        const courierSelect = document.getElementById('courier');
        const cityZoneWrapper = document.getElementById('cityZoneWrapper');
        const ZoneWrapper = document.getElementById('ZoneWrapper');
        const textareaWrapper = document.getElementById('textareaWrapper');

        courierSelect?.addEventListener('change', function () {
            if (courierSelect.value === 'Others') {
                cityZoneWrapper.style.display = 'none';
                ZoneWrapper.style.display = 'none';
                textareaWrapper.style.display = 'block';
            } else {
                cityZoneWrapper.style.display = 'block';
                ZoneWrapper.style.display = 'block';
                textareaWrapper.style.display = 'none';
            }
        });
        //If Courier is Othres then City & Zone Will be hidden...

        if (courierSelect?.value === 'Others') {
            cityZoneWrapper.style.display = 'none';
            ZoneWrapper.style.display = 'none';
            textareaWrapper.style.display = 'block';
        }
    </script>
@endpush
