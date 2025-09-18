<?php

namespace App\Http\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\RestaurantTable;
use Illuminate\Validation\Rule;

class AdminTables extends Component
{
    use WithPagination;

    // Filtros
    public $search = '';
    public $statusFilter = ''; // available|occupied|reserved|cleaning

    // Crear
    public $name = '';
    public $capacity = 2;
    public $area = '';
    public $status = 'available';

    // Editar
    public $editId = null;
    public $edit_name = '';
    public $edit_capacity = 2;
    public $edit_area = '';
    public $edit_status = 'available';

    // Borrar
    public $deleteId = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'statusFilter' => ['except' => ''],
        'page' => ['except' => 1],
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }
    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    protected function rulesCreate()
    {
        return [
            'name'     => ['required', 'string', 'min:2', 'max:60', Rule::unique('restaurant_tables', 'name')],
            'capacity' => ['required', 'integer', 'min:1', 'max:20'],
            'area'     => ['nullable', 'string', 'max:60'],
            'status'   => ['required', 'in:available,occupied,reserved,cleaning'],
        ];
    }

    protected function rulesEdit()
    {
        return [
            'edit_name'     => ['required', 'string', 'min:2', 'max:60', Rule::unique('restaurant_tables', 'name')->ignore($this->editId)],
            'edit_capacity' => ['required', 'integer', 'min:1', 'max:20'],
            'edit_area'     => ['nullable', 'string', 'max:60'],
            'edit_status'   => ['required', 'in:available,occupied,reserved,cleaning'],
        ];
    }

    public function save()
    {
        $this->validate($this->rulesCreate());

        RestaurantTable::create([
            'name'     => trim($this->name),
            'capacity' => (int)$this->capacity,
            'area'     => $this->area ? trim($this->area) : null,
            'status'   => $this->status,
        ]);

        $this->resetCreateForm();
        session()->flash('ok', 'Mesa creada.');
        $this->resetPage();
    }

    private function resetCreateForm()
    {
        $this->name = '';
        $this->capacity = 2;
        $this->area = '';
        $this->status = 'available';
    }

    public function edit($id)
    {
        $t = RestaurantTable::findOrFail($id);
        $this->editId = $t->id;
        $this->edit_name = $t->name;
        $this->edit_capacity = $t->capacity;
        $this->edit_area = $t->area;
        $this->edit_status = $t->status;
    }

    public function update()
    {
        $this->validate($this->rulesEdit());
        $t = RestaurantTable::findOrFail($this->editId);

        // Regla de negocio simple: no permitir pasar a "available" si estaba "occupied" y hay pedidos abiertos en otra fase.
        // En este MVP no tenemos esa verificación completa; queda como comentario para una iteración futura.

        $t->update([
            'name'     => trim($this->edit_name),
            'capacity' => (int)$this->edit_capacity,
            'area'     => $this->edit_area ? trim($this->edit_area) : null,
            'status'   => $this->edit_status,
        ]);

        $this->cancelEdit();
        session()->flash('ok', 'Mesa actualizada.');
    }

    public function cancelEdit()
    {
        $this->editId = null;
        $this->edit_name = '';
        $this->edit_capacity = 2;
        $this->edit_area = '';
        $this->edit_status = 'available';
    }

    public function confirmDelete($id)
    {
        $this->deleteId = $id;
    }

    public function delete()
    {
        $t = RestaurantTable::findOrFail($this->deleteId);

        // Regla de negocio: evita eliminar si está ocupada
        if ($t->status === 'occupied') {
            $this->deleteId = null;
            session()->flash('ok', 'No puedes eliminar una mesa ocupada.');
            return;
        }

        // La FK en orders es nullable con nullOnDelete, así que se puede eliminar sin romper ventas históricas
        $t->delete();
        $this->deleteId = null;
        session()->flash('ok', 'Mesa eliminada.');
        $this->resetPage();
    }

    public function getRowsProperty()
    {
        $q = RestaurantTable::query();
        if ($this->search !== '') {
            $term = '%' . str_replace(' ', '%', $this->search) . '%';
            $q->where(function ($qq) use ($term) {
                $qq->where('name', 'like', $term)
                    ->orWhere('area', 'like', $term);
            });
        }
        if ($this->statusFilter !== '') {
            $q->where('status', $this->statusFilter);
        }
        return $q->orderBy('name')->paginate(10);
    }

    public function render()
    {
        return view('livewire.admin-tables', [
            'rows' => $this->rows,
        ]);
    }
}
