# Runbook Deploy — Family Hub

**Status:** Draft untuk diselaraskan dengan instalasi Linux bare-metal aktual.  
**Rujukan:** [Masterplan](../00-MASTERPLAN.md) §12–14.

Riwayat pekerjaan dan bukti verifikasi dicatat di [logbook](../logbook.md); urutan implementasi dan gate CORE-02/CORE-16 mengikuti [rencana development](../development-plan.md). Runbook ini belum merupakan bukti deployment berhasil.

Scaffold saat ini hanya berjalan lokal melalui `php artisan serve` pada loopback; ini bukan Nginx/PHP-FPM/zrok atau deployment produksi. Jangan memakai konfigurasi session/cache berbasis file pada scaffold sebagai keputusan akhir operasional; verifikasi konfigurasi produksi sesuai implementasi sebelum deploy.

LOG-023: reviewer memilih SQLite dahulu dan menunda MariaDB. CI aktif main hanya SQLite; kompatibilitas MariaDB untuk perubahan lanjutan belum terverifikasi. Main memuat fondasi CORE-01, bukan checkpoint CORE-03/04 dari branch support. Keputusan merge ini bukan izin deploy/migrate atau bukti UAT.

LOG-025: reviewer menyatakan CORE-03 selesai dan meminta MariaDB kembali ke CI; workflow support kembali memakai matriks SQLite/MariaDB 10.11. Belum ada run baru dan belum ada bukti kompatibilitas MariaDB untuk skema household/CORE-04. Jangan memakai hasil CI fondasi LOG-014 sebagai bukti rilis, dan jangan menjalankan migration aplikasi atau deploy berdasarkan perubahan ini.

LOG-026: atas izin reviewer, checkpoint CORE-03/04 di-push dan di-merge ke `main` (`bcbbe86`) beserta skema household, policy/action, dan tenant support. Ini tetap bukan izin deploy: hasil CI remote belum terverifikasi, CORE-04/bootstrap belum selesai, dan belum ada migration path data produksi. Jangan menjalankan migration pada DB berisi data atau menganggap skema siap rilis.

LOG-029: job SQLite dan MariaDB lulus untuk `6d6f7bc` (laporan reviewer), menutup gate kompatibilitas skema pada CI. Ini tetap bukan bukti deploy/UAT; migration DB aplikasi dan provisioning masih tidak diizinkan.

Login/logout dan konfirmasi kata sandi dasar tersedia (LOG-011); LOG-030 dan LOG-036 menambahkan skema household, konteks tenant per request, alur undangan partner lewat email, penerimaan yang membuat akun, dan reset kata sandi. Yang belum ada: alur admin/provisioning `/admin`, rate limit undangan, antrean email, serta verifikasi email. Tidak ada akun persisten yang disediakan oleh setup ini. Jangan membuka akses publik atau menjalankan migrasi placeholder untuk membuat akun pertama; tunggu implementasi Core dan gate rilis.

**Pembaruan lokal LOG-019:** skema/model household dan ULID User/sessions kini tersedia untuk test SQLite in-memory, tetapi alur provisioning/policy/aksi membership belum selesai. Perubahan migrasi awal belum memiliki jalur upgrade data integer yang sudah ada. Jangan menerapkannya pada DB berisi data atau menganggap skema lokal ini siap produksi; verifikasi rilis, migration path, backup, dan gate Core terlebih dahulu.

**Checkpoint LOG-021:** policy dan action backend keluar/keluarkan partner/transfer ownership tersedia, dengan audit Spatie sinkron dalam transaksi. Migration activity_log memakai ULID (PK dan morph), bukan morph integer bawaan. Semua migration telah diuji migrate/rollback/re-migrate pada SQLite in-memory saja; belum MariaDB/paralel atau upgrade data lama. Belum ada caller halaman, provisioning atau akun persisten; ini bukan izin menjalankan migrasi aplikasi/deploy.

Runbook ini berlaku untuk deploy langsung di Linux bare-metal dengan Nginx, PHP-FPM, Laravel, dan zrok sebagai akses publik. Tidak menggunakan Docker. Jangan menyalin command, path, atau nama service sebelum disesuaikan dengan distro Linux, konfigurasi Nginx/PHP-FPM, dan versi aplikasi aktual. Jika prasyarat go-live belum terpenuhi, hentikan deploy.

## 1. Data lingkungan produksi

Catat nilai operasional di password manager atau tempat privat, bukan di Git:

