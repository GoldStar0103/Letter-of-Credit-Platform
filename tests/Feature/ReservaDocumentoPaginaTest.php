<?php

namespace Tests\Feature;

use App\Models\Reserva;
use App\Models\ReservaDocumento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReservaDocumentoPaginaTest extends TestCase
{
    use RefreshDatabase;

    public function test_pagina_do_link_mostra_formulario_e_pendencias_sem_login(): void
    {
        $reserva = Reserva::factory()->create();
        ReservaDocumento::factory()->create(['reserva_id' => $reserva->id, 'tipo' => 'rg']);

        $response = $this->get("/reservas/documentos/{$reserva->documentos_token}");

        $response->assertOk();
        $response->assertViewIs('reservas.documentos.show');
        $response->assertSee('RG');
        $response->assertSee('Comprovante de renda');
    }

    public function test_envio_pelo_formulario_redireciona_com_mensagem_de_sucesso(): void
    {
        Storage::fake('local');
        $reserva = Reserva::factory()->create();

        $response = $this->post("/reservas/documentos/{$reserva->documentos_token}", [
            'tipo' => 'rg',
            'arquivo' => UploadedFile::fake()->create('rg.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect(route('reservas.documentos.show', $reserva->documentos_token));
        $response->assertSessionHas('status');
        $this->assertDatabaseHas('reserva_documentos', ['reserva_id' => $reserva->id, 'tipo' => 'rg']);
    }

    public function test_envio_pelo_formulario_com_tipo_invalido_mostra_erro_de_validacao(): void
    {
        Storage::fake('local');
        $reserva = Reserva::factory()->create();

        $response = $this->post("/reservas/documentos/{$reserva->documentos_token}", [
            'tipo' => 'selfie',
            'arquivo' => UploadedFile::fake()->create('selfie.pdf', 50, 'application/pdf'),
        ]);

        $response->assertSessionHasErrors('tipo');
    }
}
