<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ModuleManager;
use App\Modules\ModuleOverrides;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ModuleController extends Controller
{
    public function index(ModuleManager $modules): View
    {
        $configured = ModuleOverrides::apply($modules->definitions(), config('modules.overrides_path'));

        return view('admin::settings.modules', [
            'modules' => $modules,
            'configured' => array_map(fn (array $module) => filter_var($module['enabled'] ?? false, FILTER_VALIDATE_BOOL), $configured),
            'labels' => $this->labels(),
        ]);
    }

    public function update(Request $request, ModuleManager $modules): RedirectResponse
    {
        $names = array_keys(array_filter($modules->definitions(), fn (array $module) => ! ($module['locked'] ?? false)));

        $data = $request->validate([
            'modules' => ['nullable', 'array'],
            'modules.*' => ['string', Rule::in($names)],
        ]);

        $selected = $data['modules'] ?? [];
        $switches = [];
        foreach ($names as $name) {
            $switches[$name] = in_array($name, $selected, true);
        }

        $path = config('modules.overrides_path');
        $before = ModuleOverrides::read($path);

        try {
            ModuleOverrides::write($path, $switches);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('danger-status', 'Modül ayarları kaydedilemedi: storage/app dizini yazılabilir olmalı.');
        }

        // Cached routes would not include a newly enabled module's pages.
        try {
            Artisan::call('route:clear');
        } catch (\Throwable) {
            //
        }

        Log::info('Modules switched from the admin panel', [
            'user_id' => $request->user()->id,
            'changed' => array_keys(array_filter($switches, fn ($on, $name) => ($before[$name] ?? null) !== $on, ARRAY_FILTER_USE_BOTH)),
        ]);

        return redirect()->route('admin.settings.modules')->with('success-status', 'Modül ayarları kaydedildi; sonraki istekten itibaren geçerli. Gerektirdiği modüller kendiliğinden açılır.');
    }

    /**
     * @return array<string, array{label: string, note: string}>
     */
    private function labels(): array
    {
        return [
            'admin' => ['Yönetim paneli', 'Kişi/kurumlar, roller, kullanıcılar, ödemeler. Kapatılamaz.'],
            'volunteer' => ['Gönüllü', 'Gönüllü kaydı, tanıtım metinleri, gönüllü listesi ve grafikleri.'],
            'mail-forwarding' => ['E-posta yönlendirme', 'ad.soyad@alan-adi yönlendirme adresleri.'],
            'reference' => ['Referans', 'Referans talebi.'],
            'email-change' => ['E-posta değişikliği', 'Hesap e-postası değişiklik talebi.'],
            'announcements' => ['Duyurular', 'Duyurular ve ana sayfa duyuru kartı.'],
            'seminar' => ['Seminer', 'Seminer konuları, talepleri ve verme başvuruları.'],
            'lkd-young' => ['LKD Genç', 'LKD Genç üyeliği.'],
            'representation' => ['Temsilcilikler', 'Temsilcilik kayıtları.'],
            'membership' => ['Üyelik', 'Üyelik kaydı, başvuru ve referanslar, DERBİS aktarımı.'],
            'id-card' => ['Kimlik kartı', 'Sanal kimlik kartı ve QR doğrulama.'],
            'donation' => ['Bağış', 'Bağış sayfası, amaçlar ve bağış kayıtları.'],
            'dues' => ['Aidat', 'Üyelik aidatı borç ve ödemeleri.'],
            'fonzip-import' => ['Fonzip aktarımı', 'Fonzip\'ten tek seferlik veri geçişi.'],
            'correspondence' => ['Resmî yazışma', 'Giden resmî yazılar ve e-Yazışma paketi.'],
        ];
    }
}
