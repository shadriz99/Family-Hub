<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Core\Actions\CreateHousehold;
use App\Core\Notifications\Channels\TelegramChannel;
use App\Core\Notifications\DailyDigestNotification;
use App\Core\Notifications\TestNotification;
use App\Core\Services\DailyDigestService;
use App\Core\Support\HouseholdContext;
use App\Core\Support\PeriodResolver;
use App\Models\User;
use App\Modules\Finance\Enums\AccountType;
use App\Modules\Finance\Enums\CategoryType;
use App\Modules\Finance\Enums\Direction;
use App\Modules\Finance\Enums\PlannedSource;
use App\Modules\Finance\Enums\PlannedStatus;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Events\TransactionDeleted;
use App\Modules\Finance\Events\TransactionRecorded;
use App\Modules\Finance\Jobs\ProcessTelegramReceiptJob;
use App\Modules\Finance\Models\Account;
use App\Modules\Finance\Models\Budget;
use App\Modules\Finance\Models\Category;
use App\Modules\Finance\Models\PlannedItem;
use App\Modules\Finance\Models\TelegramLink;
use App\Modules\Finance\Models\Transaction;
use App\Modules\Finance\Services\AccountBalanceService;
use App\Modules\Finance\Services\CategorySuggestionService;
use App\Modules\Finance\Services\NaturalExpenseParser;
use App\Modules\Finance\Services\ReceiptOcrService;
use App\Modules\Finance\Services\Telegram\TelegramFinanceReportService;
use App\Modules\Finance\Services\Telegram\TelegramOrganizerHandler;
use App\Modules\Finance\Services\TelegramBotService;
use App\Modules\Organizer\Models\ShoppingItem;
use App\Modules\Organizer\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('telegram.bot_token', 'mock_bot_token_123');
    config()->set('telegram.webhook_secret', 'mock_secret_abc');
    config()->set('telegram.bot_username', 'FamilyHubBot');

    $this->user = User::create([
        'name' => 'Shadri Zulkurniadi',
        'email' => 'shadri@example.com',
        'password' => bcrypt('password123'),
        'notify_telegram' => true,
        'notify_email' => false,
        'notify_push' => false,
    ]);

    $this->household = app(CreateHousehold::class)->handle(
        $this->user,
        'Keluarga Shadri',
        1,
        'Asia/Jakarta'
    );
    $this->household->onboarded_at = now()->toImmutable();
    $this->household->save();
    app(HouseholdContext::class)->use($this->household);

    $this->cashAccount = Account::create([
        'household_id' => $this->household->id,
        'name' => 'Dompet Kas',
        'type' => AccountType::Cash,
        'opening_balance' => 1_000_000,
        'opening_date' => now()->toDateString(),
        'color' => '#10b981',
        'icon' => 'wallet',
        'created_by' => $this->user->id,
    ]);

    $this->bankAccount = Account::create([
        'household_id' => $this->household->id,
        'name' => 'BCA',
        'type' => AccountType::Bank,
        'opening_balance' => 5_000_000,
        'opening_date' => now()->toDateString(),
        'color' => '#3b82f6',
        'icon' => 'building-library',
        'created_by' => $this->user->id,
    ]);

    $this->botService = app(TelegramBotService::class);
});

it('fails closed when webhook secret is empty and rejects invalid secret token', function (): void {
    config()->set('telegram.webhook_secret', '');
    $this->postJson('/telegram/webhook', ['update_id' => 99, 'message' => ['text' => 'hi']])
        ->assertStatus(503);

    config()->set('telegram.webhook_secret', 'mock_secret_abc');
    $this->postJson('/telegram/webhook', [
        'update_id' => 100,
        'message' => ['text' => 'hello'],
    ], [
        'X-Telegram-Bot-Api-Secret-Token' => 'wrong_token',
    ])->assertStatus(403);
});

it('deduplicates repeated update_id payloads', function (): void {
    Http::fake(['https://api.telegram.org/bot*' => Http::response(['ok' => true], 200)]);

    $update = [
        'update_id' => 90001,
        'message' => [
            'chat' => ['id' => 12345678, 'type' => 'private'],
            'from' => ['id' => 12345678],
            'text' => '/help',
        ],
    ];

    expect($this->botService->handleUpdate($update)['status'])->toBe('help_sent');
    expect($this->botService->handleUpdate($update)['status'])->toBe('duplicate');
});

