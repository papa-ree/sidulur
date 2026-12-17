<?php

use Bale\Cms\Models\BaleUser;
use Bale\Cms\Models\User;
use Bale\Cms\Services\TenantManager;
use Bale\Sidulur\Livewire\Pages\Setting\Index as SettingIndex;
use Bale\Sidulur\Models\Setting;
use Bale\Sidulur\Services\Notifier;
use Bale\Sidulur\SidulurPermissions;
use Bale\Sidulur\Support\WhatsappTemplate;
use Bale\Wara\Data\SendResult;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__.'/../helpers.php';

uses()->beforeEach(sidulurTenant());

beforeEach(function () {
    $baleId = '22222222-2222-2222-2222-222222222222';
    $connection = TenantManager::connectionName($baleId);

    config()->set("database.connections.{$connection}", [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
        'foreign_key_constraints' => true,
    ]);

    DB::purge($connection);

    $original = DB::getDefaultConnection();
    DB::setDefaultConnection($connection);
    config()->set('database.default', $connection);

    foreach (glob(database_path('migrations/sidulur/*.php')) as $file) {
        (require $file)->up();
    }

    DB::setDefaultConnection($original);
    config()->set('database.default', $original);

    BaleUser::create(['bale_id' => $baleId, 'user_uuid' => 'user-setting-test']);
    session(['bale_active_uuid' => $baleId]);

    $property = new ReflectionProperty(TenantManager::class, 'activeConnection');
    $property->setAccessible(true);
    $property->setValue(null, $connection);
});

function sidulurSettingUserCanOnly(string ...$allowed): void
{
    $user = Mockery::mock(User::class)->makePartial();
    $user->uuid = 'user-setting-test';
    $user->shouldReceive('can')->andReturnUsing(fn (string $permission) => in_array($permission, $allowed, true));

    Auth::guard('web')->setUser($user);
}

function sidulurSettingAdmin(): void
{
    sidulurSettingUserCanOnly(SidulurPermissions::SETTING_VIEW, SidulurPermissions::SETTING_UPDATE);
}

it('memuat template WhatsApp dan menampilkan pratinjau awal', function () {
    sidulurSettingAdmin();

    Livewire::test(SettingIndex::class)
        ->assertSet('wa_templates.'.WhatsappTemplate::TICKET_CREATED, WhatsappTemplate::get(WhatsappTemplate::TICKET_CREATED))
        ->assertSet('wa_templates.'.WhatsappTemplate::VERLAP_SCHEDULED, WhatsappTemplate::get(WhatsappTemplate::VERLAP_SCHEDULED))
        ->assertSet('wa_templates.'.WhatsappTemplate::COMPLETED, WhatsappTemplate::get(WhatsappTemplate::COMPLETED))
        ->assertSee('Notifikasi WhatsApp')
        ->assertSee('wa-template-ticket_created', false)
        ->assertSee('Nama Warga')
        ->assertSee('SDLR-0001')
        ->assertSee('x-text="preview"', false)
        ->assertSee('x-on:input="template = $event.target.value"', false)
        ->assertSee('wire:model="wa_templates.ticket_created"', false)
        ->assertDontSee('wire:model.live.debounce.300ms="wa_templates.ticket_created"', false)
        ->assertSee('max-h-60', false)
        ->assertSee('scrollbar-thin', false)
        ->assertSee('dark:bg-gray-900', false)
        ->assertSee('autocomplete="new-password"', false)
        ->assertSee('id="dashboard-password"', false)
        ->assertSee('name="dashboard_password_new"', false)
        ->assertSee('Nomor tujuan tes');
});

it('memperbarui pratinjau saat template diketik', function () {
    sidulurSettingAdmin();

    Livewire::test(SettingIndex::class)
        ->set('wa_templates.'.WhatsappTemplate::TICKET_CREATED, 'Halo {nama}, tiket {tiket} siap.')
        ->assertSee('Halo Nama Warga, tiket SDLR-0001 siap.');
});

it('menyimpan template kustom per tenant', function () {
    sidulurSettingAdmin();

    Livewire::test(SettingIndex::class)
        ->set('wa_templates.'.WhatsappTemplate::TICKET_CREATED, '  Tiket {tiket} untuk {nama} sudah dibuat.  ')
        ->set('wa_templates.'.WhatsappTemplate::VERLAP_SCHEDULED, 'Verifikasi {tiket} {nama} pada {tanggal}.')
        ->set('wa_templates.'.WhatsappTemplate::COMPLETED, 'Selesai {tiket}.')
        ->call('save')
        ->assertHasNoErrors();

    expect(Setting::get(WhatsappTemplate::settingKey(WhatsappTemplate::TICKET_CREATED)))
        ->toBe('Tiket {tiket} untuk {nama} sudah dibuat.')
        ->and(Setting::get(WhatsappTemplate::settingKey(WhatsappTemplate::VERLAP_SCHEDULED)))
        ->toBe('Verifikasi {tiket} {nama} pada {tanggal}.')
        ->and(Setting::get(WhatsappTemplate::settingKey(WhatsappTemplate::COMPLETED)))
        ->toBe('Selesai {tiket}.');
});

