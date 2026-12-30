<?php

declare(strict_types=1);

namespace App\Core\Notifications;

use App\Core\Models\Household;
use App\Core\Notifications\Channels\TelegramChannel;
use App\Core\Support\Money;
use App\Models\User;
use App\Modules\Finance\Models\TelegramLink;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

final class DailyDigestNotification extends Notification
{
    use Queueable;

    /**
     * @param array{
     *     date: string,
     *     total_items?: int,
     *     yesterday_spending?: array{date: string, total: int, count: int, by_category: array<string, int>},
     *     budget_summary?: array<int, array{name: string, spent: int, limit: int, percentage: float}>,
     *     due_bills: array<int, array{name: string, amount: int, due_date: string, is_overdue: bool}>,
     *     tasks: array<int, array{title: string, priority: string, due_date: string, is_overdue: bool}>,
     *     asset_dues: array<int, array{title: string, type: string, due_date: string, is_overdue: bool}>,
     *     alerts: array<int, array{title: string, message: string, level: string}>
     * } $digestData
     */
    public function __construct(
        public readonly Household $household,
        public readonly array $digestData
    ) {
    }

    /**
     * @return array<int, string|class-string>
     */
    public function via(User $notifiable): array
    {
        $channels = ['database'];

        if ($notifiable->notify_push) {
            $channels[] = WebPushChannel::class;
        }

        if ($notifiable->notify_email) {
            $channels[] = 'mail';
        }

        if ($this->shouldDeliverTelegramDm($notifiable)) {
            $channels[] = TelegramChannel::class;
        }

        return $channels;
    }

