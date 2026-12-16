<?php

namespace App\Livewire\Admin;

use App\Models\Role;
use App\Models\User;
use App\Support\BlindIndex;
use App\Support\CatatanAktivitas;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;

/**
 * Pengguna & Peran — akun panel dan peran dinamis.
 *
 * Dua tab: "Pengguna" untuk akun yang boleh masuk panel, dan "Peran & Hak
 * Akses" untuk mengatur peran. Empat peran bawaan (Customer, Sales, Admin,
 * Super Admin) dibuat migrasi; Super Admin dapat menambah peran baru beserta
 * izinnya, lalu memberikannya ke akun mana pun.
 */
#[Layout('layouts.admin')]
class PenggunaPeran extends KomponenAdmin
{
    #[Url(as: 'tab', history: true)]
    public string $tab = 'pengguna';

    /** Akun yang sedang dibuka di panel rincian. */
    public ?int $dipilih = null;

    public ?string $pesan = null;

    public string $namaBaru = '';

    public string $emailBaru = '';

    public string $passwordBaru = '';

    public string $passwordBaruKonfirmasi = '';

    public string $peranBaru = 'sales';

    // ── Form peran (tab Peran & Hak Akses) ──────────────────────────
    public string $namaPeranBaru = '';

    /** @var array<int, string> */
    public array $izinBaru = [];

    /** @var array<int, array<int, string>> izin per id peran kustom */
    public array $izinRole = [];

    public function mount(): void
    {
        foreach (Role::urut() as $peran) {
            if (! $peran->adalah('customer')) {
                $this->izinRole[$peran->id] = array_values((array) ($peran->permissions ?? []));
            }
        }

        $panel = Role::panel();
        if ($panel !== [] && ! in_array($this->peranBaru, array_map(fn (Role $r): string => $r->slug, $panel), true)) {
            $this->peranBaru = $panel[0]->slug;
        }
    }

    public function aturTab(string $tab): void
    {
        if (in_array($tab, ['pengguna', 'peran'], true)) {
            $this->tab = $tab;
            $this->pesan = null;
            $this->resetErrorBag();
        }
    }

    /** Akun panel: peran selain Pelanggan. */
    public function akunPanel(): Paginator
    {
        $slugPanel = array_map(fn (Role $r): string => $r->slug, Role::panel());

        return User::query()
            ->whereIn('role', $slugPanel)
            ->withCount('orders')
            ->orderBy('role')
            ->orderByDesc('id')
            ->paginate(20);
    }

    /** Jumlah akun per slug peran, untuk ringkasan. */
    public function hitungan(): array
    {
        $hasil = [];
        foreach (Role::urut() as $peran) {
            $hasil[$peran->slug] = User::query()->where('role', $peran->slug)->count();
        }

        return $hasil;
    }

    /** Tambah akun panel baru oleh pengelola akun. */
    public function tambahPengguna(): void
    {
        $this->authorize('kelolaAkun', User::class);
        $this->pesan = null;
        $this->resetErrorBag();

        $slugPanel = array_map(fn (Role $r): string => $r->slug, Role::panel());

        $this->validate([
            'namaBaru' => ['required', 'string', 'min:2', 'max:80'],
            'emailBaru' => ['required', 'email', 'max:120'],
            'peranBaru' => ['required', Rule::in($slugPanel)],
            'passwordBaru' => ['required', 'string', 'min:8', 'max:72'],
            'passwordBaruKonfirmasi' => ['required', 'string', 'same:passwordBaru'],
        ], [
            'passwordBaruKonfirmasi.same' => 'Konfirmasi password tidak cocok.',
        ], [
            'namaBaru' => 'Nama',
            'emailBaru' => 'Email',
            'peranBaru' => 'Role',
            'passwordBaru' => 'Password',
            'passwordBaruKonfirmasi' => 'Konfirmasi password',
        ]);

        $email = mb_strtolower(trim($this->emailBaru));

        if (User::query()->where('email_bidx', BlindIndex::buat($email, 'email_bidx'))->exists()) {
            $this->addError('emailBaru', 'Email ini sudah dipakai akun lain.');

            return;
        }

        $peran = Role::cari($this->peranBaru);

        if ($peran === null) {
            $this->addError('peranBaru', 'Role tidak ditemukan.');

            return;
        }

        $baru = User::query()->create([
            'name' => trim($this->namaBaru),
            'email' => $email,
            'password' => $this->passwordBaru,
            'role' => $peran->slug,
        ]);

        CatatanAktivitas::catat('pengguna.dibuat', [
            'peran' => $baru->role->value,
        ], auth()->id(), $baru);

        $this->reset(['namaBaru', 'emailBaru', 'passwordBaru', 'passwordBaruKonfirmasi']);
        $this->pesan = 'Akun panel ditambahkan: '.$email.' ('.$peran->label().').';
    }

