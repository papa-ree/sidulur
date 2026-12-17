# Sidulur

Modul layanan sosial untuk Bale CMS. Menangani data warga, layanan per bidang, formulir dinamis, pendaftaran di meja, pengajuan ke bidang, verifikasi lapangan, dokumen privat, dan panel layanan di percakapan Vada.

Semua tabel Sidulur berada di database tenant. Paket ini bergantung pada `bale/core`, `bale/cms`, `bale/wara`, dan `bale/vada`.

## Fitur

- Data warga dan kartu keluarga. NIK, nomor KK, dan nomor HP disimpan terenkripsi, sedangkan pencarian exact memakai blind index HMAC-SHA256. Satu nomor HP dapat dipakai hingga 5 warga. NIK unik termasuk data terhapus. Warga dapat dihapus lunak dan dipulihkan, tetapi warga yang sudah punya pengajuan tidak dapat dihapus.
- Bidang, layanan, dan petugas. Petugas memiliki flag `is_pendaftaran`, `is_bidang`, dan `is_lapangan`, serta daftar bidang tugas. Petugas bidang dan lapangan wajib punya minimal satu bidang. Permission efektif adalah irisan permission role dengan flag petugas aktif dan bidangnya.
- Form builder per layanan: persyaratan tambahan (berkas, teks, textarea, number, date), field respon (text, textarea, number, date, select, file), dan field verifikasi lapangan. Identitas KTP, KK, dan HP diambil otomatis dari Data Warga, bukan dari form. Schema disalin ke pengajuan saat dibuat sehingga perubahan form tidak mengubah pengajuan lama.
- Pendaftaran tiga langkah: cari warga lewat NIK, nomor KK, atau nomor HP; pilih layanan aktif; isi formulir. Petugas dapat membuat warga baru sekaligus anggota keluarga dalam satu KK. Nomor tiket berformat `SDLR-YYYYMMDD-XXXX` dengan masa berlaku dari pengaturan tenant.
- Pengajuan dapat diselesaikan di meja pendaftaran atau diteruskan ke bidang. Bidang dapat menjadwalkan verifikasi lapangan, mencatat hasilnya, lalu menyelesaikan pengajuan dengan isian respon dan unggahan berkas respon. Dokumen hasil dapat diunggah setelah verifikasi lapangan selesai atau pengajuan selesai, dan penggantiannya menyimpan catatan riwayat.
- Dokumen warga dan pengajuan disimpan di disk privat. Gambar dikompresi ke WebP (kualitas 80, lebar maksimal 1600 px). Berkas disajikan lewat route ber-auth `sidulur.media` dengan pemeriksaan permission; tidak ada URL publik. Akses dokumen, pembukaan detail warga, dan perubahan bidang petugas tercatat di activity log.
- Notifikasi WhatsApp lewat `bale/wara` dikirim sebagai job antrean setelah transaksi commit, dengan 3 kali percobaan. Job memakai device kanal Vada aktif milik tenant dan `sidulur.whatsapp.purpose`. Notifikasi dikirim untuk tiket dibuat, jadwal verifikasi lapangan, dan pengajuan selesai; nomor HP kosong dilewati.
- Panel layanan di chat Vada: panel pemohon menampilkan data warga dan riwayat pengajuan, form layanan dapat membuat pendaftaran dari percakapan, dan berkas persyaratan dapat diambil dari media chat. Nomor yang dipakai bersama menampilkan pilihan warga lebih dulu.
- Role, permission, menu sidebar, dan pesan validasi bahasa Indonesia didaftarkan otomatis.
- Halaman Pengaturan tenant menyimpan masa berlaku tiket, masa berlaku tautan dokumen, nomor WhatsApp pusat, dan password dashboard eksekutif (di-hash). Nilai pengaturan di-cache per koneksi tenant.

## Kebutuhan

- PHP 8.3 dan Laravel 12
- `bale/core`, `bale/cms`, `bale/wara`, `bale/vada`
- Tenant aktif di `bale_lists`
- Queue worker untuk notifikasi WhatsApp
- Wilayah kecamatan dan desa dari `bale/core` (`core:seed-regions`)

## Instalasi

