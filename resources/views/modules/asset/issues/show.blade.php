<div class="mx-auto max-w-4xl px-4 py-6 sm:px-6 lg:px-8">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('assets.issues') }}" class="text-xs text-[#637067] hover:text-[#263c32] dark:hover:text-white">
                    ← Kembali ke Kerusakan
                </a>
                <span class="text-[#637067]">/</span>
                <span class="text-xs text-[#637067] dark:text-[#637067]">Laporan Kerusakan</span>
            </div>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#263c32] dark:text-[#f3f1e8]">
                {{ $issue->title }}
            </h1>
            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                <span class="rounded-md px-2 py-0.5 font-medium {{ $issue->priority->badgeClass() }}">
                    Prioritas {{ $issue->priority->label() }}
                </span>
                <span class="rounded-md px-2 py-0.5 font-medium {{ $issue->status->badgeClass() }}">
                    {{ $issue->status->label() }}
                </span>
                @if($issue->asset)
                    <span>•</span>
                    <a href="{{ route('assets.show', $issue->asset->id) }}" class="text-[#28543e] hover:underline">
                        <x-heroicon-o-cube class="inline-block size-3.5 align-text-bottom" /> {{ $issue->asset->name }}
                    </a>
                @endif
                @if($issue->location)
                    <span>•</span>
                    <span class='inline-flex items-center gap-1'><x-heroicon-o-map-pin class="size-4 text-[#637067] dark:text-[#b2beb2]" /> {{ $issue->location->name }}</span>
                @endif
            </div>
        </div>

        {{-- Workflow Action Buttons --}}
        <div class="flex flex-wrap items-center gap-2">
            @if(in_array($issue->status->value, ['open', 'scheduled', 'in_progress']))
                @if($issue->asset)
                    <a href="{{ route('assets.services.create', ['asset' => $issue->asset_id, 'issue' => $issue->id]) }}" class="inline-flex items-center rounded-xl bg-[#28543e] px-3.5 py-2 text-xs font-semibold text-white dark:bg-[#bad6ae] dark:text-[#151f1b] shadow-xs hover:opacity-90">
                        + Catat Servis Selesai
                    </a>
                @else
                    <button wire:click="openResolveModal(true)" class="inline-flex items-center rounded-xl bg-[#28543e] px-3.5 py-2 text-xs font-semibold text-white dark:bg-[#bad6ae] dark:text-[#151f1b] shadow-xs hover:opacity-90">
                        + Selesaikan & Catat Biaya
                    </button>
                @endif

                @if($issue->status->value === 'open')
                    <button wire:click="openScheduleModal" class="inline-flex items-center rounded-xl border border-current/10 bg-[#fffefa] px-3 py-2 text-xs font-semibold text-[#263c32] shadow-xs hover:bg-current/5 dark:bg-[#1f2c25] dark:text-[#b2beb2]">
                        <x-heroicon-o-calendar class="mr-1 inline-block size-4 align-text-bottom" /> Jadwalkan Teknisi
                    </button>
                    <button wire:click="markInProgress" class="inline-flex items-center rounded-xl border border-current/10 bg-[#fffefa] px-3 py-2 text-xs font-semibold text-[#263c32] shadow-xs hover:bg-current/5 dark:bg-[#1f2c25] dark:text-[#b2beb2]">
                        Sedang Dikerjakan
                    </button>
                @elseif($issue->status->value === 'scheduled')
                    <button wire:click="openScheduleModal" class="inline-flex items-center rounded-xl border border-current/10 bg-[#fffefa] px-3 py-2 text-xs font-semibold text-[#263c32] shadow-xs hover:bg-current/5 dark:bg-[#1f2c25] dark:text-[#b2beb2]">
                        <x-heroicon-o-calendar class="mr-1 inline-block size-4 align-text-bottom" /> Jadwal Ulang
                    </button>
                    <button wire:click="markInProgress" class="inline-flex items-center rounded-xl border border-amber-500/30 bg-amber-500/10 px-3 py-2 text-xs font-semibold text-amber-700 shadow-xs hover:bg-amber-500/15 dark:text-amber-400">
                        Mulai Kerjakan
                    </button>
                @elseif($issue->status->value === 'in_progress')
                    <button wire:click="openScheduleModal" class="inline-flex items-center rounded-xl border border-current/10 bg-[#fffefa] px-3 py-2 text-xs font-semibold text-[#263c32] shadow-xs hover:bg-current/5 dark:bg-[#1f2c25] dark:text-[#b2beb2]">
                        <x-heroicon-o-calendar class="mr-1 inline-block size-4 align-text-bottom" /> Jadwal Ulang
                    </button>
                @endif

                <button wire:click="openResolveModal(false)" class="inline-flex items-center rounded-xl border border-current/10 bg-[#fffefa] px-3 py-2 text-xs font-semibold text-[#263c32] shadow-xs hover:bg-current/5 dark:bg-[#1f2c25] dark:text-[#b2beb2]">
                    <x-heroicon-o-check class="mr-1 inline-block size-4 align-text-bottom" /> Selesai Sendiri
                </button>

                <button wire:click="markCancelled" wire:confirm="Batalkan laporan kerusakan ini?" class="text-xs text-[#637067] hover:text-[#ad3f45] px-2 py-1">
                    Batalkan
                </button>
            @endif

            <a href="{{ route('assets.issues.edit', $issue->id) }}" class="inline-flex items-center rounded-xl border border-current/10 bg-[#fffefa] px-3 py-2 text-xs font-semibold text-[#263c32] shadow-xs hover:bg-current/5 dark:bg-[#1f2c25] dark:text-[#b2beb2]">
                <x-heroicon-o-pencil class="mr-1 inline-block size-4 align-text-bottom" /> Edit
            </a>
        </div>
    </div>

    {{-- Detail Card --}}
    <div class="rounded-2xl border border-current/10 bg-[#fffefa] p-5 shadow-xs dark:bg-[#1f2c25]">
        <dl class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2 text-xs">
            <div>
                <dt class="text-[#637067] dark:text-[#637067]">Dilaporkan Oleh</dt>
                <dd class="font-medium text-[#263c32] dark:text-[#f3f1e8] mt-0.5">{{ $issue->reporter?->name ?? 'Keluarga' }} ({{ $issue->created_at?->translatedFormat('d F Y') }})</dd>
            </div>
            <div>
                <dt class="text-[#637067] dark:text-[#637067]">Jadwal Teknisi</dt>
                <dd class="font-medium text-cyan-600 dark:text-cyan-400 mt-0.5">{{ $issue->scheduled_on ? $issue->scheduled_on->translatedFormat('d F Y') : 'Belum dijadwalkan' }}</dd>
            </div>
            @if($issue->vendor)
                <div>
                    <dt class="text-[#637067] dark:text-[#637067]">Teknisi / Vendor</dt>
                    <dd class="font-medium text-[#263c32] dark:text-[#f3f1e8] mt-1 flex flex-wrap items-center gap-2">
                        <a href="{{ route('assets.vendors.show', $issue->vendor->id) }}" class="text-[#28543e] hover:underline dark:text-[#bad6ae]">
                            {{ $issue->vendor->name }}
                        </a>
                        @if($whatsappUrl)
                            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white shadow-xs hover:bg-emerald-700">
                                <x-heroicon-o-chat-bubble-left-right class="size-3.5" /> WhatsApp Vendor
                            </a>
                        @endif
                    </dd>
                </div>
            @endif
            @if($issue->resolved_on)
                <div>
                    <dt class="text-[#637067] dark:text-[#637067]">Tanggal Diselesaikan</dt>
                    <dd class="font-medium text-[#28543e] dark:text-[#bad6ae] mt-0.5">{{ $issue->resolved_on->translatedFormat('d F Y') }}</dd>
                </div>
            @endif
        </dl>

        @if($issue->description)
            <div class="mt-5 border-t border-current/10 pt-4 text-xs">
                <span class="text-[#637067] dark:text-[#637067] block mb-1">Deskripsi Kerusakan</span>
                <p class="text-[#263c32] dark:text-[#b2beb2] whitespace-pre-line">{{ $issue->description }}</p>
            </div>
        @endif

        @if($issue->resolution_note)
            <div class="mt-4 rounded-xl bg-[#28543e]/10 p-3 text-xs text-[#28543e] dark:bg-[#bad6ae]/15 dark:text-[#bad6ae]">
                <strong>Catatan Penyelesaian:</strong> {{ $issue->resolution_note }}
            </div>
        @endif

        @if($issue->serviceRecords->isNotEmpty() || $issueTransactions->isNotEmpty())
            <div class="mt-5 border-t border-current/10 pt-4">
                <h3 class="mb-2 text-xs font-semibold text-[#263c32] dark:text-[#f3f1e8]">Riwayat Perbaikan & Biaya</h3>
                <div class="space-y-2">
                    @foreach($issue->serviceRecords as $rec)
                        <div class="flex items-center justify-between rounded-xl bg-current/5 px-3 py-2 text-xs">
                            <div>
                                <span class="font-medium text-[#263c32] dark:text-[#f3f1e8]">{{ $rec->description ?: 'Catatan servis' }}</span>
                                <span class="text-[#637067]"> · {{ $rec->performed_on->translatedFormat('d M Y') }}</span>
                                @if($rec->vendor)
                                    <span class="text-[#637067]"> · {{ $rec->vendor->name }}</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="font-semibold text-[#263c32] dark:text-[#f3f1e8]">Rp {{ number_format($rec->cost, 0, ',', '.') }}</span>
                                @if($financeEnabled && $rec->transaction_id)
                                    <a href="{{ route('finance.transactions.show', $rec->transaction_id) }}" class="font-semibold text-[#28543e] hover:underline dark:text-[#bad6ae]">Transaksi →</a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                    @foreach($issueTransactions as $tx)
                        <div class="flex items-center justify-between rounded-xl bg-current/5 px-3 py-2 text-xs">
                            <div>
                                <span class="font-medium text-[#263c32] dark:text-[#f3f1e8]">{{ $tx->note ?: 'Biaya perbaikan rumah' }}</span>
                                <span class="text-[#637067]"> · {{ $tx->occurred_on->translatedFormat('d M Y') }}</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="font-semibold text-[#263c32] dark:text-[#f3f1e8]">Rp {{ number_format($tx->amount, 0, ',', '.') }}</span>
                                @if($financeEnabled)
                                    <a href="{{ route('finance.transactions.show', $tx->id) }}" class="font-semibold text-[#28543e] hover:underline dark:text-[#bad6ae]">Transaksi →</a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <livewire:asset.media-attachments
        model-type="issue"
        :model-id="$issue->id"
        title="Foto Kerusakan & Bukti Perbaikan"
        description="Unggah foto kondisi kerusakan sebelum/sesudah perbaikan atau kwitansi teknisi (JPG/PNG/WEBP/PDF, maks 10 MB)." />

    {{-- Schedule Modal --}}
    @if($showScheduleModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-2xl bg-[#fffefa] p-6 shadow-xl dark:bg-[#1f2c25]">
                <h3 class="text-base font-bold text-[#263c32] dark:text-[#f3f1e8]">Jadwalkan Kunjungan Teknisi</h3>
                <p class="mt-1 text-xs text-[#637067]">Jadwal akan otomatis muncul di Kalender Terpadu.</p>

                <div class="mt-4 space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-[#263c32] dark:text-[#b2beb2] mb-1">Tanggal Kunjungan <span class="text-rose-500">*</span></label>
                        <input type="date" wire:model="scheduledOn" class="w-full rounded-xl border border-current/10 bg-current/5 px-3 py-2 text-sm text-[#263c32] focus:border-[#28543e] dark:focus:border-[#bad6ae] focus:outline-hidden dark:bg-current/5 dark:text-[#f3f1e8]" required />
                        @error('scheduledOn') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#263c32] dark:text-[#b2beb2] mb-1">Pilih Vendor / Teknisi</label>
                        <select wire:model="scheduleVendorId" class="w-full rounded-xl border border-current/10 bg-current/5 px-3 py-2 text-sm text-[#263c32] focus:border-[#28543e] dark:focus:border-[#bad6ae] focus:outline-hidden dark:bg-current/5 dark:text-[#f3f1e8]">
                            <option value="">Belum Tentukan Vendor</option>
                            @foreach($vendors as $v)
                                <option value="{{ $v->id }}">{{ $v->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <button wire:click="$set('showScheduleModal', false)" class="rounded-xl border border-current/10 px-4 py-2 text-xs font-semibold text-[#263c32] hover:bg-current/5 dark:text-[#b2beb2]">
                        Batal
                    </button>
                    <button wire:click="saveSchedule" class="rounded-xl bg-[#28543e] px-4 py-2 text-xs font-semibold text-white dark:bg-[#bad6ae] dark:text-[#151f1b] hover:opacity-90">
                        Simpan Jadwal
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Resolve Modal --}}
    @if($showResolveModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-lg rounded-2xl bg-[#fffefa] p-6 shadow-xl dark:bg-[#1f2c25]">
                <h3 class="text-base font-bold text-[#263c32] dark:text-[#f3f1e8]">Tandai Masalah Selesai</h3>
                <p class="mt-1 text-xs text-[#637067]">
                    {{ $issue->asset ? 'Catat penyelesaian masalah secara mandiri atau dengan biaya perbaikan.' : 'Catat penyelesaian kerusakan rumah, teknisi, serta biaya perbaikan jika ada.' }}
                </p>

                <div class="mt-4 space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-[#263c32] dark:text-[#b2beb2] mb-1">Catatan Penyelesaian</label>
                        <input type="text" wire:model="resolutionNote" placeholder="mis. Sudah diganti seal keran / genteng ditambal tukang" class="w-full rounded-xl border border-current/10 bg-current/5 px-3 py-2 text-sm text-[#263c32] focus:border-[#28543e] dark:focus:border-[#bad6ae] focus:outline-hidden dark:bg-current/5 dark:text-[#f3f1e8]" />
                        @error('resolutionNote') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-[#263c32] dark:text-[#b2beb2] mb-1">Vendor / Teknisi (Opsional)</label>
                            <select wire:model="resolutionVendorId" class="w-full rounded-xl border border-current/10 bg-current/5 px-3 py-2 text-sm text-[#263c32] focus:border-[#28543e] dark:focus:border-[#bad6ae] focus:outline-hidden dark:bg-current/5 dark:text-[#f3f1e8]">
                                <option value="">Tanpa Vendor</option>
                                @foreach($vendors as $v)
                                    <option value="{{ $v->id }}">{{ $v->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#263c32] dark:text-[#b2beb2] mb-1">Biaya Perbaikan (Rp, Opsional)</label>
                            <input type="number" wire:model="resolutionCost" placeholder="0" class="w-full rounded-xl border border-current/10 bg-current/5 px-3 py-2 text-sm text-[#263c32] focus:border-[#28543e] dark:focus:border-[#bad6ae] focus:outline-hidden dark:bg-current/5 dark:text-[#f3f1e8]" />
                            @error('resolutionCost') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    @if(count($accountOptions) > 0)
                        <div class="rounded-xl border border-[#28543e]/20 bg-[#28543e]/5 p-3 dark:border-[#bad6ae]/25 dark:bg-[#bad6ae]/10">
                            <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-[#28543e] dark:text-[#bad6ae]">
                                <input type="checkbox" wire:model.live="resolutionRecordExpense" class="h-4 w-4 rounded border-current/15 text-[#28543e] focus:ring-[#28543e]" />
                                <span>Catat biaya perbaikan ke Keuangan (Finance)</span>
                            </label>
                            @if($resolutionRecordExpense)
                                <div class="mt-2.5 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    <select wire:model="resolutionAccountId" class="w-full rounded-lg border border-[#28543e]/30 bg-[#fffefa] px-2.5 py-1.5 text-xs text-[#263c32] dark:bg-current/5 dark:text-[#f3f1e8]">
                                        <option value="">Pilih Akun</option>
                                        @foreach($accountOptions as $accId => $accName)
                                            <option value="{{ $accId }}">{{ $accName }}</option>
                                        @endforeach
                                    </select>
                                    <select wire:model="resolutionCategoryId" class="w-full rounded-lg border border-[#28543e]/30 bg-[#fffefa] px-2.5 py-1.5 text-xs text-[#263c32] dark:bg-current/5 dark:text-[#f3f1e8]">
                                        <option value="">Kategori Default</option>
                                        @foreach($categoryOptions as $cId => $cName)
                                            <option value="{{ $cId }}">{{ $cName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <button wire:click="$set('showResolveModal', false)" class="rounded-xl border border-current/10 px-4 py-2 text-xs font-semibold text-[#263c32] hover:bg-current/5 dark:text-[#b2beb2]">
                        Batal
                    </button>
                    <button wire:click="saveResolve" class="rounded-xl bg-[#28543e] px-4 py-2 text-xs font-semibold text-white dark:bg-[#bad6ae] dark:text-[#151f1b] hover:opacity-90">
                        Selesaikan
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
