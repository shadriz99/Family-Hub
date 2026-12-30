<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Core\Models\Household;
use App\Core\Support\Money;
use App\Modules\Finance\Enums\AllocationCategory;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\Account;
use App\Modules\Finance\Models\Category;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

final class NaturalExpenseParser
{
    /**
     * Alias mapping for common Indonesian bank/wallet account synonyms.
     *
     * @var array<string, list<string>>
     */
    private const ACCOUNT_ALIASES = [
        'kas' => ['kas', 'tunai', 'cash', 'dompet'],
        'tunai' => ['kas', 'tunai', 'cash', 'dompet'],
        'cash' => ['kas', 'tunai', 'cash', 'dompet'],
        'dompet' => ['kas', 'tunai', 'cash', 'dompet'],
        'bca' => ['bca', 'bank bca'],
        'mandiri' => ['mandiri', 'bank mandiri', 'livin'],
        'bri' => ['bri', 'bank bri', 'brimo'],
        'bni' => ['bni', 'bank bni', 'wondr'],
        'bsi' => ['bsi', 'bank syariah'],
        'cimb' => ['cimb', 'niaga', 'octo'],
        'jago' => ['jago', 'bank jago'],
        'seabank' => ['seabank', 'sea bank'],
        'gopay' => ['gopay', 'go pay'],
        'ovo' => ['ovo'],
        'dana' => ['dana'],
        'shopeepay' => ['shopeepay', 'shopee pay', 'spay'],
        'linkaja' => ['linkaja', 'link aja'],
    ];

    public function __construct(
        private readonly CategorySuggestionService $categorySuggester
    ) {
    }

