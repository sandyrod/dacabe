<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected $connection = 'company';

    public function up(): void
    {
        DB::connection('company')->statement('ALTER TABLE tasas MODIFY valor DECIMAL(15,4) NOT NULL');

        DB::connection('company')->table('tasas')
            ->where('fecha', now()->toDateString())
            ->where('usuario', 'DolarApi automático')
            ->update(['usuario' => 'DolarApi automático (2 decimales)']);
    }

    public function down(): void
    {
        DB::connection('company')->table('tasas')
            ->where('usuario', 'DolarApi automático (2 decimales)')
            ->update(['usuario' => 'DolarApi automático']);

        DB::connection('company')->statement('ALTER TABLE tasas MODIFY valor DECIMAL(13,2) NOT NULL');
    }
};
