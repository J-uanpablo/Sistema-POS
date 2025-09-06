<?php

namespace App\Http\Livewire;

use Livewire\Component;
use App\Models\RestaurantTable;


class TablesMap extends Component
{
    public $tables = [];


    public function mount()
    {
        $this->tables = RestaurantTable::orderBy('name')->get();
    }


    public function openPos($tableId)
    {
        return redirect()->route('pos', ['table_id' => $tableId]);
    }


    public function render()
    {
        return view('livewire.tables-map');
    }
}