    /**
     * Parse natural language text into expense, income, or transfer attributes.
     *
     * Examples:
     * - "kopi 25rb"
     * - "ayam 2 porsi 40rb kemarin bca"
     * - "+gaji 5jt bni" / "masuk bonus 500rb"
     * - "tf 500rb bni ke gopay" / "transfer 1jt bca -> kas"
     *
     * @return array{
     *     is_valid: bool,
     *     type: TransactionType,
     *     amount: int,
     *     formatted_amount: string,
     *     payee: string,
     *     account_id: string|null,
     *     account_name: string|null,
     *     to_account_id: string|null,
     *     to_account_name: string|null,
     *     account_matched: bool,
     *     category_id: string|null,
     *     category_name: string|null,
     *     allocation: AllocationCategory|null,
     *     occurred_on: CarbonImmutable,
     *     date_matched: bool,
     *     raw_text: string,
     *     error_message: string|null
     * }
     */
    public function parse(
        Household $household,
        string $text,
        ?string $defaultAccountId = null,
        ?TransactionType $forcedType = null,
    ): array {
        $rawText = trim($text);
        $timezone = $household->timezone ?: 'Asia/Jakarta';
        $now = CarbonImmutable::now($timezone);

        if ($rawText === '') {
            return $this->failureResult($rawText, 'Teks transaksi kosong.', $now, $forcedType ?? TransactionType::Expense);
        }

        // 1. Detect transaction type & strip type prefix
        [$type, $workingText] = $this->detectTransactionType($rawText, $forcedType);

        // 2. Extract relative date ("kemarin", "hari ini") in household timezone
        [$occurredOn, $dateMatched, $workingText] = $this->extractDate($workingText, $now);

        // 3. Extract Amount (prioritizing suffixed/formatted monetary numbers over counts like "2 porsi")
        $amountInfo = $this->extractAmount($workingText);
        if ($amountInfo === null) {
            return $this->failureResult($rawText, 'Nominal transaksi tidak terdeteksi.', $occurredOn, $type);
        }

        $amount = $amountInfo['amount'];
        $remainingText = $amountInfo['remaining_text'];

        /** @var Collection<int, Account> $accounts */
        $accounts = Account::query()
            ->where('household_id', $household->id)
            ->whereNull('archived_at')
            ->orderBy('sort_order')
            ->get();

        // 4. Handle Transfer account pair vs single account
        if ($type === TransactionType::Transfer) {
            $transferInfo = $this->extractTransferAccounts($accounts, $remainingText, $defaultAccountId);
            if ($transferInfo['from'] === null || $transferInfo['to'] === null) {
                return $this->failureResult(
                    $rawText,
                    'Tentukan akun asal dan tujuan transfer (contoh: tf 500rb bni ke gopay).',
                    $occurredOn,
                    TransactionType::Transfer
                );
            }

            if ($transferInfo['from']->id === $transferInfo['to']->id) {
                return $this->failureResult(
                    $rawText,
                    'Akun asal dan akun tujuan transfer tidak boleh sama.',
                    $occurredOn,
                    TransactionType::Transfer
                );
            }

            $payee = $this->cleanPayee($transferInfo['remaining_text']);
            if ($payee === '') {
                $payee = "Transfer {$transferInfo['from']->name} → {$transferInfo['to']->name}";
            }

            return [
                'is_valid' => true,
                'type' => TransactionType::Transfer,
                'amount' => $amount,
                'formatted_amount' => Money::format($amount),
                'payee' => $payee,
                'account_id' => $transferInfo['from']->id,
                'account_name' => $transferInfo['from']->name,
                'to_account_id' => $transferInfo['to']->id,
                'to_account_name' => $transferInfo['to']->name,
                'account_matched' => true,
                'category_id' => null,
                'category_name' => 'Transfer',
                'allocation' => null,
                'occurred_on' => $occurredOn,
                'date_matched' => $dateMatched,
                'raw_text' => $rawText,
                'error_message' => null,
            ];
        }

        // 5. Extract Account from Household's active accounts (with per-user default fallback)
        $accountInfo = $this->extractAccount($accounts, $remainingText, $defaultAccountId);
        $account = $accountInfo['account'];
        $remainingText = $accountInfo['remaining_text'];

        // 6. Clean Payee & Description
        $payee = $this->cleanPayee($remainingText);
        if ($payee === '') {
            $payee = $type === TransactionType::Income ? 'Pemasukan' : 'Pengeluaran';
        }

        // 7. Determine Category
        $category = $this->determineCategory($household, $payee, $rawText, $type);
        $allocation = $type === TransactionType::Expense ? $category?->default_allocation : null;

        return [
            'is_valid' => true,
            'type' => $type,
            'amount' => $amount,
            'formatted_amount' => Money::format($amount),
            'payee' => $payee,
            'account_id' => $account?->id,
            'account_name' => $account !== null ? $account->name : 'Belum ada akun',
            'to_account_id' => null,
            'to_account_name' => null,
            'account_matched' => $accountInfo['matched'],
            'category_id' => $category?->id,
            'category_name' => $category?->name,
            'allocation' => $allocation,
            'occurred_on' => $occurredOn,
            'date_matched' => $dateMatched,
            'raw_text' => $rawText,
            'error_message' => null,
        ];
    }

    /**
     * Extract optional overrides from a receipt photo caption (account, amount, date, payee).
     *
     * @return array{
     *     amount: int|null,
     *     account_id: string|null,
     *     account_name: string|null,
     *     occurred_on: CarbonImmutable|null,
     *     note: string|null
     * }
     */
    public function parseCaptionHints(Household $household, string $caption, ?string $defaultAccountId = null): array
    {
        $clean = trim((string) preg_replace('/^\/(?:catat|expense|struk)(?:@[A-Za-z0-9_]+)?\s*/i', '', trim($caption)));
        if ($clean === '') {
            return [
                'amount' => null,
                'account_id' => null,
                'account_name' => null,
                'occurred_on' => null,
                'note' => null,
            ];
        }

        $timezone = $household->timezone ?: 'Asia/Jakarta';
        $now = CarbonImmutable::now($timezone);

        [$date, $dateMatched, $working] = $this->extractDate($clean, $now);

        $amount = null;
        $amountInfo = $this->extractAmount($working);
        if ($amountInfo !== null) {
            $amount = $amountInfo['amount'];
            $working = $amountInfo['remaining_text'];
        }

        /** @var Collection<int, Account> $accounts */
        $accounts = Account::query()
            ->where('household_id', $household->id)
            ->whereNull('archived_at')
            ->orderBy('sort_order')
            ->get();

        $accInfo = $this->extractAccount($accounts, $working, $defaultAccountId);
        $accountId = $accInfo['matched'] ? $accInfo['account']?->id : null;
        $accountName = $accInfo['matched'] ? $accInfo['account']?->name : null;
        $note = trim($accInfo['remaining_text']);

        return [
            'amount' => $amount,
            'account_id' => $accountId,
            'account_name' => $accountName,
            'occurred_on' => $dateMatched ? $date : null,
            'note' => $note !== '' ? $note : null,
        ];
    }

