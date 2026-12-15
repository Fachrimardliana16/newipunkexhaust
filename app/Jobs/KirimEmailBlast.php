<?php

namespace App\Jobs;

use App\Mail\EmailBlast as EmailBlastMail;
use App\Support\SurelAman;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Mengirim satu email blast ke satu penerima lewat antrean. */
class KirimEmailBlast implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [30, 120, 600];

    public function __construct(
        public readonly string $email,
        public readonly string $subjek,
        public readonly string $isi,
        public readonly ?int $produkId = null,
    ) {}

    public function handle(): void
    {
        if (! SurelAman::valid($this->email)) {
            return;
        }

        try {
            Mail::to($this->email)->send(new EmailBlastMail($this->subjek, $this->isi, $this->produkId));
        } catch (Throwable $e) {
            Log::warning('Email blast gagal dikirim', [
                'kejadian' => 'email_blast',
                'sebab' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    public function failed(?Throwable $e): void
    {
        Log::error('Email blast gagal total', [
            'kejadian' => 'email_blast',
            'sebab' => $e?->getMessage(),
        ]);
    }
}
