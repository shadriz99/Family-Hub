<div>
    @if($meteredAssets->isNotEmpty())
        {{-- Toast Feedback --}}
        @if($successMessage)
            <div
                x-data="{ show: true }"
                x-show="show"
                x-init="setTimeout(() => show = false, 4000)"
                class="fixed bottom-36 right-4 z-40 max-w-xs rounded-xl border border-[#28543e]/20 bg-[#fffefa] px-4 py-2.5 text-xs font-medium text-[#28543e] shadow-lg dark:border-[#bad6ae]/25 dark:bg-[#1f2c25] dark:text-[#bad6ae] sm:bottom-20 sm:right-6"
            >
                {{ $successMessage }}
            </div>
        @endif

        {{-- Quick Odometer Floating Action Button --}}
        <button
            type="button"
            wire:click="openModal"
            title="Catat angka meter / odometer cepat"
            class="fixed bottom-20 right-4 z-40 inline-flex items-center gap-2 rounded-full bg-[#28543e] px-4 py-3 text-xs font-semibold text-white shadow-lg transition hover:opacity-95 focus:outline-hidden focus:ring-2 focus:ring-[#28543e] focus:ring-offset-2 dark:bg-[#bad6ae] dark:text-[#151f1b] sm:bottom-6 sm:right-6"
        >
            <x-heroicon-o-clock class="size-4" />
            <span>Update Meter</span>
        </button>

        {{-- Modal Quick Update Meter --}}
        @if($showModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-2xl bg-[#fffefa] p-6 shadow-xl dark:bg-[#1f2c25]">
                    <h3 class="text-base font-bold text-[#263c32] dark:text-[#f3f1e8]">Catat Meter Cepat</h3>
                    <p class="mt-1 text-xs text-[#637067]">Perbarui odometer kendaraan atau jam operasi alat untuk akurasi jadwal perawatan.</p>

                    <div class="mt-4 space-y-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#263c32] dark:text-[#b2beb2]">Pilih Aset</label>
                            <select
                                wire:model.live="selectedAssetId"
                                class="w-full rounded-xl border border-current/10 bg-current/5 px-3 py-2 text-sm text-[#263c32] focus:border-[#28543e] focus:outline-hidden dark:bg-current/5 dark:text-[#f3f1e8] dark:focus:border-[#bad6ae]"
                            >
                                @foreach($meteredAssets as $mAsset)
                                    <option value="{{ $mAsset->id }}">
                                        {{ $mAsset->is_favorite ? '★ ' : '' }}{{ $mAsset->name }}
                                        @if($mAsset->current_meter !== null)
                                            ({{ number_format($mAsset->current_meter, 0, ',', '.') }} {{ $mAsset->meter_unit?->label() ?? 'km' }})
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                            @error('selectedAssetId') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#263c32] dark:text-[#b2beb2]">
                                Angka Meter Terbaru ({{ $selectedAsset?->meter_unit?->label() ?? 'km' }})
                            </label>
                            <input
                                type="number"
                                wire:model="meterInput"
                                placeholder="mis. 16500"
                                class="w-full rounded-xl border border-current/10 bg-current/5 px-3 py-2 text-sm text-[#263c32] focus:border-[#28543e] focus:outline-hidden dark:bg-current/5 dark:text-[#f3f1e8] dark:focus:border-[#bad6ae]"
                            />
                            @error('meterInput') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#263c32] dark:text-[#b2beb2]">Tanggal Pembacaan</label>
                            <input
                                type="date"
                                wire:model="meterDate"
                                class="w-full rounded-xl border border-current/10 bg-current/5 px-3 py-2 text-sm text-[#263c32] focus:border-[#28543e] focus:outline-hidden dark:bg-current/5 dark:text-[#f3f1e8] dark:focus:border-[#bad6ae]"
                            />
                            @error('meterDate') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex items-center gap-2 pt-1">
                            <input
                                type="checkbox"
                                id="quick_meter_is_reset"
                                wire:model="meterIsReset"
                                class="h-4 w-4 rounded border-current/15 text-[#28543e] focus:ring-[#28543e] dark:focus:ring-[#bad6ae]"
                            />
                            <label for="quick_meter_is_reset" class="cursor-pointer text-xs text-[#263c32] dark:text-[#b2beb2]">
                                Odometer / meter diganti atau direset
                            </label>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-2">
                        <button
                            type="button"
                            wire:click="$set('showModal', false)"
                            class="rounded-xl border border-current/10 px-4 py-2 text-xs font-semibold text-[#263c32] hover:bg-current/5 dark:text-[#b2beb2]"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            wire:click="saveMeter"
                            wire:loading.attr="disabled"
                            class="rounded-xl bg-[#28543e] px-4 py-2 text-xs font-semibold text-white hover:opacity-90 dark:bg-[#bad6ae] dark:text-[#151f1b]"
                        >
                            Simpan Meter
                        </button>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
