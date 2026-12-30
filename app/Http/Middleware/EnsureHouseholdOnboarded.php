<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Core\Enums\MemberRole;
use App\Core\Models\Household;
use App\Core\Support\HouseholdContext;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureHouseholdOnboarded
{
    public function __construct(private readonly HouseholdContext $context)
    {
    }

    /**
     * Redirects household owners who haven't completed onboarding to the onboarding wizard,
     * and blocks orphaned users without a household from non-root routes.
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if ($user->is_system_admin) {
            if (! $request->is('/')) {
                abort(Response::HTTP_FORBIDDEN, __('Aksi ini memerlukan keanggotaan rumah tangga.'));
            }

            return $next($request);
        }

        $household = $this->context->currentOrNull();

        if ($household === null) {
            $household = Household::query()
                ->whereHas('members', fn (Builder $query): Builder => $query->where('user_id', $user->getKey()))
                ->first();
        }

        if ($household === null) {
            if ($request->is('/')) {
                return $next($request);
            }

            return redirect('/')->with('status', __('Anda belum tergabung dalam rumah tangga aktif.'));
        }

        if (! $household->isOnboarded()) {
            $isOwner = $household->members()
                ->where('user_id', $user->getKey())
                ->where('role', MemberRole::Owner->value)
                ->exists();

            if ($isOwner) {
                return redirect()->route('onboarding');
            }
        }

        return $next($request);
    }
}
