<?php

namespace Tests\Feature;

use App\Models\Carta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImportacaoControllerTest extends TestCase
{
    use RefreshDatabase;

    private string $caminhoArquivo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->caminhoArquivo = tempnam(sys_get_temp_dir(), 'cartas_upload_test_').'.xlsx';

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A2', 'ID');
        $sheet->setCellValue('B2', 'Código');
        $sheet->setCellValue('C2', 'CATEGORIA');
        $sheet->setCellValue('D2', 'CRÉDITO');
        $sheet->setCellValue('E2', 'ENTRADA');
        $sheet->setCellValue('F2', 'PRAZO');
        $sheet->setCellValue('G2', 'PARCELAS');
        $sheet->setCellValue('H2', 'ADMINISTRADORA');
        $sheet->setCellValue('I2', 'VENC.');

        $sheet->setCellValue('A3', 'NOVA-001');
        $sheet->setCellValue('B3', 'NOVA-001');
        $sheet->setCellValue('C3', 'Veículos');
        $sheet->setCellValue('D3', 100_000);
        $sheet->setCellValue('E3', 50_000);
        $sheet->setCellValue('F3', 60);
        $sheet->setCellValue('G3', 1500);
        $sheet->setCellValue('H3', 'Porto Seguro');
        $sheet->setCellValue('I3', 'Pesquisar');

        (new Xlsx($spreadsheet))->save($this->caminhoArquivo);
    }

    protected function tearDown(): void
    {
        if (is_file($this->caminhoArquivo)) {
            unlink($this->caminhoArquivo);
        }

        parent::tearDown();
    }

    private function arquivoFake(): UploadedFile
    {
        return new UploadedFile($this->caminhoArquivo, 'cartas-semanal.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    public function test_visitante_nao_acessa_a_tela_de_importacao(): void
    {
        $this->get('/admin/importacoes')->assertRedirect('/login');
    }

    public function test_corretor_nao_pode_acessar_a_tela_de_importacao(): void
    {
        $corretor = User::factory()->create(['role' => 'corretor']);

        $this->actingAs($corretor)->get('/admin/importacoes')->assertForbidden();
    }

    public function test_admin_ve_a_tela_de_importacao(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/importacoes')->assertOk();
    }

    public function test_admin_sobe_planilha_e_substitui_o_estoque_disponivel(): void
    {
        $admin = User::factory()->admin()->create();
        $cartaAntiga = Carta::factory()->create(['status' => 'disponivel']);

        $response = $this->actingAs($admin)->post('/admin/importacoes', [
            'arquivo' => $this->arquivoFake(),
        ]);

        $response->assertRedirect(route('admin.importacoes.create'));
        $response->assertSessionHas('status', 'Importação concluída.');
        $response->assertSessionHas('resumo_importacao');
        $this->assertModelMissing($cartaAntiga);
        $this->assertDatabaseHas('cartas', ['codigo' => 'NOVA-001', 'status' => 'disponivel']);
    }

    public function test_simulacao_nao_grava_nada(): void
    {
        $admin = User::factory()->admin()->create();
        $cartaAntiga = Carta::factory()->create(['status' => 'disponivel']);

        $this->actingAs($admin)->post('/admin/importacoes', [
            'arquivo' => $this->arquivoFake(),
            'dry_run' => '1',
        ]);

        $this->assertDatabaseHas('cartas', ['id' => $cartaAntiga->id]);
        $this->assertDatabaseMissing('cartas', ['codigo' => 'NOVA-001']);
    }

    public function test_arquivo_maior_que_10mb_e_rejeitado(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post('/admin/importacoes', [
            'arquivo' => UploadedFile::fake()->create(
                'cartas-semanal.xlsx',
                10241,
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            ),
        ]);

        $response->assertSessionHasErrors('arquivo');
    }
}
