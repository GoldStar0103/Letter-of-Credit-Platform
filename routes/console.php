<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('reservas:expirar')->everyMinute();

// A carga semanal de cartas NÃO é agendada: o cliente confirmou que ela
// mesma, como admin, sobe o arquivo toda semana pela tela em
// /admin/importacoes (ver ImportacaoController), que já roda o
// `cartas:import` na hora do upload.
