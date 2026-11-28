<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::connection('company')->hasColumn('pagos', 'saldos_actualizados')) {
            Schema::connection('company')->table('pagos', function (Blueprint $table) {
                $table->boolean('saldos_actualizados')->default(false);
            });
        }
    }

    public function down(): void
    {
        if (Schema::connection('company')->hasColumn('pagos', 'saldos_actualizados')) {
            Schema::connection('company')->table('pagos', function (Blueprint $table) {
                $table->dropColumn('saldos_actualizados');
            });
        }
    }
};