<?php

namespace App\Support;

use App\Models\Carta;
use App\Models\Juncao;
use App\Models\Reserva;

/**
 * Gera o texto pronto pra copiar com as informações finais de uma reserva
 * (ver brief: "Ferramenta para gerar e copiar informações finais da carta
 * ou junção de cartas para fácil compartilhamento"). Espera que
 * reservavel.categoria/administradora (e, pra uma Juncao, reservavel.cartas)
 * já estejam carregados — não dispara consulta própria.
 */
class ResumoReservaFormatter
{
    public static function gerar(Reserva $reserva): string
    {
        $item = $reserva->reservavel;

        $linhas = $item instanceof Juncao
            ? self::linhasJuncao($item)
            : self::linhasCarta($item);

        $linhas[] = 'Entrada (com comissão de '.self::moeda($reserva->comissao_pct, 2).'%): R$ '.self::moeda($reserva->entrada_final);

        return implode("\n", $linhas);
    }

    /**
     * @return array<int, string>
     */
    private static function linhasCarta(Carta $carta): array
    {
        return [
            'Carta Contemplada — '.($carta->administradora?->nome ?? 'Administradora não informada'),
            'Categoria: '.($carta->categoria?->nome ?? 'Não informada'),
            'Código: '.$carta->codigo,
            'Crédito: R$ '.self::moeda($carta->credito),
            'Saldo devedor: R$ '.self::moeda($carta->saldo_devedor),
            'Parcela: R$ '.self::moeda($carta->valor_parcela).' em '.$carta->prazo_meses.'x',
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function linhasJuncao(Juncao $juncao): array
    {
        return [
            'Junção de Cartas Contempladas — '.($juncao->administradora?->nome ?? 'Administradora não informada'),
            'Categoria: '.($juncao->categoria?->nome ?? 'Não informada'),
            'Cartas: '.$juncao->cartas->pluck('codigo')->implode(', '),
            'Crédito total: R$ '.self::moeda($juncao->cartas->sum('credito')),
            'Saldo devedor total: R$ '.self::moeda($juncao->cartas->sum('saldo_devedor')),
            'Parcela total: R$ '.self::moeda($juncao->cartas->sum('valor_parcela')),
        ];
    }

    private static function moeda(float|string $valor, int $decimais = 2): string
    {
        return number_format((float) $valor, $decimais, ',', '.');
    }
}
