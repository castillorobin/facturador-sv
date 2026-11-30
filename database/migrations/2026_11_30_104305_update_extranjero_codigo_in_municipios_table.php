<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
    {
        DB::table('municipios')
            ->where('departamento_codigo', '00')
            ->where('codigo', '0')
            ->update(['codigo' => '00', 'valor' => 'Otro (Para extranjeros)']);
    }

    public function down(): void
    {
        DB::table('municipios')
            ->where('departamento_codigo', '00')
            ->where('codigo', '00')
            ->update(['codigo' => '0', 'valor' => 'Extranjero']);
    }
};
