<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings.edit', [
            'number' => Setting::get('whatsapp_number'),
            'greeting' => Setting::get('whatsapp_message'),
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
        ], ['whatsapp_number.regex' => 'Nomor hanya boleh berisi angka, spasi, +, -, dan tanda kurung.']);

        Setting::set('whatsapp_number', Setting::normalizePhone($data['whatsapp_number'] ?? null));
        Setting::set('whatsapp_message', $data['whatsapp_message'] ?? null);

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }
}
