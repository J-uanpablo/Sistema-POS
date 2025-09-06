<?php

namespace App\Http\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Validation\Rule;
use Illuminate\Database\QueryException;
use App\Models\OrderItem;

class AdminProducts extends Component
{
    use WithPagination;

    public $categories = [];

    // Filtros
    public $search = '';
    public $categoryFilter = '';
    public $activeFilter = '';

    // Form creación (en PESOS)
    public $category_id;
    public $name;
    public $sku;
    public $price_pesos;
    public $tax_percent = 0;
    public $is_active = true;

    // Edición (en PESOS)
    public $editId = null;
    public $edit_category_id;
    public $edit_name;
    public $edit_sku;
    public $edit_price_pesos;
    public $edit_tax_percent = 0;
    public $edit_is_active = true;

    // Borrado
    public $deleteId = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'categoryFilter' => ['except' => ''],
        'activeFilter' => ['except' => ''],
        'page' => ['except' => 1],
    ];

    protected function rulesCreate()
    {
        return [
            'category_id'  => ['required', 'exists:categories,id'],
            'name'         => ['required', 'string', 'min:2', 'max:120'],
            'sku'          => ['nullable', 'string', 'max:60', 'unique:products,sku'],
            'price_pesos'  => ['required', 'integer', 'min:0'], // PESOS
            'tax_percent'  => ['required', 'integer', 'min:0', 'max:99'],
            'is_active'    => ['boolean'],
        ];
    }

    protected function rulesEdit()
    {
        return [
            'edit_category_id'  => ['required', 'exists:categories,id'],
            'edit_name'         => ['required', 'string', 'min:2', 'max:120'],
            'edit_sku'          => ['nullable', 'string', 'max:60', Rule::unique('products', 'sku')->ignore($this->editId)],
            'edit_price_pesos'  => ['required', 'integer', 'min:0'], // PESOS
            'edit_tax_percent'  => ['required', 'integer', 'min:0', 'max:99'],
            'edit_is_active'    => ['boolean'],
        ];
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }
    public function updatingCategoryFilter()
    {
        $this->resetPage();
    }
    public function updatingActiveFilter()
    {
        $this->resetPage();
    }

    public function mount()
    {
        $this->categories = Category::orderBy('name')->get();
    }

    public function save()
    {
        $this->validate($this->rulesCreate());

        Product::create([
            'category_id'  => $this->category_id,
            'name'         => $this->name,
            'sku'          => $this->sku ?: null,
            'price_pesos'  => $this->price_pesos, // <-- directo en PESOS
            'tax_percent'  => $this->tax_percent,
            'is_active'    => (bool)$this->is_active,
        ]);

        $this->resetCreateForm();
        session()->flash('ok', 'Producto creado.');
        $this->resetPage();
    }

    private function resetCreateForm()
    {
        $this->category_id = '';
        $this->name = '';
        $this->sku = '';
        $this->price_pesos = ''; // limpiar PESOS
        $this->tax_percent = 0;
        $this->is_active = true;
    }

    public function edit($id)
    {
        $p = Product::findOrFail($id);
        $this->editId = $p->id;
        $this->edit_category_id = $p->category_id;
        $this->edit_name = $p->name;
        $this->edit_sku = $p->sku;
        $this->edit_price_pesos = (int) $p->price_pesos; // cargar PESOS
        $this->edit_tax_percent = $p->tax_percent;
        $this->edit_is_active = (bool)$p->is_active;
    }

    public function update()
    {
        $this->validate($this->rulesEdit());

        $p = Product::findOrFail($this->editId);
        $p->update([
            'category_id'  => $this->edit_category_id,
            'name'         => $this->edit_name,
            'sku'          => $this->edit_sku ?: null,
            'price_pesos'  => $this->edit_price_pesos, // guardar PESOS
            'tax_percent'  => $this->edit_tax_percent,
            'is_active'    => (bool)$this->edit_is_active,
        ]);

        $this->cancelEdit();
        session()->flash('ok', 'Producto actualizado.');
    }

    public function cancelEdit()
    {
        $this->editId = null;
        $this->edit_category_id = '';
        $this->edit_name = '';
        $this->edit_sku = '';
        $this->edit_price_pesos = ''; // limpiar PESOS
        $this->edit_tax_percent = 0;
        $this->edit_is_active = true;
    }

    public function confirmDelete($id)
    {
        $this->deleteId = $id;
    }

    public function delete()
    {
        try {
            $p = Product::findOrFail($this->deleteId);

            // ¿El producto fue usado en alguna orden?
            $inUse = OrderItem::where('product_id', $p->id)->exists();

            if ($inUse) {
                // Si ya tiene ventas, no lo borres: desactívalo
                $p->update(['is_active' => false]);
                session()->flash('ok', 'El producto ya tiene ventas; se desactivó en lugar de eliminar.');
            } else {
                // Si no está en uso, puedes borrarlo
                $p->delete();
                session()->flash('ok', 'Producto eliminado.');
            }

            $this->deleteId = null;
            $this->resetPage();
        } catch (QueryException $e) {
            // Por si la FK igual bloquea (seguridad extra)
            $this->deleteId = null;
            session()->flash('ok', 'No se pudo eliminar por uso en ventas. El producto se desactivó.');
            try {
                if (isset($p)) {
                    $p->update(['is_active' => false]);
                }
            } catch (\Throwable $t) {
                // silencioso
            }
        } catch (\Throwable $e) {
            $this->deleteId = null;
            session()->flash('ok', 'No se pudo eliminar: ' . $e->getMessage());
        }
    }

    public function toggleActive($id)
    {
        $p = Product::findOrFail($id);
        $p->update(['is_active' => !$p->is_active]);
        session()->flash('ok', 'Estado actualizado.');
    }

    public function getProductsProperty()
    {
        $q = Product::with('category');

        if ($this->search !== '') {
            $term = '%' . str_replace(' ', '%', $this->search) . '%';
            $q->where(function ($qq) use ($term) {
                $qq->where('name', 'like', $term)
                    ->orWhere('sku', 'like', $term);
            });
        }

        if ($this->categoryFilter !== '') {
            $q->where('category_id', $this->categoryFilter);
        }

        if ($this->activeFilter !== '') {
            // '1' activos, '0' inactivos
            $q->where('is_active', (int)$this->activeFilter);
        }

        return $q->orderBy('name')->paginate(10);
    }

    public function render()
    {
        return view('livewire.admin-products', [
            'rows' => $this->products, // computed property
        ]);
    }
}