    public function buka(int $id): void
    {
        $this->dipilih = $id;
    }

    public function tutup(): void
    {
        $this->dipilih = null;
    }

    /** Mengubah peran akun panel. */
    public function ubahPeran(int $id, string $peranBaru): void
    {
        $this->authorize('kelolaAkun', User::class);

        $saya = auth()->user();
        $tujuan = Role::cari($peranBaru);

        if ($saya === null || $tujuan === null) {
            return;
        }

        if (! $tujuan->bisaMasukPanel()) {
            $this->addError('umum', __('site.msg.pengguna.turunkan_lewat_pelanggan'));

            return;
        }

        if ($saya->id === $id) {
            $this->addError('umum', __('site.msg.pelanggan.peran_sendiri'));

            return;
        }

        $pengguna = User::query()->findOrFail($id);

        if ($pengguna->role->adalah('customer')) {
            $this->addError('umum', __('site.msg.pengguna.naikkan_lewat_pelanggan'));

            return;
        }

        if (! $saya->role->punya('akun')) {
            $this->addError('umum', __('site.msg.pelanggan.hanya_super_ubah'));

            return;
        }

        if ($pengguna->role->punya('akun') && ! $tujuan->punya('akun') && $this->pengelolaAkunTersisa() <= 1) {
            $this->addError('umum', __('site.msg.pengguna.super_terakhir_turun'));

            return;
        }

        $lama = $pengguna->role;
        $pengguna->update(['role' => $tujuan->slug]);

        CatatanAktivitas::catat('pengguna.peran', [
            'dari' => $lama->value,
            'ke' => $tujuan->slug,
        ], $saya->id, $pengguna);

        $this->pesan = 'Role changed to '.$tujuan->label().'.';
    }

    public function ubahBlokir(int $id): void
    {
        $this->authorize('kelolaAkun', User::class);

        $saya = auth()->user();

        if ($saya === null) {
            return;
        }

        $pengguna = User::query()->findOrFail($id);

        if ($saya->id === $pengguna->id) {
            $this->addError('umum', __('site.msg.pelanggan.tidak_dapat_diblokir'));

            return;
        }

        if (! $saya->role->punya('akun') && $pengguna->role->punya('akun')) {
            $this->addError('umum', __('site.msg.pelanggan.super_blokir_super'));

            return;
        }

        if (! $pengguna->is_blocked && $pengguna->role->punya('akun')
            && $this->pengelolaAkunTersisa() <= 1) {
            $this->addError('umum', __('site.msg.pelanggan.super_terakhir_blokir'));

            return;
        }

        $pengguna->update(['is_blocked' => ! $pengguna->is_blocked]);

        CatatanAktivitas::catat(
            $pengguna->is_blocked ? 'pengguna.diblokir' : 'pengguna.dibuka',
            ['email_hash' => $pengguna->email_bidx],
            $saya->id,
            $pengguna,
        );

        $this->pesan = $pengguna->is_blocked ? __('site.msg.pelanggan.diblokir') : 'Account unblocked.';
    }

    private function pengelolaAkunTersisa(): int
    {
        $slug = array_map(
            fn (Role $r): string => $r->slug,
            array_filter(Role::urut(), fn (Role $r): bool => $r->punya('akun')),
        );

        return User::query()->whereIn('role', $slug)->count();
    }

