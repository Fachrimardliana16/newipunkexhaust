<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="part-no">Site</p>
            <h1 class="mt-1 font-display text-2xl font-semibold">Gallery</h1>
            <p class="mt-1 text-sm text-muted">
                {{ number_format($jumlah) }} photos, {{ number_format($jumlahAktif) }} active.
                Managed separately from products.
            </p>
        </div>

        <button type="button" wire:click="batal" class="btn btn-primary">
            <x-ikon name="plus" :size="16" />
            New photo
        </button>
    </div>

    @if ($pesan)
        <div class="plate border-l-2 border-ok p-3 text-sm" role="status">{{ $pesan }}</div>
    @endif

    @if ($galat)
        <div class="plate border-l-2 border-danger p-3 text-sm" role="alert">{{ $galat }}</div>
    @endif

    <div class="grid gap-5 lg:grid-cols-[1fr_360px] lg:items-start">
        <div class="space-y-4">
            @if ($galeri->isEmpty())
                <div class="plate p-6 text-sm text-muted">No gallery photos yet. Add one from the form.</div>
            @else
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($galeri as $item)
                        <article class="overflow-hidden rounded-xl border border-line-soft bg-surface">
                            <div class="aspect-[4/3] bg-sunken">
                                <img src="{{ $item->url('card') }}" alt="{{ $item->alt_text ?: $item->title }}"
                                     class="h-full w-full object-cover" loading="lazy">
                            </div>
                            <div class="space-y-1.5 p-3">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="min-w-0 truncate text-sm font-semibold">{{ $item->title }}</p>
                                    <span class="badge {{ $item->is_active ? 'badge-ok' : 'badge-warn' }} flex-none">
                                        {{ $item->is_active ? 'Active' : 'Hidden' }}
                                    </span>
                                </div>
                                <p class="text-xs text-muted">
                                    {{ $item->category ?: 'No category' }} · order {{ $item->display_order }}
                                </p>
                                <div class="flex items-center gap-1 pt-1">
                                    <button type="button" wire:click="sunting({{ $item->id }})" class="btn btn-outline !min-h-8 !px-2 !text-xs">
                                        Edit
                                    </button>
                                    <button type="button" wire:click="mintaKonfirmasiHapus('hapus', [{{ $item->id }}], 'Delete this gallery photo? The file will be removed.')"
                                            class="btn btn-ghost !min-h-8 !px-2 !text-xs text-danger">
                                        Delete
                                    </button>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($galeri->hasPages())
                    <div class="pt-1">{{ $galeri->links() }}</div>
                @endif
            @endif
        </div>

        <form wire:submit="simpan" class="plate space-y-3 p-4 lg:sticky lg:top-4">
            <h2 class="font-display text-lg font-semibold">
                {{ $suntingId ? 'Edit photo' : 'New photo' }}
            </h2>

            @if ($sunting)
                <div class="overflow-hidden rounded-lg border border-line-soft">
                    <img src="{{ $sunting->url('card') }}" alt="" class="aspect-[4/3] w-full object-cover">
                </div>
            @endif

            <label class="block">
                <span class="text-sm">Title <span class="text-danger">*</span></span>
                <input type="text" wire:model="judul" class="field mt-1" maxlength="150">
                @error('judul') <span class="field-error">{{ $message }}</span> @enderror
            </label>

            <label class="block">
                <span class="text-sm">Category</span>
                <input type="text" wire:model="kategori" class="field mt-1" maxlength="100">
                @error('kategori') <span class="field-error">{{ $message }}</span> @enderror
            </label>

            <label class="block">
                <span class="text-sm">Description</span>
                <textarea wire:model="deskripsi" rows="3" class="field mt-1" maxlength="2000"></textarea>
                @error('deskripsi') <span class="field-error">{{ $message }}</span> @enderror
            </label>

            <label class="block">
                <span class="text-sm">Alt text</span>
                <input type="text" wire:model="alt" class="field mt-1" maxlength="200">
                @error('alt') <span class="field-error">{{ $message }}</span> @enderror
            </label>

            <div class="grid grid-cols-2 gap-3">
                <label class="block">
                    <span class="text-sm">Order</span>
                    <input type="number" wire:model="urutan" class="field mt-1" min="0" max="9999">
                    @error('urutan') <span class="field-error">{{ $message }}</span> @enderror
                </label>

                <label class="flex items-center gap-2 pt-6 text-sm">
                    <input type="checkbox" wire:model="aktif"> Active
                </label>
            </div>

            <div>
                <span class="text-sm">Photo {{ $suntingId ? '(leave empty to keep current)' : '*' }}</span>
                <x-file-upload model="berkas" accept="image/jpeg,image/png,image/webp,image/avif"
                               title="Choose a photo or drop it here"
                               hint="JPG, PNG, WebP, or AVIF · up to 5 MB"
                               class="mt-1" />
                @error('berkas') <span class="field-error">{{ $message }}</span> @enderror
            </div>

            <div class="flex flex-wrap items-center gap-2 pt-1">
                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="simpan">Save</span>
                    <span wire:loading wire:target="simpan">Saving…</span>
                </button>
                @if ($suntingId)
                    <button type="button" wire:click="batal" class="btn btn-outline">Cancel</button>
                @endif
            </div>
        </form>
    </div>
@include('livewire.admin.partials.modal-konfirmasi-hapus')
</div>