    /**
     * @return array{0: TransactionType, 1: string}
     */
    private function detectTransactionType(string $text, ?TransactionType $forcedType): array
    {
        if ($forcedType !== null) {
            $stripped = preg_replace('/^(?:\+|masuk|pemasukan|terima|tf|transfer|pindah)\s+/i', '', $text) ?? $text;

            return [$forcedType, trim($stripped)];
        }

        // Transfer: "tf ...", "transfer ...", "pindah ..."
        if (preg_match('/^(?:tf|transfer|pindah)\b\s*(.*)$/i', $text, $m)) {
            return [TransactionType::Transfer, trim($m[1])];
        }

        // Income: "+gaji 5jt", "+ 500rb bonus", "masuk 500rb", "pemasukan ...", "terima ..."
        if (preg_match('/^\+\s*(.+)$/u', $text, $m)) {
            return [TransactionType::Income, trim($m[1])];
        }

        if (preg_match('/^(?:masuk|pemasukan|terima)\b\s*(.*)$/i', $text, $m)) {
            return [TransactionType::Income, trim($m[1])];
        }

        // Common unmistakable income words at start (keep the word as payee)
        if (preg_match('/^(?:gaji|bonus|thr|dividen|cashback|refund)\b/i', $text)) {
            return [TransactionType::Income, $text];
        }

        return [TransactionType::Expense, $text];
    }

    /**
     * @return array{0: CarbonImmutable, 1: bool, 2: string}
     */
    private function extractDate(string $text, CarbonImmutable $now): array
    {
        if (preg_match('/\b(?:kemarin|yesterday)\b/i', $text)) {
            $cleaned = trim((string) preg_replace('/\b(?:kemarin|yesterday)\b/i', '', $text));
            $cleaned = preg_replace('/\s+/', ' ', $cleaned) ?? '';

            return [$now->subDay(), true, trim($cleaned)];
        }

        if (preg_match('/\b(?:hari\s+ini|today)\b/i', $text)) {
            $cleaned = trim((string) preg_replace('/\b(?:hari\s+ini|today)\b/i', '', $text));
            $cleaned = preg_replace('/\s+/', ' ', $cleaned) ?? '';

            return [$now, true, trim($cleaned)];
        }

        return [$now, false, $text];
    }

