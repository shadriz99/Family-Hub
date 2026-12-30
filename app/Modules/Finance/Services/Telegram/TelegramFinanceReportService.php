<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services\Telegram;

use App\Core\Models\Household;
use App\Core\Support\HouseholdContext;
use App\Core\Support\Money;
use App\Core\Support\PeriodResolver;
use App\Modules\Finance\Enums\PlannedStatus;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\Account;
use App\Modules\Finance\Models\PlannedItem;
use App\Modules\Finance\Models\Transaction;
use App\Modules\Finance\Services\AccountBalanceService;
use App\Modules\Finance\Services\AllocationService;
use App\Modules\Finance\Services\BudgetService;
use Carbon\CarbonImmutable;

final class TelegramFinanceReportService
{
    public function __construct(
        private readonly AccountBalanceService $balanceService,
        private readonly BudgetService $budgetService,
        private readonly AllocationService $allocationService,
        private readonly HouseholdContext $context,
    ) {
    }

    /**
     * @return array{text: string, keyboard: array<string, mixed>}
     */
    public function formatMenu(Household $household): array
    {
        $name = e($household->name);

        $text = "🏠 <b>Menu Family Hub — {$name}</b>\n\n"
            . "Pilih laporan atau fitur di bawah, atau langsung ketik transaksi:\n"
            . "• Pengeluaran: <code>kopi 25rb</code> / <code>ayam 2 porsi 40rb kemarin</code>\n"
            . "• Pemasukan: <code>+gaji 5jt bni</code>\n"
            . "• Transfer: <code>tf 500rb bni ke gopay</code>\n"
            . "• Struk OCR: kirim foto struk (caption opsional: <code>bca</code> / <code>kemarin</code>)";

        $keyboard = [
            'inline_keyboard' => [
                [
                    ['text' => '🏦 Saldo', 'callback_data' => 'menu:saldo'],
                    ['text' => '📅 Hari Ini', 'callback_data' => 'menu:hariini'],
                    ['text' => '⏪ Kemarin', 'callback_data' => 'menu:kemarin'],
                ],
                [
                    ['text' => '📊 Budget', 'callback_data' => 'menu:budget'],
                    ['text' => '🥧 Alokasi', 'callback_data' => 'menu:alokasi'],
                    ['text' => '📈 Periode', 'callback_data' => 'menu:periode'],
                ],
                [
                    ['text' => '🧾 Tagihan', 'callback_data' => 'menu:tagihan'],
                    ['text' => '🕒 Terakhir', 'callback_data' => 'menu:terakhir'],
                    ['text' => '⚙️ Akun Default', 'callback_data' => 'menu:akun'],
                ],
                [
                    ['text' => '🛒 Belanja', 'callback_data' => 'menu:belanja'],
                    ['text' => '✅ Tugas', 'callback_data' => 'menu:tugas'],
                    ['text' => '❓ Bantuan', 'callback_data' => 'menu:help'],
                ],
            ],
        ];

        return ['text' => $text, 'keyboard' => $keyboard];
    }

    public function formatSaldo(Household $household): string
    {
        return $this->context->runInContext($household, function () use ($household): string {
            $accounts = Account::query()
                ->where('household_id', $household->id)
                ->whereNull('archived_at')
                ->orderBy('sort_order')
                ->get();

            if ($accounts->isEmpty()) {
                return '🏦 <b>Ringkasan Saldo</b>' . "\n\n<i>Belum ada akun keuangan terdaftar.</i>";
            }

            $operational = $this->balanceService->getOperationalBalance($household);
            $savings = $this->balanceService->getSavingsBalance($household);
            $total = $this->balanceService->getTotalCombinedBalance($household);

            $lines = ['🏦 <b>Ringkasan Saldo Akun</b>', ''];

            foreach ($accounts as $acc) {
                $balance = $this->balanceService->getBalance($acc);
                $formatted = e(Money::format($balance));
                $accName = e($acc->name);
                $badge = $acc->type->value === 'savings' ? ' <i>(Tabungan)</i>' : '';
                $lines[] = "• <b>{$accName}</b>{$badge}: <code>{$formatted}</code>";
            }

            $lines[] = '';
            $lines[] = '💳 <b>Operasional:</b> <code>' . e(Money::format($operational)) . '</code>';
            if ($savings !== 0) {
                $lines[] = '🏛️ <b>Tabungan:</b> <code>' . e(Money::format($savings)) . '</code>';
            }
            $lines[] = '💰 <b>Total Gabungan:</b> <code>' . e(Money::format($total)) . '</code>';

            return implode("\n", $lines);
        });
    }