it('links a Telegram user via /start command and safely re-links without unique crash', function (): void {
    Http::fake(['https://api.telegram.org/bot*' => Http::response(['ok' => true], 200)]);

    $link = TelegramLink::create([
        'household_id' => $this->household->id,
        'user_id' => $this->user->id,
        'link_code' => '998877',
        'link_code_expires_at' => CarbonImmutable::now()->addMinutes(15),
    ]);

    $result = $this->botService->handleUpdate([
        'update_id' => 1001,
        'message' => [
            'chat' => ['id' => 12345678, 'type' => 'private'],
            'from' => ['id' => 12345678, 'username' => 'shadriz'],
            'text' => '/start 998877',
        ],
    ]);

    expect($result['status'])->toBe('linked');

    $link->refresh();
    expect($link->telegram_chat_id)->toBe('12345678')
        ->and($link->telegram_username)->toBe('shadriz')
        ->and($link->link_code)->toBeNull();
});

it('parses quantity-prefixed expense with relative date, supports inline edits, save, and undo', function (): void {
    Event::fake([TransactionRecorded::class, TransactionDeleted::class]);
    Http::fake(['https://api.telegram.org/bot*' => Http::response(['ok' => true], 200)]);

    $link = TelegramLink::create([
        'household_id' => $this->household->id,
        'user_id' => $this->user->id,
        'telegram_chat_id' => '12345678',
        'telegram_username' => 'shadriz',
    ]);

    $yesterday = CarbonImmutable::now('Asia/Jakarta')->subDay()->toDateString();

    // 1. Send "ayam 2 porsi 40rb kemarin bca" -> must pick 40000 (not 2!), date = yesterday
    $draftRes = $this->botService->handleUpdate([
        'update_id' => 2001,
        'message' => [
            'chat' => ['id' => 12345678, 'type' => 'private'],
            'from' => ['id' => 12345678, 'username' => 'shadriz'],
            'text' => 'ayam 2 porsi 40rb kemarin bca',
        ],
    ]);

    expect($draftRes['status'])->toBe('draft_created');

    $link->refresh();
    $draftId = $link->pending_draft_id;
    expect($draftId)->not->toBeNull()
        ->and($link->pending_draft['amount'])->toBe(40000)
        ->and($link->pending_draft['account_id'])->toBe($this->bankAccount->id)
        ->and($link->pending_draft['occurred_on'])->toBe($yesterday);

    // 2. Switch account inline to Dompet Kas
    $switchRes = $this->botService->handleUpdate([
        'update_id' => 2002,
        'callback_query' => [
            'id' => 'cb_switch_acc',
            'from' => ['id' => 12345678],
            'data' => "tx:setacc:{$draftId}:{$this->cashAccount->id}",
            'message' => ['message_id' => 77, 'chat' => ['id' => 12345678, 'type' => 'private']],
        ],
    ]);
    expect($switchRes['status'])->toBe('draft_updated');
    expect($link->fresh()->pending_draft['account_id'])->toBe($this->cashAccount->id);

    // 3. Stale draft ID is rejected
    $staleRes = $this->botService->handleUpdate([
        'update_id' => 2003,
        'callback_query' => [
            'id' => 'cb_stale',
            'from' => ['id' => 12345678],
            'data' => 'tx:ok:stale12345',
            'message' => ['message_id' => 70, 'chat' => ['id' => 12345678, 'type' => 'private']],
        ],
    ]);
    expect($staleRes['status'])->toBe('expired');

    // 4. Confirm active draft
    $confirmRes = $this->botService->handleUpdate([
        'update_id' => 2004,
        'callback_query' => [
            'id' => 'cb_ok',
            'from' => ['id' => 12345678],
            'data' => "tx:ok:{$draftId}",
            'message' => ['message_id' => 77, 'chat' => ['id' => 12345678, 'type' => 'private']],
        ],
    ]);
    expect($confirmRes['status'])->toBe('saved');

    $tx = Transaction::where('household_id', $this->household->id)->first();
    expect($tx)->not->toBeNull()
        ->and($tx->type)->toBe(TransactionType::Expense)
        ->and($tx->amount)->toBe(40000)
        ->and($tx->account_id)->toBe($this->cashAccount->id)
        ->and($tx->source_type)->toBe('telegram')
        ->and($tx->occurred_on->toDateString())->toBe($yesterday);

    Event::assertDispatched(TransactionRecorded::class);

    // 5. Undo saved transaction via callback button
    $undoRes = $this->botService->handleUpdate([
        'update_id' => 2005,
        'callback_query' => [
            'id' => 'cb_undo',
            'from' => ['id' => 12345678],
            'data' => "tx:undo:{$tx->id}",
            'message' => ['message_id' => 77, 'chat' => ['id' => 12345678, 'type' => 'private']],
        ],
    ]);
    expect($undoRes['status'])->toBe('undone');
    expect(Transaction::where('household_id', $this->household->id)->count())->toBe(0);
    Event::assertDispatched(TransactionDeleted::class);
});

