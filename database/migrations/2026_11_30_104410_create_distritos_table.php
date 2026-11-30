<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up(): void
    {
        Schema::create('distritos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 10);
            $table->string('valor', 255);
            $table->string('departamento_codigo', 10);
            $table->string('municipio_codigo', 10);
            $table->foreignId('municipio_id')
                ->nullable()
                ->constrained('municipios')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['departamento_codigo', 'municipio_codigo'], 'idx_distritos_depto_muni');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distritos');
    }
};
