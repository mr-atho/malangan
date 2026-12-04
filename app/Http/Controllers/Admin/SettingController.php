<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    private static function logoRules(): array
    {
        return ['nullable', 'file', 'max:1024', 'mimes:png,webp,jpg,jpeg,svg', fn ($attribute, $file, $fail) => self::safeSvg($attribute, $file, $fail)];
    }

    /** SVG boleh, asal tanpa skrip, event handler, atau isi eksternal (dibuka langsung = satu origin dengan situs). */
    public static function safeSvg($attribute, $file, $fail): void
    {
        if (! $file instanceof UploadedFile || strtolower($file->getClientOriginalExtension()) !== 'svg') {
            return;
        }
        $svg = (string) file_get_contents($file->getRealPath());
        if (! str_contains($svg, '<svg') || preg_match('/<script|<foreignObject|<iframe|<embed|<object|\bon[a-z]+\s*=|javascript:|<!ENTITY|xlink:href\s*=\s*["\'](?!#)|href\s*=\s*["\'](?!#|data:image\/)/i', $svg)) {
            $fail('File SVG berisi kode yang tidak diizinkan. Ekspor ulang sebagai SVG sederhana atau gunakan PNG.');
        }
    }

    public function edit()
    {
        return view('admin.settings.edit', [
            'number' => Setting::get('whatsapp_number'),
            'googleVerification' => Setting::get('google_verification'),
            'greeting' => Setting::get('whatsapp_message'),
            'logo' => Setting::get('logo'),
            'logoLight' => Setting::get('logo_light'),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'whatsapp_number' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\-\s()]+$/', function ($attribute, $value, $fail) {
                $length = strlen((string) Setting::normalizePhone($value));
                if ($length < 9 || $length > 15) {
                    $fail('Nomor WhatsApp harus 9–15 angka.');
                }
            }],
            'whatsapp_message' => 'nullable|string|max:300',
            'google_verification' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-]+$/'],
            'logo' => self::logoRules(),
            'logo_light' => self::logoRules(),
        ], ['whatsapp_number.regex' => 'Nomor hanya boleh berisi angka, spasi, +, -, dan tanda kurung.', 'google_verification.regex' => 'Tempel kodenya saja, tanpa tag HTML.', 'logo.mimes' => 'Logo harus PNG, WEBP, JPG, atau SVG.', 'logo_light.mimes' => 'Logo harus PNG, WEBP, JPG, atau SVG.', 'logo.max' => 'Ukuran logo maksimal 1 MB.', 'logo_light.max' => 'Ukuran logo maksimal 1 MB.']);

        Setting::set('whatsapp_number', Setting::normalizePhone($data['whatsapp_number'] ?? null));
        Setting::set('whatsapp_message', $data['whatsapp_message'] ?? null);

        Setting::set('google_verification', $data['google_verification'] ?? null);

        foreach (['logo', 'logo_light'] as $key) {
            $old = Setting::get($key);
            if ($request->hasFile($key)) {
                Setting::set($key, $request->file($key)->store('branding', 'public'));
            } elseif ($request->boolean("remove_{$key}")) {
                Setting::set($key, null);
            }
            if ($old && $old !== Setting::get($key)) {
                Storage::disk('public')->delete($old);
            }
        }

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }
}
