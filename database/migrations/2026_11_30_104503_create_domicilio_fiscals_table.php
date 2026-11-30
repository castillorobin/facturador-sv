<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domicilios_fiscales', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('codigo')->unique();
            $table->string('valor', 100);
            $table->timestamps();
        });

        DB::table('domicilios_fiscales')->insert([
            ['codigo' => 1, 'valor' => 'Domiciliado', 'created_at' => now(), 'updated_at' => now()],
            ['codigo' => 2, 'valor' => 'No Domiciliado', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('domicilios_fiscales');
    }
};
