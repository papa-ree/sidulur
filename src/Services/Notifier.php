<?php

namespace Bale\Sidulur\Services;

use Bale\Sidulur\Jobs\SendSidulurWhatsapp;
use Bale\Sidulur\Models\Citizen;
use Bale\Sidulur\Models\PelayananBidang;
use Bale\Sidulur\Models\Pendaftaran;
use Bale\Sidulur\Support\WhatsappTemplate;
use Bale\Vada\Models\VadaChannel;
use Bale\Wara\Data\SendResult;
use Bale\Wara\Facades\Wara;

class Notifier
{
    public function ticketCreated(Citizen $citizen, Pendaftaran $pendaftaran): void
    {
        $this->send($citizen, WhatsappTemplate::message(WhatsappTemplate::TICKET_CREATED, [
            'tiket' => $pendaftaran->ticket_number,
            'nama' => $citizen->nama,
            'layanan' => $pendaftaran->service?->nama ?? 'layanan',
        ]));
    }

    public function verlapScheduled(Citizen $citizen, PelayananBidang $pelayanan): void
    {
        $this->send($citizen, WhatsappTemplate::message(WhatsappTemplate::VERLAP_SCHEDULED, [
            'tiket' => $pelayanan->pendaftaran?->ticket_number,
            'nama' => $citizen->nama,
            'tanggal' => $pelayanan->scheduled_at?->translatedFormat('d F Y') ?? '-',
        ]));
    }

    public function completed(Citizen $citizen, Pendaftaran $pendaftaran): void
    {
        $this->send($citizen, WhatsappTemplate::message(WhatsappTemplate::COMPLETED, [
            'tiket' => $pendaftaran->ticket_number,
            'nama' => $citizen->nama,
        ]));
    }

    /**
     * Kirim langsung tanpa antrean untuk tombol tes di halaman Pengaturan.
     */
    public function sendNow(string $phone, string $message): SendResult
    {
        return Wara::sendMessage(
            $phone,
            $message,
            config('sidulur.whatsapp.purpose', 'sidulur'),
            deviceId: $this->deviceId(),
        );
    }

    protected function send(Citizen $citizen, string $message): void
    {
        $phone = $citizen->phone;

        if (blank($phone)) {
            return;
        }

        SendSidulurWhatsapp::dispatch($phone, $message, $this->deviceId());
    }

    protected function deviceId(): ?string
    {
        // Job berjalan tanpa konteks tenant, jadi device kanal di-resolve di sini.
        return VadaChannel::query()
            ->where('bale_id', session('bale_active_uuid'))
            ->where('is_active', true)
            ->value('device_id');
    }
}
