<?php

namespace App\Livewire\Admin;

use App\Models\User;
use App\Support\BlindIndex;
use App\Support\CatatanAktivitas;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;

/** Profil akun panel: ganti nama, email login, dan kata sandi. */
#[Layout('layouts.admin')]
class Profil extends KomponenAdmin
{
    public string $nama = '';

    public string $email = '';

    public ?string $pesanProfil = null;

    public ?string $galatProfil = null;

    public string $passwordSaatIni = '';

    public string $passwordBaru = '';

    public string $passwordKonfirmasi = '';

    public ?string $pesanSandi = null;

    public ?string $galatSandi = null;

    public function mount(): void
    {
        $user = auth()->user();
        $this->nama = (string) $user->name;
        $this->email = (string) $user->email;
    }

    public function simpanProfil(): void
    {
        $this->pesanProfil = null;
        $this->galatProfil = null;
        $this->resetErrorBag(['nama', 'email']);

        $this->validate([
            'nama' => ['required', 'string', 'min:2', 'max:80'],
            'email' => ['required', 'email', 'max:120'],
        ], [], [
            'nama' => 'Nama',
            'email' => 'Email',
        ]);

        $user = auth()->user();
        $email = mb_strtolower(trim($this->email));

        $sudahDipakai = User::query()
            ->where('email_bidx', BlindIndex::buat($email, 'email_bidx'))
            ->whereKeyNot($user->getKey())
            ->exists();

        if ($sudahDipakai) {
            $this->addError('email', 'Email ini sudah dipakai akun lain.');

            return;
        }

        $emailLama = (string) $user->email;
        $namaLama = (string) $user->name;

        $user->forceFill([
            'name' => trim($this->nama),
            'email' => $email,
        ])->save();

        CatatanAktivitas::catat('profil.diubah', [
            'nama_berubah' => $namaLama !== trim($this->nama),
            'email_berubah' => $emailLama !== $email,
        ], $user->id, $user);

        auth()->setUser($user->fresh());

        $this->pesanProfil = 'Profil disimpan. Gunakan email baru untuk login berikutnya.';
    }

    public function gantiPassword(): void
    {
        $this->pesanSandi = null;
        $this->galatSandi = null;
        $this->resetErrorBag(['passwordSaatIni', 'passwordBaru', 'passwordKonfirmasi']);

        $this->validate([
            'passwordSaatIni' => ['required', 'string'],
            'passwordBaru' => ['required', 'string', 'min:8', 'max:72'],
            'passwordKonfirmasi' => ['required', 'string', 'same:passwordBaru'],
        ], [
            'passwordKonfirmasi.same' => 'Konfirmasi password baru tidak cocok.',
        ], [
            'passwordSaatIni' => 'Password saat ini',
            'passwordBaru' => 'Password baru',
            'passwordKonfirmasi' => 'Konfirmasi password baru',
        ]);

        $user = auth()->user();

        if (! Hash::check($this->passwordSaatIni, $user->password)) {
            $this->addError('passwordSaatIni', 'Password saat ini salah.');

            return;
        }

        if (Hash::check($this->passwordBaru, $user->password)) {
            $this->addError('passwordBaru', 'Password baru tidak boleh sama dengan password sekarang.');

            return;
        }

        $user->forceFill(['password' => $this->passwordBaru])->save();

        CatatanAktivitas::catat('profil.sandi-diubah', [], $user->id, $user);
        request()->session()->regenerate();

        $this->reset(['passwordSaatIni', 'passwordBaru', 'passwordKonfirmasi']);
        $this->pesanSandi = 'Password berhasil diganti.';
    }

    public function render(): View
    {
        return view('livewire.admin.profil', [
            'pengguna' => auth()->user(),
        ])->layout('layouts.admin', [
            'judul' => 'Profil & Keamanan',
            'bagian' => __('site.admin.nav.akun'),
        ]);
    }
}
