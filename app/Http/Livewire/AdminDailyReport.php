<?php

namespace App\Http\Livewire;

use Livewire\Component;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\RestaurantTable;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AdminDailyReport extends Component
{
    public $date;                 // YYYY-MM-DD
    public $serviceType = '';     // '', 'dine-in','takeaway','delivery'
    public $tableId = '';         // filtro mesa
    public $categoryId = '';      // filtro categoría
    public $userId = '';          // ⬅️ filtro mesero/cajero

    public $summary = [];
    public $byMethod = [];
    public $products = [];

    public $tables = [];
    public $categories = [];
    public $users = [];           // ⬅️ lista de meseros/cajeros

    protected $queryString = [
        'date' => ['except' => ''],
        'serviceType' => ['except' => ''],
        'tableId' => ['except' => ''],
        'categoryId' => ['except' => ''],
        'userId' => ['except' => ''],        // ⬅️ persistir en URL
    ];

    public function mount()
    {
        $this->date = $this->date ?: now('America/Bogota')->toDateString();
        $this->tables = RestaurantTable::orderBy('name')->get(['id', 'name']);
        $this->categories = Category::orderBy('name')->get(['id', 'name']);

        // Trae usuarios operativos (meseros y cajeros); si quieres incluir admins, añade sus roles
        $this->users = User::role(['mesero', 'cajero', 'admin', 'super-admin'])
            ->orderBy('name')
            ->get(['id', 'name']);

        $this->loadData();
    }

    public function updatedDate()
    {
        $this->loadData();
    }
    public function updatedServiceType()
    {
        $this->loadData();
    }
    public function updatedTableId()
    {
        $this->loadData();
    }
    public function updatedCategoryId()
    {
        $this->loadData();
    }
    public function updatedUserId()
    {
        $this->loadData();
    }

    private function loadData()
    {
        // Día en Bogotá → convertir a UTC para comparar contra created_at (UTC)
        $startBog = now('America/Bogota')->parse($this->date)->startOfDay();
        $endBog   = now('America/Bogota')->parse($this->date)->endOfDay();
        $start = $startBog->clone()->timezone('UTC');
        $end   = $endBog->clone()->timezone('UTC');

        // Filtro base de órdenes pagadas del día
        $ordersQ = Order::query()
            ->where('status', 'paid')
            ->whereBetween('created_at', [$start, $end]);

        if ($this->serviceType !== '') {
            $ordersQ->where('service_type', $this->serviceType);
        }
        if ($this->tableId !== '') {
            $ordersQ->where('restaurant_table_id', (int)$this->tableId);
        }
        if ($this->userId !== '') {                 // ⬅️ filtro por mesero/cajero
            $ordersQ->where('user_id', (int)$this->userId);
        }

        $orderIds = (clone $ordersQ)->pluck('id');

        // Resumen general (solo de esas órdenes)
        $this->summary = [
            'orders_count'   => $orderIds->count(),
            'subtotal_pesos' => (clone $ordersQ)->sum('subtotal_pesos'),
            'discount_pesos' => (clone $ordersQ)->sum('discount_pesos'),
            'tax_pesos'      => (clone $ordersQ)->sum('tax_pesos'),
            'total_pesos'    => (clone $ordersQ)->sum('total_pesos'),
        ];

        // Ventas por método de pago, restringidas a esas órdenes
        $this->byMethod = Payment::query()
            ->select('method', DB::raw('SUM(amount_pesos) as total'))
            ->whereIn('order_id', $orderIds)
            ->groupBy('method')
            ->get()
            ->map(fn($r) => ['method' => $r->method, 'total' => (int)$r->total])
            ->toArray();

        // Productos vendidos (filtro por categoría opcional)
        $itemsQ = OrderItem::query()
            ->select(
                'product_id',
                'product_name',
                DB::raw('SUM(qty) as qty'),
                DB::raw('SUM(line_total_pesos) as total_pesos')
            )
            ->whereIn('order_id', $orderIds);

        if ($this->categoryId !== '') {
            $itemsQ->whereIn('product_id', function ($sub) {
                $sub->from('products')
                    ->select('id')
                    ->where('category_id', (int)$this->categoryId);
            });
        }

        $this->products = $itemsQ
            ->groupBy('product_id', 'product_name')
            ->orderByDesc(DB::raw('SUM(line_total_pesos)'))
            ->get()
            ->toArray();
    }

    public function render()
    {
        return view('livewire.admin-daily-report');
    }
}