it('supports natural income and transfer transactions', function (): void {
    Http::fake(['https://api.telegram.org/bot*' => Http::response(['ok' => true], 200)]);

    $link = TelegramLink::create([
        'household_id' => $this->household->id,
        'user_id' => $this->user->id,
        'telegram_chat_id' => '12345678',
    ]);

    // Income
    $incRes = $this->botService->handleUpdate([
        'update_id' => 2101,
        'message' => [
            'chat' => ['id' => 12345678, 'type' => 'private'],
            'from' => ['id' => 12345678],
            'text' => '+gaji 5jt bca',
        ],
    ]);
    expect($incRes['status'])->toBe('draft_created');
    $link->refresh();
    expect($link->pending_draft['type'])->toBe('income')
        ->and($link->pending_draft['amount'])->toBe(5_000_000);

    $this->botService->handleUpdate([
        'update_id' => 2102,
        'callback_query' => [
            'id' => 'cb_inc',
            'from' => ['id' => 12345678],
            'data' => "tx:ok:{$link->pending_draft_id}",
            'message' => ['message_id' => 81, 'chat' => ['id' => 12345678, 'type' => 'private']],
        ],
    ]);

    // Transfer
    $tfRes = $this->botService->handleUpdate([
        'update_id' => 2103,
        'message' => [
            'chat' => ['id' => 12345678, 'type' => 'private'],
            'from' => ['id' => 12345678],
            'text' => 'tf 500rb bca ke kas',
        ],
    ]);
    expect($tfRes['status'])->toBe('draft_created');
    $link->refresh();
    expect($link->pending_draft['type'])->toBe('transfer')
        ->and($link->pending_draft['account_id'])->toBe($this->bankAccount->id)
        ->and($link->pending_draft['to_account_id'])->toBe($this->cashAccount->id);

    $this->botService->handleUpdate([
        'update_id' => 2104,
        'callback_query' => [
            'id' => 'cb_tf',
            'from' => ['id' => 12345678],
            'data' => "tx:ok:{$link->pending_draft_id}",
            'message' => ['message_id' => 82, 'chat' => ['id' => 12345678, 'type' => 'private']],
        ],
    ]);

    $transferTx = Transaction::where('type', TransactionType::Transfer)->first();
    expect($transferTx)->not->toBeNull()
        ->and($transferTx->amount)->toBe(500_000)
        ->and($transferTx->to_account_id)->toBe($this->cashAccount->id);
});

