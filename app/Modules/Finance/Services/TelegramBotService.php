<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Core\Models\Household;
use App\Core\Support\HouseholdContext;
use App\Core\Support\Money;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Events\TransactionDeleted;
use App\Modules\Finance\Events\TransactionRecorded;
use App\Modules\Finance\Jobs\ProcessTelegramReceiptJob;
use App\Modules\Finance\Models\Account;
use App\Modules\Finance\Models\Category;
use App\Modules\Finance\Models\TelegramLink;
use App\Modules\Finance\Models\Transaction;
use App\Modules\Finance\Services\Telegram\TelegramFinanceReportService;
use App\Modules\Finance\Services\Telegram\TelegramOrganizerHandler;
use App\Modules\Organizer\Enums\NoteType;
use App\Modules\Organizer\Models\Note;
use App\Modules\Organizer\Models\NoteCategory;
use App\Modules\Organizer\Models\NoteLink;
use App\Modules\Organizer\Services\NoteCategorySeeder;
use App\Modules\Organizer\Services\NoteLinkInspector;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

final class TelegramBotService
{
    private const DRAFT_TTL_MINUTES = 15;

    private const UNDO_WINDOW_MINUTES = 15;

    private string $botToken;

    private string $apiUrl;

    private string $botUsername;

    public function __construct(
        private readonly NaturalExpenseParser $parser,
        private readonly ReceiptOcrService $ocrService,
        private readonly CategorySuggestionService $categorySuggester,
        private readonly AccountBalanceService $balanceService,
        private readonly HouseholdContext $context,
        private readonly TelegramFinanceReportService $reports,
        private readonly TelegramOrganizerHandler $organizer,
    ) {
        $this->botToken = (string) config('telegram.bot_token', '');
        $this->apiUrl = (string) config('telegram.api_url', 'https://api.telegram.org/bot') . $this->botToken;
        $this->botUsername = ltrim((string) config('telegram.bot_username', 'FamilyHubBot'), '@');
    }

    /**
     * Send HTML-formatted message to Telegram chat.
     *
     * @param array<string, mixed>|null $replyMarkup
     * @return array<string, mixed>|null
     */
    public function sendMessage(int|string $chatId, string $text, ?array $replyMarkup = null): ?array
    {
        if ($this->botToken === '') {
            return null;
        }

        $payload = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
        ];

        if ($replyMarkup !== null) {
            $payload['reply_markup'] = json_encode($replyMarkup);
        }

