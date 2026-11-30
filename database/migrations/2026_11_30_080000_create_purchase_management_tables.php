<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('company');

        if (!$schema->hasTable('compra_proveedores')) {
            $schema->create('compra_proveedores', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 150);
                $table->string('rif', 30)->nullable();
                $table->string('telefono', 40)->nullable();
                $table->string('email', 150)->nullable();
                $table->string('direccion', 500)->nullable();
                $table->boolean('activo')->default(true);
                $table->timestamps();

                $table->index(['activo', 'nombre']);
            });
        }

        if (!$schema->hasTable('compras')) {
            $schema->create('compras', function (Blueprint $table) {
                $table->id();
                $table->foreignId('proveedor_id')->constrained('compra_proveedores');
                $table->string('CDEPOS', 30);
                $table->date('fecha');
                $table->string('tipo_compra', 20);
                $table->string('moneda', 10)->default('USD');
                $table->string('nro_factura', 80);
                $table->string('nro_control', 80)->nullable();
                $table->text('observacion')->nullable();
                $table->string('estado', 20)->default('pendiente');
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('recibido_por')->nullable();
                $table->timestamp('recibido_at')->nullable();
                $table->timestamps();

                $table->index(['estado', 'fecha']);
                $table->index(['tipo_compra', 'fecha']);
            });
        }

        if (!$schema->hasTable('compra_detalles')) {
            $schema->create('compra_detalles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('compra_id')->constrained('compras')->cascadeOnDelete();
                $table->string('codigo', 30);
                $table->string('descripcion', 200);
                $table->decimal('cantidad', 14, 3);
                $table->decimal('unidades_caja', 14, 3)->nullable();
                $table->decimal('costo_unitario', 14, 4)->nullable();
                $table->timestamps();

                $table->index(['compra_id', 'codigo']);
            });
        }
    }

    public function down(): void
    {
        Schema::connection('company')->dropIfExists('compra_detalles');
        Schema::connection('company')->dropIfExists('compras');
        Schema::connection('company')->dropIfExists('compra_proveedores');
    }
};
