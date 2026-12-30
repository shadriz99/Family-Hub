<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl sm:text-2xl font-black tracking-tight text-[#263c32] dark:text-[#f3f1e8]">Laporan Keuangan</h1>
            <p class="text-xs sm:text-sm text-current/60">Analisis arus kas, distribusi pengeluaran, tren bulanan, dan posisi hutang</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-period-switcher
                :current="$period->start->translatedFormat('d M') . ' - ' . $period->end->translatedFormat('d M Y')"
                :prevUrl="route('finance.reports.index', ['period' => $prevPeriod->key])"
                :nextUrl="route('finance.reports.index', ['period' => $nextPeriod->key])"
            />

            <a href="{{ route('finance.export.transactions', ['period' => $period->key]) }}"
               class="inline-flex items-center gap-1.5 rounded-2xl border border-current/15 bg-current/5 px-3.5 py-2 text-xs sm:text-sm font-bold hover:bg-current/10">
                <x-heroicon-o-arrow-down-tray class="size-4" />
                <span>Ekspor CSV</span>
            </a>
        </div>
    </div>

    {{-- Period Cash Flow Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-3xl border border-current/10 bg-[#fffefa] p-5 shadow-sm transition-colors dark:bg-[#1f2c25]">
            <span class="text-xs font-semibold text-current/60">Total Pemasukan Riil</span>
            <div class="mt-2 text-2xl font-black tracking-tight text-[#28543e] dark:text-[#bad6ae]">
                <x-money :amount="$totalIncome" />
            </div>
            <p class="mt-1 text-xs text-current/50">Seluruh uang masuk aktual periode ini</p>
        </div>

        <div class="rounded-3xl border border-current/10 bg-[#fffefa] p-5 shadow-sm transition-colors dark:bg-[#1f2c25]">
            <span class="text-xs font-semibold text-current/60">Total Pengeluaran Riil</span>
            <div class="mt-2 text-2xl font-black tracking-tight text-[#ad3f45] dark:text-[#ffafb1]">
                <x-money :amount="$totalExpense" />
            </div>
            <p class="mt-1 text-xs text-current/50">Kewajiban + belanja variabel</p>
        </div>

        <div class="rounded-3xl border border-current/10 bg-[#fffefa] p-5 shadow-sm transition-colors dark:bg-[#1f2c25]">
            <span class="text-xs font-semibold text-current/60">Arus Kas Bersih (Net)</span>
            <div class="mt-2 text-2xl font-black tracking-tight {{ $netCashFlow < 0 ? 'text-[#ad3f45]' : 'text-[#28543e] dark:text-[#bad6ae]' }}">
                <x-money :amount="$netCashFlow" />
            </div>
            <p class="mt-1 text-xs text-current/50">{{ $netCashFlow >= 0 ? 'Surplus tabungan' : 'Defisit periode' }}</p>
        </div>
    </div>

    {{-- Liabilities & Receivables Summary (US-FIN-09 AC4) --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="rounded-3xl border border-current/10 bg-[#fffefa] p-5 shadow-sm transition-colors dark:bg-[#1f2c25]">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-[#ad3f45]">Total Sisa Hutang Keluarga</span>
                <x-heroicon-o-banknotes class="size-5 text-[#ad3f45]" />
            </div>
            <div class="mt-2 text-2xl font-black text-[#ad3f45] dark:text-[#ffafb1]">
                <x-money :amount="$totalPayableRemaining" />
            </div>
            <p class="mt-1 text-xs text-current/50">Total kewajiban pinjaman yang masih harus dilunasi</p>
        </div>

        <div class="rounded-3xl border border-current/10 bg-[#fffefa] p-5 shadow-sm transition-colors dark:bg-[#1f2c25]">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-[#28543e]">Total Sisa Piutang (Hak Tagih)</span>
                <x-heroicon-o-banknotes class="size-5 text-[#28543e]" />
            </div>
            <div class="mt-2 text-2xl font-black text-[#28543e] dark:text-[#bad6ae]">
                <x-money :amount="$totalReceivableRemaining" />
            </div>
            <p class="mt-1 text-xs text-current/50">Total pinjaman yang dipinjamkan ke pihak lain</p>
        </div>
    </div>

    {{-- Expense Distribution by Category (US-FIN-09 AC2) --}}
    <div class="rounded-3xl border border-current/10 bg-[#fffefa] p-5 sm:p-6 shadow-sm transition-colors dark:bg-[#1f2c25]">
        <div class="mb-4">
            <h2 class="text-base font-bold text-[#263c32] dark:text-[#f3f1e8]">Distribusi Pengeluaran per Kategori</h2>
            <p class="text-xs text-current/60">Peringkat pos pengeluaran terbesar periode {{ $period->start->translatedFormat('F Y') }}</p>
        </div>

        <div class="space-y-2">
            @forelse($categoryBreakdown as $row)
                <a href="{{ route('finance.transactions.index', ['period' => $period->key, 'category' => $row['category']->id, 'type' => 'expense']) }}"
                   class="block rounded-2xl p-2 -mx-2 transition-colors hover:bg-current/5 group">
                    <div class="flex items-center justify-between text-xs font-bold mb-1">
                        <span class="text-[#263c32] dark:text-[#f3f1e8] group-hover:text-[#28543e] dark:group-hover:text-[#bad6ae] group-hover:underline">
                            {{ $row['category']->name }}
                        </span>
                        <span>
                            <x-money :amount="$row['amount']" />
                            <span class="text-current/50 font-normal">({{ $row['percentage'] }}%)</span>
                        </span>
                    </div>
                    <div class="h-2 w-full overflow-hidden rounded-full bg-current/10">
                        <div class="h-full rounded-full bg-[#28543e] dark:bg-[#bad6ae] transition-all" style="width: {{ $row['percentage'] }}%"></div>
                    </div>
                </a>
            @empty
                <div class="rounded-2xl border border-dashed border-current/15 p-8 text-center text-xs text-current/60">
                    Belum ada pengeluaran tercatat pada periode ini.
                </div>
            @endforelse
        </div>
    </div>

    {{-- 12 Periods Cash Flow Trend (US-FIN-09 AC3) --}}
    <div class="rounded-3xl border border-current/10 bg-[#fffefa] p-5 sm:p-6 shadow-sm transition-colors dark:bg-[#1f2c25]">
        <div class="mb-4">
            <h2 class="text-base font-bold text-[#263c32] dark:text-[#f3f1e8]">Tren Arus Kas (12 Periode Terakhir)</h2>
            <p class="text-xs text-current/60">Perbandingan pergerakan pemasukan, pengeluaran, dan surplus tabungan</p>
        </div>

        @php
            $maxTrendValue = max(1, (int) collect($twelvePeriods)->flatMap(static fn (array $tp): array => [$tp['income'], $tp['expense']])->max());
        @endphp

        {{-- Clickable Monthly Trend Bars --}}
        <div class="mb-5 grid grid-cols-6 sm:grid-cols-12 gap-2 items-end h-32 pt-2">
            @foreach($twelvePeriods as $tp)
                @php
                    $incH = $tp['income'] > 0 ? max(6, (int) round(($tp['income'] / $maxTrendValue) * 100)) : 2;
                    $expH = $tp['expense'] > 0 ? max(6, (int) round(($tp['expense'] / $maxTrendValue) * 100)) : 2;
                @endphp
                <a href="{{ route('finance.transactions.index', ['period' => $tp['period']->key]) }}"
                   title="{{ $tp['label'] }} — Masuk: {{ \App\Core\Support\Money::format($tp['income']) }}, Keluar: {{ \App\Core\Support\Money::format($tp['expense']) }}"
                   class="group flex h-full flex-col items-center justify-end gap-1 rounded-xl p-1 transition-colors hover:bg-current/5">
                    <div class="flex h-24 w-full items-end justify-center gap-1">
                        <div class="w-2.5 rounded-t bg-[#28543e]/80 dark:bg-[#bad6ae]/80 group-hover:opacity-100 transition-all" style="height: {{ $incH }}%"></div>
                        <div class="w-2.5 rounded-t bg-[#ad3f45]/80 dark:bg-[#ffafb1]/80 group-hover:opacity-100 transition-all" style="height: {{ $expH }}%"></div>
                    </div>
                    <span class="text-[10px] font-bold text-current/60 group-hover:text-[#28543e] dark:group-hover:text-[#bad6ae] truncate max-w-full">
                        {{ $tp['period']->start->translatedFormat('M') }}
                    </span>
                </a>
            @endforeach
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-current/10 text-current/60">
                        <th class="py-2 font-bold">Periode</th>
                        <th class="py-2 font-bold text-right">Pemasukan</th>
                        <th class="py-2 font-bold text-right">Pengeluaran</th>
                        <th class="py-2 font-bold text-right">Selisih Bersih</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-current/5">
                    @foreach($twelvePeriods as $tp)
                        <tr class="hover:bg-current/5">
                            <td class="py-2.5 font-bold">
                                <a href="{{ route('finance.transactions.index', ['period' => $tp['period']->key]) }}"
                                   class="text-[#263c32] dark:text-[#f3f1e8] hover:text-[#28543e] dark:hover:text-[#bad6ae] hover:underline">
                                    {{ $tp['label'] }}
                                </a>
                            </td>
                            <td class="py-2.5 text-right text-[#28543e] dark:text-[#bad6ae] font-semibold">
                                <a href="{{ route('finance.transactions.index', ['period' => $tp['period']->key, 'type' => 'income']) }}" class="hover:underline">
                                    <x-money :amount="$tp['income']" />
                                </a>
                            </td>
                            <td class="py-2.5 text-right text-[#ad3f45] dark:text-[#ffafb1] font-semibold">
                                <a href="{{ route('finance.transactions.index', ['period' => $tp['period']->key, 'type' => 'expense']) }}" class="hover:underline">
                                    <x-money :amount="$tp['expense']" />
                                </a>
                            </td>
                            <td class="py-2.5 text-right font-black {{ $tp['net'] < 0 ? 'text-[#ad3f45] dark:text-[#ffafb1]' : 'text-[#28543e] dark:text-[#bad6ae]' }}">
                                <x-money :amount="$tp['net']" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
