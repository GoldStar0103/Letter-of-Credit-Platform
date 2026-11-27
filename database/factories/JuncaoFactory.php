<?php

namespace Database\Factories;

use App\Models\Administradora;
use App\Models\Categoria;
use App\Models\Juncao;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Juncao>
 */
class JuncaoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'categoria_id' => Categoria::factory(),
            'administradora_id' => Administradora::factory(),
            'created_by' => User::factory(),
            'status' => 'disponivel',
        ];
    }

    public function reservada(): static
    {
        return $this->state(['status' => 'reservada']);
    }

    public function vendida(): static
    {
        return $this->state(['status' => 'vendida']);
    }
}