    // ── Manajemen peran dinamis ─────────────────────────────────────

    public function tambahPeran(): void
    {
        $this->authorize('kelolaAkun', User::class);
        $this->pesan = null;
        $this->resetErrorBag();

        $this->validate([
            'namaPeranBaru' => ['required', 'string', 'min:2', 'max:60'],
            'izinBaru' => ['array', 'min:1'],
            'izinBaru.*' => [Rule::in(array_keys(Role::IZIN))],
        ], [
            'namaPeranBaru.required' => 'Nama role wajib diisi.',
            'izinBaru.min' => 'Pilih minimal satu izin untuk role ini.',
        ]);

        $dasar = Str::slug($this->namaPeranBaru) ?: 'role';
        $slug = $dasar;
        $nomor = 2;
        while (Role::cari($slug) !== null) {
            $slug = $dasar.'-'.$nomor;
            $nomor++;
        }

        $izin = array_values(array_unique(array_intersect($this->izinBaru, array_keys(Role::IZIN))));
        $peran = Role::query()->create([
            'slug' => $slug,
            'name' => trim($this->namaPeranBaru),
            'permissions' => $izin,
            'is_system' => false,
        ]);

        Role::lupakanCache();
        $this->izinRole[$peran->id] = $izin;
        $this->reset(['namaPeranBaru', 'izinBaru']);
        $this->pesan = 'Role "'.$peran->label().'" dibuat.';
    }

    public function simpanPeran(int $id): void
    {
        $this->authorize('kelolaAkun', User::class);
        $this->pesan = null;
        $this->resetErrorBag();

        $peran = Role::query()->findOrFail($id);

        if ($peran->adalah('customer')) {
            $this->addError('umum', 'Role Customer adalah peran pembeli dan tidak punya akses panel.');

            return;
        }

        $izin = array_values(array_unique(array_intersect(
            (array) ($this->izinRole[$id] ?? []),
            array_keys(Role::IZIN),
        )));

        if ($izin === []) {
            $this->addError('umum', 'Pilih minimal satu izin untuk role ini.');

            return;
        }

        if ($peran->adalah('super_admin') && ! in_array('akun', $izin, true)) {
            $this->addError('umum', 'Super Admin harus tetap punya izin "Manage users & roles" (akun) agar panel tidak terkunci.');

            return;
        }

        $peran->update(['permissions' => $izin]);
        Role::lupakanCache();
        $this->izinRole[$id] = $izin;
        $this->pesan = 'Izin role "'.$peran->label().'" disimpan.';
    }

    public function hapusPeran(int $id): void
    {
        $this->authorize('kelolaAkun', User::class);
        $this->pesan = null;
        $this->resetErrorBag();

        $peran = Role::query()->findOrFail($id);

        if (in_array($peran->slug, ['customer', 'super_admin'], true)) {
            $this->addError('umum', 'Role '.$peran->label().' dilindungi dan tidak dapat dihapus.');

            return;
        }

        $dipakai = User::query()->where('role', $peran->slug)->count();

        if ($dipakai > 0) {
            $this->addError('umum', 'Role masih dipakai oleh '.$dipakai.' akun. Pindahkan akunnya dulu.');

            return;
        }

        $nama = $peran->label();
        $peran->delete();
        Role::lupakanCache();
        unset($this->izinRole[$id]);
        $this->pesan = 'Role "'.$nama.'" dihapus.';
    }

    public function render(): View
    {
        return view('livewire.admin.pengguna-peran', [
            'judul' => 'Users & Roles',
            'bagian' => __('site.admin.nav.sistem'),
            'akun' => $this->akunPanel(),
            'hitungan' => $this->hitungan(),
            'peran' => Role::urut(),
            'panelPeran' => Role::panel(),
            'kamusIzin' => Role::IZIN,
            'dipilihDetail' => $this->dipilih === null
                ? null
                : User::query()->withCount('orders')->find($this->dipilih),
        ])->layout('layouts.admin', [
            'judul' => 'Users & Roles',
            'bagian' => __('site.admin.nav.sistem'),
        ]);
    }
}
