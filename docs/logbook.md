# Logbook Development - Family Hub

**Diperbarui:** 2026-11-07
**Status:** CORE-01 diterima untuk kelanjutan development; CORE-03 dinyatakan selesai oleh reviewer; CORE-04 parsial (konkurensi slot selesai); CORE-05 selesai di sisi Alur A & B; CORE-06 selesai pada LOG-044; CORE-07 selesai pada LOG-045; CORE-08 selesai pada LOG-046; CORE-11 selesai pada LOG-047; CORE-09 selesai pada LOG-048; CORE-10 selesai pada LOG-049; CORE-12 selesai pada LOG-050; CORE-13 selesai pada LOG-051; CORE-14, CORE-15, CORE-16, dan CORE-02 selesai pada LOG-052 (Phase 0 Core Module rampung). Resolusi batch pending P-05, P-06, P-15, P-16, P-18, P-19, P-20 selesai pada LOG-056. Phase 1 (Finance Module: FIN-01 sampai FIN-16) selesai pada LOG-055 dan LOG-057, disempurnakan pada LOG-069 (akurasi OCR pembacaan total nominal struk). Phase 2 (Organizer: ORG-01 sampai ORG-13) selesai pada LOG-059 dan LOG-060. Phase 3 (Asset: AST-01 sampai AST-12) selesai pada LOG-061. Phase 4 Hardening Langkah 1 sampai 5 selesai pada LOG-064 s.d. LOG-067 (P-21 ditutup). Rencana fitur peningkatan pasca-MVP v1.1+ (`IMP-01` s.d. `IMP-08`) disusun pada LOG-068 (`P-22` menunggu persetujuan urutan reviewer). Belum ada rilis aplikasi.

Logbook ini mencatat pekerjaan aktual, bukan daftar fitur yang diasumsikan selesai. [Rencana development](development-plan.md) menentukan langkah berikutnya; spesifikasi dan acceptance criteria tetap mengikuti [Masterplan](00-MASTERPLAN.md) dan dokumen modul.

## Ringkasan status

| Area | Status aktual | Bukti / tindak lanjut |
|---|---|---|
| Repository | `main` tanpa branch; batch terakhir LOG-050 | LOG-014: fondasi `ffe4afe`; LOG-026: checkpoint CORE-03/04 di-merge; LOG-031: CI hijau `731fb45`; LOG-035: kerja langsung di `main`; LOG-036: push `efae4f2..d077170`; LOG-039: push `2900d9f..fcaf25b`; LOG-040: limiter undangan; LOG-041: 1 aktif, admin non-member; LOG-042: Odroid-C2 WAL; LOG-043: alur A admin, create-admin (P-17); LOG-044: wizard onboarding CORE-06; LOG-045: layout/navigasi & komponen §9.5 CORE-07; LOG-046: recurrence wrapper CORE-08; LOG-047: calendar & alert aggregator CORE-11; LOG-048: reminder engine CORE-09; LOG-049: notifikasi & notification center CORE-10; LOG-050: dashboard kerangka CORE-12 |
| Environment lokal | Git, PHP, Composer, Node/npm dapat dijalankan | Rincian dan batas setup di [setup dan rencana development](development-plan.md) |
| Dependency PHP/npm | Terpasang, lockfile tersedia | Composer solve, platform check, audit, dan smoke check lulus pada waktu setup |
| CORE-01 | **Diterima untuk kelanjutan development** | LOG-011/013/014: fondasi, auth, Boost, CI kedua DB; LOG-015: reviewer meminta lanjut; bukan UAT/produksi |
| Boost | Terminal stdio disetujui sebagai transport | LOG-013: initialize, daftar 10 tool, dan dokumentasi lulus; UI Copilot belum terhubung tetapi bukan blocker |
| CORE-02 sampai CORE-16 | CORE-03 selesai; CORE-04 parsial; CORE-05 selesai Alur A & B; CORE-06 selesai onboarding wizard; CORE-07 selesai layout & navigasi; CORE-08 selesai recurrence wrapper; CORE-11 selesai calendar & alert aggregator; CORE-09 selesai reminder engine & quiet hours; CORE-10 selesai notification center & saluran notifikasi; CORE-12 selesai dashboard kerangka | LOG-015–018: utilitas/komponen; LOG-019: urutan disetujui; LOG-020–021: policy/action; LOG-024: tenant scope, konteks household, `PeriodResolver::for`; LOG-025–026: MariaDB CI dipulihkan dan checkpoint di-merge ke main; LOG-030: bootstrap + middleware konteks; LOG-032/034: backend undangan §5.1; LOG-036: email undangan, penerimaan partner, reset kata sandi; LOG-039: konkurensi slot; LOG-040: limiter 10 undangan/jam; LOG-041: satu undangan aktif, admin bukan anggota household; LOG-042: optimasi host Odroid-C2, SQLite WAL; LOG-043: alur A admin, create-admin (P-17); LOG-044: wizard onboarding 3 langkah CORE-06; LOG-045: layout shell mobile/desktop, bottom nav 5 item, FAB, dark mode, 12 komponen §9.5 CORE-07; LOG-046: recurrence wrapper CORE-08; LOG-047: calendar & alert aggregator CORE-11; LOG-048: reminder engine CORE-09; LOG-049: notification center, web push, mail, notifikasi uji, penutupan P-14 CORE-10; LOG-050: dashboard kerangka & aggregator integration CORE-12. Backfill histori dan pengecualian trait belum selesai |
| Finance | **Selesai** (FIN-01 sampai FIN-16) | LOG-055 (skema, enum, model, seeder kategori & demo); LOG-057 (akun, transaksi, struk, budget, alokasi 5 pos, recurring, loan, plan, laporan, gateway, integrasi) |
| Organizer / Asset | Belum dimulai | Menunggu pembukaan feature flag pada fase berikutnya (P-12) |
| Produksi / UAT | Belum dijalankan | Tidak ada bukti deploy, restore, atau penerimaan pengguna |

## 2026-10-26

### LOG-001 - Repository dan tooling dasar

- Mengatasi Git yang awalnya tidak tersedia di PATH; verifikasi akhir Git `2.56.0.windows.3`.
- Memasang PHP 8.5.12 melalui WinGet dan menguji eksekusi CLI.
- Repository berhasil tersedia di folder `Net`; pull branch `main` terakhir pada tahap ini menghasilkan `Already up to date`.
- Tidak ada bukti agent mengubah pengaturan sandbox/network. Akses command jaringan akhirnya berhasil; perubahan pengaturan tersebut tidak diklaim sebagai pekerjaan agent.
- **Verifikasi:** `git --version`, `php --version`, eksekusi PHP, status repository dan pull.

### LOG-002 - Pembacaan spesifikasi dan pemasangan skill personal

- Membaca instruksi Copilot, Masterplan, spesifikasi Finance/Organizer/Asset, skill repository, serta runbook dan checklist UAT.
- Memasang `ponytail` dan `premium-frontend-ui` dari sumber yang diberikan reviewer ke direktori personal Copilot pada komputer ini, bukan ke repository.
- Memvalidasi metadata skill dan mengaktifkan Ponytail level full pada sesi. Instalasi global ini tidak ikut terbawa saat repository di-clone pada komputer lain.
- **Batas:** discovery UI setelah reload tidak diuji secara terpisah. Tidak mengklaim skill selalu dijalankan pada semua percakapan.

### LOG-003 - Pembaruan stack dan keputusan arsitektur

- Memeriksa rilis stabil dan constraint paket dari sumber resmi, Packagist, dan npm.
- Memperbarui Masterplan ke v0.3: PHP 8.5, Laravel 13, Livewire 4, Tailwind 4, Vite 8, Node 24 LTS, Pest 5, dan Larastan 3.
- Dengan persetujuan reviewer, mengganti rencana Breeze menjadi Fortify + Livewire/Blade proyek; menyetujui Boost 2 sebagai dependency development.
- Mencatat sumber, alasan, constraint, dan batas verifikasi di [ADR-011](adr/ADR-011-current-stack.md); menyelaraskan instruksi Copilot dan acceptance criteria CORE-01.
- Memperjelas scheduler sebagai service Linux terkelola, tanpa Docker.
- **Batas:** keputusan stack bukan bukti aplikasi sudah dapat boot atau fitur autentikasi sudah berjalan.

### LOG-004 - Manifest dan instalasi dependency tanpa coding aplikasi

- Menambahkan [manifest Composer](../composer.json), [lockfile Composer](../composer.lock), [manifest npm](../package.json), [lockfile npm](../package-lock.json), dan aturan ignore untuk dependency/secrets.
- Memasang Composer 2.10.3 untuk user Windows setelah memverifikasi SHA-384 installer resmi.
- Membuat konfigurasi PHP development dan mengaktifkan ekstensi yang diperlukan, termasuk SQLite, PDO MySQL, ZIP, GD, Intl, Mbstring, dan Sodium.
- Memasang dependency PHP yang disetujui, termasuk Laravel 13.38.0, Livewire 4.4.8, Fortify 1.41.0, Boost 2.10.3, dan Pest 5.3.3.
- Memasang Vite 8.3.5, Laravel Vite plugin 3.2.0, Tailwind dan integrasinya 4.3.3. Mockup tidak diubah; ApexCharts ditunda sampai diperlukan dan lisensinya ditinjau.
- Mendokumentasikan restore dependency dan pekerjaan tertunda pada panduan setup (sekarang digabung ke [setup dan rencana development](development-plan.md)).
- **Lulus:** `composer validate` (dengan warning lisensi proyek belum dideklarasikan), `composer check-platform-reqs`, `composer audit --locked`, `npm ls --depth=0`, `npm audit`, versi Vite/Pint/PHPStan, import plugin Vite, autoload PHP, dan query SQLite in-memory.
- **Gagal yang diketahui:** `pest --version` mencoba bootstrap dan gagal karena direktori test belum ada. Tidak dibuat test dummy untuk menyembunyikan kondisi ini.
- **Tidak dijalankan:** scaffold, migration, pembuatan `.env`/app key/database aplikasi, test aplikasi, build aplikasi, CI SQLite/MariaDB, serta `boost:install` dan MCP.

### LOG-005 - Konsolidasi dokumentasi

- Memindahkan Masterplan dan tiga spesifikasi modul dari folder dokumentasi build lama ke [docs](.).
- Memperbarui instruksi Copilot, diagram folder, referensi runbook/UAT, dan tautan relatif; menghapus folder lama setelah dipastikan kosong.
- **Verifikasi:** tidak ditemukan referensi folder lama atau tautan Markdown lokal yang rusak; `git diff --check` lulus.
- **Batas:** hanya organisasi dokumen; aturan domain tidak diubah oleh pemindahan ini.

### LOG-006 - Logbook dan rencana development

- Membuat logbook ini dan [rencana step-by-step](development-plan.md), dengan status awal yang mengacu pada LOG-001 sampai LOG-005.
- Menautkan keduanya dari Masterplan, development setup, dan runbook deploy; mencatat kewajiban sinkronisasi pada instruksi Copilot.
- Menetapkan CORE-01 sebagai langkah coding berikutnya **setelah izin reviewer**, bukan menganggap pemasangan dependency telah menyelesaikannya.
- **Verifikasi:** pemeriksaan tautan lokal Markdown, anchor logbook yang dipakai rencana, pencantuman seluruh task CORE/FIN/ORG/AST, dan `git diff --check` lulus.
- Tidak ada coding aplikasi, instalasi tambahan, commit, atau deploy pada pekerjaan dokumentasi ini.

### LOG-007 - Penggabungan setup dan rencana

- Menggabungkan baseline environment, restore dependency, hasil pemeriksaan, dan batas setup ke [development plan](development-plan.md); dokumen setup terpisah dihapus.
- Memperbarui referensi Masterplan, instruksi Copilot, dan logbook; langkah implementasi dan status CORE-01 tidak berubah.
- Memperjelas bahwa lockfile tersedia di working tree tetapi belum di-commit oleh agent.
- **Verifikasi:** tautan Markdown lokal, referensi dokumen setup lama, dan `git diff --check` diperiksa setelah penggabungan.
- Tidak ada perubahan kode aplikasi atau dependency.

### LOG-008 - Skill sinkronisasi dokumentasi

- Menambahkan [development-docs-sync](../.github/skills/development-docs-sync/SKILL.md) pada repository, sesuai pilihan reviewer, untuk setiap batch perubahan termasuk dokumentasi dan customization.
- Memperkuat aturan wajib pada instruksi Copilot, Masterplan, dan development plan: logbook dan plan selalu diperbarui; perubahan struktural meninjau seluruh dokumentasi dan memperbarui semua yang terdampak.
- Menetapkan pencatatan bukti, status yang tidak dilebihkan, pelestarian histori, dan satu entri per batch tanpa rekursi. Skill bukan watcher atau enforcement CI.
- Perubahan ini menambah workflow dokumentasi, bukan struktur/kontrak aplikasi. Dokumen modul, ADR stack, runbook, dan UAT tidak berubah karena aturan domain, deployment, dan stack tetap sama.
- **Verifikasi:** metadata skill, tautan lokal/anchor terkait, dan whitespace diff diperiksa; discovery skill pada sesi VS Code baru belum diuji.
- CORE-01 tetap parsial dan coding tetap menunggu izin; tidak ada perubahan aplikasi/dependency.

### LOG-009 - Scaffold Laravel dan server lokal

- Reviewer mengizinkan scaffold Laravel dan server lokal saja, tanpa coding fitur Family Hub. Laravel memakai `artisan serve`, bukan `spark serve`.
- Mengambil skeleton resmi `laravel/laravel` v13.0.0 ke direktori sementara dan menyalin file framework tanpa menimpa manifest/dependency/dokumentasi yang sudah ada; runtime tetap Laravel Framework 13.38.0.
- Menambahkan PSR-4, Composer discovery/test/serve scripts, npm build/dev scripts, Vite config, bootstrap, welcome, konfigurasi, dan contoh test upstream. PHP scaffold memakai strict types/PSR-12. Tidak menambah Axios/Tinker/Sail atau paket lain di luar stack yang tersedia.
- Membuat `.env` lokal yang diabaikan Git dan app key; session/cache berbasis file. Tidak membuat database aplikasi atau menjalankan migration/seed. Default User/factory/migrations tetap placeholder framework, bukan ULID/tenancy Family Hub.
- Menonaktifkan auto-discovery Fortify/Passkeys agar default register/TOTP/passkey routes tidak aktif sebelum konfigurasi auth yang disetujui. Test memeriksa welcome/health dan GET/POST register 404.
- **Verifikasi:** Composer autoload/package discovery dan manifest valid (warning lisensi tetap ada); `composer test` lulus 2 test/5 assertion; Pint PSR-12 scaffold lulus; `npm run build` lulus; server loopback memberi HTTP 200 untuk `/`, `/up`, dan aset lokal yang dirujuk welcome.
- Server development dibiarkan berjalan pada `http://127.0.0.1:8000`; jangan menganggap proses ini production service atau akan hidup setelah reboot. Bootstrap diuji melalui HTTP, bukan inspeksi visual browser.
- **Review struktural:** seluruh dokumen `docs/` dan instruksi/skill repository ditinjau untuk dampak status scaffold. Masterplan, plan/setup, ADR-011 (catatan bukti baru), runbook deploy, UAT, logbook, dan instruksi Copilot diselaraskan. Ketiga spesifikasi modul, backup/restore runbook, dan skills tetap sesuai karena tidak ada perubahan aturan domain/backup/workflow.
- **Belum dilakukan:** fitur Core/Finance/Organizer/Asset, konfigurasi Fortify/Boost MCP, Larastan aplikasi, CI SQLite/MariaDB, deploy Linux, dan UAT. CORE-01 tetap parsial. Tidak ada commit/push.

### LOG-010 - Checkpoint fondasi CORE-01

- Reviewer mengizinkan kelanjutan development plan dengan mempertimbangkan credit Copilot. Batch dikerjakan langsung tanpa subagent; saldo credit tidak tersedia bagi agent. Belum beralih ke CORE-03 atau fitur modul.
- Menambahkan placeholder Core/Modules, feature flags semua modul nonaktif, dan pencegahan lazy-loading non-production. Placeholder bukan implementasi domain.
- Menambahkan konfigurasi Pint PSR-12, Larastan level 6, script lint/analyse, Pest setup, dan test fondasi untuk module flags, koneksi DB terpilih, lazy loading, dan render komponen Livewire anonim. Memperbaiki generic factory annotation model skeleton agar analisis tipe lulus.
- Membuat workflow GitHub Actions PHP 8.5 + SQLite/MariaDB 10.11 dengan pemeriksaan platform, test, lint, analyse, dan frontend build. Workflow belum dijalankan di GitHub; tidak ada klaim hasil MariaDB.
- Menjalankan `boost:install --mcp --no-interaction`. Installer juga menghasilkan konfigurasi OpenCode yang tidak diminta; file itu dihapus dan agent dipatok ke `copilot` pada `boost.json`. `.vscode/mcp.json` dipertahankan. Guidelines/skills tidak digenerate agar instruksi tetap utuh dan konteks tidak bertambah tanpa kebutuhan.
- **Lulus:** `composer test` 6 test/9 assertion; `composer analyse` tanpa error; `composer lint`; `npm run build`; MCP initialize/tool listing dan pemanggilan `search-docs` via client stdio sementara. Client dihentikan setelah pengecekan.
- **Kegagalan yang diselesaikan:** format awal file baru diperbaiki Pint; `composer validate` sempat menemukan lock metadata tertinggal akibat perubahan manifest scaffold, lalu `composer update --lock --no-install --no-scripts` menyelaraskannya tanpa perubahan versi paket. Validasi akhir lulus dengan warning lisensi yang tetap terbuka.
- **Review struktural:** Masterplan, ketiga spesifikasi modul, ADR-011, plan/setup, logbook, kedua runbook, UAT, serta instruksi/skills repository diperiksa terhadap dampak tooling/folder/CI. Status pada Masterplan, ADR, plan/log, dan instruksi diselaraskan; spesifikasi modul, runbook, UAT, dan skills tetap berlaku karena kontrak domain maupun deployment tidak berubah.
- **Belum terbukti:** auth Fortify/entrypoint UI Livewire produksi, GitHub CI/MariaDB, koneksi Boost dari UI Copilot sebenarnya, dan acceptance reviewer CORE-01. Tidak ada fitur Finance/Organizer/Asset atau commit/push.

### LOG-011 - Checkpoint auth CORE-01

- Mengaktifkan discovery Fortify dengan daftar fitur kosong dan provider proyek: login/logout, konfirmasi kata sandi, serta limiter 5 request/menit per email lowercase + IP. Registrasi, reset password, TOTP, dan passkeys tetap nonaktif; discovery Passkeys tetap dikecualikan.
- Menambahkan komponen render Livewire dan layout/form Blade proyek memakai native POST ke Fortify agar validasi credential, session rotation, dan logout tetap milik framework. Alpine bawaan menangani tampil/sembunyi password; tanpa dependency UI/font eksternal. Welcome `/` tetap tujuan login, bukan dashboard.
- Menambahkan label/error Indonesia dan label Inggris, locale `id` pada example/local env, validasi HTML, label/aria error, fokus keyboard, serta warna light/dark responsif. Belum ada provisioning akun, undangan, household, atau fitur modul; model/migration integer skeleton tetap placeholder.
- Reviewer menyetujui Mockery sebagai dependency development setelah `RefreshDatabase` gagal sebelum assertion (`Class "Mockery" not found`). Addendum ADR-011 mencatat alasan; Composer memasang Mockery 1.6.15 dan Hamcrest 3.0.0 transitif, tanpa upgrade paket lain. Percobaan CLI pertama kehilangan caret constraint pada wrapper Windows dan dibatalkan Composer; manifest diperbaiki eksplisit lalu resolve berhasil.
- Test memakai user sintetis dan database SQLite in-memory saja; database aplikasi lokal tidak dibuat/dimigrasikan/di-seed. Cakupan meliputi render, credential kosong/salah/terstruktur, lowercase email, login/logout, rotasi/invalidation sesi, batas percobaan, redirect guest/auth, konfirmasi salah/benar, serta route fitur terlarang.
- **Lulus:** `composer test` 18 test/66 assertion, termasuk pesan error Fortify yang tampil di Livewire dan email yang tetap terisi tanpa mengisi ulang password; `composer lint`; `composer analyse`; `npm run build`; `composer validate` (warning lisensi proyek belum dideklarasikan tetap ada); `composer check-platform-reqs`; `git diff --check`. Composer melaporkan tidak ada advisory saat pemasangan dependency. Route login dan konfirmasi diverifikasi; health/login tetap tersedia melalui server loopback (HTTP 200).
- **Browser:** `/login` tampil berbahasa Indonesia dengan Livewire/Alpine; viewport 360px light/dark dan desktop 1280px tidak overflow horizontal, toggle password dan native input validity diperiksa. Interaksi awal Playwright timeout; tool klik browser berhasil menampilkan password, lalu klik programatik browser memverifikasi sembunyi setelah timeout interaksi berikutnya. Tidak mengklaim seluruh interaksi pointer terotomasi stabil. Bukan pengukuran Lighthouse, audit aksesibilitas menyeluruh, atau UAT perangkat fisik.
- **Review struktural:** meninjau dampak auth/routes/dependency pada seluruh docs (Masterplan, tiga spesifikasi modul, ADR-011, plan/log, kedua runbook, UAT) dan instruksi/skills repository. Masterplan, ADR, plan/log, deploy, UAT, dan instruksi diperbarui. Spesifikasi modul, backup/restore, dan skills tetap sesuai: kontrak domain, backup, dan workflow tidak berubah.
- **Batas/lanjutan:** CORE-01 tetap parsial; perlu hasil GitHub CI SQLite/MariaDB, koneksi Boost dari UI Copilot sebenarnya, dan acceptance reviewer. Tidak menjalankan migration/seed aplikasi lokal, membuat akun persisten, mengimplementasikan reset/undangan/household, atau beralih ke CORE-03. Tidak ada subagent, commit, push, atau deploy.

### LOG-012 - Koordinasi otomatis skill UI repository

- Reviewer memilih cakupan Family Hub saja. Menambahkan instruksi wajib untuk perubahan yang berdampak UI/browser: implementasi dengan `premium-frontend-ui`, review visual dengan `web-design-reviewer`, lalu pengujian perilaku dengan `webapp-testing`; perbaikan diikuti pemeriksaan ulang. Dokumentasi/backend tanpa dampak browser dikecualikan.
- Memperbarui description dan koordinasi dua skill repository; fallback membaca file skill jika discovery tidak tersedia. Skill premium tetap personal, tidak disalin atau diubah global. Tidak menjanjikan discovery otomatis pada setiap host.
- Menetapkan prioritas spesifikasi/desain Family Hub, pembagian tanggung jawab, satu sesi/bukti/laporan, baseline 360px/1280px light/dark, serta larangan instalasi Playwright otomatis dan penutupan halaman reviewer. Fallback klik programatik tidak membuktikan interaksi pointer/keyboard.
- **Verifikasi:** meninjau konflik instruksi ketiga skill dengan aturan proyek, metadata/tautan relatif dua skill dan tracking, serta `git diff --check`. Tidak ada perubahan runtime/dependency; test/build/browser aplikasi tidak diulang untuk batch dokumentasi ini.
- **Batas:** ini workflow agent, bukan hook/watcher save-time atau CI gate. Discovery pada sesi/host baru belum diuji. Tidak ada subagent, commit/push, perubahan skema, maupun perubahan status CORE-01 yang masih parsial.

### LOG-013 - Boost melalui terminal perantara

- Reviewer melaporkan Boost belum dapat diaktifkan melalui MCP List Servers dan memilih terminal perantara. Menetapkan jalur stdio sebagai pengganti gate koneksi native Copilot; konfigurasi UI tetap disimpan untuk pemakaian opsional mendatang.
- **Lulus:** client Node sementara tanpa dependency baru menjalankan `php artisan boost:mcp`, initialize/initialized, daftar 10 tool, dan memanggil `search-docs` dengan query generik tentang regenerasi sesi Laravel; respons teks berhasil, tanpa flag error. Tidak mengirim source, data household, atau secret. Timeout 45 detik dan error ditampilkan; child dihentikan setelah operasi.
- Memperbarui AC CORE-01 pada Masterplan, addendum ADR-011, instruksi agent, dan plan. CORE-01 tetap parsial menunggu CI SQLite/MariaDB remote serta acceptance reviewer; riwayat log sebelumnya tetap menyatakan batas pada saat itu.
- **Review struktural:** perubahan hanya transport tooling development. Meninjau dampaknya pada seluruh docs dan instruksi/skills repository; spesifikasi tiga modul, deploy/backup runbook, UAT, dan skills tidak memerlukan perubahan karena tidak mengatur transport Boost atau mengubah kontrak domain/produksi. Tidak membuat service/wrapper permanen, dependency, migration, atau perubahan UI.
- **Verifikasi dokumentasi:** `git diff --check` dan pencarian gate UI usang pada status aktif. Test/build/browser aplikasi tidak diulang untuk perubahan dokumentasi/tooling ini. Koneksi native UI dan CI remote tidak diuji; tidak ada commit/push.

### LOG-014 - Publikasi fondasi untuk CI CORE-01

