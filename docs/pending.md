# Daftar Tertunda dan Keputusan Reviewer - Family Hub

**Tujuan:** satu tempat untuk semua hal yang belum selesai dan butuh masukan reviewer: konflik spesifikasi, keputusan desain, pekerjaan yang sengaja ditunda, dan bukti yang masih menunggu. Daftar ini adalah ringkasan; bukti dan riwayat tetap ada di [logbook](logbook.md).

**Aturan pemakaian:**

1. Setiap batch perubahan wajib memeriksa daftar ini dan memperbarui item yang tersentuh, termasuk menambah item baru dan menutup item yang sudah diputuskan.
2. Setiap item punya ID stabil (`P-NN`), status, dan satu langkah berikutnya yang jelas.
3. Item yang butuh keputusan reviewer ditulis di bagian A dan dilaporkan juga di jawaban akhir batch.
4. Keputusan reviewer dicatat di logbook (`LOG-NNN`), lalu item di sini ditutup atau diubah menjadi pekerjaan tertunda di bagian B.
5. Jangan menandai item selesai hanya karena kode sudah ada; sertakan bukti verifikasi atau keputusan eksplisit.

**Status:** diperbarui terakhir pada LOG-082 (2026-12-07: tuning produksi Odroid-C2 & transisi runtime FrankenPHP + Laravel Octane; penambahan P-23).

## A. Butuh keputusan reviewer

| ID | Topik | Keputusan yang dibutuhkan | Dampak bila ditunda |
|---|---|---|---|
| P-09 | Bukti CI untuk commit setelah `731fb45` | Menunggu laporan reviewer; repo privat tanpa GitHub CLI/API terautentikasi. Commit fondasi hingga Phase 4 sudah di-push dan workflow berjalan otomatis, tetapi hasilnya belum bisa dibaca langsung dari mesin ini | Laporkan hasil SQLite/MariaDB per commit, lalu tutup item bila hijau; jangan sebut commit mana pun lulus CI sebelum ada laporan |
| P-23 | ADR runtime FrankenPHP + Octane & 2 test PHP sensitif tanggal (`LOG-082`) | Reviewer mengonfirmasi penerimaan transisi runtime produksi Nginx/PHP-FPM → FrankenPHP `v1.14.1` (PHP 8.6.0) + Laravel Octane `v2.26.0` (ADR baru atau amandemen ADR-011) serta perbaikan 2 test pra-ada yang gagal pada `2026-12-07` (`HouseholdBootstrapTest:37` dan `SchedulerAndDailyDigestTest:142`) | Dokumentasi arsitektur tetap memiliki catatan transisi runtime sementara di Masterplan/Runbook dan 2 test tanggal tersebut tetap gagal di suite penuh |

## B. Pekerjaan tertunda (tidak menahan batch saat ini)

*Saat ini tidak ada pekerjaan tertunda yang terbuka (seluruh item P-01 s.d. P-22 telah diputuskan/ditutup).*

## Riwayat penutupan item

