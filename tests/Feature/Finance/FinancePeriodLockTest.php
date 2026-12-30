<?php

declare(strict_types=1);

use App\Core\Actions\CreateHousehold;
use App\Core\Enums\MemberRole;
use App\Core\Models\HouseholdFinancePeriodSetting;
use App\Core\Models\HouseholdMember;
use App\Core\Support\HouseholdContext;
use App\Core\Support\HouseholdScope;
use App\Models\User;
use App\Modules\Finance\Livewire\PeriodSetup;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('modules.finance', true);
});

function makePeriodTestUser(string $email, string $name = 'Anggota'): User
{
    return User::create([
        'name' => $name,
        'email' => $email,
        'password' => bcrypt('password123'),
        'email_verified_at' => now(),
    ]);
}

it('allows access to finance routes when an active explicit period covers today', function (): void {
    $owner = makePeriodTestUser('owner1@example.com', 'Owner 1');
    $household = app(CreateHousehold::class)->handle($owner, 'Keluarga Aktif', 1, 'Asia/Jakarta');
    $household->forceFill(['onboarded_at' => now()])->save();

    $this->actingAs($owner)
        ->get(route('finance.index'))
        ->assertOk();

    $this->actingAs($owner)
        ->get('/')
        ->assertOk()
        ->assertDontSee(__('Terkunci'));
});

it('locks finance menu and redirects finance routes to period-setup when previous period has ended', function (): void {
    $owner = makePeriodTestUser('owner2@example.com', 'Owner 2');
    $household = app(CreateHousehold::class)->handle($owner, 'Keluarga Expired', 1, 'Asia/Jakarta');
    $household->forceFill(['onboarded_at' => now()])->save();

    $yesterday = CarbonImmutable::now('Asia/Jakarta')->subDay();
    $lastMonthStart = $yesterday->subDays(29);

    app(HouseholdContext::class)->runInContext($household, function () use ($lastMonthStart, $yesterday): void {
        HouseholdFinancePeriodSetting::query()->delete();
        HouseholdFinancePeriodSetting::create([
            'start_day' => min(28, $lastMonthStart->day),
            'effective_on' => $lastMonthStart->toDateString(),
            'ends_on' => $yesterday->toDateString(),
        ]);
    });

    expect($household->fresh()->hasActiveFinancePeriod())->toBeFalse();

    $this->actingAs($owner)
        ->get(route('finance.index'))
        ->assertRedirect(route('finance.period.setup'));

    $this->actingAs($owner)
        ->get(route('finance.transactions.index'))
        ->assertRedirect(route('finance.period.setup'));

    $this->actingAs($owner)
        ->get('/')
        ->assertOk()
        ->assertSee(__('Terkunci'))
        ->assertSee(route('finance.period.setup'));
});

it('allows both owner and partner to state custom start and end dates to unlock finance', function (): void {
    $owner = makePeriodTestUser('owner3@example.com', 'Owner 3');
    $partner = makePeriodTestUser('partner3@example.com', 'Partner 3');
    $household = app(CreateHousehold::class)->handle($owner, 'Keluarga Pasangan', 1, 'Asia/Jakarta');
    $household->forceFill(['onboarded_at' => now()])->save();

    $partnerMember = new HouseholdMember([
        'role' => MemberRole::Partner,
        'color' => MemberRole::Partner->color(),
        'slot' => 2,
        'joined_at' => now(),
    ]);
    $partnerMember->user()->associate($partner);
    $household->members()->save($partnerMember);

    $yesterday = CarbonImmutable::now('Asia/Jakarta')->subDay();
    $lastMonthStart = $yesterday->subDays(29);

    app(HouseholdContext::class)->runInContext($household, function () use ($lastMonthStart, $yesterday): void {
        HouseholdFinancePeriodSetting::query()->delete();
        HouseholdFinancePeriodSetting::create([
            'start_day' => min(28, $lastMonthStart->day),
            'effective_on' => $lastMonthStart->toDateString(),
            'ends_on' => $yesterday->toDateString(),
        ]);
    });

    $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
    $newEnd = $today->addDays(20);

    $this->actingAs($partner);
    app(HouseholdContext::class)->use($household);

    Livewire::test(PeriodSetup::class)
        ->set('start_date', $today->toDateString())
        ->set('end_date', $newEnd->toDateString())
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('finance.index'));

    $setting = $household->financePeriodSettings()
        ->withoutGlobalScope(HouseholdScope::class)
        ->whereDate('effective_on', $today->toDateString())
        ->first();

    expect($setting)->not->toBeNull()
        ->and($setting->ends_on?->toDateString())->toBe($newEnd->toDateString())
        ->and($household->fresh()->hasActiveFinancePeriod())->toBeTrue();

    $this->actingAs($partner)
        ->get(route('finance.index'))
        ->assertOk();
});

