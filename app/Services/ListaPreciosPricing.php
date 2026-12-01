<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class ListaPreciosPricing
{
    public function getPricingContext(float $recargo): array
    {
        $grupoNacional = DB::connection('company')->table('GRUPO')
            ->where('DGRUPO', 'like', '%NACIONAL%')
            ->value('CGRUPO');

        return [
            'recargo' => $recargo,
            'grupo_nacional' => $grupoNacional,
        ];
    }

    public function getPriceExpressions(array $pricing, bool $includeTax = true): array
    {
        $recargo = (float) $pricing['recargo'];
        $grupoNacional = $pricing['grupo_nacional'];
        $precioDivisaBase = $recargo > 0
            ? '(CASE WHEN COALESCE(i.BASE3, 0) > 0 THEN i.BASE3 ELSE i.BASE1 + (i.BASE1 * ' . $recargo . ' / 100) END)'
            : 'i.BASE1';
        $precioBsBase = $recargo > 0
            ? '(CASE WHEN COALESCE(i.BASE4, 0) > 0 THEN i.BASE4 ELSE i.BASE2 + (i.BASE2 * ' . $recargo . ' / 100) END)'
            : 'i.BASE2';
        if ($grupoNacional) {
            $grupoNacionalSql = addslashes($grupoNacional);
            $precioDivisaBase = "(CASE WHEN i.CGRUPO = '" . $grupoNacionalSql . "' THEN i.BASE1 ELSE " . $precioDivisaBase . ' END)';
            $precioBsBase = "(CASE WHEN i.CGRUPO = '" . $grupoNacionalSql . "' THEN i.BASE2 ELSE " . $precioBsBase . ' END)';
        }

        $factorIva = $includeTax
            ? '(1 + (CASE WHEN COALESCE(i.IMPUEST, 0) > 0 THEN i.IMPUEST ELSE 0 END / 100))'
            : '1';

        return [
            'precio_ref1' => '(' . $precioDivisaBase . ' * ' . $factorIva . ')',
            'precio_ref2' => '(' . $precioBsBase . ' * ' . $factorIva . ')',
        ];
    }
}