    public function formatHariIni(Household $household): string
    {
        return $this->context->runInContext($household, function () use ($household): string {
            $tz = $household->timezone ?: 'Asia/Jakarta';
            $today = CarbonImmutable::now($tz)->toDateString();

            $transactions = Transaction::query()
                ->with(['category', 'account'])
                ->where('household_id', $household->id)
                ->where('type', TransactionType::Expense)
                ->whereDate('occurred_on', $today)
                ->latest('created_at')
                ->get();

            $totalToday = (int) $transactions->sum('amount');
            $lines = [
                "📅 <b>Pengeluaran Hari Ini ({$today})</b>",
                'Total: <code>' . e(Money::format($totalToday)) . '</code> (' . $transactions->count() . ' transaksi)',
                '',
            ];

            if ($transactions->isEmpty()) {
                $lines[] = '<i>Belum ada pengeluaran tercatat hari ini.</i>';
            } else {
                foreach ($transactions->take(8) as $tx) {
                    $payee = e($tx->payee ?: 'Pengeluaran');
                    $amount = e(Money::format((int) $tx->amount));
                    $cat = $tx->category !== null ? ' · ' . e($tx->category->name) : '';
                    $lines[] = "• {$payee}: <code>{$amount}</code>{$cat}";
                }
                if ($transactions->count() > 8) {
                    $lines[] = '<i>(dan ' . ($transactions->count() - 8) . ' transaksi lainnya)</i>';
                }
            }

            return implode("\n", $lines);
        });
    }

    public function formatKemarin(Household $household): string
    {
        return $this->context->runInContext($household, function () use ($household): string {
            $tz = $household->timezone ?: 'Asia/Jakarta';
            $yesterday = CarbonImmutable::now($tz)->subDay()->toDateString();

            $transactions = Transaction::query()
                ->with(['category', 'account'])
                ->where('household_id', $household->id)
                ->where('type', TransactionType::Expense)
                ->whereDate('occurred_on', $yesterday)
                ->latest('created_at')
                ->get();

            $total = (int) $transactions->sum('amount');
            $lines = [
                "⏪ <b>Rekap Pengeluaran Kemarin ({$yesterday})</b>",
                'Total: <code>' . e(Money::format($total)) . '</code> (' . $transactions->count() . ' transaksi)',
                '',
            ];

            if ($transactions->isEmpty()) {
                $lines[] = '<i>Tidak ada pengeluaran tercatat kemarin.</i>';

                return implode("\n", $lines);
            }

            // Breakdown by category
            $byCategory = [];
            foreach ($transactions as $tx) {
                $catName = $tx->category !== null ? $tx->category->name : 'Lainnya';
                $byCategory[$catName] = ($byCategory[$catName] ?? 0) + (int) $tx->amount;
            }
            arsort($byCategory);

            $lines[] = '<b>Per Kategori:</b>';
            foreach (array_slice($byCategory, 0, 6, true) as $catName => $catTotal) {
                $pct = $total > 0 ? round(($catTotal / $total) * 100) : 0;
                $lines[] = '• ' . e($catName) . ': <code>' . e(Money::format($catTotal)) . "</code> ({$pct}%)";
            }

            $lines[] = '';
            $lines[] = '<b>Rincian Terbesar:</b>';
            foreach ($transactions->sortByDesc('amount')->take(5) as $tx) {
                $payee = e($tx->payee ?: 'Pengeluaran');
                $lines[] = "• {$payee}: <code>" . e(Money::format((int) $tx->amount)) . '</code>';
            }

            return implode("\n", $lines);
        });
    }