        try {
            $response = Http::timeout(10)->post("{$this->apiUrl}/sendMessage", $payload);
            if (! $response->successful()) {
                Log::warning('Telegram sendMessage failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }

            return $response->json();
        } catch (Throwable $e) {
            Log::error('Telegram sendMessage error: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Edit HTML-formatted message text.
     *
     * @param array<string, mixed>|null $replyMarkup
     * @return array<string, mixed>|null
     */
    public function editMessageText(int|string $chatId, int $messageId, string $text, ?array $replyMarkup = null): ?array
    {
        if ($this->botToken === '') {
            return null;
        }

        $payload = [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $text,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
        ];

        if ($replyMarkup !== null) {
            $payload['reply_markup'] = json_encode($replyMarkup);
        }

        try {
            $response = Http::timeout(10)->post("{$this->apiUrl}/editMessageText", $payload);
            if (! $response->successful()) {
                Log::warning('Telegram editMessageText failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }

            return $response->json();
        } catch (Throwable $e) {
            Log::error('Telegram editMessageText error: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Answer callback query.
     *
     * @return array<string, mixed>|null
     */
    public function answerCallbackQuery(string $callbackQueryId, ?string $text = null, bool $showAlert = false): ?array
    {
        if ($this->botToken === '') {
            return null;
        }

        $payload = [
            'callback_query_id' => $callbackQueryId,
            'show_alert' => $showAlert,
        ];

        if ($text !== null) {
            $payload['text'] = $text;
        }

        try {
            $response = Http::timeout(10)->post("{$this->apiUrl}/answerCallbackQuery", $payload);

            return $response->json();
        } catch (Throwable $e) {
            Log::error('Telegram answerCallbackQuery error: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Get updates for long-polling.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getUpdates(int $offset = 0, int $limit = 100, int $timeout = 20): array
    {
        if ($this->botToken === '') {
            return [];
        }

        try {
            $response = Http::timeout($timeout + 5)->get("{$this->apiUrl}/getUpdates", [
                'offset' => $offset,
                'limit' => $limit,
                'timeout' => $timeout,
            ]);

            if ($response->successful()) {
                return (array) ($response->json('result') ?? []);
            }
        } catch (Throwable $e) {
            Log::error('Telegram getUpdates error: ' . $e->getMessage());
        }

        return [];
    }

    /**
     * Register webhook URL with Telegram Bot API.
     *
     * @return array<string, mixed>|null
     */
    public function setWebhook(string $url, ?string $secretToken = null): ?array
    {
        if ($this->botToken === '') {
            return null;
        }

        $payload = [
            'url' => $url,
            'allowed_updates' => ['message', 'callback_query'],
        ];
        if ($secretToken !== null && $secretToken !== '') {
            $payload['secret_token'] = $secretToken;
        }

        try {
            $response = Http::timeout(10)->post("{$this->apiUrl}/setWebhook", $payload);

            return $response->json();
        } catch (Throwable $e) {
            Log::error('Telegram setWebhook error: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function deleteWebhook(bool $dropPendingUpdates = false): ?array
    {
        if ($this->botToken === '') {
            return null;
        }

        try {
            $response = Http::timeout(10)->post("{$this->apiUrl}/deleteWebhook", [
                'drop_pending_updates' => $dropPendingUpdates,
            ]);

            return $response->json();
        } catch (Throwable $e) {
            Log::error('Telegram deleteWebhook error: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getWebhookInfo(): ?array
    {
        if ($this->botToken === '') {
            return null;
        }

        try {
            $response = Http::timeout(10)->get("{$this->apiUrl}/getWebhookInfo");

            return $response->json();
        } catch (Throwable $e) {
            Log::error('Telegram getWebhookInfo error: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Register slash command menu shown in Telegram's "/" button.
     *
     * @param list<array{command: string, description: string}>|null $commands
     * @return array<string, mixed>|null
     */
    public function setMyCommands(?array $commands = null): ?array
    {
        if ($this->botToken === '') {
            return null;
        }

        try {
            $response = Http::timeout(10)->post("{$this->apiUrl}/setMyCommands", [
                'commands' => $commands ?? self::defaultBotCommands(),
            ]);

            return $response->json();
        } catch (Throwable $e) {
            Log::error('Telegram setMyCommands error: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * @return list<array{command: string, description: string}>
     */
    public static function defaultBotCommands(): array
    {
        return [
            ['command' => 'menu', 'description' => 'Menu utama keuangan & organizer'],
            ['command' => 'saldo', 'description' => 'Ringkasan saldo akun'],
            ['command' => 'hariini', 'description' => 'Pengeluaran hari ini'],
            ['command' => 'kemarin', 'description' => 'Rekap pengeluaran kemarin'],
            ['command' => 'budget', 'description' => 'Anggaran & persentase terpakai'],
            ['command' => 'alokasi', 'description' => 'Alokasi keuangan periode ini'],
            ['command' => 'periode', 'description' => 'Arus kas & rata-rata harian periode'],
            ['command' => 'tagihan', 'description' => 'Tagihan jatuh tempo 7 hari'],
            ['command' => 'terakhir', 'description' => '5 transaksi terakhir'],
            ['command' => 'catat', 'description' => 'Catat pengeluaran cepat'],
            ['command' => 'masuk', 'description' => 'Catat pemasukan'],
            ['command' => 'transfer', 'description' => 'Catat transfer antar akun'],
            ['command' => 'undo', 'description' => 'Batalkan transaksi terakhir'],
            ['command' => 'beli', 'description' => 'Tambah item ke daftar belanja'],
            ['command' => 'belanja', 'description' => 'Lihat daftar belanja aktif'],
            ['command' => 'tugas', 'description' => 'Lihat atau tambah tugas'],
            ['command' => 'akun', 'description' => 'Pilih akun default pribadi'],
            ['command' => 'linkgrup', 'description' => 'Hubungkan grup keluarga ini'],
            ['command' => 'help', 'description' => 'Panduan lengkap bot'],
        ];
    }

    /**
     * Download Telegram file to a local temporary path.
     */
    public function downloadTelegramFile(string $fileId): ?string
    {
        if ($this->botToken === '') {
            return null;
        }

        try {
            $res = Http::timeout(10)->get("{$this->apiUrl}/getFile", ['file_id' => $fileId]);
            if (! $res->successful()) {
                return null;
            }

            $filePath = $res->json('result.file_path');
            if (empty($filePath)) {
                return null;
            }

            $downloadUrl = "https://api.telegram.org/file/bot{$this->botToken}/{$filePath}";
            $tempPath = sys_get_temp_dir() . '/tg_receipt_' . uniqid('', true) . '.jpg';

            $fileResponse = Http::timeout(25)->get($downloadUrl);
            if (! $fileResponse->successful()) {
                return null;
            }

            file_put_contents($tempPath, $fileResponse->body());

            return $tempPath;
        } catch (Throwable $e) {
            Log::error('Telegram downloadFile error: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Main dispatcher for incoming Telegram updates with update_id deduplication.
     *
     * @param array<string, mixed> $update
     * @return array{status: string, message: string}
     */
    public function handleUpdate(array $update): array
    {
        $updateId = $update['update_id'] ?? null;
        if ($updateId !== null && is_numeric($updateId)) {
            $dedupKey = 'tg:update:' . (int) $updateId;
            if (! Cache::add($dedupKey, true, 3600)) {
                return ['status' => 'duplicate', 'message' => 'Duplicate update ignored.'];
            }
        }

        if (isset($update['callback_query'])) {
            return $this->handleCallbackQuery((array) $update['callback_query']);
        }

        if (isset($update['message'])) {
            return $this->handleMessage((array) $update['message']);
        }

        return ['status' => 'ignored', 'message' => 'No recognized update payload.'];
    }

    /**
     * Executed asynchronously by ProcessTelegramReceiptJob to run Tesseract OCR off the web worker.
     *
     * @return array{status: string, message: string}
     */
    public function processReceiptPhoto(
        TelegramLink $link,
        int|string $chatId,
        ?int $statusMessageId,
        string $fileId,
        ?string $caption = null,
    ): array {
        $tempPath = $this->downloadTelegramFile($fileId);
        if ($tempPath === null || ! file_exists($tempPath)) {
            $this->replyOrEdit($chatId, $statusMessageId, '❌ Gagal mengunduh file foto dari Telegram.');

            return ['status' => 'error', 'message' => 'File download failed.'];
        }

        try {
            $ocrResult = $this->ocrService->scan($tempPath);
        } catch (Throwable $e) {
            Log::error('Telegram OCR scan error: ' . $e->getMessage());
            $this->replyOrEdit($chatId, $statusMessageId, '❌ Terjadi kesalahan saat memindai struk. Silakan catat manual dengan teks.');

            return ['status' => 'error', 'message' => $e->getMessage()];
        } finally {
            if (file_exists($tempPath)) {
                @unlink($tempPath);
            }
        }

        $household = $link->household;
        if ($household === null) {
            return ['status' => 'error', 'message' => 'Missing household.'];
        }

        $tz = $household->timezone ?: 'Asia/Jakarta';
        $captionHints = ($caption !== null && trim($caption) !== '')
            ? $this->parser->parseCaptionHints($household, $caption, $link->default_account_id)
            : ['amount' => null, 'account_id' => null, 'account_name' => null, 'occurred_on' => null, 'note' => null];

        $payee = $ocrResult['payee'] ?: ($captionHints['note'] ?: 'Struk Belanja');
        $amount = $captionHints['amount'] ?? ($ocrResult['amount'] ?? 0);

        if ($amount <= 0) {
            $safePayee = e($payee);
            $this->replyOrEdit(
                $chatId,
                $statusMessageId,
                "⚠️ <b>OCR selesai tetapi nominal tidak terbaca dengan jelas.</b>\n"
                . "Merchant: <b>{$safePayee}</b>\n\n"
                . "Silakan catat manual (contoh: <code>{$safePayee} 50rb</code>) atau kirim ulang foto dengan caption nominal."
            );

            return ['status' => 'ocr_no_amount', 'message' => 'OCR amount not detected.'];
        }

        $account = null;
        if ($captionHints['account_id'] !== null) {
            $account = Account::query()
                ->where('household_id', $household->id)
                ->where('id', $captionHints['account_id'])
                ->first();
        }
        if ($account === null && $link->default_account_id !== null) {
            $account = Account::query()
                ->where('household_id', $household->id)
                ->where('id', $link->default_account_id)
                ->whereNull('archived_at')
                ->first();
        }
        if ($account === null) {
            $account = Account::query()
                ->where('household_id', $household->id)
                ->whereNull('archived_at')
                ->orderBy('sort_order')
                ->first();
        }

        $category = $this->categorySuggester->suggestCategory($household, $payee, TransactionType::Expense);
        if ($category === null) {
            $category = Category::query()
                ->where('household_id', $household->id)
                ->where('type', 'expense')
                ->whereNull('archived_at')
                ->orderBy('sort_order')
                ->first();
        }

        $occurredOn = $captionHints['occurred_on']
            ?? $ocrResult['occurred_on']
            ?? CarbonImmutable::now($tz);

        $confidencePct = (int) round($ocrResult['confidence'] * 100);

        $draft = [
            'type' => TransactionType::Expense->value,
            'amount' => (int) $amount,
            'payee' => $payee,
            'account_id' => $account?->id,
            'account_name' => $account !== null ? $account->name : 'Belum ada akun',
            'to_account_id' => null,
            'to_account_name' => null,
            'category_id' => $category?->id,
            'category_name' => $category !== null ? $category->name : 'Umum',
            'occurred_on' => $occurredOn->toDateString(),
            'note' => $captionHints['note'] !== null ? 'Struk Telegram: ' . $captionHints['note'] : 'Dicatat via Telegram OCR',
            'ocr_confidence' => $confidencePct,
        ];

        $draftId = $link->setDraft($draft, $chatId, self::DRAFT_TTL_MINUTES);
        $draft['draft_id'] = $draftId;

        $this->replyOrEdit(
            $chatId,
            $statusMessageId,
            $this->formatDraftPreview($draft),
            $this->draftKeyboard($draft, $draftId)
        );

        return ['status' => 'draft_created', 'message' => 'Receipt draft created.'];
    }

    /**
     * @param array<string, mixed> $callbackQuery
     * @return array{status: string, message: string}
     */
    private function handleCallbackQuery(array $callbackQuery): array
    {
        $queryId = (string) ($callbackQuery['id'] ?? '');
        $fromId = (string) ($callbackQuery['from']['id'] ?? '');
        $data = (string) ($callbackQuery['data'] ?? '');
        $message = (array) ($callbackQuery['message'] ?? []);
        $chat = (array) ($message['chat'] ?? []);
        $chatId = $chat['id'] ?? $fromId;
        $chatType = (string) ($chat['type'] ?? 'private');
        $messageId = isset($message['message_id']) ? (int) $message['message_id'] : null;

        $link = TelegramLink::query()->with(['household', 'user'])->where('telegram_chat_id', $fromId)->first();
        if ($link === null || $link->household === null || $link->user === null) {
            $this->answerCallbackQuery($queryId, 'Akun Anda belum terhubung ke Family Hub.', true);

            return ['status' => 'unlinked', 'message' => 'Account not linked.'];
        }

        // Enforce household group boundary on group callbacks
        if (in_array($chatType, ['group', 'supergroup'], true)
            && $link->household->telegram_group_chat_id !== (string) $chatId) {
            $this->answerCallbackQuery($queryId, 'Grup ini tidak terhubung dengan keluarga Anda.', true);

            return ['status' => 'group_unlinked', 'message' => 'Group mismatch on callback.'];
        }

        // Menu hub callbacks
        if (str_starts_with($data, 'menu:')) {
            return $this->handleMenuCallback($queryId, $chatId, $messageId, $link, substr($data, 5));
        }

        // Default account selection callbacks
        if (str_starts_with($data, 'accdef:')) {
            return $this->handleSetDefaultAccountCallback($queryId, $chatId, $messageId, $link, substr($data, 7));
        }

        // Backward-compatible legacy callback data
        if ($data === 'cancel_tx') {
            return $this->cancelDraft($queryId, $chatId, $messageId, $link, null);
        }
        if ($data === 'confirm_tx') {
            return $this->confirmDraft($queryId, $chatId, $messageId, $link, null);
        }

        // Structured draft & undo callbacks: tx:<action>:<id>[:<value>]
        if (str_starts_with($data, 'tx:')) {
            $parts = explode(':', $data);
            $action = $parts[1] ?? '';
            $targetId = $parts[2] ?? '';
            $extra = $parts[3] ?? '';

            return match ($action) {
                'ok' => $this->confirmDraft($queryId, $chatId, $messageId, $link, $targetId),
                'no' => $this->cancelDraft($queryId, $chatId, $messageId, $link, $targetId),
                'acc' => $this->showAccountPicker($queryId, $chatId, $messageId, $link, $targetId),
                'setacc' => $this->applyDraftAccount($queryId, $chatId, $messageId, $link, $targetId, $extra),
                'cat' => $this->showCategoryPicker($queryId, $chatId, $messageId, $link, $targetId),
                'setcat' => $this->applyDraftCategory($queryId, $chatId, $messageId, $link, $targetId, $extra),
                'date' => $this->toggleDraftDate($queryId, $chatId, $messageId, $link, $targetId),
                'back' => $this->renderDraftBack($queryId, $chatId, $messageId, $link, $targetId),
                'undo' => $this->handleUndoTransaction($queryId, $chatId, $messageId, $link, $targetId),
                default => ['status' => 'unknown', 'message' => 'Unknown tx callback action.'],
            };
        }

        $this->answerCallbackQuery($queryId);

        return ['status' => 'unknown', 'message' => 'Unknown callback action.'];
    }

    /**
     * @param array<string, mixed> $message
     * @return array{status: string, message: string}
     */
    private function handleMessage(array $message): array
    {
        $chat = (array) ($message['chat'] ?? []);
        $chatId = $chat['id'] ?? null;
        $chatType = (string) ($chat['type'] ?? 'private');
        $chatTitle = isset($chat['title']) ? (string) $chat['title'] : null;
        $fromId = (string) ($message['from']['id'] ?? $chatId);
        $username = isset($message['from']['username']) ? (string) $message['from']['username'] : null;
        $text = trim((string) ($message['text'] ?? ''));
        $caption = trim((string) ($message['caption'] ?? ''));
        $hasPhoto = ! empty($message['photo']);

        if ($chatId === null) {
            return ['status' => 'ignored', 'message' => 'Missing chat ID.'];
        }

        $isGroup = in_array($chatType, ['group', 'supergroup'], true);

        // Normalize command (handles /saldo@FamilyHubBot -> /saldo)
        [$command, $args] = $this->parseCommand($text);

        // Group chat gating: strict triggers + explicit household binding
        if ($isGroup) {
            if ($command === '/linkgrup') {
                return $this->handleLinkGroupCommand($chatId, $chatTitle, $fromId);
            }
            if ($command === '/unlinkgrup') {
                return $this->handleUnlinkGroupCommand($chatId, $fromId);
            }

            $groupHousehold = Household::query()
                ->where('telegram_group_chat_id', (string) $chatId)
                ->first();

            if ($groupHousehold === null) {
                return ['status' => 'group_unlinked', 'message' => 'Unlinked group ignored.'];
            }

            $isMention = $this->containsBotMention($text) || $this->containsBotMention($caption);
            $isReplyToBot = (bool) ($message['reply_to_message']['from']['is_bot'] ?? false);
            $isPhotoCommand = $hasPhoto && (preg_match('/^\/(?:catat|expense|struk|simpan|vault|catatan)(?:@[A-Za-z0-9_]+)?\b/i', $caption) || $isMention || $isReplyToBot);

            if ($command === null && ! $isMention && ! $isReplyToBot && ! $isPhotoCommand) {
                return ['status' => 'group_ignored', 'message' => 'Casual group message ignored.'];
            }

            // Strip @BotUsername mention when invoked via mention
            if ($isMention && $command === null) {
                $text = $this->stripBotMention($text);
                [$command, $args] = $this->parseCommand($text);
            }

            $link = TelegramLink::query()
                ->with(['household', 'user'])
                ->where('telegram_chat_id', $fromId)
                ->where('household_id', $groupHousehold->id)
                ->first();

            if ($link === null) {
                $this->sendMessage(
                    $chatId,
                    '🔒 Akun Telegram Anda belum terhubung ke keluarga <b>' . e($groupHousehold->name) . '</b>. Hubungkan terlebih dahulu lewat DM bot (<code>/start &lt;kode&gt;</code>).'
                );

                return ['status' => 'unlinked', 'message' => 'Group sender not linked to household.'];
            }

            return $this->dispatchAuthenticatedMessage($chatId, $link, $command, $args, $text, $caption, $hasPhoto ? (array) $message['photo'] : []);
        }

        // Private DM commands available before linking
        if ($command === '/start') {
            return $this->handleStartCommand($chatId, $fromId, $username, $args);
        }

        if ($command === '/help' || $command === '/bantuan') {
            $this->sendHelpMessage($chatId);

            return ['status' => 'help_sent', 'message' => 'Help message sent.'];
        }

        $link = TelegramLink::query()
            ->with(['household', 'user'])
            ->where('telegram_chat_id', $fromId)
            ->first();

        if ($link === null || $link->household === null || $link->user === null) {
            $this->sendMessage(
                $chatId,
                "👋 <b>Halo! Akun Telegram Anda belum terhubung ke Family Hub.</b>\n\n"
                . "Untuk menghubungkannya:\n"
                . "1. Buka web Family Hub → <b>Pengaturan</b> → <b>Profil &amp; Keamanan</b>\n"
                . "2. Tekan tombol <b>Hubungkan Akun Telegram</b> untuk membuat kode 6-digit\n"
                . '3. Kirim <code>/start &lt;kode&gt;</code> ke bot ini.'
            );

            return ['status' => 'unlinked', 'message' => 'User not linked.'];
        }

        return $this->dispatchAuthenticatedMessage($chatId, $link, $command, $args, $text, $caption, $hasPhoto ? (array) $message['photo'] : []);
    }

    /**
     * @param array<int, array<string, mixed>> $photos
     * @return array{status: string, message: string}
     */
    private function dispatchAuthenticatedMessage(
        int|string $chatId,
        TelegramLink $link,
        ?string $command,
        string $args,
        string $text,
        string $caption,
        array $photos,
    ): array {
        $household = $link->household;
        $user = $link->user;

        // 0. Save to Vault (/simpan, /vault, /catatan) — supports text, links, Google Maps & photos
        if (in_array($command, ['/simpan', '/vault', '/catatan'], true)) {
            return $this->handleSaveToVault($chatId, $link, $args, $photos);
        }

        if (! empty($photos) && preg_match('/^\/(?:simpan|vault|catatan)(?:@[A-Za-z0-9_]+)?\s*(.*)$/is', $caption, $capMatch) === 1) {
            return $this->handleSaveToVault($chatId, $link, trim($capMatch[1]), $photos);
        }

        // 1. Photo Receipt -> enqueue OCR job so web worker isn't blocked
        if (! empty($photos)) {
            return $this->enqueuePhotoReceipt($chatId, $link, $photos, $caption);
        }

        // 2. Slash Commands
        if ($command !== null) {
            switch ($command) {
                case '/menu':
                    $menu = $this->reports->formatMenu($household);
                    $this->sendMessage($chatId, $menu['text'], $menu['keyboard']);

                    return ['status' => 'menu_sent', 'message' => 'Menu sent.'];

                case '/help':
                case '/bantuan':
                    $this->sendHelpMessage($chatId);

                    return ['status' => 'help_sent', 'message' => 'Help sent.'];

                case '/unlink':
                    $link->update([
                        'telegram_chat_id' => null,
                        'telegram_username' => null,
                        'default_account_id' => null,
                    ]);
                    $link->clearDraft();
                    $this->sendMessage($chatId, '🔌 <b>Akun Telegram berhasil diputuskan dari Family Hub.</b>');

                    return ['status' => 'unlinked', 'message' => 'Account unlinked.'];

                case '/saldo':
                case '/balance':
                    $this->sendMessage($chatId, $this->reports->formatSaldo($household));

                    return ['status' => 'saldo_sent', 'message' => 'Account balances sent.'];

                case '/hariini':
                case '/today':
                    $this->sendMessage($chatId, $this->reports->formatHariIni($household));

                    return ['status' => 'hariini_sent', 'message' => 'Today expenses sent.'];

                case '/kemarin':
                case '/yesterday':
                    $this->sendMessage($chatId, $this->reports->formatKemarin($household));

                    return ['status' => 'kemarin_sent', 'message' => 'Yesterday expenses sent.'];

                case '/budget':
                case '/anggaran':
                    $this->sendMessage($chatId, $this->reports->formatBudget($household));

                    return ['status' => 'budget_sent', 'message' => 'Budget summary sent.'];

                case '/alokasi':
                    $this->sendMessage($chatId, $this->reports->formatAlokasi($household));

                    return ['status' => 'alokasi_sent', 'message' => 'Allocation summary sent.'];

                case '/periode':
                    $this->sendMessage($chatId, $this->reports->formatPeriode($household));

                    return ['status' => 'periode_sent', 'message' => 'Period cashflow sent.'];

                case '/tagihan':
                    $this->sendMessage($chatId, $this->reports->formatTagihan($household));

                    return ['status' => 'tagihan_sent', 'message' => 'Upcoming bills sent.'];

                case '/terakhir':
                    $this->sendMessage($chatId, $this->reports->formatTerakhir($household));

                    return ['status' => 'terakhir_sent', 'message' => 'Recent transactions sent.'];

                case '/akun':
                    return $this->sendDefaultAccountPicker($chatId, $link);

                case '/undo':
                    return $this->handleUndoCommand($chatId, $link);

                case '/catat':
                    if ($args === '') {
                        $this->sendMessage($chatId, "💸 Contoh: <code>/catat kopi 25rb bca</code> atau <code>/catat ayam 2 porsi 40rb kemarin</code>");

                        return ['status' => 'invalid_input', 'message' => 'Empty /catat args.'];
                    }

                    return $this->handleTextTransaction($chatId, $link, $args, TransactionType::Expense);

                case '/masuk':
                    if ($args === '') {
                        $this->sendMessage($chatId, '💵 Contoh: <code>/masuk gaji 5jt bni</code> atau <code>/masuk bonus 500rb</code>');

                        return ['status' => 'invalid_input', 'message' => 'Empty /masuk args.'];
                    }

                    return $this->handleTextTransaction($chatId, $link, $args, TransactionType::Income);

                case '/tf':
                case '/transfer':
                    if ($args === '') {
                        $this->sendMessage($chatId, '🔄 Contoh: <code>/transfer 500rb bni ke gopay</code>');

                        return ['status' => 'invalid_input', 'message' => 'Empty /transfer args.'];
                    }

                    return $this->handleTextTransaction($chatId, $link, $args, TransactionType::Transfer);

                case '/beli':
                    $res = $this->organizer->handleAddShoppingItem($household, $user, $args);
                    $this->sendMessage($chatId, $res['reply']);

                    return ['status' => $res['status'], 'message' => $res['message']];

                case '/belanja':
                    $this->sendMessage($chatId, $this->organizer->formatShoppingList($household));

                    return ['status' => 'shopping_listed', 'message' => 'Shopping list sent.'];

                case '/tugas':
                    $res = $this->organizer->handleTaskCommand($household, $user, $args);
                    $this->sendMessage($chatId, $res['reply']);

                    return ['status' => $res['status'], 'message' => $res['message']];

                case '/simpan':
                case '/vault':
                case '/catatan':
                    return $this->handleSaveToVault($chatId, $link, $args, $photos);

                case '/linkgrup':
                case '/unlinkgrup':
                    $this->sendMessage($chatId, 'ℹ️ Perintah ini dijalankan di dalam <b>grup Telegram keluarga</b> tempat bot sudah ditambahkan.');

                    return ['status' => 'ignored', 'message' => 'Group command invoked in DM.'];

                default:
                    $this->sendMessage($chatId, '❓ Perintah tidak dikenali. Ketik <code>/menu</code> atau <code>/help</code> untuk melihat daftar perintah.');

                    return ['status' => 'unknown_command', 'message' => 'Unknown command.'];
            }
        }

        // 3. Natural Language Transaction (Expense / Income / Transfer)
        return $this->handleTextTransaction($chatId, $link, $text, null);
    }

    /**
     * @return array{status: string, message: string}
     */
    private function handleStartCommand(int|string $chatId, string $fromId, ?string $username, string $code): array
    {
        $code = trim($code);

        if ($code !== '') {
            $rateKey = 'tg-link-attempt:' . $fromId;
            if (RateLimiter::tooManyAttempts($rateKey, 5)) {
                $seconds = RateLimiter::availableIn($rateKey);
                $this->sendMessage($chatId, "⏳ Terlalu banyak percobaan kode verifikasi. Coba lagi dalam {$seconds} detik.");

                return ['status' => 'rate_limited', 'message' => 'Link code rate limited.'];
            }

            $link = TelegramLink::query()
                ->with(['user', 'household'])
                ->where('link_code', $code)
                ->where('link_code_expires_at', '>=', now())
                ->first();

            if ($link !== null) {
                RateLimiter::clear($rateKey);

                DB::transaction(function () use ($link, $fromId, $username): void {
                    // Detach chat ID from any previous link to prevent UNIQUE constraint failure
                    TelegramLink::query()
                        ->where('telegram_chat_id', $fromId)
                        ->where('id', '!=', $link->id)
                        ->update([
                            'telegram_chat_id' => null,
                            'telegram_username' => null,
                        ]);

                    $link->update([
                        'telegram_chat_id' => $fromId,
                        'telegram_username' => $username,
                        'link_code' => null,
                        'link_code_expires_at' => null,
                    ]);
                });

                $userName = e($link->user->name);
                $householdName = e($link->household->name);

                $welcome = "🎉 <b>Selamat Datang di Family Hub Bot!</b>\n\n"
                    . "Akun Telegram Anda berhasil terhubung dengan <b>{$userName}</b> di keluarga <b>{$householdName}</b>.\n\n"
                    . "Mulai cepat:\n"
                    . "• Pengeluaran: <code>kopi 25rb</code> atau <code>bensin 50.000 bca</code>\n"
                    . "• Pemasukan: <code>+gaji 5jt bni</code>\n"
                    . "• Transfer: <code>tf 500rb bni ke gopay</code>\n"
                    . "• Struk OCR: kirim langsung <b>foto struk belanja</b>\n"
                    . "• Belanja &amp; Tugas: <code>/beli telur 2 kg</code> · <code>/tugas servis AC besok</code>\n\n"
                    . 'Ketik <code>/menu</code> untuk membuka menu interaktif.';

                $this->sendMessage($chatId, $welcome);

                return ['status' => 'linked', 'message' => 'Successfully linked account.'];
            }

            RateLimiter::hit($rateKey, 300);
            $this->sendMessage($chatId, '⚠️ <b>Kode verifikasi tidak valid atau sudah kadaluarsa.</b> Silakan buat kode baru di Pengaturan Family Hub.');

            return ['status' => 'invalid_code', 'message' => 'Invalid or expired link code.'];
        }

        $existing = TelegramLink::query()->where('telegram_chat_id', $fromId)->first();
        if ($existing !== null) {
            $this->sendMessage(
                $chatId,
                "✅ <b>Akun Anda sudah terhubung ke Family Hub.</b>\n\n"
                . 'Ketik transaksi (contoh: <code>makan siang 35k</code>) atau ketik <code>/menu</code>.'
            );

            return ['status' => 'already_linked', 'message' => 'Account already linked.'];
        }

        $this->sendMessage(
            $chatId,
            "👋 <b>Halo! Akun Telegram Anda belum terhubung ke Family Hub.</b>\n\n"
            . 'Buka web Family Hub → Pengaturan → Profil &amp; Keamanan untuk membuat kode 6-digit, lalu kirim: <code>/start &lt;kode&gt;</code>'
        );

        return ['status' => 'unlinked', 'message' => 'Missing link code.'];
    }

    /**
     * @return array{status: string, message: string}
     */
    private function handleLinkGroupCommand(int|string $chatId, ?string $chatTitle, string $fromId): array
    {
        $link = TelegramLink::query()
            ->with(['household'])
            ->where('telegram_chat_id', $fromId)
            ->first();

        if ($link === null || $link->household === null) {
            $this->sendMessage($chatId, '🔒 Hubungkan akun Telegram pribadi Anda dulu lewat DM bot sebelum menautkan grup keluarga.');

            return ['status' => 'unlinked', 'message' => 'User must link DM first.'];
        }

        $existingOwner = Household::query()
            ->where('telegram_group_chat_id', (string) $chatId)
            ->where('id', '!=', $link->household->id)
            ->first();

        if ($existingOwner !== null) {
            $this->sendMessage($chatId, '⚠️ Grup ini sudah terhubung dengan keluarga lain.');

            return ['status' => 'group_conflict', 'message' => 'Group linked to another household.'];
        }

        $household = $link->household;
        $household->update([
            'telegram_group_chat_id' => (string) $chatId,
            'telegram_group_title' => $chatTitle !== null && $chatTitle !== '' ? mb_substr($chatTitle, 0, 150) : 'Grup Keluarga',
        ]);

        $hName = e($household->name);
        $this->sendMessage(
            $chatId,
            "✅ <b>Grup berhasil terhubung dengan keluarga {$hName}!</b>\n\n"
            . "Di grup ini bot hanya merespons perintah eksplisit (<code>/catat</code>, <code>/masuk</code>, <code>/transfer</code>, <code>/beli</code>, <code>/tugas</code>, <code>/menu</code>, <code>/budget</code>, <code>/saldo</code>), @mention, atau foto dengan caption <code>/catat</code>.\n\n"
            . 'Atur tujuan Ringkasan Pagi (DM / Grup / Keduanya) di <b>Pengaturan → Keluarga &amp; Anggota</b>.'
        );

        return ['status' => 'group_linked', 'message' => 'Household group linked.'];
    }

    /**
     * @return array{status: string, message: string}
     */
    private function handleUnlinkGroupCommand(int|string $chatId, string $fromId): array
    {
        $link = TelegramLink::query()
            ->with(['household'])
            ->where('telegram_chat_id', $fromId)
            ->first();

        if ($link === null || $link->household === null || $link->household->telegram_group_chat_id !== (string) $chatId) {
            return ['status' => 'group_unlinked', 'message' => 'Group not linked to user household.'];
        }

        $link->household->update([
            'telegram_group_chat_id' => null,
            'telegram_group_title' => null,
        ]);

        $this->sendMessage($chatId, '🔌 <b>Grup keluarga berhasil diputuskan dari Family Hub.</b>');

        return ['status' => 'group_unlinked', 'message' => 'Household group unlinked.'];
    }

    /**
     * @param array<int, array<string, mixed>> $photos
     * @return array{status: string, message: string}
     */
    private function handleSaveToVault(int|string $chatId, TelegramLink $link, string $rawArgs, array $photos): array
    {
        $household = $link->household;
        $user = $link->user;
        $rawArgs = trim($rawArgs);

        if ($rawArgs === '' && empty($photos)) {
            $this->sendMessage(
                $chatId,
                "📝 <b>Simpan ke Vault Catatan</b>\nContoh:\n"
                . "• <code>/simpan #resep Rendang https://youtube.com/...</code>\n"
                . "• <code>/simpan Kopi Tuku https://maps.app.goo.gl/...</code>\n"
                . '• Kirim foto dengan caption <code>/simpan #tempat Menu resto</code>'
            );

            return ['status' => 'invalid_input', 'message' => 'Empty /simpan args.'];
        }

        $inspector = app(NoteLinkInspector::class);
        $urls = $inspector->extractUrls($rawArgs);
        $inspectedLinks = [];
        foreach ($urls as $url) {
            try {
                $inspectedLinks[] = $inspector->inspect($url, false);
            } catch (Throwable) {
                continue;
            }
        }

        // Parse optional #kategori hashtag
        $categoryHint = null;
        $cleanText = $rawArgs;
        if (preg_match('/#([\pL\pN_-]+)/u', $cleanText, $tagMatch) === 1) {
            $categoryHint = Str::slug($tagMatch[1]);
            $cleanText = trim((string) str_replace($tagMatch[0], '', $cleanText));
        }

        // Remove URLs from title/body text
        foreach ($urls as $url) {
            $cleanText = trim((string) str_replace($url, '', $cleanText));
        }
        $cleanText = trim((string) preg_replace('/\s+/u', ' ', $cleanText));

        $result = $this->context->runInContext($household, function () use ($household, $user, $categoryHint, $cleanText, $inspectedLinks, $photos): array {
            app(NoteCategorySeeder::class)->ensureDefaults($household);
            $categories = NoteCategory::query()
                ->where('household_id', $household->id)
                ->get();

            $category = null;
            if ($categoryHint !== null) {
                $category = $categories->first(static function (NoteCategory $c) use ($categoryHint): bool {
                    return str_contains($c->slug, $categoryHint) || str_contains(Str::slug($c->name), $categoryHint);
                });
            }

            $hasMaps = collect($inspectedLinks)->contains('kind', 'google_maps');
            if ($category === null && $hasMaps) {
                $category = $categories->firstWhere('slug', 'tempat-wisata');
            }
            if ($category === null) {
                $category = $categories->firstWhere('slug', 'lainnya');
            }

            $title = $cleanText !== ''
                ? Str::limit($cleanText, 120, '')
                : ($hasMaps ? 'Lokasi Google Maps' : 'Catatan Telegram');

            $note = Note::create([
                'household_id' => $household->id,
                'category_id' => $category?->id,
                'created_by' => $user->id,
                'last_edited_by' => $user->id,
                'type' => NoteType::Text,
                'title' => $title,
                'body' => $cleanText !== '' ? $cleanText : null,
                'color' => $hasMaps ? 'green' : 'default',
                'is_pinned' => false,
                'is_favorite' => false,
                'is_private' => false,
            ]);

            $order = 1;
            foreach ($inspectedLinks as $info) {
                NoteLink::create([
                    'household_id' => $household->id,
                    'note_id' => $note->id,
                    'url' => $info['url'],
                    'title' => $info['title'],
                    'kind' => $info['kind'],
                    'latitude' => $info['latitude'],
                    'longitude' => $info['longitude'],
                    'sort_order' => $order++,
                ]);
            }

            $attachedPhoto = false;
            if (! empty($photos)) {
                $largestPhoto = end($photos);
                $fileId = isset($largestPhoto['file_id']) ? (string) $largestPhoto['file_id'] : '';
                if ($fileId !== '') {
                    $tempPath = $this->downloadTelegramFile($fileId);
                    if ($tempPath !== null && is_file($tempPath)) {
                        try {
                            if ((int) filesize($tempPath) <= 10 * 1024 * 1024) {
                                $note->addMedia($tempPath)
                                    ->usingFileName('tg-vault-' . Str::lower(Str::random(8)) . '.jpg')
                                    ->usingName('Foto Telegram')
                                    ->toMediaCollection('attachments', 'note_media');
                                $attachedPhoto = true;
                            }
                        } catch (Throwable) {
                            // Keep the note even if media fails to attach
                        } finally {
                            @unlink($tempPath);
                        }
                    }
                }
            }

            return [
                'note' => $note,
                'category_name' => $category !== null ? $category->name : 'Lainnya',
                'link_count' => count($inspectedLinks),
                'attached_photo' => $attachedPhoto,
            ];
        });

        /** @var Note $note */
        $note = $result['note'];
        $url = rtrim((string) config('app.url'), '/') . "/organizer/notes/{$note->id}";
        $details = ["Kategori: <b>" . e($result['category_name']) . '</b>'];
        if ($result['link_count'] > 0) {
            $details[] = "{$result['link_count']} link";
        }
        if ($result['attached_photo']) {
            $details[] = '1 foto';
        }

        $this->sendMessage(
            $chatId,
            "🗂️ <b>Tersimpan ke Vault Catatan!</b>\n"
            . '<b>' . e($note->title ?: 'Catatan') . "</b>\n"
            . implode(' · ', $details) . "\n"
            . "<a href=\"{$url}\">Buka di Family Hub ↗</a>"
        );

        return ['status' => 'note_saved', 'message' => "Note {$note->id} saved to vault."];
    }

    /**
     * @param array<int, array<string, mixed>> $photos
     * @return array{status: string, message: string}
     */
    private function enqueuePhotoReceipt(int|string $chatId, TelegramLink $link, array $photos, string $caption): array
    {
        $largestPhoto = end($photos);
        $fileId = isset($largestPhoto['file_id']) ? (string) $largestPhoto['file_id'] : '';

        if ($fileId === '') {
            $this->sendMessage($chatId, '❌ Gagal membaca ID foto struk dari Telegram.');

            return ['status' => 'error', 'message' => 'Missing file ID.'];
        }

        $statusResponse = $this->sendMessage($chatId, '⏳ <b>Struk diterima — sedang dipindai OCR lokal ODROID...</b>');
        $statusMessageId = isset($statusResponse['result']['message_id']) ? (int) $statusResponse['result']['message_id'] : null;

        ProcessTelegramReceiptJob::dispatch(
            $link->id,
            (string) $chatId,
            $statusMessageId,
            $fileId,
            $caption !== '' ? $caption : null,
        );

        return ['status' => 'ocr_queued', 'message' => 'Receipt OCR job dispatched.'];
    }

    /**
     * @return array{status: string, message: string}
     */
    private function handleTextTransaction(
        int|string $chatId,
        TelegramLink $link,
        string $text,
        ?TransactionType $forcedType,
    ): array {
        $household = $link->household;
        $result = $this->parser->parse($household, $text, $link->default_account_id, $forcedType);

        if (! $result['is_valid']) {
            $err = e($result['error_message'] ?? 'Format tidak dikenali');
            $msg = "❌ <b>{$err}</b>\n\n"
                . "Contoh pencatatan:\n"
                . "• Pengeluaran: <code>kopi 25rb</code> / <code>ayam 2 porsi 40rb kemarin bca</code>\n"
                . "• Pemasukan: <code>+gaji 5jt bni</code> / <code>/masuk bonus 500rb</code>\n"
                . "• Transfer: <code>tf 500rb bni ke gopay</code>\n\n"
                . 'Ketik <code>/menu</code> untuk melihat semua fitur.';

            $this->sendMessage($chatId, $msg);

            return ['status' => 'invalid_input', 'message' => $result['error_message'] ?? 'Invalid input'];
        }

        if ($result['account_id'] === null) {
            $this->sendMessage(
                $chatId,
                '⚠️ <b>Belum ada akun keuangan aktif di Family Hub.</b> Tambahkan minimal 1 akun di web Family Hub terlebih dahulu.'
            );

            return ['status' => 'no_account', 'message' => 'Household has no active accounts.'];
        }

        $draft = [
            'type' => $result['type']->value,
            'amount' => $result['amount'],
            'payee' => $result['payee'],
            'account_id' => $result['account_id'],
            'account_name' => $result['account_name'],
            'to_account_id' => $result['to_account_id'],
            'to_account_name' => $result['to_account_name'],
            'category_id' => $result['category_id'],
            'category_name' => $result['category_name'] ?? ($result['type'] === TransactionType::Transfer ? 'Transfer' : 'Umum'),
            'occurred_on' => $result['occurred_on']->toDateString(),
            'note' => 'Dicatat via Telegram Bot',
        ];

        $draftId = $link->setDraft($draft, $chatId, self::DRAFT_TTL_MINUTES);
        $draft['draft_id'] = $draftId;

        $this->sendMessage(
            $chatId,
            $this->formatDraftPreview($draft),
            $this->draftKeyboard($draft, $draftId)
        );

        return ['status' => 'draft_created', 'message' => 'Draft created successfully.'];
    }

    /**
     * @param array<string, mixed> $draft
     */
    private function formatDraftPreview(array $draft): string
    {
        $type = TransactionType::tryFrom((string) ($draft['type'] ?? 'expense')) ?? TransactionType::Expense;
        $header = match ($type) {
            TransactionType::Income => '💵 <b>Konfirmasi Pemasukan</b>',
            TransactionType::Transfer => '🔄 <b>Konfirmasi Transfer</b>',
            TransactionType::Expense => isset($draft['ocr_confidence'])
                ? '🧾 <b>Hasil Pindai Struk (OCR)</b>'
                : '💸 <b>Konfirmasi Pengeluaran</b>',
        };

        $payee = e((string) ($draft['payee'] ?? $type->label()));
        $formatted = e(Money::format((int) ($draft['amount'] ?? 0)));
        $accountName = e((string) ($draft['account_name'] ?? 'Belum dipilih'));
        $date = e((string) ($draft['occurred_on'] ?? ''));

        $lines = [$header, ''];
        $lines[] = "• <b>Keperluan:</b> {$payee}";
        $lines[] = "• <b>Nominal:</b> <code>{$formatted}</code>";

        if ($type === TransactionType::Transfer) {
            $toAccount = e((string) ($draft['to_account_name'] ?? '-'));
            $lines[] = "• <b>Akun:</b> {$accountName} → {$toAccount}";
        } else {
            $categoryName = e((string) ($draft['category_name'] ?? 'Umum'));
            $lines[] = "• <b>Akun:</b> {$accountName}";
            $lines[] = "• <b>Kategori:</b> {$categoryName}";
        }

        $lines[] = "• <b>Tanggal:</b> {$date}";

        if (isset($draft['ocr_confidence'])) {
            $lines[] = "• <b>Akurasi OCR:</b> {$draft['ocr_confidence']}%";
        }

        $lines[] = '';
        $lines[] = 'Simpan transaksi ini? <i>(berlaku 15 menit)</i>';

        return implode("\n", $lines);
    }

    /**
     * @param array<string, mixed> $draft
     * @return array<string, mixed>
     */
    private function draftKeyboard(array $draft, string $draftId): array
    {
        $type = TransactionType::tryFrom((string) ($draft['type'] ?? 'expense')) ?? TransactionType::Expense;

        $rows = [
            [
                ['text' => '✅ Simpan', 'callback_data' => "tx:ok:{$draftId}"],
                ['text' => '❌ Batal', 'callback_data' => "tx:no:{$draftId}"],
            ],
        ];

        if ($type === TransactionType::Transfer) {
            $rows[] = [
                ['text' => '📅 Ubah Tgl (Hari Ini/Kemarin)', 'callback_data' => "tx:date:{$draftId}"],
            ];
        } else {
            $rows[] = [
                ['text' => '🏦 Akun', 'callback_data' => "tx:acc:{$draftId}"],
                ['text' => '🏷️ Kategori', 'callback_data' => "tx:cat:{$draftId}"],
                ['text' => '📅 Tgl', 'callback_data' => "tx:date:{$draftId}"],
            ];
        }

        return ['inline_keyboard' => $rows];
    }

    /**
     * @return array{status: string, message: string}
     */
    private function confirmDraft(string $queryId, int|string $chatId, ?int $messageId, TelegramLink $link, ?string $draftId): array
    {
        if (! $link->hasActiveDraft($draftId, $chatId)) {
            $this->answerCallbackQuery($queryId, 'Draft transaksi ini sudah kadaluarsa atau tergantikan.', true);
            if ($messageId !== null) {
                $this->editMessageText($chatId, $messageId, '⚠️ <b>Draft transaksi sudah kadaluarsa atau tergantikan.</b>');
            }

            return ['status' => 'expired', 'message' => 'Draft expired or superseded.'];
        }

        $draft = (array) $link->pending_draft;
        $type = TransactionType::tryFrom((string) ($draft['type'] ?? 'expense')) ?? TransactionType::Expense;
        $accountId = isset($draft['account_id']) ? (string) $draft['account_id'] : '';
        $toAccountId = isset($draft['to_account_id']) ? (string) $draft['to_account_id'] : null;

        if ($accountId === '' || ($type === TransactionType::Transfer && ($toAccountId === null || $toAccountId === ''))) {
            $this->answerCallbackQuery($queryId, 'Akun transaksi belum lengkap. Pilih akun terlebih dahulu.', true);

            return ['status' => 'no_account', 'message' => 'Draft missing account.'];
        }

        $household = $link->household;
        $user = $link->user;
        $tz = $household->timezone ?: 'Asia/Jakarta';

        /** @var Transaction $savedTx */
        $savedTx = $this->context->runInContext($household, function () use ($household, $user, $draft, $type, $accountId, $toAccountId, $tz): Transaction {
            $amount = (int) ($draft['amount'] ?? 0);
            $categoryId = $type === TransactionType::Transfer ? null : ($draft['category_id'] ?? null);
            $payee = isset($draft['payee']) ? (string) $draft['payee'] : null;
            $occurredOn = CarbonImmutable::parse((string) ($draft['occurred_on'] ?? CarbonImmutable::now($tz)->toDateString()), $tz);

            $category = $categoryId !== null ? Category::find($categoryId) : null;
            $allocation = $type === TransactionType::Expense ? $category?->default_allocation : null;

            return DB::transaction(function () use ($household, $user, $type, $amount, $accountId, $toAccountId, $category, $allocation, $payee, $occurredOn, $draft): Transaction {
                $tx = new Transaction();
                $tx->household_id = $household->id;
                $tx->type = $type;
                $tx->account_id = $accountId;
                $tx->to_account_id = $type === TransactionType::Transfer ? $toAccountId : null;
                $tx->category_id = $category?->id;
                $tx->amount = $amount;
                $tx->occurred_on = $occurredOn;
                $tx->payee = $payee;
                $tx->note = (string) ($draft['note'] ?? 'Dicatat via Telegram Bot');
                $tx->source_type = 'telegram';
                $tx->allocation = $allocation;
                $tx->created_by = $user->id;
                $tx->save();

                $txId = $tx->id;
                DB::afterCommit(function () use ($accountId, $toAccountId, $txId): void {
                    if ($toAccountId !== null) {
                        $this->balanceService->bustCache($accountId, $toAccountId);
                    } else {
                        $this->balanceService->bustCache($accountId);
                    }

                    TransactionRecorded::dispatch($txId);
                });

                return $tx;
            });
        });

        $link->recordLastSavedTransaction($savedTx->id);
        $link->clearDraft();
        $this->answerCallbackQuery($queryId, 'Berhasil disimpan!');

        $formatted = e(Money::format((int) $savedTx->amount));
        $payee = e((string) ($draft['payee'] ?? $type->label()));
        $accountName = e((string) ($draft['account_name'] ?? 'Akun'));
        $date = e((string) ($draft['occurred_on'] ?? ''));

        $lines = [
            '✅ <b>Transaksi Berhasil Disimpan!</b>',
            '',
            "• <b>Jenis:</b> " . e($type->label()),
            "• <b>Keperluan:</b> {$payee}",
            "• <b>Nominal:</b> <code>{$formatted}</code>",
        ];

        if ($type === TransactionType::Transfer) {
            $lines[] = "• <b>Akun:</b> {$accountName} → " . e((string) ($draft['to_account_name'] ?? '-'));
        } else {
            $lines[] = "• <b>Akun:</b> {$accountName}";
            $lines[] = '• <b>Kategori:</b> ' . e((string) ($draft['category_name'] ?? 'Umum'));
        }
        $lines[] = "• <b>Tanggal:</b> {$date}";

        $undoKeyboard = [
            'inline_keyboard' => [
                [
                    ['text' => '↩️ Batalkan (Undo)', 'callback_data' => "tx:undo:{$savedTx->id}"],
                ],
            ],
        ];

        if ($messageId !== null) {
            $this->editMessageText($chatId, $messageId, implode("\n", $lines), $undoKeyboard);
        }

        return ['status' => 'saved', 'message' => 'Transaction successfully saved.'];
    }

    /**
     * @return array{status: string, message: string}
     */
    private function cancelDraft(string $queryId, int|string $chatId, ?int $messageId, TelegramLink $link, ?string $draftId): array
    {
        if ($draftId !== null && $link->pending_draft_id !== null && $link->pending_draft_id !== $draftId) {
            $this->answerCallbackQuery($queryId, 'Draft ini sudah tidak aktif.', true);

            return ['status' => 'expired', 'message' => 'Stale cancel ignored.'];
        }

        $link->clearDraft();
        $this->answerCallbackQuery($queryId, 'Pencatatan dibatalkan.');
        if ($messageId !== null) {
            $this->editMessageText($chatId, $messageId, '❌ <b>Pencatatan transaksi dibatalkan.</b>');
        }

        return ['status' => 'cancelled', 'message' => 'Transaction cancelled.'];
    }

    /**
     * @return array{status: string, message: string}
     */
    private function showAccountPicker(string $queryId, int|string $chatId, ?int $messageId, TelegramLink $link, string $draftId): array
    {
        if (! $link->hasActiveDraft($draftId, $chatId)) {
            $this->answerCallbackQuery($queryId, 'Draft sudah kadaluarsa.', true);

            return ['status' => 'expired', 'message' => 'Draft expired.'];
        }

        $accounts = Account::query()
            ->where('household_id', $link->household_id)
            ->whereNull('archived_at')
            ->orderBy('sort_order')
            ->get();

        $rows = [];
        foreach ($accounts->chunk(2) as $pair) {
            $row = [];
            foreach ($pair as $acc) {
                $row[] = [
                    'text' => $acc->name,
                    'callback_data' => "tx:setacc:{$draftId}:{$acc->id}",
                ];
            }
            $rows[] = $row;
        }
        $rows[] = [['text' => '⬅️ Kembali', 'callback_data' => "tx:back:{$draftId}"]];

        $this->answerCallbackQuery($queryId);
        if ($messageId !== null) {
            $this->editMessageText($chatId, $messageId, '🏦 <b>Pilih akun untuk transaksi ini:</b>', ['inline_keyboard' => $rows]);
        }

        return ['status' => 'picker_shown', 'message' => 'Account picker shown.'];
    }

    /**
     * @return array{status: string, message: string}
     */
    private function applyDraftAccount(string $queryId, int|string $chatId, ?int $messageId, TelegramLink $link, string $draftId, string $accountId): array
    {
        if (! $link->hasActiveDraft($draftId, $chatId)) {
            $this->answerCallbackQuery($queryId, 'Draft sudah kadaluarsa.', true);

            return ['status' => 'expired', 'message' => 'Draft expired.'];
        }

        $account = Account::query()
            ->where('household_id', $link->household_id)
            ->where('id', $accountId)
            ->whereNull('archived_at')
            ->first();

        if ($account === null) {
            $this->answerCallbackQuery($queryId, 'Akun tidak ditemukan.', true);

            return ['status' => 'error', 'message' => 'Account not found.'];
        }

        $draft = (array) $link->pending_draft;
        $draft['account_id'] = $account->id;
        $draft['account_name'] = $account->name;
        $link->setDraft($draft, $chatId, self::DRAFT_TTL_MINUTES);

        $this->answerCallbackQuery($queryId, "Akun diubah ke {$account->name}");
        if ($messageId !== null) {
            $this->editMessageText($chatId, $messageId, $this->formatDraftPreview($draft), $this->draftKeyboard($draft, $draftId));
        }

        return ['status' => 'draft_updated', 'message' => 'Draft account updated.'];
    }

    /**
     * @return array{status: string, message: string}
     */
    private function showCategoryPicker(string $queryId, int|string $chatId, ?int $messageId, TelegramLink $link, string $draftId): array
    {
        if (! $link->hasActiveDraft($draftId, $chatId)) {
            $this->answerCallbackQuery($queryId, 'Draft sudah kadaluarsa.', true);

            return ['status' => 'expired', 'message' => 'Draft expired.'];
        }

        $draft = (array) $link->pending_draft;
        $type = ($draft['type'] ?? 'expense') === TransactionType::Income->value ? 'income' : 'expense';

        $categories = Category::query()
            ->where('household_id', $link->household_id)
            ->where('type', $type)
            ->whereNull('archived_at')
            ->orderByRaw('parent_id IS NULL')
            ->orderBy('sort_order')
            ->take(14)
            ->get();

        $rows = [];
        foreach ($categories->chunk(2) as $pair) {
            $row = [];
            foreach ($pair as $cat) {
                $row[] = [
                    'text' => $cat->name,
                    'callback_data' => "tx:setcat:{$draftId}:{$cat->id}",
                ];
            }
            $rows[] = $row;
        }
        $rows[] = [['text' => '⬅️ Kembali', 'callback_data' => "tx:back:{$draftId}"]];

        $this->answerCallbackQuery($queryId);
        if ($messageId !== null) {
            $this->editMessageText($chatId, $messageId, '🏷️ <b>Pilih kategori transaksi:</b>', ['inline_keyboard' => $rows]);
        }

        return ['status' => 'picker_shown', 'message' => 'Category picker shown.'];
    }

    /**
     * @return array{status: string, message: string}
     */
    private function applyDraftCategory(string $queryId, int|string $chatId, ?int $messageId, TelegramLink $link, string $draftId, string $categoryId): array
    {
        if (! $link->hasActiveDraft($draftId, $chatId)) {
            $this->answerCallbackQuery($queryId, 'Draft sudah kadaluarsa.', true);

            return ['status' => 'expired', 'message' => 'Draft expired.'];
        }

        $category = Category::query()
            ->where('household_id', $link->household_id)
            ->where('id', $categoryId)
            ->whereNull('archived_at')
            ->first();

        if ($category === null) {
            $this->answerCallbackQuery($queryId, 'Kategori tidak ditemukan.', true);

            return ['status' => 'error', 'message' => 'Category not found.'];
        }

        $draft = (array) $link->pending_draft;
        $draft['category_id'] = $category->id;
        $draft['category_name'] = $category->name;
        $link->setDraft($draft, $chatId, self::DRAFT_TTL_MINUTES);

        $this->answerCallbackQuery($queryId, "Kategori diubah ke {$category->name}");
        if ($messageId !== null) {
            $this->editMessageText($chatId, $messageId, $this->formatDraftPreview($draft), $this->draftKeyboard($draft, $draftId));
        }

        return ['status' => 'draft_updated', 'message' => 'Draft category updated.'];
    }

    /**
     * @return array{status: string, message: string}
     */
    private function toggleDraftDate(string $queryId, int|string $chatId, ?int $messageId, TelegramLink $link, string $draftId): array
    {
        if (! $link->hasActiveDraft($draftId, $chatId)) {
            $this->answerCallbackQuery($queryId, 'Draft sudah kadaluarsa.', true);

            return ['status' => 'expired', 'message' => 'Draft expired.'];
        }

        $tz = $link->household->timezone ?: 'Asia/Jakarta';
        $today = CarbonImmutable::now($tz)->toDateString();
        $yesterday = CarbonImmutable::now($tz)->subDay()->toDateString();

        $draft = (array) $link->pending_draft;
        $newDate = (($draft['occurred_on'] ?? $today) === $today) ? $yesterday : $today;
        $draft['occurred_on'] = $newDate;
        $link->setDraft($draft, $chatId, self::DRAFT_TTL_MINUTES);

        $this->answerCallbackQuery($queryId, "Tanggal diubah ke {$newDate}");
        if ($messageId !== null) {
            $this->editMessageText($chatId, $messageId, $this->formatDraftPreview($draft), $this->draftKeyboard($draft, $draftId));
        }

        return ['status' => 'draft_updated', 'message' => 'Draft date toggled.'];
    }

    /**
     * @return array{status: string, message: string}
     */
    private function renderDraftBack(string $queryId, int|string $chatId, ?int $messageId, TelegramLink $link, string $draftId): array
    {
        if (! $link->hasActiveDraft($draftId, $chatId)) {
            $this->answerCallbackQuery($queryId, 'Draft sudah kadaluarsa.', true);

            return ['status' => 'expired', 'message' => 'Draft expired.'];
        }

        $draft = (array) $link->pending_draft;
        $this->answerCallbackQuery($queryId);
        if ($messageId !== null) {
            $this->editMessageText($chatId, $messageId, $this->formatDraftPreview($draft), $this->draftKeyboard($draft, $draftId));
        }

        return ['status' => 'draft_shown', 'message' => 'Draft preview restored.'];
    }

    /**
     * @return array{status: string, message: string}
     */
    private function handleUndoCommand(int|string $chatId, TelegramLink $link): array
    {
        if ($link->last_saved_transaction_id === null) {
            $this->sendMessage($chatId, 'ℹ️ Tidak ada transaksi Telegram terbaru yang bisa dibatalkan.');

            return ['status' => 'undo_unavailable', 'message' => 'No recent Telegram transaction.'];
        }

        return $this->performUndo($chatId, null, null, $link, $link->last_saved_transaction_id);
    }

    /**
     * @return array{status: string, message: string}
     */
    private function handleUndoTransaction(string $queryId, int|string $chatId, ?int $messageId, TelegramLink $link, string $txId): array
    {
        return $this->performUndo($chatId, $messageId, $queryId, $link, $txId);
    }

    /**
     * @return array{status: string, message: string}
     */
    private function performUndo(
        int|string $chatId,
        ?int $messageId,
        ?string $queryId,
        TelegramLink $link,
        string $txId,
    ): array {
        $household = $link->household;

        $result = $this->context->runInContext($household, function () use ($household, $link, $txId): array {
            $tx = Transaction::query()
                ->where('household_id', $household->id)
                ->where('id', $txId)
                ->where('created_by', $link->user_id)
                ->where('source_type', 'telegram')
                ->first();

            if ($tx === null) {
                return ['ok' => false, 'reason' => 'Transaksi tidak ditemukan atau sudah dibatalkan.'];
            }

            if ($tx->created_at !== null && $tx->created_at->diffInMinutes(now()) > self::UNDO_WINDOW_MINUTES) {
                return ['ok' => false, 'reason' => 'Batas waktu undo (15 menit) sudah lewat. Hapus manual melalui web Family Hub.'];
            }

            $accountId = $tx->account_id;
            $toAccountId = $tx->to_account_id;
            $plannedItemId = $tx->planned_item_id;
            $categoryId = $tx->category_id;
            $payee = $tx->payee ?: $tx->type->label();
            $amount = (int) $tx->amount;

            DB::transaction(function () use ($tx, $accountId, $toAccountId, $plannedItemId, $categoryId): void {
                $txId = $tx->id;
                $tx->delete();

                DB::afterCommit(function () use ($txId, $accountId, $toAccountId, $plannedItemId, $categoryId): void {
                    if ($toAccountId !== null) {
                        $this->balanceService->bustCache($accountId, $toAccountId);
                    } else {
                        $this->balanceService->bustCache($accountId);
                    }
                    TransactionDeleted::dispatch($txId, $accountId, $toAccountId, $plannedItemId, $categoryId);
                });
            });

            return ['ok' => true, 'payee' => $payee, 'amount' => $amount];
        });

        if (! $result['ok']) {
            if ($queryId !== null) {
                $this->answerCallbackQuery($queryId, (string) $result['reason'], true);
            } else {
                $this->sendMessage($chatId, '⚠️ ' . e((string) $result['reason']));
            }

            return ['status' => 'undo_rejected', 'message' => (string) $result['reason']];
        }

        if ($link->last_saved_transaction_id === $txId) {
            $link->update([
                'last_saved_transaction_id' => null,
                'last_saved_at' => null,
            ]);
        }

        $msg = '↩️ <b>Transaksi Dibatalkan (Undo)</b>' . "\n"
            . '• ' . e((string) $result['payee']) . ' — <code>' . e(Money::format((int) $result['amount'])) . '</code>';

        if ($queryId !== null) {
            $this->answerCallbackQuery($queryId, 'Transaksi berhasil dibatalkan.');
        }

        $this->replyOrEdit($chatId, $messageId, $msg);

        return ['status' => 'undone', 'message' => 'Transaction undone.'];
    }

    /**
     * @return array{status: string, message: string}
     */
    private function sendDefaultAccountPicker(int|string $chatId, TelegramLink $link, ?int $messageId = null): array
    {
        $accounts = Account::query()
            ->where('household_id', $link->household_id)
            ->whereNull('archived_at')
            ->orderBy('sort_order')
            ->get();

        if ($accounts->isEmpty()) {
            $this->replyOrEdit($chatId, $messageId, '⚠️ Belum ada akun keuangan aktif di Family Hub.');

            return ['status' => 'empty', 'message' => 'No accounts available.'];
        }

        $rows = [];
        foreach ($accounts->chunk(2) as $pair) {
            $row = [];
            foreach ($pair as $acc) {
                $prefix = $link->default_account_id === $acc->id ? '✅ ' : '';
                $row[] = [
                    'text' => $prefix . $acc->name,
                    'callback_data' => "accdef:{$acc->id}",
                ];
            }
            $rows[] = $row;
        }

        $currentName = $link->defaultAccount !== null ? e($link->defaultAccount->name) : 'Otomatis (akun pertama)';
        $text = "⚙️ <b>Akun Default Pribadi</b>\n"
            . "Saat ini: <b>{$currentName}</b>\n\n"
            . 'Pilih akun yang otomatis dipakai ketika Anda tidak menyebut nama akun saat mencatat:';

        $this->replyOrEdit($chatId, $messageId, $text, ['inline_keyboard' => $rows]);

        return ['status' => 'account_picker_sent', 'message' => 'Default account picker sent.'];
    }

    /**
     * @return array{status: string, message: string}
     */
    private function handleSetDefaultAccountCallback(
        string $queryId,
        int|string $chatId,
        ?int $messageId,
        TelegramLink $link,
        string $accountId,
    ): array {
        $account = Account::query()
            ->where('household_id', $link->household_id)
            ->where('id', $accountId)
            ->whereNull('archived_at')
            ->first();

        if ($account === null) {
            $this->answerCallbackQuery($queryId, 'Akun tidak ditemukan.', true);

            return ['status' => 'error', 'message' => 'Account not found.'];
        }

        $link->update(['default_account_id' => $account->id]);
        $this->answerCallbackQuery($queryId, "Akun default disetel ke {$account->name}");
        $this->replyOrEdit($chatId, $messageId, '✅ Akun default pribadi Anda sekarang: <b>' . e($account->name) . '</b>');

        return ['status' => 'default_account_set', 'message' => 'Default account updated.'];
    }

    /**
     * @return array{status: string, message: string}
     */
    private function handleMenuCallback(
        string $queryId,
        int|string $chatId,
        ?int $messageId,
        TelegramLink $link,
        string $action,
    ): array {
        $household = $link->household;
        $this->answerCallbackQuery($queryId);

        if ($action === 'akun') {
            return $this->sendDefaultAccountPicker($chatId, $link);
        }

        if ($action === 'help') {
            $this->sendHelpMessage($chatId);

            return ['status' => 'help_sent', 'message' => 'Help sent from menu.'];
        }

        $text = match ($action) {
            'saldo' => $this->reports->formatSaldo($household),
            'hariini' => $this->reports->formatHariIni($household),
            'kemarin' => $this->reports->formatKemarin($household),
            'budget' => $this->reports->formatBudget($household),
            'alokasi' => $this->reports->formatAlokasi($household),
            'periode' => $this->reports->formatPeriode($household),
            'tagihan' => $this->reports->formatTagihan($household),
            'terakhir' => $this->reports->formatTerakhir($household),
            'belanja' => $this->organizer->formatShoppingList($household),
            'tugas' => $this->organizer->formatOpenTasks($household),
            default => null,
        };

        if ($text === null) {
            return ['status' => 'unknown', 'message' => 'Unknown menu action.'];
        }

        $this->sendMessage($chatId, $text);

        return ['status' => "menu_{$action}_sent", 'message' => "Menu {$action} sent."];
    }

    private function sendHelpMessage(int|string $chatId): void
    {
        $help = "🤖 <b>Panduan Family Hub Bot</b>\n\n"
            . "<b>1. Catat Transaksi Cepat:</b>\n"
            . "• Pengeluaran: <code>kopi 25rb</code> · <code>ayam 2 porsi 40rb kemarin bca</code>\n"
            . "• Pemasukan: <code>+gaji 5jt bni</code> · <code>/masuk bonus 500rb</code>\n"
            . "• Transfer: <code>tf 500rb bni ke gopay</code> · <code>/transfer 1jt bca ke kas</code>\n"
            . "• Struk OCR: kirim foto struk (caption opsional: <code>bca</code> / <code>45rb kemarin</code>)\n\n"
            . "<b>2. Menu Keuangan:</b>\n"
            . "• <code>/menu</code> — Buka tombol menu utama\n"
            . "• <code>/saldo</code> — Ringkasan saldo operasional &amp; tabungan\n"
            . "• <code>/hariini</code> &amp; <code>/kemarin</code> — Rekap pengeluaran\n"
            . "• <code>/budget</code> — Persentase pemakaian budget periode ini\n"
            . "• <code>/alokasi</code> — Progres alokasi keuangan periode ini\n"
            . "• <code>/periode</code> — Arus kas &amp; rata-rata belanja harian\n"
            . "• <code>/tagihan</code> — Tagihan jatuh tempo 7 hari ke depan\n"
            . "• <code>/terakhir</code> &amp; <code>/undo</code> — 5 transaksi terakhir &amp; batal cepat\n\n"
            . "<b>3. Organizer Keluarga:</b>\n"
            . "• <code>/beli telur 2 kg, susu 1 liter</code> — Tambah daftar belanja\n"
            . "• <code>/belanja</code> — Lihat daftar belanja aktif\n"
            . "• <code>/tugas</code> / <code>/tugas servis AC besok !penting</code> — Daftar &amp; tambah tugas\n"
            . "• <code>/simpan [#kategori] judul/link/foto</code> — Simpan link, Maps, atau foto ke Vault Catatan\n\n"
            . "<b>4. Pengaturan &amp; Grup:</b>\n"
            . "• <code>/akun</code> — Pilih akun default pribadi\n"
            . "• <code>/linkgrup</code> &amp; <code>/unlinkgrup</code> — Tautkan grup Telegram keluarga\n"
            . '• <code>/unlink</code> — Putuskan akun Telegram';

        $this->sendMessage($chatId, $help);
    }

    /**
     * @param array<string, mixed>|null $replyMarkup
     */
    private function replyOrEdit(int|string $chatId, ?int $messageId, string $text, ?array $replyMarkup = null): void
    {
        if ($messageId !== null) {
            $res = $this->editMessageText($chatId, $messageId, $text, $replyMarkup);
            if ($res !== null && ($res['ok'] ?? false) === true) {
                return;
            }
        }

        $this->sendMessage($chatId, $text, $replyMarkup);
    }

    /**
     * Parse `/command[@bot] args` into `[lowercaseCommand|null, args]`.
     *
     * @return array{0: string|null, 1: string}
     */
    private function parseCommand(string $text): array
    {
        if (! str_starts_with($text, '/')) {
            return [null, $text];
        }

        if (preg_match('/^(\/[a-zA-Z0-9_]+)(?:@([a-zA-Z0-9_]+))?(?:\s+(.*))?$/su', $text, $m)) {
            $mentionedBot = $m[2] ?? '';
            if ($mentionedBot !== '' && $this->botUsername !== '' && strcasecmp($mentionedBot, $this->botUsername) !== 0) {
                // Command addressed to a different bot in a group chat
                return [null, $text];
            }

            return [strtolower($m[1]), trim($m[3] ?? '')];
        }

        return [null, $text];
    }

    private function containsBotMention(string $text): bool
    {
        if ($text === '' || $this->botUsername === '') {
            return false;
        }

        return (bool) preg_match('/@' . preg_quote($this->botUsername, '/') . '\b/i', $text);
    }

    private function stripBotMention(string $text): string
    {
        if ($this->botUsername === '') {
            return trim($text);
        }

        $stripped = preg_replace('/@' . preg_quote($this->botUsername, '/') . '\b/i', '', $text);

        return trim((string) preg_replace('/\s+/', ' ', (string) $stripped));
    }
}
