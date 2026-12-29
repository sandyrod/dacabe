<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('company')->table('compra_detalles', function (Blueprint $table) {
            $table->decimal('iva_porcentaje', 12, 4)->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection('company')->table('compra_detalles', function (Blueprint $table) {
            $table->dropColumn('iva_porcentaje');
        });
    }
};
