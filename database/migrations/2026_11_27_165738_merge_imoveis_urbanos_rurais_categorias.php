<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The client confirmed urbano vs rural is not a property of the carta —
 * it's a rule of the administradora (see the sibling migration that adds
 * aceita_imovel_urbano/aceita_imovel_rural to administradoras). So the two
 * separate "Imóveis Urbanos"/"Imóveis Rurais" categories collapse into one
 * "Imóveis", and any carta already flagged for review only because of this
 * ambiguity is resolved automatically.
 */
return new class extends Migration
{
    public function up(): void
    {
        $agora = now();

        DB::table('categorias')->updateOrInsert(
            ['slug' => 'imoveis'],
            ['nome' => 'Imóveis', 'created_at' => $agora, 'updated_at' => $agora]
        );
        $imoveisId = DB::table('categorias')->where('slug', 'imoveis')->value('id');

        $antigasIds = DB::table('categorias')
            ->whereIn('slug', ['imoveis-urbanos', 'imoveis-rurais'])
            ->pluck('id');

        DB::table('cartas')->whereIn('categoria_id', $antigasIds)->update(['categoria_id' => $imoveisId]);
        DB::table('categorias')->whereIn('slug', ['imoveis-urbanos', 'imoveis-rurais'])->delete();

        DB::table('cartas')
            ->whereIn('categoria_bruta', ['Imóvel', 'Imóveis'])
            ->whereNull('categoria_id')
            ->update(['categoria_id' => $imoveisId, 'precisa_revisao' => false]);
    }

    /**
     * Best-effort only: recreates the two old categories (empty) but cannot
     * un-merge which cartas were urbano vs rural, since that split was
     * never recorded per carta in the first place.
     */
    public function down(): void
    {
        $agora = now();

        DB::table('categorias')->updateOrInsert(
            ['slug' => 'imoveis-urbanos'],
            ['nome' => 'Imóveis Urbanos', 'created_at' => $agora, 'updated_at' => $agora]
        );
        DB::table('categorias')->updateOrInsert(
            ['slug' => 'imoveis-rurais'],
            ['nome' => 'Imóveis Rurais', 'created_at' => $agora, 'updated_at' => $agora]
        );
    }
};
