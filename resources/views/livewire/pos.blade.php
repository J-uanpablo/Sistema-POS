<div class="max-w-7xl mx-auto p-4">
    <h1 class="text-2xl font-bold mb-2">POS</h1>

    <div class="flex items-center gap-2 mb-4">
        <label class="font-semibold">Servicio:</label>
        <select wire:model="serviceType" class="border rounded p-1">
            <option value="dine-in">En mesa</option>
            <option value="takeaway">Para llevar</option>
            <option value="delivery">Domicilio</option>
        </select>
        @if ($tableId)
            <span class="px-2 py-1 bg-gray-100 rounded">
                Mesa: {{ $tableName ?? $tableId }}
            </span>
        @endif

    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <!-- Productos -->
        <div class="md:col-span-2">
            <div class="mb-2 font-semibold">Productos</div>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2">
                @foreach ($products as $p)
                    <button wire:click="addItem({{ $p->id }})"
                        class="border rounded p-3 text-left hover:bg-gray-50">
                        <div class="font-semibold">{{ $p->name }}</div>
                        <div class="text-sm text-gray-600">
                            ${{ number_format($p->price_pesos, 0, ',', '.') }}
                        </div>
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Carrito -->
        <div>
            <div class="mb-2 font-semibold">Carrito</div>
            @error('cart')
                <div class="text-red-600 text-sm mb-2">{{ $message }}</div>
            @enderror

            <div class="space-y-2">
                @foreach ($cart as $pid => $row)
                    <div class="border rounded p-2">
                        <div class="flex justify-between">
                            <div>
                                <div class="font-semibold">{{ $row['name'] }}</div>
                                <div class="text-xs text-gray-600">
                                    ${{ number_format($row['price_pesos'], 0, ',', '.') }}
                                </div>
                            </div>
                            <button wire:click="removeItem({{ $pid }})" class="text-red-600">✕</button>
                        </div>
                        <div class="flex items-center gap-2 mt-2">
                            <button wire:click="decrement({{ $pid }})" class="px-2 border rounded">-</button>
                            <span>{{ $row['qty'] }}</span>
                            <button wire:click="increment({{ $pid }})" class="px-2 border rounded">+</button>
                            <div class="ml-auto font-semibold">
                                ${{ number_format($row['price_pesos'] * $row['qty'], 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="border-t mt-3 pt-3 space-y-1 text-sm">
                <div class="flex justify-between">
                    <span>Subtotal</span>
                    <span>${{ number_format($this->totals['subtotal'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Descuento</span>
                    <span>${{ number_format($this->totals['discount'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Impuestos</span>
                    <span>${{ number_format($this->totals['tax'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between font-bold text-lg">
                    <span>Total</span>
                    <span>${{ number_format($this->totals['total'], 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="mt-3">
                <textarea wire:model="notes" class="w-full border rounded p-2" rows="2" placeholder="Notas del pedido..."></textarea>

                <div class="grid grid-cols-1 gap-2 mt-3">
                    <button wire:click="sendToKitchen" class="bg-yellow-600 text-white rounded p-2">
                        Enviar a cocina
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-2 mt-3">
                    <button wire:click="checkout('cash')" class="bg-green-600 text-white rounded p-2">
                        Cobrar Efectivo
                    </button>
                    <button wire:click="checkout('card')" class="bg-blue-600 text-white rounded p-2">
                        Cobrar Tarjeta
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    window.addEventListener('open-new-tab', (e) => {
        if (e?.detail?.url) {
            window.open(e.detail.url, '_blank');
        }
    });
</script>
