<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('distrito', 3)->nullable()->after('municipio');
        });

        // Normalizar municipio '0' -> '00' y distrito '00' para extranjeros si existieran
        DB::table('customers')
            ->where('departamento', '00')
            ->update(['municipio' => '00', 'distrito' => '00']);

        // Autocompletar distrito para clientes en Santa Ana Centro (02-15 -> 10)
        DB::table('customers')
            ->where('departamento', '02')
            ->where('municipio', '15')
            ->update(['distrito' => '10']);
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('distrito');
        });
    }
};
