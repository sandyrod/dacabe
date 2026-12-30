<?php

namespace App\Console\Commands;

use App\Services\BcvRateService;
use Illuminate\Console\Command;

class SyncBcvRate extends Command
{
    protected $signature = 'tasa:bcv:sync';

    protected $description = 'Obtener y guardar automáticamente la tasa BCV del día';

    public function handle(BcvRateService $bcvRateService): int
    {
        $rate = $bcvRateService->syncToday();
        $this->info('Tasa BCV del día: '.number_format((float) $rate->valor, 4, ',', '.'));

        return self::SUCCESS;
    }
}
