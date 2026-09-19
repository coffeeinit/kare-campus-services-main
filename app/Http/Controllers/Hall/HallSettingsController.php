<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hall;

use App\Http\Controllers\Controller;
use App\Models\HallSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HallSettingsController extends Controller
{
    public function edit(): View
    {
        $settings = HallSetting::query()->orderBy('key')->get();
        return view('hall.master.settings', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string'],
        ]);
        foreach ($data['settings'] as $key => $value) {
            HallSetting::query()->where('key', (string) $key)->update(['value' => $value]);
        }
        return back()->with('status', 'Hall settings updated.');
    }
}

