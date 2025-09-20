<div class="max-w-7xl mx-auto p-6 space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Reporte diario de ventas</h1>
        <a href="{{ route('tables.map') }}" class="text-sm underline">Volver a Mesas</a>
    </div>

    {{-- Filtros --}}
    <div class="p-4 border rounded grid grid-cols-1 md:grid-cols-6 gap-3">
        <div>
            <label class="block text-sm mb-1">Fecha</label>
            <input type="date" wire:model="date" class="w-full border rounded p-2">
        </div>
        <div>
            <label class="block text-sm mb-1">Servicio</label>
            <select wire:model="serviceType" class="w-full border rounded p-2">
                <option value="">Todos</option>
                <option value="dine-in">En mesa</option>
                <option value="takeaway">Para llevar</option>
                <option value="delivery">Domicilio</option>
            </select>
        </div>
        <div>
            <label class="block text-sm mb-1">Mesa</label>
            <select wire:model="tableId" class="w-full border rounded p-2">
                <option value="">Todas</option>
                @foreach ($tables as $t)
                    <option value="{{ $t->id }}">{{ $t->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm mb-1">Categoría</label>
            <select wire:model="categoryId" class="w-full border rounded p-2">
                <option value="">Todas</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm mb-1">Mesero/Cajero</label>
            <select wire:model="userId" class="w-full border rounded p-2">
                <option value="">Todos</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                @endforeach
            </select>
        </div>

        {{-- Espaciador --}}
        <div class="hidden md:block"></div>
    </div>

    {{-- Resumen --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
        <div class="p-4 border rounded">
            <div class="text-xs text-gray-600">Ventas (pagadas)</div>
            <div class="text-xl font-bold">{{ number_format($summary['orders_count'] ?? 0, 0, ',', '.') }}</div>
        </div>
        <div class="p-4 border rounded">
            <div class="text-xs text-gray-600">Subtotal</div>
            <div class="text-xl font-bold">${{ number_format($summary['subtotal_pesos'] ?? 0, 0, ',', '.') }}</div>
        </div>
        <div class="p-4 border rounded">
            <div class="text-xs text-gray-600">Descuento</div>
            <div class="text-xl font-bold">${{ number_format($summary['discount_pesos'] ?? 0, 0, ',', '.') }}</div>
        </div>
        <div class="p-4 border rounded">
            <div class="text-xs text-gray-600">Impuestos</div>
            <div class="text-xl font-bold">${{ number_format($summary['tax_pesos'] ?? 0, 0, ',', '.') }}</div>
        </div>
        <div class="p-4 border rounded">
            <div class="text-xs text-gray-600">Total</div>
            <div class="text-xl font-bold">${{ number_format($summary['total_pesos'] ?? 0, 0, ',', '.') }}</div>
        </div>
    </div>

    {{-- Por método de pago --}}
    <div class="p-4 border rounded">
        <h2 class="font-semibold mb-2">Ventas por método de pago</h2>
        @php($hasMethods = !empty($byMethod) && count($byMethod) > 0)
        @if (!$hasMethods)
            <div class="text-sm text-gray-500">Sin ventas en el período.</div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                @foreach ($byMethod as $m)
                    <div class="p-3 border rounded">
                        <div class="text-xs text-gray-600 capitalize">{{ $m['method'] }}</div>
                        <div class="text-lg font-bold">${{ number_format($m['total'], 0, ',', '.') }}</div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Productos vendidos --}}
    <div class="overflow-x-auto border rounded">
        <h2 class="font-semibold p-3">Productos vendidos</h2>
        <table class="min-w-full text-sm">
            <thead class="bg-gray-100">
                <tr>
                    <th class="text-left p-2 border">Producto</th>
                    <th class="text-right p-2 border">Cantidad</th>
                    <th class="text-right p-2 border">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $row)
                    <tr>
                        <td class="p-2 border">{{ $row['product_name'] }}</td>
                        <td class="p-2 border text-right">{{ number_format($row['qty'], 0, ',', '.') }}</td>
                        <td class="p-2 border text-right">${{ number_format($row['total_pesos'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="p-4 text-center text-gray-500">No hay productos vendidos en esta
                            fecha.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