| ID | Ditutup oleh | Catatan |
|---|---|---|
| P-19 | LOG-079 | Fitur 2FA Email OTP & 8 Recovery Codes sekali pakai (IMP-02, ADR-012, SEC-2) selesai diimplementasikan: migrasi kolom users, TwoFactorAuthService, Fortify pipeline interceptor, TwoFactorAuthenticatedSessionController, tampilan modal & copy recovery codes di ProfileSettings, 7 feature tests lulus 100% |
| P-22 | LOG-076 | Reviewer menyetujui penuh urutan prioritas pasca-MVP v1.1+ (04-IMPROVEMENT-PLAN.md) dimulai dari Gelombang 1 (IMP-01 Scheduler/Digest, IMP-02 2FA Email OTP, IMP-03 Split Transaksi), ADR-012 disepakati, ADR-013 Bot Telegram dibakukan, dan GLOSSARY.md dibuat |
| P-21 | LOG-066 | Command Artisan `php artisan core:send-test-email` dan Mailable `TestEmailMail` tersedia untuk verifikasi pengiriman email fisik via driver SMTP produksi maupun mode `log`. Dokumentasi `.env.example` dan runbook deploy diselaraskan |
| P-12 | LOG-061 | Modul Asset (Phase 3) selesai penuh (AST-01 sampai AST-12): skema 9 tabel, model & cast enum, UpdateMeter monotonik & offset kumulatif reset, WhatsApp link generator dengan normalisasi 62xxx & pesan template, RecordService/RenewDocument/DisposeAsset dengan sinkronisasi Finance expense & PlannedItem, UI Livewire aset/perawatan/dokumen/kerusakan/vendor/lokasi, sumber kalender/alert, widget dashboard, backup exporter, artisan commands, dan 23 feature test lulus |
| P-05 | LOG-056 | Reviewer menyetujui rekomendasi Opsi A: tidak perlu backfill periode keuangan lampau saat bootstrap household. `PeriodResolver` secara deterministik menghitung periode lampau dari setting awal jika ada transaksi bertanggal lampau |
| P-06 | LOG-056 | Reviewer menyetujui rekomendasi Opsi A: pengecualian permanen kolom `household_id` pada tabel `activity_log` (Spatie audit global berbasis polymorphic ULID). `HouseholdMember` tetap di-scope ketat via composite unique constraint `(household_id, slot)` dan foreign key `user_id` |
| P-15 | LOG-056 | Rate limiter 5 permintaan per menit per IP diterapkan pada endpoint `POST /forgot-password` melalui `RateLimiter::for('forgot-password')` di `FortifyServiceProvider` dan middleware `throttle:forgot-password` di `routes/web.php`, diverifikasi dengan feature test |
| P-16 | LOG-056 | `@playwright/mcp` dipasang secara global (`/usr/local/bin/playwright-mcp`) dan didaftarkan ke `.vscode/mcp.json` dengan flag `--no-sandbox`. Repository tetap bersih tanpa dependensi tambahan di `package.json` |
| P-18 | LOG-056 | Reviewer menyetujui kebijakan default reminder (Q-M9): maksimal 3 kali percobaan dengan staged backoff (5m, 15m, 30m), status terminal `failed`, dan kegagalan terisolasi per penerima |
| P-20 | LOG-056 | Reviewer menyetujui kebijakan retensi backup terenkripsi (Q-M11): disetel di `config/backup.php` (7 hari harian, 4 minggu mingguan, 6 bulan bulanan, 1 tahun tahunan; clean otomatis via scheduler 01:30) |
| P-08 | LOG-048 | Helper `HouseholdContext::runInContext(Household $household, callable $callback)` dibuat dan digunakan oleh `ReminderService` serta command scheduler `reminders:dispatch` untuk mengeksekusi delivery di bawah konteks tenant household terkait tanpa membocorkan state |
| P-14 | LOG-049 | `HouseholdInvitationMail` mengimplementasikan `ShouldQueue` (CORE-10) sehingga pengiriman email undangan berpindah ke antrean asinkron dan kegagalan mail driver tidak membatalkan atau memblokir transaksi undangan |
| P-01 | LOG-034 | Reviewer memutuskan dokumentasi jadi acuan; migrasi/model/aksi undangan diselaraskan ke §5.1 (`household_id` nullable, `email`, `type`, `revoked_at`), `accepted_by` dihapus karena tidak ada di spesifikasi |
| P-02 | LOG-036 | Reviewer memutuskan email undangan membawa tautan ke layar buat kata sandi; pengiriman tautan membuat akun household, dan `AcceptInvitation` menolak token bila email akun tidak cocok dengan email undangan |
| P-03 | LOG-036 | Reviewer memutuskan reset kata sandi masuk CORE-05: `Features::resetPasswords()` aktif dengan view proyek sendiri dan jawaban seragam untuk email tak dikenal |
| P-11 | LOG-036 | Route `invitation.show`, halaman penerimaan Livewire, email undangan, dan copy Indonesia tersedia serta diuji pada 360px/1280px light/dark; rate limit undangan dipisah ke P-14 |
| P-07 | LOG-039 | AC konkurensi CORE-04 diuji deterministik: unique `(household_id, slot)` menolak anggota ketiga tanpa guard aplikasi, race yang kalah gagal tertutup dengan pesan `household.invite_full` (bukan 500), dan slot unik per household. Tidak ada test proses paralel OS-level; batas itu dicatat di logbook |
| P-04 | LOG-041 | Reviewer memutuskan akun system admin murni akun manajemen: boleh membuat invite household baru tanpa menjadi anggota, dan pembuatan invite admin tetap milik CORE-05 sesuai lingkup masterplan (CORE-15 hanya panel + uji batas akses). Penerimaan undangan dan pembuatan household oleh akun admin kini ditolak. Alur A belum dibangun; jalur admin pertama tetap P-17 |
| P-10 | LOG-041 | Branch remote `core-01-foundation` (`42bda38`) dan `core-03-support` (`28ebeb2`) dihapus, begitu juga salinan lokalnya. Hanya `main` yang tersisa di remote |
| P-13 | LOG-041 | Hanya satu undangan aktif per household: `InviteHouseholdMember` mencabut undangan pending sebelumnya di dalam transaksi yang sama, sehingga token lama tidak bisa dipakai lagi |
| P-17 | LOG-043 | Command Artisan `php artisan core:create-admin` tersedia untuk membuat atau mempromosikan akun admin pertama dengan validasi email/password dan penolakan akun yang sudah memiliki membership household |
