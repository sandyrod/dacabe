<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection('company')->hasColumn('tasas', 'fecha_actualizacion')) {
            Schema::connection('company')->table('tasas', function (Blueprint $table) {
                $table->string('fecha_actualizacion', 40)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::connection('company')->hasColumn('tasas', 'fecha_actualizacion')) {
            Schema::connection('company')->table('tasas', function (Blueprint $table) {
                $table->dropColumn('fecha_actualizacion');
            });
        }
    }
};