    public function formatBudget(Household $household): string
    {
        return $this->context->runInContext($household, function () use ($household): string {
            if (! $household->hasActiveFinancePeriod()) {
                return '📊 <b>Anggaran Periode Ini</b>' . "\n\n<i>Periode keuangan belum dikonfigurasi.</i>";
            }

            $resolver = PeriodResolver::for($household);
            $period = $resolver->current();
            $summary = $this->budgetService->getBudgetSummary($household, $period->key);

            $budgeted = $summary->filter(static fn (array $row): bool => $row['budget_amount'] > 0);
            $unbudgetedSpent = $summary->filter(static fn (array $row): bool => $row['budget_amount'] <= 0 && $row['spent_amount'] > 0);

            $periodLabel = e($period->start->format('d M') . ' – ' . $period->end->format('d M Y'));
            $lines = ["📊 <b>Anggaran Periode ({$periodLabel})</b>", ''];

            if ($budgeted->isEmpty()) {
                $lines[] = '<i>Belum ada anggaran kategori ditetapkan untuk periode ini.</i>';
            } else {
                $totalBudget = (int) $budgeted->sum('budget_amount');
                $totalSpent = (int) $budgeted->sum('spent_amount');
                $overallPct = $totalBudget > 0 ? round(($totalSpent / $totalBudget) * 100, 1) : 0.0;

                $lines[] = '<b>Total Terpakai:</b> <code>' . e(Money::format($totalSpent)) . '</code> / <code>' . e(Money::format($totalBudget)) . "</code> ({$overallPct}%)";
                $lines[] = '<code>' . $this->progressBar($overallPct) . '</code>';
                $lines[] = '';

                foreach ($budgeted->sortByDesc('percentage') as $row) {
                    $catName = e($row['category']->name);
                    $pct = (float) $row['percentage'];
                    $spent = e(Money::format((int) $row['spent_amount']));
                    $limit = e(Money::format((int) $row['budget_amount']));
                    $badge = $pct >= 100.0 ? '🔴' : ($pct >= 80.0 ? '⚠️' : '🟢');
                    $bar = $this->progressBar($pct, 8);
                    $lines[] = "{$badge} <b>{$catName}</b> — <b>{$pct}%</b>\n    <code>{$bar}</code> {$spent} / {$limit}";
                }
            }

            if ($unbudgetedSpent->isNotEmpty()) {
                $lines[] = '';
                $lines[] = '<b>Pengeluaran Tanpa Budget:</b>';
                foreach ($unbudgetedSpent->sortByDesc('spent_amount')->take(5) as $row) {
                    $lines[] = '• ' . e($row['category']->name) . ': <code>' . e(Money::format((int) $row['spent_amount'])) . '</code>';
                }
            }

            return implode("\n", $lines);
        });
    }

    public function formatAlokasi(Household $household): string
    {
        return $this->context->runInContext($household, function () use ($household): string {
            if (! $household->hasActiveFinancePeriod()) {
                return '🥧 <b>Alokasi Keuangan</b>' . "\n\n<i>Periode keuangan belum dikonfigurasi.</i>";
            }

            $resolver = PeriodResolver::for($household);
            $period = $resolver->current();
            $summary = $this->allocationService->getAllocationSummary($household, $period->key);

            $periodLabel = e($period->start->format('d M') . ' – ' . $period->end->format('d M Y'));
            $lines = ["🥧 <b>Alokasi Periode ({$periodLabel})</b>"];

            if ($summary['plan'] === null || $summary['income_base'] <= 0) {
                $lines[] = '';
                $lines[] = '<i>Belum ada rencana alokasi untuk periode ini.</i>';

                return implode("\n", $lines);
            }

            $lines[] = 'Basis Pemasukan: <code>' . e(Money::format((int) $summary['income_base'])) . '</code>';
            $lines[] = '';

            foreach ($summary['allocations'] as $bucket) {
                $target = (int) $bucket['target'];
                $used = (int) $bucket['used'];
                $planPct = (float) $bucket['percentage'];
                if ($target <= 0 && $used <= 0) {
                    continue;
                }
                $usedPct = $target > 0 ? round(($used / $target) * 100, 1) : 0.0;
                $badge = $usedPct >= 100.0 ? '🔴' : ($usedPct >= 80.0 ? '⚠️' : '🟢');
                $label = e($bucket['label']);
                $bar = $this->progressBar($usedPct, 8);
                $lines[] = "{$badge} <b>{$label}</b> ({$planPct}%): <b>{$usedPct}%</b>\n    <code>{$bar}</code> " . e(Money::format($used)) . ' / ' . e(Money::format($target));
            }

            if ($summary['debt_ratio'] !== null) {
                $warn = $summary['debt_ratio_warning'] ? ' ⚠️ <b>(&gt;30%)</b>' : '';
                $lines[] = '';
                $lines[] = "📌 <b>Rasio Cicilan:</b> {$summary['debt_ratio']}%{$warn}";
            }

            return implode("\n", $lines);
        });
    }

