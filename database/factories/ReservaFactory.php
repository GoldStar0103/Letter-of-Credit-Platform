<?php

namespace Database\Factories;

use App\Models\Carta;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Reserva>
 */
class ReservaFactory extends Factory
{
    /**
     * Defaults to reserving a Carta; use ->for($juncao, 'reservavel') to
     * reserve a Juncao instead.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $carta = Carta::factory()->create();

        return [
            'reservavel_type' => Carta::class,
            'reservavel_id' => $carta->id,
            'corretor_id' => User::factory(),
            'comissao_pct' => fake()->randomFloat(2, 1, 6),
            'entrada_final' => fake()->randomFloat(2, 10_000, 100_000),
            'status' => 'ativa',
            'expira_em' => now()->addMinutes(30),
            'documentos_token' => Str::random(40),
        ];
    }

    public function expirada(): static
    {
        return $this->state([
            'status' => 'expirada',
            'expira_em' => now()->subMinute(),
        ]);
    }

    public function vencidaMasAtiva(): static
    {
        return $this->state([
            'status' => 'ativa',
            'expira_em' => now()->subMinute(),
        ]);
    }
}
