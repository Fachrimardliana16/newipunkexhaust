{{-- Dialog konfirmasi hapus: meminta password akun sebelum data dihapus.
     Dirender di dalam root komponen Livewire supaya wire:model dan aksi
     terhubung ke komponen halaman yang sedang terbuka. --}}
@if ($hapusTertunda !== null)
    <div class="fixed inset-0 z-[80] flex items-center justify-center bg-black/50 p-4"
         role="dialog" aria-modal="true" aria-labelledby="judul-konfirmasi-hapus">
        <form wire:submit="konfirmasiHapus" class="plate w-full max-w-sm p-5" role="document">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 flex-none text-danger">
                    <x-ikon name="alert" :size="20" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="part-no" id="judul-konfirmasi-hapus">Confirm delete</p>
                    <p class="mt-1 text-sm leading-relaxed">{{ $hapusTertunda['pesan'] ?? 'Delete this data? This cannot be undone.' }}</p>
                </div>
            </div>

            <label class="mt-4 block">
                <span class="text-xs font-medium text-muted">Enter your account password to continue</span>
                <input type="password" wire:model="passwordKonfirmasi" autocomplete="current-password"
                       class="field mt-1" required autofocus />
                @error('passwordKonfirmasi')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </label>

            <div class="mt-4 flex items-center justify-end gap-2">
                <button type="button" class="btn btn-outline" wire:click="batalKonfirmasiHapus"
                        wire:loading.attr="disabled" wire:target="konfirmasiHapus">
                    Cancel
                </button>
                <button type="submit" class="btn btn-danger"
                        wire:loading.attr="disabled" wire:target="konfirmasiHapus">
                    <x-ikon name="trash" :size="16" />
                    <span wire:loading.remove wire:target="konfirmasiHapus">Delete</span>
                    <span wire:loading wire:target="konfirmasiHapus">Deleting…</span>
                </button>
            </div>
        </form>
    </div>
@endif
