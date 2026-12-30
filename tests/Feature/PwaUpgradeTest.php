<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Actions\CreateHousehold;
use App\Core\Support\HouseholdContext;
use App\Models\User;
use App\Modules\Finance\Enums\AccountType;
use App\Modules\Finance\Livewire\Transactions\Form as TransactionForm;
use App\Modules\Finance\Models\Account;
use App\Modules\Finance\Services\ReceiptOcrService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Mockery;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->user = User::create([
        'name' => 'Shadri Zulkurniadi',
        'email' => 'shadri@example.com',
        'password' => bcrypt('password123'),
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

    Account::create([
        'household_id' => $this->household->id,
        'name' => 'BCA',
        'type' => AccountType::Bank,
        'opening_balance' => 1_000_000,
        'opening_date' => now()->toDateString(),
        'color' => '#3b82f6',
        'icon' => 'building-library',
        'created_by' => $this->user->id,
    ]);
});

it('serves valid TWA-ready manifest with PNG, maskable icon, shortcuts, and share_target', function (): void {
    $manifestPath = public_path('manifest.json');
    expect(file_exists($manifestPath))->toBeTrue();

    $manifest = json_decode((string) file_get_contents($manifestPath), true);
    expect($manifest)->toBeArray()
        ->and($manifest['id'])->toBe('/')
        ->and($manifest['display'])->toBe('standalone')
        ->and($manifest['shortcuts'])->toHaveCount(4)
        ->and($manifest['share_target']['action'])->toBe('/pwa/share-receipt');

    foreach (['icon-192.png', 'icon-512.png', 'icon-maskable-512.png', 'apple-touch-icon.png', 'badge-72.png'] as $icon) {
        expect(file_exists(public_path('icons/' . $icon)))->toBeTrue();
    }
});

it('stores and removes browser Web Push subscriptions for authenticated users', function (): void {
    // Unauthenticated rejected
    $this->postJson('/push-subscriptions', [
        'endpoint' => 'https://fcm.googleapis.com/fcm/send/example-token',
        'keys' => ['p256dh' => 'key123', 'auth' => 'auth123'],
    ])->assertStatus(401);

    // Authenticated store enables notify_push and saves subscription
    $this->actingAs($this->user)
        ->postJson('/push-subscriptions', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/example-token-1',
            'keys' => ['p256dh' => 'test-p256dh-key', 'auth' => 'test-auth-token'],
            'contentEncoding' => 'aes128gcm',
        ])
        ->assertOk()
        ->assertJson(['ok' => true, 'count' => 1]);

    expect($this->user->fresh()->notify_push)->toBeTrue()
        ->and($this->user->pushSubscriptions()->count())->toBe(1);

    // Authenticated destroy removes subscription
    $this->actingAs($this->user)
        ->deleteJson('/push-subscriptions', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/example-token-1',
        ])
        ->assertOk()
        ->assertJson(['ok' => true, 'count' => 0]);

    expect($this->user->pushSubscriptions()->count())->toBe(0);
});

it('handles Android Share Target receipt image and pre-fills transaction form via OCR', function (): void {
    $mockOcr = Mockery::mock(ReceiptOcrService::class);
    $mockOcr->shouldReceive('scan')->once()->andReturn([
        'payee' => 'Alfamart',
        'amount' => 37500,
        'occurred_on' => CarbonImmutable::parse('2026-12-28'),
        'confidence' => 0.9,
        'raw_text' => 'Alfamart Total 37.500',
    ]);
    $this->app->instance(ReceiptOcrService::class, $mockOcr);

    $fakeImage = UploadedFile::fake()->image('struk.jpg', 400, 600);

    $response = $this->actingAs($this->user)
        ->post('/pwa/share-receipt', [
            'receipt' => $fakeImage,
            'text' => 'Belanja sore',
        ]);

    $response->assertRedirect('/finance/transactions/create?type=expense');
    $response->assertSessionHas('pwa_shared_receipt');

    app(HouseholdContext::class)->use($this->household);

    Livewire::actingAs($this->user)
        ->test(TransactionForm::class)
        ->assertSet('payee', 'Alfamart')
        ->assertSet('amount', '37500')
        ->assertSet('occurred_on', '2026-12-28')
        ->assertSet('mode', 'detail');
});
