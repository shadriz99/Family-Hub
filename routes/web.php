<?php

declare(strict_types=1);

use App\Livewire\Admin\AdminDashboard;
use App\Livewire\Notifications\NotificationCenter;
use App\Livewire\Settings\ActivityLogViewer;
use App\Livewire\Settings\HouseholdSettings;
use App\Livewire\Settings\NotificationSettings;
use App\Livewire\Settings\ProfileSettings;
use Illuminate\Support\Facades\Route;

Route::post('/forgot-password', [Laravel\Fortify\Http\Controllers\PasswordResetLinkController::class, 'store'])
    ->middleware(['web', 'guest', 'throttle:forgot-password'])
    ->name('password.email');

Route::get('/two-factor-challenge', [App\Http\Controllers\Auth\TwoFactorAuthenticatedSessionController::class, 'create'])
    ->middleware(['web', 'guest'])
    ->name('two-factor.challenge');

Route::post('/two-factor-challenge', [App\Http\Controllers\Auth\TwoFactorAuthenticatedSessionController::class, 'store'])
    ->middleware(['web', 'guest', 'throttle:10,1'])
    ->name('two-factor.login');

Route::post('/two-factor-challenge/resend', [App\Http\Controllers\Auth\TwoFactorAuthenticatedSessionController::class, 'resend'])
    ->middleware(['web', 'guest', 'throttle:3,1'])
    ->name('two-factor.resend');

Route::post('/telegram/webhook', [App\Modules\Finance\Http\Controllers\TelegramWebhookController::class, 'handle'])
    ->name('telegram.webhook');

Route::post('/push-subscriptions', [App\Http\Controllers\PushSubscriptionController::class, 'store'])
    ->middleware(['auth', 'onboarded'])
    ->name('push-subscriptions.store');

Route::delete('/push-subscriptions', [App\Http\Controllers\PushSubscriptionController::class, 'destroy'])
    ->middleware(['auth', 'onboarded'])
    ->name('push-subscriptions.destroy');

Route::post('/pwa/share-receipt', [App\Modules\Finance\Http\Controllers\PwaShareReceiptController::class, 'handle'])
    ->middleware(['auth', 'onboarded'])
    ->name('pwa.share-receipt');

Route::get('/.well-known/assetlinks.json', function () {
    $packageName = (string) config('services.android_twa.package_name', 'id.web.digitizer.familyhub');
    /** @var list<string> $fingerprints */
    $fingerprints = config('services.android_twa.sha256_fingerprints', []);

    $payload = $fingerprints === [] ? [] : [[
        'relation' => ['delegate_permission/common.handle_all_urls'],
        'target' => [
            'namespace' => 'android_app',
            'package_name' => $packageName,
            'sha256_cert_fingerprints' => $fingerprints,
        ],
    ]];

    return response()
        ->json($payload, 200, [], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
        ->header('Cache-Control', 'public, max-age=300');
})->name('well-known.assetlinks');

Route::get('/calendar/feed/{token}.ics', \App\Modules\Organizer\Http\Controllers\CalendarFeedController::class)
    ->where('token', '[A-Za-z0-9]{32,64}')
    ->middleware('throttle:60,1')
    ->name('calendar.feed');

Route::get('/', function () {
    if (auth()->check()) {
        $user = auth()->user();

        if ($user !== null && $user->is_system_admin) {
            return redirect()->route('admin.dashboard');
        }

        $household = app(\App\Core\Support\HouseholdContext::class)->currentOrNull();

        if ($household === null) {
            return view('welcome');
        }

        $manager = app(\App\Core\Dashboard\DashboardManager::class);
        $calendar = $manager->calendarBuckets($household);

        return view('dashboard', [
            'household' => $household,
            'greeting' => $user !== null ? $manager->greeting($user->name, null, $household->timezone) : __('Selamat datang'),
            'alerts' => $manager->alerts($household),
            'todayAndTomorrow' => $calendar['todayAndTomorrow'],
            'upcomingWeek' => $calendar['upcomingWeek'],
            'widgets' => $manager->widgets($household),
        ]);
    }

    return view('welcome');
})->middleware(['onboarded']);

Route::get('/onboarding', fn () => view('onboarding'))
    ->middleware(['auth'])
    ->name('onboarding');

Route::get('/invitation/{token}', fn (string $token) => view('auth.accept-invitation', ['token' => $token]))
    ->name('invitation.show');

Route::get('/notifications', NotificationCenter::class)
    ->middleware(['auth', 'onboarded'])
    ->name('notifications.index');

Route::get('/settings', fn () => redirect()->route('settings.profile'))
    ->middleware(['auth', 'onboarded'])
    ->name('settings.index');

Route::get('/settings/profile', ProfileSettings::class)
    ->middleware(['auth', 'onboarded'])
    ->name('settings.profile');

Route::get('/settings/household', HouseholdSettings::class)
    ->middleware(['auth', 'onboarded'])
    ->name('settings.household');

Route::get('/settings/notifications', NotificationSettings::class)
    ->middleware(['auth', 'onboarded'])
    ->name('settings.notifications');

Route::get('/settings/activity', ActivityLogViewer::class)
    ->middleware(['auth', 'onboarded'])
    ->name('settings.activity');

Route::get('/admin', AdminDashboard::class)
    ->middleware(['auth', 'admin'])
    ->name('admin.dashboard');
