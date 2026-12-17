<?php

namespace Bale\Sidulur\Livewire\Pages\Setting;

use Bale\Cms\Services\TenantConnectionService;
use Bale\Sidulur\Models\Setting;
use Bale\Sidulur\Services\Notifier;
use Bale\Sidulur\SidulurPermissions;
use Bale\Sidulur\Support\WhatsappTemplate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('cms::layouts.app')]
#[Title('Pengaturan Sidulur')]
class Index extends Component
{
    public string $password = '';

    public string $password_confirmation = '';

    public ?int $ticket_expiry_days = 30;

    public ?int $document_link_days = 30;

    public string $whatsapp_center = '';

    /** @var array<string, string> */
    public array $wa_templates = [];

    public string $wa_test_phone = '';

    public function mount(): void
    {
        TenantConnectionService::ensureActive();
        abort_unless(auth()->user()->can(SidulurPermissions::SETTING_VIEW), 403);

        $this->ticket_expiry_days = (int) Setting::get('ticket_expiry_days', config('sidulur.ticket_expiry_days', 30));
        $this->document_link_days = (int) Setting::get('document_link_days', config('sidulur.document_link_days', 30));
        $this->whatsapp_center = (string) Setting::get('whatsapp_center', config('sidulur.whatsapp.center', ''));

        foreach (WhatsappTemplate::keys() as $key) {
            $this->wa_templates[$key] = WhatsappTemplate::get($key);
        }
    }

    public function save(): void
    {
        abort_unless(auth()->user()->can(SidulurPermissions::SETTING_UPDATE), 403);

        // Aksi Livewire berjalan di proses baru: mount() tidak dijalankan lagi.
        TenantConnectionService::ensureActive();

        // x-mask hanya membatasi tampilan; server tetap menyimpan digit saja.
        $this->whatsapp_center = preg_replace('/\D+/', '', $this->whatsapp_center);

        $rules = [
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'ticket_expiry_days' => ['required', 'integer', 'min:1', 'max:365'],
            'document_link_days' => ['required', 'integer', 'min:1', 'max:365'],
            'whatsapp_center' => ['nullable', 'string', 'max:30'],
        ];
        $attributes = [];

        foreach (WhatsappTemplate::keys() as $key) {
            $rules['wa_templates.'.$key] = ['required', 'string', 'max:1000'];
            $attributes['wa_templates.'.$key] = WhatsappTemplate::definitions()[$key]['label'];
        }

        $data = $this->validate($rules, [], $attributes);

        Setting::put('ticket_expiry_days', (string) $data['ticket_expiry_days']);
        Setting::put('document_link_days', (string) $data['document_link_days']);
        Setting::put('whatsapp_center', $data['whatsapp_center']);

        foreach (WhatsappTemplate::keys() as $key) {
            $value = trim($data['wa_templates'][$key]);
            $this->wa_templates[$key] = $value;
            Setting::put(WhatsappTemplate::settingKey($key), $value);
        }

        if (filled($data['password'])) {
            Setting::setPassword($data['password']);
        }

        $this->reset(['password', 'password_confirmation']);
        $this->dispatch('toast', message: 'Pengaturan disimpan.', type: 'success');
    }

    public function preview(string $key): string
    {
        $definition = WhatsappTemplate::definitions()[$key] ?? null;

        if ($definition === null) {
            return '';
        }

        return WhatsappTemplate::render((string) ($this->wa_templates[$key] ?? ''), $definition['sample']);
    }

    public function sendTest(string $key): void
    {
        abort_unless(auth()->user()->can(SidulurPermissions::SETTING_UPDATE), 403);

        // Aksi Livewire berjalan di proses baru: mount() tidak dijalankan lagi.
        TenantConnectionService::ensureActive();

        $definition = WhatsappTemplate::definitions()[$key] ?? null;

        if ($definition === null) {
            return;
        }

        $this->resetValidation();
        $this->wa_test_phone = preg_replace('/\D+/', '', $this->wa_test_phone);

        $this->validate(
            ['wa_test_phone' => ['required', 'string', 'min:10', 'max:15']],
            [],
            ['wa_test_phone' => 'Nomor tujuan tes'],
        );

        $template = (string) ($this->wa_templates[$key] ?? '');

        if (trim($template) === '') {
            $this->addError('wa_templates.'.$key, 'Isi pesan wajib diisi.');

            return;
        }

        $message = WhatsappTemplate::render($template, $definition['sample']);

        try {
            $result = app(Notifier::class)->sendNow($this->wa_test_phone, $message);
        } catch (\Throwable $e) {
            report($e);
            $reason = $e->getMessage();

            $this->dispatch('toast', message: 'Pesan tes gagal'.($reason !== '' ? ': '.$reason : '.'), type: 'error');

            return;
        }

        if ($result->accepted) {
            $this->dispatch('toast', message: 'Pesan tes diterima gateway WhatsApp.', type: 'success');

            return;
        }

        $reason = $result->errorMessage ?: $result->errorCode;
        $this->dispatch('toast', message: 'Pesan tes ditolak gateway'.($reason ? ': '.$reason : '.'), type: 'error');
    }

    public function render()
    {
        $templates = WhatsappTemplate::definitions();
        $previews = [];

        foreach (array_keys($templates) as $key) {
            $previews[$key] = $this->preview($key);
        }

        return view('sidulur::livewire.pages.setting.index', [
            'templates' => $templates,
            'previews' => $previews,
        ]);
    }
}
