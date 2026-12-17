# Sidulur

Modul layanan sosial untuk Bale CMS. Menangani data warga, layanan per bidang, formulir dinamis, pendaftaran, pengajuan ke bidang, verifikasi lapangan, dokumen privat, dan panel layanan di chat Vada.

Semua tabel Sidulur berada di database tenant. Paket ini bergantung pada `bale/core`, `bale/cms`, `bale/wara`, dan `bale/vada`.

## Fitur

- Data warga dan kartu keluarga dengan NIK, nomor KK, dan nomor HP terenkripsi. Pencarian exact memakai blind index HMAC; kuncinya harus sama dengan aplikasi bale-front.
- Bidang, layanan, formulir per layanan, dan petugas dengan batas akses per bidang.
- Pendaftaran tiga langkah, pengajuan ke bidang, verifikasi lapangan, unggahan berkas respon, dan dokumen hasil.
- Dokumen disimpan di disk privat dan disajikan lewat route ber-auth dengan pemeriksaan permission.
- Notifikasi WhatsApp lewat `bale/wara` sebagai job antrean. Isi pesan tiket dibuat, jadwal verifikasi lapangan, dan pengajuan selesai dapat diubah per tenant di halaman Pengaturan Sidulur, lengkap dengan pratinjau dan kirim tes ke nomor sementara. Placeholder yang didukung: `{tiket}`, `{nama}`, `{layanan}`, `{tanggal}`.
- Panel chat Vada untuk melihat warga, membuat pendaftaran, dan memakai media percakapan sebagai berkas persyaratan.
- Role, permission, menu sidebar, dan pesan validasi bahasa Indonesia didaftarkan otomatis.

## Kebutuhan

- PHP 8.3 dan Laravel 12
- `bale/core`, `bale/cms`, `bale/wara`, `bale/vada`
- Tenant aktif di `bale_lists`
- Queue worker untuk notifikasi WhatsApp

## Instalasi

```bash
composer require bale/sidulur
php artisan sidulur:install --all --tenant=<slug-tenant>
```

Installer mempublikasikan `config/sidulur.php`, membuat permission dan role, lalu mempublikasikan migrasi ke `database/migrations/sidulur/` dan menjalankannya ke database tenant. Tanpa `--tenant`, tenant ditanyakan; tanpa `--all`, installer menampilkan pilihan langkah.

Setelah memperbarui paket, publikasikan ulang berkas pengaturan dan migrasi sebelum migrasi:

```bash
php artisan sidulur:publish-config --force
php artisan sidulur:publish-migrations --force
php artisan sidulur:migrate --tenant=<slug-tenant>
```

## Pengujian

```bash
php vendor/bin/pest packages/sidulur/tests
vendor/bin/pint packages/sidulur
```
