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

        hr {
            border: none;
            border-top: 1px dashed #999;
            margin: 6px 0;
        }
    </style>
</head>

<body>
    <div class="center bold">TICKET COCINA</div>
    <hr>
    <div>Mesa: {{ optional($order->table)->name ?? '-' }} | Pedido #{{ $order->id }}</div>
    <div>Fecha: {{ now()->format('Y-m-d H:i') }}</div>
    <hr>
    @foreach ($order->items as $it)
        <div class="bold">{{ $it->qty }} x {{ strtoupper($it->product_name) }}</div>
    @endforeach
    @if ($order->notes)
        <hr>
        <div>Notas: {{ $order->notes }}</div>
    @endif
    <hr>
    <div class="center">— Fin —</div>
</body>

</html>