| Informasi | Nilai |
|---|---|
| Host/server dan akses administrator | Odroid-C2 (Quad-core Cortex-A53 ARM64, 1.9 GiB RAM, eMMC) |
| Domain/URL HTTPS publik | `https://familyhub.digitizer.web.id` melalui Cloudflare Tunnel (`cloudflared.service`) |
| Metode akses jarak jauh | Cloudflare Tunnel (`cloudflared` → `127.0.0.1:80`); zrok tidak aktif di host ini |
| Distro/version Linux dan lokasi repo | Armbian 26.8.3 (`Ubuntu 26.04 Resolute` ARM64); `/var/www/Family-Hub` |
| Web & App Runtime | **FrankenPHP `v1.14.1` (PHP `8.6.0` ZTS + Caddy `v2.11.9`) + Laravel Octane `v2.26.0`** via `family-hub-octane.service` (`--workers=2 --max-requests=500`, `/etc/frankenphp/Caddyfile`, `trusted_proxies static 127.0.0.1 ::1`). Fallback nonaktif: Nginx (`worker_processes 1`) + PHP-FPM 8.5 (`ondemand`, `max_children = 4`) |
| Zona waktu server | Asia/Jakarta (catat nilai aktual server; zona waktu household dikonfigurasi di aplikasi) |
| Database & Caching | SQLite (mode WAL, synchronous NORMAL, cache_size -8000, temp_store MEMORY); Session/Cache via SQLite (tanpa Redis daemon) |
| Lokasi backup lokal dan off-site | Isi setelah target ditentukan |
| Kontak administrator/penerima alert | Isi sebelum go-live |

Jangan masukkan password, token, `APP_KEY`, kredensial SMTP, kunci VAPID, atau secret tunnel ke dokumen ini.

## 2. Prasyarat rilis

- [ ] Rilis berasal dari commit/tag yang diketahui; catat ID rilis dan waktu deploy.
- [ ] CI lulus: test, Pint, Larastan, serta kompatibilitas DB yang menjadi target produksi.
- [ ] Catatan rilis dan migrasi telah ditinjau; seluruh migrasi baru memiliki `down()`.
- [ ] Backup produksi terbaru berhasil dan pemulihan pernah diuji.
- [ ] Linux bare-metal, Nginx, PHP-FPM, ekstensi PHP, Composer, Node/build assets (bila dibutuhkan), dan kapasitas disk sesuai kebutuhan aplikasi.
- [ ] zrok client berjalan sebagai service yang terkelola; HTTPS publik, host, dan forwarded headers diuji end-to-end.
- [ ] Port PHP-FPM, DB, serta listener internal tidak diekspos langsung ke internet; akses admin SSH dibatasi.
- [ ] Secret produksi disimpan di `.env`/secret store di server, memiliki izin file terbatas, dan tidak masuk source control/log.
- [ ] SMTP uji berhasil; alamat admin untuk kegagalan backup tersedia.
- [ ] Q-M11 (retensi/penghapusan backup) telah diputuskan sebelum menyimpan data pengguna nyata.

Jangan melakukan migrasi database produksi sebelum ada backup terverifikasi.

## 3. Deploy pertama

1. Siapkan host dan direktori aplikasi dengan izin minimum yang diperlukan.
2. Ambil source pada tag/commit rilis yang disetujui. Jangan deploy dari branch kerja yang berubah-ubah.
3. Buat konfigurasi produksi dari `.env.example` secara lokal di server. Set minimum:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS;
   - `SESSION_SECURE_COOKIE=true`;
   - kredensial DB/SMTP, konfigurasi mail, VAPID, dan konfigurasi zrok sesuai keputusan final;
   - `BACKUP_ARCHIVE_PASSWORD` yang kuat dan tersimpan terpisah dari arsip backup.
4. Siapkan direktori persisten untuk database (SQLite bila dipilih), `storage/`, file privat, log, dan backup. Atur owner/group minimum yang diperlukan untuk Nginx/PHP-FPM; jangan membuat file sensitif world-readable.
5. Konfigurasikan Nginx ke document root `public/` dan PHP-FPM melalui socket/listener lokal. Pastikan hanya Nginx dan endpoint publik zrok yang menjadi jalur request; tolak akses langsung ke file konfigurasi, source, storage privat, dan dotfiles.
6. Pasang source pada rilis yang disetujui, install dependency produksi dari lockfile, dan build frontend sesuai prosedur implementasi. Jangan menjalankan aplikasi sebagai root.
7. Konfigurasikan worker, scheduler, PHP-FPM, Nginx, dan zrok client sebagai service Linux dengan restart policy dan log yang dapat diperiksa. Catat nama unit dan command aktual di runbook setelah diverifikasi.
8. Jalankan migrasi satu kali menggunakan user aplikasi; jangan menjalankannya serentak dari beberapa proses.
9. Jalankan cache/config/asset optimization sesuai dokumentasi versi aplikasi.
10. Buat akun admin/household pertama melalui jalur onboarding yang disetujui. Jangan mengaktifkan registrasi publik.
11. Pastikan Nginx, PHP-FPM, worker, scheduler, zrok client, dan DB sehat sebelum membuka akses pengguna.

