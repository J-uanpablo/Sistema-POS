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
    public $tableName = null; // <-- NUEVA

    protected $rules = [
        'serviceType' => 'required|in:dine-in,takeaway,delivery',
    ];

    public function mount()
    {
        $this->tableId = request('table_id');

        if ($this->tableId) {
            $mesa = RestaurantTable::find($this->tableId);
            $this->tableName = $mesa?->name;     // <-- guarda el nombre
        } else {
            $this->serviceType = 'takeaway';
        }

        $this->categories = Category::where('is_active', true)->orderBy('name')->get();
        $this->products   = Product::where('is_active', true)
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
                        'name'        => $it->product_name,
                        'price_pesos' => (int)$it->unit_price_pesos, // PESOS
                        'tax_percent' => (int)$it->tax_percent,
                        'qty'         => (int)$it->qty,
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
                'name'        => $p->name,
                'price_pesos' => (int)$p->price_pesos, // PESOS
                'tax_percent' => (int)$p->tax_percent,
                'qty'         => 1,
            ];
        } else {
            $this->cart[$productId]['qty']++;
        }

        $this->persistDraft();
    }


    public function removeItem($productId)
    {
        unset($this->cart[$productId]);
        // Persistir borrador
        if ($this->orderId) {
            $this->persistDraft();
        }
    }

    public function increment($productId)
    {
        if (isset($this->cart[$productId])) {
            $this->cart[$productId]['qty']++;
            $this->persistDraft();
        }
    }

    public function decrement($productId)
    {
        if (isset($this->cart[$productId]) && $this->cart[$productId]['qty'] > 1) {
            $this->cart[$productId]['qty']--;
            $this->persistDraft();
        }
    }


    // ⬅️ Totales en PESOS
    public function getTotalsProperty()
    {
        $subtotal = 0; // PESOS
        $tax      = 0; // PESOS
        $discount = 0; // PESOS (a futuro)

        foreach ($this->cart as $row) {
            $line = (int)$row['price_pesos'] * (int)$row['qty']; // PESOS
            $subtotal += $line;
            $tax += (int) round($line * ((int)$row['tax_percent'] / 100)); // redondeo al peso
        }

        $total = $subtotal - $discount + $tax;
        return compact('subtotal', 'discount', 'tax', 'total'); // TODO en PESOS
    }



    private function persistItems(Order $order)
    {
        $order->items()->delete();

        foreach ($this->cart as $pid => $row) {
            $unit = (int)$row['price_pesos'];
            $qty  = (int)$row['qty'];

            OrderItem::create([
                'order_id'         => $order->id,
                'product_id'       => $pid,
                'product_name'     => $row['name'],
                'unit_price_pesos' => $unit,               // PESOS
                'tax_percent'      => (int)$row['tax_percent'],
                'qty'              => $qty,
                'line_total_pesos' => $unit * $qty,        // PESOS
            ]);
        }
    }



    public function updatedNotes()
    {
        if (!empty($this->cart)) {
            $this->persistDraft();
        }
    }

    // Crea una orden "open" si aún no existe (y marca la mesa ocupada)
    private function ensureDraftOrder(): Order
    {
        if (!$this->orderId) {
            DB::transaction(function () {
                if ($this->tableId) {
                    if ($mesa = RestaurantTable::find($this->tableId)) {
                        $mesa->update(['status' => 'occupied']);
                    }
                }
                $o = Order::create([
                    'user_id'             => Auth::id(),
                    'restaurant_table_id' => $this->tableId,
                    'service_type'        => $this->tableId ? 'dine-in' : $this->serviceType,
                    'status'              => 'open',
                    'subtotal_cents'      => 0,
                    'discount_cents'      => 0,
                    'tax_cents'           => 0,
                    'total_cents'         => 0,
                    'notes'               => $this->notes,
                ]);
                $this->orderId = $o->id;
            });
        }
        return Order::findOrFail($this->orderId);
    }

    // Persiste items + totales del carrito actual en la orden "open"
    private function persistDraft(): void
    {
        $order = $this->ensureDraftOrder();
        $this->persistItems($order);

        $t = $this->totals; // PESOS
        $order->update([
            'service_type'   => $this->tableId ? 'dine-in' : $this->serviceType,
            'status'         => $order->status === 'sent' ? 'sent' : 'open',
            'subtotal_pesos' => $t['subtotal'],
            'discount_pesos' => $t['discount'],
            'tax_pesos'      => $t['tax'],
            'total_pesos'    => $t['total'],
            'notes'          => $this->notes,
        ]);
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
                'user_id'             => Auth::id(),
                'restaurant_table_id' => $this->tableId,
                'service_type'        => $this->tableId ? 'dine-in' : $this->serviceType,
                'status'              => 'sent',
                'subtotal_pesos'      => $t['subtotal'],
                'discount_pesos'      => $t['discount'],
                'tax_pesos'           => $t['tax'],
                'total_pesos'         => $t['total'],
                'notes'               => $this->notes,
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

        // 👉 Abrir en nueva pestaña:
        $url = route('orders.kitchen', $this->orderId);
        $this->dispatchBrowserEvent('open-new-tab', ['url' => $url]);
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
                    'user_id'             => Auth::id(),
                    'restaurant_table_id' => $this->tableId,
                    'service_type'        => $this->tableId ? 'dine-in' : $this->serviceType,
                    'status'              => 'paid',
                    'subtotal_pesos'      => $t['subtotal'],
                    'discount_pesos'      => $t['discount'],
                    'tax_pesos'           => $t['tax'],
                    'total_pesos'         => $t['total'],
                    'notes'               => $this->notes,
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

            // Pago en PESOS
            $t = $this->totals;
            Payment::create([
                'order_id'     => $this->orderId,
                'method'       => in_array($method, ['cash', 'card', 'transfer', 'qr', 'other']) ? $method : 'cash',
                'amount_pesos' => $t['total'],
                'received_at'  => now(),
            ]);

            // Liberar mesa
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

        // 👉 Abrir el recibo en nueva pestaña:
        $url = route('orders.receipt', $orderId);
        $this->dispatchBrowserEvent('open-new-tab', ['url' => $url]);
    }


    public function render()
    {
        return view('livewire.pos');
    }
}
