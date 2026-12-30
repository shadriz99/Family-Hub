<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Core\Models\Household;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property string $id
 * @property string $household_id
 * @property string $user_id
 * @property string|null $telegram_chat_id
 * @property string|null $telegram_username
 * @property string|null $default_account_id
 * @property string|null $link_code
 * @property CarbonImmutable|null $link_code_expires_at
 * @property array<string, mixed>|null $pending_draft
 * @property string|null $pending_draft_id
 * @property string|null $pending_draft_chat_id
 * @property CarbonImmutable|null $pending_draft_expires_at
 * @property string|null $last_saved_transaction_id
 * @property CarbonImmutable|null $last_saved_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
final class TelegramLink extends Model
{
    use HasUlids;

    protected $table = 'fin_telegram_links';

    protected $fillable = [
        'household_id',
        'user_id',
        'telegram_chat_id',
        'telegram_username',
        'default_account_id',
        'link_code',
        'link_code_expires_at',
        'pending_draft',
        'pending_draft_id',
        'pending_draft_chat_id',
        'pending_draft_expires_at',
        'last_saved_transaction_id',
        'last_saved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'link_code_expires_at' => 'immutable_datetime',
            'pending_draft' => 'array',
            'pending_draft_expires_at' => 'immutable_datetime',
            'last_saved_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Household, $this>
     */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function defaultAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'default_account_id');
    }

    public function isLinked(): bool
    {
        return ! empty($this->telegram_chat_id);
    }

    /**
     * Generates a unique 6-digit linking code valid for 15 minutes.
     */
    public function generateLinkCode(): string
    {
        $code = (string) random_int(100000, 999999);
        $this->update([
            'link_code' => $code,
            'link_code_expires_at' => CarbonImmutable::now()->addMinutes(15),
        ]);

        return $code;
    }

    /**
     * Stores a pending draft with a unique draft ID, chat scope, and TTL.
     *
     * @param array<string, mixed> $draft
     */
    public function setDraft(array $draft, int|string|null $chatId = null, int $ttlMinutes = 15): string
    {
        $draftId = (string) ($draft['draft_id'] ?? Str::lower(Str::random(10)));
        $draft['draft_id'] = $draftId;

        $this->update([
            'pending_draft' => $draft,
            'pending_draft_id' => $draftId,
            'pending_draft_chat_id' => $chatId !== null ? (string) $chatId : $this->telegram_chat_id,
            'pending_draft_expires_at' => CarbonImmutable::now()->addMinutes($ttlMinutes),
        ]);

        return $draftId;
    }

    public function hasActiveDraft(?string $draftId = null, int|string|null $chatId = null): bool
    {
        if (empty($this->pending_draft)) {
            return false;
        }

        if ($this->pending_draft_expires_at !== null && $this->pending_draft_expires_at->isPast()) {
            return false;
        }

        if ($draftId !== null && $this->pending_draft_id !== null && $this->pending_draft_id !== $draftId) {
            return false;
        }

        if ($chatId !== null && $this->pending_draft_chat_id !== null && $this->pending_draft_chat_id !== (string) $chatId) {
            return false;
        }

        return true;
    }

    public function clearDraft(): void
    {
        $this->update([
            'pending_draft' => null,
            'pending_draft_id' => null,
            'pending_draft_chat_id' => null,
            'pending_draft_expires_at' => null,
        ]);
    }

    public function recordLastSavedTransaction(string $transactionId): void
    {
        $this->update([
            'last_saved_transaction_id' => $transactionId,
            'last_saved_at' => CarbonImmutable::now(),
        ]);
    }
}
