<?php

use Bale\Sidulur\Jobs\SendSidulurWhatsapp;
use Bale\Sidulur\Models\PelayananBidang;
use Bale\Sidulur\Models\Pendaftaran;
use Bale\Sidulur\Models\Service;
use Bale\Sidulur\Models\Setting;
use Bale\Sidulur\Services\Notifier;
use Bale\Sidulur\Support\WhatsappTemplate;
use Bale\Vada\Models\VadaChannel;
use Bale\Wara\Data\SendResult;
use Bale\Wara\Facades\Wara;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

require_once __DIR__.'/../helpers.php';

uses()->beforeEach(sidulurTenant());

it('mengantrekan notifikasi tiket alih-alih mengirim saat request', function () {
    Queue::fake();

    $citizen = sidulurCitizen(sidulurFamilyCard());
    $pendaftaran = new Pendaftaran(['ticket_number' => 'SDLR-0001']);

    (new Notifier)->ticketCreated($citizen, $pendaftaran);

    Queue::assertPushed(SendSidulurWhatsapp::class, fn (SendSidulurWhatsapp $job) => $job->phone === $citizen->phone
        && str_contains($job->message, 'SDLR-0001'));
});

it('mengirim notifikasi lewat device yang di-assign ke tenant', function () {
    Queue::fake();

    session(['bale_active_uuid' => $baleId = (string) Str::uuid()]);

    VadaChannel::create([
        'bale_id' => $baleId,
        'device_id' => '628111@s.whatsapp.net',
        'is_active' => true,
    ]);

    $citizen = sidulurCitizen(sidulurFamilyCard());

    (new Notifier)->ticketCreated($citizen, new Pendaftaran(['ticket_number' => 'SDLR-0002']));

    Queue::assertPushed(SendSidulurWhatsapp::class, fn (SendSidulurWhatsapp $job) => $job->deviceId === '628111@s.whatsapp.net');
});

it('memakai device default bila tenant belum punya kanal', function () {
    Queue::fake();

    session(['bale_active_uuid' => (string) Str::uuid()]);

    $citizen = sidulurCitizen(sidulurFamilyCard());

    (new Notifier)->ticketCreated($citizen, new Pendaftaran(['ticket_number' => 'SDLR-0003']));

    Queue::assertPushed(SendSidulurWhatsapp::class, fn (SendSidulurWhatsapp $job) => $job->deviceId === null);
});

it('memakai template kustom untuk tiket dibuat dan pengajuan selesai', function () {
    Queue::fake();

    Setting::put(WhatsappTemplate::settingKey(WhatsappTemplate::TICKET_CREATED), 'Tiket {tiket} untuk {nama} di {layanan}.');
    Setting::put(WhatsappTemplate::settingKey(WhatsappTemplate::COMPLETED), 'Selesai {tiket} ({nama}).');

    $citizen = sidulurCitizen(sidulurFamilyCard());
    $pendaftaran = new Pendaftaran(['ticket_number' => 'SDLR-0100']);
    $pendaftaran->setRelation('service', new Service(['nama' => 'Bantuan Sosial']));

    (new Notifier)->ticketCreated($citizen, $pendaftaran);
    (new Notifier)->completed($citizen, $pendaftaran);

    Queue::assertPushed(SendSidulurWhatsapp::class, fn (SendSidulurWhatsapp $job) => $job->message === 'Tiket SDLR-0100 untuk Warga Contoh di Bantuan Sosial.');
    Queue::assertPushed(SendSidulurWhatsapp::class, fn (SendSidulurWhatsapp $job) => $job->message === 'Selesai SDLR-0100 (Warga Contoh).');
});

it('memakai template kustom untuk jadwal verifikasi lapangan', function () {
    Queue::fake();

    Setting::put(WhatsappTemplate::settingKey(WhatsappTemplate::VERLAP_SCHEDULED), 'Verifikasi {tiket} {nama} pada {tanggal}.');

    $citizen = sidulurCitizen(sidulurFamilyCard());
    $pelayanan = new PelayananBidang(['scheduled_at' => '2026-12-17']);
    $pelayanan->setRelation('pendaftaran', new Pendaftaran(['ticket_number' => 'SDLR-0101']));

    (new Notifier)->verlapScheduled($citizen, $pelayanan);

    $tanggal = $pelayanan->scheduled_at->translatedFormat('d F Y');

    Queue::assertPushed(SendSidulurWhatsapp::class, fn (SendSidulurWhatsapp $job) => $job->message === "Verifikasi SDLR-0101 Warga Contoh pada {$tanggal}.");
});

it('memakai template bawaan bila pengaturan hanya berisi spasi', function () {
    Queue::fake();

    Setting::put(WhatsappTemplate::settingKey(WhatsappTemplate::COMPLETED), '   ');

    $citizen = sidulurCitizen(sidulurFamilyCard());
    (new Notifier)->completed($citizen, new Pendaftaran(['ticket_number' => 'SDLR-0102']));

    $expected = WhatsappTemplate::render(
        WhatsappTemplate::definitions()[WhatsappTemplate::COMPLETED]['default'],
        ['tiket' => 'SDLR-0102', 'nama' => 'Warga Contoh'],
    );

    Queue::assertPushed(SendSidulurWhatsapp::class, fn (SendSidulurWhatsapp $job) => $job->message === $expected);
});

it('mengirim pesan tes langsung lewat device tenant', function () {
    session(['bale_active_uuid' => $baleId = (string) Str::uuid()]);

    VadaChannel::create([
        'bale_id' => $baleId,
        'device_id' => '628222@s.whatsapp.net',
        'is_active' => true,
    ]);

    Wara::shouldReceive('sendMessage')
        ->once()
        ->with('6281234567890', 'Halo tes', 'sidulur', '628222@s.whatsapp.net')
        ->andReturn(SendResult::accepted('msg-1'));

    $result = (new Notifier)->sendNow('6281234567890', 'Halo tes');

    expect($result->accepted)->toBeTrue();
});