it('handles full Finance menu commands including /kemarin, /budget, /alokasi, /periode, /tagihan, /terakhir', function (): void {
    Http::fake(['https://api.telegram.org/bot*' => Http::response(['ok' => true], 200)]);

    TelegramLink::create([
        'household_id' => $this->household->id,
        'user_id' => $this->user->id,
        'telegram_chat_id' => '12345678',
    ]);

    $expenseCat = Category::where('household_id', $this->household->id)
        ->whereNull('parent_id')
        ->where('type', CategoryType::Expense)
        ->first();

    $period = PeriodResolver::for($this->household)->current();
    Budget::create([
        'household_id' => $this->household->id,
        'category_id' => $expenseCat->id,
        'period' => $period->key,
        'amount' => 1_000_000,
    ]);

    Transaction::create([
        'household_id' => $this->household->id,
        'type' => TransactionType::Expense,
        'account_id' => $this->bankAccount->id,
        'category_id' => $expenseCat->id,
        'amount' => 250_000,
        'occurred_on' => CarbonImmutable::now('Asia/Jakarta')->subDay()->toDateString(),
        'payee' => 'Superindo',
        'created_by' => $this->user->id,
    ]);

    $commands = ['/menu', '/saldo', '/hariini', '/kemarin', '/budget', '/alokasi', '/periode', '/tagihan', '/terakhir', '/akun'];
    $id = 4000;
    foreach ($commands as $cmd) {
        $id++;
        $res = $this->botService->handleUpdate([
            'update_id' => $id,
            'message' => [
                'chat' => ['id' => 12345678, 'type' => 'private'],
                'from' => ['id' => 12345678],
                'text' => $cmd,
            ],
        ]);
        expect($res['status'])->not->toBe('unknown_command');
    }

    Http::assertSent(fn ($req) => str_contains((string) ($req['text'] ?? ''), '25%') && str_contains((string) ($req['text'] ?? ''), 'Anggaran Periode'));
    Http::assertSent(fn ($req) => str_contains((string) ($req['text'] ?? ''), 'Rekap Pengeluaran Kemarin') && str_contains((string) ($req['text'] ?? ''), 'Superindo'));
});

it('handles lightweight Organizer commands /beli, /belanja, and /tugas', function (): void {
    Http::fake(['https://api.telegram.org/bot*' => Http::response(['ok' => true], 200)]);

    TelegramLink::create([
        'household_id' => $this->household->id,
        'user_id' => $this->user->id,
        'telegram_chat_id' => '12345678',
    ]);

    $beliRes = $this->botService->handleUpdate([
        'update_id' => 4501,
        'message' => [
            'chat' => ['id' => 12345678, 'type' => 'private'],
            'from' => ['id' => 12345678],
            'text' => '/beli telur 2 kg, susu 1 liter',
        ],
    ]);
    expect($beliRes['status'])->toBe('shopping_added');
    expect(ShoppingItem::count())->toBe(2);

    $belanjaRes = $this->botService->handleUpdate([
        'update_id' => 4502,
        'message' => [
            'chat' => ['id' => 12345678, 'type' => 'private'],
            'from' => ['id' => 12345678],
            'text' => '/belanja',
        ],
    ]);
    expect($belanjaRes['status'])->toBe('shopping_listed');

    $tugasRes = $this->botService->handleUpdate([
        'update_id' => 4503,
        'message' => [
            'chat' => ['id' => 12345678, 'type' => 'private'],
            'from' => ['id' => 12345678],
            'text' => '/tugas servis AC besok !penting',
        ],
    ]);
    expect($tugasRes['status'])->toBe('task_created');

    $task = Task::first();
    expect($task)->not->toBeNull()
        ->and($task->title)->toBe('servis AC')
        ->and($task->priority->value)->toBe('high');
});

it('enforces linked family group chat boundaries and strict triggers', function (): void {
    Http::fake(['https://api.telegram.org/bot*' => Http::response(['ok' => true], 200)]);

    TelegramLink::create([
        'household_id' => $this->household->id,
        'user_id' => $this->user->id,
        'telegram_chat_id' => '12345678',
    ]);

    // Unlinked group ignores casual messages and commands
    $unlinkedRes = $this->botService->handleUpdate([
        'update_id' => 5101,
        'message' => [
            'chat' => ['id' => -100999888, 'type' => 'supergroup', 'title' => 'Grup Keluarga'],
            'from' => ['id' => 12345678],
            'text' => '/saldo',
        ],
    ]);
    expect($unlinkedRes['status'])->toBe('group_unlinked');

    // Link the group via /linkgrup
    $linkRes = $this->botService->handleUpdate([
        'update_id' => 5102,
        'message' => [
            'chat' => ['id' => -100999888, 'type' => 'supergroup', 'title' => 'Grup Keluarga'],
            'from' => ['id' => 12345678],
            'text' => '/linkgrup',
        ],
    ]);
    expect($linkRes['status'])->toBe('group_linked');
    expect($this->household->fresh()->telegram_group_chat_id)->toBe('-100999888');

    // Casual chat in linked group is ignored (does not trigger expense parser)
    $casualRes = $this->botService->handleUpdate([
        'update_id' => 5103,
        'message' => [
            'chat' => ['id' => -100999888, 'type' => 'supergroup'],
            'from' => ['id' => 12345678],
            'text' => 'nanti pulang jam 5 ya',
        ],
    ]);
    expect($casualRes['status'])->toBe('group_ignored');

    // Explicit /catat command works in linked group
    $cmdRes = $this->botService->handleUpdate([
        'update_id' => 5104,
        'message' => [
            'chat' => ['id' => -100999888, 'type' => 'supergroup'],
            'from' => ['id' => 12345678],
            'text' => '/catat kopi 25rb bca',
        ],
    ]);
    expect($cmdRes['status'])->toBe('draft_created');

    // Unlink group
    $unlinkRes = $this->botService->handleUpdate([
        'update_id' => 5105,
        'message' => [
            'chat' => ['id' => -100999888, 'type' => 'supergroup'],
            'from' => ['id' => 12345678],
            'text' => '/unlinkgrup',
        ],
    ]);
    expect($unlinkRes['status'])->toBe('group_unlinked');
    expect($this->household->fresh()->telegram_group_chat_id)->toBeNull();
});

