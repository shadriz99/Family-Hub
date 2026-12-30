# ADR-013: Integrasi Bot Telegram Pengeluaran, Menu Keuangan, Organizer & OCR Struk Ringan ODROID

## Status
Diperbarui (v2 — Accepted) — awalnya disepakati pada sesi Grilling Round 1 (`LOG-074`), ditingkatkan pada review v2 (2026-12-29).

## Konteks
Pencatatan pengeluaran harian, pemantauan budget bulanan, daftar belanja, dan pengingat rumah tangga membutuhkan kecepatan (*frictionless capture*) tanpa membebani server keluarga ODROID-C2 (1.9 GiB RAM, 2 FrankenPHP Octane workers, tanpa LLM lokal maupun biaya API berbayar).

## Keputusan
1. **Antarmuka Chatbot Telegram HTML-Safe:** Menggunakan Bot API standar via `Illuminate\Support\Facades\Http` dengan `parse_mode: 'HTML'` dan escaping `e()` (menghindari error Markdown v1 pada karakter `_`/`*`), serta `update_id` deduplication via `Cache::add()`.
2. **Parser Deterministik Multi-Tipe (`NaturalExpenseParser`):**
   - Mendukung **Pengeluaran** (teks biasa / `/catat`), **Pemasukan** (`+` / `masuk` / `/masuk`), dan **Transfer** (`tf` / `transfer` / `/transfer` dengan pola `ke`/`->`).
   - Memprioritaskan angka bermata uang/satuan (`40rb`, `50.000`, `Rp 25k`) dibanding jumlah barang (`"ayam 2 porsi 40rb"` -> `40.000`), mendukung tanggal relatif (`kemarin`, `hari ini`) sesuai timezone household (`Asia/Jakarta`), dan mendukung akun default per-anggota (`default_account_id`).
3. **OCR Struk Asinkron (Non-Blocking Octane):**
   - Webhook menerima foto, membalas status `"⏳ Sedang dipindai..."`, lalu mengirim `ProcessTelegramReceiptJob` ke cron queue (`--memory=128`) sehingga 2 worker Octane tidak terblokir dan retry Telegram tidak menggandakan proses.
   - Caption foto diparsing sebagai hint override (`bca`, `kemarin`, nominal); file gambar sementara selalu dihapus (`finally`) agar eMMC dan zip backup tetap ramping.
4. **Draft Aman dengan Inline Editing & Undo:**
   - Setiap draft memiliki `pending_draft_id` unik, scope `chat_id`, dan TTL 15 menit.
   - Keyboard pratinjau mendukung `[✅ Simpan]`, `[❌ Batal]`, `[🏦 Akun]`, `[🏷️ Kategori]`, dan `[📅 Tgl]`.
   - Setelah tersimpan (`source_type = 'telegram'`), pengguna mendapat tombol `[↩️ Batalkan (Undo)]` serta perintah `/undo` (jendela 15 menit).
5. **Menu Keuangan & Organizer Modular:**
   - `TelegramFinanceReportService`: `/menu` interaktif, `/saldo` (Operasional vs Tabungan), `/hariini`, `/kemarin`, `/budget` (persentase & progress bar per kategori periode aktif), `/alokasi`, `/periode` (arus kas & rata-rata harian), `/tagihan`, `/terakhir`.
   - `TelegramOrganizerHandler`: `/beli` (via `ShoppingItemParser`), `/belanja`, `/tugas` (via `CreateTask`).
6. **Grup Keluarga & Notifikasi Proaktif (`TelegramChannel`):**
   - Mendukung DM pribadi dan satu grup keluarga tertaut (`/linkgrup`) dengan pemicu ketat di grup (command / `@mention` / reply / foto bercaption `/catat`).
   - `TelegramChannel` terhubung langsung ke `DailyDigestNotification` (diperkaya rekap pengeluaran kemarin + progres % budget per kategori), `ReminderNotification`, dan `TestNotification`, dengan kontrol `notify_telegram` per-user dan routing Ringkasan Pagi per-household (`dm` / `group` / `both`).
7. **Keamanan & Operasional:**
   - `TelegramWebhookController` menerapkan *fail-closed* (`503` jika secret kosong) dan `hash_equals()`.
   - Rate-limiting pada verifikasi `/start <kode>`, pelepasan aman saat re-linking, serta perintah `php artisan telegram:webhook --set|--info|--delete|--commands` (otomatis memanggil `setMyCommands`).

## Konsekuensi
- **Positif:** Nol daemon tambahan di ODROID-C2; tidak memblokir worker web saat OCR; fitur keuangan, organizer, dan notifikasi pagi terpadu dalam satu bot yang aman untuk DM maupun grup keluarga.
- **Negatif:** OCR via cron queue membutuhkan waktu tunggu 15–60 detik saat foto diproses (dapat dipercepat kapan saja dengan persistent queue worker jika diperlukan).