    public function formatPeriode(Household $household): string
    {
        return $this->context->runInContext($household, function () use ($household): string {
            if (! $household->hasActiveFinancePeriod()) {
                return '📈 <b>Ringkasan Periode</b>' . "\n\n<i>Periode keuangan belum dikonfigurasi.</i>";
            }

            $tz = $household->timezone ?: 'Asia/Jakarta';
            $now = CarbonImmutable::now($tz)->startOfDay();
            $resolver = PeriodResolver::for($household);
            $period = $resolver->current();

            $startDate = $period->start->toDateString();
            $endDate = $period->end->toDateString();

            $income = (int) Transaction::query()
                ->where('household_id', $household->id)
                ->where('type', TransactionType::Income)
                ->whereBetween('occurred_on', [$startDate, $endDate])
                ->sum('amount');

            $expense = (int) Transaction::query()
                ->where('household_id', $household->id)
                ->where('type', TransactionType::Expense)
                ->whereBetween('occurred_on', [$startDate, $endDate])
                ->sum('amount');

            $net = $income - $expense;
            $elapsedDays = max(1, (int) $period->start->diffInDays($now) + 1);
            $remainingDays = max(0, (int) $now->diffInDays($period->end->startOfDay()));
            $dailyBurn = (int) round($expense / $elapsedDays);
            $netIcon = $net >= 0 ? '🟢' : '🔴';

            $periodLabel = e($period->start->format('d M') . ' – ' . $period->end->format('d M Y'));

            return implode("\n", [
                "📈 <b>Ringkasan Periode ({$periodLabel})</b>",
                '',
                '💵 <b>Pemasukan:</b> <code>' . e(Money::format($income)) . '</code>',
                '💸 <b>Pengeluaran:</b> <code>' . e(Money::format($expense)) . '</code>',
                "{$netIcon} <b>Arus Kas Bersih:</b> <code>" . e(Money::format($net)) . '</code>',
                '',
                '🔥 <b>Rata-rata Harian:</b> <code>' . e(Money::format($dailyBurn)) . '/hari</code>',
                "⏳ <b>Progres:</b> Hari ke-{$elapsedDays} (sisa {$remainingDays} hari)",
            ]);
        });
    }

    public function formatTagihan(Household $household): string
    {
        return $this->context->runInContext($household, function () use ($household): string {
            $tz = $household->timezone ?: 'Asia/Jakarta';
            $today = CarbonImmutable::now($tz)->startOfDay();
            $horizon = $today->addDays(7);

            $items = PlannedItem::query()
                ->where('household_id', $household->id)
                ->whereIn('status', [PlannedStatus::Planned, PlannedStatus::Partial])
                ->whereDate('due_date', '<=', $horizon->toDateString())
                ->orderBy('due_date')
                ->take(12)
                ->get();

            $lines = ['🧾 <b>Tagihan Jatuh Tempo (s.d. 7 Hari ke Depan)</b>', ''];

            if ($items->isEmpty()) {
                $lines[] = '<i>Tidak ada tagihan jatuh tempo dalam 7 hari ke depan.</i>';

                return implode("\n", $lines);
            }

            $totalRemaining = 0;
            foreach ($items as $item) {
                $due = CarbonImmutable::parse($item->due_date)->startOfDay();
                $remaining = max(0, (int) $item->amount - (int) $item->paid_amount);
                $totalRemaining += $remaining;
                $isOverdue = $due->lessThan($today);
                $isToday = $due->equalTo($today);
                $badge = $isOverdue ? '🔴 Terlambat' : ($isToday ? '🟠 Hari ini' : '🗓️ ' . $due->format('d M'));
                $name = e($item->name);
                $lines[] = "• <b>{$name}</b>: <code>" . e(Money::format($remaining)) . "</code> ({$badge})";
            }

            $lines[] = '';
            $lines[] = '💰 <b>Total Sisa Tagihan:</b> <code>' . e(Money::format($totalRemaining)) . '</code>';

            return implode("\n", $lines);
        });
    }

    public function formatTerakhir(Household $household): string
    {
        return $this->context->runInContext($household, function () use ($household): string {
            $transactions = Transaction::query()
                ->with(['account', 'toAccount', 'category'])
                ->where('household_id', $household->id)
                ->latest('occurred_on')
                ->latest('created_at')
                ->take(5)
                ->get();

            $lines = ['🕒 <b>5 Transaksi Terakhir</b>', ''];

            if ($transactions->isEmpty()) {
                $lines[] = '<i>Belum ada transaksi tercatat.</i>';

                return implode("\n", $lines);
            }

            foreach ($transactions as $tx) {
                $icon = match ($tx->type) {
                    TransactionType::Income => '💵',
                    TransactionType::Transfer => '🔄',
                    TransactionType::Expense => '💸',
                };
                $date = CarbonImmutable::parse($tx->occurred_on)->format('d/m');
                $payee = e($tx->payee ?: $tx->type->label());
                $amt = e(Money::format((int) $tx->amount));
                $acc = e($tx->account !== null ? $tx->account->name : '-');
                if ($tx->type === TransactionType::Transfer && $tx->toAccount !== null) {
                    $acc .= ' → ' . e($tx->toAccount->name);
                }
                $lines[] = "{$icon} <b>{$payee}</b> <code>{$amt}</code>\n    <i>{$date} · {$acc}</i>";
            }

            return implode("\n", $lines);
        });
    }

    public function progressBar(float $percent, int $width = 10): string
    {
        $clamped = max(0.0, min(100.0, $percent));
        $filled = (int) round(($clamped / 100.0) * $width);

        return str_repeat('▓', $filled) . str_repeat('░', max(0, $width - $filled));
    }
}