Command instalasi dan nama unit systemd harus ditambahkan setelah distro serta konfigurasi host diketahui dan prosedur diuji.

### 3.1 Profil optimasi host Odroid-C2 (RAM 1.9 GiB, eMMC, Armbian Ubuntu 26.04 ARM64)

Sesuai evaluasi arsitektur hemat daya/memori (LOG-042) dan transisi runtime produksi LOG-082 (2026-12-07), terapkan parameter berikut di host produksi:

1. **Kernel & Memori OS:**
   - **ZRAM** (`/dev/zram0`, ~960 MB, prioritas 5) plus swap file eMMC (`/swapfile` 2 GB, prioritas 1) sebagai jaring pengaman darurat OOM killer.
   - Setel `/etc/sysctl.d/99-family-hub.conf` dan `/etc/sysctl.conf`:
     ```ini
     vm.swappiness = 10
     vm.vfs_cache_pressure = 50
     ```
2. **FrankenPHP + Laravel Octane (`family-hub-octane.service`):**
   - Binary `/usr/local/bin/frankenphp` (`v1.14.1`, PHP `8.6.0` ZTS, Caddy `v2.11.9`) menjalankan 2 worker memori-persisten (`--host=0.0.0.0 --port=80 --workers=2 --max-requests=500 --caddyfile=/etc/frankenphp/Caddyfile`) sebagai user `www-data` dengan `CAP_NET_BIND_SERVICE` dan `XDG_CONFIG_HOME`/`XDG_DATA_HOME` di `storage/app/frankenphp/`.
   - `/etc/frankenphp/Caddyfile`: `trusted_proxies static 127.0.0.1 ::1` (mempertahankan `X-Forwarded-Proto: https` dari `cloudflared`), `request_body { max_size 30MB }`, blokir dotfiles (kecuali `/.well-known/*`) dan file `*.sqlite*`, kompresi `encode zstd br gzip`, header `Cache-Control "public, max-age=31536000, immutable"` untuk `/build/*`, dan `php_server` menuju `public/frankenphp-worker.php`.
   - Binding tenant/aggregator (`HouseholdContext`, `CalendarAggregator`, `AlertAggregator`, `DashboardManager`, `HouseholdExportService`) terdaftar `scoped()` di `AppServiceProvider` dan `HouseholdContext` juga masuk daftar `flush` di `config/octane.php`.
3. **PHP & OPcache (`/etc/frankenphp/php.d/99-family-hub.ini`):**
   - Bytecode cache di shared memory agar CPU ARM tidak mengompilasi skrip berulang:
     ```ini
     memory_limit = 128M
     upload_max_filesize = 30M
     post_max_size = 32M
     opcache.enable = 1
     opcache.enable_cli = 1
     opcache.memory_consumption = 64
     opcache.interned_strings_buffer = 16
     opcache.max_accelerated_files = 10000
     opcache.validate_timestamps = 0
     opcache.jit = 0
     ```
   - Setiap deploy pembaruan kode/konfigurasi wajib menjalankan `su -s /bin/bash www-data -c "cd /var/www/Family-Hub && php artisan optimize"` lalu `systemctl reload family-hub-octane.service` (`php artisan octane:reload`). *(Catatan: sebelum menjalankan `php artisan test`, jalankan `php artisan optimize:clear` terlebih dahulu agar `bootstrap/cache/config.php` tidak menimpa konfigurasi `phpunit.xml`.)*
4. **SQLite WAL & Memory Pragmas:**
   - Ditegakkan di `config/database.php` dan `AppServiceProvider`:
     - Mode WAL (`PRAGMA journal_mode=WAL;`), `busy_timeout=5000`, `synchronous=NORMAL`.
     - `PRAGMA cache_size = -8000;` (8MB memori buffer SQLite).
     - `PRAGMA temp_store = MEMORY;` (tabel sementara di RAM).
5. **Zero-Daemon Cache/Session (Tanpa Redis):**
   - Tidak memasang daemon Redis (menghemat 30–50MB RAM dan 1 service tambahan).
   - Session & cache menggunakan driver `file` atau `database` (tabel SQLite dengan WAL).
