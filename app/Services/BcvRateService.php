<?php

namespace App\Services;

use App\Models\Tasa;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use UnexpectedValueException;

class BcvRateService
{
    private const AUTOMATIC_USER = 'DolarApi automático';

    private const LEGACY_AUTOMATIC_USER = 'DolarApi automático (2 decimales)';

    public const PROVISIONAL_USER = 'DolarApi provisional';

    public function syncToday(): Tasa
    {
        $today = now()->toImmutable();
        $todayDate = $today->toDateString();
        $todayRate = Tasa::where('fecha', $todayDate)->first();

        if ($todayRate && ! in_array($todayRate->usuario, [
            self::AUTOMATIC_USER, self::LEGACY_AUTOMATIC_USER, self::PROVISIONAL_USER,
        ], true)) {
            return $todayRate;
        }

        try {
            $rateDate = $this->getNextBusinessDate($today);
        } catch (UnexpectedValueException $exception) {
            report($exception);
            $rateDate = null;
        }

        if ($rateDate !== null && $todayRate && $todayRate->usuario === self::AUTOMATIC_USER
            && $this->rateDate($todayRate->fecha_actualizacion) === $rateDate) {
            return $todayRate;
        }

        try {
            $officialRate = $this->fetchOfficialRateDetails($rateDate !== null && $rateDate !== $todayDate);
            $provisional = $rateDate === null || $officialRate['rate_date'] !== $rateDate;

            if ($provisional && $officialRate['rate_date'] > $todayDate) {
                $officialRate = $this->fetchOfficialRateDetails();
            }
            if ($provisional && $officialRate['rate_date'] > $todayDate) {
                throw new UnexpectedValueException('DolarApi no devolvió una tasa anterior o vigente para usar provisionalmente.');
            }
        } catch (ConnectionException|RequestException|UnexpectedValueException $exception) {
            report($exception);
            $previous = Tasa::where('fecha', '<=', $todayDate)->orderByDesc('fecha')
                ->cursor()
                ->first(function (Tasa $rate) use ($todayDate) {
                    $date = $this->rateDate($rate->fecha_actualizacion);

                    return $date === null || $date <= $todayDate;
                });
            if (! $previous) {
                throw $exception;
            }
            $officialRate = [
                'value' => (float) $previous->valor,
                'fecha_actualizacion' => $previous->fecha_actualizacion,
            ];
            $provisional = true;
        }

        if ($provisional) {
            Log::warning('La tasa BCV solicitada no está disponible; se utiliza una tasa provisional.', [
                'fecha' => $todayDate,
                'fecha_esperada' => $rateDate,
                'fecha_actualizacion' => $officialRate['fecha_actualizacion'],
            ]);
        }

        $updateData = [
            'valor' => $officialRate['value'],
            'usuario' => $provisional ? self::PROVISIONAL_USER : self::AUTOMATIC_USER,
            'fecha_actualizacion' => $officialRate['fecha_actualizacion'],
        ];

        if ($todayRate) {
            Tasa::whereKey($todayRate->id)
                ->where('usuario', $todayRate->usuario)
                ->where('valor', $todayRate->valor)
                ->where('fecha_actualizacion', $todayRate->fecha_actualizacion)
                ->update($updateData);

            return Tasa::where('fecha', $todayDate)->firstOrFail();
        }

        try {
            return Tasa::create(['fecha' => $todayDate] + $updateData);
        } catch (QueryException $exception) {
            $todayRate = Tasa::where('fecha', $todayDate)->first();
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

        while (true) {
            $holidays = config('bcv_calendar.'.$date->year);
            if (! is_array($holidays)) {
                throw new UnexpectedValueException('No está configurado el calendario bancario para '.$date->year.'.');
            }
            if (! $date->isWeekend() && ! in_array($date->toDateString(), $holidays, true)) {
                break;
            }
            $date = $date->addDay();
        }

        return $date->toDateString();
    }

    public function fetchOfficialRate(): float
    {
        return $this->fetchOfficialRateDetails()['value'];
    }

    public function fetchOfficialRateDetails(bool $latest = false): array
    {
        $response = Http::acceptJson()
            ->connectTimeout(5)
            ->timeout(10)
            ->get('https://ve.dolarapi.com/v1/dolares/oficial'.($latest ? '/ultimo' : ''))
            ->throw();

        $value = data_get($response->json(), 'promedio');
        if (! is_numeric($value) || ! is_finite((float) $value)
            || (float) $value < 0.00005 || round((float) $value, 4) > 99999999999.9999) {
            throw new UnexpectedValueException('La respuesta de DolarApi no contiene una tasa válida.');
        }

        $fechaActualizacion = data_get($response->json(), 'fechaActualizacion');
        $rateDate = $this->rateDate($fechaActualizacion);
        if ($rateDate === null) {
            throw new UnexpectedValueException('La respuesta de DolarApi no contiene una fecha de tasa válida.');
        }

        return [
            'value' => round((float) $value, 4),
            'fecha_actualizacion' => $fechaActualizacion,
            'rate_date' => $rateDate,
        ];
    }

    private function rateDate(mixed $date): ?string
    {
        if (! is_string($date)
            || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/', $date, $parts)
            || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return null;
        }

        try {
            return CarbonImmutable::parse($date)->setTimezone('America/Caracas')->toDateString();
        } catch (InvalidFormatException $exception) {
            return null;
        }
    }
}
