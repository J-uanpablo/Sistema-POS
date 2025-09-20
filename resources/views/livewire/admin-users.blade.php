<div class="max-w-7xl mx-auto p-6 space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Usuarios</h1>
        @if (session()->has('ok'))
            <div class="px-3 py-1 rounded bg-green-100 text-green-700 text-sm">
                {{ session('ok') }}
            </div>
        @endif
    </div>

    {{-- Filtros --}}
    <div class="p-4 border rounded grid grid-cols-1 md:grid-cols-4 gap-3">
        <div class="md:col-span-2">
            <label class="block text-sm mb-1">Buscar (nombre o email)</label>
            <input type="text" wire:model.debounce.400ms="search" class="w-full border rounded p-2"
                placeholder="Buscar...">
        </div>
        <div>
            <label class="block text-sm mb-1">Rol</label>
            <select wire:model="roleFilter" class="w-full border rounded p-2">
                <option value="">Todos</option>
                @foreach ($roles as $r)
                    <option value="{{ $r }}">{{ ucfirst($r) }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Crear --}}
    <div class="p-4 border rounded space-y-3">
        <h2 class="font-semibold">Nuevo usuario</h2>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div>
                <label class="block text-sm mb-1">Nombre</label>
                <input type="text" wire:model="name" class="w-full border rounded p-2" placeholder="Nombre completo">
                @error('name')
                    <div class="text-sm text-red-600">{{ $message }}</div>
                @enderror
            </div>
            <div>
                <label class="block text-sm mb-1">Email</label>
                <input type="email" wire:model="email" class="w-full border rounded p-2"
                    placeholder="correo@dominio.com">
                @error('email')
                    <div class="text-sm text-red-600">{{ $message }}</div>
                @enderror
            </div>
            <div>
                <label class="block text-sm mb-1">Rol</label>
                <select wire:model="role" class="w-full border rounded p-2">
                    <option value="">-- Selecciona --</option>
                    @foreach ($roles as $r)
                        <option value="{{ $r }}">{{ ucfirst($r) }}</option>
                    @endforeach
                </select>
                @error('role')
                    <div class="text-sm text-red-600">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label class="block text-sm mb-1">Contraseña</label>
                <input type="password" wire:model="password" class="w-full border rounded p-2">
                @error('password')
                    <div class="text-sm text-red-600">{{ $message }}</div>
                @enderror
            </div>
            <div>
                <label class="block text-sm mb-1">Confirmar contraseña</label>
                <input type="password" wire:model="password_confirmation" class="w-full border rounded p-2">
            </div>
        </div>

        <button wire:click="save" class="mt-2 bg-indigo-600 text-white rounded px-4 py-2">
            Crear usuario
        </button>
    </div>

    {{-- Lista --}}
    <div class="overflow-x-auto border rounded">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-100">
                <tr>
                    <th class="text-left p-2 border">Nombre</th>
                    <th class="text-left p-2 border">Email</th>
                    <th class="text-left p-2 border">Rol</th>
                    <th class="text-center p-2 border">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $u)
                    <tr>
                        <td class="p-2 border">{{ $u->name }}</td>
                        <td class="p-2 border">{{ $u->email }}</td>
                        <td class="p-2 border">
                            {{ $u->roles->pluck('name')->implode(', ') ?: '-' }}
                        </td>
                        <td class="p-2 border text-center space-x-2">
                            <button wire:click="edit({{ $u->id }})"
                                class="px-2 py-1 rounded bg-yellow-500 text-white text-xs">Editar</button>
                            <button wire:click="confirmDelete({{ $u->id }})"
                                class="px-2 py-1 rounded bg-red-600 text-white text-xs">Eliminar</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="p-4 text-center text-gray-500">Sin usuarios</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-3">
            {{ $rows->links() }}
        </div>
    </div>

    {{-- Modal Editar --}}
    @if ($editId)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50">
            <div class="bg-white rounded shadow-lg w-full max-w-xl p-5 space-y-3">
                <h3 class="text-lg font-semibold">Editar usuario</h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm mb-1">Nombre</label>
                        <input type="text" wire:model="edit_name" class="w-full border rounded p-2">
                        @error('edit_name')
                            <div class="text-sm text-red-600">{{ $message }}</div>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm mb-1">Email</label>
                        <input type="email" wire:model="edit_email" class="w-full border rounded p-2">
                        @error('edit_email')
                            <div class="text-sm text-red-600">{{ $message }}</div>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm mb-1">Rol</label>
                        <select wire:model="edit_role" class="w-full border rounded p-2">
                            @foreach ($roles as $r)
                                <option value="{{ $r }}">{{ ucfirst($r) }}</option>
                            @endforeach
                        </select>
                        @error('edit_role')
                            <div class="text-sm text-red-600">{{ $message }}</div>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm mb-1">Nueva contraseña (opcional)</label>
                        <input type="password" wire:model="edit_password" class="w-full border rounded p-2">
                        @error('edit_password')
                            <div class="text-sm text-red-600">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm mb-1">Confirmar nueva contraseña</label>
                        <input type="password" wire:model="edit_password_confirmation"
                            class="w-full border rounded p-2">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button wire:click="cancelEdit" class="px-4 py-2 rounded border">Cancelar</button>
                    <button wire:click="update" class="px-4 py-2 rounded bg-indigo-600 text-white">Guardar</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Eliminar --}}
    @if ($deleteId)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50">
            <div class="bg-white rounded shadow-lg w-full max-w-md p-5 space-y-3">
                <h3 class="text-lg font-semibold">Eliminar usuario</h3>
                <p>¿Seguro que deseas eliminar este usuario? Esta acción no se puede deshacer.</p>
                <div class="flex justify-end gap-2">
                    <button wire:click="$set('deleteId', null)" class="px-4 py-2 rounded border">Cancelar</button>
                    <button wire:click="delete" class="px-4 py-2 rounded bg-red-600 text-white">Eliminar</button>
                </div>
            </div>
        </div>
    @endif
</div>