6. **Zero-Node on Production Build:**
   - Jangan menjalankan `npm run build` saat jam sibuk atau tanpa kebutuhan rilis karena lonjakan CPU/RAM pada Cortex-A53; sinkronkan `public/build/` dari development/CI bila memungkinkan.
7. **Zero-Idle-RAM Queue Drain (`/etc/cron.d/family-hub-queue`):**
   - Daemon selalu-aktif `family-hub-worker.service` (~54 MB idle RSS) dinonaktifkan dan diganti cron tiap menit dengan `flock` + `--stop-when-empty`:
     ```cron
     * * * * * www-data /usr/bin/flock -n /tmp/family-hub-queue.lock /usr/bin/php /var/www/Family-Hub/artisan queue:work --stop-when-empty --tries=3 --max-time=50 --memory=64 >> /dev/null 2>&1
     ```
8. **Fallback Nginx + PHP-FPM (Nonaktif, Siap Rollback):**
   - `/etc/nginx/nginx.conf` (`worker_processes 1;`), `/etc/php/8.5/fpm/pool.d/www.conf` (`pm = ondemand`, `pm.max_children = 4`, `pm.process_idle_timeout = 10s`, `pm.max_requests = 500`), dan `/etc/php/8.5/fpm/conf.d/99-family-hub.ini` (OPcache tuned) dipertahankan dalam status `disabled`/stopped untuk rollback cepat bila dibutuhkan (`systemctl stop family-hub-octane && systemctl start php8.5-fpm nginx`).

## 4. Deploy pembaruan

1. Catat versi aktif dan pastikan backup terbaru sukses.
2. Tinjau changelog, perubahan konfigurasi, migrasi, dan dampak kompatibilitas.
3. Ambil rilis baru pada direktori/release terpisah atau mekanisme yang mempertahankan versi sebelumnya. Jangan menimpa source aktif tanpa jalur kembali.
4. Ikuti urutan update yang diuji: hentikan/drain worker bila migrasi memerlukan, jalankan migrasi satu kali dengan user aplikasi, lalu restart proses worker/scheduler dan reload service yang perlu.
5. Periksa health check, log startup, status queue/scheduler, login, dan operasi baca/tulis penting.
6. Catat hasil, waktu, versi sebelum/sesudah, dan masalah yang ditemukan.

### Rollback

- Rollback kode hanya dilakukan jika versi aplikasi sebelumnya kompatibel dengan skema database yang sudah termigrasi.
- Jangan menjalankan `migrate:rollback` secara spontan di produksi. Migrasi yang sudah menyentuh data dapat menyebabkan kehilangan atau inkonsistensi.
- Jika migrasi tidak kompatibel atau data berubah, hentikan perubahan lanjutan dan ikuti prosedur restore § `backup-restore.md` setelah memahami kehilangan data sejak backup.
- Catat insiden dan penyebab sebelum deploy ulang.

## 5. Pemeriksaan sesudah deploy

- [ ] URL HTTPS publik melalui zrok dan forwarded headers valid end-to-end; pastikan informasi scheme/host yang dilihat Laravel benar.
- [ ] Login, logout, invite-only, dan pemulihan sesi bekerja.
- [ ] App/worker/scheduler/DB sehat; tidak ada exception berulang atau job tertahan.
- [ ] Scheduler menjalankan reminder, backup, purge, dan job modul pada jadwal yang benar.
- [ ] Email undangan dan notifikasi uji diterima.
- [ ] File privat dapat dibuka oleh pemilik yang berwenang dan ditolak untuk user/household lain.
- [ ] PWA dapat diperbarui; logout membersihkan cache sensitif.
- [ ] Backup pasca-deploy berhasil dan dapat ditemukan di target yang dikonfigurasi.

## 6. Pemantauan dan eskalasi

Periksa secara berkala: kapasitas disk, status backup/off-site, umur backup terakhir, queue gagal/tertunda, ketersediaan HTTPS publik melalui zrok, service Nginx/PHP-FPM/zrok, dan notifikasi admin. Pada dugaan kebocoran atau korupsi data: batasi akses, jangan menghapus log/backup, dokumentasikan waktu dan gejala, lalu pulihkan hanya setelah cakupan dampak diketahui.

---

## Keputusan yang wajib ditutup

- Q-M1: indikator skala untuk migrasi zrok ke Cloudflare Tunnel.
- Q-M2: distro/version, kapasitas host, lokasi direktori, dan unit service aktual.
- Q-M3: penyedia SMTP dan prosedur rotasi kredensial.
- Q-M11: retensi backup, lokasi off-site, serta penghapusan data dari backup.
- Pilihan DB produksi: SQLite atau MariaDB, termasuk path database, backup konsisten, dan prosedur restore aktual.
