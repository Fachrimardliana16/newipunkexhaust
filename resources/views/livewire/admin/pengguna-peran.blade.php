{{-- Pengguna & Peran — dua tab: akun panel dan pengaturan peran/izin. --}}
<div class="space-y-5">

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="part-no">{{ __('site.admin.pengguna_peran.eyebrow') }}</p>
            <h1 class="mt-1 font-display text-2xl font-semibold">Users &amp; {{ __('site.admin.pengguna_peran.peran') }}</h1>
            <p class="mt-1 text-sm text-muted">
                {{ __('site.admin.pengguna_peran.keterangan') }}
            </p>
        </div>

        <a href="{{ route('admin.customers.index') }}" class="btn btn-outline">
            <x-ikon name="users" :size="16" />
            {{ __('site.admin.pengguna_peran.halaman_pelanggan') }}
        </a>
    </div>

    {{-- Tab --}}
    <div class="flex gap-1 border-b border-line-soft" role="tablist">
        <button type="button" role="tab" wire:click="aturTab('pengguna')"
                aria-selected="{{ $tab === 'pengguna' ? 'true' : 'false' }}"
                class="flex min-h-[44px] items-center gap-2 border-b-2 px-3 text-sm whitespace-nowrap transition-colors
                       {{ $tab === 'pengguna' ? 'border-accent font-medium text-ink' : 'border-transparent text-muted hover:text-ink' }}">
            <x-ikon name="users" :size="16" />
            Pengguna
        </button>
        <button type="button" role="tab" wire:click="aturTab('peran')"
                aria-selected="{{ $tab === 'peran' ? 'true' : 'false' }}"
                class="flex min-h-[44px] items-center gap-2 border-b-2 px-3 text-sm whitespace-nowrap transition-colors
                       {{ $tab === 'peran' ? 'border-accent font-medium text-ink' : 'border-transparent text-muted hover:text-ink' }}">
            <x-ikon name="shield" :size="16" />
            Peran &amp; Hak Akses
        </button>
    </div>

    @if ($pesan)
        <div class="plate border-l-2 border-ok p-3 text-sm" role="status">{{ $pesan }}</div>
    @endif

    @error('umum')
        <div class="plate border-l-2 border-danger p-3 text-sm" role="alert">{{ $message }}</div>
    @enderror

    {{-- ══ TAB 1: PENGGUNA ══════════════════════════════════════════ --}}
    @if ($tab === 'pengguna')

        <form wire:submit="tambahPengguna" class="plate space-y-4 p-4">
            <div>
                <h2 class="font-display text-lg font-semibold">Tambah akun panel</h2>
                <p class="mt-0.5 text-xs text-dim">Buat akun baru dan pilih role-nya.</p>
            </div>
            @error('umum') <p class="field-error">{{ $message }}</p> @enderror
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label for="pengguna-baru-nama" class="text-sm">Nama</label>
                    <input id="pengguna-baru-nama" type="text" wire:model="namaBaru" class="field mt-1" maxlength="80" required autocomplete="off">
                    @error('namaBaru') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="pengguna-baru-email" class="text-sm">Email</label>
                    <input id="pengguna-baru-email" type="email" wire:model="emailBaru" class="field mt-1" maxlength="120" required autocomplete="off">
                    @error('emailBaru') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="pengguna-baru-peran" class="text-sm">Role</label>
                    <select id="pengguna-baru-peran" wire:model="peranBaru" class="field mt-1">
                        @foreach ($panelPeran as $peranOpsi)
                            <option value="{{ $peranOpsi->slug }}">{{ $peranOpsi->label() }}</option>
                        @endforeach
                    </select>
                    @error('peranBaru') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="pengguna-baru-password" class="text-sm">Password (min. 8 karakter)</label>
                    <input id="pengguna-baru-password" type="password" wire:model="passwordBaru" class="field mt-1" required autocomplete="new-password">
                    @error('passwordBaru') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="pengguna-baru-konfirmasi" class="text-sm">Ulangi password</label>
                    <input id="pengguna-baru-konfirmasi" type="password" wire:model="passwordBaruKonfirmasi" class="field mt-1" required autocomplete="new-password">
                    @error('passwordBaruKonfirmasi') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn btn-primary w-full sm:w-auto" wire:loading.attr="disabled" wire:target="tambahPengguna">
                        <x-ikon name="plus" :size="16" />
                        <span wire:loading.remove wire:target="tambahPengguna">Tambah akun</span>
                        <span wire:loading wire:target="tambahPengguna">Menyimpan…</span>
                    </button>
                </div>
            </div>
        </form>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            @foreach ($panelPeran as $p)
                <div class="plate p-4">
                    <div class="flex items-center justify-between">
                        <p class="part-no">{{ $p->label() }}</p>
                        <x-ikon :name="$p->adalah('super_admin') ? 'shield' : 'users'" :size="17" class="text-dim" />
                    </div>
                    <p class="tech mt-3 text-xl font-medium">{{ $hitungan[$p->slug] ?? 0 }}</p>
                    <p class="mt-1 text-xs text-dim">
                        {{ collect(array_keys(array_filter($kamusIzin, fn ($label, $key) => $p->punya($key), ARRAY_FILTER_USE_BOTH)))->count() }} izin
                    </p>
                </div>
            @endforeach
        </div>

        <div class="plate overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-line-soft text-left">
                            <th class="p-3 font-medium"><span class="part-no">{{ __('site.admin.pengguna_peran.nama') }}</span></th>
                            <th class="p-3 font-medium"><span class="part-no">{{ __('site.admin.pengguna_peran.peran') }}</span></th>
                            <th class="p-3 font-medium"><span class="part-no">{{ __('site.admin.pengguna_peran.status') }}</span></th>
                            <th class="p-3 text-right font-medium"><span class="part-no">{{ __('site.admin.pengguna_peran.pesanan') }}</span></th>
                            <th class="p-3"><span class="visually-hidden">{{ __('site.admin.pengguna_peran.tindakan') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($akun as $u)
                            <tr class="border-b border-line-soft last:border-0 hover:bg-sunken" wire:key="pengguna-{{ $u->id }}">
                                <td class="p-3">
                                    <p class="font-medium">{{ $u->name }}</p>
                                    <p class="tech text-xs text-dim">{{ $u->email }}</p>
                                </td>

                                <td class="p-3">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[length:var(--t-xs)]
                                                 {{ $u->role->adalah('super_admin') ? 'bg-brass/12 text-brass' : 'bg-sunken text-muted' }}">
                                        <x-ikon name="shield" :size="12" />
                                        {{ $u->role->label() }}
                                    </span>
                                </td>

                                <td class="p-3">
                                    @if ($u->is_blocked)
                                        <span class="text-xs text-danger">{{ __('site.admin.pengguna_peran.diblokir') }}</span>
                                    @else
                                        <span class="text-xs text-muted">{{ __('site.admin.pengguna_peran.aktif') }}</span>
                                    @endif
                                </td>

                                <td class="tech p-3 text-right">{{ $u->orders_count }}</td>

                                <td class="p-3">
                                    <button type="button" wire:click="buka({{ $u->id }})"
                                            class="btn-icon btn-icon-sm" title="Edit {{ $u->name }}">
                                        <x-ikon name="sliders" :size="15" />
                                        <span class="visually-hidden">Edit {{ $u->name }}</span>
                                    </button>

                                    <button type="button" wire:click="ubahBlokir({{ $u->id }})"
                                            wire:confirm="{{ $u->is_blocked ? 'Unblock' : 'Block' }} {{ $u->name }}?"
                                            class="btn-icon btn-icon-sm hover:text-danger"
                                            title="{{ $u->is_blocked ? 'Unblock' : 'Block' }}">
                                        <x-ikon :name="$u->is_blocked ? 'refresh' : 'lock'" :size="15" />
                                        <span class="visually-hidden">{{ $u->is_blocked ? 'Unblock' : 'Block' }} {{ $u->name }}</span>
                                    </button>

                                    @if (auth()->id() !== $u->id)
                                        <button type="button" wire:click="hapusPengguna({{ $u->id }})"
                                                wire:confirm="Delete account {{ $u->name }}?"
                                                class="btn-icon btn-icon-sm hover:text-danger"
                                                title="Delete {{ $u->name }}">
                                            <x-ikon name="trash" :size="15" />
                                            <span class="visually-hidden">Delete {{ $u->name }}</span>
                                        </button>
                                    @endif

                                        <button type="button" wire:click="ubahBlokir({{ $u->id }})"
                                                wire:confirm="{{ $u->is_blocked ? 'Unblock' : 'Block' }} {{ $u->name }}?"
                                                class="btn-icon btn-icon-sm hover:text-danger"
                                                title="{{ $u->is_blocked ? 'Unblock' : 'Block' }}">
                                            <x-ikon :name="$u->is_blocked ? 'refresh' : 'lock'" :size="15" />
                                            <span class="visually-hidden">{{ $u->is_blocked ? 'Unblock' : 'Block' }} {{ $u->name }}</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-8 text-center text-sm text-muted">
                                    {{ __('site.admin.pengguna_peran.belum_ada_akun') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($akun->hasPages())
                <div class="border-t border-line-soft p-3">{{ $akun->links() }}</div>
            @endif
        </div>

        @if ($dipilihDetail)
            <div class="plate space-y-3 p-4" wire:key="rincian-{{ $dipilihDetail->id }}">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="part-no">{{ __('site.admin.pengguna_peran.rincian') }} — account</p>
                        <h2 class="mt-1 font-display text-lg font-semibold">{{ $dipilihDetail->name }}</h2>
                        <p class="tech text-xs text-dim">{{ $dipilihDetail->email }}</p>
                    </div>

                    <button type="button" wire:click="tutup" class="btn-icon btn-icon-sm" title="{{ __('site.admin.pengguna_peran.tutup') }}">
                        <x-ikon name="close" :size="16" />
                        <span class="visually-hidden">{{ __('site.admin.pengguna_peran.tutup') }} details</span>
                    </button>
                </div>

                <dl class="grid gap-3 text-sm sm:grid-cols-3">
                    <div>
                        <dt class="part-no">{{ __('site.admin.pengguna_peran.peran') }} — current</dt>
                        <dd class="mt-1">{{ $dipilihDetail->role->label() }}</dd>
                    </div>
                    <div>
                        <dt class="part-no">{{ __('site.admin.pengguna_peran.pesanan') }}</dt>
                        <dd class="mt-1">{{ $dipilihDetail->orders_count }}</dd>
                    </div>
                    <div>
                        <dt class="part-no">{{ __('site.admin.pengguna_peran.status') }}</dt>
                        <dd class="mt-1">{{ $dipilihDetail->is_blocked ? __('site.admin.pengguna_peran.diblokir') : __('site.admin.pengguna_peran.aktif') }}</dd>
                    </div>
                </dl>

                @can('kelolaAkun', \App\Models\User::class)
                    <form wire:submit="simpanPengguna" class="space-y-3 border-t border-line-soft pt-3">
                        <p class="part-no">Edit akun</p>
                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label class="text-sm" for="edit-nama-{{ $dipilihDetail->id }}">Nama</label>
                                <input id="edit-nama-{{ $dipilihDetail->id }}" type="text" wire:model="editNama" class="field mt-1" maxlength="80" required autocomplete="off">
                                @error('editNama') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="text-sm" for="edit-email-{{ $dipilihDetail->id }}">Email</label>
                                <input id="edit-email-{{ $dipilihDetail->id }}" type="email" wire:model="editEmail" class="field mt-1" maxlength="120" required autocomplete="off">
                                @error('editEmail') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="text-sm" for="edit-password-{{ $dipilihDetail->id }}">Password baru (opsional)</label>
                                <input id="edit-password-{{ $dipilihDetail->id }}" type="password" wire:model="editPassword" class="field mt-1" minlength="8" placeholder="Kosongkan jika tidak diubah" autocomplete="new-password">
                                @error('editPassword') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="submit" class="btn btn-primary btn-sm" wire:loading.attr="disabled" wire:target="simpanPengguna">
                                <span wire:loading.remove wire:target="simpanPengguna">Simpan perubahan</span>
                                <span wire:loading wire:target="simpanPengguna">Menyimpan…</span>
                            </button>
                            <button type="button" wire:click="tutup" class="btn btn-outline btn-sm">Tutup</button>
                        </div>
                    </form>

                    <div class="border-t border-line-soft pt-3">
                        <p class="part-no">{{ __('site.admin.pengguna_peran.ubah_peran') }}</p>

                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($panelPeran as $peran)
                                <button type="button"
                                        wire:click="ubahPeran({{ $dipilihDetail->id }}, '{{ $peran->slug }}')"
                                        wire:confirm="Change {{ $dipilihDetail->name }}’s role to {{ $peran->label() }}?"
                                        @disabled(auth()->id() === $dipilihDetail->id || $dipilihDetail->role->adalah($peran->slug))
                                        class="btn btn-outline btn-sm disabled:opacity-40">
                                    Make {{ $peran->label() }}
                                </button>
                            @endforeach
                        </div>

                        @if (auth()->id() === $dipilihDetail->id)
                            <p class="mt-2 text-xs text-dim">
                                {{ __('site.admin.pengguna_peran.akun_sendiri') }}
                            </p>
                        @endif
                    </div>
                @endcan
            </div>
        @endif

    {{-- ══ TAB 2: PERAN & HAK AKSES ═════════════════════════════════ --}}
    @else

        <form wire:submit="tambahPeran" class="plate space-y-4 p-4">
            <div>
                <h2 class="font-display text-lg font-semibold">Buat role baru</h2>
                <p class="mt-0.5 text-xs text-dim">Role baru langsung bisa dipilih saat menambah atau mengubah akun panel.</p>
            </div>

            <div>
                <label for="nama-peran-baru" class="text-sm">Nama role</label>
                <input id="nama-peran-baru" type="text" wire:model="namaPeranBaru" class="field mt-1 max-w-sm" maxlength="60" placeholder="Contoh: Gudang" required autocomplete="off">
                @error('namaPeranBaru') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <p class="part-no">Izin</p>
                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    @foreach ($kamusIzin as $kunci => $label)
                        <label class="flex items-start gap-2 rounded-lg border border-line-soft p-2.5 text-sm">
                            <input type="checkbox" wire:model="izinBaru" value="{{ $kunci }}" class="mt-0.5 h-4 w-4">
                            <span>
                                <span class="block font-medium">{{ $label }}</span>
                                <span class="tech block text-xs text-dim">{{ $kunci }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('izinBaru') <p class="field-error">{{ $message }}</p> @enderror
                @error('izinBaru.*') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="tambahPeran">
                <x-ikon name="plus" :size="16" />
                <span wire:loading.remove wire:target="tambahPeran">Buat role</span>
                <span wire:loading wire:target="tambahPeran">Menyimpan…</span>
            </button>
        </form>

        <div class="space-y-3">
            @foreach ($peran as $r)
                <div class="plate p-4" wire:key="peran-{{ $r->id }}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="font-medium">
                                {{ $r->label() }}
                                <span class="tech ml-1 text-xs text-dim">{{ $r->slug }}</span>
                            </p>
                            <p class="mt-0.5 text-xs text-muted">
                                {{ $hitungan[$r->slug] ?? 0 }} akun
                                @if ($r->is_system)
                                    · role bawaan
                                @else
                                    · role kustom
                                @endif
                            </p>
                        </div>

                        @if (! $r->adalah('customer'))
                            <div class="flex items-center gap-2">
                                <button type="button" wire:click="simpanPeran({{ $r->id }})"
                                        class="btn btn-outline btn-sm" wire:loading.attr="disabled" wire:target="simpanPeran({{ $r->id }})">
                                    Simpan izin
                                </button>
                                @if (! $r->adalah('super_admin'))
                                    <button type="button" wire:click="hapusPeran({{ $r->id }})"
                                            wire:confirm="Delete role {{ $r->label() }}?"
                                            class="btn btn-ghost btn-sm text-danger">
                                        Hapus
                                    </button>
                                @endif
                            </div>
                        @endif
                    </div>

                    @if ($r->adalah('customer'))
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            <span class="badge badge-neutral">Tidak punya akses panel (pembeli)</span>
                        </div>
                    @else
                        <div class="mt-3 grid gap-2 sm:grid-cols-2">
                            @foreach ($kamusIzin as $kunci => $label)
                                <label class="flex items-start gap-2 rounded-lg border border-line-soft p-2 text-sm">
                                    <input type="checkbox" wire:model="izinRole.{{ $r->id }}" value="{{ $kunci }}" class="mt-0.5 h-4 w-4">
                                    <span>
                                        <span class="block font-medium">{{ $label }}</span>
                                        <span class="tech block text-xs text-dim">{{ $kunci }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @if ($r->adalah('super_admin'))
                            <p class="mt-2 text-xs text-dim">Super Admin wajib punya izin <code class="tech">akun</code>; role ini tidak dapat dihapus.</p>
                        @endif
                    @endif
                </div>
            @endforeach
        </div>

    @endif

</div>
