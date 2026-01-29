<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $keys = [
            Setting::STORE_NAME,
            Setting::STORE_ADDRESS,
            Setting::STORE_PHONE,
            Setting::STORE_HOURS,
            Setting::TRANSACTION_PREFIX,
            Setting::TRANSACTION_PADDING,
            Setting::STORE_LOGO_PATH,
            Setting::STORE_LATITUDE,
            Setting::STORE_LONGITUDE,
        ];

        $settings = Setting::whereIn('key', $keys)->pluck('value', 'key');

        return view('settings.index', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $current = Setting::whereIn('key', [
            Setting::STORE_NAME,
            Setting::STORE_ADDRESS,
            Setting::STORE_PHONE,
            Setting::STORE_HOURS,
            Setting::TRANSACTION_PREFIX,
            Setting::TRANSACTION_PADDING,
            Setting::STORE_LOGO_PATH,
            Setting::STORE_LATITUDE,
            Setting::STORE_LONGITUDE,
        ])->pluck('value', 'key');

        $logoPath = $current[Setting::STORE_LOGO_PATH] ?? '';
        if ($request->hasFile(Setting::STORE_LOGO_PATH)) {
            $request->validate([
                Setting::STORE_LOGO_PATH => ['image', 'max:2048'],
            ]);

            $path = $request->file(Setting::STORE_LOGO_PATH)->store('store-logos', 'public');
            $logoPath = Storage::url($path);
        }

        $payload = [
            Setting::STORE_NAME => $request->input(Setting::STORE_NAME, $current[Setting::STORE_NAME] ?? ''),
            Setting::STORE_ADDRESS => $request->input(Setting::STORE_ADDRESS, $current[Setting::STORE_ADDRESS] ?? ''),
            Setting::STORE_PHONE => $request->input(Setting::STORE_PHONE, $current[Setting::STORE_PHONE] ?? ''),
            Setting::STORE_HOURS => $request->input(Setting::STORE_HOURS, $current[Setting::STORE_HOURS] ?? ''),
            Setting::TRANSACTION_PREFIX => $request->input(Setting::TRANSACTION_PREFIX, $current[Setting::TRANSACTION_PREFIX] ?? ''),
            Setting::TRANSACTION_PADDING => $request->input(Setting::TRANSACTION_PADDING, $current[Setting::TRANSACTION_PADDING] ?? 4),
            Setting::STORE_LOGO_PATH => $logoPath,
            Setting::STORE_LATITUDE => $request->input(Setting::STORE_LATITUDE, $current[Setting::STORE_LATITUDE] ?? null),
            Setting::STORE_LONGITUDE => $request->input(Setting::STORE_LONGITUDE, $current[Setting::STORE_LONGITUDE] ?? null),
        ];

        $validated = validator($payload, [
            Setting::STORE_NAME => ['required', 'string', 'max:255'],
            Setting::STORE_ADDRESS => ['required', 'string'],
            Setting::STORE_PHONE => ['required', 'string', 'max:255'],
            Setting::STORE_HOURS => ['required', 'string', 'max:255'],
            Setting::TRANSACTION_PREFIX => ['required', 'string', 'max:10'],
            Setting::TRANSACTION_PADDING => ['required', 'integer', 'min:1', 'max:10'],
            Setting::STORE_LOGO_PATH => ['nullable', 'string', 'max:255'],
            Setting::STORE_LATITUDE => ['nullable', 'numeric', 'between:-90,90'],
            Setting::STORE_LONGITUDE => ['nullable', 'numeric', 'between:-180,180'],
        ])->validate();

        foreach ($validated as $key => $value) {
            Setting::setValue($key, $value);
        }

        return back()->with('success', 'Pengaturan berhasil diperbarui.');
    }
}
