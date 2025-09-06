<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <style>
        * {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10px;
        }

        .center {
            text-align: center;
        }

        .bold {
            font-weight: bold;
        }

        .row {
            display: flex;
            justify-content: space-between;
        }

        .mt {
            margin-top: 6px;
        }

        hr {
            border: none;
            border-top: 1px dashed #999;
            margin: 6px 0;
        }
    </style>
</head>

<body>
    <div class="center bold">SANDWICHES DEMO</div>
    <div class="center">NIT 900.000.000-0</div>
    <div class="center">Cra 1 # 1-01 — Ciudad</div>
    <hr>
    <div>Fecha: {{ now()->format('Y-m-d H:i') }}</div>
    <div>Mesa: {{ optional($order->table)->name ?? '-' }} | Atendió: {{ $order->user->name ?? '-' }}</div>
    <div>Pedido #{{ $order->id }}</div>
    <hr>
    @foreach ($order->items as $it)
        <div>{{ $it->qty }} x {{ $it->product_name }}</div>
        <div class="row">
            <span></span>
            <span>${{ number_format($it->line_total_cents / 100, 0, ',', '.') }}</span>
        </div>
    @endforeach
    <hr>
    <div class="row"><span>Subtotal</span><span>${{ number_format($order->subtotal_cents / 100, 0, ',', '.') }}</span>
    </div>
    <div class="row"><span>Descuento</span><span>${{ number_format($order->discount_cents / 100, 0, ',', '.') }}</span>
    </div>
    <div class="row"><span>Impuestos</span><span>${{ number_format($order->tax_cents / 100, 0, ',', '.') }}</span></div>
    <div class="row bold"><span>Total</span><span>${{ number_format($order->total_cents / 100, 0, ',', '.') }}</span></div>
    <hr>
    <div class="center">¡Gracias por su compra!</div>
</body>

</html>