    private function shouldDeliverTelegramDm(User $notifiable): bool
    {
        if (! $notifiable->notify_telegram) {
            return false;
        }

        // If household routes digest exclusively to a linked family group, skip personal Telegram DM
        $target = $this->household->telegram_digest_target ?: 'dm';
        if ($target === 'group' && ! empty($this->household->telegram_group_chat_id)) {
            return false;
        }

        return TelegramLink::query()
            ->where('user_id', $notifiable->id)
            ->whereNotNull('telegram_chat_id')
            ->exists();
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(User $notifiable): array
    {
        $billCount = count($this->digestData['due_bills']);
        $taskCount = count($this->digestData['tasks']);
        $assetCount = count($this->digestData['asset_dues']);
        $alertCount = count($this->digestData['alerts']);
        $yesterdayTotal = (int) ($this->digestData['yesterday_spending']['total'] ?? 0);

        $summaryParts = [];
        if ($yesterdayTotal > 0) {
            $summaryParts[] = 'kemarin ' . Money::format($yesterdayTotal);
        }
        if ($billCount > 0) {
            $summaryParts[] = "{$billCount} tagihan";
        }
        if ($taskCount > 0) {
            $summaryParts[] = "{$taskCount} tugas";
        }
        if ($assetCount > 0) {
            $summaryParts[] = "{$assetCount} perawatan aset";
        }
        if ($alertCount > 0) {
            $summaryParts[] = "{$alertCount} peringatan";
        }

        $body = ! empty($summaryParts)
            ? 'Ringkasan hari ini: ' . implode(', ', $summaryParts) . '.'
            : 'Selamat pagi! Semua aman — belum ada tagihan, tugas, atau perawatan aset yang jatuh tempo hari ini.';

        return [
            'type' => 'daily_digest',
            'household_id' => $this->household->id,
            'title' => __('Ringkasan Pagi Keluarga') . " ({$this->digestData['date']})",
            'body' => $body,
            'url' => '/',
            'data' => $this->digestData,
        ];
    }

    public function toWebPush(User $notifiable, Notification $notification): WebPushMessage
    {
        $dbData = $this->toDatabase($notifiable);

        return (new WebPushMessage())
            ->title($dbData['title'])
            ->body($dbData['body'])
            ->action(__('Buka Beranda'), 'view_dashboard')
            ->data(['url' => '/'])
            ->options(['TTL' => 43200]); // 12 hours
    }

    public function toTelegram(User $notifiable): string
    {
        return self::formatTelegramMessage($this->household, $this->digestData);
    }

    /**
     * @param array<string, mixed> $digestData
     */
    public static function formatTelegramMessage(Household $household, array $digestData): string
    {
        $date = e((string) ($digestData['date'] ?? ''));
        $hName = e($household->name);

        $lines = [
            "☀️ <b>Ringkasan Pagi — {$hName}</b>",
            "<i>{$date}</i>",
        ];

        // 1. Previous-day spending recap
        $yesterday = $digestData['yesterday_spending'] ?? null;
        if (is_array($yesterday)) {
            $yTotal = (int) ($yesterday['total'] ?? 0);
            $yCount = (int) ($yesterday['count'] ?? 0);
            $lines[] = '';
            $lines[] = '⏪ <b>Pengeluaran Kemarin:</b> <code>' . e(Money::format($yTotal)) . "</code> ({$yCount} transaksi)";
            $byCat = (array) ($yesterday['by_category'] ?? []);
            foreach (array_slice($byCat, 0, 4, true) as $catName => $catAmount) {
                $lines[] = '  • ' . e((string) $catName) . ': <code>' . e(Money::format((int) $catAmount)) . '</code>';
            }
        }

        // 2. Monthly budget % per category
        $budgets = (array) ($digestData['budget_summary'] ?? []);
        if (! empty($budgets)) {
            $lines[] = '';
            $lines[] = '📊 <b>Progres Budget Periode Ini:</b>';
            foreach (array_slice($budgets, 0, 6) as $row) {
                $pct = (float) ($row['percentage'] ?? 0.0);
                $badge = $pct >= 100.0 ? '🔴' : ($pct >= 80.0 ? '⚠️' : '🟢');
                $filled = (int) round(max(0.0, min(100.0, $pct)) / 100.0 * 8);
                $bar = str_repeat('▓', $filled) . str_repeat('░', max(0, 8 - $filled));
                $lines[] = "{$badge} <b>" . e((string) $row['name']) . "</b> — {$pct}%\n    <code>{$bar}</code> "
                    . e(Money::format((int) $row['spent'])) . ' / ' . e(Money::format((int) $row['limit']));
            }
        }

        // 3. Due bills
        $dueBills = (array) ($digestData['due_bills'] ?? []);
        if (! empty($dueBills)) {
            $lines[] = '';
            $lines[] = '💳 <b>Tagihan Jatuh Tempo:</b>';
            foreach ($dueBills as $bill) {
                $status = ! empty($bill['is_overdue']) ? '🔴 Terlambat' : '🟠 Hari ini';
                $lines[] = '• ' . e((string) $bill['name']) . ': <code>' . e(Money::format((int) $bill['amount'])) . "</code> ({$status})";
            }
        }

        // 4. Tasks
        $tasks = (array) ($digestData['tasks'] ?? []);
        if (! empty($tasks)) {
            $lines[] = '';
            $lines[] = '📋 <b>Tugas Hari Ini:</b>';
            foreach ($tasks as $task) {
                $status = ! empty($task['is_overdue']) ? '🔴 Terlambat' : 'Hari ini';
                $lines[] = '• ' . e((string) $task['title']) . " <i>({$status})</i>";
            }
        }

        // 5. Asset maintenance & docs
        $assets = (array) ($digestData['asset_dues'] ?? []);
        if (! empty($assets)) {
            $lines[] = '';
            $lines[] = '🛠️ <b>Perawatan &amp; Dokumen Aset:</b>';
            foreach ($assets as $asset) {
                $status = ! empty($asset['is_overdue']) ? '🔴 Terlambat' : 'Jatuh tempo';
                $lines[] = '• ' . e((string) $asset['title']) . ' (' . e((string) $asset['type']) . ") — {$status}";
            }
        }

        // 6. Alerts
        $alerts = (array) ($digestData['alerts'] ?? []);
        if (! empty($alerts)) {
            $lines[] = '';
            $lines[] = '🔔 <b>Peringatan:</b>';
            foreach ($alerts as $alert) {
                $lines[] = '• <b>' . e((string) $alert['title']) . '</b>: ' . e((string) $alert['message']);
            }
        }

        if (empty($dueBills) && empty($tasks) && empty($assets) && empty($alerts)) {
            $lines[] = '';
            $lines[] = '✨ <b>Selamat pagi! Semua aman</b> — belum ada tagihan, tugas, atau perawatan aset yang jatuh tempo hari ini.';
        }

        $lines[] = '';
        $lines[] = '<i>Ketik <code>/menu</code> untuk detail saldo, budget &amp; belanja.</i>';

        return implode("\n", $lines);
    }

    public function toMail(User $notifiable): MailMessage
    {
        $date = $this->digestData['date'];
        $mail = (new MailMessage())
            ->subject("[Family Hub] Ringkasan Pagi Keluarga - {$date}")
            ->greeting("Halo {$notifiable->name},")
            ->line("Berikut ringkasan agenda dan status penting rumah tangga {$this->household->name} untuk hari ini ({$date}):");

        if (! empty($this->digestData['yesterday_spending']) && $this->digestData['yesterday_spending']['total'] > 0) {
            $yTotal = Money::format($this->digestData['yesterday_spending']['total']);
            $yCount = $this->digestData['yesterday_spending']['count'];
            $mail->line("**⏪ Pengeluaran Kemarin:** {$yTotal} ({$yCount} transaksi)");
        }

        if (! empty($this->digestData['budget_summary'])) {
            $mail->line('**📊 Progres Budget Periode Ini:**');
            foreach (array_slice($this->digestData['budget_summary'], 0, 6) as $row) {
                $spent = Money::format((int) $row['spent']);
                $limit = Money::format((int) $row['limit']);
                $mail->line("- {$row['name']}: {$spent} / {$limit} ({$row['percentage']}%)");
            }
        }

        if (! empty($this->digestData['due_bills'])) {
            $mail->line('**💳 Tagihan & Kewajiban Keuangan:**');
            foreach ($this->digestData['due_bills'] as $bill) {
                $status = $bill['is_overdue'] ? '⚠️ Terlambat' : 'Jatuh tempo hari ini';
                $formattedAmount = 'Rp ' . number_format($bill['amount'], 0, ',', '.');
                $mail->line("- {$bill['name']}: {$formattedAmount} ({$status})");
            }
        }

        if (! empty($this->digestData['tasks'])) {
            $mail->line('**📋 Tugas Rumah Tangga Hari Ini:**');
            foreach ($this->digestData['tasks'] as $task) {
                $status = $task['is_overdue'] ? '⚠️ Terlambat' : 'Hari ini';
                $mail->line("- {$task['title']} [Prioritas: {$task['priority']}] ({$status})");
            }
        }

        if (! empty($this->digestData['asset_dues'])) {
            $mail->line('**🛠️ Pemeliharaan & Dokumen Aset:**');
            foreach ($this->digestData['asset_dues'] as $asset) {
                $status = $asset['is_overdue'] ? '⚠️ Terlambat' : 'Jatuh tempo';
                $mail->line("- {$asset['title']} ({$asset['type']}) - {$status}");
            }
        }

        if (! empty($this->digestData['alerts'])) {
            $mail->line('**🔔 Peringatan Penting:**');
            foreach ($this->digestData['alerts'] as $alert) {
                $mail->line("- **{$alert['title']}**: {$alert['message']}");
            }
        }

        if (empty($this->digestData['due_bills'])
            && empty($this->digestData['tasks'])
            && empty($this->digestData['asset_dues'])
            && empty($this->digestData['alerts'])) {
            $mail->line('✨ Semua aman! Belum ada tagihan, tugas, atau perawatan aset yang jatuh tempo hari ini.');
        }

        $mail->action('Buka Family Hub', url('/'))
            ->line('Semoga harimu menyenangkan dan produktif bersama keluarga!');

        return $mail;
    }
}