Tambahkan paket ke aplikasi lewat path repository, lalu jalankan installer:

```bash
composer require bale/sidulur

php artisan sidulur:install --all --tenant=<slug-tenant>
```

`sidulur:install` menjalankan tiga langkah:

1. Publikasi berkas `config/sidulur.php`.
2. Pembuatan permission dan role.
3. Publikasi migrasi ke `database/migrations/sidulur/`, lalu migrasi ke database tenant.

Tanpa `--tenant`, perintah menanyakan tenant yang akan dimigrasi. Tanpa `--all`, installer menampilkan pilihan langkah.

Langkah terpisah bila dibutuhkan:

```bash
php artisan sidulur:publish-config --force
php artisan sidulur:publish-migrations --force
php artisan sidulur:migrate --tenant=<slug-tenant>
```

Setelah memperbarui paket, jalankan ulang `sidulur:publish-config --force` dan `sidulur:publish-migrations --force` sebelum migrasi. Berkas `config/sidulur.php` yang lama belum memuat kunci `storage.bucket`, `storage.key`, dan `storage.secret`.

Setelah instalasi, isi variabel lingkungan:

```dotenv
SIDULUR_INDEX_KEY=
SIDULUR_TICKET_EXPIRY_DAYS=30
SIDULUR_DOCUMENT_LINK_DAYS=30
SIDULUR_DOCUMENT_DISK=sidulur
SIDULUR_DOCUMENT_BUCKET=
SIDULUR_ACCESS_KEY_ID=
SIDULUR_SECRET_ACCESS_KEY=
SIDULUR_WHATSAPP=
SIDULUR_WA_PURPOSE=sidulur
```

| Variabel | Keterangan |
|----------|------------|
| `SIDULUR_INDEX_KEY` | Kunci HMAC blind index. Harus sama dengan kunci di aplikasi bale-front; bila kosong memakai `APP_KEY`. Bila berbeda, pencarian NIK, KK, dan HP tidak menemukan data yang sudah ada. |
| `SIDULUR_TICKET_EXPIRY_DAYS` | Nilai awal masa berlaku tiket dalam hari (default 30). Dapat diubah di halaman Pengaturan tenant. |
| `SIDULUR_DOCUMENT_LINK_DAYS` | Masa berlaku tautan dokumen dalam hari (default 30), disimpan di pengaturan tenant. |
| `SIDULUR_DOCUMENT_DISK` | Nama disk penyimpanan dokumen (default `sidulur`). |
| `SIDULUR_DOCUMENT_BUCKET` | Nama bucket privat untuk berkas Sidulur. |
| `SIDULUR_ACCESS_KEY_ID` | Access key MinIO untuk bucket Sidulur. |
| `SIDULUR_SECRET_ACCESS_KEY` | Secret key MinIO untuk bucket Sidulur. |
| `SIDULUR_WHATSAPP` | Nomor WhatsApp pusat, dipakai sebagai nilai awal pengaturan tenant saat `sidulur:seed`. |
| `SIDULUR_WA_PURPOSE` | Purpose Wara yang dipakai saat mengirim pesan (default `sidulur`). |

Paket memakai disk `sidulur` (atau nilai `SIDULUR_DOCUMENT_DISK`). Bila disk itu belum didefinisikan di `config/filesystems.php`, paket mendaftarkannya saat runtime: di produksi sebagai disk `s3` privat dengan kredensial `SIDULUR_*` serta region, endpoint, dan path-style dari disk `s3`; di lingkungan lain sebagai disk `local` di `storage/app/sidulur`. Aplikasi ini sudah mendefinisikan disk `sidulur` di `config/filesystems.php` dengan variabel yang sama. Berkas disajikan lewat controller ber-auth, jadi tidak perlu `storage:link`. Aplikasi bale-front membaca bucket yang sama dan menyajikannya lewat signed route.

User MinIO untuk admin butuh `s3:GetObject`, `s3:PutObject`, `s3:DeleteObject`, dan `s3:ListBucket`. MinIO tidak mendukung ACL objek, jadi `s3:PutObjectAcl` bukan action yang valid.

### Role dan petugas

Installer membuat role berikut:

