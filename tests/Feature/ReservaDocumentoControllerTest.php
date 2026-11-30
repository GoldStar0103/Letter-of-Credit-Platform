<?php

namespace Tests\Feature;

use App\Models\Carta;
use App\Models\Reserva;
use App\Models\ReservaDocumento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReservaDocumentoControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_corretor_autenticado_pode_reservar_e_ja_recebe_o_link_de_documentos(): void
    {
        $carta = Carta::factory()->create(['status' => 'disponivel']);

        $response = $this->actingAs(User::factory()->create())->postJson('/reservas', [
            'tipo' => 'carta',
            'id' => $carta->id,
            'comissao_pct' => 4,
        ]);

        $response->assertCreated();
        $link = $response->json('data.documentos_upload_link');
        $this->assertNotNull($link);
        $this->assertStringContainsString('/reservas/documentos/', $link);
        $this->assertSame(ReservaDocumento::TIPOS, $response->json('data.documentos_pendentes'));
        $this->assertFalse($response->json('data.pre_analise_completa'));
    }

    public function test_consulta_publica_do_link_mostra_documentos_pendentes_sem_login(): void
    {
        $reserva = Reserva::factory()->create();
        ReservaDocumento::factory()->create(['reserva_id' => $reserva->id, 'tipo' => 'rg']);

        $response = $this->getJson("/reservas/documentos/{$reserva->documentos_token}");

        $response->assertOk();
        $response->assertJsonPath('reserva_id', $reserva->id);
        $response->assertJsonPath('documentos_enviados', ['rg']);
        $response->assertJsonPath('documentos_pendentes', ['comprovante_renda', 'comprovante_residencia']);
    }

    public function test_consulta_com_token_invalido_retorna_404(): void
    {
        $response = $this->getJson('/reservas/documentos/token-que-nao-existe');

        $response->assertNotFound();
    }

    public function test_cliente_final_envia_um_documento_sem_login_e_fica_vinculado_a_reserva(): void
    {
        Storage::fake('local');
        $reserva = Reserva::factory()->create();

        $response = $this->postJson("/reservas/documentos/{$reserva->documentos_token}", [
            'tipo' => 'rg',
            'arquivo' => UploadedFile::fake()->create('rg.pdf', 100, 'application/pdf'),
        ]);

        $response->assertCreated();
        $documento = ReservaDocumento::query()->where('reserva_id', $reserva->id)->where('tipo', 'rg')->firstOrFail();
        Storage::disk('local')->assertExists($documento->path);
        $this->assertSame('rg.pdf', $documento->nome_original);
    }

    public function test_reenviar_o_mesmo_tipo_de_documento_substitui_o_anterior(): void
    {
        Storage::fake('local');
        $reserva = Reserva::factory()->create();

        $this->postJson("/reservas/documentos/{$reserva->documentos_token}", [
            'tipo' => 'rg',
            'arquivo' => UploadedFile::fake()->create('rg-v1.pdf', 50, 'application/pdf'),
        ])->assertCreated();

        $this->postJson("/reservas/documentos/{$reserva->documentos_token}", [
            'tipo' => 'rg',
            'arquivo' => UploadedFile::fake()->create('rg-v2.pdf', 50, 'application/pdf'),
        ])->assertCreated();

        $this->assertSame(1, ReservaDocumento::query()->where('reserva_id', $reserva->id)->where('tipo', 'rg')->count());
        $this->assertSame('rg-v2.pdf', ReservaDocumento::query()->where('reserva_id', $reserva->id)->first()->nome_original);
    }

    public function test_enviar_os_tres_documentos_completa_a_pre_analise(): void
    {
        Storage::fake('local');
        $reserva = Reserva::factory()->create();

        foreach (ReservaDocumento::TIPOS as $tipo) {
            $this->postJson("/reservas/documentos/{$reserva->documentos_token}", [
                'tipo' => $tipo,
                'arquivo' => UploadedFile::fake()->create("{$tipo}.pdf", 50, 'application/pdf'),
            ])->assertCreated();
        }

        $this->assertTrue($reserva->refresh()->load('documentos')->preAnaliseCompleta());
    }

    public function test_tipo_de_documento_invalido_e_rejeitado(): void
    {
        Storage::fake('local');
        $reserva = Reserva::factory()->create();

        $response = $this->postJson("/reservas/documentos/{$reserva->documentos_token}", [
            'tipo' => 'selfie',
            'arquivo' => UploadedFile::fake()->create('selfie.pdf', 50, 'application/pdf'),
        ]);

        $response->assertJsonValidationErrors('tipo');
    }

    public function test_corretor_dono_pode_baixar_um_documento_recebido(): void
    {
        Storage::fake('local');
        $corretor = User::factory()->create();
        $reserva = Reserva::factory()->create(['corretor_id' => $corretor->id]);
        $documento = ReservaDocumento::factory()->create(['reserva_id' => $reserva->id, 'tipo' => 'rg']);
        Storage::disk('local')->put($documento->path, 'conteudo-fake');

        $response = $this->actingAs($corretor)->get("/reservas/{$reserva->id}/documentos/rg");

        $response->assertOk();
    }

    public function test_corretor_de_outra_reserva_nao_pode_baixar_o_documento(): void
    {
        Storage::fake('local');
        $dono = User::factory()->create();
        $outro = User::factory()->create();
        $reserva = Reserva::factory()->create(['corretor_id' => $dono->id]);
        $documento = ReservaDocumento::factory()->create(['reserva_id' => $reserva->id, 'tipo' => 'rg']);
        Storage::disk('local')->put($documento->path, 'conteudo-fake');

        $response = $this->actingAs($outro)->get("/reservas/{$reserva->id}/documentos/rg");

        $response->assertForbidden();
    }

    public function test_nao_aceita_documentos_de_reserva_que_nao_esta_mais_ativa(): void
    {
        Storage::fake('local');
        $reserva = Reserva::factory()->create(['status' => 'cancelada']);

        $response = $this->postJson("/reservas/documentos/{$reserva->documentos_token}", [
            'tipo' => 'rg',
            'arquivo' => UploadedFile::fake()->create('rg.pdf', 50, 'application/pdf'),
        ]);

        $response->assertStatus(410);
        $this->assertDatabaseCount('reserva_documentos', 0);
    }
}
