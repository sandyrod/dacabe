<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AzureInvoiceOcr
{
    private const API_VERSION = '2024-11-30';

    public function analyze(UploadedFile $file): array
    {
        $endpoint = rtrim((string) config('services.azure_document_intelligence.endpoint'), '/');
        $key = (string) config('services.azure_document_intelligence.key');
        if ($endpoint === '' || $key === '') {
            throw new RuntimeException('Azure AI Document Intelligence no está configurado.');
        }
        $endpointParts = parse_url($endpoint);
        if (($endpointParts['scheme'] ?? null) !== 'https' || empty($endpointParts['host'])) {
            throw new RuntimeException('El endpoint de Azure debe usar HTTPS y un host válido.');
        }

        $headers = ['Ocp-Apim-Subscription-Key' => $key];
        $url = $endpoint.'/documentintelligence/documentModels/prebuilt-invoice:analyze?api-version='.self::API_VERSION;
        $response = Http::timeout(30)
            ->withHeaders($headers)
            ->withBody($file->get(), 'application/octet-stream')
            ->post($url);

        if ($response->status() !== 202) {
            throw new RuntimeException('Azure no aceptó la factura para su análisis.');
        }

        $operationUrl = $response->header('Operation-Location');
        $this->assertOperationUrl($endpoint, $operationUrl);

        $deadline = microtime(true) + 45;
        while (microtime(true) < $deadline) {
            $result = Http::connectTimeout(5)->timeout(10)->withHeaders($headers)->get($operationUrl);
            if (! $result->successful()) {
                throw new RuntimeException('Azure no pudo completar el análisis de la factura.');
            }

            $payload = $result->json();
            $status = strtolower((string) data_get($payload, 'status'));
            if ($status === 'succeeded') {
                $analysis = data_get($payload, 'analyzeResult');
                if (! is_array($analysis)) {
                    throw new RuntimeException('Azure devolvió una respuesta de análisis no válida.');
                }

                return $this->normalize($analysis);
            }
            if ($status === 'failed') {
                throw new RuntimeException('Azure no pudo reconocer el contenido de la factura.');
            }
            if (! in_array($status, ['notstarted', 'running'], true)) {
                throw new RuntimeException('Azure devolvió un estado de análisis no válido.');
            }

            $retryAfter = $result->header('Retry-After');
            $waitSeconds = is_numeric($retryAfter) ? min(3, max(1, (int) $retryAfter)) : 1;
            sleep($waitSeconds);
        }

        throw new RuntimeException('Azure tardó demasiado en analizar la factura.');
    }

    private function assertOperationUrl(string $endpoint, ?string $operationUrl): void
    {
        $expected = parse_url($endpoint);
        $actual = $operationUrl ? parse_url($operationUrl) : false;

        if (
            ! $expected
            || ! $actual
            || ($actual['scheme'] ?? null) !== 'https'
            || strtolower($actual['host'] ?? '') !== strtolower($expected['host'] ?? '')
            || ($actual['port'] ?? 443) !== ($expected['port'] ?? 443)
            || isset($actual['user'])
            || isset($actual['pass'])
            || empty($actual['path'])
        ) {
            throw new RuntimeException('Azure devolvió una ubicación de análisis no válida.');
        }
    }

    private function normalize(array $analysis): array
    {
        $fields = data_get($analysis, 'documents.0.fields', []);
        $items = data_get($fields, 'Items.valueArray', []);

        return [
            'fecha' => $this->fieldValue($fields['InvoiceDate'] ?? null, ['valueDate', 'valueString']),
            'nro_factura' => $this->fieldValue($fields['InvoiceId'] ?? null, ['valueString']),
            'nro_control' => $this->extractControlNumber((string) data_get($analysis, 'content', '')),
            'proveedor_nombre' => $this->fieldValue($fields['VendorName'] ?? null, ['valueString']),
            'items' => array_values(array_map(function ($item) {
                $itemFields = data_get($item, 'valueObject', []);

                return [
                    'codigo_proveedor' => $this->fieldValue(
                        $itemFields['ProductCode'] ?? $itemFields['ProductId'] ?? null,
                        ['valueString']
                    ),
                    'descripcion' => $this->fieldValue($itemFields['Description'] ?? null, ['valueString']),
                    'cantidad' => $this->fieldValue($itemFields['Quantity'] ?? null, ['valueNumber', 'valueInteger']),
                    'costo_unitario' => $this->currencyValue($itemFields['UnitPrice'] ?? null),
                ];
            }, is_array($items) ? $items : [])),
        ];
    }

    private function fieldValue(?array $field, array $valueKeys): ?string
    {
        if (! $field) {
            return null;
        }

        foreach ($valueKeys as $key) {
            if (isset($field[$key]) && is_scalar($field[$key])) {
                return trim((string) $field[$key]) ?: null;
            }
        }

        return isset($field['content']) ? trim((string) $field['content']) ?: null : null;
    }

    private function currencyValue(?array $field): ?string
    {
        $amount = data_get($field, 'valueCurrency.amount');

        if (is_numeric($amount)) {
            return (string) $amount;
        }

        return $this->fieldValue($field, ['valueNumber']);
    }

    private function extractControlNumber(string $content): ?string
    {
        $pattern = '/\b(?:(?:n(?:[úu]mero|ro\.?|o\.?)?|n\s*[º°])\s*(?:de\s*)?control|control\s*(?:n(?:[úu]mero|ro\.?|o\.?)?)?)\s*[:#.-]?\s*([A-Z0-9][A-Z0-9\-\/]{1,79})/iu';

        return preg_match($pattern, $content, $matches) ? trim($matches[1]) : null;
    }
}
