<?php

namespace Database\Factories;

use App\Models\Administradora;
use App\Models\Carta;
use App\Models\Categoria;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Carta>
 */
class CartaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $categoria = Categoria::factory()->create();
        $credito = fake()->randomFloat(2, 20_000, 500_000);

        return [
            'codigo' => fake()->bothify('C###??'),
            'categoria_id' => $categoria->id,
            'categoria_bruta' => $categoria->nome,
            'subcategoria' => null,
            'precisa_revisao' => false,
            'administradora_id' => Administradora::factory(),
            'credito' => $credito,
            'entrada' => round($credito * fake()->randomFloat(2, 0.2, 0.6), 2),
            'saldo_devedor' => round($credito * fake()->randomFloat(2, 0.4, 0.8), 2),
            'prazo_meses' => fake()->numberBetween(12, 180),
            'valor_parcela' => fake()->randomFloat(2, 300, 5000),
            'status' => 'disponivel',
            'data_atualizacao' => now()->toDateString(),
            'origem_importacao' => null,
            'import_batch_id' => null,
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
