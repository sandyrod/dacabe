<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class OpenRouterInvoiceOcr
{
    public function models(): array
    {
        return Cache::remember('openrouter_invoice_models', 300, function () {
            $response = Http::connectTimeout(10)->timeout(30)
                ->get('https://openrouter.ai/api/v1/models', ['input_modalities' => 'image']);

            if (! $response->successful() || ! is_array($response->json('data'))) {
                throw new RuntimeException('No se pudo consultar el catálogo de modelos de OpenRouter.');
            }

            $models = [];
            foreach ($response->json('data') as $model) {
                if (! is_array($model)
                    || ! is_string($model['id'] ?? null)
                    || ! is_string($model['name'] ?? null)
                    || ! is_array($model['architecture']['input_modalities'] ?? null)
                    || ! is_array($model['architecture']['output_modalities'] ?? null)
                    || ! in_array('image', $model['architecture']['input_modalities'] ?? [], true)
                    || ! in_array('text', $model['architecture']['input_modalities'] ?? [], true)
                    || ! in_array('text', $model['architecture']['output_modalities'] ?? [], true)
                    || ! is_array($model['pricing'] ?? null)) {
                    continue;
                }

                $models[] = [
                    'id' => $model['id'],
                    'name' => $model['name'],
                    'pricing' => $model['pricing'],
                ];
            }

            return $models;
        });
    }

    public function analyze(UploadedFile $file, string $model): array
    {
        $key = (string) config('services.openrouter.api_key');
        if ($key === '') {
            throw new RuntimeException('OpenRouter API no está configurado.');
        }

        if (! collect($this->models())->contains('id', $model)) {
            throw ValidationException::withMessages([
                'ocr_model' => 'El modelo configurado ya no está disponible o no es compatible con imágenes. Solicita actualizar la configuración de OCR.',
            ]);
        }

        $response = Http::connectTimeout(10)->timeout(180)->withToken($key)
            ->post('https://openrouter.ai/api/v1/chat/completions', [
                'model' => $model,
                'messages' => [[
                    'role' => 'user',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => 'Extrae la información de esta factura de proveedor. Devuelve únicamente un objeto JSON con las claves fecha, nro_factura, nro_control, proveedor_nombre e items. Fecha en formato YYYY-MM-DD si es posible. items es una lista de objetos con codigo_proveedor, descripcion, cantidad y costo_unitario. Todos los valores excepto items deben ser cadenas. No inventes valores; usa cadena vacía si son desconocidos. Conserva códigos y descripciones tal como aparecen. Los importes y cantidades deben ser cadenas numéricas sin símbolos de moneda. El número de control debe estar identificado explícitamente como control.',
                        ],
                        [
                            'type' => 'image_url',
                            'image_url' => ['url' => 'data:'.$file->getMimeType().';base64,'.base64_encode($file->get())],
                        ],
                    ],
                ]],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('OpenRouter respondió con HTTP '.$response->status().'.', $response->status());
        }

        $content = $response->json('choices.0.message.content');
        if (! is_string($content) || trim($content) === '') {
            throw new RuntimeException('OpenRouter devolvió una respuesta vacía o no válida.');
        }
        $content = trim($content);
        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $content, $matches)) {
            $content = $matches[1];
        }

        try {
            $result = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new RuntimeException('OpenRouter devolvió datos que no son JSON válido.', 0, $exception);
        }

        if (! is_array($result) || ! is_array($result['items'] ?? null)
            || ! array_is_list($result['items'])
            || ! $this->hasStringFields($result, ['fecha', 'nro_factura', 'nro_control', 'proveedor_nombre'])) {
            throw new RuntimeException('OpenRouter devolvió una estructura de factura no válida.');
        }

        foreach ($result['items'] as $item) {
            if (! is_array($item) || ! $this->hasStringFields($item, ['codigo_proveedor', 'descripcion', 'cantidad', 'costo_unitario'])) {
                throw new RuntimeException('OpenRouter devolvió una línea de producto no válida.');
            }
        }

        return $result;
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
