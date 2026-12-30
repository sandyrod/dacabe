<?php

namespace App\Services;

use App\Exceptions\GeminiRateLimitException;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiInvoiceOcr
{
    public function analyze(UploadedFile $file): array
    {
        $primaryModel = (string) config('services.gemini.model', 'gemini-4-hydrogen');

        try {
            return $this->analyzeWithModel($file, $primaryModel);
        } catch (RuntimeException $exception) {
            $fallbackModel = (string) config('services.gemini.fallback_model', 'gemini-3.5-flash-lite');
            if ($exception->getCode() !== 503 || $fallbackModel === '' || $fallbackModel === $primaryModel) {
                throw $exception;
            }

            $extracted = $this->analyzeWithModel($file, $fallbackModel);
            $extracted['ocr_fallback_used'] = true;

            return $extracted;
        }
    }

    private function analyzeWithModel(UploadedFile $file, string $model): array
    {
        $key = (string) config('services.gemini.api_key');
        if ($key === '') {
            throw new RuntimeException('Gemini API no está configurado.');
        }
        if (! preg_match('/^[a-zA-Z0-9._-]+$/', $model)) {
            throw new RuntimeException('El modelo de Gemini configurado no es válido.');
        }

        $response = Http::connectTimeout(10)
            ->timeout(180)
            ->retry(2, 750, function ($exception) {
                return $exception instanceof RequestException
                    && $exception->response->status() === 503;
            }, false)
            ->withHeaders([
                'x-goog-api-key' => $key,
                'Api-Revision' => '2026-05-20',
            ])
            ->post('https://generativelanguage.googleapis.com/v1beta/interactions', [
                'model' => $model,
                'store' => false,
                'input' => [
                    [
                        'type' => 'text',
                        'text' => 'Extrae la información de esta factura de proveedor. Devuelve la fecha en formato YYYY-MM-DD si es posible; no inventes valores. El número de control debe ser el número identificado explícitamente como control. Incluye una línea por producto y conserva sus códigos y descripciones tal como aparecen. Para valores desconocidos usa cadena vacía. Los importes y cantidades deben ser cadenas numéricas sin símbolos de moneda.',
                    ],
                    [
                        'type' => 'image',
                        'data' => base64_encode($file->get()),
                        'mime_type' => $file->getMimeType(),
                    ],
                ],
                'response_format' => [
                    'type' => 'text',
                    'mime_type' => 'application/json',
                    'schema' => [
                        'type' => 'object',
                        'properties' => [
                            'fecha' => ['type' => 'string'],
                            'nro_factura' => ['type' => 'string'],
                            'nro_control' => ['type' => 'string'],
                            'proveedor_nombre' => ['type' => 'string'],
                            'items' => [
                                'type' => 'array',
                                'items' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'codigo_proveedor' => ['type' => 'string'],
                                        'descripcion' => ['type' => 'string'],
                                        'cantidad' => ['type' => 'string'],
                                        'costo_unitario' => ['type' => 'string'],
                                    ],
                                    'required' => [
                                        'codigo_proveedor',
                                        'descripcion',
                                        'cantidad',
                                        'costo_unitario',
                                    ],
                                ],
                            ],
                        ],
                        'required' => [
                            'fecha',
                            'nro_factura',
                            'nro_control',
                            'proveedor_nombre',
                            'items',
                        ],
                    ],
                ],
            ]);

        if (! $response->successful()) {
            if ($response->status() === 429) {
                throw new GeminiRateLimitException($this->retryAfterSeconds($response));
            }

            $apiStatus = $response->json('error.status');
            $statusDetail = is_string($apiStatus) && $apiStatus !== '' ? ' ('.$apiStatus.')' : '';

            throw new RuntimeException(
                'Gemini API respondió con HTTP '.$response->status().$statusDetail.'.',
                $response->status()
            );
        }
        if ($response->json('status') !== 'completed') {
            throw new RuntimeException('Gemini no completó el análisis de la factura.');
        }

        $output = $this->outputText($response->json());
        if (! is_string($output) || trim($output) === '') {
            throw new RuntimeException('Gemini devolvió una respuesta vacía o no válida.');
        }

        try {
            $extracted = json_decode($output, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new RuntimeException('Gemini devolvió datos que no son JSON válido.', 0, $exception);
        }

        if (
            ! is_array($extracted)
            || ! is_array($extracted['items'] ?? null)
            || ! $this->hasStringFields($extracted, ['fecha', 'nro_factura', 'nro_control', 'proveedor_nombre'])
        ) {
            throw new RuntimeException('Gemini devolvió una estructura de factura no válida.');
        }

        foreach ($extracted['items'] as $item) {
            if (
                ! is_array($item)
                || ! $this->hasStringFields($item, [
                    'codigo_proveedor',
                    'descripcion',
                    'cantidad',
                    'costo_unitario',
                ])
            ) {
                throw new RuntimeException('Gemini devolvió una línea de producto no válida.');
            }
        }

        return $extracted;
    }

    private function outputText($payload): ?string
    {
        if (!is_array($payload)) {
            return null;
        }

        $steps = $payload['steps'] ?? null;
        if (is_array($steps)) {
            for ($i = count($steps) - 1; $i >= 0; $i--) {
                $step = $steps[$i];
                if (!is_array($step) || ($step['type'] ?? null) !== 'model_output') {
                    continue;
                }

                $blocks = $step['content'] ?? null;
                if (!is_array($blocks)) {
                    return null;
                }
                $parts = [];
                for ($j = count($blocks) - 1; $j >= 0; $j--) {
                    $block = $blocks[$j];
                    if (!is_array($block) || ($block['type'] ?? null) !== 'text' || !is_string($block['text'] ?? null)) {
                        break;
                    }
                    array_unshift($parts, $block['text']);
                }

                return implode('', $parts);
            }
        }

        return is_string($payload['output_text'] ?? null) ? $payload['output_text'] : null;
    }

    private function retryAfterSeconds($response): ?int
    {
        $retryAfter = trim((string) $response->header('Retry-After'));
        if ($retryAfter !== '') {
            if (is_numeric($retryAfter)) {
                return max(1, (int) ceil((float) $retryAfter));
            }

            $retryAt = strtotime($retryAfter);
            if ($retryAt !== false) {
                return max(1, $retryAt - time());
            }
        }

        $details = $response->json('error.details', []);
        if (! is_array($details)) {
            return null;
        }

        foreach ($details as $detail) {
            $delay = is_array($detail) ? ($detail['retryDelay'] ?? null) : null;
            if (is_string($delay) && preg_match('/^(\d+(?:\.\d+)?)s$/', trim($delay), $matches)) {
                return max(1, (int) ceil((float) $matches[1]));
            }
        }

        return null;
    }

    private function hasStringFields(array $data, array $fields): bool
    {
        foreach ($fields as $field) {
            if (! isset($data[$field]) || ! is_string($data[$field])) {
                return false;
            }
        }

        return true;
    }
}
