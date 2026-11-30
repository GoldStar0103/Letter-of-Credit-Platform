<?php

namespace App\Services;

use App\Models\Administradora;
use App\Models\Carta;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;

class PropostaJuncaoService
{
    /**
     * Os 3 objetivos pedidos pelo cliente (2026-11-30): "ele quer 3 opções
     * e só" — menor parcela, menor entrada, menor saldo devedor. Taxa não
     * entra, pois "não importa a taxa" para uma junção de cotas.
     *
     * @var array<string, array{campo_carta: string, campo_total: string}>
     */
    private const OBJETIVOS = [
        'menor_parcela' => ['campo_carta' => 'valor_parcela', 'campo_total' => 'parcela_total'],
        'menor_entrada' => ['campo_carta' => 'entrada', 'campo_total' => 'entrada_total'],
        'menor_saldo_devedor' => ['campo_carta' => 'saldo_devedor', 'campo_total' => 'saldo_devedor_total'],
    ];

    public const ROTULOS = [
        'menor_parcela' => 'Menor parcela',
        'menor_entrada' => 'Menor entrada',
        'menor_saldo_devedor' => 'Menor saldo devedor',
    ];

    /**
     * Monta até 3 propostas de junção (uma por objetivo) a partir do
     * crédito desejado pelo cliente final, repassado pelo corretor.
     *
     * Cada proposta combina cartas disponíveis da mesma administradora e
     * categoria (a mesma regra que JuncaoService::criar exige para de fato
     * criar a junção depois), escolhendo gulosamente as cartas com a
     * melhor proporção objetivo/crédito até atingir o crédito desejado.
     * Entre administradoras que atingem o alvo, fica com a de melhor total
     * no critério do objetivo; nenhuma atingindo, fica com a mais próxima.
     *
     * @param  array{categoria_id?: ?int, administradora_id?: ?int, imovel_subtipo?: ?string, veiculo_subtipo?: ?string, credito_desejado: float, entrada_maxima?: ?float, parcela_maxima?: ?float}  $criterios
     * @return array<string, array{cartas: BaseCollection<int, Carta>, administradora: Administradora, credito_total: float, entrada_total: float, parcela_total: float, saldo_devedor_total: float, atingiu_credito: bool, tem_dado_real: bool}|null>
     */
    public function gerar(array $criterios): array
    {
        $creditoDesejado = (float) $criterios['credito_desejado'];
        $cartas = $this->cartasElegiveis($criterios);

        $propostas = [];

        foreach (self::OBJETIVOS as $objetivo => $config) {
            $propostas[$objetivo] = $this->melhorProposta($cartas, $creditoDesejado, $config, $criterios);
        }

        return $propostas;
    }

    /**
     * @param  array{categoria_id?: ?int, administradora_id?: ?int, imovel_subtipo?: ?string, veiculo_subtipo?: ?string}  $criterios
     * @return Collection<int, Carta>
     */
    private function cartasElegiveis(array $criterios): Collection
    {
        return Carta::query()
            ->with('administradora')
            ->where('status', 'disponivel')
            ->whereNotNull('categoria_id')
            ->when($criterios['categoria_id'] ?? null, fn ($query, $categoriaId) => $query->where('categoria_id', $categoriaId))
            ->when($criterios['administradora_id'] ?? null, fn ($query, $administradoraId) => $query->where('administradora_id', $administradoraId))
            ->when($criterios['imovel_subtipo'] ?? null, function ($query, $subtipo) {
                $query->whereHas('administradora.imovelRegras', fn ($regra) => $regra->where('subtipo', $subtipo)->where('aceita', true));
            })
            ->when($criterios['veiculo_subtipo'] ?? null, function ($query, $subtipo) {
                $query->whereHas('administradora.veiculoRegras', fn ($regra) => $regra->where('subtipo', $subtipo)->where('aceita', true));
            })
            ->get();
    }

