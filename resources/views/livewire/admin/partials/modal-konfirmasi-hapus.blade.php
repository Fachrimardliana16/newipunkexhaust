{{-- Dialog konfirmasi hapus: meminta password akun sebelum data dihapus.
     Dirender ke body lewat teleport supaya keluar dari stacking context kartu
     daftar (kartu pesanan memakai relative/z-10). Tanpa ini tombol dan badge
     kartu bisa melukis di atas dialog.

     Teleport diletakkan DI DALAM @if: template x-teleport yang kosong saat
     halaman dimuat membuat Alpine gagal mengambil firstElementChild. --}}
@if ($hapusTertunda !== null)
    @teleport('body')
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4"
             role="dialog" aria-modal="true" aria-labelledby="judul-konfirmasi-hapus"
             x-data
             x-on:keydown.escape.window="$wire.batalKonfirmasiHapus()">
            <div class="fixed inset-0 bg-black/60 backdrop-blur-sm"
                 wire:click="batalKonfirmasiHapus"
                 aria-hidden="true"></div>

            <form wire:submit="konfirmasiHapus"
                  class="relative z-10 w-full max-w-sm rounded-[var(--r-sedang)] border border-line-soft bg-surface p-5 text-ink shadow-2xl"
                  role="document">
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
    @endteleport
@endif