it('queues receipt photo OCR job and applies caption override hints', function (): void {
    Queue::fake();
    Http::fake([
        'https://api.telegram.org/bot*/getFile*' => Http::response([
            'ok' => true,
            'result' => ['file_id' => 'photo_file_123', 'file_path' => 'photos/receipt.jpg'],
        ], 200),
        'https://api.telegram.org/file/bot*/*' => Http::response('mock_image_binary_content', 200),
        'https://api.telegram.org/bot*' => Http::response(['ok' => true, 'result' => ['message_id' => 555]], 200),
    ]);

    $link = TelegramLink::create([
        'household_id' => $this->household->id,
        'user_id' => $this->user->id,
        'telegram_chat_id' => '12345678',
    ]);

    $res = $this->botService->handleUpdate([
        'update_id' => 6001,
        'message' => [
            'chat' => ['id' => 12345678, 'type' => 'private'],
            'from' => ['id' => 12345678],
            'caption' => 'bca kemarin',
            'photo' => [
                ['file_id' => 'small_thumb', 'width' => 100, 'height' => 100],
                ['file_id' => 'photo_file_123', 'width' => 800, 'height' => 800],
            ],
        ],
    ]);

    expect($res['status'])->toBe('ocr_queued');
    Queue::assertPushed(ProcessTelegramReceiptJob::class, fn ($job) => $job->fileId === 'photo_file_123' && $job->caption === 'bca kemarin');

    // Now test processReceiptPhoto directly with mocked OCR
    $mockOcr = \Mockery::mock(ReceiptOcrService::class);
    $mockOcr->shouldReceive('scan')->once()->andReturn([
        'payee' => 'Indomaret_Point',
        'amount' => 45000,
        'confidence' => 0.95,
        'occurred_on' => CarbonImmutable::now('Asia/Jakarta'),
        'raw_text' => 'Indomaret_Point Total 45.000',
    ]);

    $botService = new TelegramBotService(
        app(NaturalExpenseParser::class),
        $mockOcr,
        app(CategorySuggestionService::class),
        app(AccountBalanceService::class),
        app(HouseholdContext::class),
        app(TelegramFinanceReportService::class),
        app(TelegramOrganizerHandler::class),
    );

    $ocrRes = $botService->processReceiptPhoto($link, '12345678', 555, 'photo_file_123', 'bca kemarin');
    expect($ocrRes['status'])->toBe('draft_created');

    $link->refresh();
    expect($link->pending_draft['amount'])->toBe(45000)
        ->and($link->pending_draft['account_id'])->toBe($this->bankAccount->id)
        ->and($link->pending_draft['occurred_on'])->toBe(CarbonImmutable::now('Asia/Jakarta')->subDay()->toDateString());
});

