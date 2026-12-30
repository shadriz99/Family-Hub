<div class="mx-auto max-w-xl space-y-6">
    <div class="flex items-center justify-between gap-2">
        <a href="{{ route('finance.transactions.index') }}" class="text-xs font-bold text-current/60 hover:underline">
            &larr; Kembali ke Daftar Transaksi
        </a>

        <div class="flex items-center gap-2">
            <a href="{{ route('finance.transactions.edit', $tx->id) }}"
               class="inline-flex items-center gap-1 rounded-xl border border-current/15 bg-current/5 px-3 py-1.5 text-xs font-bold text-[#263c32] dark:text-[#f3f1e8] hover:bg-current/10">
                <x-heroicon-o-pencil class="size-3.5" />
                <span>Edit</span>
            </a>

            <button wire:click="deleteTransaction"
                    wire:confirm="Yakin ingin menghapus transaksi ini? Saldo akun akan dikembalikan."
                    class="rounded-xl px-3 py-1.5 text-xs font-bold text-[#ad3f45] hover:bg-rose-500/10">
                Hapus Transaksi
            </button>
        </div>
    </div>

    @if (session()->has('message'))
        <div class="rounded-2xl bg-[#28543e]/10 dark:bg-[#bad6ae]/10 p-4 text-xs sm:text-sm font-semibold text-[#28543e] dark:text-[#bad6ae]">
            {{ session('message') }}
        </div>
    @endif

    <div class="rounded-3xl border border-current/10 bg-[#fffefa] p-6 shadow-sm transition-colors dark:bg-[#1f2c25]">
        <div class="flex items-center justify-between border-b border-current/10 pb-4">
            <div class="flex items-center gap-3">
                <div class="flex size-11 items-center justify-center rounded-2xl {{ $tx->type->value === 'income' ? 'bg-[#28543e]/10 dark:bg-[#bad6ae]/15 text-[#28543e] dark:text-[#bad6ae]' : ($tx->type->value === 'transfer' ? 'bg-blue-500/10 text-blue-600' : 'bg-rose-500/10 text-[#ad3f45]') }}">
                    @if($tx->type->value === 'income')
                        <x-heroicon-o-arrow-down-left class="size-6" />
                    @elseif($tx->type->value === 'transfer')
                        <x-heroicon-o-arrows-right-left class="size-6" />
                    @else
                        <x-heroicon-o-arrow-up-right class="size-6" />
                    @endif
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-current/50">{{ $tx->type->label() }}</span>
                        @if($tx->splits->isNotEmpty())
                            <span class="rounded-full bg-[#28543e]/15 dark:bg-[#bad6ae]/20 px-2 py-0.5 text-[10px] font-bold text-[#28543e] dark:text-[#bad6ae]">
                                Split ({{ $tx->splits->count() }})
                            </span>
                        @endif
                    </div>
                    <h2 class="text-lg font-black text-[#263c32] dark:text-[#f3f1e8]">
                        {{ $tx->splits->isNotEmpty() ? 'Transaksi Multi-Kategori' : ($tx->category?->name ?? ($tx->type->value === 'transfer' ? 'Transfer Antar Akun' : 'Transaksi')) }}
                    </h2>
                </div>
            </div>

            <div class="text-right">
                <div class="text-2xl font-black {{ $tx->type->value === 'income' ? 'text-[#28543e] dark:text-[#bad6ae]' : ($tx->type->value === 'transfer' ? 'text-blue-600 dark:text-blue-400' : 'text-[#ad3f45] dark:text-[#ffafb1]') }}">
                    <x-money :amount="$tx->amount" />
                </div>
                <div class="text-xs text-current/50">{{ $tx->occurred_on->translatedFormat('d F Y') }}</div>
            </div>
        </div>

        <div class="mt-5 space-y-3 divide-y divide-current/5 text-xs sm:text-sm">
            <div class="flex justify-between py-2">
                <span class="text-current/60">Akun Sumber</span>
                <span class="font-bold text-[#263c32] dark:text-[#f3f1e8]">{{ $tx->account?->name ?? '-' }}</span>
            </div>

            @if($tx->toAccount)
                <div class="flex justify-between py-2">
                    <span class="text-current/60">Akun Tujuan</span>
                    <span class="font-bold text-[#263c32] dark:text-[#f3f1e8]">{{ $tx->toAccount?->name ?? '-' }}</span>
                </div>
            @endif

            @if($tx->payee)
                <div class="flex justify-between py-2">
                    <span class="text-current/60">Penerima / Pihak</span>
                    <span class="font-bold text-[#263c32] dark:text-[#f3f1e8]">{{ $tx->payee }}</span>
                </div>
            @endif

            @if($tx->note)
                <div class="flex justify-between py-2">
                    <span class="text-current/60">Catatan</span>
                    <span class="font-medium text-[#263c32] dark:text-[#f3f1e8]">{{ $tx->note }}</span>
                </div>
            @endif

            @if($tx->allocation)
                <div class="flex justify-between py-2">
                    <span class="text-current/60">Alokasi Anggaran</span>
                    <span class="font-bold text-[#28543e] dark:text-[#bad6ae]">{{ $tx->allocation->label() }}</span>
                </div>
            @endif

            @if($tx->allocation_detail)
                <div class="flex justify-between py-2">
                    <span class="text-current/60">Tujuan Penempatan Dana</span>
                    <span class="font-bold text-teal-600 dark:text-teal-400">{{ $tx->allocation_detail }}</span>
                </div>
            @endif

            @if($tx->plannedItem)
                <div class="flex justify-between py-2">
                    <span class="text-current/60">Terkait Rencana</span>
                    <a href="{{ route('finance.plan.index') }}#item-{{ $tx->plannedItem->id }}" class="font-bold text-blue-600 underline">
                        {{ $tx->plannedItem->name }}
                    </a>
                </div>
            @endif

            <div class="flex justify-between py-2">
                <span class="text-current/60">Dicatat Oleh</span>
                <span class="font-medium text-[#263c32] dark:text-[#f3f1e8]">{{ $tx->creator?->name ?? 'Sistem' }} ({{ $tx->created_at?->diffForHumans() }})</span>
            </div>
        </div>

        {{-- Complete Split Breakdown Table --}}
        @if($tx->splits->isNotEmpty())
            <div class="mt-6 border-t border-current/10 pt-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-current/60 mb-3">
                    Rincian Split Kategori ({{ $tx->splits->count() }} bagian)
                </h3>
                <div class="overflow-x-auto rounded-2xl border border-current/10">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-current/5 text-current/60">
                            <tr>
                                <th class="px-3 py-2 font-bold">Kategori</th>
                                <th class="px-3 py-2 font-bold">Catatan</th>
                                <th class="px-3 py-2 font-bold text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-current/5">
                            @foreach($tx->splits as $split)
                                <tr>
                                    <td class="px-3 py-2.5 font-bold text-[#263c32] dark:text-[#f3f1e8]">
                                        @if($split->category?->parent)
                                            <span class="text-current/50 font-normal">{{ $split->category->parent->name }} &rsaquo;</span>
                                        @endif
                                        {{ $split->category?->name ?? '-' }}
                                    </td>
                                    <td class="px-3 py-2.5 text-current/60">
                                        {{ $split->notes ?: '-' }}
                                    </td>
                                    <td class="px-3 py-2.5 text-right font-black tabular-nums text-[#ad3f45] dark:text-[#ffafb1]">
                                        <x-money :amount="$split->amount" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</div>