    /**
     * @return array{amount: int, remaining_text: string}|null
     */
    private function extractAmount(string $text): ?array
    {
        // Matches monetary tokens with offsets so we can score multiple numbers accurately
        $pattern = '/(?<!\S)(?:rp\.?\s*)?(\d+(?:[.,]\d+)?\s*(?:rb|ribu|k|jt|juta)|\d{1,3}(?:[.,]\d{3})+|\d+)(?!\S)/i';

        if (! preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $unitFollowRegex = '/^\s*(?:porsi|pcs|buah|biji|kg|gr|gram|liter|l|ml|botol|gelas|cup|x|kali|orang|org|bungkus|bks|pak|pack|dus|ikat|lembar|jam|hari|minggu|bulan)\b/i';

        $best = null;

        foreach ($matches[0] as $idx => $fullEntry) {
            $fullMatch = $fullEntry[0];
            $matchPos = $fullEntry[1];
            $rawMatch = $matches[1][$idx][0];
            $afterText = substr($text, $matchPos + strlen($fullMatch));

            $amount = $this->parseNormalizedAmount($rawMatch);
            if ($amount === null || $amount <= 0) {
                continue;
            }

            $hasPrefix = (bool) preg_match('/^rp\.?/i', ltrim($fullMatch));
            $hasSuffix = (bool) preg_match('/(?:rb|ribu|k|jt|juta)$/i', trim($rawMatch));
            $hasThousands = (bool) preg_match('/^\d{1,3}(?:[.,]\d{3})+$/', trim($rawMatch));
            $followedByUnit = ! $hasPrefix && ! $hasSuffix && (bool) preg_match($unitFollowRegex, $afterText);

            if ($followedByUnit && $amount < 1000) {
                // Skip quantity counts like "2 porsi", "3 pcs"
                continue;
            }

            $priority = 0;
            if ($hasPrefix || $hasSuffix) {
                $priority = 3;
            } elseif ($hasThousands) {
                $priority = 2;
            } elseif ($amount >= 1000) {
                $priority = 1;
            }

            // Pick highest priority; on tie, prefer later match (price usually follows item/quantity)
            if ($best === null || $priority >= $best['priority']) {
                $best = [
                    'priority' => $priority,
                    'amount' => $amount,
                    'pos' => $matchPos,
                    'len' => strlen($fullMatch),
                ];
            }
        }

        if ($best === null) {
            return null;
        }

        $remainingText = substr_replace($text, ' ', $best['pos'], $best['len']);

        return [
            'amount' => $best['amount'],
            'remaining_text' => trim(preg_replace('/\s+/', ' ', $remainingText) ?? ''),
        ];
    }

    private function parseNormalizedAmount(string $rawMatch): ?int
    {
        $normalized = strtolower(trim($rawMatch));
        $normalized = str_replace([' ', 'k', 'ribu', 'juta'], ['', 'rb', 'rb', 'jt'], $normalized);

        // Example: 1.5jt -> 1,5jt for Money::parse fraction support
        if (str_contains($normalized, '.') && (str_ends_with($normalized, 'rb') || str_ends_with($normalized, 'jt'))) {
            $normalized = str_replace('.', ',', $normalized);
        }

        // Convert comma thousands like 50,000 -> 50000
        if (preg_match('/^\d{1,3}(?:,\d{3})+$/', $normalized)) {
            $normalized = str_replace(',', '', $normalized);
        }

        try {
            $amount = Money::parse($normalized);
        } catch (\Throwable) {
            $cleanDigits = (int) preg_replace('/[^\d]/', '', $normalized);

            return $cleanDigits > 0 ? $cleanDigits : null;
        }

        return $amount > 0 ? $amount : null;
    }

    /**
     * @param Collection<int, Account> $accounts
     * @return array{from: Account|null, to: Account|null, remaining_text: string}
     */
    private function extractTransferAccounts(Collection $accounts, string $text, ?string $defaultAccountId): array
    {
        if ($accounts->isEmpty()) {
            return ['from' => null, 'to' => null, 'remaining_text' => $text];
        }

        // Split on "ke", "->", "→", "to"
        if (preg_match('/^(.*?)(?:\bke\b|\bto\b|->|→)\s*(.+)$/iu', $text, $m)) {
            $leftPart = trim($m[1]);
            $rightPart = trim($m[2]);

            $fromMatch = $this->findAccountInText($accounts, $leftPart);
            $toMatch = $this->findAccountInText($accounts, $rightPart);

            $fromAcc = $fromMatch['account'] ?? $this->resolveDefaultAccount($accounts, $defaultAccountId);
            $toAcc = $toMatch['account'];

            $remaining = trim($fromMatch['remaining_text'] . ' ' . $toMatch['remaining_text']);
            $remaining = preg_replace('/\s+/', ' ', $remaining) ?? '';

            return [
                'from' => $fromAcc,
                'to' => $toAcc,
                'remaining_text' => trim($remaining),
            ];
        }

        return ['from' => null, 'to' => null, 'remaining_text' => $text];
    }

    /**
     * @param Collection<int, Account> $accounts
     * @return array{account: Account|null, remaining_text: string, matched: bool}
     */
    private function extractAccount(Collection $accounts, string $text, ?string $defaultAccountId): array
    {
        if ($accounts->isEmpty()) {
            return ['account' => null, 'remaining_text' => $text, 'matched' => false];
        }

        $found = $this->findAccountInText($accounts, $text);
        if ($found['account'] !== null) {
            return [
                'account' => $found['account'],
                'remaining_text' => $found['remaining_text'],
                'matched' => true,
            ];
        }

        return [
            'account' => $this->resolveDefaultAccount($accounts, $defaultAccountId),
            'remaining_text' => $text,
            'matched' => false,
        ];
    }

    /**
     * @param Collection<int, Account> $accounts
     * @return array{account: Account|null, remaining_text: string}
     */
    private function findAccountInText(Collection $accounts, string $text): array
    {
        if (trim($text) === '') {
            return ['account' => null, 'remaining_text' => ''];
        }

        // 1. Exact full account name match (longest name first to avoid partial collisions)
        $sortedAccounts = $accounts->sortByDesc(static fn (Account $a): int => mb_strlen($a->name));

        foreach ($sortedAccounts as $acc) {
            $accName = strtolower($acc->name);
            if (preg_match('/\b' . preg_quote($accName, '/') . '\b/i', $text, $m)) {
                $cleanText = trim((string) preg_replace('/\b' . preg_quote($m[0], '/') . '\b/i', '', $text, 1));

                return ['account' => $acc, 'remaining_text' => trim(preg_replace('/\s+/', ' ', $cleanText) ?? '')];
            }
        }

        // 2. Alias match against account name
        foreach ($sortedAccounts as $acc) {
            $accName = strtolower($acc->name);
            foreach (self::ACCOUNT_ALIASES as $key => $synonyms) {
                if (str_contains($accName, $key)) {
                    foreach ($synonyms as $synonym) {
                        if (preg_match('/\b' . preg_quote($synonym, '/') . '\b/i', $text, $m)) {
                            $cleanText = trim((string) preg_replace('/\b' . preg_quote($m[0], '/') . '\b/i', '', $text, 1));

                            return ['account' => $acc, 'remaining_text' => trim(preg_replace('/\s+/', ' ', $cleanText) ?? '')];
                        }
                    }
                }
            }
        }

        // 3. Distinctive word match (e.g., "BNI Shadri" matched by "bni")
        foreach ($sortedAccounts as $acc) {
            $words = preg_split('/\s+/', strtolower($acc->name)) ?: [];
            foreach ($words as $word) {
                if (mb_strlen($word) < 3 || in_array($word, ['bank', 'akun', 'rekening', 'tabungan'], true)) {
                    continue;
                }
                if (preg_match('/\b' . preg_quote($word, '/') . '\b/i', $text, $m)) {
                    $cleanText = trim((string) preg_replace('/\b' . preg_quote($m[0], '/') . '\b/i', '', $text, 1));

                    return ['account' => $acc, 'remaining_text' => trim(preg_replace('/\s+/', ' ', $cleanText) ?? '')];
                }
            }
        }

        return ['account' => null, 'remaining_text' => $text];
    }

    /**
     * @param Collection<int, Account> $accounts
     */
    private function resolveDefaultAccount(Collection $accounts, ?string $defaultAccountId): ?Account
    {
        if ($defaultAccountId !== null) {
            $preferred = $accounts->firstWhere('id', $defaultAccountId);
            if ($preferred !== null) {
                return $preferred;
            }
        }

        return $accounts->first(fn (Account $a): bool => in_array($a->type->value, ['cash', 'bank', 'ewallet'], true))
            ?? $accounts->first();
    }

    private function cleanPayee(string $text): string
    {
        $text = trim($text);

        // Remove filler prefixes like "beli", "bayar", "buat", "untuk", "ke", "di", "dari"
        $cleaned = preg_replace('/^(?:beli|bayar|buat|untuk|ke|di|dari)\s+/i', '', $text);
        $cleaned = trim((string) $cleaned);

        // Remove trailing prepositions/fillers
        $cleaned = preg_replace('/\s+(?:di|ke|via|pake|pakai|dari)$/i', '', $cleaned);
        $cleaned = trim((string) $cleaned);

        return mb_convert_case($cleaned, MB_CASE_TITLE, 'UTF-8');
    }

    private function determineCategory(Household $household, string $payee, string $rawText, TransactionType $type): ?Category
    {
        // 1. History-based suggestion for this payee
        $suggested = $this->categorySuggester->suggestCategory($household, $payee, $type);
        if ($suggested !== null) {
            return $suggested;
        }

        $categoryType = $type === TransactionType::Income ? 'income' : 'expense';

        $categories = Category::query()
            ->where('household_id', $household->id)
            ->where('type', $categoryType)
            ->whereNull('archived_at')
            ->get();

        $combinedText = strtolower($payee . ' ' . $rawText);

        $keywordMap = $type === TransactionType::Income
            ? [
                'gaji' => ['gaji', 'salary', 'upah'],
                'bonus' => ['bonus', 'thr', 'insentif'],
                'freelance' => ['freelance', 'proyek', 'project', 'side'],
                'bisnis' => ['bisnis', 'usaha', 'jualan', 'omzet'],
                'investasi' => ['dividen', 'bunga', 'kupon', 'profit'],
                'hadiah' => ['hadiah', 'kado', 'angpao', 'hibah'],
                'lain' => ['refund', 'cashback', 'reimburse'],
            ]
            : [
                'bensin' => ['bensin', 'pertamax', 'pertalite', 'solar', 'spbu', 'shell', 'bbm'],
                'parkir' => ['parkir', 'toll', 'tol'],
                'kopi' => ['kopi', 'coffee', 'cafe', 'starbucks', 'kenangan', 'janji jiwa'],
                'makan' => ['makan', 'lunch', 'dinner', 'sarapan', 'nasi', 'bakso', 'mie', 'soto', 'warteg', 'resto', 'ayam', 'gofood', 'shopeefood', 'grabfood'],
                'dapur' => ['sayur', 'buah', 'beras', 'minyak', 'telur', 'pasar', 'daging', 'ikan'],
                'belanja' => ['superindo', 'indomaret', 'alfamart', 'alfamidi', 'lotte', 'hypermart', 'tokopedia', 'shopee'],
                'listrik' => ['listrik', 'pln', 'token'],
                'internet' => ['internet', 'wifi', 'indihome', 'biznet', 'myrepublic'],
                'pulsa' => ['pulsa', 'paket data', 'kuota', 'telkomsel', 'indosat', 'xl', 'byu'],
                'kesehatan' => ['obat', 'apotek', 'klinik', 'dokter', 'paracetamol', 'panadol', 'vitamin'],
                'hiburan' => ['netflix', 'spotify', 'youtube', 'bioskop', 'xxi', 'game', 'steam'],
            ];

        foreach ($keywordMap as $categoryHint => $keywords) {
            foreach ($keywords as $kw) {
                if (str_contains($combinedText, $kw)) {
                    $matched = $categories->first(function (Category $cat) use ($categoryHint, $kw): bool {
                        $catName = strtolower($cat->name);

                        return str_contains($catName, $categoryHint) || str_contains($catName, $kw);
                    });

                    if ($matched !== null) {
                        return $matched;
                    }
                }
            }
        }

        // 3. Fallback: match any category name directly
        foreach ($categories as $cat) {
            if (str_contains($combinedText, strtolower($cat->name))) {
                return $cat;
            }
        }

        // 4. Default: first subcategory or first category
        return $categories->first(fn (Category $c): bool => $c->parent_id !== null) ?? $categories->first();
    }

    /**
     * @return array{
     *     is_valid: bool,
     *     type: TransactionType,
     *     amount: int,
     *     formatted_amount: string,
     *     payee: string,
     *     account_id: string|null,
     *     account_name: string|null,
     *     to_account_id: string|null,
     *     to_account_name: string|null,
     *     account_matched: bool,
     *     category_id: string|null,
     *     category_name: string|null,
     *     allocation: AllocationCategory|null,
     *     occurred_on: CarbonImmutable,
     *     date_matched: bool,
     *     raw_text: string,
     *     error_message: string|null
     * }
     */
    private function failureResult(
        string $rawText,
        string $errorMessage,
        CarbonImmutable $occurredOn,
        TransactionType $type = TransactionType::Expense
    ): array {
        return [
            'is_valid' => false,
            'type' => $type,
            'amount' => 0,
            'formatted_amount' => 'Rp 0',
            'payee' => '',
            'account_id' => null,
            'account_name' => null,
            'to_account_id' => null,
            'to_account_name' => null,
            'account_matched' => false,
            'category_id' => null,
            'category_name' => null,
            'allocation' => null,
            'occurred_on' => $occurredOn,
            'date_matched' => false,
            'raw_text' => $rawText,
            'error_message' => $errorMessage,
        ];
    }
}
