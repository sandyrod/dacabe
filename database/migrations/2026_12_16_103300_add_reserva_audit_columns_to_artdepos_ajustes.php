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
            return;
        }

        $addReservaAnterior = !$schema->hasColumn('artdepos_ajustes', 'reserva_anterior');
        $addReservaNueva = !$schema->hasColumn('artdepos_ajustes', 'reserva_nueva');

        if ($addReservaAnterior || $addReservaNueva) {
            $schema->table('artdepos_ajustes', function (Blueprint $table) use ($addReservaAnterior, $addReservaNueva) {
                if ($addReservaAnterior) {
                    $table->decimal('reserva_anterior', 15, 3)->nullable()->after('existencia_nueva');
                }
                if ($addReservaNueva) {
                    $table->decimal('reserva_nueva', 15, 3)->nullable()->after('reserva_anterior');
                }
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('company');

        if (!$schema->hasTable('artdepos_ajustes')) {
            return;
        }

        $columns = [];
        foreach (['reserva_anterior', 'reserva_nueva'] as $column) {
            if ($schema->hasColumn('artdepos_ajustes', $column)) {
                $columns[] = $column;
            }
        }

        if ($columns) {
            $schema->table('artdepos_ajustes', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
