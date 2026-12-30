<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PushSubscriptionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'url:https', 'max:500'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'contentEncoding' => ['nullable', 'string', 'max:32'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $user->updatePushSubscription(
            (string) $validated['endpoint'],
            (string) $validated['keys']['p256dh'],
            (string) $validated['keys']['auth'],
            isset($validated['contentEncoding']) ? (string) $validated['contentEncoding'] : null
        );

        if (! $user->notify_push) {
            $user->notify_push = true;
            $user->save();
        }

        return response()->json([
            'ok' => true,
            'count' => $user->pushSubscriptions()->count(),
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'url:https', 'max:500'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $user->deletePushSubscription((string) $validated['endpoint']);

        return response()->json([
            'ok' => true,
            'count' => $user->pushSubscriptions()->count(),
        ]);
    }
}
