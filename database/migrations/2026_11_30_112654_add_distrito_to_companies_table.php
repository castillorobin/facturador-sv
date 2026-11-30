<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('distrito', 2)->nullable()->after('municipio');
            $table->string('tipo_regimen', 10)->nullable()->after('desc_actividad');
        });

        // Autocompletar distrito para empresas ubicadas en municipios de distrito único (ej. Santa Ana Centro -> 10)
        DB::table('companies')
            ->where('departamento', '02')
            ->where('municipio', '15')
            ->update(['distrito' => '10']);
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['distrito', 'tipo_regimen']);
        });
    }
};
