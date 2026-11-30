<?php

namespace Database\Factories;

use App\Models\Reserva;
use App\Models\ReservaDocumento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReservaDocumento>
 */
class ReservaDocumentoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reserva_id' => Reserva::factory(),
            'tipo' => fake()->randomElement(ReservaDocumento::TIPOS),
            'path' => 'reservas/documentos/'.fake()->uuid().'.pdf',
            'nome_original' => fake()->word().'.pdf',
        ];
    }
}
