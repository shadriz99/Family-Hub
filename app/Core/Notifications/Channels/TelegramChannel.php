<?php

declare(strict_types=1);

namespace App\Core\Notifications\Channels;

use App\Models\User;
use App\Modules\Finance\Models\TelegramLink;
use App\Modules\Finance\Services\TelegramBotService;
use Illuminate\Notifications\Notification;

final class TelegramChannel
{
    public function __construct(
        private readonly TelegramBotService $botService,
    ) {
    }

    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable instanceof User) {
            return;
        }

        if (! method_exists($notification, 'toTelegram')) {
            return;
        }

        $link = TelegramLink::query()
            ->where('user_id', $notifiable->id)
            ->whereNotNull('telegram_chat_id')
            ->first();

        if ($link === null || empty($link->telegram_chat_id)) {
            return;
        }

        /** @var string|null $message */
        $message = $notification->toTelegram($notifiable);
        if ($message === null || trim($message) === '') {
            return;
        }

        $this->botService->sendMessage($link->telegram_chat_id, $message);
    }
}
