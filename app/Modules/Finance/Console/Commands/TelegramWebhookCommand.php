<?php

declare(strict_types=1);

namespace App\Modules\Finance\Console\Commands;

use App\Modules\Finance\Services\TelegramBotService;
use Illuminate\Console\Command;

final class TelegramWebhookCommand extends Command
{
    protected $signature = 'telegram:webhook
        {--set : Register the webhook URL and bot slash commands}
        {--delete : Remove the active webhook (required before using telegram:poll)}
        {--commands : Register/refresh the Telegram "/" command menu only}
        {--info : Show current Telegram webhook status}
        {--url= : Override webhook URL (defaults to APP_URL/telegram/webhook)}';

    protected $description = 'Manage Telegram Bot webhook registration and command menu';

    public function handle(TelegramBotService $botService): int
    {
        $token = trim((string) config('telegram.bot_token', ''));
        if ($token === '') {
            $this->error('TELEGRAM_BOT_TOKEN belum dikonfigurasi di .env.');

            return self::FAILURE;
        }

        if ((bool) $this->option('delete')) {
            $res = $botService->deleteWebhook();
            if (($res['ok'] ?? false) === true) {
                $this->info('Webhook Telegram berhasil dihapus.');

                return self::SUCCESS;
            }
            $this->error('Gagal menghapus webhook: ' . json_encode($res));

            return self::FAILURE;
        }

        if ((bool) $this->option('set')) {
            $secret = trim((string) config('telegram.webhook_secret', ''));
            if ($secret === '') {
                $this->error('TELEGRAM_WEBHOOK_SECRET wajib diisi di .env sebelum mendaftarkan webhook.');

                return self::FAILURE;
            }

            $url = (string) ($this->option('url') ?: rtrim((string) config('app.url'), '/') . '/telegram/webhook');
            if (! str_starts_with($url, 'https://')) {
                $this->error("Webhook Telegram wajib menggunakan HTTPS. URL saat ini: {$url}");

                return self::FAILURE;
            }

            $res = $botService->setWebhook($url, $secret);
            if (($res['ok'] ?? false) !== true) {
                $this->error('Gagal mendaftarkan webhook: ' . json_encode($res));

                return self::FAILURE;
            }

            $this->info("Webhook terdaftar: {$url}");

            $cmdRes = $botService->setMyCommands();
            if (($cmdRes['ok'] ?? false) === true) {
                $this->info('Menu perintah "/" Telegram berhasil diperbarui (' . count(TelegramBotService::defaultBotCommands()) . ' perintah).');
            } else {
                $this->warn('Webhook aktif, tetapi gagal memperbarui menu perintah: ' . json_encode($cmdRes));
            }

            return self::SUCCESS;
        }

        if ((bool) $this->option('commands')) {
            $cmdRes = $botService->setMyCommands();
            if (($cmdRes['ok'] ?? false) === true) {
                $this->info('Menu perintah "/" Telegram berhasil diperbarui (' . count(TelegramBotService::defaultBotCommands()) . ' perintah).');

                return self::SUCCESS;
            }
            $this->error('Gagal memperbarui menu perintah: ' . json_encode($cmdRes));

            return self::FAILURE;
        }

        // Default or --info: inspect current webhook info
        $info = $botService->getWebhookInfo();
        if (($info['ok'] ?? false) !== true) {
            $this->error('Gagal mengambil info webhook: ' . json_encode($info));

            return self::FAILURE;
        }

        $result = (array) ($info['result'] ?? []);
        $this->line('URL: ' . (($result['url'] ?? '') !== '' ? (string) $result['url'] : '(tidak aktif / polling mode)'));
        $this->line('Pending updates: ' . (int) ($result['pending_update_count'] ?? 0));
        if (! empty($result['last_error_message'])) {
            $this->warn('Last error: ' . (string) $result['last_error_message']);
        }

        return self::SUCCESS;
    }
}
