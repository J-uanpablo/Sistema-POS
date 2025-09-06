<?php

namespace App\Http\Livewire;

use Livewire\Component;
use App\Models\{Category, Product, Order, OrderItem, Payment, RestaurantTable};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class Pos extends Component
{
    public $tableId = null;   // opcional si es para llevar
    public $serviceType = 'dine-in';
    public $categories = [];
    public $products = [];    // grilla de selección
    public $cart = [];        // [product_id => ['name','price_pesos','tax_percent','qty']]
    public $notes = '';
    public $orderId = null;   // pedido abierto/sent asociado a la mesa

    protected $rules = [
        'serviceType' => 'required|in:dine-in,takeaway,delivery',
    ];

    public function mount()
    {
        $this->tableId = request('table_id');
        if (!$this->tableId) {
            $this->serviceType = 'takeaway';
        }

        $this->categories = Category::where('is_active', true)
            ->orderBy('name')->get();

        // ⬅️ Traemos productos en PESOS
        $this->products = Product::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'price_pesos', 'tax_percent']);

        // Reanudar pedido abierto/enviado si existe para la mesa
        if ($this->tableId) {
            $open = Order::where('restaurant_table_id', $this->tableId)
                ->whereIn('status', ['open', 'sent'])
                ->latest('id')
                ->with('items')
                ->first();

            if ($open) {
                $this->orderId     = $open->id;
                $this->serviceType = $open->service_type;
                foreach ($open->items as $it) {
                    $this->cart[$it->product_id] = [
                        'name'         => $it->product_name,
                        'price_pesos'  => $it->unit_price_pesos, // ⬅️ pesos
                        'tax_percent'  => $it->tax_percent,
                        'qty'          => $it->qty,
                    ];
                }
                $this->notes = $open->notes ?? '';
            }
        }
    }

    public function addItem($productId)
    {
        $p = Product::select('id', 'name', 'price_pesos', 'tax_percent')->find($productId);
        if (!$p) return;

        if (!isset($this->cart[$productId])) {
            $this->cart[$productId] = [
                'name'         => $p->name,
                'price_pesos'  => (int) $p->price_pesos, // aseguramos entero
                'tax_percent'  => (int) $p->tax_percent,
                'qty'          => 1,
            ];
        } else {
            $this->cart[$productId]['qty']++;
        }

        // Si es mesa y no hay pedido, ocupar mesa + crear ORDER open (en pesos)
        if ($this->tableId && !$this->orderId) {
            DB::transaction(function () {
                if ($mesa = RestaurantTable::find($this->tableId)) {
                    $mesa->update(['status' => 'occupied']);
                }
                $o = Order::create([
                    'user_id'              => Auth::id(),
                    'restaurant_table_id'  => $this->tableId,
                    'service_type'         => 'dine-in',
                    'status'               => 'open',
                    'subtotal_pesos'       => 0,
                    'discount_pesos'       => 0,
                    'tax_pesos'            => 0,
                    'total_pesos'          => 0,
                    'notes'                => $this->notes,
                ]);
                $this->orderId = $o->id;
            });
        }
    }

    public function removeItem($productId)
    {
        unset($this->cart[$productId]);
    }
    public function increment($productId)
    {
        if (isset($this->cart[$productId])) $this->cart[$productId]['qty']++;
    }
    public function decrement($productId)
    {
        if (isset($this->cart[$productId]) && $this->cart[$productId]['qty'] > 1) {
            $this->cart[$productId]['qty']--;
        }
    }

    // ⬅️ Totales en PESOS
    public function getTotalsProperty()
    {
        $subtotal = 0;
        $tax      = 0;
        $discount = 0; // sin descuentos por ahora

        foreach ($this->cart as $row) {
            $line = (int)$row['price_pesos'] * (int)$row['qty'];
            $subtotal += $line;
            $tax += (int) round($line * ((int)$row['tax_percent'] / 100));
        }
        $total = $subtotal - $discount + $tax;
        return compact('subtotal', 'discount', 'tax', 'total');
    }

    private function persistItems(Order $order)
    {
        // Recreamos snapshot de ítems en PESOS
        $order->items()->delete();

        foreach ($this->cart as $pid => $row) {
            OrderItem::create([
                'order_id'           => $order->id,
                'product_id'         => $pid,
                'product_name'       => $row['name'],
                'unit_price_pesos'   => (int)$row['price_pesos'],                 // ⬅️ pesos
                'tax_percent'        => (int)$row['tax_percent'],
                'qty'                => (int)$row['qty'],
                'line_total_pesos'   => (int)$row['price_pesos'] * (int)$row['qty'], // ⬅️ pesos
            ]);
        }
    }

    public function sendToKitchen()
    {
        if (empty($this->cart)) {
            $this->addError('cart', 'Agrega productos al carrito.');
            return;
        }

        if (!$this->orderId) {
            $t = $this->totals;
            $order = Order::create([
                'user_id'              => Auth::id(),
                'restaurant_table_id'  => $this->tableId,
                'service_type'         => $this->tableId ? 'dine-in' : $this->serviceType,
                'status'               => 'sent',
                'subtotal_pesos'       => $t['subtotal'],
                'discount_pesos'       => $t['discount'],
                'tax_pesos'            => $t['tax'],
                'total_pesos'          => $t['total'],
                'notes'                => $this->notes,
            ]);
            $this->orderId = $order->id;
        } else {
            $order = Order::find($this->orderId);
            if (!$order) return;
            $t = $this->totals;
            $order->update([
                'status'         => 'sent',
                'subtotal_pesos' => $t['subtotal'],
                'discount_pesos' => $t['discount'],
                'tax_pesos'      => $t['tax'],
                'total_pesos'    => $t['total'],
                'notes'          => $this->notes,
            ]);
        }

        $this->persistItems(Order::find($this->orderId));
        return redirect()->route('orders.kitchen', $this->orderId);
    }

    public function checkout($method = 'cash')
    {
        $this->validate();
        if (empty($this->cart)) {
            $this->addError('cart', 'Agrega productos al carrito.');
            return;
        }

        $orderId = null;

        DB::transaction(function () use ($method, &$orderId) {
            if (!$this->orderId) {
                $t = $this->totals;
                $order = Order::create([
                    'user_id'              => Auth::id(),
                    'restaurant_table_id'  => $this->tableId,
                    'service_type'         => $this->tableId ? 'dine-in' : $this->serviceType,
                    'status'               => 'paid',
                    'subtotal_pesos'       => $t['subtotal'],
                    'discount_pesos'       => $t['discount'],
                    'tax_pesos'            => $t['tax'],
                    'total_pesos'          => $t['total'],
                    'notes'                => $this->notes,
                ]);
                $this->orderId = $order->id;
                $this->persistItems($order);
            } else {
                $order = Order::findOrFail($this->orderId);
                $t = $this->totals;
                $order->update([
                    'status'         => 'paid',
                    'subtotal_pesos' => $t['subtotal'],
                    'discount_pesos' => $t['discount'],
                    'tax_pesos'      => $t['tax'],
                    'total_pesos'    => $t['total'],
                    'notes'          => $this->notes,
                ]);
                $this->persistItems($order);
            }

            // Registrar pago en PESOS
            Payment::create([
                'order_id'     => $this->orderId,
                'method'       => in_array($method, ['cash', 'card', 'transfer', 'qr', 'other']) ? $method : 'cash',
                'amount_pesos' => $this->totals['total'], // ⬅️ pesos
                'received_at'  => now(),
            ]);

            // Liberar mesa al pagar
            if ($this->tableId) {
                if ($mesa = RestaurantTable::find($this->tableId)) {
                    $mesa->update(['status' => 'available']);
                }
            }

            $orderId = $this->orderId;
            $this->cart = [];
            $this->orderId = null;
            session()->flash('ok', 'Venta registrada.');
        });

        return redirect()->route('orders.receipt', $orderId);
    }

    public function render()
    {
        return view('livewire.pos');
    }
}
