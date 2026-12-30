<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::connection('company')->hasColumn('pedidos', 'tasa')) {
            DB::connection('company')->statement(
                'ALTER TABLE pedidos MODIFY tasa DECIMAL(15,4) NULL'
            );
        }

        if (Schema::connection('company')->hasColumn('pedido_detalle', 'tasa')) {
            DB::connection('company')->statement(
                'ALTER TABLE pedido_detalle MODIFY tasa DECIMAL(15,4) NULL'
            );
        }
    }

    public function down(): void
    {
        if (Schema::connection('company')->hasColumn('pedidos', 'tasa')) {
            DB::connection('company')->statement(
                'ALTER TABLE pedidos MODIFY tasa DECIMAL(13,2) NULL'
            );
        }

        if (Schema::connection('company')->hasColumn('pedido_detalle', 'tasa')) {
            DB::connection('company')->statement(
                'ALTER TABLE pedido_detalle MODIFY tasa DECIMAL(13,2) NULL'
            );
        }
    }
};
