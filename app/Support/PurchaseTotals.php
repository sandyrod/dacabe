<?php

namespace App\Support;

class PurchaseTotals
{
    public static function calculate(iterable $items): array
    {
        $base = 0;
        $iva = 0;
        $count = 0;
        $incomplete = false;

        foreach ($items as $item) {
            $count++;
            if ($item->costo_unitario === null) {
                $incomplete = true;
                continue;
            }

            $lineBase = (float) $item->cantidad * (float) $item->costo_unitario;
            $base += $lineBase;
            if ($item->iva_porcentaje === null) {
                $incomplete = true;
            } else {
                $iva += $lineBase * (float) $item->iva_porcentaje / 100;
            }
        }

        $base = round($base, 2);
        $iva = round($iva, 2);

        return [
            'items' => $count,
            'base' => $base,
            'iva' => $iva,
            'total' => round($base + $iva, 2),
            'incomplete' => $incomplete,
        ];
    }
}
