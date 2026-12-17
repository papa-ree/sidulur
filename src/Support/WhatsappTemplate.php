<?php

namespace Bale\Sidulur\Support;

use Bale\Sidulur\Models\Setting;

class WhatsappTemplate
{
    public const TICKET_CREATED = 'ticket_created';

    public const VERLAP_SCHEDULED = 'verlap_scheduled';

    public const COMPLETED = 'completed';

    /**
     * @return array<string, array{label: string, description: string, placeholders: list<string>, sample: array<string, string>, default: string}>
     */
    public static function definitions(): array
    {
        return [
            self::TICKET_CREATED => [
                'label' => 'Tiket dibuat',
                'description' => 'Dikirim saat pengajuan mendapat nomor tiket.',
                'placeholders' => ['{tiket}', '{nama}', '{layanan}'],
                'sample' => [
                    'tiket' => 'SDLR-0001',
                    'nama' => 'Nama Warga',
                    'layanan' => 'Layanan Sosial',
                ],
                'default' => 'Sidulur: tiket {tiket} untuk {nama} (layanan {layanan}) telah dibuat. Simpan nomor tiket untuk pengecekan status.',
            ],
            self::VERLAP_SCHEDULED => [
                'label' => 'Jadwal verifikasi lapangan',
                'description' => 'Dikirim saat jadwal verifikasi lapangan ditetapkan.',
                'placeholders' => ['{tiket}', '{nama}', '{tanggal}'],
                'sample' => [
                    'tiket' => 'SDLR-0001',
                    'nama' => 'Nama Warga',
                    'tanggal' => '17 Desember 2026',
                ],
                'default' => 'Sidulur: verifikasi lapangan tiket {tiket} ({nama}) dijadwalkan pada {tanggal}.',
            ],
            self::COMPLETED => [
                'label' => 'Pengajuan selesai',
                'description' => 'Dikirim saat pengajuan selesai.',
                'placeholders' => ['{tiket}', '{nama}'],
                'sample' => [
                    'tiket' => 'SDLR-0001',
                    'nama' => 'Nama Warga',
                ],
                'default' => 'Sidulur: pengajuan tiket {tiket} ({nama}) telah selesai. Terima kasih.',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(static::definitions());
    }

    public static function settingKey(string $key): string
    {
        return 'wa_template_'.$key;
    }

    public static function get(string $key): string
    {
        $stored = Setting::get(static::settingKey($key));

        return is_string($stored) && trim($stored) !== ''
            ? $stored
            : (string) (static::definitions()[$key]['default'] ?? '');
    }

    /**
     * @param  array<string, string|null>  $data
     */
    public static function render(string $template, array $data): string
    {
        $replacements = [];

        foreach ($data as $name => $value) {
            $replacements['{'.$name.'}'] = (string) ($value ?? '');
        }

        return strtr($template, $replacements);
    }

    /**
     * @param  array<string, string|null>  $data
     */
    public static function message(string $key, array $data): string
    {
        return static::render(static::get($key), $data);
    }
}