| Role | Permission |
|------|------------|
| `bale-sidulur-admin` | Seluruh permission Sidulur |
| `bale-sidulur-pendaftaran` | Warga, layanan, dan pendaftaran |
| `bale-sidulur-bidang` | Pengajuan masuk dan pemrosesan |
| `bale-sidulur-lapangan` | Verifikasi lapangan |

Role `root` mendapat seluruh permission Sidulur. Untuk role selain `root` dan `bale-sidulur-admin`, pengguna juga harus terdaftar sebagai petugas aktif dengan flag sesuai perannya. Petugas bidang dan lapangan harus ditugaskan ke minimal satu bidang. Petugas hanya dapat membuka pengajuan dari bidang yang ditugaskan.

## Perintah

| Perintah | Keterangan |
|----------|------------|
| `sidulur:install` | Publikasi berkas pengaturan, permission, dan migrasi |
| `sidulur:publish-config` | Publikasi `config/sidulur.php` |
| `sidulur:publish-migrations` | Publikasi stub migrasi ke `database/migrations/sidulur/` |
| `sidulur:migrate` | Migrasi ke database tenant (`--tenant=<slug>`) |
| `sidulur:seed` | Data awal idempotent: 2 bidang, 10 layanan, formulir, dan pengaturan (`--tenant=<slug>`) |
| `sidulur:demo` | Data demo untuk satu tenant: kartu keluarga, warga, dokumen, pengajuan, dan password dashboard (`--tenant=<slug>`) |
| `sidulur:bersihkan-syarat-master` | Hapus syarat identitas lama (KTP/KK/HP) dari schema formulir tersimpan dan naikkan versinya (`--tenant=<slug>`) |

`sidulur:seed` tidak menimpa data yang sudah ada. `sidulur:demo` tidak mengirim WhatsApp ke nomor contoh. Tanpa `--tenant`, perintah yang membutuhkan tenant menampilkan pilihan dari `bale_lists`.

## Tabel

| Tabel | Isi |
|-------|-----|
| `sidulur_family_cards` | Kartu keluarga |
| `sidulur_citizens` | Data warga |
| `sidulur_bidangs` | Bidang |
| `sidulur_officers` | Petugas |
| `sidulur_bidang_officer` | Penugasan petugas ke bidang |
| `sidulur_services` | Layanan |
| `sidulur_forms` | Formulir per layanan (JSON schema) |
| `sidulur_pendaftarans` | Pendaftaran dan tiket |
| `sidulur_pelayanan_bidangs` | Pengajuan ke bidang, jadwal, dan hasil verifikasi lapangan |
| `sidulur_timelines` | Riwayat status |
| `sidulur_documents` | Berkas warga, persyaratan, respon, dan hasil |
| `sidulur_settings` | Pengaturan tenant |

## Integrasi Vada

Paket ini mendaftarkan `SidulurContactContext` ke Vada bila kelas Vada tersedia, dan menyediakan halaman chat di `/cms/sidulur/chat` bila komponen Inbox Vada ada. Isinya:

- Panel pemohon di sisi kanan percakapan: satu warga, beberapa warga dengan nomor bersama, atau ajakan mendaftarkan warga baru.
- Form layanan di panel chat untuk membuat pendaftaran langsung dari percakapan.
- Pemilihan berkas persyaratan dari media percakapan.
- Penentuan device kanal Vada aktif milik tenant untuk pengiriman notifikasi WhatsApp.

Item menu Chat hanya tampil bila permission `vada.access` dimiliki dan tabel `vada_conversations` ada di database tenant.

## Rute

Semua rute berada di prefix `/cms/sidulur`, memakai middleware `web`, `auth`, `EnsureBaleSelected`, dan `SwitchBaleConnection`. Halaman meliputi overview, chat (bila Vada terpasang), data warga dan data terhapus, bidang, layanan, formulir, petugas, pendaftaran, pengajuan masuk, verifikasi lapangan, pengaturan, serta penyajian dokumen (`sidulur.media`).

## Pengujian

Tes memakai Pest dari root proyek:

```bash
php vendor/bin/pest packages/sidulur/tests
vendor/bin/pint packages/sidulur
```
