<?php

namespace Database\Factories;

use App\Models\Administradora;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Administradora>
 */
class AdministradoraFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nome = fake()->unique()->company();

        return [
            'nome' => $nome,
            'slug' => Str::slug($nome),
            'logo_path' => null,
            'regras_url' => fake()->optional()->url(),
            'taxa_transferencia_pct' => fake()->randomFloat(2, 0.5, 3),
        ];
    }
}
