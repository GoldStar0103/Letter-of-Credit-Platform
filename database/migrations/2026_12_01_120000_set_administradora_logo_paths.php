<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * @var array<string, string>
     */
    private array $logosPorSlug = [
        'remaza' => 'images/administradoras/remaza.png',
        'santander' => 'images/administradoras/santander.png',
        'cnp-embracon' => 'images/administradoras/cnp-embracon.png',
        'ancora' => 'images/administradoras/ancora.png',
        'ademicon' => 'images/administradoras/ademicon.png',
        'itau' => 'images/administradoras/itau.png',
        'servopa' => 'images/administradoras/servopa.png',
        'volkswagem-embracon' => 'images/administradoras/volkswagem-embracon.png',
        'embracon' => 'images/administradoras/embracon.png',
        'porto-seguro' => 'images/administradoras/porto-seguro.png',
        'bradesco' => 'images/administradoras/bradesco.png',
        'banco-do-brasil' => 'images/administradoras/banco-do-brasil.png',
        'rodobens' => 'images/administradoras/rodobens.png',
        'hs-consorcios' => 'images/administradoras/hs-consorcios.png',
        'yamaha' => 'images/administradoras/yamaha.png',
        'mycon' => 'images/administradoras/mycon.png',
        'zema' => 'images/administradoras/zema.png',
        'sicoob' => 'images/administradoras/sicoob.png',
        'evoy' => 'images/administradoras/evoy.png',
        'sicredi' => 'images/administradoras/sicredi.png',
        'racon' => 'images/administradoras/racon.png',
        'magalu' => 'images/administradoras/magalu.png',
        'gazin' => 'images/administradoras/gazin.png',
        'serello' => 'images/administradoras/serello.png',
    ];

    public function up(): void
    {
        foreach ($this->logosPorSlug as $slug => $logoPath) {
            DB::table('administradoras')->where('slug', $slug)->update(['logo_path' => $logoPath]);
        }
    }

    public function down(): void
    {
        DB::table('administradoras')->whereIn('slug', array_keys($this->logosPorSlug))->update(['logo_path' => null]);
    }
};
