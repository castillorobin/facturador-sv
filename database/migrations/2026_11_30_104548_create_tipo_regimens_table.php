<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipos_regimen', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 10)->unique();
            $table->string('valor', 255);
            $table->timestamps();
        });

        DB::table('tipos_regimen')->insert([
            ['codigo' => 'EX-1', 'valor' => 'Exportación Definitiva', 'created_at' => now(), 'updated_at' => now()],
            ['codigo' => 'EX-2', 'valor' => 'Exportación Temporal', 'created_at' => now(), 'updated_at' => now()],
            ['codigo' => 'EX-3', 'valor' => 'Re-Exportación', 'created_at' => now(), 'updated_at' => now()],
            ['codigo' => 'TA-1', 'valor' => 'Tránsito Aduanero', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('tipos_regimen');
    }
};