    /**
     * @param  Collection<int, Carta>  $cartas
     * @param  array{campo_carta: string, campo_total: string}  $config
     * @param  array{entrada_maxima?: ?float, parcela_maxima?: ?float}  $criterios
     * @return array{cartas: BaseCollection<int, Carta>, administradora: Administradora, credito_total: float, entrada_total: float, parcela_total: float, saldo_devedor_total: float, atingiu_credito: bool, tem_dado_real: bool}|null
     */
    private function melhorProposta(Collection $cartas, float $creditoDesejado, array $config, array $criterios): ?array
    {
        $melhor = null;

        foreach ($cartas->groupBy(fn (Carta $carta) => $carta->administradora_id.'-'.$carta->categoria_id) as $grupo) {
            $combinacao = $this->montarCombinacaoGulosa($grupo, $creditoDesejado, $config);

            if ($combinacao === null) {
                continue;
            }

            if (($criterios['entrada_maxima'] ?? null) && $combinacao['entrada_total'] > (float) $criterios['entrada_maxima']) {
                continue;
            }

            if (($criterios['parcela_maxima'] ?? null) && $combinacao['parcela_total'] > (float) $criterios['parcela_maxima']) {
                continue;
            }

            $melhor = $this->melhorEntre($melhor, $combinacao, $config['campo_total']);
        }

        return $melhor;
    }

    /**
     * Ordena o grupo (mesma administradora + categoria) pela melhor
     * proporção objetivo/crédito e vai somando cartas até alcançar o
     * crédito desejado — ou até esgotar o grupo, devolvendo a combinação
     * mais próxima que conseguiu.
     *
     * Carta sem o dado do objetivo (valor_parcela/saldo_devedor são
     * nullable — ver create_cartas_table) vai pro fim da ordenação, não
     * pro início: tratar "não sei" como 0 faria a combinação parecer
     * ótima só porque falta dado, quando na verdade é a pior informação
     * possível pra esse objetivo.
     *
     * @param  BaseCollection<int, Carta>  $grupo
     * @param  array{campo_carta: string, campo_total: string}  $config
     * @return array{cartas: BaseCollection<int, Carta>, administradora: Administradora, credito_total: float, entrada_total: float, parcela_total: float, saldo_devedor_total: float, atingiu_credito: bool, tem_dado_real: bool}|null
     */
    private function montarCombinacaoGulosa(BaseCollection $grupo, float $creditoDesejado, array $config): ?array
    {
        $campoCarta = $config['campo_carta'];

        $ordenadas = $grupo
            ->sortBy(function (Carta $carta) use ($campoCarta) {
                $credito = (float) $carta->credito;
                $valor = $carta->{$campoCarta};

                if ($valor === null || $credito <= 0) {
                    return INF;
                }

                return ((float) $valor) / $credito;
            })
            ->values();

        $selecionadas = collect();
        $creditoAcumulado = 0.0;

        foreach ($ordenadas as $carta) {
            if ($creditoAcumulado >= $creditoDesejado) {
                break;
            }

            $selecionadas->push($carta);
            $creditoAcumulado += (float) $carta->credito;
        }

        if ($selecionadas->isEmpty()) {
            return null;
        }

        return [
            'cartas' => $selecionadas,
            'administradora' => $selecionadas->first()->administradora,
            'credito_total' => (float) $selecionadas->sum('credito'),
            'entrada_total' => (float) $selecionadas->sum('entrada'),
            'parcela_total' => (float) $selecionadas->sum('valor_parcela'),
            'saldo_devedor_total' => (float) $selecionadas->sum('saldo_devedor'),
            'atingiu_credito' => $creditoAcumulado >= $creditoDesejado,
            'tem_dado_real' => $selecionadas->contains(fn (Carta $carta) => $carta->{$campoCarta} !== null),
        ];
    }

    /**
     * Prioriza, nessa ordem: (1) quem atinge o crédito desejado, (2) quem
     * tem ao menos uma carta com o dado real do objetivo — senão um grupo
     * inteiro sem o dado (soma 0) venceria um grupo com dado real só por
     * "0 < qualquer número positivo", o mesmo problema que
     * montarCombinacaoGulosa resolve dentro de cada grupo, um nível acima
     * — e só então (3) o menor total no critério do objetivo.
     *
     * @param  array{atingiu_credito: bool, tem_dado_real: bool, ...}|null  $atual
     * @param  array{atingiu_credito: bool, tem_dado_real: bool, ...}  $candidato
     * @return array{atingiu_credito: bool, tem_dado_real: bool, ...}
     */
    private function melhorEntre(?array $atual, array $candidato, string $campoTotal): array
    {
        if ($atual === null) {
            return $candidato;
        }

        if ($candidato['atingiu_credito'] !== $atual['atingiu_credito']) {
            return $candidato['atingiu_credito'] ? $candidato : $atual;
        }

        if ($candidato['tem_dado_real'] !== $atual['tem_dado_real']) {
            return $candidato['tem_dado_real'] ? $candidato : $atual;
        }

        return $candidato[$campoTotal] < $atual[$campoTotal] ? $candidato : $atual;
    }
}
