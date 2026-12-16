<?php

namespace App\Livewire\Admin;

use App\Models\User;
use App\Support\BlindIndex;
use App\Support\CatatanAktivitas;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use PragmaRX\Google2FA\Google2FA;
use Throwable;

/** Profil akun panel: ganti nama, email login, kata sandi, dan 2FA. */
#[Layout('layouts.admin')]
class Profil extends KomponenAdmin
{
    private const SESI_SECRET = 'profil.2fa.secret';

    private const SESI_PEMULIHAN = 'profil.2fa.pemulihan';

    public string $nama = '';

    public string $email = '';

    public ?string $pesanProfil = null;

    public ?string $galatProfil = null;

    public string $passwordProfil = '';

    public string $passwordSaatIni = '';

    public string $passwordBaru = '';

    public string $passwordKonfirmasi = '';

    public ?string $pesanSandi = null;

    public ?string $galatSandi = null;

    // ── Dua faktor (TOTP) ───────────────────────────────────────────
    public string $passwordDuaFaktor = '';

    public string $kodeDuaFaktor = '';

    public string $passwordNonaktifDuaFaktor = '';

    public ?string $pesanDuaFaktor = null;

    public ?string $galatDuaFaktor = null;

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
        $this->resetErrorBag(['nama', 'email', 'passwordProfil']);

        $this->validate([
            'nama' => ['required', 'string', 'min:2', 'max:80'],
            'email' => ['required', 'email', 'max:120'],
        ], [], [
            'nama' => 'Nama',
            'email' => 'Email',
        ]);

        $user = auth()->user();
        $email = mb_strtolower(trim($this->email));
        $emailLama = (string) $user->email;

        $sudahDipakai = User::query()
            ->where('email_bidx', BlindIndex::buat($email, 'email_bidx'))
            ->whereKeyNot($user->getKey())
            ->exists();

        if ($sudahDipakai) {
            $this->addError('email', 'Email ini sudah dipakai akun lain.');

            return;
        }

        // Mengganti email login mengubah identitas akun; minta password saat
        // ini supaya sesi yang dibajak tidak bisa memindahkan akun admin.
        if ($email !== $emailLama) {
            $this->validate([
                'passwordProfil' => ['required', 'string'],
            ], [], [
                'passwordProfil' => 'Password saat ini',
            ]);

            if (! Hash::check($this->passwordProfil, $user->password)) {
                $this->addError('passwordProfil', 'Password saat ini salah.');

                return;
            }
        }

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

        $this->passwordProfil = '';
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

        // Keluarkan sesi di perangkat lain; AuthenticateSession menolak sesi
        // yang masih memegang hash password lama.
        auth()->logoutOtherDevices($this->passwordBaru);
        auth()->setUser($user->fresh());

        CatatanAktivitas::catat('profil.sandi-diubah', [], $user->id, $user);
        request()->session()->regenerate();

