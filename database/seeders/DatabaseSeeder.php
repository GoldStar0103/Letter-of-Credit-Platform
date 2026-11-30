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

        // updateOrCreate (não factory()->create) para poder rodar o seeder
        // de novo em produção sem quebrar por e-mail duplicado. A senha vem
        // de ADMIN_PASSWORD para não ficar hardcoded fora do ambiente local.
        User::query()->updateOrCreate(
            ['email' => 'admin@cotaprohubcontempladas.com'],
            [
                'name' => 'Admin Cotapro',
                'role' => 'admin',
                'password' => env('ADMIN_PASSWORD', 'password'),
                'email_verified_at' => now(),
            ]
        );
    }
}
