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

            <div>
                <label for="profil-password" class="text-sm font-medium">Password saat ini</label>
                <input id="profil-password" type="password" wire:model="passwordProfil" class="field mt-1" autocomplete="current-password">
                <p class="mt-1 text-xs text-dim">Wajib diisi hanya bila mengganti email login.</p>
                @error('passwordProfil') <p class="field-error">{{ $message }}</p> @enderror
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
                <p class="mt-1 text-xs text-dim">Minimal 8 karakter. Konfirmasi password lama diperlukan demi keamanan akun. Mengganti password juga mengeluarkan sesi di perangkat lain.</p>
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

    <div class="plate space-y-4 p-4 text-sm lg:p-5">
        <div>
            <p class="font-medium">Dua faktor (2FA)</p>
            <p class="mt-1 text-muted">
                Status:
                <span class="{{ $pengguna->punyaDuaFaktor() ? 'text-ok' : 'text-warn' }}">
                    {{ $pengguna->punyaDuaFaktor() ? 'Aktif' : 'Belum aktif' }}
                </span>
            </p>
        </div>

        @if ($pesanDuaFaktor)
            <div class="rounded border-l-2 border-ok bg-ok/5 p-3" role="status">{{ $pesanDuaFaktor }}</div>
        @endif

        @if ($galatDuaFaktor)
            <div class="rounded border-l-2 border-danger bg-danger/5 p-3" role="alert">{{ $galatDuaFaktor }}</div>
        @endif

        @if ($kodePemulihan !== [])
            <div class="rounded border border-warn/40 bg-warn/10 p-3">
                <p class="font-medium">Kode pemulihan — simpan sekarang</p>
                <p class="mt-1 text-xs text-muted">Setiap kode hanya dapat dipakai sekali bila kamu kehilangan akses ke aplikasi authenticator.</p>
                <div class="tech mt-3 flex flex-wrap gap-1.5 text-xs">
                    @foreach ($kodePemulihan as $kode)
                        <code class="rounded bg-sunken px-1.5 py-0.5">{{ $kode }}</code>
                    @endforeach
                </div>
                <button type="button" class="btn btn-outline btn-sm mt-3" wire:click="tutupKodePemulihan">Saya sudah menyimpannya</button>
            </div>
        @endif

        @if (! $pengguna->punyaDuaFaktor())
            @if ($rahasiaSesi)
                <div class="grid gap-4 lg:grid-cols-2 lg:items-start">
                    <div>
                        @if ($qrDataUri)
                            <img src="{{ $qrDataUri }}" alt="QR code aplikasi authenticator" width="220" height="220"
                                 class="rounded-lg border border-line-soft bg-white p-1">
                        @endif
                    </div>
                    <div class="space-y-3">
                        <p class="text-muted">Scan QR di samping dengan Google Authenticator / Authy, atau masukkan kunci manual:</p>
                        <p class="tech break-all rounded bg-sunken p-2 text-xs">{{ $rahasiaSesi }}</p>
                        <form wire:submit="konfirmasiDuaFaktor" class="space-y-3">
                            <div>
                                <label for="kode-dua-faktor" class="text-sm font-medium">Kode 6 digit dari aplikasi</label>
                                <input id="kode-dua-faktor" type="text" inputmode="numeric" wire:model="kodeDuaFaktor"
                                       class="field mt-1" maxlength="10" autocomplete="one-time-code" required>
                                @error('kodeDuaFaktor') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="konfirmasiDuaFaktor">
                                    <span wire:loading.remove wire:target="konfirmasiDuaFaktor">Aktifkan 2FA</span>
                                    <span wire:loading wire:target="konfirmasiDuaFaktor">Memeriksa…</span>
                                </button>
                                <button type="button" class="btn btn-outline" wire:click="batalkanDuaFaktor">Batal</button>
                            </div>
                        </form>
                    </div>
                </div>
            @else
                <form wire:submit="mulaiDuaFaktor" class="space-y-3">
                    <p class="text-muted">2FA belum aktif. Masukkan password saat ini, lalu scan QR yang muncul untuk mengaktifkannya.</p>
                    <div>
                        <label for="password-dua-faktor" class="text-sm font-medium">Password saat ini</label>
                        <input id="password-dua-faktor" type="password" wire:model="passwordDuaFaktor" class="field mt-1" autocomplete="current-password" required>
                        @error('passwordDuaFaktor') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="mulaiDuaFaktor">
                        <x-ikon name="shield" :size="16" />
                        <span wire:loading.remove wire:target="mulaiDuaFaktor">Siapkan 2FA</span>
                        <span wire:loading wire:target="mulaiDuaFaktor">Menyiapkan…</span>
                    </button>
                </form>
            @endif
        @else
            <p class="text-muted">2FA aktif. Untuk menonaktifkan sementara, masukkan password saat ini.</p>
            <form wire:submit="matikanDuaFaktor" class="space-y-3">
                <div>
                    <label for="password-nonaktif-dua-faktor" class="text-sm font-medium">Password saat ini</label>
                    <input id="password-nonaktif-dua-faktor" type="password" wire:model="passwordNonaktifDuaFaktor"
                           class="field mt-1" autocomplete="current-password" required>
                    @error('passwordNonaktifDuaFaktor') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="btn btn-outline text-danger" wire:confirm="Matikan dua faktor untuk akun ini?"
                        wire:loading.attr="disabled" wire:target="matikanDuaFaktor">Matikan 2FA</button>
            </form>
        @endif
    </div>
</div>
