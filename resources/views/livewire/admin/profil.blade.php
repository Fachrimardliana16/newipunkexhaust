<div class="space-y-5">
    <div>
        <p class="part-no">Account</p>
        <h1 class="mt-1 font-display text-2xl font-semibold">Profil &amp; Keamanan</h1>
        <p class="mt-1 text-sm text-muted">
            Akun panel: {{ $pengguna->role?->label() }}
            @if ($pengguna->last_login_at) · login terakhir {{ $pengguna->last_login_at->diffForHumans() }} @endif
        </p>
    </div>

    <div class="grid gap-5 lg:grid-cols-2 lg:items-start">
        <form wire:submit="simpanProfil" class="plate space-y-4 p-4 lg:p-5">
            <div>
                <h2 class="font-display text-lg font-semibold">Email &amp; nama</h2>
                <p class="mt-1 text-xs text-dim">Email ini dipakai untuk login ke panel admin. Email notifikasi toko diatur terpisah di Setting → Email.</p>
            </div>

            @if ($pesanProfil)
                <div class="rounded border-l-2 border-ok bg-ok/5 p-3 text-sm" role="status">{{ $pesanProfil }}</div>
            @endif

            @if ($galatProfil)
                <div class="rounded border-l-2 border-danger bg-danger/5 p-3 text-sm" role="alert">{{ $galatProfil }}</div>
            @endif

            <div>
                <label for="profil-nama" class="text-sm font-medium">Nama</label>
                <input id="profil-nama" type="text" wire:model="nama" class="field mt-1" maxlength="80" required autocomplete="name">
                @error('nama') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="profil-email" class="text-sm font-medium">Email login</label>
                <input id="profil-email" type="email" wire:model="email" class="field mt-1" maxlength="120" required autocomplete="email">
                @error('email') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="simpanProfil">
                <x-ikon name="check" :size="16" />
                <span wire:loading.remove wire:target="simpanProfil">Simpan profil</span>
                <span wire:loading wire:target="simpanProfil">Menyimpan…</span>
            </button>
        </form>

        <form wire:submit="gantiPassword" class="plate space-y-4 p-4 lg:p-5">
            <div>
                <h2 class="font-display text-lg font-semibold">Ganti password</h2>
                <p class="mt-1 text-xs text-dim">Minimal 8 karakter. Konfirmasi password lama diperlukan demi keamanan akun.</p>
            </div>

            @if ($pesanSandi)
                <div class="rounded border-l-2 border-ok bg-ok/5 p-3 text-sm" role="status">{{ $pesanSandi }}</div>
            @endif

            @if ($galatSandi)
                <div class="rounded border-l-2 border-danger bg-danger/5 p-3 text-sm" role="alert">{{ $galatSandi }}</div>
            @endif

            <div>
                <label for="password-saat-ini" class="text-sm font-medium">Password saat ini</label>
                <input id="password-saat-ini" type="password" wire:model="passwordSaatIni" class="field mt-1" required autocomplete="current-password">
                @error('passwordSaatIni') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password-baru" class="text-sm font-medium">Password baru</label>
                <input id="password-baru" type="password" wire:model="passwordBaru" class="field mt-1" required autocomplete="new-password">
                @error('passwordBaru') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password-konfirmasi" class="text-sm font-medium">Ulangi password baru</label>
                <input id="password-konfirmasi" type="password" wire:model="passwordKonfirmasi" class="field mt-1" required autocomplete="new-password">
                @error('passwordKonfirmasi') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="gantiPassword">
                <x-ikon name="lock" :size="16" />
                <span wire:loading.remove wire:target="gantiPassword">Ganti password</span>
                <span wire:loading wire:target="gantiPassword">Menyimpan…</span>
            </button>
        </form>
    </div>

    <div class="plate p-4 text-sm">
        <p class="font-medium">Status keamanan</p>
        <p class="mt-1 text-muted">
            Dua faktor (2FA):
            <span class="{{ $pengguna->punyaDuaFaktor() ? 'text-ok' : 'text-warn' }}">
                {{ $pengguna->punyaDuaFaktor() ? 'Aktif' : 'Belum aktif' }}
            </span>
            @unless ($pengguna->punyaDuaFaktor())
                · aktifkan dari terminal server dengan <code class="tech">php artisan iksan:dua-faktor {{ $pengguna->email }}</code>.
            @endunless
        </p>
    </div>
</div>
