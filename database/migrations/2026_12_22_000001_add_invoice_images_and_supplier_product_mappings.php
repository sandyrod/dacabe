<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('company');

        if ($schema->hasTable('compras') && ! $schema->hasColumn('compras', 'factura_imagen_path')) {
            $schema->table('compras', function (Blueprint $table) {
                $table->string('factura_imagen_path', 500)->nullable();
            });
        }

        if (! $schema->hasTable('compra_proveedor_productos')) {
            $schema->create('compra_proveedor_productos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('proveedor_id')->constrained('compra_proveedores')->cascadeOnDelete();
                $table->string('codigo_proveedor', 100);
                $table->string('codigo_inven', 30);
                $table->timestamps();

                $table->unique(['proveedor_id', 'codigo_proveedor'], 'compra_proveedor_codigo_unique');
                $table->index('codigo_inven');
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('company');
        $schema->dropIfExists('compra_proveedor_productos');

        if ($schema->hasTable('compras') && $schema->hasColumn('compras', 'factura_imagen_path')) {
            $schema->table('compras', function (Blueprint $table) {
                $table->dropColumn('factura_imagen_path');
            });
        }
    }
};