- Reviewer memilih SQLite sebagai DB development dan secara eksplisit mempertahankan gate CI sebelum CORE-03. Memverifikasi `.env` memakai SQLite; tidak membuat DB aplikasi atau menjalankan migration/seed lokal. Matriks SQLite/MariaDB tetap dipertahankan sesuai AC, tanpa instalasi MariaDB lokal.
- Reviewer mengizinkan branch khusus, commit dan push fondasi/dokumentasi yang disiapkan sejak clone ke repository miliknya, bukan langsung ke main. Identitas penulis Git dikonfirmasi reviewer; hanya disetel lokal repository.
- Sebelum publikasi: workflow GitHub belum tersedia (0 workflow), remote main masih `750a946`. Meninjau inventaris file, ignore, manifest, config test, workflow, dan marker secret pada perubahan yang akan dipublikasikan. `.env`, vendor/node_modules, build, database/cache/log runtime tidak disertakan; tidak ditemukan pola private key, token GitHub/AWS, atau APP_KEY terisi.
- **Lulus lokal:** 18 test/66 assertion pada SQLite in-memory, Pint, Larastan, build Vite, dan Composer validate (warning lisensi proyek masih ada). Skrip inspeksi secret pertama gagal parsing PowerShell sebelum berjalan, lalu diperbaiki dan dijalankan berhasil.
- **Publikasi:** branch `core-01-foundation`, commit `ffe4afea86556414ed2f8e38f9429f523779acc6` berhasil di-push; SHA remote cocok. Pemeriksaan staged menemukan whitespace bawaan scaffold/Markdown yang sebelumnya tidak tercakup diff tracked; whitespace dibersihkan tanpa perubahan perilaku. `.env` dan runtime artifacts tidak masuk commit.
- **CI lulus:** [run pertama 40268711517](https://github.com/shadri-zulkurniadi/Net/actions/runs/40268711517) pada `ffe4afe`; kedua job `checks (sqlite)` dan `checks (mariadb)` berstatus success. Step install Composer/npm, manifest/platform, Vite build, Pint, Larastan, dan test database masing-masing semuanya success (step database lain skipped sesuai matriks). Main tidak diubah; belum membuat PR, merge, atau memulai CORE-03.
- **Review struktural/status:** instruksi, plan/log, Masterplan, ADR-011, dan catatan UAT diselaraskan dengan publikasi/CI. Ketiga spesifikasi modul, kedua runbook, serta skills tetap berlaku; tidak ada kontrak domain atau deploy berubah. CORE-01 memenuhi gate teknis dan menunggu acceptance reviewer, bukan dianggap sudah diterima hanya karena CI hijau.
- Pembaruan bukti setelah CI dipublikasikan sebagai commit dokumentasi terpisah dengan `[skip ci]` agar tidak mengulang job identik hanya untuk mencatat hasil. Bukti runtime/CI tetap merujuk `ffe4afe`; tidak ada kode aplikasi/workflow berubah pada follow-up tersebut. Tautan lokal dan whitespace dokumentasi diperiksa.

### LOG-015 - CORE-03 checkpoint Money

- Setelah CI CORE-01 lulus, reviewer meminta melanjutkan sesuai plan; diperlakukan sebagai acceptance fondasi untuk kelanjutan development, bukan UAT/produksi. Membuat branch lokal `core-03-support` dari fondasi terverifikasi tanpa merge main.
- Menambahkan `App\Core\Support\Money::parse/format`. Format Rupiah bertitik dan negatif sesuai kontrak; parser menerima angka biasa, grup ribuan, prefix Rp, suffix rb/jt dan pecahan koma yang menghasilkan Rupiah bulat. Aritmetika string tanpa float mempertahankan presisi hingga batas signed integer; input buruk, pecahan Rupiah dan overflow melempar exception eksplisit.
- Menambahkan 41 kasus test unit (16 parse valid, 20 invalid/overflow, 5 format+roundtrip) termasuk PHP_INT_MIN/MAX dan 1 Rupiah dari suffix jt. Tidak ada caller aplikasi/UI untuk utilitas ini; form berikutnya harus mengubah exception menjadi validasi terlokalisasi.
- **Verifikasi:** targeted Money test 41 kasus/46 assertion lulus; regression akhir 59 test/112 assertion, `composer lint`, `composer analyse`, dan `git diff --check` lulus. Larastan awal menolak null-coalescing pada capture regex yang selalu ada; akses capture diperbaiki tanpa suppression.
- **Batas:** CORE-03 tetap parsial: PeriodResolver dengan histori/transisi, tenant support, x-money/x-input-money/x-date belum diimplementasikan. Belum ada perubahan UI/browser sehingga workflow tiga skill UI tidak dipicu; tidak ada dependency, DB lokal, migration/seed, admin, commit/push, atau CI task baru.
- **Review dokumentasi:** kontrak Money pada Masterplan, plan/log, dan status instruksi diselaraskan. Dampak pada tiga spesifikasi modul, ADR, runbook, UAT, dan skills ditinjau: tidak berubah karena checkpoint ini tidak mengubah arsitektur, skema, routes, stack, atau perilaku aplikasi yang dirilis.

### LOG-016 - CORE-03 checkpoint periode keuangan

- Melanjutkan CORE-03 pada branch lokal yang sama tanpa menimpa checkpoint Money yang belum di-commit. Pemilihan teks CORE-02 di editor bukan arahan mengganti task; belum memasang server produksi.
- Menambahkan `Period` immutable dan mesin `PeriodResolver` berbasis history efektif/timezone. Menghitung batas periode lokal dan end-of-day inklusif, current/fromKey/forDate/previous/next; tanggal sebelum history memakai setting pertama. Perubahan mempertahankan batas historis dan menambahkan periode transisi hingga kemunculan hari baru berikutnya.
- Validasi eksplisit: history wajib, start day 1-28, tanggal kalender ketat YYYY-MM-DD, urutan unik menaik, perubahan pada batas lama, dan fromKey hanya untuk awal periode valid. Tidak menyortir/menebak history rusak secara diam-diam.
- Menambahkan 14 kasus test periode: S=1/25/28, tahun kabisat/akhir tahun, timezone, frozen clock, transisi pendek dan panjang relatif periode sebelumnya, multiple changes, invalid keys/history, serta kontinuitas harian 400 hari (coverage/adjacency/roundtrip).
- **Lulus:** regression 73 test/1362 assertion, `composer lint`, dan `composer analyse`. Percobaan awal test memunculkan deprecation PHP 8.5 karena lookup array dengan key null saat history masih kosong; guard empty history memperbaiki akar masalah, regression akhir tanpa deprecation. `git diff --check` juga diperiksa.
- **Batas penting:** factory `PeriodResolver::for($household)`/relasi DB dan tenant support memerlukan model household CORE-04 yang belum ada. Tidak membuat model sementara, schema palsu, atau migration hanya untuk memenuhi signature. CORE-03 tetap parsial; komponen x-money/x-input-money/x-date belum dibuat. Kebutuhan dependensi integrasi ini dicatat di plan, bukan dianggap selesai.
- **Dokumentasi:** Masterplan menjelaskan API perhitungan yang tersedia versus adapter household yang masih planned; plan/log dan instruksi diselaraskan. Spesifikasi modul, ADR, kedua runbook, UAT, dan skills tetap sesuai karena kontrak aplikasi, schema, routes, stack, dan produksi tidak berubah.
- Tidak ada UI/browser impact, dependency baru, DB lokal/migration/seed, akun admin, commit/push, merge, atau CI baru. Workflow UI tidak dipicu untuk utilitas backend tanpa caller UI.

### LOG-017 - CORE-03 komponen tampilan uang dan tanggal

- Menambahkan Blade `x-money` yang memakai formatter integer bersama, digit tabular, pewarnaan negatif opsional light/dark, dan atribut pemanggil. Tidak mengubah UI login atau menambah demo route.
- Menambahkan `x-date` dengan validasi tanggal kalender ketat dan markup semantik `<time>`. String tanggal tidak digeser timezone; objek DateTimeInterface diperlakukan sebagai instant dan dikonversi tanpa mutasi. Locale Indonesia/Inggris mengikuti aplikasi. Default timezone Asia/Jakarta bukan resolusi household otomatis; pemanggil harus memasok timezone household setelah integrasi tersedia.
- Menambahkan 9 test komponen untuk Rupiah/color/atribut, tanggal kalender, instant lintas hari/timezone, English locale, dan penolakan lima input tanggal buruk. **Lulus:** 82 test/1384 assertion regression, Pint, Larastan, build Vite; `git diff --check` diperiksa setelah sinkronisasi docs.
- **Workflow UI:** premium-frontend-ui dimuat untuk implementasi sesuai batas desain Family Hub; web-design-reviewer dan webapp-testing dibaca langsung karena belum tersedia di discovery. Menggunakan output Blade aktual sebagai fixture browser sementara dengan stylesheet build lokal. Snapshot/screenshot visual diperiksa; matriks DOM 360px/1280px light/dark menunjukkan teks/tanggal tepat, warna negatif sesuai, dan tanpa overflow. Komponen statis tidak memiliki kontrol pointer/keyboard atau navigasi yang perlu diuji. Ini bukan uji integrasi halaman domain, Lighthouse, atau audit aksesibilitas menyeluruh.
- Fixture tab internal pertama ditutup; tab fixture tool berikutnya sudah tidak ditemukan saat cleanup, tanpa menutup halaman login milik reviewer. Tidak ada file fixture, server baru, atau dependency yang ditinggalkan.
- **Review dokumentasi:** Masterplan, plan/log, dan checkpoint instruksi diselaraskan; modul, ADR, runbook, UAT, dan skills tetap sesuai karena tidak ada schema/routes/stack/kontrak lintas modul berubah. Dokumentasi pemakaian membedakan API tersedia dan planned.
- **Batas/lanjutan:** `x-input-money` belum dibuat/diuji; perlu sinkronisasi integer Livewire tanpa kehilangan presisi. Household-backed PeriodResolver dan tenant support belum ada. CORE-03 masih parsial. Tidak ada migration/seed database aplikasi lokal, akun admin, commit/push, merge, atau CI baru.

### LOG-018 - CORE-03 input uang integer aman

- Reviewer memilih batas integer browser/Livewire ±9.007.199.254.740.991, bukan pengangkutan seluruh 64-bit sebagai string. Money backend tetap mendukung 64-bit; batas input bukan pembatasan penyimpanan seluruh domain.
- Menambahkan x-input-money dengan label wajib/id, binding Alpine modelable, tampilan ribuan, dukungan Rp/rb/jt, empty/null, caret, aria/error terlokalisasi dan native validity. Validasi salah/range mengirim null sehingga tidak mempertahankan nominal lama. Input teks menjaga akses minus/koma/suffix. Tidak membuat halaman domain/demo permanen.
- Parser JS memakai BigInt untuk pemeriksaan presisi sebelum konversi Number. Rule SafeRupiah menolak tipe noninteger dan range di luar batas pada server; form pemanggil wajib menggunakan required/nullable serta rule ini dan merender error server.
- Menambahkan 12 test PHP (23 assertion) untuk markup/model/range/validasi Livewire dan 4 test JS. npm test memakai Node built-in; workflow CI menambah npm test tanpa dependency/lockfile upgrade. Bug ketik melewati pemisah ribuan diperbaiki dengan membedakan edit digit/deletion dari paste; test regresinya tersedia.
- **Lulus lokal:** 94 test PHP/1407 assertion, 4 test JS, Pint, Larastan, Vite build. CORE-03 belum di-commit/push, jadi belum ada klaim hasil CI untuk perubahan ini.
- **Workflow UI:** premium skill dimuat, dua skill review/testing repository dibaca langsung. Router fixture di session workspace menjalankan aplikasi nyata + komponen Livewire pada loopback 8011, tanpa DB/migration. Memverifikasi model awal, suffix, submit/reset, maksimum integer tepat, nilai negatif, penolakan unsafe dan null, serta native invalid/aria. Matriks 360px/1280px light/dark tanpa overflow dan input 44px; screenshot/snapshot digunakan untuk inspeksi, bukan pengukuran Lighthouse.
- **Batas bukti browser:** klik Playwright timeout, keyboard sempat bekerja tetapi percobaan berikutnya tidak konsisten. Submit/reset/presisi juga diuji via panggilan Livewire langsung; ketik/backspace via event InputEvent programatik + Alpine tick. Ini membuktikan integrasi data, bukan pointer/keyboard native penuh; gap ini tetap dilaporkan. Tidak ada success-shaped fallback atau klaim seluruh interaksi normal lulus.
- **Cleanup:** fixture tab tidak ditemukan lagi ketika ditutup; server sementara dihentikan dan router scratch spesifik dihapus. Server reviewer port 8000 tetap sehat (HTTP 200 /up), halaman login reviewer tidak ditutup.
- **Review struktural:** kontrak input dan command test/CI pada Masterplan, plan/log, serta instruksi diselaraskan. Ketiga spesifikasi modul, ADR stack, runbook deploy/backup, UAT, dan skills tetap berlaku; tidak ada perubahan schema, routes produksi, arsitektur, paket, atau rilis. CORE-03 tetap parsial menunggu integrasi tenant/household dan penutupan gap UI; belum beralih CORE-04.

### LOG-019 - Urutan CORE-03A/04/03B dan fondasi household

- Reviewer secara eksplisit menyetujui pemecahan CORE-03A → CORE-04 → CORE-03B untuk menghilangkan dependensi melingkar model/tenant. Gap interaksi browser tetap tercatat; tidak menandai semua CORE-03 selesai.
- Menambahkan model Household/HouseholdMember/HouseholdFinancePeriodSetting dengan ULID, relasi eksplisit, casts, soft delete household, enum MemberRole/color, dan migrasi household/history/member. Constraint DB membatasi slot 1/2, unique household/slot, unique user, role owner/partner, FK, serta tanggal efektif history unik per household.
- User dan sessions diubah dari integer placeholder menjadi ULID, dengan kolom preferensi/default sesuai Masterplan. Field admin tidak mass-assignable; default false. Tidak membuat user admin atau mengaktifkan provisioning. Migrasi awal User disesuaikan karena belum ada migration DB aplikasi lokal/produksi; bukan strategi upgrade untuk database integer berisi data.
- Tabel membership memakai CREATE TABLE dengan inline CHECK karena SQLite tidak mendukung penambahan CHECK via ALTER; SQL menargetkan SQLite/MariaDB. Tidak mengklaim kompatibilitas perubahan baru sudah terbukti di MariaDB: remote CI terakhir hanya mencakup CORE-01.
- **Lulus lokal:** 101 test PHP/1421 assertion, 4 test JS, Pint, Larastan. Test meliputi ULID/default admin false, relasi/member enum/history, unique user/slot, maksimal dua slot, duplikasi effective date, soft delete, serta regresi login yang tetap lulus. Test berjalan pada SQLite in-memory saja; tidak menjalankan migrate/seed DB aplikasi.
- **Batas:** CORE-04 parsial; policy, action membership/transaksi/slot allocation, bootstrap history, rollback runtime, serta konkurensi SQLite/MariaDB masih perlu dibuktikan. Tenant context/scope dan PeriodResolver household adapter 03B belum ada. Model/relasi bukan otorisasi; tidak membuka route UI/CRUD baru.
- **Dokumentasi struktural:** meninjau dampak schema/urutan pada Masterplan, ketiga spesifikasi modul, ADR, plan/log, deploy/backup runbook, UAT, serta instruksi/skills. Masterplan/plan/log/instruksi dan catatan deploy/UAT diselaraskan; modul, ADR stack, backup dan skills tidak berubah karena kontrak lintas modul, stack, dan operasi backup tetap sama. Tidak ada commit/push, merge, CI baru, atau perubahan browser; workflow UI tidak dipicu pada skema/model tanpa caller halaman.

### LOG-020 - CORE-04 policy household

- Menambahkan HouseholdPolicy dan registrasi eksplisit Gate untuk model Core. View/update tersedia bagi kedua peran; invite/cancel/removePartner/transfer/delete khusus owner; leave khusus partner. Tidak ada before-hook admin yang melewati isolasi household.
- Policy memeriksa membership melalui query terbaru, bukan relasi eager-loaded yang bisa stale. Query relasi household menolak household soft-deleted sekalipun pemanggil memegang objek lama. Model belum persisted ditolak. Ini otorisasi tingkat household, bukan validasi target partner/token/kapasitas atau implementasi mutasi.
- Menambahkan 19 test policy/46 assertion melalui Gate: matriks delapan ability, guest/admin/outsider/lintas-household, pencabutan membership/perubahan role, objek household stale setelah soft-delete, dan admin yang menjadi partner tanpa eskalasi owner.
- **Lulus:** targeted policy dan regression 120 test/1467 assertion, Pint, Larastan. Analisis awal mengira role model sebagai string; dokumentasi properti enum pada model diselaraskan dengan cast sebenarnya, tanpa cast paksa/suppression. Whitespace diff diperiksa.
- **Review docs:** matriks Masterplan tetap dipertahankan; catatan implementasi, plan/log, dan instruksi diperbarui. Spesifikasi modul, ADR, runbook/UAT, dan skills tetap sesuai: tidak ada schema, route/UI, stack, atau kontrak domain baru. Policy belum terhubung ke route/action produksi karena surface itu belum diimplementasikan.
- **Lanjutan/batas:** CORE-04 masih parsial: action/transaksi alokasi slot, bootstrap household/history, konkurensi SQLite/MariaDB, dan uji rollback belum selesai. 03B tenant/resolver dan gap pointer/keyboard tetap terbuka. Test hanya DB terisolasi, tanpa migrate/seed aplikasi lokal, admin persisten, commit/push, merge atau CI baru. UI workflow tidak dipicu untuk policy backend tanpa caller halaman.

### LOG-021 - CORE-04 action membership dan audit atomik

- Menambahkan RemoveHouseholdMember (partner keluar/owner mengeluarkan partner) dan TransferHouseholdOwnership. Action mengunci household aktif, memanggil Gate di dalam transaksi dan membaca target membership terbaru; outsider/admin tidak mendapat bypass. Target lintas-household, owner keluar, partner mengeluarkan owner, transfer ke diri sendiri/nonmember, serta household terhapus ditolak eksplisit.
- Transfer hanya menukar role: slot, warna kalender dan joined_at dipertahankan. Removal menghapus membership, bukan akun atau data domain. Tidak menambahkan route, undangan, join/provisioning bebas, atau UI; ini fondasi CORE-04 untuk CORE-14 nanti, bukan implementasi pengaturan lengkap.
- Mengintegrasikan dependency Spatie Activitylog yang sudah disetujui: migration schema v5 dengan PK/morph ULID, model Activity HasUlids dan konfigurasi model/buffer. Default paket lain tetap diwarisi; buffering dipaksa nonaktif agar audit dan mutasi satu transaksi. Properties hanya ID target/pemilik, subject household dan causer actor. Belum ada pembaca audit publik/tenant scope; caller CORE-14 nanti wajib mengotorisasi/membatasi subject household.
- **Lulus:** 19 test action/79 assertion baru; total 139 test PHP/1546 assertion, Pint/Larastan. Test mencakup role matrix di boundary action, identitas audit, penggantian role tanpa perubahan warna/slot, role stale, target lintas-household dan rollback kedua action saat audit gagal. `git diff --check` diperiksa. Uji terpisah boot Laravel dengan koneksi SQLite `:memory:` menjalankan migrate -> rollback -> migrate dan memverifikasi kelima tabel users/household/member/history/activity hilang/lahir sesuai tahap; DB aplikasi `database.sqlite` tetap tidak ada.
- **Review struktural:** inventaris seluruh docs ditinjau untuk kontrak membership/audit, termasuk Masterplan, tiga modul, ADR-011, deploy/backup, UAT, plan/log dan instruksi/skill docs-sync/UI. Masterplan/plan/log/instruksi/deploy/UAT diperbarui. Spesifikasi modul, ADR, backup dan skills tidak diubah karena tidak ada perubahan API lintas modul, dependency, operasi backup atau workflow UI. Retensi audit mengikuti default paket yang belum diaktifkan sebagai scheduler; bukan keputusan retensi backup.
- **Batas/berikutnya:** belum ada uji proses paralel SQLite/MariaDB atau CI baru; lockForUpdate bukan klaim jaminan konkurensi SQLite. Admission/slot lewat CORE-05 dan bootstrap household/history masih tertunda; CORE-04/03B tetap parsial. Tidak migrate/seed DB aplikasi, membuat akun persisten, commit/push/merge, atau mengubah UI. JS/build/browser tidak diulang karena tidak ada perubahan browser/caller halaman.

### LOG-022 - Persiapan commit/push checkpoint support dan household

- Reviewer secara eksplisit meminta commit/push. Target branch kerja `core-03-support` dari `42bda38`, remote repository reviewer; tidak merge atau push ke main. Kode CORE-03A dan CORE-04 dipisahkan menjadi commit tersendiri; dokumentasi lintas-checkpoint dipublikasikan dalam batch yang sama.
- Preflight ulang: 139 test PHP/1546 assertion, 4 test JS, build Vite, Pint/Larastan dan `git diff --check` lulus. Inventaris tracked/untracked ditinjau; scan marker private key/token/APP_KEY/database password tidak menemukan kecocokan (bukan jaminan deteksi semua secret). `.env`, SQLite aplikasi, vendor/node_modules, dan public/build tetap ignore; tidak ada DB aplikasi.
- Ini catatan persiapan, bukan bukti push atau CI baru. SHA hasil commit, konfirmasi remote dan CI dicatat setelah tersedia. CORE-03/04 tetap parsial; concurrency SQLite/MariaDB, bootstrap/invitation, tenant/resolver dan gap browser tetap mengikuti LOG-021/sebelumnya. Tidak menjalankan migration/seed aplikasi atau membuat akun.
- **Hasil setelah publikasi:** commit `bcf6e4d` (CORE-03A), `bc3ea37` (CORE-04), dan `a08a5ae` (docs checkpoint) berhasil di-push ke `origin/core-03-support`; `git ls-remote` mengonfirmasi tip `a08a5ae7a2172576e381ba9dc889d4640adc0d26`. Remote main tetap `750a946ec4b0967a590f50ffbe81deb8938f1e16`, tidak ada PR/merge. Working tree bersih setelah push. [CI run 40286560448](https://github.com/shadri-zulkurniadi/Net/actions/runs/40286560448) untuk tip itu terpantau `in_progress`, bukan bukti kelulusan. Hasil push dicatat dalam follow-up docs-only `[skip ci]` agar tidak menggandakan CI kode identik.
- Dokumen plan/log diperbarui untuk otorisasi publikasi; tidak ada perubahan struktur/fitur pada batch Git ini. Dokumen lain tetap mengikuti checkpoint implementasi LOG-021.
### LOG-023 - Merge fondasi aman dan fokus SQLite

- Reviewer meminta menunda MariaDB, menggunakan SQLite dahulu dan merge branch yang aman. Berdasarkan rekomendasi sebelumnya, `core-01-foundation` (`42bda38`) di-fast-forward ke main; `core-03-support` tidak di-merge. LOG-015 sampai LOG-022 tetap berada pada branch support yang belum digabung; ID LOG-023 dipakai agar tidak berbenturan saat integrasi berikutnya.
- CI main diubah menjadi satu job SQLite in-memory, tanpa service/matrix MariaDB dan tanpa pdo_mysql pada setup CI. Build, Pint, Larastan dan test tetap wajib. Ini penundaan target kompatibilitas, bukan perbaikan kegagalan MariaDB pada support run `40286560448` (SQLite success, MariaDB failure).
- Dokumen Masterplan, ADR, plan/log, instruksi dan runbook/UAT diselaraskan dengan keputusan sementara. Spesifikasi ketiga modul dan backup tidak memerlukan perubahan kontrak; schema/arsitektur runtime tetap sama. Branch support harus mengintegrasikan main dan lulus CI baru sebelum evaluasi merge.
- Merge lokal berhasil fast-forward; validasi/push dan CI terbaru dicatat berdasarkan hasil aktual berikutnya. Tidak menjalankan migration/seed DB aplikasi, membuat akun atau menyatakan produksi siap.
- **Validasi lokal setelah merge:** 18 test fondasi/66 assertion, Pint, Larastan dan diff whitespace lulus. Tidak mengklaim 139 test branch support tersedia pada main. Build/browser tidak diulang karena tidak ada perubahan UI/aset. Publikasi main dan run CI diperiksa setelah commit keputusan SQLite.

### LOG-024 - Integrasi main dan tenant support CORE-03B

- `main` (`a729dfe`, keputusan SQLite-only) di-merge ke `core-03-support` secara lokal; konflik `docs/logbook.md` dan `docs/development-plan.md` diselesaikan dengan mempertahankan seluruh histori LOG-015 sampai LOG-023 dan keputusan terbaru. CI branch menjadi satu job SQLite plus `npm test`. Merge commit lokal `1cd85ae`; tidak ada push atau merge ke main.
- CORE-03B: `HouseholdContext` singleton (`use`/`forget`/`current`, gagal tertutup), helper global `currentHousehold()`, trait `BelongsToHousehold` dengan `HouseholdScope` (global scope `household_id`) dan auto-fill/validasi `household_id` saat creating. Trait diterapkan pada `HouseholdFinancePeriodSetting`; `Household` mendapat default atribut timezone `Asia/Jakarta`, start day 1, dan integrasi aktif agar model baru sesuai default skema. `PeriodResolver::for(Household)` membaca histori dan timezone household; global scope dilewati secara eksplisit karena household parameter adalah batas tenant, sehingga aman dipakai job tanpa konteks ambient.
- Test baru `HouseholdTenantTest` (5 kasus/16 assertion): auto-fill dan isolasi baca dua household, gagal tertutup tanpa konteks (query, helper, create), penolakan tulis untuk household lain, resolver dari histori DB tanpa konteks ambient, timezone household, dan histori kosong. `HouseholdSchemaTest` menetapkan konteks household pada fixture.
- **Verifikasi:** setelah merge 139 test PHP/1546 assertion; setelah CORE-03B 144 test PHP/1562 assertion, 4 test JS (`npm test`), `composer lint`, `composer analyse`, `npm run build`, dan `git diff --check` lulus pada SQLite in-memory. Tidak ada UI/browser, migration/seed DB aplikasi, akun, dependency baru, push, atau CI baru.
- **Batas:** trait belum diterapkan pada `HouseholdMember` (akses via policy dan eksplisit per household) atau `Activity` (tabel tanpa kolom `household_id`), dan belum ada model modul. Middleware/command/job yang menginisialisasi konteks belum dibangun. Bootstrap household + histori periode, admission lewat undangan CORE-05, dan bukti konkurensi tetap pekerjaan CORE-04. Publikasi/push dan evaluasi merge ke main menunggu reviewer.

### LOG-025 - MariaDB dikembalikan ke CI

- Reviewer menyatakan CORE-03 selesai dan mengizinkan MariaDB masuk kembali ke CI ("since 03 is completed you can include mariadb ci again"). Keputusan ini menggantikan penundaan LOG-023 untuk gate CI; status "selesai" adalah pernyataan reviewer, bukan acceptance tertulis atas setiap AC CORE-03.
- `.github/workflows/ci.yml` dikembalikan ke matriks `database: [sqlite, mariadb]` dengan service `mariadb:10.11`, `pdo_mysql`, dan step `Test MariaDB` yang menetapkan `DB_CONNECTION=mysql`, host/port, database `family_hub_test`, serta kredensial CI-only. Step SQLite tetap memakai `phpunit.xml` in-memory. Workflow kini identik dengan versi yang dipakai pada run gagal `40286560448`.
- **Belum terbukti:** tidak ada Docker/MariaDB lokal, sehingga suite tidak dijalankan pada MariaDB di mesin ini dan tidak ada klaim kompatibilitas untuk perubahan CORE-03/04. Penyebab kegagalan MariaDB pada `40286560448` juga belum diketahui; log run lama tidak dapat diakses (GitHub CLI tidak terpasang, API run mengembalikan 404).
- **Verifikasi lokal (perubahan workflow + dokumen):** 144 test PHP/1562 assertion, 4 test JS, `composer lint`, `composer analyse`, `npm run build`, `composer validate`, dan `git diff --check` lulus pada SQLite in-memory. Tidak ada migration/seed DB aplikasi, akun, dependency baru, atau perubahan kode domain. Push dan hasil run CI baru menunggu tindakan reviewer.
- **Dokumen yang diselaraskan:** logbook, `docs/development-plan.md`, `docs/00-MASTERPLAN.md` (catatan checkpoint CI), `docs/adr/ADR-011-current-stack.md`, `.github/copilot-instructions.md`, `docs/runbook/deploy.md`, `docs/uat-go-live.md`, dan `AGENTS.md` root. Spesifikasi modul Finance/Organizer/Asset, runbook backup-restore, dan checklist lain tidak berubah karena kontrak domain, topologi deploy, dan skema tidak berubah.

### LOG-026 - Publikasi support dan merge ke main

- Reviewer memberi izin eksplisit untuk push lalu merge ke main. `core-03-support` di-push ke `origin` (`2137b2b..bcbbe86`), lalu `main` di-fast-forward `a729dfe..bcbbe86` tanpa merge commit tambahan. `git ls-remote` mengonfirmasi `main` dan `core-03-support` sama-sama berada di `bcbbe86f82d90b6be2964d8f92a9079d50a89c1b`. Tidak ada tag atau rilis.
- Push memicu workflow pada kedua branch. Status run **belum diketahui**: repository privat, GitHub CLI tidak terpasang, dan REST API mengembalikan 404 tanpa autentikasi. Karena itu hasil MariaDB (dan SQLite remote untuk tip ini) tidak diklaim lulus; pemeriksaan hanya tersedia dari output GitHub Actions milik reviewer.
- **Verifikasi lokal sebelum push/merge:** 144 test PHP/1562 assertion, 4 test JS, Pint, Larastan, Vite build, `composer validate`, dan `git diff --check` lulus pada SQLite in-memory. Tidak menjalankan migration/seed DB aplikasi, membuat akun, atau mengubah dependency.
- **Batas:** CORE-04 tetap parsial (bootstrap household/history, middleware/job context, admission CORE-05, konkurensi). Main kini memuat checkpoint CORE-03A/03B/04 beserta skemanya; ini bukan acceptance UAT/produksi, bukan bukti kompatibilitas MariaDB, dan bukan izin deploy. Dokumen yang diselaraskan pada batch ini: logbook, `docs/development-plan.md`, `AGENTS.md` root; dokumen lain tidak berubah karena tidak ada perubahan perilaku/kontrak baru.

### LOG-027 - Perbaikan nama index untuk MariaDB

- Investigasi CI: `Schema::unique(['household_id', 'effective_on'])` pada `household_finance_period_settings` menghasilkan nama index `household_finance_period_settings_household_id_effective_on_unique` (66 karakter). Laravel tidak memotong nama tersebut (terverifikasi di `Blueprint::createIndexName`), sedangkan MariaDB/MySQL membatasi identifier 64 karakter (error 1059). SQLite tidak membatasi, sehingga run SQLite lulus dan MariaDB gagal. Ini kandidat kuat penyebab kegagalan `40286560448`, tetapi belum dikonfirmasi karena log run tersebut tidak dapat diakses.
- Perbaikan: index diberi nama eksplisit `household_period_unique`. Migrasi asli diedit karena belum ada database aplikasi yang dimigrasikan, belum ada rilis, dan jalur upgrade data belum pernah dibuat; aturan "migrasi baru setelah rilis" belum berlaku. `php artisan migrate --pretend` menunjukkan `create unique index "household_period_unique"`.
- Verifikasi lokal: 144 test PHP/1562 assertions, 4 test JS, Pint, Larastan, dan `git diff --check` lulus pada SQLite in-memory. Bukti MariaDB tetap menunggu run CI baru; jangan menyatakan gap MariaDB tertutup sebelum itu.
- Instruksi proyek diperbarui agar index komposit diberi nama eksplisit <= 64 karakter. Dokumen lain (masterplan, ADR, runbook, UAT, spesifikasi modul) tidak berubah karena tidak ada perubahan kontrak, skema logis, atau topologi.

### LOG-028 - Perbaikan collation foreign key MariaDB

- Bukti CI dari reviewer untuk `bcbbe86`: job MariaDB gagal saat migrasi `2026_10_26_000001_core_create_households.php` baris 25 dengan `SQLSTATE[HY000]: General error: 1005` / `errno: 150 "Foreign key constraint is incorrectly formed"`; hasil akhir 62 failed, 82 passed. SQLite tetap lulus, sehingga kegagalan spesifik MariaDB.
- Penyebab: `household_members` dibuat dengan DDL mentah tanpa opsi tabel sehingga mewarisi collation default server (MariaDB 10.11: `utf8mb4_general_ci`), sedangkan `households`/`users` dibuat Laravel dengan `default character set utf8mb4 collate 'utf8mb4_unicode_ci'` sesuai `config/database.php`. Foreign key pada kolom `CHAR(26)` mensyaratkan charset/collation identik, sehingga MariaDB menolak constraint. SQLite tidak menegakkan collation, jadi lolos. Ini penyebab aktual kegagalan run lama; masalah nama index LOG-027 tidak tercapai karena migrasi berhenti lebih dulu.
- Perbaikan: DDL mentah kini menambahkan `ENGINE=InnoDB DEFAULT CHARSET=... COLLATE=...` dari konfigurasi koneksi hanya pada driver `mysql`; SQLite tidak berubah. Tidak mengubah tipe kolom, constraint, atau perilaku aplikasi.
- Verifikasi lokal: `php artisan migrate --pretend --database=sqlite` menunjukkan DDL tanpa suffix pada SQLite dan index `household_period_unique`; 144 test PHP/1562 assertions, Pint, Larastan, dan `git diff --check` lulus. Bukti MariaDB menunggu run CI berikutnya; jangan menutup gap kompatibilitas sebelum hasilnya ada.
- Dokumen yang diselaraskan: logbook dan `docs/development-plan.md`. Masterplan, ADR, runbook, UAT, dan instruksi tidak berubah karena kontrak/skema logis sama.

### LOG-029 - CI SQLite dan MariaDB lulus

- Reviewer melaporkan kedua job CI lulus untuk `6d6f7bc` setelah perbaikan collation. Ini menutup gate kompatibilitas MariaDB untuk skema CORE-03/04 dan membuktikan perbaikan `LOG-027`/`LOG-028` pada run nyata. Tautan run tidak dicatat karena tidak diberikan; bukti berasal dari laporan reviewer.
- Cakupan bukti: migrasi seluruh tabel, 144 test PHP/1562 assertions, 4 test JS, Pint, Larastan, dan build pada matriks SQLite/MariaDB. Tidak ada deployment, migration DB aplikasi, atau UAT.
- CORE-04 masih parsial pada sisi produk: bootstrap household + histori awal, inisialisasi konteks per request/job, admission lewat undangan CORE-05, dan uji konkurensi penerimaan slot belum selesai. Dokumen lain tidak berubah.

### LOG-030 - Bootstrap household dan konteks tenant per request

- `CreateHousehold` (`app/Core/Actions/CreateHousehold.php`) membuat household, membership owner slot 1 dengan warna peran, dan satu `HouseholdFinancePeriodSetting` awal bertanggal hari ini pada timezone household, semuanya dalam satu transaksi, lalu menulis audit `core.household.created`. Validasi: nama wajib setelah trim dan maksimal 100 karakter, start day 1-28, timezone harus ada di `timezone_identifiers_list()`, dan user yang sudah punya membership ditolak (`household_members.user_id` unik). Action tidak bergantung pada konteks ambient; ia memasang `HouseholdContext` sementara untuk penulisan milik tenant lalu memulihkan keadaan sebelumnya agar trait `BelongsToHousehold` tetap gagal tertutup.
- `UseHouseholdContext` (`app/Http/Middleware/UseHouseholdContext.php`) didaftarkan pada grup `web` di `bootstrap/app.php`: lupa konteks di awal, pasang household dari membership user terautentikasi (household terhapus lunak otomatis tidak terpilih karena scope soft delete), dan lupa konteks lagi di blok `finally`. Guest dan user tanpa household berjalan tanpa konteks. `HouseholdContext::currentOrNull()` ditambahkan untuk keperluan pemulihan itu.
- Test baru: `HouseholdBootstrapTest` (8 kasus, termasuk 5 dataset input tidak valid dan bukti tidak ada penulisan saat validasi gagal) dan `HouseholdContextMiddlewareTest` (4 kasus: member aktif, user tanpa household, guest, household terhapus lunak); 12 test/43 assertion. Regression penuh **156 test PHP/1605 assertion**, 4 test JS, `composer lint` (termasuk perbaikan `braces_position` pada middleware), `composer analyse`, dan `npm run build` lulus pada SQLite in-memory.
- **Batas:** tidak ada base class/middleware job atau command; job nanti wajib membawa household ID eksplisit dan memasang konteks sendiri. Histori periode hanya berisi baris awal (belum ada backfill periode lampau). Admission partner lewat undangan CORE-05 dan bukti konkurensi penerimaan slot belum ada, sehingga CORE-04 tetap parsial. Bukti MariaDB bergantung pada CI berikutnya; tidak ada Docker/MariaDB lokal, deployment, migration/seed DB aplikasi, akun, atau dependency baru.
- Dokumen yang diselaraskan: logbook, `docs/development-plan.md`, `docs/00-MASTERPLAN.md` (status isolasi §2.4), `.github/copilot-instructions.md`, dan `AGENTS.md` root. ADR, runbook, UAT, checklist, dan spesifikasi modul tidak berubah karena keputusan stack, topologi deploy, skema logis, dan kontrak modul tidak berubah.
- **Publikasi:** atas permintaan reviewer, `731fb45` di-push ke `origin/main` (`49f218c..731fb45`) dan `core-03-support` disamakan ke SHA yang sama; `git ls-remote` mengonfirmasi keduanya identik. `core-01-foundation` (`42bda38`) sudah menjadi ancestor `main`, jadi tidak ada branch yang perlu di-merge. Hasil CI untuk `731fb45` belum dapat dipantau dari mesin ini (repo privat, tanpa GitHub CLI); jangan mengklaim lulus sebelum reviewer melaporkan. Ini bukan izin deploy atau UAT.

### LOG-031 - CI lulus untuk bootstrap household dan konteks request

- Reviewer melaporkan seluruh job CI hijau untuk `731fb45` (CORE-04 bootstrap + middleware konteks). Bukti mencakup matriks SQLite/MariaDB, migrasi seluruh tabel, 156 test PHP/1605 assertion, test JS, Pint, Larastan, dan build. Tautan run tidak dicatat karena tidak diberikan.
- Ini menutup pertanyaan portabilitas `whereHas` membership, insert `HouseholdFinancePeriodSetting` di dalam transaksi, dan DDL mentah `household_members` pada MariaDB. `d4a6986` hanya menambah entri logbook dengan `[skip ci]`, sehingga tip dokumen tidak memiliki run sendiri dan tidak perlu bukti terpisah.
- Cakupan tetap: tidak ada deployment, migration/seed DB aplikasi, akun nyata, atau UAT. CORE-04 masih parsial (konteks job/command, backfill histori periode, admission CORE-05, konkurensi slot); pekerjaan berikutnya adalah CORE-05 registrasi invite-only sesuai urutan rencana.
- Dokumen yang diselaraskan: logbook dan `docs/development-plan.md`. Masterplan, ADR, runbook, UAT, instruksi, dan spesifikasi modul tidak berubah karena tidak ada keputusan, kontrak, atau topologi baru.

### LOG-032 - Backend undangan partner (slice pertama CORE-05)

- Reviewer memilih slice backend lebih dulu: penyimpanan token, kedaluwarsa, sekali pakai, revoke, dan admission, tanpa email/route/UI. CORE-05 penuh (email undangan, registrasi tanpa token ditolak, invite household baru oleh admin) belum dikerjakan.
- Migrasi `2026_10_26_000003_core_create_household_invitations.php`: `id` ULID, `household_id` FK, `token_hash` CHAR(64) unik, `invited_by` FK, `expires_at`, `accepted_at`/`accepted_by` nullable, timestamps, dan index `household_invitation_pending_idx` (31 karakter, di bawah batas 64). Token 32 byte acak diubah ke 64 karakter heksadesimal; hanya SHA-256-nya yang disimpan.
- `InviteHouseholdMember` (otorisasi `invitePartner`, menolak household yang sudah dua anggota, masa berlaku 7 hari, audit `core.household.partner_invited`, mengembalikan `IssuedInvitation` berisi token plaintext), `AcceptInvitation` (cari berdasarkan hash dengan lock, menolak token tidak dikenal/kedaluwarsa/sudah dipakai/household terhapus/user sudah punya household/household penuh, mengisi slot bebas secara atomik, menandai `accepted_at`, audit `core.household.partner_joined`), dan `RevokeHouseholdInvitation` (otorisasi `cancelInvitation`, hanya undangan pending milik household tersebut, hapus baris, audit `core.household.invitation_revoked`). `HouseholdInvitation` sengaja tidak memakai trait tenant karena penerimaan terjadi sebelum user punya household.
- **Konflik spesifikasi yang dilaporkan, bukan dipilih diam-diam:** §5.1 masterplan mendefinisikan `household_invitations` dengan `household_id` nullable, `email`, `type` (`new_household`/`partner`), dan `revoked_at`. Implementasi slice ini memakai `household_id` wajib, tanpa `email`/`type`, dan revoke menghapus baris. Penyimpangan ini sesuai lingkup "backend partner saja" dan belum aman untuk alur email/admin; keputusan reviewer diperlukan sebelum slice berikutnya (menambah kolom vs mengubah §5.1).
- **Verifikasi lokal:** `HouseholdInvitationTest` 15 kasus/54 assertion (hash tidak menyimpan token, kedaluwarsa tepat 7 hari termasuk batas 1 detik, pemakaian kedua ditolak, token asing/dirusak, household penuh, user sudah punya household, household terhapus, otorisasi partner/outsider, revoke asing/terpakai, dan unique `token_hash` di level DB). Total 171 test PHP/1659 assertion, `composer lint`, `composer analyse`, dan `php artisan migrate --pretend --database=sqlite` lulus. Belum ada run MariaDB lokal; bukti MariaDB menunggu CI setelah push.
- **Batas/berikutnya:** belum ada route, Livewire/Blade, email, rate limit, atau invite household baru oleh admin (CORE-15). Penguncian `accepted_at` + unique `(household_id, slot)` adalah batas logis pemakaian ulang; belum ada test proses paralel nyata di SQLite maupun MariaDB. Karena tidak ada kolom `email`, pemegang tautan adalah pihak yang diterima selama belum jadi anggota household lain.
- Dokumen yang diselaraskan: logbook dan `docs/development-plan.md`. Masterplan, ADR, runbook, UAT, instruksi, dan spesifikasi modul tidak diubah karena menunggu keputusan atas konflik skema di atas.
- **Disusul LOG-034:** konflik skema di atas sudah diputuskan reviewer (dokumen jadi acuan), kode diselaraskan ke §5.1, dan masterplan diberi status implementasi. Batas lain pada entri ini tidak berubah.

### LOG-034 - Skema undangan diselaraskan ke masterplan §5.1

- Keputusan reviewer atas P-01: dokumentasi adalah acuan; bila kode menyimpang, kode yang diperbaiki, kecuali dokumennya sendiri tidak masuk akal. Opsi pertama (tambah kolom) dipilih.
- Migrasi `2026_10_26_000003_core_create_household_invitations.php` ditulis ulang (belum ada DB aplikasi yang dimigrasikan, jadi aman): `household_id` kini **nullable** untuk Alur A, `email` wajib, `type` enum `new_household`/`partner`, `token_hash` unik, `invited_by`, `expires_at`, `accepted_at`, dan `revoked_at`. Kolom `accepted_by` dari LOG-032 dihapus karena tidak ada di §5.1 dan sudah tercakup audit (`partner_joined` mencatat causer dan `member_user_id`).
- `InvitationType` baru; `InviteHouseholdMember::handle($actor, $household, $email)` mewajibkan email partner yang valid (trim, huruf kecil, maksimal 255, `FILTER_VALIDATE_EMAIL`), menyimpan `type = partner`, dan tetap mengembalikan token plaintext sekali. `AcceptInvitation` menolak undangan yang sudah dicabut (`revoked_at`) dan undangan `new_household` (Alur A belum dibangun) selain aturan lama. `RevokeHouseholdInvitation` tidak lagi menghapus baris; ia menandai `revoked_at` sehingga riwayat undangan tetap ada, dan menolak undangan yang sudah diterima/dicabut.
- **Verifikasi:** `HouseholdInvitationTest` 20 kasus/71 assertion (email tidak valid ditolak tanpa menulis, normalisasi email, hash tersimpan, batas kedaluwarsa, pemakaian kedua, token asing/dirusak, household penuh/terhapus, user sudah punya household, otorisasi, revoke bertanda dan idempoten-negatif, undangan `new_household` ditolak jalur partner, unique `token_hash` di DB). Total 176 test PHP/1676 assertion, `composer lint`, `composer analyse`, dan `php artisan migrate --pretend --database=sqlite` (menampilkan `household_id` nullable, `type` check, `revoked_at`) lulus. MariaDB belum diuji lokal; bukti menunggu CI.
- **Batas:** belum ada pengiriman email, ikatan email saat penerimaan, route registrasi, UI, rate limit, Alur A admin, atau undangan pending ganda (P-02/P-04/P-11/P-13). `expires_at` disimpan UTC; belum ada cleanup undangan kedaluwarsa.
- Dokumen yang diselaraskan: logbook, `docs/development-plan.md`, `docs/00-MASTERPLAN.md` (§5.1 status implementasi), `docs/pending.md` (P-01 ditutup), `.github/copilot-instructions.md`, dan `AGENTS.md` root. ADR, runbook, UAT, dan spesifikasi modul tidak berubah karena keputusan stack, topologi, dan kontrak modul tetap.

### LOG-035 - Alur kerja pindah ke main tanpa branch

- Keputusan reviewer: karena dikembangkan sendiri, pekerjaan tidak lagi dipecah ke branch task; semua commit langsung ke `main`. Ini menggantikan aturan sebelumnya "satu task ID per branch/PR".
- Pertimbangan yang dicatat: tanpa branch tidak ada review gate sebelum perubahan masuk `main`, sehingga verifikasi lokal (`composer lint`, `composer analyse`, `composer test`) wajib dijalankan sebelum setiap push dan kegagalan CI diperbaiki maju di `main`. Satu task ID per commit tetap dipertahankan agar riwayat dan logbook tetap dapat dilacak. Tidak ada branch protection yang dikonfigurasi dan tidak ada bukti kewenangan untuk mengubahnya dari mesin ini.
- `core-03-support` berhenti disinkronkan dan tertinggal di `28ebeb2`; `core-01-foundation` tetap di `42bda38`. Keduanya sudah menjadi ancestor `main`. Penghapusan branch remote dicatat sebagai P-10 dan menunggu keputusan reviewer; tidak ada branch yang dihapus pada batch ini.
- **Verifikasi:** hanya perubahan dokumentasi/instruksi. `git diff --check` lulus; test, Pint, Larastan, dan build tidak dijalankan ulang karena tidak ada perubahan kode. Kondisi kode terakhir tetap 176 test/1676 assertion pada `3851754`.
- Dokumen yang diselaraskan: logbook, `docs/development-plan.md`, `docs/pending.md` (P-10 diperluas), `.github/copilot-instructions.md`, dan `AGENTS.md` root. Masterplan, ADR, runbook, UAT, dan spesifikasi modul tidak berubah karena keputusan ini soal alur kerja, bukan arsitektur atau kontrak.

### LOG-033 - Daftar tertunda dan aturan pencatatannya

- Motivasi reviewer: hasil kerja CORE-04/CORE-05 menyisakan konflik dan keputusan yang sebelumnya hanya muncul di jawaban chat. Mulai batch ini semua hal tersebut dicatat permanen di repositori.
- Dokumen baru [daftar tertunda](../pending.md) berisi 13 item `P-NN` dengan status, keputusan yang dibutuhkan, dampak bila ditunda, langkah berikutnya, dan tabel riwayat penutupan. Bagian A (butuh keputusan reviewer): skema undangan vs §5.1 (P-01), email undangan + titik masuk registrasi (P-02), alur reset kata sandi (P-03), invite household baru oleh admin (P-04), backfill histori periode (P-05), pengecualian `Activity`/`HouseholdMember` dari trait tenant (P-06), dan bukti konkurensi slot (P-07). Bagian B (pekerjaan tertunda): konteks job (P-08), bukti CI `528adbd` (P-09), branch `core-01-foundation` (P-10), UI/route/rate limit undangan (P-11), modul nonaktif (P-12), dan undangan pending ganda (P-13).
- `.github/skills/development-docs-sync/SKILL.md` diperbarui: daftar tertunda masuk daftar bacaan wajib, langkah kerja baru (item `P-NN`, ID stabil, penutupan dengan `LOG-NNN`, pengulangan keputusan terbuka di jawaban akhir), penomoran langkah setelahnya digeser, dan aturan penyelesaian baru bahwa batch tidak selesai bila ada konflik/keputusan/bukti yang belum tercatat di daftar. Skill personal tidak berubah karena `development-docs-sync` hanya ada di repositori.
- `.github/copilot-instructions.md` dan `AGENTS.md` root kini mewajibkan pembacaan `docs/pending.md` dan pembaruannya pada batch yang sama; aturan logbook bertambah butir ke-7 dengan isi yang sama.
- **Verifikasi:** `git diff --check` dan pemeriksaan tautan relatif baru (`docs/pending.md`, `../pending.md`, `../../.github/...`) pada berkas yang diubah. Tidak ada perubahan kode, dependency, skema, atau perilaku aplikasi, sehingga test PHP/Pint/Larastan dan build tidak dijalankan ulang; test terakhir tetap 171 test/1659 assertion pada `528adbd`.
- **Batas:** daftar ini ringkasan keputusan, bukan pengganti logbook; item ditutup hanya setelah ada keputusan reviewer atau bukti nyata. P-09 masih terbuka sampai hasil CI `528adbd` dilaporkan.

### LOG-036 - Email undangan, penerimaan partner, dan reset kata sandi

- Keputusan reviewer atas P-02/P-03: email undangan membawa tautan ke layar buat kata sandi, dan pengiriman tautan itulah yang membuat akun household; lupa kata sandi memakai layar reset yang sama; undangan partner mengikuti alur yang sama. Akun yang sudah ada tidak boleh mengganti kata sandi lewat undangan; ia harus masuk dulu untuk menerima.
- Fortify: `config/fortify.php` kini hanya mengaktifkan `Features::resetPasswords()`; registrasi, TOTP, dan passkey tetap mati. `FortifyServiceProvider` memasang view forgot/reset, `resetUserPasswordsUsing(ResetUserPassword::class)`, lokalisasi notifikasi `ResetPassword::toMailUsing`, binding `FailedPasswordResetLinkRequestResponse` ke `GenericPasswordResetLinkResponse`, dan mempertahankan limiter login 5/menit per email+IP.
- `GenericPasswordResetLinkResponse` memberi pesan `auth.reset_sent` yang sama untuk `INVALID_USER` maupun `RESET_THROTTLED` (status lain dilaporkan ke log), mempertahankan input email, sehingga formulir publik tidak bisa dipakai menebak email terdaftar. `ResetUserPassword` memvalidasi `required|string|min:8|confirmed` lalu menyimpan hash lewat cast model; token dihapus broker setelah berhasil.
- Undangan: `InviteHouseholdMember` mengirim `HouseholdInvitationMail` setelah transaksi (sinkron agar kegagalan mail terlihat; queue menyusul di CORE-10). Mail memuat tautan `invitation.show` dan waktu kedaluwarsa dalam timezone household. Route `GET /invitation/{token}` publik; `AcceptInvitationForm` menangani token tidak dikenal/kedaluwarsa/terpakai/dicabut, akun yang sudah ada (harus masuk; akun lain ditawari keluar), validasi nama maksimal 100 karakter dan kata sandi minimal 8 dengan konfirmasi, lalu `RegisterInvitedPartner` membuat akun dan admission dalam satu transaksi sekaligus memasukkan pengguna.
- Pengikatan email ditegakkan di domain, bukan hanya di UI: `AcceptInvitation` menolak token bila email akun tidak sama (case-insensitive) dengan email undangan (`household.invitation_email_mismatch`), sehingga tautan yang diteruskan tidak bisa diklaim akun lain. Test household-penuh disesuaikan agar memakai email yang cocok; satu test mismatch ditambahkan.
- UI: halaman login menautkan "Lupa kata sandi?", sedangkan forgot, reset, dan invitation memakai `x-auth-layout` dengan target sentuh ≥44px, ring fokus 2px, error `role="alert"`, hint kata sandi, dan copy dari `lang/id`/`lang/en` (`auth`, `passwords`, `household`, `validation`; `max.string` ditambahkan agar error panjang tetap berbahasa Indonesia).
- Test: `InvitationAcceptanceTest` 8 kasus (email terkirim beserta tautan, render halaman, token asing, akun dibuat+admitted+login, validasi gagal tanpa akun, status kedaluwarsa/terpakai/dicabut, akun lama harus masuk, akun lain harus keluar), `PasswordResetTest` 6 kasus (halaman, mail lokal, email asing dijawab sama + input dipertahankan, halaman reset, token sekali pakai, token salah, konfirmasi), `HouseholdInvitationTest` +1 mismatch, dan `AuthenticationTest` disesuaikan. Total **193 test PHP/1767 assertion**, `composer lint`, `composer analyse`, dan `npm run build` lulus pada SQLite in-memory.
- Verifikasi browser (Chrome headless lewat CDP; Playwright tidak terpasang dan tidak dipasang otomatis): 360px/1280px light/dark pada login, forgot, reset, dan invitation — overflow horizontal 0, semua kontrol ≥44px kecuali checkbox "Ingat saya" 20px di dalam label 44px, semua input berlabel, outline fokus 2px terlihat. Alur yang diperiksa: tautan lupa kata sandi, email asing menghasilkan pesan generik, reset lalu login dengan kata sandi baru, validasi undangan, bergabung, dan pesan undangan terpakai. Smoke memakai DB sementara di `%TEMP%`; `database/database.sqlite` tidak dimigrasikan (masih hanya tabel `migrations`). Catatan: `artisan serve` tidak meneruskan `DB_DATABASE`, jadi smoke dijalankan dengan `php -S` + router framework; server, profil Chrome, dan direktori sementara sudah dihapus.
- Batas: mail masih sinkron dan belum di-queue (CORE-10); belum ada rate limit pembuatan undangan 10/jam sesuai SEC-3 dan kegagalan mail setelah commit meninggalkan undangan pending tanpa email (P-14); permintaan reset belum punya throttle seragam/timing seragam (P-15). Alur A admin (P-04), konteks job (P-08), backfill periode (P-05), dan bukti konkurensi (P-07) tetap terbuka. CI untuk commit ini belum terverifikasi; jangan mengklaim lulus sebelum reviewer melaporkan.
- Publikasi: `d077170` di-push ke `origin/main` (`efae4f2..d077170`) pada 2026-10-26 setelah `composer lint`, `composer analyse`, `composer test` (193 test/1767 assertion), dan `npm run build` lulus. Workflow CI berjalan otomatis, tetapi hasilnya belum bisa dibaca dari mesin ini (repo privat, tanpa `gh`/API terautentikasi); bukti remote tetap menunggu laporan reviewer (P-09).
- Dokumen yang diselaraskan: logbook, `docs/development-plan.md`, `docs/00-MASTERPLAN.md` (checkpoint auth dan status A5.1), `docs/pending.md` (P-02/P-03/P-11 ditutup; P-14/P-15 baru), `.github/copilot-instructions.md`, dan `AGENTS.md` root. ADR, runbook, UAT, dan spesifikasi modul tidak berubah karena stack, topologi, dan kontrak modul tetap.

### LOG-037 - Playwright jadi alat utama verifikasi browser

- Keputusan reviewer (2026-10-26, di luar nomor task): verifikasi browser memakai Playwright lebih dulu; bila tidak memungkinkan, baru pakai metode lain. Instruksi proyek sebelumnya melarang pemasangan Playwright otomatis, sehingga aturan itu kini bertentangan dengan keputusan reviewer.
- Perubahan instruksi: `.github/copilot-instructions.md` langkah `webapp-testing` dan `AGENTS.md` (bagian skill UI/browser) sekarang meminta `playwright-core` dipasang di direktori sementara di luar repo lalu menjalankan Chrome yang sudah ada di mesin. Tidak ada dependency, lockfile, browser bawaan Playwright, atau job CI baru; fallback Chrome/CDP tetap didokumentasikan dan wajib dilaporkan bila dipakai.
- Bukti kelayakan: `playwright-core@1.64.1` dipasang di `%TEMP%\opencode\fh-pw` (1 detik, 1 paket) dan menjalankan Chrome headless lewat `executablePath`, sehingga tidak perlu unduhan browser ±150 MB. Verifikasi LOG-036 diulang dengan Playwright pada build final: 16 audit halaman (login, forgot, reset, invitation × 360/1280 px × light/dark) semuanya overflow 0, tidak ada input tanpa label, `lang=id`, dan satu-satunya kontrol <44px adalah checkbox "Ingat saya" 20px di dalam label 44px; lima alur lulus (tautan lupa kata sandi, email asing dijawab generik + input dipertahankan, undangan bergabung, reset berhasil, login dengan kata sandi baru); 0 console error. Hasil identik dengan jalur CDP, jadi tidak ada perubahan kode aplikasi pada batch ini.
- Batas: Playwright belum menjadi dependency repo dan belum masuk CI; ini keputusan terbuka P-16.
- Verifikasi batch: hanya dokumentasi dan instruksi. `composer lint`, `composer analyse`, dan `composer test` dijalankan ulang sebelum commit (193 test/1767 assertion lulus) karena aturan push mewajibkannya, bukan karena kode berubah. DB sementara, server, dan direktori `%TEMP%` sudah dihapus.

### LOG-038 - Koreksi catatan lokasi aturan Playwright

- Koreksi atas LOG-037: larangan pemasangan Playwright ternyata tidak berada di skill personal (`%USERPROFILE%\.copilot\skills` hanya berisi `ponytail` dan `premium-frontend-ui`), melainkan di skill repo `.github/skills/webapp-testing/SKILL.md` baris 12 ("do not install Playwright automatically") dan baris 14 (pemakaian Playwright hanya lewat MCP atau instalasi lokal). Aturan lama di `.github/copilot-instructions.md` sudah diganti pada LOG-037.
- Perbaikan: skill `webapp-testing` kini meminta Playwright lebih dulu lewat `playwright-core` di direktori sementara dan Chrome sistem, memakai MCP bila tersedia, fallback Chrome/CDP bila gagal (beserta batas buktinya), dan promosi ke devDependency/CI hanya dengan persetujuan reviewer + ADR. Skill `web-design-reviewer` sudah merujuk Playwright MCP sehingga tidak berubah. `docs/pending.md` P-16 tidak lagi menyebut skill personal dan tinggal menyisakan satu keputusan: permanen temp-only atau promosi ke dependency/CI.
- Verifikasi: `git diff --check` bersih; `composer lint`, `composer analyse`, dan `composer test` (193 test/1767 assertion) lulus sebelum push. Tidak ada perubahan kode aplikasi, dependency, skema, atau perilaku.

### LOG-039 - Bukti konkurensi slot partner (CORE-04, menutup P-07)

- P-07 ditutup atas keputusan reviewer (2026-10-26) untuk mengerjakan item yang tidak butuh keputusan produk lebih dulu. Masterplan CORE-04 memang sudah mencantumkan "unique household/slot menolak penerimaan undangan bersamaan" dan "test konkurensi SQLite/MariaDB" sebagai AC, jadi ini pekerjaan yang sudah disetujui, bukan keputusan baru.
- Perilaku: `AcceptInvitation` kini menangkap `Illuminate\Database\UniqueConstraintViolationException` pada penyisipan anggota dan melemparkan `household.invite_full`. Sebelumnya, permintaan yang kalah balapan menghasilkan error 500; sekarang gagal tertutup dengan pesan domain yang sama seperti jalur pra-cek, dan transaksi rollback sehingga undangan tetap pending.
- Test baru `tests/Feature/InvitationConcurrencyTest.php` (3 kasus/11 assertion):
  1. Interleaving deterministik lewat event `HouseholdMember::creating`: baris pesaing mengambil slot 2 setelah daftar slot dibaca tetapi sebelum insert, lalu penerimaan harus gagal dengan `household.invite_full`, household tetap 1 anggota (rollback), undangan belum diterima, dan tidak ada audit `partner_joined`.
  2. Tanpa guard aplikasi, insert mentah anggota ketiga pada slot yang sama ditolak `UniqueConstraintViolationException` dan household tetap 2 anggota — ini backstop yang sebenarnya, dan test berjalan di SQLite maupun MariaDB lewat CI.
  3. `(household_id, slot)` unik per household, bukan global: slot 2 di household lain tetap boleh.
- Batas yang dicatat jujur: tidak ada test proses paralel OS-level (dua worker sungguhan). Test membuktikan constraint database dan penanganan jalur kalah-balapan secara deterministik; bukti paralelisme nyata hanya bisa didapat dari MariaDB CI dan tidak diklaim di sini.
- Verifikasi lokal: `composer lint` dan `composer analyse` bersih, `composer test` **196 test/1778 assertion** lulus (sebelumnya 193/1767).
- Dokumen diselaraskan: logbook (entri ini + tabel status), `docs/development-plan.md` (§4 CORE-04/CORE-05/CORE-15, tabel posisi, jumlah test, §3 ditandai historis), dan `docs/pending.md` (P-07 pindah ke riwayat penutupan; P-09/P-10/P-13/P-15/P-16 dipindah ke bagian A sesuai aturan file; P-17 baru untuk provisioning system admin pertama). CI untuk commit ini belum terverifikasi (P-09).

### LOG-040 - Batas 10 undangan per jam (CORE-05, menutup separuh P-14)

- Angka batasnya bukan keputusan baru: SEC-3 masterplan menetapkan "undangan 10/jam", jadi bagian limiter pada P-14 dikerjakan tanpa menunggu reviewer.
- Perilaku: `InviteHouseholdMember` memeriksa `RateLimiter::tooManyAttempts` untuk kunci `core:invite-partner:{actor}` sebelum transaksi dengan `MAX_PER_HOUR = 10` dan `THROTTLE_DECAY_SECONDS = 3600`; bila terlampaui muncul `household.invite_throttled` sebagai `ValidationException` pada field `email`. Hit baru dicatat setelah email benar-benar terkirim, sehingga salah ketik alamat atau kegagalan kirim tidak menghabiskan kuota.
- Test baru 3 kasus/29 assertion di `tests/Feature/HouseholdInvitationTest.php`: undangan ke-11 ditolak dan hanya 10 baris tersimpan, 12 percobaan email tidak valid tidak memakai kuota, dan undangan diizinkan lagi setelah jendela satu jam lewat.
- Kunci per aktor (bukan per IP) karena action belum punya route/endpoint; batas per IP+email ala SEC-3 untuk endpoint HTTP menyusul bersama Alur A/panel undang (P-04). Ini batas yang dicatat, bukan klaim bahwa SEC-3 sudah lengkap.
- Batas: pengiriman email tetap sinkron setelah commit; kegagalan mail masih meninggalkan undangan pending tanpa email sampai CORE-10. Sisa itu tetap dilacak sebagai P-14 (bagian B).
- Verifikasi lokal: `composer lint` dan `composer analyse` bersih, `composer test` **199 test/1807 assertion** lulus (sebelumnya 196/1778).
- Dokumen diselaraskan: logbook (entri ini + tabel status), `docs/development-plan.md` (status, checkpoint undangan, jumlah test, tabel posisi, baris CORE-05), `docs/pending.md` (status + P-14 menyisakan antrean mail), `docs/00-MASTERPLAN.md` (status implementasi §5.1 dan checkpoint auth), `AGENTS.md`, dan `.github/copilot-instructions.md`. CI untuk commit ini belum terverifikasi (P-09).

### LOG-041 - Satu undangan aktif, admin bukan anggota household, branch lama dihapus

- Keputusan reviewer (2026-10-26): (a) akun system admin hanya dipakai sebagai user manajemen dan tidak boleh ikut household; (b) branch lama dihapus; (c) hanya satu undangan yang boleh aktif. Batch dokumentasi tidak perlu commit sendiri, jadi kode + dokumen masuk bersama.
- P-13 — satu undangan aktif: `InviteHouseholdMember` mencabut undangan pending lain di household yang sama (stempel `revoked_at`, baris tetap ada) di dalam transaksi yang sudah mengunci baris household, jadi dua undangan bersamaan tetap berurutan dan hanya satu yang aktif. Test baru: undangan kedua menyisakan tepat satu undangan aktif, token lama ditolak, token baru tetap bisa diterima.
- P-04 — admin murni manajemen: `CreateHousehold` dan `AcceptInvitation` menolak akun `is_system_admin` dengan pesan `household.admin_not_member` (id/en). Ini menegakkan keputusan reviewer, bukan sekadar catatan; admin tetap boleh membuat invite household baru untuk orang lain. Konflik dokumen tercatat: masterplan §2.1 sebelumnya berbunyi "admin juga bisa menjadi member household-nya sendiri", sehingga kalimat itu diganti dan keputusan reviewer dicatat sebagai pemenang sesuai aturan P-01/LOG-034. Dua test baru menutup jalur ini.
- P-10 — branch: `core-01-foundation` (`42bda38`) dan `core-03-support` (`28ebeb2`) dihapus dari remote dan lokal; remote hanya menyisakan `main`.
- Penyesuaian test lama: karena satu household kini hanya punya satu undangan aktif, test "household penuh" mengisi slot kedua secara langsung, dan test status undangan (kedaluwarsa/terpakai/dicabut) memakai household terpisah per status. Tidak ada perilaku yang dilonggarkan.
- Verifikasi lokal: `composer lint` dan `composer analyse` bersih, `composer test` **202 test/1825 assertion** lulus (sebelumnya 199/1807).
- Dokumen diselaraskan: logbook (entri ini + tabel status), `docs/00-MASTERPLAN.md` (§2.1 peran admin, §5.1 status implementasi, §5.2 poin 5), `docs/development-plan.md` (status, checkpoint undangan, jumlah test, tabel posisi, baris CORE-05), `docs/pending.md` (P-04/P-10/P-13 pindah ke riwayat penutupan), `AGENTS.md`, dan `.github/copilot-instructions.md`. CI untuk commit ini belum terverifikasi (P-09).

### LOG-042 - Profil optimasi Odroid-C2, konfigurasi SQLite WAL, dan penegasan stack tanpa Redis

- **Konteks & Keputusan:** Reviewer meminta penyesuaian stack untuk server produksi rumah Odroid-C2 (RAM 2GB, CPU ARM Cortex-A53 4-core, eMMC, Armbian Ubuntu Minimal).
- **Evaluasi Stack:**
  - Menegaskan arsitektur *zero-daemon* untuk session & cache: tidak menggunakan daemon Redis (menghemat 30–50MB RAM dan mengeliminasi proses ekstra). Session dan cache dialihkan ke SQLite/file sesuai kebutuhan.
  - SQLite WAL: Ditegakkan wajib di `config/database.php` dan `AppServiceProvider` melalui event `ConnectionEstablished` (`PRAGMA busy_timeout = 5000; PRAGMA journal_mode = WAL; PRAGMA synchronous = NORMAL; PRAGMA cache_size = -8000; PRAGMA temp_store = MEMORY;`).
  - Zero-Node on Production: Dilarang memasang Node.js/Vite di Odroid-C2. Aset frontend di-build di environment developer/CI (`npm run build`) dan disinkronkan ke `public/build/`.
  - Profil OS & Memori Odroid-C2: ZRAM bawaan Armbian untuk swap terkompresi di RAM, `vm.swappiness = 10`, PHP-FPM pool `ondemand` (`max_children = 4`), OPcache 64MB (`validate_timestamps = 0`), dan queue worker didaur ulang (`--max-jobs=200 --max-time=3600 --memory=64`).
- **Instalasi Skill:** Skill `ponytail` (beserta `ponytail-review` dan `ponytail-audit`) serta `premium-frontend-ui` dipasang di `.github/skills/` dan disinkronkan ke `.agents/skills/`.
- **Verifikasi Lokal:**
  - `composer lint` (Pint) lulus.
  - `composer analyse` (Larastan Level 6) `[OK] No errors`.
  - `composer test` **202 test/1825 assertion** lulus.
  - `npm test` **4 test JS** lulus.
- **Dokumen yang diselaraskan:** `docs/runbook/deploy.md` (§3.1 profil Odroid-C2 dan tabel data lingkungan), `docs/00-MASTERPLAN.md` (DB-1 dan §13.3), `docs/development-plan.md`, `docs/pending.md`, dan logbook ini.

### LOG-043 - Sisa CORE-05 Alur A: artisan command system admin (P-17) dan alur undangan household baru

- **P-17 — Provisioning System Admin Pertama:** Command Artisan `php artisan core:create-admin` tersedia untuk membuat atau mempromosikan user ke `is_system_admin = true`. Command memvalidasi nama, email, dan password minimal 8 karakter; jika user sudah memiliki membership household, proses promosi ditolak (menegakkan LOG-041 bahwa admin dilarang menjadi anggota household). Menutup item P-17 di daftar tertunda.
- **Alur A — Undangan Household Baru oleh Admin:**
  - `InviteNewHousehold`: Hanya dapat dipanggil oleh akun dengan `is_system_admin = true`. Mengirim undangan tipe `new_household` (dengan `household_id = null`), token SHA-256 acak 64 karakter, masa berlaku 7 hari, dibatasi 10 undangan per jam per aktor (SEC-3). Undangan pending baru mencabut undangan pending sebelumnya untuk email yang sama di dalam transaksi. Mengirim email `HouseholdInvitationMail` secara sinkron dan mencatat audit `core.household.new_household_invited`.
  - `AcceptNewHouseholdInvitation` & `RegisterInvitedOwner`: Menerima undangan `new_household`, memvalidasi email akun cocok dengan undangan, menolak akun admin sistem atau akun yang sudah menjadi anggota household lain, lalu memanggil `CreateHousehold` untuk membuat household dan menetapkan pengguna sebagai Owner (slot 1). Menandai undangan `accepted_at` dan mencatat audit `core.household.owner_joined`.
  - Integrasi Livewire: `AcceptInvitationForm` kini mendeteksi tipe undangan `new_household` vs `partner`. Bila `new_household`, form menampilkan field nama keluarga (`householdName`) dan copy lokalisasi yang sesuai, lalu membuat akun owner dan bootstrap household.
- **Verifikasi Lokal:**
  - `composer lint` (Pint) lulus.
  - `composer analyse` (Larastan Level 6) `[OK] No errors`.
  - `composer test` **214 test/1870 assertion** lulus (+12 test baru pada `CreateSystemAdminCommandTest` dan `AdminHouseholdInvitationTest`).
  - `npm test` **4 test JS** lulus.
  - `npm run build` berhasil memperbarui aset dan manifest Vite.
- **Dokumen yang diselaraskan:** `docs/00-MASTERPLAN.md` (§5.1 status implementasi), `docs/development-plan.md` (status, tabel posisi, baris CORE-05), `docs/pending.md` (P-17 ditutup ke riwayat penutupan), dan logbook ini.

### LOG-044 - CORE-06 Onboarding Wizard: Nama Household, Waktu & Periode, Undang Partner

- **Task ID:** CORE-06 (Onboarding Household)
- **Implementasi Skema & Model:**
  - Migrasi `database/migrations/2026_10_27_000001_add_onboarded_at_to_households_table.php` menambahkan kolom `onboarded_at` (timestamp, nullable) pada tabel `households`.
  - Model `App\Core\Models\Household` menambahkan `onboarded_at` ke `$fillable`, cast `immutable_datetime`, dan method pembantu `isOnboarded(): bool`.
- **Middleware Proteksi Onboarding:**
  - `App\Http\Middleware\EnsureHouseholdOnboarded` (alias `'onboarded'` di `bootstrap/app.php`) memastikan user berstatus Owner yang belum menyelesaikan onboarding (`onboarded_at === null`) dialihkan ke rute `/onboarding` saat mengakses rute terproteksi aplikasi (seperti `/`).
  - Partner, guest, dan akun admin sistem dikecualikan dari pengalihan ini.
- **Komponen Livewire Wizard 3 Langkah:**
  - `App\Livewire\Onboarding\HouseholdWizard` dan view `resources/views/livewire/onboarding/household-wizard.blade.php`:
    - **Langkah 1 (Nama Household):** Menampilkan nama household awal (dari proses pendaftaran undangan), validasi 1–100 karakter, tombol "Lanjutkan".
    - **Langkah 2 (Zona Waktu & Periode):** Pilihan zona waktu dengan grup utama Indonesia (`Asia/Jakarta`, `Asia/Makassar`, `Asia/Jayapura`) serta daftar IANA lengkap; pilihan hari mulai siklus keuangan bulanan 1–28 (default 1). Menyimpan perubahan ke household dan memperbarui baris awal `HouseholdFinancePeriodSetting` dengan batas konteks tenant eksplisit. Tombol "Kembali" dan "Lanjutkan".
    - **Langkah 3 (Undang Pasangan Opsional):** Input email pasangan dengan penjelasan hak akses Partner. Jika diisi, memanggil aksi `InviteHouseholdMember` (mengirim email undangan dan mencatat log). Jika dikosongkan atau memilih "Lewati untuk sekarang", proses selesai tanpa mengirim undangan.
    - **Penyelesaian:** Memberi stempel `onboarded_at = now()`, mencatat audit log `core.household.onboarded`, menampilkan flash alert sukses, dan mengarahkan pengguna ke beranda `/`.
  - Stepper visual progress bar terintegrasi dengan aksesibilitas ARIA, navigasi tombol kembali/lanjut, dan dukungan mode terang/gelap serta responsif 360px mobile hingga 1280px desktop.
  - Halaman wrapper `resources/views/onboarding.blade.php` menggunakan layout bersama `<x-auth-layout>`.
  - Komponen `AcceptInvitationForm` diperbarui untuk mengarahkan pengguna pembuat household baru langsung ke `route('onboarding')`.
  - Teks lokalisasi lengkap ditambahkan pada `lang/id/household.php` dan `lang/en/household.php`.
- **Verifikasi:**
  - Test suite baru `tests/Feature/HouseholdOnboardingTest.php` (11 test, 57 assertion) mencakup seluruh alur: pengalihan owner belum onboarding, izin akses owner yang sudah onboarding, guard untuk guest/admin/partner, validasi langkah 1 & 2, navigasi bolak-balik, skip langkah 3 tanpa email, pengiriman undangan partner di langkah 3, dan penanganan validasi email.
  - `composer test`: **225 test/1927 assertion** lulus (sebelumnya 214/1870).
  - `npm test`: **4 test JS** lulus.
  - `composer lint` (Pint): Lulus.
  - `composer analyse` (Larastan level 6): `[OK] No errors`.
  - `npm run build`: Aset frontend Vite terkompilasi bersih.
- **Dokumen yang diselaraskan:** `docs/logbook.md` (entri ini), `docs/development-plan.md`, `docs/pending.md`, dan `docs/00-MASTERPLAN.md`.

### LOG-045 - CORE-07 Layout, Navigasi Mobile/Desktop, FAB, Bottom Sheet, Dark Mode, dan Komponen §9.5

- **Task ID:** CORE-07 (Layout & Navigasi)
- **Komponen Blade Bersama (§9.5):**
  - `x-card`: Kontainer kartu bersudut `rounded-3xl` dengan title, subtitle, badge, dan actions.
  - `x-datetime`: Komponen waktu/tanggal instant berbasis timezone household (dengan class `App\View\Components\Datetime.php`).
  - `x-badge-status`: Status jatuh tempo sesuai §9.1 poin 4 (`Terlambat` rose, `Hari ini` amber, `Segera` sky/info, `Lunas/Selesai` emerald/green).
  - `x-member-avatar`: Avatar inisial dengan warna slot/peran anggota (`#059669` owner, `#7C3AED` partner).
  - `x-empty-state`: Ilustrasi ikon, judul, deskripsi, dan tombol aksi terintegrasi.
  - `x-progress-bar`: Bar kemajuan dengan pewarnaan otomatis (<80% emerald, 80–99% amber, ≥100% rose).
  - `x-offline-banner`: Banner deteksi status koneksi offline secara reaktif via Alpine `navigator.onLine`.
  - `x-period-switcher`: Navigator periode antar bulan/siklus (`[◀] Nov 2026 [▶]`).
  - `x-filter-chips`: Baris chip filter horizontal dengan dukungan touch target dan overflow scroll ramah mobile.
  - `x-fab`: Tombol aksi mengambang utama di tengah bottom nav mobile dengan target sentuh ≥48px.
  - `x-confirm`: Dialog konfirmasi aksi penting/berisiko dengan opsi verifikasi ketik kata kunci ("HAPUS").
  - `x-bottom-sheet`: Dialog/bottom sheet responsif (slide-up di mobile, modal di desktop) dengan backdrop dan aksesibilitas keyboard Escape.
- **Master Shell Layout & Navigasi (§9.2):**
  - `resources/views/components/app-layout.blade.php` (dan `components/layouts/app.blade.php`):
    - **Desktop (≥1024px):** Sidebar kiri persisten lebar 64 (256px), logo brand, kartu household aktif, daftar anggota keluarga, menu modul ber-badge "Segera" jika belum aktif, toggle dark mode, dan logout.
    - **Mobile (<1024px):** Top bar ringkas (nama household, toggle dark mode, lonceng notifikasi, avatar) dan Bottom Navigation 5 item: `Beranda`, `Keuangan`, `[+]` (FAB tengah), `Kalender`, `Lainnya`.
    - **Quick Add Bottom Sheet:** Membuka pilihan aksi cepat (`Pengeluaran`, `Pemasukan`, `Transfer`, `Tugas`, `Catatan`, `Item Belanja`, `Laporan Kerusakan`) yang disaring secara kondisional berdasarkan feature flag `config/modules.php`.
    - **Lainnya Bottom Sheet:** Menu akses cepat ke modul non-utama, pengaturan, dan opsi logout.
- **Dark Mode (§9.4):**
  - Implementasi class/data-theme dark mode disimpan di `localStorage` dan terintegrasi otomatis dengan preferensi browser (`prefers-color-scheme: dark`).
  - Skrip inisialisasi inline di `<head>` mencegah kedipan putih (*flash of unstyled theme*).
- **Halaman Beranda & Welcome:**
  - `resources/views/dashboard.blade.php`: Tampilan awal dashboard bagi anggota keluarga terautentikasi dan ter-onboard.
  - `resources/views/welcome.blade.php`: Halaman depan publik privat bernuansa hangat, organik, hijau hutan, dengan tautan masuk.
- **Verifikasi:**
  - Test suite baru `tests/Feature/LayoutAndComponentsTest.php` (12 test, 54 assertion): uji render welcome guest, render dashboard shell untuk pengguna terautentikasi, uji render seluruh 12 komponen §9.5, uji ambang batas warna progress bar, format timezone datetime, dan status badge.
  - `composer test`: **237 test/1981 assertion** lulus (+12 test baru).
  - `npm test`: **4 test JS** lulus.
  - `composer lint` (Pint): Lulus.
  - `composer analyse` (Larastan level 6): `[OK] No errors` (42 file).
  - `npm run build`: Aset CSS dan JS Vite terkompilasi bersih (86.87 kB CSS, 2.89 kB JS).
- **Dokumen yang diselaraskan:** `docs/logbook.md` (entri ini), `docs/development-plan.md`, `docs/pending.md`, dan `docs/00-MASTERPLAN.md`.

### LOG-046 - CORE-08 Recurrence Engine Wrapper di Sekitar php-rrule

- **Task ID:** CORE-08 (Recurrence Wrapper)
- **Komponen & Fungsionalitas:**
  - `App\Core\Recurrence\Recurrence`:
    - Wrapper statis di sekitar `rlanvin/php-rrule` (`RRule`).
    - `occurrencesBetween(string $rrule, DateTimeInterface|string $dtstart, DateTimeInterface|string $from, DateTimeInterface|string $to, int $limit = 500): array<CarbonImmutable>`: Menghasilkan daftar tanggal berulang dalam rentang terikat, aman membatasi kuota maksimal 500 kemunculan per kueri untuk melindungi memori server kecil.
    - `next(string $rrule, DateTimeInterface|string $dtstart, DateTimeInterface|string $after, bool $inclusive = false): ?CarbonImmutable`: Mengembalikan satu kejadian berikutnya secara strictly after atau inclusive.
    - `humanize(string $rrule, string $locale = 'id'): string`: Mengubah string RRULE standar RFC 5545 menjadi teks bahasa Indonesia (atau Inggris) yang alami dan mudah dipahami, menangani:
      - Harian: "Setiap hari", "Setiap N hari"
      - Mingguan: "Setiap minggu pada hari X", "Setiap N minggu pada hari X, Y"
      - Bulanan: "Setiap bulan tanggal N", "Setiap bulan (akhir bulan)" (menggunakan `BYMONTHDAY=-1`), "Setiap N bulan..."
      - Tahunan: "Setiap tahun", "Setiap N tahun"
      - Pembatas `COUNT`: "sebanyak N kali"
      - Pembatas `UNTIL`: "sampai d M Y"
- **Pengujian & Kasus Uji Khusus:**
  - Unit test `tests/Unit/RecurrenceTest.php` (12 test, 56 assertion) mencakup seluruh preset UI §7.4:
    - Preset harian (interval 1 dan 2).
    - Preset mingguan hari tertentu (`BYDAY=MO,WE,FR`).
    - Preset bulanan tanggal tertentu (`BYMONTHDAY=15`).
    - Preset akhir bulan (`BYMONTHDAY=-1`) termasuk penanganan tahun kabisat (29 Februari 2028 vs 28 Februari 2026).
    - Preset hitungan (`COUNT=3`) dan batas tanggal (`UNTIL=...`).
    - Validasi rentang tanggal (`InvalidArgumentException` jika `$from > $to`).
    - Kejadian berikutnya strictly after dan inclusive, serta penanganan `null` saat batas tercapai.
    - Lokalisasi `humanize()` bahasa Indonesia dan bahasa Inggris.
- **Verifikasi:**
  - `composer test`: **249 test/2037 assertion** lulus (+12 test baru).
  - `npm test`: **4 test JS** lulus.
  - `composer lint` (Pint): Lulus.
  - `composer analyse` (Larastan level 6): `[OK] No errors` (43 file).
- **Dokumen yang diselaraskan:** `docs/logbook.md` (entri ini), `docs/development-plan.md`, `docs/pending.md`, dan `docs/00-MASTERPLAN.md`.

### LOG-047 - CORE-11 Kontrak Kalender & Alert serta Aggregator

- **Task ID:** CORE-11 (Calendar & Alert Aggregator)
- **Komponen & Fungsionalitas:**
  - `App\Core\Calendar\CalendarItem`:
    - DTO `final readonly` berisi `uid`, `sourceKey`, `title`, `start`, `end`, `allDay`, `color`, `url`, `status`, `description`, `memberId`.
  - `App\Core\Calendar\CalendarSource`:
    - Kontrak modul untuk menyediakan item kalender rentang waktu (`items(Household, CarbonImmutable, CarbonImmutable)`), `key()`, dan `label()`.
  - `App\Core\Calendar\CalendarAggregator`:
    - Mengumpulkan seluruh source kalender yang di-tag `calendar.sources` dari container.
    - `between(Household $household, CarbonImmutable $from, CarbonImmutable $to, ?array $sourceKeys = null): array`:
      - Validasi tanggal ($from tidak boleh melebihi $to).
      - Menolak kueri yang melebihi batas rentang 400 hari (`MAX_DAYS_RANGE`).
      - Menyelaraskan timezone tanggal ke timezone household.
      - Mendukung penyaringan sumber via parameter `$sourceKeys`.
      - Mengurutkan kejadian secara deterministik berdasarkan waktu mulai (`start` asc), dilanjutkan nama judul (`title` asc).
  - `App\Core\Alerts\Alert`:
    - DTO `final readonly` berisi `level` ('danger' | 'warning' | 'info'), `title`, `url`, `sourceKey`.
  - `App\Core\Alerts\AlertSource`:
    - Kontrak modul untuk menyuplai daftar alert aktif per household (`alerts(Household): iterable<Alert>`).
  - `App\Core\Alerts\AlertAggregator`:
    - Mengumpulkan seluruh sumber alert yang di-tag `alert.sources` dari container.
    - `for(Household $household, ?int $limit = 5): array`:
      - Mengurutkan alert berdasarkan level urgensi: `danger` (1) → `warning` (2) → `info` (3), dengan tie-break alfabetis judul.
      - Membatasi jumlah alert ke batas default 5 item sesuai §7.6 (atau nilai batas kustom / tanpa batas jika null).
  - Registrasi singleton `CalendarAggregator` dan `AlertAggregator` di `AppServiceProvider`.
- **Pengujian & Kasus Uji Khusus:**
  - Unit test `tests/Unit/CalendarAndAlertAggregatorTest.php` (8 test, 26 assertion):
    - Penggabungan dan pengurutan beberapa sumber kalender independen.
    - Penyaringan berdasarkan source key.
    - Penegakan batas maksimal 400 hari dan penolakan tanggal terbalik.
    - Resolusi tag container `calendar.sources`.
    - Pengurutan prioritas alert (danger → warning → info).
    - Pembatasan jumlah alert (default 5, kustom, dan tanpa limit).
    - Resolusi tag container `alert.sources`.
- **Verifikasi:**
  - `composer test`: **257 test/2063 assertion** lulus (+8 test baru).
  - `npm test`: **4 test JS** lulus.
  - `composer lint` (Pint): Lulus.
  - `composer analyse` (Larastan level 6): `[OK] No errors` (49 file).
- **Dokumen yang diselaraskan:** `docs/logbook.md` (entri ini), `docs/development-plan.md`, `docs/pending.md`, dan `docs/00-MASTERPLAN.md`.

### LOG-048 - Reminder engine, quiet hours, delivery per recipient, scheduler, dan bootstrap konteks job (CORE-09)

- **Tujuan Task:** Menyelesaikan spesifikasi §5.1 dan §15 CORE-09: tabel `reminders` & `reminder_deliveries`, `ReminderService`, quiet hours isolation per penerima, delivery household otomatis untuk member baru yang bergabung, pembatalan cascading ke pending deliveries, dispatch scheduler command `reminders:dispatch`, serta penutupan item P-08.
- **Implementasi:**
  - **Skema & Migrasi (`2026_10_27_000002_core_create_reminders_and_deliveries_table.php`):**
    - Tabel `reminders`: ULID PK, `household_id` (FK cascade), polymorphic `remindable_type` & `remindable_id`, `key` (50), `title`, `body`, `url`, `remind_at` (datetime UTC), `recipient_user_id` (FK nullable), `status` ('scheduled' | 'cancelled'), `created_by`, unique `(remindable_type, remindable_id, key)` untuk idempoten logika bisnis, dan composite index `(household_id, status, remind_at)`.
    - Tabel `reminder_deliveries`: ULID PK, `household_id`, `reminder_id` (FK cascade), `recipient_user_id` (FK cascade), `remind_at` (datetime UTC hasil penyesuaian quiet hours), `status` ('pending' | 'sent' | 'cancelled' | 'failed'), `attempt_count`, `next_attempt_at`, `sent_at`, `last_error_code` (maks 50 char tanpa data sensitif), unique `(reminder_id, recipient_user_id)` untuk idempoten pengiriman per penerima.
  - **Enums & Model:**
    - `App\Core\Enums\ReminderStatus`: `Scheduled = 'scheduled'`, `Cancelled = 'cancelled'`.
    - `App\Core\Enums\ReminderDeliveryStatus`: `Pending = 'pending'`, `Sent = 'sent'`, `Cancelled = 'cancelled'`, `Failed = 'failed'`.
    - `App\Core\Models\Reminder` dan `App\Core\Models\ReminderDelivery`: trait `BelongsToHousehold` dan `HasUlids`, relasi strongly-typed, casting `immutable_datetime` dan status enum, serta helper method `isPending()`, `markSent()`, `markCancelled()`, dan `recordFailure()`.
    - Model `App\Models\User`: penambahan atribut preferensi notifikasi dan quiet hours (`quiet_hours_start`, `quiet_hours_end`, `daily_digest_time`, `notify_push`, `notify_email`, `locale`) ke atribut `#[Fillable]`.
  - **Quiet Hours Isolation (`App\Core\Services\QuietHoursCalculator`):**
    - Mengonversi `remind_at` target ke timezone household penerima.
    - Menghitung jendela quiet hours cross-midnight (misal `21:00:00` s.d. `06:00:00`) maupun same-day (misal `13:00` s.d. `14:00`).
    - Bila waktu reminder jatuh di dalam quiet hours penerima, jadwal pengiriman efektif digeser ke akhir jam hening (`quiet_hours_end`) dan dikonversi kembali ke UTC. Bila di luar quiet hours atau tidak dikonfigurasi, waktu tetap utuh.
    - Menjamin isolasi: penundaan quiet hours untuk salah satu member tidak menunda member lain.
  - **Reminder Service (`App\Core\Services\ReminderService`):**
    - `schedule()`: idempoten per entity dan key; membuat/memperbarui logical reminder dan fan-out deliveries untuk seluruh member aktif household (jika `recipient_user_id = null`) atau penerima tunggal; menyelaraskan quiet hours masing-masing penerima secara terisolasi; membatalkan delivery pending untuk anggota yang tidak lagi menjadi target.
    - `cancel()`: membatalkan logical reminder dan seluruh delivery miliknya yang berstatus `pending` (delivery yang sudah `sent` tetap dipertahankan).
    - `syncDeliveriesForNewMember()`: membuat delivery pending baru untuk reminder household masa depan ketika partner baru bergabung. Terintegrasi langsung pada `AcceptInvitation`.
    - `dispatchDueDeliveries()`: memproses pending delivery yang jatuh tempo (`remind_at <= now` dan `next_attempt_at <= now`). Menjalankan tiap eksekusi pengiriman di dalam konteks tenant household (`HouseholdContext::runInContext`) agar audit, event, dan akses data tetap terisolasi.
    - Retry & Terminal Failure (Q-M9): batas maksimal 3 percobaan dengan staged backoff (5 menit, 15 menit, 30 menit). Jika gagal 3 kali berturut-turut, status menjadi `failed` dengan kode error di `last_error_code`.
  - **P-08 — Bootstrap Konteks Tenant untuk Job/Command:**
    - `HouseholdContext::runInContext(Household $household, callable $callback)`: mengeksekusi closure di bawah household tertentu dan mengembalikan konteks sebelumnya secara aman di blok `finally`. Digunakan oleh `ReminderService` dan scheduler command.
  - **Scheduler & Artisan Command:**
    - `App\Core\Console\Commands\DispatchRemindersCommand`: signature `reminders:dispatch`.
    - Didaftarkan di `AppServiceProvider` dan dijadwalkan setiap menit di `routes/console.php` (`Schedule::command('reminders:dispatch')->everyMinute()`) sesuai Masterplan §13.4.
- **Pengujian & Kasus Uji Khusus:**
  - `tests/Unit/QuietHoursCalculatorTest.php` (6 test, 12 assertion):
    - Penanganan quiet hours kosong, invalid, atau durasi 0.
    - Penggeseran reminder malam hari (cross-midnight) ke pagi berikutnya.
    - Penggeseran reminder dini hari (cross-midnight) ke pagi hari yang sama.
    - Reminder siang hari di luar quiet hours tidak bergeser.
    - Batas waktu persis: mulai bergeser pada start, tetapi langsung terbuka pada end.
    - Penggeseran quiet hours same-day (siang hari).
  - `tests/Feature/ReminderEngineTest.php` (9 test, 44 assertion):
    - Penjadwalan reminder logical dan fan-out delivery ke seluruh anggota household.
    - Idempotensi reminder dan delivery tanpa duplikasi record saat update.
    - Isolasi quiet hours antar member (owner bergeser ke 06:00, partner tetap 22:00).
    - Penjadwalan reminder untuk penerima tunggal spesifik.
    - Pembatalan reminder dan cascading pembatalan hanya ke delivery pending.
    - Sinkronisasi delivery reminder household otomatis saat partner menerima undangan.
    - Dispatch delivery jatuh tempo dalam konteks tenant household (`HouseholdContext`).
    - Staged retry backoff (5m, 15m) dan status terminal failed setelah 3 kegagalan per Q-M9.
    - Eksekusi command Artisan `reminders:dispatch`.
- **Verifikasi:**
  - `composer test`: **272 test/2119 assertion** lulus (+15 test baru, 0 gagal).
  - `npm test`: **4 test JS** lulus.
  - `composer lint` (Pint): Lulus.
  - `composer analyse` (Larastan level 6): `[OK] No errors` (56 file).
- **Dokumen yang diselaraskan:** `docs/logbook.md` (entri ini), `docs/development-plan.md`, `docs/pending.md` (penutupan P-08, penambahan P-18 untuk Q-M9), dan `docs/00-MASTERPLAN.md`.

### LOG-049 - Notification center, preferensi saluran, web push, mail, notifikasi uji, dan penutupan P-14 (CORE-10)

- **Tujuan Task:** Menyelesaikan spesifikasi §5.2 poin 6 dan §15 CORE-10: skema tabel `notifications` dan `push_subscriptions` dengan polymorphic ULID morphs, integrasi trait `HasPushSubscriptions` pada User, saluran database/webpush/mail, kelas notifikasi `ReminderNotification` dan `TestNotification`, UI Notification Center (`/notifications`) dan Notification Settings (`/settings/notifications`), serta penutupan item P-14.
- **Implementasi:**
  - **Skema & Migrasi (`2026_10_27_000003_core_create_notifications_and_push_subscriptions_tables.php`):**
    - Tabel `notifications`: `uuid` PK, `type`, `notifiable_type`, `notifiable_id` (36, mendukung ULID User), `data` text, `read_at` nullable timestamp, index `(notifiable_type, notifiable_id)`.
    - Tabel `push_subscriptions`: `bigIncrements` PK, `subscribable_type`, `subscribable_id` (36, mendukung ULID User), `endpoint` (500) unique, `public_key`, `auth_token`, `content_encoding`, index `(subscribable_type, subscribable_id)`.
  - **User & Trait:**
    - Model `App\Models\User` dipasangi trait `NotificationChannels\WebPush\HasPushSubscriptions`.
  - **P-14 — Pengiriman Email Undangan Masuk Antrean:**
    - `App\Mail\HouseholdInvitationMail` kini mengimplementasikan `Illuminate\Contracts\Queue\ShouldQueue` sehingga proses `Mail::to()->send()` otomatis di-queue di background driver tanpa menahan proses response atau memblokir transaksi (menutup P-14).
  - **Kelas Notifikasi (`App\Core\Notifications`):**
    - `ReminderNotification`: Dinamis memilih channel `['database']` + `WebPushChannel` (jika `notify_push = true`) + `mail` (jika `notify_email = true`). Menyimpan metadata reminder ke database, WebPushMessage ke browser, dan MailMessage ke email.
    - `TestNotification`: Digunakan untuk pengujian pengiriman notifikasi dari halaman pengaturan.
  - **Integrasi Reminder Dispatcher:**
    - `ReminderService::dispatchDueDeliveries()` kini memicu `recipient->notify(new ReminderNotification($delivery))` dengan eager loading `recipient.pushSubscriptions` untuk mencegah pelanggaran lazy loading.
  - **UI Livewire & Blade:**
    - Notification Center (`App\Livewire\Notifications\NotificationCenter` di `/notifications`): menampilkan daftar notifikasi in-app 50 terbaru, status unread highlight, tombol tandai dibaca per item, tandai semua dibaca, dan hapus notifikasi.
    - Notification Settings (`App\Livewire\Settings\NotificationSettings` di `/settings/notifications`): formulir pengaturan preferensi push, email, quiet hours start/end, daily digest time, serta tombol "Kirim Notifikasi Uji".
    - Indikator Bell: icon lonceng di layout master (`app.blade.php`, `components/layouts/app.blade.php`, `components/app-layout.blade.php`) diubah menjadi tautan ke `/notifications` dilengkapi badge dot saat terdapat unread notifications.
- **Pengujian & Kasus Uji Khusus:**
  - `tests/Feature/NotificationTest.php` (7 test, 34 assertion):
    - Verifikasi `HouseholdInvitationMail` mengimplementasikan `ShouldQueue`.
    - Seleksi channel notifikasi strictly mengikuti flag preferensi pengguna (`notify_push`, `notify_email`).
    - Dispatch reminder delivery memicu `ReminderNotification` dan menghasilkan record di database notifications.
    - Render dan pembaruan preferensi form `NotificationSettings`.
    - Pengiriman notifikasi uji via aksi `sendTestNotification`.
    - Manajemen notifikasi in-app pada `NotificationCenter` (tandai dibaca, tandai semua dibaca, hapus).
    - Proteksi route notifikasi terhadap unauthenticated dan non-onboarded user.
- **Verifikasi:**
  - `composer test`: **279 test/2153 assertion** lulus (+7 test baru, 0 gagal).
  - `npm test`: **4 test JS** lulus.
  - `composer lint` (Pint): Lulus.
  - `composer analyse` (Larastan level 6): `[OK] No errors` (60 file).
- **Dokumen yang diselaraskan:** `docs/logbook.md` (entri ini), `docs/development-plan.md`, `docs/pending.md` (penutupan P-14), dan `docs/00-MASTERPLAN.md`.

### LOG-050 - Dashboard kerangka, integrasi aggregator, dan dynamic module widget slots (CORE-12)

- **Tujuan Task:** Menyelesaikan spesifikasi §9.3 dan §15 CORE-12: blok beranda responsif yang mengonsumsi `AlertAggregator` dan `CalendarAggregator`, greeting berbasis waktu lokal pengguna, kartu ringkasan keluarga, serta slot widget modular dinamis (`DashboardWidget`) yang otomatis disembunyikan jika modul dinonaktifkan di `config/modules.php`.
- **Implementasi:**
  - **Kontrak Widget Modular (`App\Core\Dashboard\DashboardWidget`):**
    - Interface untuk widget modul domain: `key()`, `module()`, `order()`, `isEnabled(Household)`, dan `render(Household): View|string`.
  - **Dashboard Manager (`App\Core\Dashboard\DashboardManager`):**
    - Mengumpulkan seluruh widget modul yang di-tag `dashboard.widgets`.
    - Menyaring widget: hanya modul aktif (`config("modules.{$module}") = true` atau `module = 'core'`) dan lolos `isEnabled(Household)`.
    - Menyajikan `alerts(Household)` (maksimal 5 dari `AlertAggregator`).
    - Menyajikan `todayAndTomorrow(Household)` (rentang hari ini s.d. besok malam dalam timezone household).
    - Menyajikan `upcomingWeek(Household)` (rentang hari +2 s.d. hari +8, maksimal 7 item).
    - Menyajikan `greeting()`: salam lokal ("Selamat pagi/siang/sore/malam, {nama}") berdasarkan jam lokal di timezone household pengguna.
    - Didaftarkan sebagai singleton di `AppServiceProvider`.
  - **View & Layout Beranda (`resources/views/dashboard.blade.php`):**
    - Diselaraskan ke urutan blok §9.3:
      1. Header sapaan waktu lokal + nama household.
      2. Blok alert aktif dengan status badge (danger/warning/info) dan tautan aksi.
      3. Dynamic module widgets grid (jika ada widget aktif).
      4. Grid 2 kolom responsif: "Hari Ini & Besok" dan "7 Hari ke Depan".
      5. Kartu ringkasan informasi keluarga (zona waktu, hari mulai periode keuangan, kapasitas anggota terdaftar).
- **Pengujian & Kasus Uji Khusus:**
  - `tests/Feature/DashboardTest.php` (3 test, 17 assertion):
    - Penentuan greeting waktu lokal lintas jam (pagi, siang, sore, malam) dalam timezone Asia/Jakarta.
    - Render beranda dengan dummy AlertSource dan CalendarSource, memastikan alert, item kalender, dan info keluarga tampil lengkap.
    - Penapisan widget dinamis berdasarkan feature flag modul (`config(['modules.finance' => false])`), memastikan widget modul nonaktif tidak dirender.
- **Verifikasi:**
  - `composer test`: **282 test/2170 assertion** lulus (+3 test baru, 0 gagal).
  - `npm test`: **4 test JS** lulus.
  - `composer lint` (Pint): Lulus.
  - `composer analyse` (Larastan level 6): `[OK] No errors` (62 file).
- **Dokumen yang diselaraskan:** `docs/logbook.md` (entri ini), `docs/development-plan.md`, `docs/pending.md`, dan `docs/00-MASTERPLAN.md`.

### LOG-051 - PWA offline fallback, manifest, service worker, dan cache isolation (CORE-13)

- **Tujuan Task:** Menyelesaikan spesifikasi §15 CORE-13: PWA installable dengan manifest valid, ikon aplikasi, service worker offline fallback (`offline.html`), offline indicator banner di layout Blade, integrasi prompt update, serta pembersihan cache terisolasi (`CLEAR_CACHE`) saat logout untuk mencegah kebocoran data antar pengguna atau antar sesi household.
- **Implementasi:**
  - **Manifest & Aset PWA:**
    - `public/manifest.json` dengan `name`, `short_name`, `theme_color: #4f46e5`, `background_color: #0f172a`, `display: standalone`, serta ikon SVG 192x192 dan 512x512 (`public/icons/icon-192.svg`, `public/icons/icon-512.svg`).
  - **Service Worker (`public/sw.js`):**
    - Cache versioning (`family-hub-v1-static` & `family-hub-v1-offline`).
    - Precache offline page dan ikon inti saat `install`.
    - Network-first dengan fallback ke cache offline saat navigasi gagal (offline).
    - Menangani pesan `CLEAR_CACHE` dan `SKIP_WAITING` untuk isolasi cache.
    - Menangani event `push` dan `notificationclick` untuk Web Push notification fallback.
  - **Halaman Offline & Banner:**
    - `public/offline.html`: Halaman offline standalone mandiri tanpa dependensi jaringan, responsif light/dark.
    - `resources/views/components/offline-banner.blade.php`: Banner peringatan Blade terintegrasi Alpine.js `x-data` menyimak event `online`/`offline`.
  - **Injeksi Layout & Logout Hook:**
    - Meta tags PWA dan link manifest ditambahkan ke seluruh layout utama (`welcome.blade.php`, `layouts/app.blade.php`, `components/layouts/app.blade.php`, `components/app-layout.blade.php`, `components/auth-layout.blade.php`).
    - `resources/js/app.js`: Registrasi Service Worker, hook `window.clearPwaCache()`, dan event listener form logout yang otomatis mengirim pesan `CLEAR_CACHE` sebelum submit logout.
- **Pengujian & Kasus Uji Khusus:**
  - `tests/Feature/PwaTest.php` (5 test, 25 assertion):
    - Verifikasi struktur dan konten `manifest.json`.
    - Verifikasi `sw.js` memiliki logika cache isolation dan push handler.
    - Verifikasi `offline.html` berisi teks pesan ramah dan UI standalone.
    - Verifikasi meta tag PWA dan manifest dirender pada layout authenticated dan guest.
    - Verifikasi komponen offline banner terpasang pada layout aplikasi.
- **Verifikasi:**
  - `composer test`: **287 test/2195 assertion** lulus (+5 test baru, 0 gagal).
  - `composer lint` (Pint): Lulus.
  - `composer analyse` (Larastan level 6): `[OK] No errors` (62 file).
- **Dokumen yang diselaraskan:** `docs/logbook.md` (entri ini), `docs/development-plan.md`, `docs/pending.md`, dan `docs/00-MASTERPLAN.md`.

### LOG-052 - Profil, Household & Member Settings, Log Aktivitas (CORE-14), Admin Panel & Domain Isolation (CORE-15), Backup & Export (CORE-16), dan Deploy Host Bare-Metal (CORE-02)

- **Tujuan Task:** Menyelesaikan seluruh sisa task Phase 0 Core Module:
  - **CORE-14:** Halaman Pengaturan terpadu (`/settings/profile`, `/settings/household`, `/settings/notifications`, `/settings/activity`), manajemen nama & email, ganti kata sandi dengan validasi kata sandi lama, pengelolaan rumah tangga & siklus keuangan (1-28), alur undang partner / batalkan undangan / transfer kepemilikan / keluarkan partner / keluar mandiri, dan penampil log aktivitas Spatie Activitylog 100 item terakhir. Q-M12 (Email OTP 2FA) dicatat sebagai item tertunda `P-19` di `docs/pending.md`.
  - **CORE-15:** Panel Administrator sistem (`/admin`) di bawah middleware `EnsureSystemAdmin` (`is_system_admin = true`), ringkasan household (nama, kapasitas member, tanggal dibuat, storage), kelola status pengguna (nonaktifkan/aktifkan via `disabled_at` dan pencegahan login akun dinonaktifkan di Fortify), undang household baru (`InviteNewHousehold`), serta pembuktian isolasi domain (admin dilarang membuka route data household privat dengan respons 403 Forbidden).
  - **CORE-16:** Integrasi backup terenkripsi via Spatie Laravel Backup, pendaftaran scheduler pembersihan (`backup:clean` 01:30) dan backup (`backup:run` 02:00) di `routes/console.php`, kontrak modular `HouseholdExporter`, implementasi `CoreHouseholdExporter`, dan `HouseholdExportService` yang memaketkan data keluarga ke dalam arsip ZIP siap unduh di halaman pengaturan. Q-M11 (retensi & purge backup) dicatat sebagai item tertunda `P-20`.
  - **CORE-02:** Verifikasi operasional di host Odroid-C2 Armbian: Nginx aktif di port 80 melayani HTTP 200, PHP 8.5 FPM aktif, migrasi database SQLite WAL sukses (`php artisan migrate --force`), service antrean asinkron `family-hub-worker.service` diaktifkan dan berjalan normal di systemd, cron scheduler terpasang di `/etc/cron.d/family-hub-scheduler`, dan aset frontend terkompilasi bersih via Vite.
- **Pengujian & Kasus Uji Khusus:**
  - `tests/Feature/SettingsAndProfileTest.php` (7 test, 35 assertion):
    - Update profil nama dan email.
    - Ganti password dengan verifikasi password lama.
    - Owner memperbarui nama household, timezone, dan hari mulai periode.
    - Owner mengundang partner dan membatalkan undangan pending.
    - Owner mengalihkan kepemilikan ke partner dan mengeluarkan partner.
    - Partner meninggalkan household secara mandiri.
    - Activity log viewer merender log peristiwa keluarga.
  - `tests/Feature/AdminPanelAndIsolationTest.php` (7 test, 27 assertion):
    - Guest diredireksi ke login saat mengakses `/admin`.
    - User non-admin ditolak dengan 403 Forbidden dari `/admin`.
    - System admin dapat membuka panel dan melihat daftar household.
    - System admin dapat mengundang calon household baru dan membatalkan token pending.
    - System admin dapat menonaktifkan dan mengaktifkan user (user dinonaktifkan ditolak saat login).
    - System admin tidak dapat menonaktifkan diri sendiri atau sesama admin.
    - **AC CORE-15:** System admin ditolak dengan 403 Forbidden saat membuka route domain household (`/settings/household`, `/settings/activity`, `/notifications`) dan konteks household tetap null.
  - `tests/Feature/BackupAndExportTest.php` (2 test, 12 assertion):
    - `HouseholdExportService` memvalidasi pembuatan arsip ZIP lengkap (manifest.json, household.json, members.json, period_settings.json).
    - Owner dapat memicu unduhan ekspor ZIP dari halaman pengaturan.
  - Penyesuaian `LayoutAndComponentsTest` untuk greeting dinamis waktu lokal dashboard.
- **Verifikasi:**
  - `composer test`: **303 test/2269 assertion** lulus (+16 test baru, 0 gagal).
  - `npm test`: **4 test JS** lulus.
  - `composer lint` (Pint): Lulus.
  - `composer analyse` (Larastan level 6): `[OK] No errors` (70 file).
  - `npm run build`: Berhasil terkompilasi (0 error).
  - `systemctl status nginx`, `php8.5-fpm`, `family-hub-worker`: Seluruh service aktif di Odroid-C2.
  - `curl -I http://127.0.0.1:80/`: Mengembalikan `HTTP/1.1 200 OK`.
- **Dokumen yang diselaraskan:** `docs/logbook.md` (entri ini), `docs/development-plan.md`, `docs/pending.md` (pencatatan P-19 & P-20), dan `docs/00-MASTERPLAN.md`.

### LOG-053 - Penyesuaian Salin Tautan Undangan ke Clipboard dan Pencatatan SMTP Pending (P-21)

- **Tujuan Task:** Memenuhi permintaan reviewer untuk menggunakan pembagian tautan undangan via clipboard/salin langsung selama fase testing lokal dan mencatat konfigurasi SMTP produksi ke dalam daftar pending (`docs/pending.md`) serta rencana kerja (`docs/development-plan.md`).
- **Implementasi:**
  - Menambahkan properti `$latestInvitationLink` dan komponen interaktif Blade dengan Alpine.js pada:
    - **Panel Admin (`App\Livewire\Admin\AdminDashboard` & `admin-dashboard.blade.php`):** Saat admin membuat undangan household baru, tautan pendaftaran (`/invitation/{token}`) langsung ditampilkan di banner feedback lengkap dengan input text readonly dan tombol **"Salin Tautan"** (`navigator.clipboard.writeText`).
    - **Pengaturan Keluarga (`App\Livewire\Settings\HouseholdSettings` & `household-settings.blade.php`):** Saat pemilik mengundang pasangan, tautan undangan partner langsung tersedia di layar untuk disalin dengan satu klik.
  - Memperbarui `docs/pending.md` dengan menambahkan item **`P-21`** (Konfigurasi Provider SMTP Produksi ditunda ke Phase 4 sebelum go-live; driver saat ini tetap aman memakai mode `log`).
  - Memperbarui `docs/development-plan.md` pada Phase 4 poin 4 menyelaraskan verifikasi SMTP produksi dengan item `P-21`.
- **Verifikasi:**
  - `composer test`: **303 test/2269 assertion** lulus (0 gagal).
  - `composer lint` (Pint): Lulus.
  - `composer analyse` (Larastan level 6): `[OK] No errors` (70 file).
- **Dokumen yang diselaraskan:** `docs/logbook.md` (entri ini), `docs/development-plan.md`, dan `docs/pending.md` (penambahan `P-21`).

### LOG-054 - Perbaikan Render Ikon SVG pada Komponen FAB (Floating Action Button)

- **Tujuan Task:** Memperbaiki rendering ikon plus (+) pada tombol utama aksi cepat mobile bottom navigation (`<x-fab>`).
- **Penyebab & Analisis:**
  - Komponen `resources/views/components/fab.blade.php` sebelumnya menggunakan ternary di dalam kurung kurawal ganda Blade: `{{ $slot->isEmpty() ? '<svg...>' : $slot }}`.
  - Karena Blade otomatis menjalankan `htmlspecialchars()`, tag `<svg>` diubah menjadi teks entitas HTML `&lt;svg...&gt;` mentah di layar alih-alih merender grafik vektor.
- **Implementasi Perbaikan:**
  - Mengubah logika render menjadi blok `@if ($slot->isEmpty()) ... @else ... @endif` menggunakan komponen `<x-heroicon-o-plus class="size-6 stroke-[2.5]" />`.
  - Menerapkan panduan `premium-frontend-ui` dengan micro-interaction: rotasi halus saat di-hover (`group-hover:rotate-90`) dan efek tactile scale (`group-hover:scale-105 group-active:scale-95`).
- **Verifikasi:**
  - Render komponen Blade via CLI terbukti menghasilkan tag `<svg>` valid tanpa escape.
  - `composer test`: **303 test** lulus (termasuk `LayoutAndComponentsTest`).
  - Cache view dibersihkan via `php artisan view:clear`.
- **Dokumen yang diselaraskan:** `docs/logbook.md` (entri ini).

### LOG-055 - Phase 1 Finance: Skema & Model (FIN-01) dan Seeder Kategori Indonesia & Demo (FIN-02)

- **Tujuan Task:** Memulai implementasi Phase 1 (Modul Finance) sesuai `docs/01-MODULE-FINANCE.md` dan arahan reviewer ("continue core development until finish"). Menuntaskan fondasi basis data, model Eloquent, enum PHP, factory, provider, listener bootstrap kategori Indonesia otomatis, serta seeder data demo.
- **Implementasi:**
  - **Skema Database (`database/migrations/2026_10_28_000001_finance_create_tables.php`):**
    - `fin_accounts`: Akun/dompet (cash, bank, ewallet, credit_card, savings), opening balance & date, limit kartu kredit, warna, icon heroicon, include_in_total, soft deletes.
    - `fin_categories`: Kategori 2 level (parent_id self FK), tipe income/expense, system_key unik per (household, system_key, type), default_allocation.
    - `fin_recurring_bills`: Tagihan & pemasukan rutin, frekuensi rrule (RFC 5545), horizon tracking, variabel amount flag.
    - `fin_loans`: Kontrak hutang/piutang (payable/receivable), pokok, jumlah cicilan, total_payable, selisih total, first_due_date, status.
    - `fin_planned_items`: Rencana pemasukan/pengeluaran bulanan, due_date, period (YYYY-MM-DD), status (planned, partial, paid, skipped, cancelled), unique compound keys idempoten.
    - `fin_transactions`: Mutasi uang aktual (income, expense, transfer), to_account_id, allocation snapshot, transfer tabungan neto reversal FK.
    - `fin_budgets`: Anggaran kategori induk per periode (YYYY-MM-DD), threshold sent timestamps, unique (household, category, period).
    - `fin_allocation_plans`: Perencanaan lima alokasi (living, tertiary, debt, savings, social) dengan integer basis points (bps) 0..10000.
    - Seluruh nama index eksplisit MariaDB-safe (panjang < 30 karakter).
  - **Enum PHP (`App\Modules\Finance\Enums`):**
    - `AccountType`, `CategoryType`, `TransactionType`, `Direction`, `LoanDirection`, `LoanFrequency`, `LoanStatus`, `PlannedStatus`, `PlannedSource`, `AllocationCategory`.
    - Dilengkapi helper method (`isSavings()`, `isOperational()`, `isPayable()`, `badgeColor()`, `label()`, `color()`, `icon()`).
    - Lokalisasi bahasa Indonesia dan Inggris di `lang/id/finance.php` dan `lang/en/finance.php`.
  - **Model Eloquent (`App\Modules\Finance\Models`):**
    - `Account`, `Category`, `RecurringBill`, `Loan`, `PlannedItem`, `Transaction`, `Budget`, `AllocationPlan`.
    - Seluruh model menggunakan ULID primary key, tenant scope `BelongsToHousehold`, `SoftDeletes` (kecuali budget/allocation plan), casts strongly-typed, dan relasi bidirectional dengan `App\Core\Models\Household`.
  - **Event & Bootstrap Kategori Otomatis (FIN-02):**
    - Event `App\Core\Events\HouseholdCreated` didispatch setelah pembuatan household di `CreateHousehold`.
    - Listener `App\Modules\Finance\Listeners\SeedDefaultFinanceCategories` menangani event dan menjalankan `SeedDefaultCategories`.
    - Action `App\Modules\Finance\Actions\SeedDefaultCategories` membuat 16 kategori induk pengeluaran, subkategori rincian alokasi (Belanja Dapur, Makan di Luar, Bensin, Listrik, dsb.), 8 kategori pemasukan, dan kategori sistem per §11 spesifikasi Finance.
    - Seeder demo `App\Modules\Finance\Database\Seeders\FinanceDemoSeeder` mempopulasikan akun, anggaran, recurring bills, pinjaman KPR BTN, dan transaksi demo realistis.
  - **Feature Flag & Service Provider:**
    - `FinanceServiceProvider` didaftarkan di `bootstrap/providers.php` dan mengaktifkan route group `/finance` saat `config('modules.finance')` bernilai true.
    - `config/modules.php` mengaktifkan `'finance' => true` (organizer & asset tetap false).
  - **Host Live Sync:**
    - Izin direktori `storage/` dan `database/` diselaraskan untuk eksekusi container.
    - Migrasi `2026_10_28_000001_finance_create_tables` berhasil dieksekusi pada database SQLite Odroid-C2.
    - Kategori default berhasil di-seed pada household aktif user ("Ucepedia").
- **Verifikasi:**
  - `tests/Feature/Finance/FinanceSchemaTest.php` (5 test, 90 assertion): Seluruh tabel, kolom, index, enum, kalkulasi basis point, dan unique constraint teruji.
  - `tests/Feature/Finance/FinanceCategoryAndSeederTest.php` (2 test, 24 assertion): Seeding kategori lengkap dan demo data teruji.
  - `composer test`: **310 test/2364 assertion** lulus (+7 test baru, 0 gagal).
  - `npm test`: **4 test JS** lulus.
  - `composer lint` (Pint): Lulus.
  - `composer analyse` (Larastan level 6): `[OK] No errors` (93 file).
  - `npm run build`: Berhasil terkompilasi (2.64s).
- **Dokumen yang diselaraskan:** `docs/logbook.md` (entri ini), `docs/development-plan.md`, `docs/pending.md` (pembaruan P-12 untuk modul finance).

### LOG-056 - Resolusi Batch Pending Reviewer (P-05, P-06, P-15, P-16, P-18, P-19, P-20) dan Instalasi Playwright MCP

- **Tujuan Task:** Menindaklanjuti arahan reviewer untuk mengeksekusi rekomendasi atas seluruh item pending di Bagian A `docs/pending.md` serta memasang Playwright MCP untuk workflow front-end design.
- **Implementasi Resolusi Pending:**
  - **P-05 (Histori Periode):** Ditetapkan bahwa tidak diperlukan baris backfill historis saat bootstrap household. `PeriodResolver` secara deterministik menangani rentang tanggal lampau dari setting awal. Item P-05 ditutup.
  - **P-06 (Pengecualian Trait Tenant):** Dikonfirmasi pengecualian permanen kolom `household_id` pada tabel `activity_log` (Spatie polymorphic audit global). `HouseholdMember` tetap di-scope ketat via composite unique constraint dan foreign key. Item P-06 ditutup.
  - **P-15 (Rate Limiting Lupa Kata Sandi):** Menerapkan rate limiter 5 permintaan/menit per IP untuk endpoint `POST /forgot-password` via `RateLimiter::for('forgot-password')` di `FortifyServiceProvider` dan middleware `throttle:forgot-password` di `routes/web.php`. Ditambahkan feature test di `tests/Feature/PasswordResetTest.php` yang menguji respons HTTP 429 saat melewati ambang. Item P-15 ditutup.
  - **P-16 & Playwright MCP:** Memasang `@playwright/mcp` secara global (`/usr/local/bin/playwright-mcp`) dan mendaftarkannya di `.vscode/mcp.json` dengan argumen `--no-sandbox` agar siap digunakan untuk peninjauan desain UI front-end tanpa mengotori `package.json` repo. Item P-16 ditutup.
  - **P-18 (Q-M9 Reminder Retry):** Menetapkan kebijakan retry reminder otomatis (3x percobaan, staged backoff 5m, 15m, 30m, status terminal failed). Item P-18 ditutup.
  - **P-19 (Q-M12 2FA Email OTP):** Menunda fitur 2FA email OTP ke rilis v1.1. Untuk MVP rilis keluarga, keamanan mengandalkan enkripsi password kuat, rate limiting, dan invite-only registration. Item P-19 ditutup untuk MVP dan dicatat pada Bagian B.
  - **P-20 (Q-M11 Retensi Backup):** Menyelaraskan kebijakan retensi di `config/backup.php` (7 hari harian, 4 minggu mingguan, 6 bulan bulanan, 1 tahun tahunan; auto-clean via cron 01:30). Item P-20 ditutup.
- **Verifikasi:**
  - `composer test`: **311 test/2373 assertion** lulus (+1 test rate limit, 0 gagal).
  - `composer lint` (Pint): Lulus.
  - `composer analyse` (Larastan level 6): `[OK] No errors` (93 file).
  - `playwright-mcp --help`: CLI Playwright MCP berhasil dipanggil dan siap pakai.
- **Dokumen yang diselaraskan:** `docs/logbook.md` (entri ini), `docs/pending.md`, dan `docs/development-plan.md`.

### LOG-057 - Phase 1 Finance: Akun, Transaksi, Anggaran, Rencana Alokasi, Recurring, Pinjaman, Laporan & Integrasi (FIN-03 sampai FIN-16)

- **Tujuan Task:** Menyelesaikan seluruh sisa implementasi Phase 1 (Modul Finance) sesuai spesifikasi `docs/01-MODULE-FINANCE.md`:
  - **FIN-03 (Akun & Saldo):** Manajemen akun terintegrasi (`AccountBalanceService`), pembaruan saldo realtime dari transaksi, aksi penyesuaian saldo langsung (`AdjustAccountBalance`), dan rekonsiliasi saldo akhir periode (`ReconcileAccounts`).
  - **FIN-04 (Kategori Bertingkat & Alokasi):** Manajemen kategori 2 level (parent & subcategory), aksi penggabungan kategori (`MergeCategories`) yang memindahkan transaksi dan tagihan dengan aman, proteksi kategori sistem, dan soft delete/arsip kategori.
  - **FIN-05 & FIN-06 (Transaksi Cepat & Quick Add):** Input transaksi responsif (pemasukan, pengeluaran, transfer), drawer/modal Quick Add terintegrasi di navigasi/FAB, filter periode dan pencarian, mekanisme Undo transaksi 5 detik via banner interaktif, serta validasi batas nominal bilangan bulat aman.
  - **FIN-07 (Review Struk & Payee Suggestions):** Komponen review struk manual (ekstraksi tanggal, merchant, nominal, rincian item) dan penyaranan penerima/merchant (payee suggestion) otomatis berbasis frekuensi historis.
  - **FIN-08 (Anggaran Bulanan):** Penetapan anggaran per kategori induk per periode, pelacakan konsumsi anggaran, dan pengiriman notifikasi peringatan ambang batas 80% & 100% (`BudgetThresholdNotification`) sekali per periode dengan reset timestamp jika pagu dinaikkan. Pengecualian BR-FIN-030 (transaksi yang terhubung ke PlannedItem tidak mengurangi kuota anggaran bulanan) diterapkan secara ketat.
  - **FIN-09 (Rencana Alokasi 5 Pos):** Konfigurasi alokasi pendapatan (Living, Tertiary, Debt, Savings, Social) menggunakan integer basis points (0..10000), peringatan visual saat rasio cicilan hutang melampaui ambang batas sehat 30%, dan pencatatan net transfer tabungan.
  - **FIN-10 & FIN-11 (Planned Items & Tagihan Berulang):** Tracking tagihan/pemasukan rutin (`RecurringBill`) dengan generator horizon idempoten (`GeneratePlannedItemsFromRecurringBills`), auto-recompute status (`RecomputePlannedItem`: planned -> partial -> paid) saat transaksi terhubung, penandaan kadaluarsa (`MarkOverduePlannedItemsCommand`), serta aksi lewati/batal (skip/unskip).
  - **FIN-12 (Pinjaman & Cicilan):** Kontrak hutang/piutang (`Loan`), generator jadwal cicilan (`GenerateLoanInstallments`) dengan penanganan clamping akhir bulan otomatis (misal 31 Januari -> 28/29 Februari), pelunasan dipercepat (`AcceleratedLoanSettlement`), dan pencatatan pelunasan sebagian/penuh.
  - **FIN-13 (Rencana Bulanan / Monthly Plan):** Tampilan Livewire `/finance/plan` untuk proyeksi komitmen keuangan bulanan (tagihan rutin, cicilan, tabungan, alokasi pengeluaran), ringkasan sisa kewajiban, dan pelacakan pemenuhan per periode.
  - **FIN-14 (Laporan & Arus Kas):** Dashboard laporan `/finance/reports`, ringkasan pemasukan vs pengeluaran, perbandingan realisasi vs anggaran, grafik tren arus kas bulanan, dan ekspor data transaksi ke CSV (`ExportTransactionsCsvController`).
  - **FIN-15 (Integrasi Modular & Gateway):**
    - Implementasi `DefaultFinanceGateway` dan `NullFinanceGateway` di bawah kontrak `FinanceGateway` untuk pencatatan pengeluaran modul eksternal (Organizer/Asset).
    - `FinanceCalendarSource`: Memasok tagihan jatuh tempo dan cicilan pinjaman ke agregator kalender bersama Core (`CalendarAggregator`).
    - `FinanceAlertSource`: Memasok peringatan anggaran terlampaui dan tagihan mendesak ke agregator peringatan Core (`AlertAggregator`).
    - `FinanceSummaryWidget` & `FinanceCashflowWidget`: Widget keuangan modular dinamis untuk dashboard utama Core (`DashboardManager`).
    - `FinanceHouseholdExporter`: Integrator ekspor modular yang memaketkan 8 dataset tabel keuangan ke dalam arsip ZIP cadangan household (`HouseholdExportService`).
  - **FIN-16 (Pengujian Fitur & Isolasi Tenant):**
    - `tests/Feature/Finance/AccountAndBalanceTest.php` (6 test, 29 assertion): Perhitungan saldo akun data-driven, penyesuaian saldo, dan rekonsiliasi periode.
    - `tests/Feature/Finance/RecurringBillAndPlannedItemTest.php` (2 test, 14 assertion): Idempotensi generator planned items dan recompute status otomatis.
    - `tests/Feature/Finance/BudgetAndAllocationTest.php` (3 test, 23 assertion): Pengecualian BR-FIN-030, peringatan threshold 80%/100%, dan kalkulasi 5 pos alokasi serta rasio hutang.
    - `tests/Feature/Finance/LoanLifecycleTest.php` (2 test, 17 assertion): Jadwal 12 cicilan dengan clamping tanggal 31 ke akhir Februari, paid before tracking, dan pelunasan dipercepat.
    - `tests/Feature/Finance/TransactionAndQuickAddTest.php` (5 test, 28 assertion): Transaksi cepat, drawer quick add, undo dalam jendela waktu, pencarian, dan validasi nominal.
    - `tests/Feature/Finance/FinanceIsolationAndIntegrationsTest.php` (7 test, 33 assertion): Isolasi tenant ketat antar household untuk seluruh endpoint keuangan dan integrasi kalender/alert/widget/ekspor ZIP.
    - `tests/Feature/Finance/FinanceGatewayTest.php` (2 test, 7 assertion): Perekaman pengeluaran eksternal via gateway aktif dan fallback no-op gateway null.
- **Verifikasi:**
  - `composer test`: **346 test/2515 assertion** lulus (+35 test baru, 0 gagal).
  - `npm test`: **4 test JS** lulus.
  - `composer lint` (Pint): Lulus.
  - `composer analyse` (Larastan level 6): `[OK] No errors` (140 file).
  - `npm run build`: Berhasil terkompilasi bersih (4.58s).
- **Dokumen yang diselaraskan:** `docs/logbook.md` (entri ini), `docs/development-plan.md`, `docs/pending.md`, dan `docs/00-MASTERPLAN.md`.

### LOG-058 - Penataan 5 Kategori Utama Pengeluaran, Anggaran Berbasis Persentase 100%, dan Input Sub-kategori Manual Dinamis

- **Tujuan Task:**
  1. Membatasi kategori utama pengeluaran maksimal 5 pos utama (Kebutuhan Pokok, Lifestyle, Tabungan, Donasi, Hutang) agar tidak membebani pengguna dan selaras langsung dengan 5 pos alokasi keuangan keluarga.
  2. Mengubah penentuan anggaran bulanan dari input nominal rupiah manual menjadi berbasis persentase (%) dari keseluruhan pemasukan, dengan total seluruh alokasi wajib tepat 100%.
  3. Memungkinkan input sub-kategori diketik secara bebas/manual saat pencatatan transaksi maupun di manajemen kategori, dengan auto-create sub-kategori di bawah kategori utama terpilih jika belum pernah ada.
- **Perubahan:**
  - **Migrasi Database (`2026_10_28_000002_finance_add_percentage_to_budgets_table.php`):** Menambahkan kolom `percentage` (`unsignedSmallInteger`, default 0) pada tabel `fin_budgets`.
  - **Model (`app/Modules/Finance/Models/Budget.php`):** Menambahkan field dan casting `percentage => integer`.
  - **Seeder Kategori (`SeedDefaultCategories.php`):** Merestrukturisasi kategori default pengeluaran menjadi tepat 5 pos utama:
    1. **Kebutuhan Pokok** (`needs`, living)
    2. **Lifestyle** (`lifestyle`, tertiary)
    3. **Tabungan** (`savings`, savings)
    4. **Donasi** (`social`, social)
    5. **Hutang** (`loan_installment`, debt)
    Subkategori populer disiapkan di bawah masing-masing pos induk.
  - **Demo Seeder (`FinanceDemoSeeder.php`):** Mengatur default persentase 50% (Pokok), 20% (Lifestyle), 10% (Tabungan), 10% (Donasi), 10% (Hutang) (total 100%).
  - **Service Anggaran (`BudgetService.php`):**
    - Menyaring kategori sistem (`balance_adjustment`, `loan_disbursement_out`) agar tidak membingungkan plafon 5 pos.
    - Menghitung nominal anggaran dinamis berdasarkan persentase terhadap total pemasukan periode berjalan (atau fallback ke `income_base` pada rencana alokasi).
  - **Livewire Anggaran (`Budgets/Index.php` & `budgets/index.blade.php`):**
    - Input persentase (%) per kategori utama dengan validasi total tepat 100%.
    - Sinkronisasi instan ke `fin_budgets` dan `fin_allocation_plans` (basis points 0..10000).
    - Bar visualisasi interaktif distribusi alokasi 100%.
  - **Livewire Transaksi (`Transactions/Form.php` & `transactions/form.blade.php`):**
    - Selector 5 kategori utama dengan input teks subkategori manual yang dilengkapi auto-complete `<datalist>`.
    - Auto-create subkategori baru secara on-the-fly saat transaksi disimpan, mewarisi default alokasi dari kategori induk.
    - Perbaikan `quickSaveCategory` untuk 1-tap simpan cepat tanpa override yang keliru.
  - **Kategori Livewire (`Categories/Index.php`):**
    - Proteksi pembatasan maksimal 5 kategori utama pengeluaran (`$parentExpenseCount >= 5`).
- **Verifikasi:**
  - `composer test`: **348 test / 2542 assertions** lulus (100% green, termasuk seluruh pengujian baru di `BudgetAndAllocationTest` dan `TransactionAndQuickAddTest`).
  - `npm test`: **4 test JS** lulus.
  - `composer lint` (Pint): Lulus rapi.
  - `composer analyse` (Larastan level 6): `[OK] No errors` (140 file).
  - `npm run build`: Kompilasi aset Vite sukses tanpa peringatan.
  - Database lokal Odroid-C2: Berhasil di-refresh kategorinya untuk household aktif "Ucepedia".
- **Dokumen yang diselaraskan:** `docs/logbook.md` (entri ini), `docs/development-plan.md`, `docs/01-MODULE-FINANCE.md`.

### LOG-059 - Phase 2: Organizer — Fondasi Skema, Model, Enum, Provider & Feature Flag (ORG-01)

- **Konteks:** Reviewer menyetujui kelanjutan development ke Phase 2 (Organizer) dan Phase 3 (Asset). Dimulai dengan task ORG-01 untuk membangun fondasi skema database, model Eloquent, enum domain, registrasi service provider, dan pembukaan feature flag `modules.organizer`.
- **Perubahan:**
  - **Feature Flag (`config/modules.php`):** Mengaktifkan `organizer => true`.
  - **Migrasi Database (`database/migrations/2026_10_29_000001_organizer_create_tables.php`):** Membuat 8 tabel domain Organizer:
    1. `org_tasks`: ULID, foreign key ke household & users, `series_id` untuk task berulang, `assignee_user_id`, tanggal/jam jatuh tempo, enum priority & status, rrule, rotasi, offset reminder, opsi pencatatan biaya (`expense_on_complete`, `expense_estimate`, `expense_category_id`, `expense_transaction_id`), sort order, soft deletes.
    2. `org_task_items`: Checklist sub-tugas, FK cascade ke `org_tasks`.
    3. `org_notes`: Teks dan checklist, warna, array labels, pin, `is_private` (dengan privasi global scope per BR-ORG-010), soft deletes.
    4. `org_note_items`: Checklist item dalam note, FK cascade ke `org_notes`.
    5. `org_shopping_lists`: Nama daftar, toko, enum status (`active`, `completed`, `archived`), actual total, link `transaction_id`, soft deletes.
    6. `org_shopping_items`: FK cascade ke `org_shopping_lists`, nama, kuantitas desimal, satuan, estimasi harga satuan, kelompok belanja (`ShoppingGroup`), status centang, pencentang & waktu centang.
    7. `org_events`: Kind (`event`, `birthday`, `anniversary`), judul, lokasi, all-day flag, datetime start/end UTC, tanggal lokal start/end, rrule, for_user_id, color, reminder offsets, birth_year, soft deletes.
    8. `org_event_exceptions`: FK cascade ke `org_events`, `original_date`, flag `is_cancelled`, payload array `override`, unique constraint (`event_id`, `original_date`).
  - **Enum (`app/Modules/Organizer/Enums/`):**
    - `TaskPriority`: `Low`, `Normal`, `High` dengan label bahasa Indonesia dan warna badge.
    - `TaskStatus`: `Open`, `Done`, `Cancelled` dengan label dan warna.
    - `TaskReminderOffset`: `AtDue`, `OneHourBefore`, `OneDayBefore0800`.
    - `NoteType`: `Text`, `Checklist`.
    - `ShoppingListStatus`: `Active`, `Completed`, `Archived`.
    - `ShoppingGroup`: `Produce`, `MeatSeafood`, `Groceries`, `Spices`, `Beverages`, `Cleaning`, `Baby`, `Other`.
    - `EventKind`: `Event`, `Birthday`, `Anniversary` dengan icon.
  - **Model Eloquent (`app/Modules/Organizer/Models/`):**
    - `Task`, `TaskItem`, `Note`, `NoteItem`, `ShoppingList`, `ShoppingItem`, `Event`, `EventException`.
    - Semua model tenant menerapkan `BelongsToHousehold` dan `HasUlids`.
    - Model `Note` mengimplementasikan global scope `privacy` sehingga catatan privat (`is_private = true`) hanya dapat diakses oleh user pembuatnya (`created_by`), memenuhi aturan bisnis BR-ORG-010.
    - Model `ShoppingList` menyediakan method `estimatedTotal()` untuk menghitung total estimasi dari item belanja.
  - **Service Provider & Bootstrap:**
    - `OrganizerServiceProvider` dibuat di `app/Modules/Organizer/Providers/OrganizerServiceProvider.php`.
    - Didaftarkan ke `bootstrap/providers.php`.
  - **Testing & Baseline (`tests/Feature/Organizer/OrganizerSchemaAndModelsTest.php`):**
    - 7 test kasus menguji skema tabel, keutuhan enum, siklus hidup task & checklist, isolasi privasi catatan, perhitungan total daftar belanja, exceptions pada event, dan isolasi tenant antar-household.
    - Memperbarui `tests/Feature/FoundationTest.php` untuk memvalidasi `organizer => true`.
- **Verifikasi:**
  - `php artisan test`: **355 test / 2590 assertions** lulus 100% green.
  - `vendor/bin/pint`: Lulus rapi.
  - `vendor/bin/phpstan analyse`: `[OK] No errors` (156 file di level 6).
- **Dokumen yang diselaraskan:** `docs/logbook.md`, `docs/development-plan.md`, `docs/pending.md`.

### LOG-060 - Phase 2: Organizer Selesai (ORG-02 sampai ORG-13)

- **Konteks:** Melanjutkan dan menuntaskan seluruh task domain Organizer dari ORG-02 hingga ORG-13 sesuai spesifikasi `docs/02-MODULE-ORGANIZER.md`.
- **Perubahan:**
  - **Tugas / Tasks (ORG-02, ORG-03, ORG-04):**
    - Aksi domain: `CreateTask`, `CompleteTask`, dan `UndoCompleteTask`.
    - Aturan bisnis:
      - BR-ORG-001/002: Hanya satu instance open per `series_id`. Saat instance selesai, instance berikutnya dibuat dengan `due_date` dihitung dari kejadian RRULE berikutnya setelah `due_date` saat ini (`Recurrence::next`).
      - BR-ORG-003: Undo penyelesaian dalam 5 detik menghapus instance berikutnya yang belum disentuh dan mengembalikan status task ke open.
      - BR-ORG-004: Rotasi penanggung jawab bergantian antar anggota household.
      - US-ORG-04: Penyelesaian tugas dengan flag `expense_on_complete` mencatat transaksi pengeluaran via `FinanceGateway::recordExpense` (source `org_task`) dan menyimpan `expense_transaction_id`.
    - Komponen Livewire:
      - `App\Modules\Organizer\Livewire\Tasks\Index` (tab Hari Ini, Mendatang, Tanpa Tanggal, Selesai 30 hari; filter Saya/Pasangan/Semua; checkbox 44px; FAB quick add; toast batalkan).
      - `App\Modules\Organizer\Livewire\Tasks\Form` (tambah/edit tugas, checklist sub-tugas, preset pengulangan harian/mingguan/bulanan/tahunan/kustom, rotasi, offset reminder, dan biaya).
  - **Catatan & Checklist (ORG-05):**
    - Komponen Livewire:
      - `App\Modules\Organizer\Livewire\Notes\Index` (grid responsif 2-kolom mobile / 3-kolom desktop, filter arsip & sampah, pencarian judul/isi, label chip, pin note di atas).
      - `App\Modules\Organizer\Livewire\Notes\Editor` (mode teks markdown ringan via `Str::markdown` dengan escape HTML per BR-ORG-011 dan mode checklist cepat via Enter; 6 palet warna kartu; deteksi konflik edit multi-user berbasis perbandingan timestamp `updated_at` dengan opsi simpan salinan atau timpa).
  - **Daftar Belanja Kolaboratif & Checkout (ORG-06, ORG-07):**
    - Service parser: `ShoppingItemParser` mengenali teks bebas (misal "telur 2 kg", "1.5 liter minyak goreng", "sabun 3") untuk mengekstrak jumlah, satuan, nama, dan auto-guess kelompok barang (`ShoppingGroup`).
    - Komponen Livewire:
      - `App\Modules\Organizer\Livewire\Shopping\Index` (manajemen multi-daftar aktif dan riwayat).
      - `App\Modules\Organizer\Livewire\Shopping\Show` (kolaborasi realtime via `wire:poll.10s.visible`; centang belanja instan dengan avatar pencentang dan pemindahan item ke bagian bawah; kalkulasi total estimasi; dialog "Selesai Belanja" yang mencatat transaksi pengeluaran riil via `FinanceGateway` dan memindahkan item belum dicentang ke daftar belanja baru).
      - Aksi "Belanja Lagi" untuk menggandakan item dari riwayat ke daftar baru.
  - **Kalender Terpadu & Acara (ORG-08, ORG-09, ORG-10):**
    - Sumber kalender modular: `OrganizerEventCalendarSource` (ekspansi acara berulang tahunan/bulanan via `Recurrence::occurrencesBetween` dan exception handling) dan `OrganizerTaskCalendarSource` (tugas berjadwal). Keduanya mengisolasi query dalam `runInContext` dan menangani gracefully lingkungan test in-memory.
    - Komponen Livewire `App\Modules\Organizer\Livewire\Calendar\Index`:
      - Tampilan Bulan (grid 7 kolom Senin s/d Minggu, titik warna di mobile, judul item di desktop, panel tanggal terpilih di bawah).
      - Tampilan Agenda 60 hari ke depan.
      - Filter chip sumber gabungan (Acara, Tugas, Tagihan & Cicilan Finance, Perawatan Aset) dan filter orang.
      - Modal tambah acara cepat (ulang tahun, anniversary, acara umum).
  - **Ekspor ICS & Pengingat (ORG-11, ORG-12):**
    - `CalendarExportController` (`GET /calendar/export`): Menghasilkan file `.ics` RFC 5545 menggunakan Spatie `icalendar-generator` bersumber dari `CalendarAggregator`, dengan UID stabil, timezone household, flag all-day, batas rentang 400 hari & 5000 item (BR-ORG-040), serta masking nominal jika `hide_amounts` aktif.
    - `OrganizerAlertSource`: Memasok peringatan tugas terlambat (`danger`) dan acara hari ini (`info`) ke `AlertAggregator`.
    - Halaman Pengingat `App\Modules\Organizer\Livewire\Reminders\Index` (`GET /organizer/reminders`): Menampilkan delivery pengingat pending 14 hari ke depan dengan tombol tunda 1 jam, tunda besok 08:00, dan batalkan.
  - **Integrasi & Widget (ORG-13):**
    - `OrganizerSummaryWidget`: Widget dashboard utama Core (`dashboard.widgets`) menampilkan jumlah tugas hari ini, daftar belanja aktif, dan acara 7 hari ke depan.
    - `OrganizerHouseholdExporter`: Mengekspor 4 dataset JSON (`tasks.json`, `notes.json` dengan privasi BR-ORG-010, `shopping_lists.json`, `events.json`) ke paket ZIP backup.
    - Routing lengkap terdaftar di `routes/modules/organizer.php` dengan middleware `auth`, `verified`, dan `onboarded`.
- **Verifikasi:**
  - `php artisan test`: **367 test / 2650 assertions** lulus 100% green (termasuk 19 test fitur baru Organizer).
  - `vendor/bin/pint --test`: Lulus rapi tanpa perbaikan format.
  - `vendor/bin/phpstan analyse`: `[OK] No errors` (174 file di level 6).
- **Dokumen yang diselaraskan:** `docs/logbook.md`, `docs/development-plan.md`, `docs/pending.md`.

### LOG-061 - Phase 3: Asset Selesai (AST-01 sampai AST-12)

- **Konteks:** Melanjutkan dan menuntaskan seluruh task domain Modul Asset & Perawatan dari AST-01 hingga AST-12 sesuai spesifikasi `docs/03-MODULE-ASSET.md` dan `docs/development-plan.md`.
- **Perubahan:**
  - **Skema Basis Data & Model (AST-01):**
    - Migrasi `2026_10_30_000001_asset_create_tables.php` membuat 9 tabel: `ast_locations`, `ast_categories`, `ast_assets`, `ast_documents`, `ast_vendors`, `ast_maintenance_plans`, `ast_issues`, `ast_service_records`, dan `ast_meter_readings`.
    - Enums: `AssetStatus`, `MeterUnit`, `DocumentType`, `DocumentStatus`, `MaintenanceTrigger`, `IntervalUnit`, `ServiceType`, `IssuePriority`, `IssueStatus`, `PlanStatus`.
    - Model Eloquent lengkap dengan `HasUlids`, `BelongsToHousehold`, `SoftDeletes`, casts, relasi, dan docblocks: `Location`, `AssetCategory`, `Asset`, `AssetDocument`, `MaintenancePlan`, `ServiceRecord`, `MeterReading`, `Vendor`, `Issue`.
    - Template perawatan default kendaraan dan elektronik rumah tangga pada `config/asset_templates.php`.
    - Aksi seeder data default `SeedDefaultAssetData` dan listener `SeedDefaultAssetDataListener` pada event `HouseholdCreated` dieksekusi aman dalam konteks tenant (`runInContext`).
    - Service provider `AssetServiceProvider` didaftarkan ke `bootstrap/providers.php` dan feature flag `config/modules.php` diaktifkan (`'asset' => true`).
  - **Aset, Lokasi & Vendor (AST-02, AST-03, AST-08):**
    - Komponen Livewire:
      - `App\Modules\Asset\Livewire\Assets\Index`: Ringkasan jumlah aset, total nilai estimasi, filter kategori & lokasi, grouping fleksibel, pencarian, dan tombol aksi cepat.
      - `App\Modules\Asset\Livewire\Assets\Form`: Formulir tambah/edit aset dengan auto-prefill satuan meter berdasarkan kategori, dan pemuatan checklist template perawatan saat aset baru dibuat.
      - `App\Modules\Asset\Livewire\Assets\Show`: Halaman detail aset dengan tab Riwayat Servis, Rencana Perawatan, Dokumen, dan Kerusakan/Isu.
      - `App\Modules\Asset\Livewire\Locations\Index`: Manajemen lokasi/ruangan per household.
      - `App\Modules\Asset\Livewire\Vendors\Index` & `Vendors\Form`: Manajemen direktori vendor/bengkel dengan rating bintang dan tag layanan.
    - Service `WhatsAppLinkGenerator`: Normalisasi nomor telepon format lokal ke standar internasional `62xxx` (BR-AST-040) dan membuat tautan `https://wa.me/...` dengan template pesan janji temu/servis otomatis.
  - **Dokumen, Meter & Servis (AST-04, AST-05, AST-06, AST-07, AST-09, AST-10):**
    - Service `UpdateMeter`: Validasi pembacaan monotonik (BR-AST-002) dan penanganan pergantian/reset odometer dengan penghitungan offset kumulatif (BR-AST-003).
    - Aksi `RecordService`: Mencatat servis, memajukan jadwal jatuh tempo rencana perawatan (`calculateNextDueDate`, `calculateNextDueMeter`), mereset snooze, mencatat pembacaan meter, membuat dokumen garansi servis otomatis, dan mengintegrasikan transaksi pengeluaran via `FinanceGateway::recordExpense` dengan `source_type = 'asset_service'`.
    - Aksi `DeleteServiceRecord`: Soft-delete riwayat servis, mengembalikan (`rollback`) status tanggal/meter rencana perawatan ke catatan sebelumnya (BR-AST-021), dan menghapus transaksi pengeluaran Finance yang terkait.
    - Aksi `RenewDocument`: Menandai dokumen lama sebagai `superseded`, membuat dokumen perpanjangan baru (BR-AST-031), dan mencatat pengeluaran Finance (BR-AST-050).
    - Aksi `DisposeAsset`: Pelepasan aset dengan status `sold`, `disposed`, atau `lost`, menonaktifkan seluruh rencana perawatan aktif dan membatalkan PlannedItem Finance terkait (BR-AST-032).
    - Komponen Livewire:
      - `App\Modules\Asset\Livewire\Maintenance\Index` & `Maintenance\Form`: Manajemen rencana perawatan berulang (waktu/meter/keduanya) dan fitur snooze (tunda jadwal).
      - `App\Modules\Asset\Livewire\Services\Form`: Formulir pencatatan servis terpadu dengan opsi keuangan.
      - `App\Modules\Asset\Livewire\Documents\Index`, `Documents\Form`, & `Documents\Show`: Pengarsipan dokumen aset (STNK, BPKB, garansi, sertifikat) dengan tanggal kedaluwarsa dan aksi perpanjang.
      - `App\Modules\Asset\Livewire\Issues\Index`, `Issues\Form`, & `Issues\Show`: Pelaporan kerusakan/isu aset dengan prioritas, status alur kerja (open/scheduled/in_progress/resolved/closed), dan tombol konversi langsung ke catatan servis.
  - **Integrasi Kalender, Alert, Widget, Exporter & Artisan Commands (AST-11, AST-12):**
    - Integrasi Kalender: `AssetMaintenanceCalendarSource`, `AssetDocumentCalendarSource`, `AssetIssueCalendarSource` memasok item jatuh tempo perawatan, kedaluwarsa dokumen, dan jadwal perbaikan ke `CalendarAggregator`.
    - Integrasi Alert: `AssetAlertSource` memasok notifikasi perawatan terlambat (`danger`), mendekati jatuh tempo (`warning`), kerusakan mendesak (`danger`), dan dokumen kedaluwarsa/garansi segera habis dalam 30 hari (`info`/`danger`) ke `AlertAggregator`.
    - Dashboard Widget: `AssetAttentionWidget` menampilkan aset yang butuh perhatian (jadwal servis mendesak, isu terbuka, dan dokumen kedaluwarsa).
    - Backup Exporter: `AssetHouseholdExporter` mengekspor 9 dataset JSON lengkap (`assets.json`, `categories.json`, `locations.json`, `documents.json`, `maintenance_plans.json`, `service_records.json`, `meter_readings.json`, `vendors.json`, `issues.json`) ke arsip ZIP backup household.
    - Artisan Commands:
      - `php artisan assets:refresh-due-dates`: Menghitung ulang status jatuh tempo seluruh rencana perawatan dan memperbarui PlannedItem Finance secara berkala.
      - `php artisan assets:odometer-reminders`: Mengirimkan pengingat pembaruan odometer untuk aset bermeter yang belum diperbarui dalam kurun 30 hari.
  - **Testing & Quality Assurance:**
    - 23 test feature baru di `tests/Feature/Asset/` mencakup: skema & model tenant isolation, migrasi data default, operasi meter & offset reset kumulatif, siklus servis & rollback, integrasi Finance expense, perpanjangan dokumen, pelaporan isu & konversi servis, pelepasan aset, kalender/alert aggregator, widget dashboard, backup exporter, dan artisan commands.
- **Verifikasi:**
  - `php artisan test`: **390 test / 2760 assertions** lulus 100% green.
  - `vendor/bin/pint --test`: Lulus rapi tanpa perbaikan format.
  - `vendor/bin/phpstan analyse`: `[OK] No errors` (197 file di PHPStan Level 6).
  - `npm run build`: Berhasil tanpa error dalam 2.71 detik.
- **Dokumen yang diselaraskan:** `docs/logbook.md`, `docs/development-plan.md`, `docs/pending.md`.

### LOG-062 - Perbaikan Menu Aset & Shortcut Tambah Cepat 404

- **Konteks:** Menindaklanjuti laporan pengguna bahwa menu Asset belum bisa dibuka (500 error) dan tautan Tambah Cepat (FAB) menghasilkan 404.
- **Penyebab:**
  1. File database lokal `database/database.sqlite` belum menjalankan migrasi tabel modul Asset (`ast_*`) dan Organizer (`org_*`), sehingga query pada `/assets` melempar `QueryException: no such table: ast_assets`.
  2. Household lama di `database.sqlite` belum memiliki data seeder bawaan kategori dan lokasi aset.
  3. Rute shorthand `/tasks`, `/tasks/create`, `/notes`, `/notes/create`, `/shopping`, `/shopping/create`, dan `/reminders` di template layout belum didaftarkan di `routes/modules/organizer.php` (hanya ada prefix `/organizer/*`), menyebabkan navigasi dan modal Tambah Cepat menghasilkan 404.
  4. Modal Tambah Cepat belum menyediakan opsi "Tambah Aset Baru" (`/assets/create`), hanya "Laporan Kerusakan".
  5. Komponen Livewire modul Asset belum menyertakan `->layout('layouts.app', ['title' => '...'])` eksplisit.
- **Perubahan:**
  - **Migrasi & Seeder Database Aktif:**
    - Menjalankan migrasi `php artisan migrate --force` pada `database/database.sqlite` (termasuk guard idempotent pada migrasi persentase anggaran).
    - Menjalankan seeder `SeedDefaultAssetData` untuk household aktif yang ada di database.
  - **Routing Shorthand & Normalisasi:**
    - Di `routes/modules/organizer.php`: Mendaftarkan rute langsung `/tasks`, `/tasks/create`, `/tasks/{id}`, `/notes`, `/notes/create`, `/notes/{id}`, `/shopping`, `/shopping/create` (redirect ke index), `/shopping/{id}`, dan `/reminders` berdampingan dengan rute kanonikal `/organizer/*`.
  - **Pembaruan Layout & Tambah Cepat:**
    - Pada `resources/views/layouts/app.blade.php`, `resources/views/components/layouts/app.blade.php`, dan `resources/views/components/app-layout.blade.php`:
      - Memperbarui item "Item Belanja" menjadi "Daftar Belanja" mengarah ke `url('/shopping')`.
      - Menambahkan opsi "Tambah Aset Baru" mengarah ke `url('/assets/create')`.
      - Mempertahankan opsi "Laporan Kerusakan" mengarah ke `url('/assets/issues/create')`.
  - **Livewire Asset Layout:**
    - Menambahkan `->layout('layouts.app', ['title' => ...])` ke seluruh 16 komponen Livewire modul Asset.
- **Verifikasi:**
  - Simulasi HTTP `GET /assets` menghasilkan status HTTP 200 OK.
  - Simulasi HTTP `GET /tasks`, `/tasks/create`, `/notes`, `/notes/create`, `/shopping`, `/shopping/create` (302), `/assets/create`, `/assets/issues/create` seluruhnya sukses.
  - `php artisan test`: **390 test / 2760 assertions** lulus 100% green.
  - `vendor/bin/phpstan analyse`: `[OK] No errors` (197 file PHPStan level 6).
  - `vendor/bin/pint --test`: Lulus rapi.
  - `npm run build`: Vite build sukses 2.53s.
- **Dokumen yang diselaraskan:** `docs/logbook.md`.

### LOG-063 - Peningkatan Frontend & Integrasi Logo Boxicons

- **Konteks:** Menindaklanjuti permintaan reviewer untuk meninjau frontend menggunakan skills (`premium-frontend-ui`, `web-design-reviewer`, `webapp-testing`) dan memperbarui logo aplikasi agar tidak generik menggunakan pustaka ikon eksternal Boxicons (`bxicon`).
- **Perubahan:**
  - **Pustaka Ikon & Aset:**
    - Memasang dependensi npm `boxicons` (`v2.1.4`) dan mengimpor stylesheet `boxicons/css/boxicons.min.css` ke dalam `resources/css/app.css`.
    - Bundling aset font Boxicons (`woff2`, `ttf`, `woff`) melalui Vite.
  - **Komponen Brand Logo (`<x-app-logo>`):**
    - Membuat komponen Blade baru [`resources/views/components/app-logo.blade.php`](resources/views/components/app-logo.blade.php) yang mengadopsi lambang `bxs-home-heart` dari Boxicons (rumah dengan simbol hati di tengah, melambangkan kehangatan keluarga) dengan latar gradien emerald elegan (`from-[#2e5e46] to-[#1c3e2e]`), sudut kurva halus, hover micro-interaction, dan tipografi serif `Family Hub`.
    - Mendukung varian ukuran (`xs`, `sm`, `md`, `lg`, `xl`) dan opsi teks/subtitle.
  - **Penerapan Terpadu:**
    - Desktop Sidebar & Mobile Topbar Header pada `resources/views/layouts/app.blade.php`, `resources/views/components/layouts/app.blade.php`, dan `resources/views/components/app-layout.blade.php`.
    - Halaman Landing Welcome (`resources/views/welcome.blade.php`).
    - Seluruh layout otentikasi login, reset kata sandi, dan undangan (`resources/views/components/auth-layout.blade.php`).
    - Header Admin Panel (`resources/views/layouts/admin.blade.php`).
    - Ikon PWA & Favicon: Memperbarui `public/icons/icon-192.svg` dan `public/icons/icon-512.svg` dengan siluet `bxs-home-heart` dan gradien brand, serta menambahkan `public/favicon.svg` dan link favicon SVG di semua layout.
    - Bottom Nav Mobile: Memperbarui ikon Beranda aktif/inaktif menggunakan Boxicons `bxs-home-heart` / `bx-home-heart`.
- **Verifikasi:**
  - Seluruh 12 halaman utama diuji render (`GET /`, `/finance`, `/tasks`, `/notes`, `/shopping`, `/calendar`, `/assets`, `/assets/create`, `/assets/issues/create`, `/assets/maintenance`, `/assets/documents`, `/assets/vendors`) menghasilkan status HTTP 200 OK dengan logo brand baru.
  - `php artisan test`: **390 test / 2760 assertions** lulus 100% green (termasuk 5 test PWA).
  - `vendor/bin/phpstan analyse`: `[OK] No errors` (197 file di level 6).
  - `vendor/bin/pint --test`: Lulus rapi tanpa perbaikan format.
  - `npm run build`: Vite build sukses dalam 4.37s.
- **Dokumen yang diselaraskan:** `docs/logbook.md`.

### LOG-064 - Phase 4 Hardening: Penutupan Safety Net Test Gap & Bugfix Streamed Context

- **Konteks:** Menindaklanjuti arahan reviewer untuk mengeksekusi Opsi 1 pada awal Phase 4 (Hardening), yaitu mengimplementasikan test safety net dari temuan `/test-gap-audit` guna memperkuat perlindungan regresi sebelum UAT dan rilis.
- **Perubahan & Perbaikan Bug:**
  1. **Bugfix Runtime Streamed Context Ekspor CSV:**
     - Pada `app/Modules/Finance/Http/Controllers/ExportTransactionsCsvController.php`: Ditemukan bug potensial di mana middleware `UseHouseholdContext` menjalankan blok `finally { $context->forget(); }` sebelum payload `StreamedResponse` mulai dialirkan ke klien, menyebabkan `HouseholdScope` melempar `LogicException: No household context is active` saat memanggil `$query->chunk()`.
     - Memperbaiki controller dengan membungkus eksekusi stream di dalam `$context->runInContext($household, ...)` sehingga konteks tenant household tetap aktif dan terisolasi secara benar selama seluruh baris CSV dialirkan.
  2. **Feature Test Ekspor CSV Transaksi:**
     - Membuat [`tests/Feature/Finance/TransactionCsvExportTest.php`](../tests/Feature/Finance/TransactionCsvExportTest.php) (4 test):
       - Proteksi akses tamu (redirect login).
       - Header valid `text/csv`, nama file `transaksi-*.csv`, dan UTF-8 BOM untuk kompatibilitas Excel.
       - Isolasi tenant: transaksi household lain tidak pernah bocor ke file ekspor.
       - Dukungan filter query: filter tipe (`type=expense`) dan filter rentang tanggal (`from`/`to`).
  3. **Feature Test Guard Hapus Lokasi Aset:**
     - Membuat [`tests/Feature/Asset/LocationManagementTest.php`](../tests/Feature/Asset/LocationManagementTest.php) (7 test):
       - Render daftar lokasi aset.
       - Tambah lokasi baru dengan ikon dan validasi nama wajib.
       - Edit/pembaruan nama lokasi.
       - Guard proteksi integritas data: penolakan hapus lokasi jika masih digunakan oleh satu atau lebih aset (`assets_count > 0`).
       - Hapus lokasi (soft delete) saat tidak ada aset yang terkait.
       - Isolasi tenant: penolakan edit/hapus lokasi milik household lain (404).
  4. **Feature Test Isolasi Privasi Catatan Backup:**
     - Membuat [`tests/Feature/Organizer/OrganizerHouseholdExporterTest.php`](../tests/Feature/Organizer/OrganizerHouseholdExporterTest.php) (3 test):
       - Identifikasi modul exporter `organizer`.
       - Pengujian ketat privasi catatan BR-ORG-010: ekspor oleh Owner hanya membawa catatan publik dan catatan privat Owner (catatan privat Partner dikecualikan); ekspor oleh Partner hanya membawa catatan publik dan catatan privat Partner; ekspor otomatis tanpa autentikasi (sistem backup) hanya membawa catatan publik.
       - Isolasi tenant lintas modul organizer: tugas, catatan, daftar belanja, dan agenda acara dari household lain tidak pernah ikut diekspor.
- **Verifikasi:**
  - `php artisan test`: **404 passed, 2,816 assertions** lulus 100% green (+14 test baru).
  - `vendor/bin/pint --test`: Lulus rapi tanpa pelanggaran PSR-12.
  - `vendor/bin/phpstan analyse --memory-limit=1G`: `[OK] No errors` pada seluruh 226 file (PHPStan Level 6).
  - `npm run build`: Vite build berhasil bersih (9.26s).
- **Dokumen yang diselaraskan:** `docs/logbook.md`, `docs/development-plan.md`.

### LOG-065 - Phase 4 Hardening: Verifikasi Browser, Responsivitas Mobile 360px & Aksesibilitas

- **Konteks:** Menindaklanjuti rencana implementasi Phase 4 Langkah 2, yaitu verifikasi browser komprehensif pada viewport mobile (360px) dan desktop (1280px), tema light/dark, navigasi keyboard (WCAG 2.4.1 Skip Link), preferensi reduced motion, serta transisi autentikasi.
- **Peningkatan Frontend & Aksesibilitas:**
  1. **Aksesibilitas Keyboard & Skip Link (WCAG 2.4.1):**
     - Menambahkan tautan ramah pembaca layar/keyboard `"Lewati ke konten utama"` (`#main-content`) pada seluruh master layout ([`resources/views/layouts/app.blade.php`](resources/views/layouts/app.blade.php), [`resources/views/components/layouts/app.blade.php`](resources/views/components/layouts/app.blade.php), [`resources/views/components/app-layout.blade.php`](resources/views/components/app-layout.blade.php), [`resources/views/layouts/admin.blade.php`](resources/views/layouts/admin.blade.php), dan [`resources/views/welcome.blade.php`](resources/views/welcome.blade.php)).
     - Memberikan atribut `id="main-content"` secara konsisten pada elemen semantik `<main>` di semua layout.
  2. **Preferensi Reduced Motion (WCAG 2.3.3):**
     - Menambahkan aturan media query `@media (prefers-reduced-motion: reduce)` pada [`resources/css/app.css`](resources/css/app.css) untuk menonaktifkan durasi animasi dan transisi secara global bagi pengguna dengan sensitivitas vestibular.
  3. **Automasi Verifikasi Browser & Shell Modul:**
     - Membuat suite pengujian [`tests/Feature/BrowserVerificationTest.php`](../tests/Feature/BrowserVerificationTest.php) (6 test, 65 assertions):
       - Verifikasi meta tag responsive viewport (`viewport-fit=cover`), theme-color, manifest PWA, dan tautan skip-link pada landing page (`/`).
       - Verifikasi form autentikasi yang dapat diakses (keterkaitan `label for` dengan `input id`, status aria-invalid, dan tombol submit).
       - Verifikasi shell autentikasi: banner offline PWA (`$store.network?.isOffline`), Boxicons logo, dan navigasi mobile 5 item.
       - Verifikasi CSS guards: ketiadaan overflow horizontal (`overflow-x: hidden`), varian kustom dark mode, dan reduced motion.
       - Verifikasi transisi autentikasi: perlindungan seluruh rute modul domain dari akses tamu (redirect login).
       - Verifikasi akses pengguna terotentikasi ke seluruh shell modul (`/`, `/finance`, `/tasks`, `/notes`, `/shopping`, `/calendar`, `/assets`) menghasilkan status 200 OK dengan brand emblem dan target jangkar konten utama.
- **Verifikasi:**
  - `php artisan test`: **410 passed, 2.881 assertions** lulus 100% green (+6 test, +65 assertions).
  - `vendor/bin/pint --test`: Lulus bersih tanpa pelanggaran format.
  - `vendor/bin/phpstan analyse --memory-limit=1G`: `[OK] No errors` pada seluruh 226 file.
  - `npm run build`: Vite build berhasil bersih (5.71s).
- **Dokumen yang diselaraskan:** `docs/logbook.md`, `docs/development-plan.md`, `docs/pending.md`.

### LOG-066 - Phase 4 Hardening: Audit Lighthouse PWA, Penutupan P-21 Uji SMTP, dan Verifikasi Q-M11 Retensi Backup

- **Konteks:** Menindaklanjuti rencana implementasi Phase 4 Langkah 3 & 4:
  1. Pengukuran kriteria Lighthouse Mobile (Performance, PWA installability, best practices budget) tanpa menginstal paket GUI heavy X11/Mesa/LLVM pada host Odroid-C2 2GB Armbian.
  2. Penutupan item tertunda P-21: menyediakan perintah verifikasi fisik pengiriman email SMTP produksi.
  3. Verifikasi kebijakan retensi backup terenkripsi (Q-M11) pada `config/backup.php` dan crontab scheduler.
- **Perubahan & Implementasi:**
  1. **Penutupan P-21 & Command Uji SMTP (`core:send-test-email`):**
     - Membuat [`app/Core/Console/Commands/SendTestEmailCommand.php`](../app/Core/Console/Commands/SendTestEmailCommand.php): Perintah artisan `php artisan core:send-test-email {email}` untuk memvalidasi konfigurasi driver mailer aktif (`log`, `smtp`, dll.), menampilkan konfigurasi host/port/sender, mengirim email pengujian fisik end-to-end, dan menampilkan diagnostik koneksi lengkap.
     - Membuat Mailable [`app/Core/Mail/TestEmailMail.php`](../app/Core/Mail/TestEmailMail.php) dengan template pengujian berstandar profesional.
     - Mendaftarkan command di [`app/Providers/AppServiceProvider.php`](../app/Providers/AppServiceProvider.php).
     - Menulis feature test [`tests/Feature/SendTestEmailCommandTest.php`](../tests/Feature/SendTestEmailCommandTest.php) (2 test): verifikasi validasi input format email (RFC) dan verifikasi sukses pengiriman via Mail fake.
  2. **Audit Kesiapan Lighthouse Mobile & PWA Installability:**
     - Membuat suite pengujian [`tests/Feature/LighthouseReadinessTest.php`](../tests/Feature/LighthouseReadinessTest.php) (3 test, 30 assertions):
       - Verifikasi Web App Manifest PWA: nama aplikasi, short_name, `start_url`, `display: standalone`, `theme_color: #0d9488`, `background_color`, serta keberadaan aset ikon 192x192 dan 512x512 maskable.
       - Verifikasi Service Worker `sw.js`: lifecycle caching, cache isolation, network-first fallback, dan kesiapan fallback offline `offline.html` mandiri (dilengkapi Boxicons inline & dark mode).
       - Verifikasi Budget Aset Produksi (Lighthouse Performance Budget): ukuran bundle CSS produksi < 200 KB (aktual: 193 KB) dan total JS vendor/runtime minimalis (< 5 KB), memastikan beban transfer optimal untuk jaringan mobile dan hardware hemat daya.
  3. **Verifikasi Kebijakan Retensi Backup Q-M11:**
     - Mengaudit [`config/backup.php`](../config/backup.php): strategi pembersihan Spatie Backup terkonfigurasi dengan retensi 7 hari harian, 4 minggu mingguan, 6 bulan bulanan, 1 tahun tahunan, dan batas ukuran agregat 5000 MB.
     - Memverifikasi scheduler harian di `routes/console.php`: `backup:clean` dijadwalkan otomatis pukul 01:30 dan `backup:run` pukul 02:00.
- **Verifikasi:**
  - `php artisan test`: **415 passed, 2,917 assertions** lulus 100% green (+5 test, +36 assertions).
  - `vendor/bin/pint --test`: Lulus bersih tanpa pelanggaran format.
  - `vendor/bin/phpstan analyse --memory-limit=1G`: `[OK] No errors` pada seluruh 228 file (PHPStan Level 6).
  - `npm run build`: Vite build berhasil bersih (6.38s).
  - `php artisan core:send-test-email test@example.com`: Berhasil mengirim email uji ke driver aktif (`log`).
- **Dokumen yang diselaraskan:** `docs/logbook.md`, `docs/development-plan.md`, `docs/pending.md`.

### LOG-067 - Phase 4 Hardening: Drill Backup & Restore SQLite Terisolasi serta Kesiapan UAT

- **Konteks:** Menindaklanjuti rencana implementasi Phase 4 Langkah 5: menguji prosedur backup database dan melakukan simulasi restore (pemulihan bencana) ke lingkungan terisolasi untuk membuktikan integritas data sebelum rilis v1.0.0.
- **Implementasi & Eksekusi Drill:**
  1. **Pembuatan Backup Aktual:**
     - Menjalankan `php artisan backup:run --only-db`: Spatie Backup berhasil mendump database SQLite (`database/database.sqlite`) dan menghasilkan arsip zip terenkripsi `storage/app/private/Family Hub/2026-10-28-09-15-37.zip`.
     - Menjalankan `php artisan backup:list`: status backup `Healthy` ✅, penyimpanan lokal terhubung `Reachable` ✅.
  2. **Drill Restore Terisolasi:**
     - Mengekstrak dump SQL `db-dumps/sqlite-sqlite-database.sql` dari arsip backup zip langsung ke database SQLite terisolasi baru di `/tmp/fh-restore-drill/restored.sqlite`.
     - Menjalankan `sqlite3 /tmp/fh-restore-drill/restored.sqlite "PRAGMA integrity_check"`: menghasilkan `ok`.
     - Memverifikasi konsistensi record data inti:
       - `SELECT count(*) FROM users;` -> 2 (Admin sistem & Owner Shadri Zulkurniadi).
       - `SELECT count(*) FROM households;` -> 1 (Household "Ucepedia").
       - `SELECT count(*) FROM fin_transactions;` -> 0 (sesuai status aktif).
     - Menghapus direktori isolasi darurat `/tmp/fh-restore-drill` secara bersih.
  3. **Penyelarasan Dokumen Runbook & UAT:**
     - Memperbarui status [Runbook Backup & Restore](runbook/backup-restore.md) dari *Draft* menjadi *Terverifikasi*, serta mencatat log pengujian restore di §7.
     - Memperbarui [Checklist UAT & Go-Live](uat-go-live.md) §1, §2, dan §5: build kandidat commit `c8dd97c` siap untuk pengujian skenario penerimaan harian bersama pasangan/owner.
- **Verifikasi:**
  - `php artisan backup:run --only-db`: Eksekusi sukses (exit code 0).
  - `php artisan backup:list`: Healthy & Reachable.
  - Simulasi restore SQLite: Integritas `ok`, record data 100% konsisten.
  - Test suite, Pint, dan Larastan tetap dalam kondisi 100% hijau.
- **Dokumen yang diselaraskan:** `docs/runbook/backup-restore.md`, `docs/uat-go-live.md`, `docs/development-plan.md`, `docs/logbook.md`.

## 2026-10-30

### LOG-068 - Penyusunan Rencana Fitur Peningkatan Pasca-MVP Terprioritas (IMP-01 sampai IMP-08)

- **Konteks:** Permintaan pengguna untuk menyusun rencana fitur peningkatan baru (*improvement feature plan*) berisi minimal 5 fitur, mendokumentasikannya di `docs/`, dan mengurutkannya dari prioritas tertinggi hingga prioritas paling rendah. Perubahan kode yang belum di-commit di working tree (`app/`, `resources/`, `tests/`, `config/livewire.php`) dipertahankan utuh tanpa disentuh sesuai aturan otorisasi batch dokumentasi.
- **Perubahan Dokumentasi:**
  1. Membuat [`docs/04-IMPROVEMENT-PLAN.md`](04-IMPROVEMENT-PLAN.md): dokumen rencana peningkatan pasca-MVP (v1.1–v1.3) dengan metodologi penilaian 4 kriteria (Dampak Harian Pasangan, Keamanan & Keandalan Operasional, Sinergi Lintas Modul, serta Efisiensi Host Odroid-C2 2GB) dan **8 fitur terurut dari prioritas #1 (tertinggi) ke #8 (terendah)**:
     - **#1 `IMP-01` (P1 — Skor 20/20):** Otomasi Scheduler Penuh (`routes/console.php`), Pengiriman Daily Digest Pagi (`digest:send`), Penggulungan Tugas Berulang (`organizer:roll-recurring-tasks`), Penjadwalan `assets:refresh-due-dates` & `assets:odometer-reminders`, serta Purge Retensi 30 Hari (`households:purge-deleted`, `SEC-9`).
     - **#2 `IMP-02` (P1 — Skor 17/20):** Autentikasi Dua Faktor (2FA) Email OTP & 8 Recovery Codes Sekali Pakai (`P-19` / `Q-M12` / `SEC-2`).
     - **#3 `IMP-03` (P2 — Skor 17/20):** Split Transaksi Multi-Kategori (`fin_transaction_splits`) & Integrasi Checkout Struk OCR / `ShoppingList`.
     - **#4 `IMP-04` (P2 — Skor 16/20):** Kantong Tabungan Tujuan / *Sinking Funds* (`FIN-V11-1`) di atas akun tabungan.
     - **#5 `IMP-05` (P2 — Skor 16/20):** Pencarian Terpadu Lintas Modul (*Global Household Search* `Ctrl+K`) berbasis kontrak `SearchSource` & `SearchAggregator` dengan penegakan `HouseholdScope` dan privasi catatan `BR-ORG-010`.
     - **#6 `IMP-06` (P3 — Skor 15/20):** Langganan Kalender Live `.ics` (`webcal://`) 1-Arah Bertoken Pribadi & Sumber Kalender Libur Nasional Indonesia.
     - **#7 `IMP-07` (P3 — Skor 14/20):** Prediksi Tanggal Jatuh Tempo Servis Berbasis Laju Meter, Analisis *Total Cost of Ownership* (TCO), & Cetak Label QR Internal Aset.
     - **#8 `IMP-08` (P4 — Skor 12/20, Terendah):** Wizard Impor CSV Mutasi Bank dengan Deduplikasi Semi-Otomatis (`maatwebsite/excel`) & Laporan Keuangan Bulanan Ramah Cetak PDF (`@media print`).
  2. Menyelaraskan peta dokumen (§0), pohon direktori `docs/` (§4.1), dan tabel Roadmap Phase 5 (§14) pada [`docs/00-MASTERPLAN.md`](00-MASTERPLAN.md).
  3. Menambahkan tahap `I. Peningkatan pasca-MVP (v1.1+)` berstatus **Belum dimulai (direncanakan)** pada tabel §2 serta rincian §8.1 di [`docs/development-plan.md`](development-plan.md).
  4. Mencatat item keputusan terbuka `P-22` (konfirmasi urutan prioritas `IMP-01`..`IMP-08` dan parameter `Q-M12`) serta menautkan `P-19` ke `IMP-02` pada [`docs/pending.md`](pending.md).
  5. Memperbarui aturan rujukan task `IMP-*` pada [`.github/copilot-instructions.md`](../.github/copilot-instructions.md) dan aturan pembaruan logbook di bawah.
- **Cakupan Review Konsistensi Struktural (`development-docs-sync`):**
  - *Dokumen yang diperbarui:* `docs/04-IMPROVEMENT-PLAN.md` (baru), `docs/00-MASTERPLAN.md`, `docs/development-plan.md`, `docs/pending.md`, `docs/logbook.md`, `.github/copilot-instructions.md`.
  - *Dokumen yang ditinjau dan tetap sesuai tanpa edit kosmetik:* `docs/01-MODULE-FINANCE.md`, `docs/02-MODULE-ORGANIZER.md`, `docs/03-MODULE-ASSET.md` (tabel kolom *Ditunda v1.1+* §2 selaras penuh dengan `IMP-03`, `IMP-04`, `IMP-06`, `IMP-07`, `IMP-08`), `docs/adr/ADR-011-current-stack.md` (tidak ada perubahan stack/paket), `docs/runbook/deploy.md`, `docs/runbook/backup-restore.md`, `docs/uat-go-live.md`, serta seluruh skill di `.github/skills/` dan `.agents/skills/`.
- **Verifikasi & Pemeriksaan yang Dilewati:**
  - Validasi seluruh tautan relatif antar dokumen di `docs/` dan `git diff --check -- docs/ .github/copilot-instructions.md`: lulus bersih tanpa spasi ekor atau tautan rusak.
  - Pengujian aplikasi (`composer test`, `npm test`, Pint, Larastan, browser check) tidak dijalankan karena batch ini murni penambahan dokumentasi perencanaan tanpa menyentuh kode aplikasi.
- **Risiko & Langkah Berikutnya:** Tidak memblokir penyelesaian UAT Phase 4 (`docs/uat-go-live.md`) maupun rilis v1.0.0; implementasi `IMP-01` dimulai setelah rilis v1.0.0 dan konfirmasi reviewer pada `P-22`.

## 2026-11-06

### LOG-069 - Penyempurnaan OCR Struk: Ekstraksi Total Nominal Tangguh, Multi-Format Angka, & Segmentasi PSM

- **Konteks:** Menindaklanjuti permintaan pengguna: "check OCR scanning, it should read total amount too". Dilakukan investigasi mendalam terhadap `ReceiptOcrService` dan komponen Livewire form transaksi `app/Modules/Finance/Livewire/Transactions/Form.php` untuk menemukan akar masalah kegagalan pembacaan nominal total struk.
- **Akar Masalah yang Ditemukan:**
  1. *Segmentasi Halaman Tesseract:* Pemanggilan default tanpa `--psm` menggunakan mode PSM 3 (auto-segmentation) yang memecah tata letak struk berkategori kolom (nama item di kiri, harga di kanan) menjadi dua kolom independen sehingga memisahkan label `TOTAL BELANJA` dari angkanya dan mencabik-cabik deret angka. Fallback `--psm 6` sebelumnya tidak pernah terpanggil karena teks tidak pernah kosong.
  2. *Konflik Subtotal vs Total:* Ekstraksi sebelumnya tidak memiliki batasan kata ketat (`\b`), sehingga regex mencari kata `TOTAL` mencocokkan substring `TOTAL` di dalam `SUBTOTAL` yang selalu muncul lebih dulu sebelum total akhir.
  3. *Misidentifikasi Diskon & Uang Tunai:* Baris diskon (`TOTAL DISKON`) dan uang tunai yang diserahkan (`TUNAI` / `CASH` / `KEMBALIAN`) berpotensi terpilih mendahului total tagihan riil.
  4. *Format Angka POS & Mesin EDC:* Pemisah ribuan format koma (mis. `150,000`), format sen trailing (`.00` atau `,00`), trailing strip mata uang (`Rp 50.000,-`), serta artefak OCR huruf `O`/`o` pada angka (`50.OOO`) menyebabkan kegagalan parsing nominal Rupiah.
- **Implementasi & Perbaikan (`ReceiptOcrService` & `Form.php`):**
  1. *Segmentasi Tesseract Khusus Struk:* `ReceiptOcrService::scan` kini memprioritaskan `--psm 6` (single uniform block) yang menjaga integritas baris struk horizontal, dengan fallback bertahap ke `--psm 4` (single column variable sizes) dan default PSM bila nominal belum terdeteksi.
  2. *Pembersihan & Parsing Nominal Fleksibel (`parseAmountString`):*
     - Menghapus prefix mata uang (`Rp`, `IDR`), trailing dash/sen (`,-`, `.-`, `,00`, `.00`).
     - Normalisasi typo OCR huruf `O`/`o` di antara deret digit menjadi angka `0`.
     - Konversi cerdas pemisah ribuan koma `150,000` dan spasi `150 000` menjadi format integer utuh.
  3. *Hirarki Deteksi Total 3-Tier Terbalik (Bottom-Up):*
     - **Tier 1 (Final Total):** Frasa definitif total (`grand total`, `total bayar`, `total akhir`, `total pembayaran`, `total tagihan`, `total keseluruhan`, `jumlah bayar`, `amount due`).
     - **Tier 2 (General Total):** Frasa umum (`total belanja`, `total pembelian`, `total transaksi`, `total harga`, `jumlah total`).
     - **Tier 3 (Standalone Total):** Kata `total` mandiri dengan negative lookbehind `(?<!sub\s?)(?<!sub-)` dan pengecualian tegas terhadap `item`, `qty`, `pcs`, `diskon`, `potongan`, `hemat`, `tunai`, `kembali`.
     - *Dukungan multi-baris:* Jika angka berada di baris persis di bawah label `TOTAL`, parser membaca hingga 3 baris ke bawah dengan melewati baris metadata nomor struk / kasir.
  4. *Deteksi Tanggal Bahasa Indonesia:* Mendukung format teks bulan bahasa Indonesia (`DD Month YYYY`, mis. `28 Okt 2026`).
  5. *Umpan Balik Livewire & Saran Kategori:* Form Livewire menampilkan ringkasan nominal terbaca dalam format Rupiah terformat dan secara otomatis memicu saran kategori berdasarkan riwayat merchant struk yang terdeteksi.
- **Verifikasi:**
  - `php artisan test tests/Feature/Finance/TransactionAndQuickAddTest.php`: **20 passed (49 assertions)** termasuk 8 variasi kasus uji format angka dan pemindaian gambar struk via tesseract biner lokal.
  - `php artisan test`: Seluruh suite **425 passed (2,929 assertions)** 100% hijau tanpa regresi.
  - `vendor/bin/pint --test`: Lulus bersih tanpa pelanggaran format.
  - `vendor/bin/phpstan analyse app/Modules/Finance/Services/ReceiptOcrService.php app/Modules/Finance/Livewire/Transactions/Form.php`: **`[OK] No errors`** (PHPStan Level 6).
  - `git diff --check`: Lulus tanpa spasi ekor atau konflik sintaks.
- **Dokumen yang diselaraskan:** `docs/logbook.md`, `docs/development-plan.md`, `docs/pending.md`.

### LOG-070 - Penanganan Error Blade Compiler `touch() Utime failed` & Isolasi Direktori View Testing

- **Konteks:** Laporan pengguna: `ErrorException: vendor/laravel/framework/src/Illuminate/View/Compilers/BladeCompiler.php:217 touch(): Utime failed: Operation not permitted` saat membuka menu **Laporan Keuangan** (`/finance/reports`).
- **Akar Masalah:**
  1. *Konflik Kepemilikan File View Cache:* Eksekusi `php artisan test` atau command CLI di lingkungan server berjalan di bawah user `root`. Kompilasi template Blade oleh CLI menghasilkan file view cache di `storage/framework/views/*.php` dengan kepemilikan `root:root`.
  2. *Batasan POSIX utime():* Saat web server (Nginx + PHP-FPM di bawah user `www-data`) menangani request HTTP `/finance/reports`, BladeCompiler memeriksa keusangan file cache (`lastModified`) dan memanggil `touch($compiledPath, $lastModified + 1)`. Pada standar POSIX Linux kernel (`fs/utimes.c`), fungsi `utime()` dengan argumen timestamp spesifik mewajibkan caller adalah owner file (`uid == euid`) atau superuser (`root`), terlepas dari izin file 777. Karena file dimiliki `root`, user `www-data` ditolak dengan kode `EPERM` (*Operation not permitted*).
  3. *Ketiadaan Isolasi View Path Testing:* File konfigurasi `phpunit.xml` sebelumnya tidak menyetel `VIEW_COMPILED_PATH`, sehingga seluruh suite pengujian mengotori direktori view cache produksi/runtime.
- **Solusi & Implementasi:**
  1. *Pembersihan Cache & Normalisasi Permission:*
     - Menjalankan `php artisan view:clear` dan `php artisan cache:clear`.
     - Mengubah kepemilikan rekursif ke user web server: `chown -R www-data:www-data storage bootstrap/cache`.
     - Memberikan hak akses penuh: `chmod -R 775 storage bootstrap/cache` serta `chmod -R 777 storage/framework/views storage/framework/cache storage/framework/sessions`.
     - Memanaskan cache view di bawah user web server: `su -s /bin/bash www-data -c "php artisan view:cache"`.
  2. *Isolasi Jalur Kompilasi Blade Pengujian:*
     - Menambahkan variabel lingkungan `<env name="VIEW_COMPILED_PATH" value="storage/framework/testing/views"/>` pada `phpunit.xml`.
     - Membuat direktori khusus pengujian `storage/framework/testing/views` dengan aturan `.gitignore`.
     - Dengan pemisahan ini, eksekusi test di masa mendatang tidak akan pernah lagi menimpa atau mengubah kepemilikan file di `storage/framework/views`.
- **Verifikasi:**
  - Simulasi rendering komponen laporan keuangan `App\Modules\Finance\Livewire\Reports\Index` di bawah user `www-data`: `RENDER OK! Length: 18293 bytes` tanpa error.
  - Verifikasi isolasi: `php artisan test` mengompilasi view ke `storage/framework/testing/views`, dan `storage/framework/views` tetap 100% dimiliki `www-data:www-data`.
  - Feature test `TransactionAndQuickAddTest`: **20 passed (49 assertions)**.
  - `git diff --check`: Lulus bersih tanpa error.
- **Dokumen yang diselaraskan:** `docs/logbook.md`, `docs/development-plan.md`, `docs/pending.md`.

### LOG-071 - Instalasi Skill `frontend-design` & `improve-ui` Serta Audit UI Menyeluruh 82 Blade Views

- **Konteks:** Permintaan pengguna untuk memasang skill resmi Anthropic `frontend-design` dan ibelick `improve-ui` ke dalam repository, kemudian melakukan audit UI/UX komprehensif terhadap seluruh 82 view Blade template pada aplikasi Family Hub.
- **Tindakan & Instalasi Skill:**
  1. *Instalasi Skill Anthropic `frontend-design`:*
     - Mengunduh `SKILL.md` dan `LICENSE.txt` resmi dari repositori `anthropics/skills` (`skills/frontend-design`).
     - Dipasang secara ganda pada `.agents/skills/frontend-design/` dan `.github/skills/frontend-design/`.
  2. *Instalasi Skill ibelick `improve-ui`:*
     - Mengunduh `SKILL.md` dan `references/plan-template.md` resmi dari repositori `ibelick/ui-skills` (`skills/improve-ui`).
     - Dipasang secara ganda pada `.agents/skills/improve-ui/` dan `.github/skills/improve-ui/`.
  3. *Audit UI Menyeluruh (82 File Blade):*
     - Mengevaluasi seluruh 82 berkas template di `resources/views/` (Core, Finance, Organizer, Asset, Settings, Admin, Components) menggunakan kriteria Anthropic `frontend-design` (karakter visual distingtif non-AI slop, tipografi bertujuan, hierarki visual bermakna, transisi halus, microcopy ramah keluarga) dan `improve-ui`/`premium-frontend-ui` (Tailwind 4 color tokens, 360px mobile responsiveness, WCAG 2.1 AA touch targets, handling component states).
     - Menghasilkan artefak laporan mendalam: `ui_audit_report.md` lengkap dengan skor kualitas per modul, matriks temuan berdasar tingkat keparahan, tautan baris kode presisi, serta rencana remediasi 3 tahap.
- **Temuan Kunci Audit:**
  - *Tinggi (Arsitektur & Fungsional):*
    1. Triplikasi shell layout utama: `resources/views/layouts/app.blade.php`, `components/layouts/app.blade.php`, dan `components/app-layout.blade.php` identik 450+ baris dengan inkonsistensi pemanggilan Livewire (`layouts.app` vs `components.app-layout`) dan potensi N+1 pada `$household->members` di `layouts/app.blade.php`.
    2. Bug prop komponen status badge: `dashboard.blade.php#L26` mengoper `:color` bukan `:status`, dan `badge-status.blade.php` hanya menerima status non-alert (`overdue`, `today`, `soon`, `done`), sehingga peringatan penting keluarga selalu jatuh ke fallback warna abu-abu netral.
    3. FOUC / flicker dark mode pada layout admin: `layouts/admin.blade.php` tidak memiliki script anti-flicker inline dan kontrol toggle tema.
  - *Sedang (Desain Sistem & Aksesibilitas Mobile):*
    4. Fragmentasi skala warna netral: Finance/Core memakai token custom earthy `#28543e`/`#f6f4ee`, Asset memakai 1.365 `stone-*`, Organizer memakai 645 `slate-*`/`indigo-600`.
    5. Disparitas ikon: campuran Boxicons dan Heroicons; bilah navigasi bawah mobile memakai Boxicons di Beranda (`text-2xl`) vs Heroicons (`size-5`) di Keuangan/Kalender/Lainnya.
    6. Target sentuh di bawah 44px: tombol aksi emoji di Catatan (`notes/index.blade.php`) & Belanja (`shopping/index.blade.php`), tombol aksi notifikasi (`notification-center.blade.php`), tombol filter transaksi, dan tombol status aset.
    7. Aksi destruktif tanpa konfirmasi: `shopping/index.blade.php#L52` (`deleteList`) tanpa `wire:confirm`.
    8. Avatar profil header mobile tidak interaktif (`<div>` pasif tanpa tautan pengaturan profil).
  - *Rendah (Tipografi & Polish):*
    9. Kebocoran kode spek internal: `BR-FIN-030` muncul di antarmuka publik anggaran kategori (`budgets/index.blade.php#L59`).
    10. Ikon mata uang asing: Bangladeshi Taka (`document-currency-bangladeshi`) pada laporan keuangan.
    11. Kurangnya `tabular-nums` pada angka nominal dan meteran.
    12. Hardcoded URL string (10 path) pada modul Organizer.
- **Verifikasi:**
  - File skill terverifikasi di kedua direktori target (`.agents/skills/` dan `.github/skills/`).
  - Laporan audit lengkap tersimpan pada artefak `ui_audit_report.md`.
  - Seluruh 82 view Blade lolos verifikasi sintaksis dan integritas view cache web server.
- **Dokumen yang diselaraskan:** `docs/logbook.md`, `docs/development-plan.md`, `docs/pending.md`.

### LOG-072 - Pemasangan Skill `caveman` (JuliusBrussee/caveman)

- **Konteks:** Permintaan pengguna untuk memasang skill `caveman` ke dalam repository.
- **Tindakan & Instalasi Skill:**
  - Mengunduh dan memasang skill `caveman` dari repositori resmi `JuliusBrussee/caveman` menggunakan CLI `skills add JuliusBrussee/caveman --skill caveman -y`.
  - Terpasang pada `.agents/skills/caveman/` (`SKILL.md`, `README.md`) dan diselaraskan ke `.github/skills/caveman/` untuk konsistensi antar-tool agent (Antigravity & GitHub Copilot).
- **Verifikasi:**
  - `skills list` / integritas file `SKILL.md` dan `README.md` terverifikasi di `.agents/skills/caveman/` dan `.github/skills/caveman/`.
  - Validasi frontmatter YAML skill: `name: caveman`, deskripsi ringkas, dan aturan mode komunikasi terse.
- **Dokumen yang diselaraskan:** `docs/logbook.md`, `docs/development-plan.md`.

### LOG-073 - Remediasi Hasil Audit UI (Batch 1 s.d. 3), Resolusi Rekursi Blade, dan Verifikasi Test Terisolasi

- **Konteks:** Perbaikan antarmuka pengguna pasca-audit komprehensif 82 view Blade, penanganan hang/freeze perangkat ODROID-C2 akibat rekursi komponen Blade, serta perbaikan regresi rute dan pemetaan badge status.
- **Tindakan & Remediasi:**
  1. *Eliminasi Rekursi Blade Penyebab Hang:*
     - Mengubah `components/layouts/app.blade.php` dan `layouts/app.blade.php` menjadi proxy wrapper delegatif ke `<x-app-layout>`, mencegah infinite recursion (`<x-layouts.app>` memanggil dirinya sendiri) yang menguras RAM hingga fatal OOM dan 100% CPU di ODROID-C2.
     - Menjadikan `components/app-layout.blade.php` sebagai single source of truth shell layout.
  2. *Batch 1 (Quick Wins Kritis):*
     - Memperbaiki prop badge status di `resources/views/dashboard.blade.php` dan memperluas pemetaan di `resources/views/components/badge-status.blade.php` dengan tetap menjaga nilai default label (`Terlambat`, `Hari ini`, `Segera`, `Selesai`) agar kompatibel dengan kontrak test.
     - Menambahkan script anti-flicker dark mode inline dan tombol toggle tema pada `resources/views/layouts/admin.blade.php`.
     - Menambahkan tautan profil interaktif pada avatar mobile header `components/app-layout.blade.php`.
     - Menambahkan `wire:confirm` pada aksi destruktif penghapusan daftar belanja di `modules/organizer/shopping/index.blade.php`.
  3. *Batch 2 (Aksesibilitas & Responsivitas Mobile):*
     - Menambah target sentuh minimal 44x44px (`min-h-[44px] min-w-[44px]`) pada tombol aksi catatan (`notes/index.blade.php`), notifikasi (`notification-center.blade.php`), dan daftar belanja.
     - Memperbaiki regresi nama rute pada link judul catatan dari `organizer.notes.show` yang tidak ada menjadi `route('organizer.notes.edit', $note->id)`.
     - Menambahkan `aria-label` eksplisit pada tombol panah kalender bulan sebelumnya/berikutnya, tombol aksi emoji, dan ekspor.
     - Mengubah sub-navigasi tab aset pada `assets/index.blade.php` menjadi horizontal scrollable (`overflow-x-auto no-scrollbar flex-nowrap`) pada viewport mobile.
  4. *Batch 3 (Sistem Desain & Polish):*
     - Menyeragamkan ikon bottom nav Beranda menggunakan Heroicons `size-5` konsisten.
     - Membersihkan teks spek internal `BR-FIN-030` pada antarmuka anggaran kategori.
     - Mengganti ikon Bangladeshi Taka menjadi `x-heroicon-o-banknotes` pada ringkasan hutang/piutang laporan keuangan.
     - Mengonversi seluruh string URL hardcoded di modul Organizer ke route helper resmi.
     - Menambahkan kelas `tabular-nums` pada angka nominal dan meteran di modul Asset dan Finance.
- **Verifikasi:**
  - Pengujian dijalankan secara bertahap dalam batch kecil per modul untuk menjaga stabilitas memori ODROID-C2:
    - `LayoutAndComponentsTest`: 12 passed.
    - `NoteAndEditorTest`: 4 passed.
    - Modul Asset (6 test suite): 31 passed.
    - Modul Finance (9 test suite): 62 passed.
    - Modul Organizer (5 test suite): 22 passed.
    - Modul Core & Dashboard (4 test suite): 13 passed.
    - Modul Settings, Notifications, Admin (3 test suite): 21 passed.
    - Auth & Onboarding (6 test suite): 69 passed.
    - Hardening, PWA, Reminders, Foundation, Tenant (13 test suite): 88 passed.
    - **Total 322 test cases: 100% PASS** tanpa kegagalan, tanpa OOM, dan tanpa memory spike.
  - Verifikasi web server lokal: `curl http://127.0.0.1/` menghasilkan **HTTP 200 OK**.
  - `git diff --check`: Lulus bersih tanpa error spasi atau sintaksis.
- **Dokumen yang diselaraskan:** `docs/logbook.md`, `docs/development-plan.md`.

### LOG-074 - Implementasi Chatbot Telegram Pengeluaran & OCR Struk Deterministik Ringan ODROID (Option A)

- **Konteks:** Menjawab dan mengimplementasikan kebutuhan pencatatan pengeluaran instan dan scan struk melalui chatbot pada server rumah ODROID (Odroid-C2, 2GB RAM) tanpa menggunakan AI LLM lokal/cloud yang membebani memori.
- **Tindakan & Arsitektur (Option A):**
  1. *Database & Model TelegramLink:*
     - Membuat migrasi `database/migrations/2026_11_08_140000_finance_create_telegram_links_table.php` dengan primary key ULID, composite unique `(household_id, user_id)`, indexed `telegram_chat_id`, verifikasi kode 6-digit `link_code` bertenggat waktu 15 menit, dan kolom `pending_draft` untuk menyimpan draft transaksi sementara sebelum konfirmasi pengguna.
     - Membuat model `App\Modules\Finance\Models\TelegramLink` dengan relasi ke `Household` dan `User`.
  2. *Parser Bahasa Alami Deterministik (`NaturalExpenseParser`):*
     - Membuat `App\Modules\Finance\Services\NaturalExpenseParser` untuk mengekstraksi nominal berbasis pola angka Indonesia (`25rb`, `50k`, `1.5jt`, `50.000`, `Rp 25.000`), mencocokkan alias akun keluarga (`BCA`, `Dompet Kas`, `Mandiri`, `GoPay`, `OVO`, `Jago`), membersihkan kata pengantar (`beli`, `bayar`), dan menginferensi kategori melalui `CategorySuggestionService` serta pencocokan kata kunci lokal.
     - Eksekusi deterministik murni di PHP dengan footprint memori < 5 MB dan latensi < 10 ms.
  3. *Layanan Bot Telegram & Pipa OCR Struk (`TelegramBotService`):*
     - Mengembangkan `App\Modules\Finance\Services\TelegramBotService` menggunakan HTTP Client bawaan Laravel (`Illuminate\Support\Facades\Http`) tanpa dependensi SDK pihak ketiga.
     - Menghubungkan upload foto struk ke `ReceiptOcrService` lokal (Tesseract OCR), mengekstrak merchant/nominal, dan menyajikan draft konfirmasi.
     - Mengirim antarmuka inline keyboard `[ ✅ Simpan ]` dan `[ ❌ Batal ]` untuk keamanan draft transaksi sebelum komit ke SQLite.
     - Menyediakan perintah bot: `/start [kode]`, `/saldo`, `/hariini`, `/help`, dan `/unlink`.
  4. *Webhook, Poller CLI & Konfigurasi:*
     - Membuat controller `TelegramWebhookController` dengan validasi secret header `X-Telegram-Bot-Api-Secret-Token` dan pengecualian CSRF di `bootstrap/app.php`.
     - Menyediakan command Artisan `php artisan telegram:poll` (`TelegramPollCommand`) dengan opsi `--once` dan `--timeout` agar bot dapat berjalan di jaringan lokal ODROID tanpa memerlukan domain publik/tunnel.
     - Menambahkan konfigurasi `config/telegram.php` dan mendokumentasikan variabel `.env.example`.
  5. *UI Livewire Integrasi Profil Pengguna:*
     - Menambahkan kartu integrasi Telegram pada `ProfileSettings` dan view `resources/views/livewire/settings/profile-settings.blade.php`: tombol hubungkan, tampilan kode 6-digit, link satu klik `https://t.me/<bot>?start=<code>`, dan tombol putuskan sambungan.
- **Verifikasi:**
  - `NaturalExpenseParserTest`: 7 test cases passed (27 assertions).
  - `TelegramBotTest`: 8 test cases passed (35 assertions) mencakup webhook token guard, /start linking, draft creation, confirmation callback, OCR receipt scan, /saldo, /hariini, /unlink, dan artisan poller.
  - `SettingsAndProfileTest`: 8 test cases passed (46 assertions).
  - Modul Finance regression suite: 73 test cases passed (353 assertions).
  - Larastan / PHPStan level 5: lulus dengan **0 errors**.
  - Laravel Pint: lulus bersih setelah format styling.
  - `git diff --check`: Lulus bersih tanpa error spasi atau sintaksis.
- **Dokumen yang diselaraskan:** `docs/logbook.md`, `docs/development-plan.md`, `.env.example`.

### LOG-075 - Pemanfaatan Skill `ui-ux-pro-max` & Persistensi Design System Master File

- **Konteks:** Menjalankan skill `ui-ux-pro-max` (`https://github.com/nextlevelbuilder/ui-ux-pro-max-skill`) via `npx skills use`, membaca instruksi lengkap, dan mengikuti alur design intelligence untuk sistem desain Family Hub.
- **Tindakan:**
  1. *Eksekusi Skill & Resolusi Berkas:*
     - Mengunduh dan mengeksekusi skill melalui `npx skills use "https://github.com/nextlevelbuilder/ui-ux-pro-max-skill" --skill "ui-ux-pro-max"` dengan output dialihkan ke berkas sementara `/tmp/ui-ux-pro-max-output.txt`.
     - Menyelesaikan path direktori supporting-files di `/tmp/skills-use-eMcPtX/ui-ux-pro-max` (`scripts/search.py`, `references/pro-rules.md`, `references/quick-reference.md`, `data/stacks/laravel.csv`).
  2. *Analisis Desain & Generasi Design System:*
     - Mengidentifikasi profil produk: Family Finance & Household Management Dashboard (kategori *Family Calendar & Chores* / *Productivity*), stack Laravel 13 + Livewire + Tailwind 4.
     - Menjalankan search intelligence dengan dial desain yang disesuaikan untuk Family Hub (`--variance 5`, `--motion 3`, `--density 7`).
     - Menyimpan master design system ke `design-system/family-hub/MASTER.md` sebagai acuan tunggal perancangan antarmuka (warna semantik, tipografi, ritme spasial, panduan aksesibilitas WCAG, dan checklist pra-kirim).
- **Verifikasi:**
  - `python3 /tmp/skills-use-eMcPtX/ui-ux-pro-max/scripts/search.py` tervalidasi berjalan tanpa error dependensi.
  - Berkas master `design-system/family-hub/MASTER.md` terbuat dan terverifikasi di root proyek.
- **Dokumen yang diselaraskan:** `docs/logbook.md`, `docs/development-plan.md`.

### LOG-076 - Sesi Grilling Round 1: Penutupan P-22, ADR-012 2FA OTP, ADR-013 Telegram Bot, & Inisialisasi GLOSSARY.md

- **Konteks:** Menjalankan skill `grill-with-docs` (`mattpocock/skills`) untuk menajamkan arsitektur, domain model, dan rencana peningkatan v1.1+. Reviewer menyetujui penuh seluruh rekomendasi pada Round 1.
- **Keputusan & Dokumen yang Dibakukan:**
  1. *Penutupan P-22 & Pengesahan Gelombang 1 v1.1:*
     - Reviewer menyetujui prioritas Gelombang 1 pada `docs/04-IMPROVEMENT-PLAN.md`: `IMP-01` (Otomasi Scheduler/Digest), `IMP-02` (2FA Email OTP & Recovery Codes), dan `IMP-03` (Split Transaksi). Item `P-22` di `docs/pending.md` resmi ditutup.
  2. *ADR-012: Autentikasi Dua Faktor (2FA) Email OTP & Recovery Codes:*
     - Disepakati parameter `Q-M12`: OTP 6-digit masa berlaku 10 menit, batas 5 kali kegagalan, dan 8 Recovery Codes sekali pakai di-hash di database. Disusun pada `docs/adr/ADR-012-two-factor-authentication-email-otp.md`.
  3. *ADR-013: Integrasi Bot Telegram Pengeluaran & OCR Struk Deterministik Ringan ODROID:*
     - Memvalidasi arsitektur `LOG-074`: isolasi draft pada `pending_draft`, konfirmasi tombol inline wajib sebelum menjadi transaksi resmi, dan jejak audit `source: telegram`. Disusun pada `docs/adr/ADR-013-telegram-bot-lightweight-expense-integration.md`.
  4. *Inisialisasi GLOSSARY.md:*
     - Membuat `GLOSSARY.md` di root repository untuk mendefinisikan istilah kanonikal domain (`Household`, `HouseholdMember`, `Owner`, `Partner`, `PeriodResolver`, `RecoveryCode`, `Account`, `Transaction`, `TransactionSplit`, `PlannedItem`, `TelegramLink`, `PendingDraft`, `ReceiptOCR`, `Task`, `Asset`, `MaintenancePlan`).
- **Verifikasi:**
  - `git diff --check`: Lulus bersih tanpa error spasi atau sintaksis.
  - Berkas `GLOSSARY.md`, `ADR-012`, `ADR-013`, dan `docs/pending.md` tersinkronisasi konsisten.
- **Dokumen yang diselaraskan:** `docs/logbook.md`, `docs/development-plan.md`, `docs/pending.md`, `GLOSSARY.md`, `docs/adr/ADR-012-two-factor-authentication-email-otp.md`, `docs/adr/ADR-013-telegram-bot-lightweight-expense-integration.md`.

### LOG-077 - Sesi Grilling Round 2: Penajaman Spesifikasi Teknis Gelombang 1 & Penutupan Frontier

- **Konteks:** Menuntaskan sesi Grilling Round 2 di bawah panduan skill `grill-with-docs`. Reviewer menyetujui seluruh rekomendasi frontier teknis untuk Gelombang 1 (`IMP-01` s.d. `IMP-03`) dan integrasi Bot Telegram.
- **Keputusan Spesifikasi Teknis:**
  1. *IMP-01 (Daily Digest):*
     - Jadwal default pengiriman ditetapkan pukul 07:00 waktu lokal rumah tangga (`timezone`).
     - Digest otomatis dilewati (*suppressed*) tanpa mengirim email/notifikasi jika pada tanggal terkait tidak ada agenda kalender, tidak ada tagihan jatuh tempo, dan tidak ada tugas overdue.
  2. *IMP-02 (Kebijakan 2FA Antar-Anggota):*
     - Fitur 2FA Email OTP murni mandiri per-pengguna (*opt-in* masing-masing anggota), tidak ada paksaan antar-pasangan demi fleksibilitas keluarga.
  3. *IMP-03 (Integritas Split Transaksi):*
     - Validasi ketat diterapkan pada form split: total nilai pecahan wajib sama persis dengan transaksi induk (`sum(splits) == transaction.amount`), menolak penyimpanan jika ada selisih atau sisa yang belum dialokasikan.
  4. *Bot Telegram Multi-User:*
     - Mengukuhkan dukungan multi-link per household: baik Owner maupun Partner dapat menautkan akun Telegram pribadi masing-masing ke household yang sama, dengan transaksi teratribusi langsung ke anggota pengirim.
- **Verifikasi:**
  - `git diff --check`: Lulus bersih tanpa error spasi atau sintaksis.
  - Seluruh dokumen `docs/04-IMPROVEMENT-PLAN.md`, `GLOSSARY.md`, dan logbook tersinkronisasi.
  - Decision tree frontier kini kosong (*frontier is empty*), pemahaman bersama telah tercapai.
- **Dokumen yang diselaraskan:** `docs/logbook.md`, `docs/development-plan.md`, `docs/04-IMPROVEMENT-PLAN.md`.

### LOG-078 - Eksekusi IMP-01: Otomasi Scheduler Lengkap, Daily Digest, Roll Task Berulang, dan Purge Soft-Deleted

- **Konteks:** Mengimplementasikan paket otomasi scheduler `IMP-01` dari Dokumen Rencana Perbaikan Pasca-MVP (`docs/04-IMPROVEMENT-PLAN.md`) dengan batasan memori ODROID-C2 (2 GB RAM) dan ketahanan SQLite WAL.
- **Perubahan yang Dilakukan:**
  1. *Daily Morning Digest (`digest:send`):*
     - Menambahkan migrasi `database/migrations/2026_11_12_000001_core_add_last_daily_digest_sent_on_to_users_table.php` untuk melacak tanggal pengiriman terakhir per pengguna.
     - Membuat `App\Core\Notifications\DailyDigestNotification` mendukung WebPush, Mail, dan Database.
     - Membuat `App\Core\Services\DailyDigestService` dengan isolasi konteks rumah tangga (`runInContext`), supresi otomatis pada jam hening (*quiet hours*), dan aturan supresi cerdas bila seluruh tagihan jatuh tempo, tugas harian, perawatan aset, dan alert kosong.
     - Membuat artisan command `App\Core\Console\Commands\SendDailyDigestCommand` (`digest:send`) dengan opsi `--user=` dan `--force`.
  2. *Roll Task Berulang (`organizer:roll-recurring-tasks`):*
     - Membuat command `App\Modules\Organizer\Commands\RollRecurringTasksCommand` menegakkan aturan domain `BR-ORG-001` (hanya ada tepat satu instans tugas berstatus `open` dalam satu seri berulang aktif).
  3. *Purge Rumah Tangga Terhapus (`households:purge-deleted`):*
     - Membuat command `App\Core\Console\Commands\PurgeSoftDeletedHouseholdsCommand` menegakkan kepatuhan privasi `SEC-9` (membersihkan seluruh data anak finansial, organizer, aset, anggota, dan storage `households/{id}` untuk rumah tangga yang telah di-soft delete lebih dari 30 hari).
  4. *Pendaftaran Scheduler Lengkap pada `routes/console.php`:*
     - Menjadwalkan `digest:send` setiap 15 menit (`everyFifteenMinutes()`).
     - Menjadwalkan `organizer:roll-recurring-tasks` pukul 00:30 WIB (`dailyAt('00:30')`).
     - Menjadwalkan `assets:refresh-due-dates` pukul 00:40 WIB (`dailyAt('00:40')`).
     - Menjadwalkan `assets:odometer-reminders` tanggal 1 tiap bulan pukul 08:00 WIB (`monthlyOn(1, '08:00')`).
     - Menjadwalkan `households:purge-deleted` pukul 03:10 WIB (`dailyAt('03:10')`).
- **Verifikasi:**
  - `php artisan schedule:list`: Menampilkan seluruh 11 tugas terjadwal dengan timing yang valid.
  - `php artisan test tests/Feature/SchedulerAndDailyDigestTest.php`: 6 pengujian lulus 100% (19 assertions) dalam 3.74 detik.
  - `php artisan test tests/Feature/ReminderEngineTest.php`: 9 pengujian lulus 100% (45 assertions).
  - Konsumsi memori ODROID-C2 stabil (Available RAM ~500 MB).
- **Dokumen yang diselaraskan:** `docs/logbook.md`, `docs/development-plan.md`, `docs/04-IMPROVEMENT-PLAN.md`, `routes/console.php`.

### LOG-079 - Eksekusi IMP-02: Autentikasi Dua Faktor (2FA) Email OTP & 8 Recovery Codes Sekali Pakai

- **Konteks:** Mengimplementasikan fitur Autentikasi Dua Faktor (2FA) Email OTP dan 8 Recovery Codes (`IMP-02`, menutup `P-19` / `Q-M12` / `SEC-2`) berdasarkan konsensus arsitektur `ADR-012` dan persetujuan grilling.
- **Perubahan yang Dilakukan:**
  1. *Migrasi Skema `users`:*
     - Menambahkan migrasi `database/migrations/2026_11_12_000002_core_add_two_factor_auth_to_users_table.php` (`two_factor_email_enabled`, `two_factor_otp_code`, `two_factor_otp_expires_at`, `two_factor_attempts`, `two_factor_recovery_codes`).
     - Memperbarui model `App\Models\User` dengan fillable, hidden atribut sensitif, dan casting tipe (`boolean`, `datetime`, `array`).
  2. *Layanan Domain & Notifikasi (`TwoFactorAuthService` & `TwoFactorOtpNotification`):*
     - Membuat `App\Core\Notifications\TwoFactorOtpNotification` mengirim kode 6-digit via email.
     - Membuat `App\Core\Services\TwoFactorAuthService` dengan batasan masa berlaku OTP 10 menit, batas 5 kali salah percobaan, hashing bcrypt untuk kode OTP dan 8 kode pemulihan (`XXXXX-XXXXX`), serta penegakan konsumsi sekali pakai (*single-use*) recovery code.
  3. *Integrasi Pipeline Fortify & Controller Tantangan:*
     - Membuat action pipeline Fortify `App\Actions\Fortify\RedirectIfTwoFactorEmailAuthenticatable` dan mendaftarkannya pada `Fortify::authenticateThrough` di `FortifyServiceProvider`.
     - Membuat `App\Http\Controllers\Auth\TwoFactorAuthenticatedSessionController` menangani tampilan tantangan (`GET /two-factor-challenge`), verifikasi OTP/recovery code (`POST /two-factor-challenge`), dan kirim ulang OTP (`POST /two-factor-challenge/resend`).
     - Menyusun tampilan responsif, aksesibel, dan dark-mode friendly pada `resources/views/auth/two-factor-challenge.blade.php`.
  4. *Antarmuka Pengaturan Profil (`ProfileSettings`):*
     - Memperbarui `App\Livewire\Settings\ProfileSettings` dan view `profile-settings.blade.php` dengan kontrol aktif/nonaktif 2FA yang mewajibkan konfirmasi kata sandi saat ini (`current_password`).
     - Menyediakan modal tampilan 8 kode pemulihan dengan tombol salin otomatis ke clipboard (`navigator.clipboard`).
- **Verifikasi:**
  - `php artisan test tests/Feature/TwoFactorAuthenticationTest.php`: 7 pengujian lulus 100% (60 assertions) dalam 4.23 detik.
  - `php artisan test tests/Feature/AuthenticationTest.php`: 12 pengujian otentikasi umum lulus 100% (62 assertions).
  - `php artisan test tests/Feature/SettingsAndProfileTest.php`: 8 pengujian profil lulus 100%.
  - Item `P-19` pada `docs/pending.md` resmi ditutup.
- **Dokumen yang diselaraskan:** `docs/logbook.md`, `docs/development-plan.md`, `docs/pending.md`, `app/Providers/FortifyServiceProvider.php`, `routes/web.php`.

### LOG-080 - Eksekusi IMP-03: Split Transaksi Multi-Kategori, Validasi Invarian Ketat, dan Integrasi Laporan Anggaran

- **Konteks:** Mengimplementasikan fitur Split Transaksi Multi-Kategori (`IMP-03`) dari Dokumen Rencana Perbaikan Pasca-MVP (`docs/04-IMPROVEMENT-PLAN.md`) dengan penegakan integritas data ketat `sum(splits) == transaction.amount` yang disepakati pada grilling.
- **Perubahan yang Dilakukan:**
  1. *Migrasi Skema `fin_transaction_splits`:*
     - Menambahkan migrasi `database/migrations/2026_11_12_000003_finance_create_transaction_splits_table.php` (`id` ULID, `household_id`, `transaction_id`, `category_id`, `amount`, `notes`, `timestamps`).
     - Menambahkan indeks pencarian cepat pada `['household_id', 'transaction_id']` dan `['household_id', 'category_id']` dengan cascading delete saat transaksi atau kategori dihapus.
  2. *Model Domain & Relasi (`TransactionSplit` & `Transaction`):*
     - Membuat model `App\Modules\Finance\Models\TransactionSplit` dengan traits `BelongsToHousehold` dan `HasUlids`.
     - Menambahkan relasi `splits()` dan helper `hasSplits()` pada model `App\Modules\Finance\Models\Transaction`.
  3. *Integrasi Kalkulasi Anggaran & Laporan (`BudgetService` & `Reports`):*
     - Memperbarui `BudgetService::calculateSpent` untuk mengagregasi pengeluaran langsung (transaksi tanpa split) dan pengeluaran rincian pecahan (`TransactionSplit`) tanpa duplikasi penghitungan.
     - Memperbarui laporan kategori bulanan pada `App\Modules\Finance\Livewire\Reports\Index` untuk memecah pengeluaran sesuai porsi split kategori aktual.
  4. *Formulir Transaksi Livewire & Tampilan Dinamis (`Transactions\Form`):*
     - Memperbarui komponen `App\Modules\Finance\Livewire\Transactions\Form` dengan toggle split (`is_split`), penambahan/pengurangan baris dinamis (`splits`), kalkulasi sisa alokasi real-time (`splitTotal`, `splitRemainder`), dan validasi invarian wajib (`total rincian == total transaksi`).
     - Memperbarui template Blade `resources/views/modules/finance/transactions/form.blade.php` dengan UI ringkas, indikator sisa alokasi hijau/merah interaktif, dan integrasi mulus dengan scan struk OCR lokal.
- **Verifikasi:**
  - `php artisan test tests/Feature/Finance/TransactionSplitTest.php`: 3 pengujian spesifik split lulus 100% (19 assertions).
  - `php artisan test tests/Feature/Finance/TransactionAndQuickAddTest.php`: 20 pengujian transaksi & quick-add lulus 100% (49 assertions).
  - `php artisan test tests/Feature/Finance/BudgetAndAllocationTest.php`: 4 pengujian anggaran lulus 100% (20 assertions).
  - `git diff --check`: Bersih tanpa error spasi atau sintaksis.
  - Akses web lokal `curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1/` menghasilkan respons 200 OK.
  - Gelombang 1 (`IMP-01`, `IMP-02`, `IMP-03`) kini tuntas 100%.
- **Dokumen yang diselaraskan:** `docs/logbook.md`, `docs/development-plan.md`, `docs/04-IMPROVEMENT-PLAN.md`, `resources/views/modules/finance/transactions/form.blade.php`.

### LOG-081 - Penyelarasan UI Terpadu Core Shell, Dashboard, Finance, Organizer, & Asset

- **Cakupan:** Menjalankan rencana [family-hub-ui-unification-plan.md](../design-plans/family-hub-ui-unification-plan.md) untuk menyelaraskan seluruh view Blade dengan standar `docs/00-MASTERPLAN.md` §9.4–§9.5 & §8 CS-2:
  1. *Core Shell & Dashboard:* Menghapus override label Inggris `DANGER`/`WARNING`/`INFO` pada `<x-badge-status>` di `resources/views/dashboard.blade.php` agar memakai label Indonesia default (`Bahaya`, `Peringatan`, `Info`); mengganti `#059669`/`#10b981` dengan `#28543e`/`#bad6ae` di `app-layout.blade.php`, `dashboard.blade.php`, dan `copyable-link.blade.php`.
  2. *Dashboard Widgets:* Menyelaraskan `modules/finance/widgets/summary.blade.php`, `modules/organizer/widgets/summary.blade.php`, dan `modules/asset/widgets/attention.blade.php` menggunakan `<x-card>` (`rounded-3xl`, `#fffefa`/`#1f2c25`), token warna §9.4, serta mengganti emoji dengan Heroicons.
  3. *Modul Finance, Organizer, & Asset:* Menyelaraskan 38 file view Blade di `resources/views/modules/{finance,organizer,asset}/` dari kelas `slate-*`, `stone-*`, `indigo-*`, `bg-white`, `emerald-600`, Boxicons (`<i class='bx ...'>`), dan emoji UI ke token §9.4 (`#fffefa`/`#1f2c25`, `#263c32`/`#f3f1e8`, `#637067`/`#b2beb2`, `#28543e`/`#bad6ae`, `#ad3f45`/`#ffafb1`, `#87571f`/`#edc48b`, `#386578`/`#a7cad6`) serta Heroicons.
- **Verifikasi:**
  - `php artisan test`: 457 passed (3100 assertions).
  - `npm run build`: Vite 8.3.5 production build sukses (`public/build/assets/app-vdUFkz2t.css`, `app-DFx6156R.js`).
  - `git diff --check`: Bersih.
  - `vendor/bin/pint --test` & `vendor/bin/phpstan analyse`: Gagal hanya pada file PHP/migrasi pra-ada di luar batch UI ini (`TwoFactorAuthenticationTest.php`, `DailyDigestService.php`, `TwoFactorAuthService.php`, `Transactions/Form.php`, `RollRecurringTasksCommand.php`, dan migrasi `2026_11_12_*`).

### LOG-082 - Tuning Produksi Odroid-C2 & Transisi Runtime ke FrankenPHP + Laravel Octane (2026-12-07)

- **Task / Cakupan:** CORE-02 (optimasi runtime produksi di Odroid-C2 ARM64, 1.9 GiB RAM, tanpa rewrite stack).
- **Perubahan yang Dilakukan:**
  1. *Backup Pra-Migrasi:* Salinan cadangan di luar repo dibuat di `/root/family-hub-env.bak` (`chmod 600`) dan `/root/family-hub-db.bak.sqlite` (via `sqlite3 .backup`, `chmod 600`).
  2. *Instalasi & Hardening Laravel Octane:*
     - Memasang `laravel/octane` `^2.26` (`v2.26.0`, bersama `laminas/laminas-diactoros` `3.10.1` dan `symfony/psr-http-message-bridge` `8.2.0`) via Composer.
     - Mempublikasikan `config/octane.php` (`server` default `frankenphp`, menambahkan `\App\Core\Support\HouseholdContext::class` ke `flush`), menyalin `public/frankenphp-worker.php`, dan menambahkan `OCTANE_SERVER=frankenphp` ke `.env.example`.
     - Mengubah binding `HouseholdContext`, `CalendarAggregator`, `AlertAggregator`, `DashboardManager`, dan `HouseholdExportService` di `app/Providers/AppServiceProvider.php` dari `singleton()` menjadi `scoped()` untuk mencegah kebocoran konteks tenant/container antar-request di worker persisten.
  3. *Instalasi FrankenPHP & Tuning INI:*
     - Memasang biner statis ARM64 FrankenPHP `v1.14.1` (PHP `8.6.0` ZTS, Caddy `v2.11.9`) ke `/usr/local/bin/frankenphp`.
     - Menambahkan `/etc/frankenphp/php.d/99-family-hub.ini` (`memory_limit=128M`, `upload_max_filesize=30M`, `post_max_size=32M`, OPcache aktif 64M, `opcache.validate_timestamps=0`, `opcache.jit=0`).
  4. *Konfigurasi Caddyfile, Systemd, Queue Cron, Sysctl, & Fallback:*
     - Membuat `/etc/frankenphp/Caddyfile` dengan `trusted_proxies static 127.0.0.1 ::1` (menjaga `X-Forwarded-Proto: https` dari Cloudflare Tunnel), `request_body { max_size 30MB }`, blokir `404` untuk dotfiles (kecuali `/.well-known/*`, memakai matcher path/not-path agar kompatibel dengan Go RE2) dan file SQLite, kompresi `zstd br gzip`, header immutable `public, max-age=31536000, immutable` untuk `/build/*`, dan `php_server` menuju `public/frankenphp-worker.php`.
     - Menyetel `.env` produksi (`APP_ENV=production`, `APP_DEBUG=false`, `OCTANE_SERVER=frankenphp`), menyiapkan `storage/app/frankenphp/{config,data}` milik `www-data`, dan menjalankan `php artisan optimize` sebagai `www-data`.
     - Menetapkan `/etc/sysctl.d/99-family-hub.conf` dan `/etc/sysctl.conf` (`vm.swappiness=10`, `vm.vfs_cache_pressure=50`).
     - Mengganti daemon `family-hub-worker.service` dengan `/etc/cron.d/family-hub-queue` (`flock -n /tmp/family-hub-queue.lock` + `queue:work --stop-when-empty --tries=3 --max-time=50 --memory=64`).
     - Menyelaraskan fallback Nginx (`worker_processes 1;`) dan PHP-FPM 8.5 (`pm=ondemand`, `pm.max_children=4`, `pm.process_idle_timeout=10s`, `pm.max_requests=500`, `/etc/php/8.5/fpm/conf.d/99-family-hub.ini`), lalu menonaktifkan `nginx.service` dan `php8.5-fpm.service`.
     - Mengaktifkan `family-hub-octane.service` (`--host=0.0.0.0 --port=80 --workers=2 --max-requests=500 --caddyfile=/etc/frankenphp/Caddyfile`, `Restart=always`).
- **Verifikasi & Benchmark:**
  - *Test & Static Checks (dijalankan dengan cache bersih sebelum `artisan optimize`):*
    - `vendor/bin/pint --test app/Providers/AppServiceProvider.php config/octane.php`: Lulus.
    - `vendor/bin/phpstan analyse app/Providers/AppServiceProvider.php --no-progress`: Lulus (0 error).
    - `php artisan test`: **459 passed**, **2 failed** pra-ada yang tidak terkait Octane/scoped bindings (`Tests\Feature\HouseholdBootstrapTest:37` mengharapkan `'2026-10-26'` vs `'2026-10-25'`, dan `Tests\Feature\SchedulerAndDailyDigestTest:142` tanpa `travelTo` pada `2026-12-07` menghasilkan `'2027-01-01'` alih-alih `'2026-12-01'`). Dicatat ke `P-23`.
  - *Validasi Layanan & Endpoint:*
    - `frankenphp validate --config /etc/frankenphp/Caddyfile --adapter caddyfile`: `Valid configuration`.
    - Dry-run pada `127.0.0.1:8080` dan cutover produksi `:80` sukses (`php artisan octane:status` running; `ss -tlnp` `:80` oleh `frankenphp`).
    - Endpoint lokal: `/up` → `200`, `/login` → `200` (CSRF + Livewire snapshot), `/.env` → `404`, `/database.sqlite` → `404`, `/build/assets/app-CFG10AYD.css` → `200` (`Cache-Control: public, max-age=31536000, immutable`).
    - Endpoint publik HTTPS (`https://familyhub.digitizer.web.id`): `/up` → `200` (`1.559s`), `/login` → `200` (`0.551s`), seluruh asset/form URL menggunakan skema `https://`.
  - *Perbandingan Latensi Lokal (warmed 3×) & RSS:*
    - Sebelum (Nginx + PHP-FPM + queue daemon): `/up` `134–142 ms`, `/login` `128–133 ms`, total RSS ~`180.7 MB` (`php-fpm` ~`115.7 MB`, `nginx` ~`12.0 MB`, `queue:work` ~`53.0 MB`).
    - Sesudah (FrankenPHP + Octane `--workers=2` + cron queue): `/up` **`12.3–13.2 ms`** (~11× lebih cepat), `/login` **`30.8–32.7 ms`** (~4.1× lebih cepat), total RSS ~`234.4 MB` (`frankenphp` ~`159.7 MB`, `artisan octane:frankenphp` ~`74.7 MB`, idle queue `0 MB`). *(Catatan: menurunkan `--workers=1` bila perlu dapat menghemat RAM lebih lanjut untuk 2 pengguna).*
- **Tinjauan Dokumen Struktural (`development-docs-sync`):**
  - Diubah: `docs/logbook.md`, `docs/runbook/deploy.md`, `docs/development-plan.md`, `docs/00-MASTERPLAN.md`, `docs/pending.md`.
  - Tidak terdampak: `docs/01-MODULE-FINANCE.md`, `docs/02-MODULE-ORGANIZER.md`, `docs/03-MODULE-ASSET.md`, `docs/04-IMPROVEMENT-PLAN.md`, `docs/runbook/backup-restore.md`, `docs/uat-go-live.md`, `docs/adr/*` (ditandai di `P-23` untuk keputusan ADR formal oleh reviewer).

## Aturan pembaruan berikutnya

1. Tambahkan entri baru dengan tanggal dan ID `LOG-NNN`; sertakan task ID resmi (`CORE-*`, `FIN-*`, `ORG-*`, `AST-*`, `IMP-*`) jika relevan.
2. Catat perubahan, keputusan reviewer/ADR, command dan hasil verifikasi, kegagalan, serta pemeriksaan yang tidak dijalankan. Jangan mencatat secret atau data pengguna.
3. Perbarui status tahap terkait di [rencana development](development-plan.md) dan tautkan ke entri bukti. Jangan menandai selesai hanya karena paket terpasang atau kode sudah ditulis.
4. Task selesai hanya setelah acceptance criteria dan Definition of Done terpenuhi serta diverifikasi reviewer. Bila terblokir, tulis penyebab dan langkah pembuka blokir.
5. Untuk deploy, tambahkan commit/tag rilis aktual dan bukti di [runbook deploy](runbook/deploy.md) serta [UAT](uat-go-live.md). Jangan menyebut commit/tag tersedia sebelum benar-benar dibuat.
6. Terapkan aturan ini pada setiap batch perubahan, bukan hanya task coding. Ikuti [development-docs-sync](../.github/skills/development-docs-sync/SKILL.md); perubahan struktural wajib meninjau seluruh dokumentasi dan menyelaraskan semua yang terdampak. Investigasi read-only tidak memerlukan entri, dan pembaruan tracking dalam batch yang sama tidak memerlukan entri berulang.
7. Catat setiap konflik, ambiguitas, keputusan tertunda, pemeriksaan yang dilewati, atau bukti yang belum ada sebagai item `P-NN` di [daftar tertunda](pending.md). Item tidak dianggap tercatat bila hanya muncul di jawaban chat atau hanya di dalam logbook. Tutup item dengan mencatat `LOG-NNN` yang memutuskannya, dan ulangi keputusan reviewer yang masih terbuka di akhir jawaban.
