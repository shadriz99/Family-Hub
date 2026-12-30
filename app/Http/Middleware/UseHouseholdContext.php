<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Core\Models\Household;
use App\Core\Support\HouseholdContext;
use App\Models\User;
use Carbon\Carbon;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class UseHouseholdContext
{
    public function __construct(private readonly HouseholdContext $context)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $this->context->forget();
        $defaultLocale = (string) config('app.locale', 'id');

        /** @var User|null $user */
        $user = $request->user();

        if ($user !== null) {
            if ($user->isDisabled()) {
                Auth::logout();
                if ($request->hasSession()) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }

                return redirect()->route('login')->withErrors([
                    'email' => __('Akun Anda telah dinonaktifkan oleh administrator sistem.'),
                ]);
            }

            if (in_array($user->locale, ['id', 'en'], true)) {
                App::setLocale($user->locale);
                Carbon::setLocale($user->locale);
            }

            $household = Household::query()
                ->with([
                    'members' => fn ($q) => $q->orderBy('slot')->with('user'),
                    'financePeriodSettings' => fn ($q) => $q->withoutGlobalScope(\App\Core\Support\HouseholdScope::class)->orderBy('effective_on'),
                ])
                ->withCount('members')
                ->whereHas('members', fn (Builder $query): Builder => $query->where('user_id', $user->getKey()))
                ->first();

            if ($household !== null) {
                $this->context->use($household);
            }
        }

        try {
            return $next($request);
        } finally {
            $this->context->forget();
            App::setLocale($defaultLocale);
            Carbon::setLocale($defaultLocale);
        }
    }
}
