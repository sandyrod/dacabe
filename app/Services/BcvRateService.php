<?php

namespace App\Services;

use App\Models\Tasa;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class BcvRateService
{
    private const AUTOMATIC_USER = 'DolarApi automático';

    private const LEGACY_AUTOMATIC_USER = 'DolarApi automático (2 decimales)';

    public function syncToday(): Tasa
    {
        $today = now()->toImmutable();
        $rateDate = $this->getNextBusinessDate($today);
        $todayRate = Tasa::where('fecha', $rateDate)->first();

        if ($todayRate && $todayRate->usuario !== self::LEGACY_AUTOMATIC_USER) {
            return $todayRate;
        }

        $officialRate = $this->fetchOfficialRateDetails();
        $value = $officialRate['value'];
        $updateData = [
            'valor' => $value,
            'usuario' => self::AUTOMATIC_USER,
            'fecha_actualizacion' => $officialRate['fecha_actualizacion'],
        ];

        if ($todayRate) {
            Tasa::whereKey($todayRate->id)
                ->update($updateData);

            return Tasa::where('fecha', $rateDate)->firstOrFail();
        }

        try {
            return Tasa::create([
                'fecha' => $rateDate,
                'valor' => $value,
                'usuario' => self::AUTOMATIC_USER,
                'fecha_actualizacion' => $officialRate['fecha_actualizacion'],
            ]);
        } catch (QueryException $exception) {
            $todayRate = Tasa::where('fecha', $rateDate)->first();
            if ($todayRate) {
                return $todayRate;
            }

            throw $exception;
        }
    }

    public function getNextBusinessDate(CarbonImmutable|string $date): string
    {
        $date = $date instanceof CarbonImmutable
            ? $date
            : CarbonImmutable::parse($date);

        while ($date->isWeekend()) {
            $date = $date->addDay();
        }

        return $date->toDateString();
    }

    public function fetchOfficialRate(): float
    {
        return $this->fetchOfficialRateDetails()['value'];
    }

    public function fetchOfficialRateDetails(): array
    {
        $response = Http::acceptJson()
            ->connectTimeout(5)
            ->timeout(10)
            ->get('https://ve.dolarapi.com/v1/dolares/oficial')
            ->throw();

        $value = data_get($response->json(), 'promedio');
        if (! is_numeric($value) || ! is_finite((float) $value)
            || (float) $value < 0.00005 || round((float) $value, 4) > 99999999999.9999) {
            throw new UnexpectedValueException('La respuesta de DolarApi no contiene una tasa válida.');
        }

        $fechaActualizacion = data_get($response->json(), 'fechaActualizacion');

        return [
            'value' => round((float) $value, 4),
            'fecha_actualizacion' => is_string($fechaActualizacion) && $fechaActualizacion !== ''
                ? $fechaActualizacion
                : null,
        ];
    }
}
