<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="part-no">Sales</p>
            <h1 class="mt-1 font-display text-2xl font-semibold">Email Blast</h1>
            <p class="mt-1 text-sm text-muted">
                Kirim email promosi ke pembeli yang pernah menyelesaikan pembayaran.
                Saat ini <strong>{{ number_format($jumlahPenerima) }}</strong> penerima unik.
            </p>
        </div>
    </div>

    @if ($pesan)
        <div class="plate border-l-2 border-ok p-3 text-sm" role="status">{{ $pesan }}</div>
    @endif

    @if ($galat)
        <div class="plate border-l-2 border-danger p-3 text-sm" role="alert">{{ $galat }}</div>
    @endif

    <div class="grid gap-5 lg:grid-cols-[1fr_340px] lg:items-start">
        <form wire:submit="kirim" class="plate space-y-4 p-4">
            <label class="block">
                <span class="text-sm">Product (optional)</span>
                <select wire:model.live="produk" class="field mt-1">
                    <option value="">— No product, plain message —</option>
                    @foreach ($daftarProduk as $p)
                        <option value="{{ $p->id }}">{{ $p->judul() }} · {{ $p->sku }}</option>
                    @endforeach
                </select>
                <span class="mt-1 block text-xs text-muted">
                    Memilih produk akan mengisi subjek & pesan otomatis dan menambahkan kartu produk di email.
                </span>
            </label>

            <label class="block">
                <span class="text-sm">Subject <span class="text-danger">*</span></span>
                <input type="text" wire:model="subjek" class="field mt-1" maxlength="150">
                @error('subjek') <span class="field-error">{{ $message }}</span> @enderror
            </label>

            <label class="block">
                <span class="text-sm">Message <span class="text-danger">*</span></span>
                <textarea wire:model="isi" rows="9" class="field mt-1" maxlength="5000"></textarea>
                @error('isi') <span class="field-error">{{ $message }}</span> @enderror
            </label>

            <div class="flex flex-wrap items-center gap-2">
                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled"
                        wire:confirm="Kirim email blast ini ke {{ $jumlahPenerima }} pembeli?">
                    <x-ikon name="mail" :size="16" />
                    <span wire:loading.remove wire:target="kirim">Send email blast</span>
                    <span wire:loading wire:target="kirim">Mengantrekan…</span>
                </button>

                <button type="button" class="btn btn-outline" wire:click="uji"
                        wire:loading.attr="disabled" wire:target="uji">
                    <x-ikon name="eye" :size="16" />
                    <span wire:loading.remove wire:target="uji">Send test to admin email</span>
                    <span wire:loading wire:target="uji">Mengirim…</span>
                </button>
            </div>
        </form>

        <aside class="plate space-y-3 p-4">
            <h2 class="font-display text-lg font-semibold">Recipients</h2>
            <p class="text-sm text-muted">Pembeli dari pesanan berstatus paid / processing / shipped / completed.</p>

            @if ($jumlahPenerima === 0)
                <p class="text-sm text-muted">Belum ada penerima.</p>
            @else
                <ul class="space-y-1 text-sm">
                    @foreach ($contohPenerima as $email)
                        <li class="truncate">{{ $email }}</li>
                    @endforeach
                </ul>
                @if ($jumlahPenerima > $contohPenerima->count())
                    <p class="text-xs text-muted">+{{ $jumlahPenerima - $contohPenerima->count() }} lainnya</p>
                @endif
            @endif

            <p class="border-t border-line-soft pt-3 text-xs text-muted">
                Email dikirim lewat antrean (cron wajib aktif). Pastikan SMTP sudah lolos test email.
            </p>
        </aside>
    </div>
</div>
