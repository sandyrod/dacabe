<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ocr_settings', function (Blueprint $table) {
            $table->boolean('openrouter_enabled')->default(true);
            $table->boolean('gemini_enabled')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('ocr_settings', function (Blueprint $table) {
            $table->dropColumn(['openrouter_enabled', 'gemini_enabled']);
        });
    }
};
