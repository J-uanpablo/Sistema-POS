<div class="max-w-6xl mx-auto p-6">
    <h1 class="text-2xl font-bold mb-4">Mapa de Mesas</h1>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        @foreach ($tables as $t)
            <div @class([
                'p-4 rounded shadow cursor-pointer',
                'bg-green-100' => $t->status === 'available',
                'bg-yellow-100' => $t->status === 'reserved',
                'bg-red-100' => $t->status === 'occupied',
                'bg-gray-100' => $t->status === 'cleaning',
            ]) wire:click="openPos({{ $t->id }})">
                <div class="text-lg font-semibold">{{ $t->name }}</div>
                <div class="text-sm">Capacidad: {{ $t->capacity }}</div>
                <div class="text-xs mt-1">
                    Estado:
                    @php
                        $label =
                            [
                                'available' => 'Disponible',
                                'reserved' => 'Reservada',
                                'occupied' => 'Ocupada',
                                'cleaning' => 'Limpieza',
                            ][$t->status] ?? ucfirst($t->status);
                    @endphp
                    {{ $label }}
                </div>
            </div>
        @endforeach
    </div>
</div>
