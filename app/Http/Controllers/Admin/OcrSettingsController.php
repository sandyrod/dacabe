<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\OcrSettings;
use App\Services\OpenRouterInvoiceOcr;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class OcrSettingsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            abort_unless($request->user()->canManageOcrSettings(), 403);

            return $next($request);
        });
    }

    public function index(OcrSettings $settings)
    {
        return view('admin.ocr.settings', [
            'currentModel' => $settings->model(),
            'providers' => $settings->providers(),
        ]);
    }

    public function updateProviders(Request $request, OcrSettings $settings)
    {
        $data = $request->validate([
            'openrouter_enabled' => 'required|boolean',
            'gemini_enabled' => 'required|boolean',
        ]);

        $settings->setProviders((bool) $data['openrouter_enabled'], (bool) $data['gemini_enabled']);

        return redirect()->route('admin.ocr.settings')->with('success', 'Proveedores de OCR actualizados para todos los usuarios.');
    }

    public function models(OpenRouterInvoiceOcr $ocr)
    {
        try {
            return response()->json(['models' => $ocr->models()]);
        } catch (ConnectionException | RuntimeException $exception) {
            report($exception);

            return response()->json(['message' => 'No se pudo consultar el catálogo de modelos de OpenRouter. Intenta nuevamente.'], 502);
        }
    }

    public function update(Request $request, OcrSettings $settings, OpenRouterInvoiceOcr $ocr)
    {
        $data = $request->validate(['ocr_model' => 'required|string|max:200']);
        try {
            $models = $ocr->models();
        } catch (ConnectionException | RuntimeException $exception) {
            report($exception);

            return back()->withErrors(['ocr_model' => 'No se pudo consultar el catálogo de OpenRouter. Intenta nuevamente.'])->withInput();
        }

        if (! collect($models)->contains('id', $data['ocr_model'])) {
            throw ValidationException::withMessages([
                'ocr_model' => 'Selecciona un modelo disponible y compatible con imágenes.',
            ]);
        }

        $settings->setModel($data['ocr_model']);

        return redirect()->route('admin.ocr.settings')->with('success', 'Configuración de OCR guardada para todos los usuarios.');
    }
}
