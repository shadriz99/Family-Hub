<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Core\Support\HouseholdContext;
use App\Core\Support\Money;
use App\Core\Support\PeriodResolver;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\Transaction;
use App\Modules\Finance\Models\TransactionSplit;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportTransactionsCsvController
{
    public function __invoke(Request $request, HouseholdContext $context): StreamedResponse
    {
        $household = $context->current();
        $tz = $household->timezone ?: 'Asia/Jakarta';

        $query = Transaction::query()
            ->where('household_id', $household->id)
            ->with([
                'account' => static fn ($q) => $q->withTrashed(),
                'toAccount' => static fn ($q) => $q->withTrashed(),
                'category' => static fn ($q) => $q->withTrashed(),
                'splits.category' => static fn ($q) => $q->withTrashed(),
                'creator',
            ])
            ->orderByDesc('occurred_on')
            ->orderByDesc('created_at');

        // Period filter (matches Transactions/Index ?period=YYYY-MM-DD)
        if ($request->filled('period')) {
            try {
                $period = PeriodResolver::for($household)->fromKey($request->string('period')->value());
                $query->whereBetween('occurred_on', [
                    $period->start->toDateString(),
                    $period->end->toDateString(),
                ]);
            } catch (InvalidArgumentException) {
                // Ignore invalid period key
            }
        }

        // Type filter (supports 'expense', 'income', 'transfer'; ignores 'all')
        if ($request->filled('type')) {
            $rawType = $request->string('type')->value();
            if ($rawType !== 'all') {
                $typeEnum = TransactionType::tryFrom($rawType);
                if ($typeEnum !== null) {
                    $query->where('type', $typeEnum);
                }
            }
        }

        // Account filter (supports both ?account= from Transactions/Index and ?account_id=)
        $accId = $request->string('account')->value() ?: $request->string('account_id')->value();
        if ($accId !== '') {
            $query->where(static function ($q) use ($accId): void {
                $q->where('account_id', $accId)->orWhere('to_account_id', $accId);
            });
        }

        // Category filter (supports both ?category= from Transactions/Index and ?category_id=, including splits)
        $catId = $request->string('category')->value() ?: $request->string('category_id')->value();
        if ($catId !== '') {
            $query->where(static function ($q) use ($catId): void {
                $q->where('category_id', $catId)
                    ->orWhereHas('splits', static fn ($sq) => $sq->where('category_id', $catId));
            });
        }

        // Creator filter (supports both ?by= from Transactions/Index and ?created_by=)
        $byId = $request->string('by')->value() ?: $request->string('created_by')->value();
        if ($byId !== '') {
            $query->where('created_by', $byId);
        }

        // Search filter (matches Transactions/Index ?search=)
        $search = trim($request->string('search')->value());
        if ($search !== '') {
            $term = '%' . $search . '%';
            $query->where(static function ($q) use ($term): void {
                $q->where('note', 'like', $term)
                    ->orWhere('payee', 'like', $term);
            });
        }

        // Explicit date range filters (?from=YYYY-MM-DD&to=YYYY-MM-DD)
        if ($request->filled('from')) {
            $fromDate = $this->parseDateOrNull($request->string('from')->value(), $tz);
            if ($fromDate !== null) {
                $query->where('occurred_on', '>=', $fromDate->toDateString());
            }
        }

        if ($request->filled('to')) {
            $toDate = $this->parseDateOrNull($request->string('to')->value(), $tz);
            if ($toDate !== null) {
                $query->where('occurred_on', '<=', $toDate->toDateString());
            }
        }

        $filename = 'transaksi-' . CarbonImmutable::now($tz)->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query, $context, $household): void {
            $context->runInContext($household, function () use ($query): void {
                $handle = fopen('php://output', 'w');
                if ($handle === false) {
                    return;
                }

                // UTF-8 BOM for Excel compatibility
                fputs($handle, "\xEF\xBB\xBF");

                // CSV Header
                fputcsv($handle, [
                    'Tanggal',
                    'Tipe',
                    'Akun Sumber',
                    'Akun Tujuan',
                    'Kategori',
                    'Alokasi',
                    'Penerima/Pemberi',
                    'Catatan',
                    'Nominal (Rp)',
                    'Pencatat',
                ]);

                $query->chunk(500, function ($transactions) use ($handle): void {
                    foreach ($transactions as $tx) {
                        if ($tx->splits->isNotEmpty()) {
                            $categoryCell = 'Split: ' . $tx->splits
                                ->map(static fn (TransactionSplit $s): string => ($s->category->name ?? '-') . ' (' . Money::format($s->amount) . ')')
                                ->implode('; ');
                            $categoryCell = $this->escapeCsvCell($categoryCell);
                        } else {
                            $categoryCell = $tx->category !== null ? $this->escapeCsvCell($tx->category->name) : '-';
                        }

                        fputcsv($handle, [
                            $tx->occurred_on->toDateString(),
                            $this->escapeCsvCell($tx->type->label()),
                            $tx->account !== null ? $this->escapeCsvCell($tx->account->name) : '-',
                            $tx->toAccount !== null ? $this->escapeCsvCell($tx->toAccount->name) : '-',
                            $categoryCell,
                            $tx->allocation !== null ? $this->escapeCsvCell($tx->allocation->label()) : '-',
                            $tx->payee !== null && $tx->payee !== '' ? $this->escapeCsvCell($tx->payee) : '-',
                            $tx->note !== null && $tx->note !== '' ? $this->escapeCsvCell($tx->note) : '-',
                            $tx->amount,
                            $tx->creator !== null ? $this->escapeCsvCell($tx->creator->name) : '-',
                        ]);
                    }
                });

                fclose($handle);
            });
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Neutralizes spreadsheet formula injection (CWE-1236).
     */
    private function escapeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }

    private function parseDateOrNull(string $raw, string $tz): ?CarbonImmutable
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim($raw), $m)) {
            return null;
        }

        if (! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return CarbonImmutable::createFromFormat('!Y-m-d', trim($raw), $tz);
    }
}
