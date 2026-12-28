
<article class="thermal-receipt">

    {{-- COMPANY INFORMATION --}}

    <section class="receipt-section receipt-header">

        <div data-field="company" class="company-name">
            {{ $invoice['company_name'] }}
        </div>

        <div data-field="website" class="company-website">
            {{ $invoice['website'] }}
        </div>

    </section>

    {{-- ORDER INFORMATION --}}

    <section class="receipt-section receipt-header">

        <div data-field="order">

            <div class="receipt-title">
                SALES INVOICE
            </div>

            <div class="receipt-order-id">
                {{ $invoice['order_id'] }}
            </div>

        </div>

        <div data-field="date" class="receipt-date">
            {{ $invoice['order_date'] }}
        </div>

    </section>

    {{-- CUSTOMER INFORMATION --}}

    <section class="receipt-section receipt-customer">

        <div class="receipt-section-title">
            CUSTOMER INFORMATION
        </div>

        <div data-field="name">
            <strong>Name:</strong>
            {{ $invoice['customer_name'] }}
        </div>

        <div data-field="phone">
            <strong>Phone:</strong>
            {{ $invoice['customer_phone'] }}
        </div>

        <div data-field="address">
            <strong>Address:</strong>
            {{ $invoice['customer_address'] }}
        </div>

    </section>

    {{-- PRODUCT INFORMATION --}}

    <section class="receipt-section">

        <div data-field="products">

            <div class="receipt-section-title">
                PRODUCT DETAILS
            </div>

            @foreach ($invoice['items'] as $item)

                <div class="receipt-product">

                    <div class="receipt-product-name">

                        {{ $loop->iteration }}.
                        {{ $item['name'] }}

                    </div>

                    @if ($item['size'] || $item['color'])

                        <div class="receipt-variation">

                            @if ($item['size'])
                                Size: {{ $item['size'] }}
                            @endif

                            @if ($item['color'])
                                Color: {{ $item['color'] }}
                            @endif

                        </div>

                    @endif

                    <div class="receipt-row">

                        <span>
                            Qty: {{ $item['quantity'] }}
                            ×
                            {{ number_format($item['unit_price'], 2) }}
                        </span>

                        <strong>
                            {{ number_format($item['total'], 2) }}
                        </strong>

                    </div>

                </div>

            @endforeach

        </div>

    </section>

    {{-- PRICING INFORMATION --}}

    <section class="receipt-section">

        <div data-field="subtotal" class="receipt-row">

            <span>Subtotal</span>

            <span>
                {{ number_format($invoice['subtotal'], 2) }}
            </span>

        </div>

        <div data-field="delivery" class="receipt-row">

            <span>Delivery Charge</span>

            <span>
                {{ number_format($invoice['delivery_charge'], 2) }}
            </span>

        </div>

        <div data-field="discount" class="receipt-row">

            <span>Discount</span>

            <span>
                {{ number_format($invoice['discount'], 2) }}
            </span>

        </div>

        <div data-field="advance" class="receipt-row">

            <span>Advance Payment</span>

            <span>
                {{ number_format($invoice['advance'], 2) }}
            </span>

        </div>

        <div data-field="total"
             class="receipt-row receipt-total">

            <span>ORDER TOTAL</span>

            <span>
                {{ number_format($invoice['total'], 2) }} TK
            </span>

        </div>

    </section>

    {{-- COD INFORMATION --}}

    <section class="receipt-section receipt-cod-box">

        <div data-field="cod">

            <div class="receipt-section-title">
                ESTIMATED COD
            </div>

            <div class="receipt-cod-amount">

                @if ($invoice['cod_amount'] !== null)

                    {{ number_format($invoice['cod_amount'], 2) }} TK

                @else

                    N/A

                @endif

            </div>

        </div>

    </section>

    {{-- COURIER INFORMATION --}}

    <section class="receipt-section receipt-courier">

        <div class="receipt-section-title">
            COURIER INFORMATION
        </div>

        <div data-field="courier"
             class="receipt-courier-name">

            {{ $invoice['courier_name'] }}

        </div>

        <div data-field="parcel">

            <div class="receipt-consignment-label">

                STEADFAST PARCEL ID

            </div>

            <div class="receipt-consignment-id">

                {{ $invoice['is_sent_to_steadfast']
                    ? $invoice['consignment_id']
                    : 'PENDING' }}

            </div>

        </div>

        <div data-field="tracking"
             class="receipt-tracking">

            <strong>Tracking Code:</strong>

            {{ $invoice['tracking_code'] ?: 'Not Available' }}

        </div>

    </section>

    {{-- FOOTER INFORMATION --}}

    <section class="receipt-section receipt-footer">

        <div data-field="footer">

            {{ $invoice['footer'] }}

        </div>

    </section>

</article>
