<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Spatie\Permission\Models\Role;


class RolesAndAdminSeeder extends Seeder
{
    public function run(): void
    {
        // Roles base
        $roles = ['super-admin', 'admin', 'cajero', 'cocina', 'mesero'];
        foreach ($roles as $r) Role::firstOrCreate(['name' => $r]);


        // Usuario admin demo
        $user = User::firstOrCreate(
            ['email' => 'admin@nefrouros.net'],
            ['name' => 'Super Admin', 'password' => bcrypt('Admin1234!')] // Cambiar luego
        );
        $user->assignRole('super-admin');
    }
}
