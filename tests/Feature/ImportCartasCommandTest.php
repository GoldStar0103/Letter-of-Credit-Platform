<?php

namespace Tests\Feature;

use App\Models\Administradora;
use App\Models\Carta;
use App\Models\Categoria;
use App\Models\User;
use App\Notifications\NovaCartaNaCategoriaFavorita;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImportCartasCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $caminhoArquivo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->caminhoArquivo = tempnam(sys_get_temp_dir(), 'cartas_import_test_').'.xlsx';
    }

    protected function tearDown(): void
    {
        if (is_file($this->caminhoArquivo)) {
            unlink($this->caminhoArquivo);
        }

        parent::tearDown();
    }

    /**
     * Mimics the real file's layout: a blank first row, then the header,
     * then data rows.
     *
     * @param  array<int, array<string, mixed>>  $linhas
     */
    private function criarPlanilha(array $linhas): void
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        $colunas = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'];
        $cabecalho = ['ID', 'Código', 'CATEGORIA', 'CRÉDITO', 'ENTRADA', 'PRAZO', 'PARCELAS', 'ADMINISTRADORA', 'VENC.', 'SALDO DEVEDOR'];
        foreach ($cabecalho as $i => $titulo) {
            $sheet->setCellValue("{$colunas[$i]}2", $titulo);
        }

        foreach ($linhas as $i => $linha) {
            $row = 3 + $i;
            $valores = [
                $linha['codigo'],
                $linha['codigo'],
                $linha['categoria'],
                $linha['credito'],
                $linha['entrada'],
                $linha['prazo'] ?? 60,
                $linha['parcela'] ?? 1500,
                $linha['administradora'],
                'Pesquisar',
                $linha['saldo_devedor'] ?? null,
            ];

            foreach ($valores as $i2 => $valor) {
                $sheet->setCellValue("{$colunas[$i2]}{$row}", $valor);
            }
        }

        (new Xlsx($spreadsheet))->save($this->caminhoArquivo);
    }

    public function test_substitui_o_estoque_disponivel_mas_preserva_reservado_e_vendido(): void
    {
        $disponivelAntiga = Carta::factory()->create(['status' => 'disponivel', 'codigo' => 'ANTIGA-DISPONIVEL']);
        $reservada = Carta::factory()->create(['status' => 'reservada', 'codigo' => 'ANTIGA-RESERVADA']);
        $vendida = Carta::factory()->create(['status' => 'vendida', 'codigo' => 'ANTIGA-VENDIDA']);

        $this->criarPlanilha([
            ['codigo' => 'NOVA-001', 'categoria' => 'Veículos', 'credito' => 100_000, 'entrada' => 50_000, 'administradora' => 'Porto Seguro'],
        ]);

        $this->artisan('cartas:import', ['caminho' => $this->caminhoArquivo])->assertExitCode(0);

        $this->assertModelMissing($disponivelAntiga);
        $this->assertDatabaseHas('cartas', ['id' => $reservada->id, 'status' => 'reservada']);
        $this->assertDatabaseHas('cartas', ['id' => $vendida->id, 'status' => 'vendida']);
        $this->assertDatabaseHas('cartas', ['codigo' => 'NOVA-001', 'status' => 'disponivel']);
    }

    public function test_categoria_imovel_mapeia_direto_para_imoveis_sem_precisar_revisao(): void
    {
        $imoveis = Categoria::query()->where('slug', 'imoveis')->first();
        $this->assertNotNull($imoveis, 'A seeder deveria ter criado a categoria "Imóveis".');

        $this->criarPlanilha([
            ['codigo' => 'IMOVEL-001', 'categoria' => 'Imóvel', 'credito' => 200_000, 'entrada' => 80_000, 'administradora' => 'CNP'],
        ]);

        $this->artisan('cartas:import', ['caminho' => $this->caminhoArquivo])->assertExitCode(0);

        $carta = Carta::query()->where('codigo', 'IMOVEL-001')->firstOrFail();

        $this->assertSame($imoveis->id, $carta->categoria_id);
        $this->assertFalse($carta->precisa_revisao);
    }

    /**
     * A planilha real repete a mesma administradora/categoria em centenas
     * de linhas (ex: "C23l" aparece 101 vezes). Sem cache em memória, cada
     * linha dispararia uma consulta de administradora/categoria — o que
     * deixaria a importação lenta demais pra rodar dentro de uma request
     * síncrona de upload.
     */
    public function test_nao_consulta_o_banco_por_administradora_ou_categoria_em_cada_linha(): void
    {
        $linhas = [];
        for ($i = 0; $i < 50; $i++) {
            $linhas[] = [
                'codigo' => "REPETIDA-{$i}",
                'categoria' => 'Veículos',
                'credito' => 100_000,
                'entrada' => 50_000,
                'administradora' => 'Porto Seguro',
            ];
        }
        $this->criarPlanilha($linhas);

        DB::enableQueryLog();
        $this->artisan('cartas:import', ['caminho' => $this->caminhoArquivo])->assertExitCode(0);
        $consultasNaAdministradora = collect(DB::getQueryLog())
            ->filter(fn (array $query) => str_contains($query['query'], 'administradoras'))
            ->count();
        DB::disableQueryLog();

        // 1 select pra carregar o cache + firstOrCreate da Porto Seguro (nova no
        // banco de teste): 1 select + 1 insert. O importante aqui é não escalar
        // com as 50 linhas repetidas (o cache em memória garante isso).
        $this->assertLessThanOrEqual(3, $consultasNaAdministradora);
        $this->assertSame(1, Administradora::query()->where('nome', 'Porto Seguro')->count());
        $this->assertSame(50, Carta::query()->where('administradora_id', Administradora::query()->where('nome', 'Porto Seguro')->value('id'))->count());
    }

    public function test_notifica_corretor_interessado_quando_chegam_cartas_novas_da_categoria(): void
    {
        $categoriaVeiculos = Categoria::factory()->create(['nome' => 'Veículos', 'slug' => 'veiculos']);
        $corretorInteressado = User::factory()->create(['categoria_interesse_id' => $categoriaVeiculos->id]);
        $corretorSemInteresse = User::factory()->create();

        $this->criarPlanilha([
            ['codigo' => 'NOVA-001', 'categoria' => 'Veículos', 'credito' => 100_000, 'entrada' => 50_000, 'administradora' => 'Porto Seguro'],
            ['codigo' => 'NOVA-002', 'categoria' => 'Veículos', 'credito' => 90_000, 'entrada' => 40_000, 'administradora' => 'Porto Seguro'],
        ]);

        $this->artisan('cartas:import', ['caminho' => $this->caminhoArquivo])->assertExitCode(0);

        $notificacoes = $corretorInteressado->notifications;
        $this->assertCount(1, $notificacoes);
        $this->assertSame(NovaCartaNaCategoriaFavorita::class, $notificacoes->first()->type);
        $this->assertSame(2, $notificacoes->first()->data['quantidade']);
        $this->assertSame('Veículos', $notificacoes->first()->data['categoria']);
        $this->assertCount(0, $corretorSemInteresse->notifications);
    }

    public function test_dry_run_nao_notifica_corretores(): void
    {
        $categoriaVeiculos = Categoria::factory()->create(['nome' => 'Veículos', 'slug' => 'veiculos']);
        $corretorInteressado = User::factory()->create(['categoria_interesse_id' => $categoriaVeiculos->id]);

        $this->criarPlanilha([
            ['codigo' => 'NOVA-001', 'categoria' => 'Veículos', 'credito' => 100_000, 'entrada' => 50_000, 'administradora' => 'Porto Seguro'],
        ]);

        $this->artisan('cartas:import', ['caminho' => $this->caminhoArquivo, '--dry-run' => true])->assertExitCode(0);

        $this->assertCount(0, $corretorInteressado->notifications);
    }

    public function test_captura_o_saldo_devedor_quando_a_planilha_traz_a_coluna(): void
    {
        $this->criarPlanilha([
            ['codigo' => 'NOVA-001', 'categoria' => 'Veículos', 'credito' => 100_000, 'entrada' => 50_000, 'administradora' => 'Porto Seguro', 'saldo_devedor' => 62_500.5],
        ]);

        $this->artisan('cartas:import', ['caminho' => $this->caminhoArquivo])->assertExitCode(0);

        $carta = Carta::query()->where('codigo', 'NOVA-001')->firstOrFail();
        $this->assertSame('62500.50', $carta->saldo_devedor);
    }

    /**
     * Arquivos antigos (de antes do cliente confirmar que passaria a
     * incluir a coluna, 2026-11-30) não têm "Saldo Devedor" nenhum — a
     * carta deve ser importada normalmente, só com esse campo nulo, igual
     * qualquer outro campo opcional ausente.
     */
    public function test_planilha_sem_a_coluna_de_saldo_devedor_importa_normalmente_com_o_campo_nulo(): void
    {
        $this->criarPlanilha([
            ['codigo' => 'NOVA-001', 'categoria' => 'Veículos', 'credito' => 100_000, 'entrada' => 50_000, 'administradora' => 'Porto Seguro'],
        ]);

        $this->artisan('cartas:import', ['caminho' => $this->caminhoArquivo])->assertExitCode(0);

        $carta = Carta::query()->where('codigo', 'NOVA-001')->firstOrFail();
        $this->assertNull($carta->saldo_devedor);
    }

    /**
     * credito/entrada são NOT NULL em cartas: sem a correção, inserir uma
     * linha com uma dessas células vazia derruba a importação inteira com
     * um erro de banco em vez de só ignorar a linha ruim.
     */
    public function test_linha_sem_credito_ou_entrada_valido_e_ignorada_sem_derrubar_a_importacao(): void
    {
        $this->criarPlanilha([
            ['codigo' => 'SEM-CREDITO', 'categoria' => 'Veículos', 'credito' => null, 'entrada' => 50_000, 'administradora' => 'Porto Seguro'],
            ['codigo' => 'SEM-ENTRADA', 'categoria' => 'Veículos', 'credito' => 100_000, 'entrada' => null, 'administradora' => 'Porto Seguro'],
            ['codigo' => 'OK-001', 'categoria' => 'Veículos', 'credito' => 100_000, 'entrada' => 50_000, 'administradora' => 'Porto Seguro'],
        ]);

        $this->artisan('cartas:import', ['caminho' => $this->caminhoArquivo])->assertExitCode(0);

        $this->assertDatabaseMissing('cartas', ['codigo' => 'SEM-CREDITO']);
        $this->assertDatabaseMissing('cartas', ['codigo' => 'SEM-ENTRADA']);
        $this->assertDatabaseHas('cartas', ['codigo' => 'OK-001']);
    }

    /**
     * Uma administradora nova (fora dos aliases conhecidos) não tem a
     * caixa normalizada — então a mesma administradora escrita diferente
     * em duas linhas gera o mesmo slug. Sem firstOrCreate pelo slug, a
     * segunda linha quebraria a importação na constraint unique.
     */
    public function test_administradora_nova_com_caixa_diferente_entre_linhas_nao_quebra_a_importacao(): void
    {
        $this->criarPlanilha([
            ['codigo' => 'NOVA-001', 'categoria' => 'Veículos', 'credito' => 100_000, 'entrada' => 50_000, 'administradora' => 'Nova Financeira'],
            ['codigo' => 'NOVA-002', 'categoria' => 'Veículos', 'credito' => 90_000, 'entrada' => 40_000, 'administradora' => 'NOVA FINANCEIRA'],
        ]);

        $this->artisan('cartas:import', ['caminho' => $this->caminhoArquivo])->assertExitCode(0);

        $this->assertDatabaseHas('cartas', ['codigo' => 'NOVA-001']);
        $this->assertDatabaseHas('cartas', ['codigo' => 'NOVA-002']);
        $this->assertSame(1, Administradora::query()->where('slug', 'nova-financeira')->count());
    }

    /**
     * O arquivo real do cliente usa "ID / Código" numa célula só, em vez de
     * colunas separadas "ID" e "Código". Sem reconhecer os pedaços do
     * cabeçalho composto, toda linha vira "sem código" — foi exatamente o
     * que aconteceu em produção (1082 de 1082 linhas ignoradas).
     */
    public function test_cabecalho_composto_id_codigo_e_reconhecido(): void
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'ID / Código');
        $sheet->setCellValue('B1', 'Categoria');
        $sheet->setCellValue('C1', 'Administradora');
        $sheet->setCellValue('D1', 'Crédito');
        $sheet->setCellValue('E1', 'Entrada');

        $sheet->setCellValue('A2', 'REAL-001');
        $sheet->setCellValue('B2', 'Veículo');
        $sheet->setCellValue('C2', 'Porto Seguro');
        $sheet->setCellValue('D2', 100_000);
        $sheet->setCellValue('E2', 50_000);

        (new Xlsx($spreadsheet))->save($this->caminhoArquivo);

        $this->artisan('cartas:import', ['caminho' => $this->caminhoArquivo])->assertExitCode(0);

        $this->assertDatabaseHas('cartas', ['codigo' => 'REAL-001']);
    }

    /**
     * A coluna Saldo Devedor do arquivo real do cliente é uma fórmula
     * ("=G2*H2", Parcelas × Prazo), não um número fixo. getValue() devolve
     * a fórmula crua como string; sem usar o valor calculado, o campo some
     * silenciosamente (parseMoeda não reconhece "=G2*H2" como número).
     */
    public function test_saldo_devedor_calculado_por_formula_e_lido_corretamente(): void
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'ID');
        $sheet->setCellValue('B1', 'Categoria');
        $sheet->setCellValue('C1', 'Administradora');
        $sheet->setCellValue('D1', 'Crédito');
        $sheet->setCellValue('E1', 'Entrada');
        $sheet->setCellValue('F1', 'Saldo Devedor');
        $sheet->setCellValue('G1', 'Parcelas');
        $sheet->setCellValue('H1', 'Prazo');

        $sheet->setCellValue('A2', 'FORMULA-001');
        $sheet->setCellValue('B2', 'Veículo');
        $sheet->setCellValue('C2', 'Porto Seguro');
        $sheet->setCellValue('D2', 100_000);
        $sheet->setCellValue('E2', 50_000);
        $sheet->setCellValue('G2', 513);
        $sheet->setCellValue('H2', 27);
        $sheet->setCellValue('F2', '=G2*H2');

        (new Xlsx($spreadsheet))->save($this->caminhoArquivo);

        $this->artisan('cartas:import', ['caminho' => $this->caminhoArquivo])->assertExitCode(0);

        $carta = Carta::query()->where('codigo', 'FORMULA-001')->firstOrFail();
        $this->assertSame('13851.00', $carta->saldo_devedor);
    }

    public function test_dry_run_nao_remove_nem_grava_nada(): void
    {
        $disponivelAntiga = Carta::factory()->create(['status' => 'disponivel']);

        $this->criarPlanilha([
            ['codigo' => 'NOVA-001', 'categoria' => 'Veículos', 'credito' => 100_000, 'entrada' => 50_000, 'administradora' => 'Porto Seguro'],
        ]);

        $this->artisan('cartas:import', ['caminho' => $this->caminhoArquivo, '--dry-run' => true])->assertExitCode(0);

        $this->assertDatabaseHas('cartas', ['id' => $disponivelAntiga->id]);
        $this->assertDatabaseMissing('cartas', ['codigo' => 'NOVA-001']);
    }
}
