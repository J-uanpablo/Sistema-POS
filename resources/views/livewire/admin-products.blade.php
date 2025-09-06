<div class="max-w-7xl mx-auto p-6 space-y-6">

    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Productos</h1>
        @if (session()->has('ok'))
            <div class="px-3 py-1 rounded bg-green-100 text-green-700 text-sm">
                {{ session('ok') }}
            </div>
        @endif
    </div>

    {{-- Filtros --}}
    <div class="p-4 border rounded grid grid-cols-1 md:grid-cols-4 gap-3">
        <div class="md:col-span-2">
            <label class="block text-sm mb-1">Buscar (nombre o SKU)</label>
            <input type="text" wire:model.debounce.400ms="search" class="w-full border rounded p-2"
                placeholder="Buscar...">
        </div>

        <div>
            <label class="block text-sm mb-1">Categoría</label>
            <select wire:model="categoryFilter" class="w-full border rounded p-2">
                <option value="">Todas</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm mb-1">Estado</label>
            <select wire:model="activeFilter" class="w-full border rounded p-2">
                <option value="">Todos</option>
                <option value="1">Activos</option>
                <option value="0">Inactivos</option>
            </select>
        </div>
    </div>

    {{-- Form CREAR --}}
    <div class="p-4 border rounded space-y-3">
        <h2 class="font-semibold">Nuevo producto</h2>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div>
                <label class="block text-sm mb-1">Categoría</label>
                <select wire:model="category_id" class="w-full border rounded p-2">
                    <option value="">-- Selecciona --</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
                @error('category_id')
                    <div class="text-sm text-red-600">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label class="block text-sm mb-1">Nombre</label>
                <input type="text" wire:model="name" class="w-full border rounded p-2"
                    placeholder="Hamburguesa Clásica">
                @error('name')
                    <div class="text-sm text-red-600">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label class="block text-sm mb-1">SKU (opcional)</label>
                <input type="text" wire:model="sku" class="w-full border rounded p-2" placeholder="HAMB-001">
                @error('sku')
                    <div class="text-sm text-red-600">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label class="block text-sm mb-1">Precio (COP, pesos)</label>
                <input type="number" wire:model="price_pesos" class="w-full border rounded p-2" placeholder="20000"
                    min="0" step="1">
                <div class="text-xs text-gray-500 mt-1">Ej: 20000 = $20.000</div>
                @error('price_pesos')
                    <div class="text-sm text-red-600">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label class="block text-sm mb-1">% Impuesto</label>
                <input type="number" wire:model="tax_percent" class="w-full border rounded p-2" min="0"
                    max="99" step="1">
                @error('tax_percent')
                    <div class="text-sm text-red-600">{{ $message }}</div>
                @enderror
            </div>

            <div class="flex items-center gap-2">
                <input id="is_active" type="checkbox" wire:model="is_active" class="border rounded">
                <label for="is_active">Activo</label>
                @error('is_active')
                    <div class="text-sm text-red-600">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <button wire:click="save" class="mt-2 bg-indigo-600 text-white rounded px-4 py-2">
            Guardar producto
        </button>
    </div>

    {{-- Tabla LISTA --}}
    <div class="overflow-x-auto border rounded">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-100">
                <tr>
                    <th class="text-left p-2 border">Categoría</th>
                    <th class="text-left p-2 border">Nombre</th>
                    <th class="text-left p-2 border">SKU</th>
                    <th class="text-right p-2 border">Precio</th>
                    <th class="text-center p-2 border">Impuesto</th>
                    <th class="text-center p-2 border">Activo</th>
                    <th class="text-center p-2 border">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $p)
                    <tr>
                        <td class="p-2 border">{{ $p->category->name ?? '-' }}</td>
                        <td class="p-2 border">{{ $p->name }}</td>
                        <td class="p-2 border">{{ $p->sku ?? '-' }}</td>
                        {{-- ⬇️ Mostrar en PESOS, sin /100 --}}
                        <td class="p-2 border text-right">
                            ${{ number_format((int) $p->price_pesos, 0, ',', '.') }}
                        </td>
                        <td class="p-2 border text-center">{{ (int) $p->tax_percent }}%</td>
                        <td class="p-2 border text-center">
                            <button wire:click="toggleActive({{ $p->id }})"
                                class="px-2 py-1 rounded text-xs
                                {{ $p->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-700' }}">
                                {{ $p->is_active ? 'Activo' : 'Inactivo' }}
                            </button>
                        </td>
                        <td class="p-2 border text-center space-x-2">
                            <button wire:click="edit({{ $p->id }})"
                                class="px-2 py-1 rounded bg-yellow-500 text-white text-xs">Editar</button>
                            <button wire:click="confirmDelete({{ $p->id }})"
                                class="px-2 py-1 rounded bg-red-600 text-white text-xs">Eliminar</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="p-4 text-center text-gray-500">Sin resultados</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="p-3">
            {{ $rows->links() }}
        </div>
    </div>

    {{-- Modal EDITAR --}}
    @if ($editId)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50">
            <div class="bg-white rounded shadow-lg w-full max-w-xl p-5 space-y-3">
                <h3 class="text-lg font-semibold">Editar producto</h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm mb-1">Categoría</label>
                        <select wire:model="edit_category_id" class="w-full border rounded p-2">
                            @foreach ($categories as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                        @error('edit_category_id')
                            <div class="text-sm text-red-600">{{ $message }}</div>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm mb-1">Nombre</label>
                        <input type="text" wire:model="edit_name" class="w-full border rounded p-2">
                        @error('edit_name')
                            <div class="text-sm text-red-600">{{ $message }}</div>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm mb-1">SKU</label>
                        <input type="text" wire:model="edit_sku" class="w-full border rounded p-2">
                        @error('edit_sku')
                            <div class="text-sm text-red-600">{{ $message }}</div>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm mb-1">Precio (COP, pesos)</label>
                        <input type="number" wire:model="edit_price_pesos" class="w-full border rounded p-2"
                            min="0" step="1">
                        @error('edit_price_pesos')
                            <div class="text-sm text-red-600">{{ $message }}</div>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm mb-1">% Impuesto</label>
                        <input type="number" wire:model="edit_tax_percent" class="w-full border rounded p-2"
                            min="0" max="99" step="1">
                        @error('edit_tax_percent')
                            <div class="text-sm text-red-600">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="flex items-center gap-2">
                        <input id="edit_is_active" type="checkbox" wire:model="edit_is_active"
                            class="border rounded">
                        <label for="edit_is_active">Activo</label>
                        @error('edit_is_active')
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

    {{-- Modal CONFIRMAR ELIMINACIÓN --}}
    @if ($deleteId)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50">
            <div class="bg-white rounded shadow-lg w-full max-w-md p-5 space-y-3">
                <h3 class="text-lg font-semibold">Eliminar producto</h3>
                <p>Esta acción no se puede deshacer. ¿Deseas continuar?</p>
                <div class="flex justify-end gap-2">
                    <button wire:click="$set('deleteId', null)" class="px-4 py-2 rounded border">Cancelar</button>
                    <button wire:click="delete" class="px-4 py-2 rounded bg-red-600 text-white">Eliminar</button>
                </div>
            </div>
        </div>
    @endif

</div>
