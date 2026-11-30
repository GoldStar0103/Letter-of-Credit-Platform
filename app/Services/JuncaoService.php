<?php

namespace App\Services;

use App\Exceptions\CartasIncompativeisException;
use App\Models\Carta;
use App\Models\Juncao;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class JuncaoService
{
    /**
     * Junta as cartas informadas numa única Juncao, depois de confirmar que
     * elas realmente podem ser combinadas: mesma administradora, mesma
     * categoria, e todas disponíveis no momento (travadas durante a
     * checagem pra evitar juntar uma carta que acabou de ser reservada).
     *
     * @param  array<int, int>  $cartaIds
     *
     * @throws CartasIncompativeisException
     */
    public function criar(array $cartaIds, User $criador): Juncao
    {
        return DB::transaction(function () use ($cartaIds, $criador) {
            $cartas = Carta::query()->whereKey($cartaIds)->lockForUpdate()->get();

            if ($cartas->count() !== count(array_unique($cartaIds))) {
                throw new CartasIncompativeisException('Uma ou mais cartas não foram encontradas.');
            }

            if ($cartas->pluck('categoria_id')->unique()->count() > 1) {
                throw new CartasIncompativeisException('As cartas precisam ser todas da mesma categoria.');
            }

            if ($cartas->pluck('administradora_id')->unique()->count() > 1) {
                throw new CartasIncompativeisException('As cartas precisam ser todas da mesma administradora.');
            }

            if ($cartas->contains(fn (Carta $carta) => ! $carta->estaDisponivel())) {
                throw new CartasIncompativeisException('Uma das cartas não está mais disponível.');
            }

            $juncao = Juncao::query()->create([
                'categoria_id' => $cartas->first()->categoria_id,
                'administradora_id' => $cartas->first()->administradora_id,
                'created_by' => $criador->id,
                'status' => 'disponivel',
            ]);

            $juncao->cartas()->attach($cartas->pluck('id'));

            return $juncao;
        });
    }
}
