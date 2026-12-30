<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class OcrSettings
{
    public function model(): string
    {
        $model = DB::table('ocr_settings')->where('id', 1)->value('openrouter_model');

        return $model ?? (string) config('services.openrouter.model', 'openrouter/free');
    }

    public function setModel(string $model): void
    {
        DB::table('ocr_settings')->upsert([
            'id' => 1,
            'openrouter_model' => $model,
            'created_at' => now(),
            'updated_at' => now(),
        ], ['id'], ['openrouter_model', 'updated_at']);
    }

    public function providers(): array
    {
        $settings = DB::table('ocr_settings')->where('id', 1)->first(['openrouter_enabled', 'gemini_enabled']);

        return [
            'openrouter' => $settings === null ? true : (bool) $settings->openrouter_enabled,
            'gemini' => $settings === null ? true : (bool) $settings->gemini_enabled,
        ];
    }

    public function setProviders(bool $openrouter, bool $gemini): void
    {
        DB::table('ocr_settings')->upsert([
            'id' => 1,
            'openrouter_model' => (string) config('services.openrouter.model', 'openrouter/free'),
            'openrouter_enabled' => $openrouter,
            'gemini_enabled' => $gemini,
            'created_at' => now(),
            'updated_at' => now(),
        ], ['id'], ['openrouter_enabled', 'gemini_enabled', 'updated_at']);
    }
}
