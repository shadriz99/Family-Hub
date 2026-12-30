<?php

declare(strict_types=1);

namespace App\Modules\Finance\Jobs;

use App\Modules\Finance\Models\TelegramLink;
use App\Modules\Finance\Services\TelegramBotService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class ProcessTelegramReceiptJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 2;

    public int $timeout = 60;

    public function __construct(
        public readonly string $telegramLinkId,
        public readonly string $chatId,
        public readonly ?int $statusMessageId,
        public readonly string $fileId,
        public readonly ?string $caption = null,
    ) {
    }

    public function handle(TelegramBotService $botService): void
    {
        $link = TelegramLink::query()->with(['household', 'user'])->find($this->telegramLinkId);
        if ($link === null) {
            return;
        }

        $botService->processReceiptPhoto(
            $link,
            $this->chatId,
            $this->statusMessageId,
            $this->fileId,
            $this->caption,
        );
    }
}
