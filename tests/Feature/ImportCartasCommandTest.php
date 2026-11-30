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

        $colunas = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I'];
        $cabecalho = ['ID', 'Código', 'CATEGORIA', 'CRÉDITO', 'ENTRADA', 'PRAZO', 'PARCELAS', 'ADMINISTRADORA', 'VENC.'];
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

        // 1 select pra carregar o cache + 1 insert pra criar a Porto Seguro (nova no banco de teste).
        $this->assertLessThanOrEqual(2, $consultasNaAdministradora);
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
