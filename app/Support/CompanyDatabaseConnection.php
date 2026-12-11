<?php

namespace App\Support;

use App\Models\Company;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CompanyDatabaseConnection
{
    public function configure(?Company $company): void
    {
        $localDatabase = app()->environment('local') ? env('DB_COMPANY_DATABASE') : null;
        $database = $localDatabase ?: optional($company)->db_name;

        if (!$database) {
            throw new RuntimeException('No se pudo determinar la base de datos de la empresa.');
        }

        config(['database.connections.company.database' => $database]);

        DB::purge('company');
        DB::reconnect('company');
    }
}