it('menolak template kosong saat menyimpan', function () {
    sidulurSettingAdmin();

    Livewire::test(SettingIndex::class)
        ->set('wa_templates.'.WhatsappTemplate::COMPLETED, '')
        ->call('save')
        ->assertHasErrors(['wa_templates.'.WhatsappTemplate::COMPLETED => 'required']);

    expect(Setting::get(WhatsappTemplate::settingKey(WhatsappTemplate::COMPLETED)))->toBeNull();
});

it('mengirim pesan tes memakai template yang sedang diketik', function () {
    sidulurSettingAdmin();

    $notifier = Mockery::mock(Notifier::class)->makePartial();
    $notifier->shouldReceive('sendNow')
        ->once()
        ->with('6281234567890', 'Halo Nama Warga, tiket SDLR-0001.')
        ->andReturn(SendResult::accepted('msg-1'));
    app()->instance(Notifier::class, $notifier);

    Livewire::test(SettingIndex::class)
        ->set('wa_templates.'.WhatsappTemplate::TICKET_CREATED, 'Halo {nama}, tiket {tiket}.')
        ->set('wa_test_phone', '+62 812-3456-7890')
        ->call('sendTest', WhatsappTemplate::TICKET_CREATED)
        ->assertHasNoErrors()
        ->assertDispatched('toast', fn ($name, $params) => ($params['type'] ?? null) === 'success');
});

it('menolak kirim tes tanpa nomor tujuan', function () {
    sidulurSettingAdmin();

    $notifier = Mockery::mock(Notifier::class)->makePartial();
    $notifier->shouldReceive('sendNow')->never();
    app()->instance(Notifier::class, $notifier);

    Livewire::test(SettingIndex::class)
        ->call('sendTest', WhatsappTemplate::COMPLETED)
        ->assertHasErrors(['wa_test_phone' => 'required'])
        ->assertNotDispatched('toast');
});

it('menolak kirim tes bila template kosong', function () {
    sidulurSettingAdmin();

    $notifier = Mockery::mock(Notifier::class)->makePartial();
    $notifier->shouldReceive('sendNow')->never();
    app()->instance(Notifier::class, $notifier);

    Livewire::test(SettingIndex::class)
        ->set('wa_test_phone', '6281234567890')
        ->set('wa_templates.'.WhatsappTemplate::COMPLETED, '   ')
        ->call('sendTest', WhatsappTemplate::COMPLETED)
        ->assertHasErrors(['wa_templates.'.WhatsappTemplate::COMPLETED]);
});

it('menampilkan toast error saat gateway menolak pesan tes', function () {
    sidulurSettingAdmin();

    $notifier = Mockery::mock(Notifier::class)->makePartial();
    $notifier->shouldReceive('sendNow')
        ->once()
        ->andReturn(SendResult::rejected('DEVICE_NOT_READY', 'Perangkat belum siap'));
    app()->instance(Notifier::class, $notifier);

    Livewire::test(SettingIndex::class)
        ->set('wa_test_phone', '6281234567890')
        ->call('sendTest', WhatsappTemplate::COMPLETED)
        ->assertDispatched('toast', fn ($name, $params) => ($params['type'] ?? null) === 'error'
            && str_contains($params['message'] ?? '', 'Perangkat belum siap'));
});

it('menampilkan toast error saat pengiriman tes melempar exception', function () {
    sidulurSettingAdmin();

    $notifier = Mockery::mock(Notifier::class)->makePartial();
    $notifier->shouldReceive('sendNow')
        ->once()
        ->andThrow(new RuntimeException('Gateway mati'));
    app()->instance(Notifier::class, $notifier);

    Livewire::test(SettingIndex::class)
        ->set('wa_test_phone', '6281234567890')
        ->call('sendTest', WhatsappTemplate::COMPLETED)
        ->assertDispatched('toast', fn ($name, $params) => ($params['type'] ?? null) === 'error'
            && str_contains($params['message'] ?? '', 'Gateway mati'));
});
