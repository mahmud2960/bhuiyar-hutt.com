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
        .order-quantity-stepper {
            width: 8rem;
        }
        .order-quantity-stepper .btn {
            flex: 0 0 2.25rem;
            min-height: 2.5rem;
            padding: 0;
            font-size: 1.25rem;
            font-weight: 700;
        }
        .order-quantity-stepper input {
            appearance: textfield;
            padding-inline: 0.25rem;
        }
        .order-quantity-stepper input::-webkit-inner-spin-button,
        .order-quantity-stepper input::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
    </style>
@endpush

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <form id="admin-order-edit" action="{{ route('admin.orders.update', ['id' => $order->id], false) }}" method="post" class="order-details-form form-group">
            @csrf
            @if ($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif
            <div class="row">
                <div class="col-md-4">
                    <div class="customer-details-wrap card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <strong>Customer Details </strong>
                            @include('admin.customer.partials.order-status', ['order' => $order])
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="input-group-wrap">
                                        <label for="store">
                                            Store <span style="color: red;">*</span>
                                        </label>
                                        <input type="text" name="store" class="form-control" value="{{ config('app.url') }}" readonly>
                                    </div>
                                </div>
                                <div class="col-md-6">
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
                                        <input type="text" name="name" class="form-control" value="{{ $order->name ?? 'Customer name' }}">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-group-wrap">
                                        <label for="c_phone">
                                            Customer Phone <span style="color: red;">*</span>
                                        </label>
                                        <input type="text" name="phone" class="form-control" value="{{ $order->phone ?? 'No phone' }}">
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="input-group-wrap">
                                        <label for="c_address">
                                            Customer Address <span style="color: red;">*</span>
                                        </label>
                                        <textarea class="form-control" rows="4" name="address">{{ $order->address ?? 'No address' }}</textarea>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="input-group-wrap">
                                        <label for="courier">
                                            Courier
                                        </label>
                                        <select name="courier" id="courier" class="form-control">
                                            <option selected disabled>-- Select Courier --</option>
                                            <option value="Steadfast" @if ($order->courier_name === 'Steadfast') selected @endif>Steadfast</option>
                                            <option value="Pathao"  @if ($order->courier_name === 'Pathao') selected @endif>Pathao</option>
                                            <option value="Others"  @if ($order->courier_name === 'Others') selected @endif>Others</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-12" id="textareaWrapper" style="display: none;">
                                    <div class="input-group-wrap">
                                        <label for="otherCourierDetails">
                                            Other Courier Details
                                        </label>
                                        <textarea name="otherCourierDetails" id="otherCourierDetails" class="form-control">{{ $order->otherCourierDetails }}</textarea>
                                    </div>
                                </div>
                                {{-- <div class="col-md-12" id="cityZoneWrapper">
                                    <div class="input-group-wrap">
                                        <label for="city">
                                            City
                                        </label>
                                        <select name="city" id="city" class="form-control">
                                            <option selected disabled>-- Select City --</option>
                                            @foreach ( $cities->data as $city )
                                            <option value="{{ $city->city_id }}" @if ($order->pathao_city_id == $city->city_id) selected @endif>{{ $city->city_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <input type="hidden" name="city_name" id="city_name">
                                </div>
                                <div class="col-md-12" id="ZoneWrapper">
                                    <div class="input-group-wrap">
                                        <label for="zone">
                                            Zone
                                        </label>
                                        <select name="zone" id="zone" class="form-control">
                                            <option selected disabled>-- Select Zone --</option>
                                            @if ($order->pathao_zone_id != null)
                                            <option value="{{$order->pathao_zone_id}}" selected>{{$order->pathao_zone_name}}</option>
                                            @endif
                                        </select>
                                    </div>
                                    <input type="hidden" name="zone_name" id="zone_name" value="{{$order->pathao_zone_name}}">
                                </div> --}}
                                <div class="col-md-12">
                                    <div class="input-group-wrap">
                                        <label for="pathao_special_note">
                                            Special Notes
                                        </label>
                                        <textarea class="form-control" rows="4" name="pathao_special_note">{{ $order->pathao_special_note ?? 'No Notes' }}</textarea>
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
                                    <th style="width: 20%;">Unit Price</th>
                                    <th style="width: 5%;">Action</th>
                                </tr>
                                @php
                                    $sum = 0;
                                @endphp
                                @foreach ($order->orderDetails as $orderDetail)
                                    <tr>
                                        <td>
                                            <img src="{{ asset('/product/images/' .$orderDetail->product?->image) }}" height="40" width="40"/><br>
                                            {{ $orderDetail->product?->name ?? 'Product name' }}
                                        </td>
                                        <td>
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
                                        </td>
                                        <td>
                                            <select class="form-control" name="size" id="size-{{ $orderDetail?->id }}" onchange="productSize({{ $orderDetail }})">
                                                @foreach ($orderDetail->product?->sizes as $size)
                                                    @if($size->size != null)
                                                        <option value="{{ $size->size }}" {{ $size->size == $orderDetail->size ? 'selected' : '' }}>{{ $size->size }}</option>
                                                    @endif
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <div class="input-group order-quantity-stepper" role="group" aria-label="Quantity for {{ $orderDetail->product?->name ?? 'this item' }}">
                                                <button type="button" class="btn btn-outline-primary" data-quantity-step="down" aria-label="Decrease quantity">−</button>
                                                <input type="number" name="items[{{ $orderDetail->id }}]" value="{{ old('items.'.$orderDetail->id, $orderDetail->qty) }}" min="1" max="9999" step="1" required class="form-control text-center fw-bold" aria-label="Quantity">
                                                <button type="button" class="btn btn-outline-primary" data-quantity-step="up" aria-label="Increase quantity">+</button>
                                            </div>
                                        </td>
                                        <td>
                                            <input type="number" name="unit_prices[{{ $orderDetail->id }}]" value="{{ old('unit_prices.'.$orderDetail->id, $orderDetail->price) }}" min="0" step="0.01" required class="form-control" aria-label="Unit price">
                                        </td>
                                        <td>
                                            <a href="{{ url('/order/delete/'.$orderDetail->id) }}" class="btn btn-sm btn-danger delete-btn">
                                                <i class="bx bx-trash-alt"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    @php
                                        $sum += $orderDetail->qty * $orderDetail->price;
                                    @endphp
                                @endforeach
                            </table>
                            <label style="padding-bottom: 5px;font-weight: 600;font-size: 15px;letter-spacing: 1px;">Related Product</label>
                            <select class="form-control mb-3" name="related_product_id">
                                <option value="AL">Select A Related Product</option>
                                  @foreach(\App\Models\Product::orderBy('created_at', 'desc')->where('b_product_id', null)->get() as $product)
                                      <option value="{{ $product->id }}">
                                        {{ $product->name }}
                                      </option>
                                  @endforeach
                            </select>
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
                                        <input class="form-control" type="number" name="area" id="area" onkeyup="" value="{{ $area = $order->area }}">
                                    </div>
                                </div>
                            </div>
                            <div class="mt-3 mb-3">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Charge Type</strong>
                                    </div>
                                    <div class="col-md-6">
                                        <select name="delivery_charge_type" id="delivery_charge_type" class="form-control" required>
                                            <option selected disabled>-- Select delivery charge type --</option>
                                            <option value="COD" @if ($order->delivery_charge_type == "COD") selected @endif>COD</option>
                                            <option value="Advance" @if ($order->delivery_charge_type == "Advance") selected @endif>Advance</option>
                                            <option value="Others" @if ($order->delivery_charge_type == "Others") selected @endif>Others</option>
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
                                        <input class="form-control" type="number" name="discount" min="0" step="0.01" id="discount" value="{{ $order->discount ?? '' }}" placeholder="Enter Discount Price">
                                    </div>
                                </div>
                            </div>
                            <div class="mt-3 mb-3">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Advance</strong>
                                    </div>
                                    <div class="col-md-6">
                                        <input class="form-control" type="number" name="advance" min="0" step="0.01" id="advance" value="{{ $order->advance ?? '' }}" placeholder="Enter Advance Price">
                                    </div>
                                </div>
                            </div>
                            <div class="mt-3 mb-3">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Total</strong>
                                    </div>
                                    <div class="col-md-6">
                                        @if ($order->discount != null && $order->advance == null)
                                            <input class="form-control total_price" type="text" name="total_price"
                                                id="total_price" value="{{ $sum + $area - $order->discount }}">
                                        @endif

                                        @if ($order->discount != null && $order->advance != null)
                                            @php
                                                $x = $sum + $area;
                                                $y = $x - $order->discount;
                                                $z = $y - $order->advance;

                                            @endphp
                                            <input class="form-control total_price" type="text" name="total_price"
                                                id="total_price" value="{{ $z }}">
                                        @endif

                                        @if ($order->advance == null && $order->discount == null)
                                            <input class="form-control total_price" type="text" name="total_price"
                                                id="total_price" value="{{ $sum + $area }}">
                                        @endif

                                        @if ($order->advance != null && $order->discount == null)
                                            <input class="form-control total_price" type="text" name="total_price"
                                                id="total_price" value="{{ $order->price }}">
                                        @endif

                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer text-center">
                            <button type="submit" form="admin-order-edit" class="btn btn-primary btn-sm">Update Order</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('script')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        let orderId = {{ $order->id }};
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

        const orderForm = document.getElementById('admin-order-edit');
        const updateTotals = () => {
            const subtotal = Array.from(orderForm.querySelectorAll('input[name^="items["]'))
                .reduce((sum, quantity) => {
                    const unitPrice = quantity.closest('tr').querySelector('input[name^="unit_prices["]');
                    return sum + (Number(quantity.value) || 0) * (Number(unitPrice.value) || 0);
                }, 0);
            const amount = (id) => Number(document.getElementById(id).value) || 0;
            document.getElementById('sub_total').value = subtotal.toFixed(2);
            document.getElementById('total_price').value = Math.max(0, subtotal + amount('area') - amount('advance') - amount('discount')).toFixed(2);
        };
        orderForm.addEventListener('input', updateTotals);
        orderForm.addEventListener('click', (event) => {
            const button = event.target.closest('[data-quantity-step]');
            if (!button) return;

            const quantity = button.closest('.order-quantity-stepper').querySelector('input');
            const previousValue = quantity.value;
            if (button.dataset.quantityStep === 'up') {
                quantity.stepUp();
            } else {
                quantity.stepDown();
            }
            if (quantity.value !== previousValue) {
                quantity.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
        document.getElementById('total_price').readOnly = true;
        updateTotals();

        //Code for fetching zone list....
        document.addEventListener("DOMContentLoaded", function() {
            const citySelect = document.getElementById("city");
            const zoneSelect = document.getElementById("zone");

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

        citySelect.addEventListener('change', function() {
            const selectedOption = citySelect.options[citySelect.selectedIndex];
            cityInput.value = selectedOption.text;
        });
        //Code For set city_name in input field...

        //Code For set zone_name in input field...

        const zoneSelect = document.getElementById('zone');
        const zoneInput = document.getElementById('zone_name');

        zoneSelect.addEventListener('change', function() {
            const selectedOption = zoneSelect.options[zoneSelect.selectedIndex];
            zoneInput.value = selectedOption.text;
        });
        //Code For set zone_name in input field...

        //If Courier is Othres then City & Zone Will be hidden...
        const courierSelect = document.getElementById('courier');
        const cityZoneWrapper = document.getElementById('cityZoneWrapper');
        const ZoneWrapper = document.getElementById('ZoneWrapper');
        const textareaWrapper = document.getElementById('textareaWrapper');

        courierSelect.addEventListener('change', function () {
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

        if (courierSelect.value === 'Others') {
            cityZoneWrapper.style.display = 'none';
            ZoneWrapper.style.display = 'none';
            textareaWrapper.style.display = 'block';
        }
    </script>
@endpush