        $this->reset(['passwordSaatIni', 'passwordBaru', 'passwordKonfirmasi']);
        $this->pesanSandi = 'Password berhasil diganti. Perangkat lain telah dikeluarkan.';
    }

    // ── Dua faktor (TOTP) ───────────────────────────────────────────

    public function mulaiDuaFaktor(): void
    {
        $this->pesanDuaFaktor = null;
        $this->galatDuaFaktor = null;
        $this->resetErrorBag(['passwordDuaFaktor']);

        $user = auth()->user();

        if ($user->punyaDuaFaktor()) {
            $this->galatDuaFaktor = 'Dua faktor sudah aktif pada akun ini.';

            return;
        }

        $this->validate([
            'passwordDuaFaktor' => ['required', 'string'],
        ], [], [
            'passwordDuaFaktor' => 'Password saat ini',
        ]);

        if (! Hash::check($this->passwordDuaFaktor, $user->password)) {
            $this->addError('passwordDuaFaktor', 'Password saat ini salah.');

            return;
        }

        $rahasia = (new Google2FA)->generateSecretKey();

        session([self::SESI_SECRET => $rahasia]);
        session()->forget(self::SESI_PEMULIHAN);

        $this->passwordDuaFaktor = '';
        $this->kodeDuaFaktor = '';
    }

    public function batalkanDuaFaktor(): void
    {
        session()->forget(self::SESI_SECRET);
        $this->kodeDuaFaktor = '';
        $this->passwordDuaFaktor = '';
        $this->galatDuaFaktor = null;
        $this->pesanDuaFaktor = null;
        $this->resetErrorBag(['kodeDuaFaktor']);
    }

    public function konfirmasiDuaFaktor(): void
    {
        $this->pesanDuaFaktor = null;
        $this->galatDuaFaktor = null;
        $this->resetErrorBag(['kodeDuaFaktor']);

        $user = auth()->user();
        $rahasia = session(self::SESI_SECRET);

        if ($user->punyaDuaFaktor() || ! is_string($rahasia) || $rahasia === '') {
            $this->galatDuaFaktor = 'Sesi pengaturan 2FA sudah berakhir. Mulai lagi dari awal.';

            return;
        }

        $this->validate([
            'kodeDuaFaktor' => ['required', 'string', 'max:20'],
        ], [], ['kodeDuaFaktor' => 'Kode 6 digit']);

        $kode = preg_replace('/\s+/', '', $this->kodeDuaFaktor) ?? '';
        $google = new Google2FA;

        if (strlen($kode) !== 6 || ! $google->verifyKey($rahasia, $kode)) {
            $this->addError('kodeDuaFaktor', 'Kode 6 digit tidak cocok dengan aplikasi authenticator.');

            return;
        }

        $cadangan = [];

        for ($i = 0; $i < 10; $i++) {
            $cadangan[] = Str::upper(Str::random(10));
        }

        $user->forceFill([
            'two_factor_secret' => $rahasia,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $cadangan,
        ])->save();

        session()->forget(self::SESI_SECRET);
        session([self::SESI_PEMULIHAN => $cadangan]);
        auth()->setUser($user->fresh());

        CatatanAktivitas::catat('profil.dua-faktor-aktif', [], $user->id, $user);

        $this->kodeDuaFaktor = '';
        $this->pesanDuaFaktor = 'Dua faktor aktif. Simpan kode pemulihan di tempat yang aman; kode tidak sẽ ditampilkan lagi setelah ditutup.';
    }

    public function matikanDuaFaktor(): void
    {
        $this->pesanDuaFaktor = null;
        $this->galatDuaFaktor = null;
        $this->resetErrorBag(['passwordNonaktifDuaFaktor']);

        $this->validate([
            'passwordNonaktifDuaFaktor' => ['required', 'string'],
        ], [], [
            'passwordNonaktifDuaFaktor' => 'Password saat ini',
        ]);

        $user = auth()->user();

        if (! $user->punyaDuaFaktor()) {
            return;
        }

        if (! Hash::check($this->passwordNonaktifDuaFaktor, $user->password)) {
            $this->addError('passwordNonaktifDuaFaktor', 'Password saat ini salah.');

            return;
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
        ])->save();

        session()->forget([self::SESI_SECRET, self::SESI_PEMULIHAN]);
        auth()->setUser($user->fresh());

        CatatanAktivitas::catat('profil.dua-faktor-nonaktif', [], $user->id, $user);

        $this->passwordNonaktifDuaFaktor = '';
        $this->pesanDuaFaktor = 'Dua faktor dinonaktifkan.';
    }

    public function tutupKodePemulihan(): void
    {
        session()->forget(self::SESI_PEMULIHAN);
    }

    public function render(): View
    {
        $pengguna = auth()->user();
        $rahasiaSesi = session(self::SESI_SECRET);
        $qrDataUri = null;

        if (is_string($rahasiaSesi) && $rahasiaSesi !== '' && ! $pengguna->punyaDuaFaktor()) {
            $otpauth = (new Google2FA)->getQRCodeUrl(
                (string) (config('app.name') ?: 'Admin'),
                (string) $pengguna->email,
                $rahasiaSesi,
            );

            $svg = $this->qrSvg($otpauth);

            if ($svg !== null) {
                $qrDataUri = 'data:image/svg+xml;base64,'.base64_encode($svg);
            }
        }

        return view('livewire.admin.profil', [
            'pengguna' => $pengguna,
            'qrDataUri' => $qrDataUri,
            'rahasiaSesi' => is_string($rahasiaSesi) ? $rahasiaSesi : null,
            'kodePemulihan' => (array) session(self::SESI_PEMULIHAN, []),
        ])->layout('layouts.admin', [
            'judul' => 'Profil & Keamanan',
            'bagian' => __('site.admin.nav.akun'),
        ]);
    }

    private function qrSvg(string $isi): ?string
    {
        try {
            $renderer = new ImageRenderer(new RendererStyle(220, 2), new SvgImageBackEnd);

            return (new Writer($renderer))->writeString($isi);
        } catch (Throwable $e) {
            Log::warning('Gagal membuat QR 2FA', ['sebab' => $e->getMessage()]);

            return null;
        }
    }
}
