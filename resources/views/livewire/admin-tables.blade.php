<div class="max-w-7xl mx-auto p-6 space-y-6">

    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Mesas</h1>
        @if (session()->has('ok'))
            <div class="px-3 py-1 rounded bg-green-100 text-green-700 text-sm">
                {{ session('ok') }}
            </div>
        @endif
    </div>

    {{-- Filtros --}}
    <div class="p-4 border rounded grid grid-cols-1 md:grid-cols-4 gap-3">
        <div class="md:col-span-2">
            <label class="block text-sm mb-1">Buscar (nombre o área)</label>
            <input type="text" wire:model.debounce.400ms="search" class="w-full border rounded p-2"
                placeholder="Buscar...">
        </div>
        <div>
            <label class="block text-sm mb-1">Estado</label>
            <select wire:model="statusFilter" class="w-full border rounded p-2">
                <option value="">Todos</option>
                <option value="available">Disponible</option>
                <option value="occupied">Ocupada</option>
                <option value="reserved">Reservada</option>
                <option value="cleaning">Limpieza</option>
            </select>
        </div>
    </div>

    {{-- Crear --}}
    <div class="p-4 border rounded space-y-3">
        <h2 class="font-semibold">Nueva mesa</h2>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <div>
                <label class="block text-sm mb-1">Nombre</label>
                <input type="text" wire:model="name" class="w-full border rounded p-2" placeholder="Mesa 5">
                @error('name')
                    <div class="text-sm text-red-600">{{ $message }}</div>
                @enderror
            </div>
            <div>
                <label class="block text-sm mb-1">Capacidad</label>
                <input type="number" wire:model="capacity" class="w-full border rounded p-2" min="1"
                    max="20">
                @error('capacity')
                    <div class="text-sm text-red-600">{{ $message }}</div>
                @enderror
            </div>
            <div>
                <label class="block text-sm mb-1">Área (opcional)</label>
                <input type="text" wire:model="area" class="w-full border rounded p-2" placeholder="Terraza / Salón">
                @error('area')
                    <div class="text-sm text-red-600">{{ $message }}</div>
                @enderror
            </div>
            <div>
                <label class="block text-sm mb-1">Estado</label>
                <select wire:model="status" class="w-full border rounded p-2">
                    <option value="available">Disponible</option>
                    <option value="occupied">Ocupada</option>
                    <option value="reserved">Reservada</option>
                    <option value="cleaning">Limpieza</option>
                </select>
                @error('status')
                    <div class="text-sm text-red-600">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <button wire:click="save" class="mt-2 bg-indigo-600 text-white rounded px-4 py-2">
            Guardar mesa
        </button>
    </div>

    {{-- Lista --}}
    <div class="overflow-x-auto border rounded">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-100">
                <tr>
                    <th class="text-left p-2 border">Nombre</th>
                    <th class="text-left p-2 border">Capacidad</th>
                    <th class="text-left p-2 border">Área</th>
                    <th class="text-left p-2 border">Estado</th>
                    <th class="text-center p-2 border">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $t)
                    <tr>
                        <td class="p-2 border">{{ $t->name }}</td>
                        <td class="p-2 border">{{ $t->capacity }}</td>
                        <td class="p-2 border">{{ $t->area ?? '-' }}</td>
                        <td class="p-2 border">
                            @php
                                $badgeClasses = [
                                    'available' => 'bg-green-100 text-green-700',
                                    'occupied' => 'bg-red-100 text-red-700',
                                    'reserved' => 'bg-yellow-100 text-yellow-700',
                                    'cleaning' => 'bg-gray-100 text-gray-700',
                                ];

                                $badgeText = [
                                    'available' => 'Disponible',
                                    'occupied' => 'Ocupada',
                                    'reserved' => 'Reservada',
                                    'cleaning' => 'Limpieza',
                                ];

                                $status = $t->status;
                            @endphp

                            <span
                                class="px-2 py-1 rounded text-xs {{ $badgeClasses[$status] ?? 'bg-gray-100 text-gray-700' }}">
                                {{ $badgeText[$status] ?? ucfirst($status) }}
                            </span>
                        </td>
                        <td class="p-2 border text-center space-x-2">
                            <button wire:click="edit({{ $t->id }})"
                                class="px-2 py-1 rounded bg-yellow-500 text-white text-xs">Editar</button>
                            <button wire:click="confirmDelete({{ $t->id }})"
                                class="px-2 py-1 rounded bg-red-600 text-white text-xs">Eliminar</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-4 text-center text-gray-500">Sin resultados</td>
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
                <h3 class="text-lg font-semibold">Editar mesa</h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm mb-1">Nombre</label>
                        <input type="text" wire:model="edit_name" class="w-full border rounded p-2">
                        @error('edit_name')
                            <div class="text-sm text-red-600">{{ $message }}</div>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm mb-1">Capacidad</label>
                        <input type="number" wire:model="edit_capacity" class="w-full border rounded p-2"
                            min="1" max="20">
                        @error('edit_capacity')
                            <div class="text-sm text-red-600">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm mb-1">Área</label>
                        <input type="text" wire:model="edit_area" class="w-full border rounded p-2">
                        @error('edit_area')
                            <div class="text-sm text-red-600">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm mb-1">Estado</label>
                        <select wire:model="edit_status" class="w-full border rounded p-2">
                            <option value="available">Disponible</option>
                            <option value="occupied">Ocupada</option>
                            <option value="reserved">Reservada</option>
                            <option value="cleaning">Limpieza</option>
                        </select>
                        @error('edit_status')
                            <div class="text-sm text-red-600">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button wire:click="cancelEdit" class="px-4 py-2 rounded border">Cancelar</button>
                    <button wire:click="update" class="px-4 py-2 rounded bg-indigo-600 text-white">Guardar</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Confirmar Eliminación --}}
    @if ($deleteId)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50">
            <div class="bg-white rounded shadow-lg w-full max-w-md p-5 space-y-3">
                <h3 class="text-lg font-semibold">Eliminar mesa</h3>
                <p>Esta acción no se puede deshacer. ¿Deseas continuar?</p>
                <div class="flex justify-end gap-2">
                    <button wire:click="$set('deleteId', null)" class="px-4 py-2 rounded border">Cancelar</button>
                    <button wire:click="delete" class="px-4 py-2 rounded bg-red-600 text-white">Eliminar</button>
                </div>
            </div>
        </div>
    @endif

</div>