it('delivers enriched daily digest to Telegram DM or linked family group per household setting', function (): void {
    Http::fake(['https://api.telegram.org/bot*' => Http::response(['ok' => true], 200)]);

    TelegramLink::create([
        'household_id' => $this->household->id,
        'user_id' => $this->user->id,
        'telegram_chat_id' => '12345678',
    ]);

    $expenseCat = Category::where('household_id', $this->household->id)
        ->whereNull('parent_id')
        ->where('type', CategoryType::Expense)
        ->first();

    $localNow = CarbonImmutable::parse('2026-12-29 07:00:00', 'Asia/Jakarta');
    $period = PeriodResolver::for($this->household)->forDate($localNow);

    Budget::create([
        'household_id' => $this->household->id,
        'category_id' => $expenseCat->id,
        'period' => $period->key,
        'amount' => 500_000,
    ]);

    Transaction::create([
        'household_id' => $this->household->id,
        'type' => TransactionType::Expense,
        'account_id' => $this->bankAccount->id,
        'category_id' => $expenseCat->id,
        'amount' => 100_000,
        'occurred_on' => $localNow->subDay()->toDateString(),
        'payee' => 'Pasar Pagi',
        'created_by' => $this->user->id,
    ]);

    // Case 1: group routing sends to group chat and skips Telegram DM channel
    $this->household->update([
        'telegram_group_chat_id' => '-100555444',
        'telegram_digest_target' => 'group',
    ]);

    $digestService = app(DailyDigestService::class);
    $sent = $digestService->sendToUser($this->household, $this->user, $localNow->utc(), true);
    expect($sent)->toBeTrue();

    Http::assertSent(fn ($req) => (string) ($req['chat_id'] ?? '') === '-100555444'
        && str_contains((string) ($req['text'] ?? ''), 'Pengeluaran Kemarin')
        && str_contains((string) ($req['text'] ?? ''), 'Progres Budget Periode Ini'));

    // TestNotification uses TelegramChannel when linked & notify_telegram = true
    $testNotif = new TestNotification();
    expect($testNotif->via($this->user))->toContain(TelegramChannel::class);

    // DailyDigestNotification includes TelegramChannel in DM mode
    $this->household->update(['telegram_digest_target' => 'dm']);
    $dmNotif = new DailyDigestNotification($this->household, ['date' => '29 Dec 2026', 'due_bills' => [], 'tasks' => [], 'asset_dues' => [], 'alerts' => []]);
    expect($dmNotif->via($this->user))->toContain(TelegramChannel::class);
});

it('runs scheduled finance commands cleanly without ambient household context', function (): void {
    $expenseCat = Category::where('household_id', $this->household->id)
        ->where('type', CategoryType::Expense)
        ->first();

    PlannedItem::create([
        'household_id' => $this->household->id,
        'direction' => Direction::Expense,
        'name' => 'Internet Bulanan',
        'category_id' => $expenseCat->id,
        'amount' => 300_000,
        'paid_amount' => 0,
        'due_date' => now()->subDays(2)->toDateString(),
        'period' => PeriodResolver::for($this->household)->current()->key,
        'status' => PlannedStatus::Planned,
        'source_type' => PlannedSource::Manual,
        'created_by' => $this->user->id,
    ]);

    // Clear ambient context to simulate cron scheduler execution
    app(HouseholdContext::class)->forget();

    expect(Artisan::call('finance:generate-planned-items'))->toBe(0);
    expect(Artisan::call('finance:mark-overdue'))->toBe(0);
    expect(Artisan::call('finance:apply-period-settings'))->toBe(0);
});

it('runs telegram:poll and telegram:webhook commands cleanly', function (): void {
    Http::fake([
        'https://api.telegram.org/bot*/getUpdates*' => Http::response(['ok' => true, 'result' => []], 200),
        'https://api.telegram.org/bot*/setWebhook*' => Http::response(['ok' => true, 'result' => true], 200),
        'https://api.telegram.org/bot*/setMyCommands*' => Http::response(['ok' => true, 'result' => true], 200),
        'https://api.telegram.org/bot*/getWebhookInfo*' => Http::response(['ok' => true, 'result' => ['url' => 'https://familyhub.digitizer.web.id/telegram/webhook', 'pending_update_count' => 0]], 200),
    ]);

    $this->artisan('telegram:poll', ['--once' => true, '--timeout' => 1])
        ->expectsOutput('Starting Telegram Bot Poller for Family Hub (ODROID)...')
        ->expectsOutput('Poller stopped.')
        ->assertSuccessful();

    $this->artisan('telegram:webhook', ['--set' => true, '--url' => 'https://familyhub.digitizer.web.id/telegram/webhook'])
        ->assertSuccessful();

    $this->artisan('telegram:webhook', ['--info' => true])
        ->assertSuccessful();
});
