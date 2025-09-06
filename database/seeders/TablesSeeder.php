<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\RestaurantTable;


class TablesSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['name' => 'Mesa 1', 'capacity' => 2, 'status' => 'available'],
            ['name' => 'Mesa 2', 'capacity' => 4, 'status' => 'available'],
            ['name' => 'Mesa 3', 'capacity' => 4, 'status' => 'available'],
            ['name' => 'Mesa 4', 'capacity' => 2, 'status' => 'available'],
        ];
        foreach ($data as $t) RestaurantTable::firstOrCreate(['name' => $t['name']], $t);
    }
}
