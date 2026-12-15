<?php

namespace App\Support;

use App\Enums\StatusPesanan;
use App\Models\Order;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Daftar email pembeli yang pernah benar-benar membeli.
 *
 * Yang diambil hanya pesanan yang sudah dibayar (paid/processing/shipped/
 * completed), unik per alamat, dari akun pembeli maupun checkout tamu.
 * Pesanan pending dan dibatalkan tidak ikut supaya orang yang belum pernah
 * membeli tidak menerima email promosi.
 */
class PenerimaBlast
{
    /** @return Collection<int, string> */
    public static function email(): Collection
    {
        $status = [
            StatusPesanan::Paid->value,
            StatusPesanan::Processing->value,
            StatusPesanan::Shipped->value,
            StatusPesanan::Completed->value,
        ];

        $unik = [];

        Order::query()
            ->with('user')
            ->whereIn('status', $status)
            ->orderByDesc('id')
            ->chunk(200, function ($orders) use (&$unik): void {
                foreach ($orders as $order) {
                    try {
                        $email = $order->user?->email ?: $order->guest_email;
                    } catch (Throwable) {
                        $email = null;
                    }

                    $email = trim((string) $email);

                    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
                        $unik[strtolower($email)] ??= $email;
                    }
                }
            });

        return collect(array_values($unik));
    }
}
