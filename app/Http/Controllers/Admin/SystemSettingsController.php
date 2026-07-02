<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SystemSettingsController extends Controller
{
    public function index(): Response
    {
        $settings = SystemSetting::all()->pluck('value', 'key');

        return Inertia::render('Admin/Settings', [
            'settings' => $settings,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'free_daily_card_limit' => 'required|integer|min:1|max:100',
            'maintenance_mode' => 'required|in:true,false',
            'ai_model' => 'required|string',
            'watermark_enabled' => 'required|in:true,false',
            'watermark_text' => 'nullable|string|max:50',
        ]);

        foreach ($validated as $key => $value) {
            SystemSetting::set($key, $value);
        }

        return redirect()->back()->with('success', 'Settings updated successfully.');
    }
}
