<?php

namespace App\Livewire\Front;

use App\Jobs\KirimNotifikasiKontak;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Services\Keamanan\KlienRecaptcha;
use App\Support\CacheKatalog;
use App\Support\DataTerstruktur;
use App\Support\Keamanan;
use App\Support\PembatasLaju;
use App\Support\Pengaturan;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Throwable;

class Contact extends Component
{
    #[Validate('required|string|min:2|max:80')]
    public string $nama = '';

    #[Validate('required|email|max:120')]
    public string $email = '';

    #[Validate('nullable|string|max:20')]
    public string $telepon = '';

    #[Validate('nullable|string|max:120')]
    public string $subjek = '';

    #[Validate('required|string|min:10|max:2000')]
    public string $pesan = '';

    /** Jebakan bot. Wajib kosong. */
    public string $perusahaan = '';

    public string $recaptchaToken = '';

    public bool $terkirim = false;

    public ?string $galat = null;

    public function mount(): void
    {
        session(['contact.dimulai_pada' => now()->timestamp]);
    }

    public function kirim(): void
    {
        $this->galat = null;

        $mulaiPada = (int) session('contact.dimulai_pada', 0);

        if ($this->perusahaan !== ''
            || $mulaiPada <= 0
            || now()->timestamp - $mulaiPada < (int) config('iksan.brute_force.min_form_seconds')) {
            $this->galat = 'The form was submitted too quickly. Please try again.';

            return;
        }

        $tunggu = PembatasLaju::terlaluCepat(
            'contact',
            (int) config('iksan.rate_limits.contact')[0],
        );

        if ($tunggu !== null) {
            $this->galat = 'Too many messages from this network. Please try again later.';

            return;
        }

        PembatasLaju::hit('contact', (int) config('iksan.rate_limits.contact')[1]);

        $this->validate();

        $recaptcha = app(KlienRecaptcha::class);

        if ($recaptcha->aktif() && ! $recaptcha->verifikasi($this->recaptchaToken, request()->ip())) {
            $this->recaptchaToken = '';
            $this->galat = 'Please complete the reCAPTCHA verification and try again.';
            $this->dispatch('recaptcha-gagal');

            return;
        }

        $pesan = ContactMessage::query()->create([
            'name' => $this->nama,
            'email' => $this->email,
            'phone' => $this->telepon ?: null,
            'subject' => $this->subjek ?: 'Message from the contact page',
            'message' => $this->pesan,
            'ip_hash' => Keamanan::dariRequest(request()),

            // User agent dipangkas sebelum disimpan, bukan diandalkan pada
            // kolom basis data. Header ini panjangnya sewenang-wenang — ada
            // peramban dan ekstensi yang mengirim ratusan karakter, dan
            // memotongnya di sini berarti panjang yang tersimpan selalu dapat
            // diperkirakan.
            'user_agent' => mb_substr((string) request()->userAgent(), 0, 255),

            'is_read' => false,
        ]);

        // Dikirim setelah pesan tersimpan. Bila email gagal, pesan tetap ada
        // di panel; pengunjung tidak perlu melihat galat SMTP.
        try {
            KirimNotifikasiKontak::dispatch($pesan->id);
        } catch (Throwable $e) {
            Log::error('Gagal mengantrekan notifikasi pesan kontak', [
                'pesan_id' => $pesan->id,
                'sebab' => $e->getMessage(),
            ]);
        }

        $this->reset(['nama', 'email', 'telepon', 'subjek', 'pesan', 'perusahaan']);
        session(['contact.dimulai_pada' => now()->timestamp]);
        $this->terkirim = true;
    }

    public function render(): View
    {
        $toko = Pengaturan::instance();

        $recaptcha = app(KlienRecaptcha::class);

        return view('livewire.front.contact', [
            'kategori' => CacheKatalog::ingat(
                'kontak.kategori',
                ['limit' => 6, 'bahasa' => app()->getLocale()],
                600,
                fn () => Category::query()->aktif()->terurut()->take(6)->get(),
            ),
            'recaptchaAktif' => $recaptcha->aktif(),
            'recaptchaSiteKey' => $recaptcha->siteKey(),
        ])->title(__('site.contact.title').' · '.$toko->teks('site_name'))
            ->layoutData([
                /* Halaman kontak adalah halaman yang paling ingin dikutip
                   mesin jawaban ketika seseorang bertanya "nomor WhatsApp
                   toko knalpot Jogja" atau "alamat bengkelnya di mana".
                   Tanpa canonical + entitas toko di sini, mesin hanya melihat
                   teks bebas dan harus menebak mana nomor yang benar. */
                'kanonikal' => route('front.contact'),
                'ringkasanAi' => $toko->teks('site_description', __('site.brand.tagline')),
                'kepala' => (function (): string {
                    $json = json_encode(
                        [
                            '@context' => 'https://schema.org',
                            '@graph' => [DataTerstruktur::toko()],
                        ],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
                    );

                    $json = str_replace(['</', '<!--'], ['<\/', '<\!--'], (string) $json);

                    return '<script type="application/ld+json" nonce="'.csp_nonce().'">'.$json.'</script>';
                })(),
            ]);
    }
}