it('rejects end_date earlier than start_date or earlier than today', function (): void {
    $owner = makePeriodTestUser('owner4@example.com', 'Owner 4');
    $household = app(CreateHousehold::class)->handle($owner, 'Keluarga Validasi', 1, 'Asia/Jakarta');
    $household->forceFill(['onboarded_at' => now()])->save();

    $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
    $yesterday = $today->subDay();

    $this->actingAs($owner);
    app(HouseholdContext::class)->use($household);

    Livewire::test(PeriodSetup::class)
        ->set('start_date', $today->toDateString())
        ->set('end_date', $yesterday->toDateString())
        ->call('save')
        ->assertHasErrors(['end_date']);

    Livewire::test(PeriodSetup::class)
        ->set('start_date', $today->subDays(10)->toDateString())
        ->set('end_date', $yesterday->toDateString())
        ->call('save')
        ->assertHasErrors(['end_date']);
});

it('allows editing an active period start date earlier without self-overlap', function (): void {
    $owner = makePeriodTestUser('owner5@example.com', 'Owner 5');
    $household = app(CreateHousehold::class)->handle($owner, 'Keluarga Gaji', 25, 'Asia/Jakarta');
    $household->forceFill(['onboarded_at' => now()])->save();

    $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
    $origStart = $today->subDays(5);
    $origEnd = $origStart->addMonthNoOverflow()->subDay();

    app(HouseholdContext::class)->runInContext($household, function () use ($origStart, $origEnd): void {
        HouseholdFinancePeriodSetting::query()->delete();
        HouseholdFinancePeriodSetting::create([
            'start_day' => min(28, $origStart->day),
            'effective_on' => $origStart->toDateString(),
            'ends_on' => $origEnd->toDateString(),
        ]);
    });

    $shiftedStart = $origStart->subDays(2);
    $shiftedEnd = $shiftedStart->addMonthNoOverflow()->subDay();

    $this->actingAs($owner);
    app(HouseholdContext::class)->use($household);

    Livewire::test(PeriodSetup::class)
        ->assertSet('mode', 'edit_active')
        ->set('start_date', $shiftedStart->toDateString())
        ->set('end_date', $shiftedEnd->toDateString())
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('finance.index'));

    $settings = $household->financePeriodSettings()->withoutGlobalScope(HouseholdScope::class)->get();
    expect($settings)->toHaveCount(1)
        ->and($settings->first()->effective_on->toDateString())->toBe($shiftedStart->toDateString())
        ->and($settings->first()->ends_on?->toDateString())->toBe($shiftedEnd->toDateString())
        ->and($household->fresh()->finance_period_start_day)->toBe(min(28, $shiftedStart->day));
});

it('supports payday presets and starting a new period early trims previous active period', function (): void {
    $owner = makePeriodTestUser('owner6@example.com', 'Owner 6');
    $household = app(CreateHousehold::class)->handle($owner, 'Keluarga Preset', 25, 'Asia/Jakarta');
    $household->forceFill(['onboarded_at' => now()])->save();

    $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
    $origStart = $today->subDays(10);
    $origEnd = $origStart->addMonthNoOverflow()->subDay();

    app(HouseholdContext::class)->runInContext($household, function () use ($origStart, $origEnd): void {
        HouseholdFinancePeriodSetting::query()->delete();
        HouseholdFinancePeriodSetting::create([
            'start_day' => min(28, $origStart->day),
            'effective_on' => $origStart->toDateString(),
            'ends_on' => $origEnd->toDateString(),
        ]);
    });

    $this->actingAs($owner);
    app(HouseholdContext::class)->use($household);

    // Preset sets valid 1-cycle range containing today
    $expected22Start = $today->day >= 22 ? $today->day(22) : $today->subMonthNoOverflow()->day(22);
    Livewire::test(PeriodSetup::class)
        ->call('applyPaydayPreset', 22)
        ->assertSet('start_date', $expected22Start->toDateString())
        ->assertSet('end_date', $expected22Start->addMonthNoOverflow()->subDay()->toDateString())
        ->call('applyPaydayPreset', 1)
        ->assertSet('start_date', $today->day(1)->toDateString());

    // Start new period today -> trims previous active period to yesterday
    $newEnd = $today->addMonthNoOverflow()->subDay();
    Livewire::test(PeriodSetup::class)
        ->call('switchMode', 'start_new')
        ->set('start_date', $today->toDateString())
        ->set('end_date', $newEnd->toDateString())
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('finance.index'));

    $settings = $household->financePeriodSettings()
        ->withoutGlobalScope(HouseholdScope::class)
        ->reorder('effective_on', 'asc')
        ->get();

    expect($settings)->toHaveCount(2)
        ->and($settings[0]->ends_on?->toDateString())->toBe($today->subDay()->toDateString())
        ->and($settings[1]->effective_on->toDateString())->toBe($today->toDateString())
        ->and($settings[1]->ends_on?->toDateString())->toBe($newEnd->toDateString());

    // PeriodResolver resolves cleanly without throwing
    $current = \App\Core\Support\PeriodResolver::for($household->fresh())->current();
    expect($current->start->toDateString())->toBe($today->toDateString());
});

it('shows easy-to-access period setup links on finance overview', function (): void {
    $owner = makePeriodTestUser('owner7@example.com', 'Owner 7');
    $household = app(CreateHousehold::class)->handle($owner, 'Keluarga Link', 25, 'Asia/Jakarta');
    $household->forceFill(['onboarded_at' => now()])->save();

    $this->actingAs($owner)
        ->get(route('finance.index'))
        ->assertOk()
        ->assertSee(route('finance.period.setup'))
        ->assertSee('Atur Periode');
});
