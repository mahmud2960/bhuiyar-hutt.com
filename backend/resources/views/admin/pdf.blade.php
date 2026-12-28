<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $siteName }} Invoice</title>

    <style>

        @page{
            size:A4;
            margin:6mm;
        }

        *{
            box-sizing:border-box;
        }

        body{
            margin:0;
            padding:0;
            background:#ffffff;
            color:#111827;
            font-family:Arial, Helvetica, sans-serif;
        }

        .invoice-sheet{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:6mm;
        }

        .invoice-page{
            width:100%;
            background:#ffffff;
            border:1px solid #dbeafe;
            border-radius:10px;
            overflow:hidden;
            break-inside:avoid;
            box-shadow:none;
        }

        .invoice-header{
            background:linear-gradient(135deg,#111827,#312e81);
            color:#ffffff;
            padding:8px;
            display:flex;
            justify-content:space-between;
            align-items:center;
            gap:8px;
        }

        .brand-box{
            display:flex;
            align-items:center;
            gap:8px;
        }

        .brand-box img{
            width:42px;
            height:42px;
            object-fit:contain;
            background:#ffffff;
            border-radius:8px;
            padding:4px;
        }

        .brand-title{
            font-size:16px;
            font-weight:800;
            margin:0;
        }

        .brand-subtitle{
            font-size:9px;
            opacity:.8;
            margin:2px 0 0;
        }

        .invoice-label{
            text-align:right;
        }

        .invoice-label h2{
            margin:0;
            font-size:16px;
            letter-spacing:1px;
        }

        .invoice-label p{
            margin:2px 0 0;
            font-size:9px;
            opacity:.85;
        }

        .warning-box{
            margin:6px 8px 0;
            padding:6px;
            border-radius:8px;
            background:#eef2ff;
            border:1px solid #c7d2fe;
            color:#312e81;
            font-size:10px;
            font-weight:700;
            text-align:center;
            line-height:1.4;
        }

        .info-grid{
            padding:8px;
            display:grid;
            grid-template-columns:1fr 1fr 1fr;
            gap:6px;
        }

        .info-card{
            border:1px solid #e5e7eb;
            border-radius:8px;
            padding:6px;
            background:#f9fafb;
            min-height:75px;
        }

        .info-card h4{
            margin:0 0 4px;
            color:#312e81;
            font-size:10px;
            border-bottom:1px solid #e0e7ff;
            padding-bottom:3px;
        }

        .info-card p{
            margin:0;
            font-size:9px;
            line-height:1.35;
            font-weight:600;
        }

        .order-number{
            font-size:11px;
            color:#dc2626;
            font-weight:800;
        }

        .table-wrap{
            padding:0 8px 8px;
        }

        table{
            width:100%;
            border-collapse:collapse;
        }

        thead th{
            background:#312e81;
            color:#ffffff;
            padding:5px;
            font-size:9px;
            text-align:left;
            border:1px solid #312e81;
        }

        tbody td{
            padding:4px 5px;
            font-size:9px;
            font-weight:600;
            border:1px solid #e5e7eb;
            vertical-align:top;
        }

        tbody tr:nth-child(even){
            background:#f9fafb;
        }

        .text-right{
            text-align:right;
        }

        .summary-row td{
            background:#f8fafc;
            font-size:9px;
        }

        .grand-total td{
            background:#ecfdf5;
            color:#065f46;
            font-size:11px;
            font-weight:800;
        }

        .invoice-footer{
            padding:7px 8px;
            background:#f8fafc;
            border-top:1px dashed #cbd5e1;
            display:flex;
            justify-content:space-between;
            gap:10px;
            font-size:9px;
            color:#475569;
        }

        .signature{
            text-align:center;
            min-width:90px;
            padding-top:12px;
            border-top:1px solid #111827;
            color:#111827;
            font-weight:700;
        }

        @media print{

            body{
                background:#ffffff;
            }

            .invoice-page{
                break-inside:avoid;
            }

            .invoice-header,
            .warning-box,
            thead th,
            .grand-total td{
                -webkit-print-color-adjust:exact;
                print-color-adjust:exact;
            }
        }

    </style>

</head>

<body>

<div class="invoice-sheet">

@foreach ($selectedOrders as $order)

<div class="invoice-page">

    <div class="invoice-header">

        <div class="brand-box">

            <img src="{{ asset('/setting/'.$setting->logo) }}" alt="Logo">

            <div>
                <h1 class="brand-title">{{ $siteName }}</h1>

                <p class="brand-subtitle">
                    {{ $siteUrl }}
                </p>
            </div>

        </div>

        <div class="invoice-label">

            <h2>INVOICE</h2>

            <p>
                {{ date('d M, Y', strtotime($order->created_at)) }}
            </p>

        </div>

    </div>

    <div class="warning-box">
        Thank you for shopping with {{ $siteName }} ❤️
    </div>

    <div class="info-grid">

        <div class="info-card">

            <h4>Customer Info</h4>

            <p>
                {{ $order->name }}<br>
                {{ $order->phone }}<br>
                {{ $order->address }}
            </p>

        </div>

        <div class="info-card">

            <h4>Company Info</h4>

            <p>
                {{ $siteUrl }}<br>
                Call: {{ $setting->phone }}<br>
                {{ $setting->address }}
            </p>

        </div>

        <div class="info-card">

            <h4>Order Info</h4>

            <p>

                <span class="order-number">
                    {{ $order->orderId }}
                </span>

                <br>

                Operator:
                {{ $order->admin->name ?? 'N/A' }}

                <br>

                @if ($order->courier_name == 'Pathao')

                    Courier: Pathao<br>

                    {{ $order->pathao_city_name }}
                    >>
                    {{ $order->pathao_zone_name }}

                @else

                    Courier:
                    {{ $order->courier_name ?? 'N/A' }}

                @endif

            </p>

        </div>

    </div>

    <div class="table-wrap">

        <table>

            <thead>

                <tr>

                    <th width="42%">Item</th>

                    <th width="12%">Qty</th>

                    <th width="14%">Price</th>

                    <th width="16%">Size</th>

                    <th width="16%">Color</th>

                </tr>

            </thead>

            <tbody>

                @php
                    $sum = 0;
                @endphp

                @foreach($order->orderDetails as $orderDetails)

                    @php
                        $total = $orderDetails->price * $orderDetails->qty;
                        $sum += $total;
                    @endphp

                    <tr>

                        <td>
                            {{ $orderDetails->product->name ?? 'Product not found' }}
                        </td>

                        <td>
                            {{ $orderDetails->qty }}
                        </td>

                        <td>
                            {{ $total }} Tk.
                        </td>

                        <td>
                            {{ $orderDetails->size ?? '-' }}
                        </td>

                        <td>
                            {{ $orderDetails->color ?? '-' }}
                        </td>

                    </tr>

                @endforeach

                <tr class="summary-row">

                    <td colspan="2"></td>

                    <td colspan="2">
                        <strong>Subtotal</strong>
                    </td>

                    <td class="text-right">
                        <strong>{{ $sum }} Tk.</strong>
                    </td>

                </tr>

                <tr class="summary-row">

                    <td colspan="2"></td>

                    <td colspan="2">
                        <strong>Discount</strong>
                    </td>

                    <td class="text-right">
                        <strong>{{ $order->discount ?? '0' }} Tk.</strong>
                    </td>

                </tr>

                <tr class="summary-row">

                    <td colspan="2"></td>

                    <td colspan="2">
                        <strong>Delivery</strong>
                    </td>

                    <td class="text-right">
                        <strong>{{ $order->area }} Tk.</strong>
                    </td>

                </tr>

                <tr class="grand-total">

                    <td colspan="2"></td>

                    <td colspan="2">
                        Total
                    </td>

                    <td class="text-right">
                        {{ $order->price }} Tk.
                    </td>

                </tr>

            </tbody>

        </table>

    </div>

   <div class="invoice-footer">

    <div style="width:100%; text-align:center; display:block;">
        <strong>
            Thank you for shopping with {{ $siteName }} ❤️
        </strong>
    </div>

</div>

</div>

</div>

    </div>

</div>

@endforeach

</div>

<script>

    window.onload = function () {
        window.print();
    };

</script>

</body>
</html>
