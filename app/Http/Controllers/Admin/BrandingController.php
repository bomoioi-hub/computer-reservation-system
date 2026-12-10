<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Support\AuditLogger;
use App\Domain\Support\SettingsService;
use App\Http\Controllers\Controller;
use App\Support\SvgSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Dynamic Branding: logo, favicon, warna, tema, font, tampilan sidebar & login.
 * Semua tersimpan di database (appearance_settings), tidak ada identitas yang di-hardcode di template.
 */
class BrandingController extends Controller
{
    public function __construct(private SettingsService $settings) {}

    public function edit()
    {
        return view('admin.branding', ['s' => $this->settings, 'logos' => SettingsService::LOGO_KEYS, 'fonts' => SettingsService::FONTS]);
    }

    public function uploadLogo(Request $request, string $key)
    {
        abort_unless(array_key_exists($key, SettingsService::LOGO_KEYS), 404);
        $request->validate(['file' => ['required', 'file', 'mimes:'.implode(',', config('crs.uploads.logo_mimes')), 'max:'.config('crs.uploads.logo_max_kb')]]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $name = $key.'-'.Str::random(12).'.'.$ext;

        if ($ext === 'svg') {
            $clean = SvgSanitizer::sanitize((string) file_get_contents($file->getRealPath()));
            if ($clean === null) {
                return back()->with('error', 'File SVG tidak valid atau mengandung konten berbahaya.');
            }
            Storage::disk('local')->put('branding/'.$name, $clean);
        } else {
            if (@getimagesize($file->getRealPath()) === false) {
                return back()->with('error', 'File gambar tidak valid.');
            }
            $file->storeAs('branding', $name, 'local');
        }

        $old = $this->settings->appearance($key);
        $diff = $this->settings->setAppearance([$key => 'branding/'.$name]);
        if ($old) {
            Storage::disk('local')->delete($old);
        }
        AuditLogger::log('branding.logo_uploaded', null, $diff['old'], $diff['new']);

        return back()->with('success', SettingsService::LOGO_KEYS[$key].' diperbarui.');
    }

    public function deleteLogo(string $key)
    {
        abort_unless(array_key_exists($key, SettingsService::LOGO_KEYS), 404);
        $old = $this->settings->appearance($key);
        if ($old) {
            Storage::disk('local')->delete($old);
        }
        $diff = $this->settings->setAppearance([$key => '']);
        AuditLogger::log('branding.logo_deleted', null, $diff['old'], $diff['new']);

        return back()->with('success', SettingsService::LOGO_KEYS[$key].' dihapus.');
    }

    public function updateAppearance(Request $request)
    {
        $color = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
        $data = $request->validate([
            'primary_color' => $color, 'secondary_color' => $color, 'sidebar_color' => $color, 'header_color' => $color,
            'theme' => ['required', Rule::in(['light', 'dark'])],
            'font_family' => ['required', Rule::in(SettingsService::FONTS)],
            'sidebar_style' => ['required', Rule::in(['dark', 'light'])],
            'login_layout' => ['required', Rule::in(['split', 'centered'])],
            'login_headline' => ['nullable', 'string', 'max:120'],
        ]);
        $diff = $this->settings->setAppearance($data);
        if ($diff['new']) {
            AuditLogger::log('branding.appearance_updated', null, $diff['old'], $diff['new']);
        }

        return back()->with('success', 'Tampilan diperbarui.');
    }
}
