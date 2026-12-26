<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GeminiAdminController extends Controller
{
    public function index(): Response
    {
        $apiKey = ApiKey::firstOrCreate(['service' => 'gemini']);

        return Inertia::render('Admin/Gemini', [
            'credential' => [
                'id' => $apiKey->id,
                'configured' => filled($apiKey->api_key) || filled(config('services.gemini.api_key')),
                'hasSavedApiKey' => filled($apiKey->api_key),
                'status' => $apiKey->status,
                'lastTestedAt' => $apiKey->last_tested_at?->toIso8601String(),
                'lastTestMessage' => $apiKey->last_test_message,
                'optional' => ApiKey::where('service', 'openai')
                    ->where('status', 'connected')
                    ->exists(),
            ],
            'model' => SystemSetting::get('gemini_model', config('services.gemini.model', 'gemini-helium')),
            'testUrl' => route('admin.api-keys.test', $apiKey),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'gemini_model' => 'required|string|max:100',
        ]);

        SystemSetting::set('gemini_model', trim($validated['gemini_model']));
        ApiKey::where('service', 'gemini')->update([
            'status' => 'untested',
            'last_test_message' => null,
        ]);

        return redirect()->back()->with('success', 'Gemini model settings saved.');
    }
}
