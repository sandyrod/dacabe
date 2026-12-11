<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('company');

        if (!$schema->hasTable('artdepos_ajustes')) {
            $schema->create('artdepos_ajustes', function (Blueprint $table) {
                $table->id();
                $table->string('codigo', 30);
                $table->string('descripcion', 200);
                $table->string('cdepos', 30);
                $table->string('operacion', 20);
                $table->string('concepto', 150);
                $table->decimal('cantidad_delta', 15, 3);
                $table->decimal('existencia_anterior', 15, 3);
                $table->decimal('existencia_nueva', 15, 3);
                $table->unsignedBigInteger('responsable_id')->nullable();
                $table->string('responsable_nombre', 255);
                $table->string('responsable_email', 255)->nullable();
                $table->text('observaciones')->nullable();
                $table->timestamps();

                $table->index(['codigo', 'created_at'], 'artdepos_ajustes_codigo_fecha_idx');
                $table->index(['cdepos', 'created_at'], 'artdepos_ajustes_deposito_fecha_idx');
                $table->index(['responsable_id', 'created_at'], 'artdepos_ajustes_responsable_fecha_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::connection('company')->dropIfExists('artdepos_ajustes');
    }
};
