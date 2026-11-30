<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: Helvetica, Arial, sans-serif; color: #1b1b18; font-size: 12px; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        .corretor { color: #555; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
        th { background-color: #f5f5f4; }
        .destaque { margin-top: 16px; padding: 10px; border: 1px solid #1b1b18; font-size: 14px; font-weight: bold; }
        .rodape { margin-top: 30px; font-size: 10px; color: #888; }
    </style>
</head>
<body>
    @php
        $juncao = $item instanceof \App\Models\Juncao;
        $cartas = $juncao ? $item->cartas : collect([$item]);
        $moeda = fn ($valor) => 'R$ '.number_format((float) $valor, 2, ',', '.');
    @endphp

    <h1>Ficha da {{ $juncao ? 'Junção de Cartas Contempladas' : 'Carta Contemplada' }}</h1>
    <p class="corretor">
        Oferecido por <strong>{{ $corretor->name }}</strong>
        @if ($corretor->email)
            &middot; {{ $corretor->email }}
        @endif
    </p>

    <table>
        <tr>
            <th>Categoria</th>
            <td>{{ $item->categoria?->nome ?? 'Não informada' }}</td>
            <th>Administradora</th>
            <td>{{ $item->administradora?->nome ?? 'Não informada' }}</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>Código</th>
                <th>Crédito</th>
                <th>Saldo devedor</th>
                <th>Parcela</th>
                <th>Prazo</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($cartas as $carta)
                <tr>
                    <td>{{ $carta->codigo }}</td>
                    <td>{{ $moeda($carta->credito) }}</td>
                    <td>{{ $moeda($carta->saldo_devedor) }}</td>
                    <td>{{ $moeda($carta->valor_parcela) }}</td>
                    <td>{{ $carta->prazo_meses }}x</td>
                </tr>
            @endforeach
            @if ($juncao)
                <tr>
                    <th>Total</th>
                    <th>{{ $moeda($cartas->sum('credito')) }}</th>
                    <th>{{ $moeda($cartas->sum('saldo_devedor')) }}</th>
                    <th>{{ $moeda($cartas->sum('valor_parcela')) }}</th>
                    <th></th>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="destaque">
        Entrada (com comissão de {{ number_format($comissaoPct, 2, ',', '.') }}%): {{ $moeda($entradaFinal) }}
    </div>

    <p class="rodape">Ficha gerada em {{ now()->format('d/m/Y H:i') }}.</p>
</body>
</html>
