<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(CategoriaSeeder::class);
        $this->call(AdministradoraImovelRegraSeeder::class);
        $this->call(AdministradoraVeiculoRegraSeeder::class);

        User::factory()->create([
            'name' => 'Admin Cotapro',
            'email' => 'admin@cotaprohubcontempladas.com',
            'role' => 'admin',
        ]);
    }
}
