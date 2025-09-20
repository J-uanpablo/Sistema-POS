<?php

namespace App\Http\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminUsers extends Component
{
    use WithPagination;

    // Datos para filtros y catálogos
    public $search = '';
    public $roleFilter = '';
    public $roles = [];

    // Crear
    public $name;
    public $email;
    public $password;
    public $password_confirmation;
    public $role = ''; // nombre del rol (mesero, cajero, admin, super-admin)

    // Editar
    public $editId = null;
    public $edit_name;
    public $edit_email;
    public $edit_password = '';
    public $edit_password_confirmation = '';
    public $edit_role = '';

    // Eliminar
    public $deleteId = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'roleFilter' => ['except' => ''],
        'page' => ['except' => 1],
    ];

    public function mount()
    {
        // Carga los roles disponibles
        $this->roles = Role::orderBy('name')->pluck('name')->toArray();
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }
    public function updatingRoleFilter()
    {
        $this->resetPage();
    }

    // -------- Validaciones --------
    protected function rulesCreate()
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:180', 'unique:users,email'],
            'password' => ['required', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in($this->roles)],
        ];
    }

    protected function rulesEdit()
    {
        return [
            'edit_name' => ['required', 'string', 'min:2', 'max:120'],
            'edit_email' => ['required', 'email', 'max:180', Rule::unique('users', 'email')->ignore($this->editId)],
            'edit_role' => ['required', Rule::in($this->roles)],
            // password es opcional al editar
            'edit_password' => ['nullable', 'min:8', 'same:edit_password_confirmation'],
        ];
    }

    // -------- Crear --------
    public function save()
    {
        $this->validate($this->rulesCreate());

        $u = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => Hash::make($this->password),
        ]);
        $u->syncRoles([$this->role]);

        $this->resetCreateForm();
        session()->flash('ok', 'Usuario creado.');
        $this->resetPage();
    }

    private function resetCreateForm()
    {
        $this->name = '';
        $this->email = '';
        $this->password = '';
        $this->password_confirmation = '';
        $this->role = '';
    }

    // -------- Editar --------
    public function edit($id)
    {
        $u = User::findOrFail($id);
        $this->editId = $u->id;
        $this->edit_name = $u->name;
        $this->edit_email = $u->email;
        $this->edit_role = $u->roles()->pluck('name')->first() ?: '';
        $this->edit_password = '';
        $this->edit_password_confirmation = '';
    }

    public function update()
    {
        $this->validate($this->rulesEdit());

        $u = User::findOrFail($this->editId);
        $data = [
            'name' => $this->edit_name,
            'email' => $this->edit_email,
        ];
        if ($this->edit_password) {
            $data['password'] = Hash::make($this->edit_password);
        }
        $u->update($data);
        $u->syncRoles([$this->edit_role]);

        $this->cancelEdit();
        session()->flash('ok', 'Usuario actualizado.');
    }

    public function cancelEdit()
    {
        $this->editId = null;
        $this->edit_name = '';
        $this->edit_email = '';
        $this->edit_role = '';
        $this->edit_password = '';
        $this->edit_password_confirmation = '';
    }

    // -------- Eliminar --------
    public function confirmDelete($id)
    {
        $this->deleteId = $id;
    }

    public function delete()
    {
        if ((int)$this->deleteId === auth()->id()) {
            $this->deleteId = null;
            session()->flash('ok', 'No puedes eliminar tu propio usuario.');
            return;
        }
        $u = User::findOrFail($this->deleteId);
        $u->delete();
        $this->deleteId = null;
        session()->flash('ok', 'Usuario eliminado.');
        $this->resetPage();
    }

    // -------- Query principal --------
    public function getUsersProperty()
    {
        $q = User::query()->with('roles');

        if ($this->search !== '') {
            $term = '%' . str_replace(' ', '%', $this->search) . '%';
            $q->where(function ($qq) use ($term) {
                $qq->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term);
            });
        }

        if ($this->roleFilter !== '') {
            $q->whereHas('roles', function ($rq) {
                $rq->where('name', $this->roleFilter);
            });
        }

        return $q->orderBy('name')->paginate(10);
    }

    public function render()
    {
        return view('livewire.admin-users', [
            'rows' => $this->users, // computed property
        ]);
    }
}
