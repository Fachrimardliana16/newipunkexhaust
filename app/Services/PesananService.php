<?php

namespace App\Services;

use App\Enums\MetodePembayaran;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Jobs\KirimNotifikasiAdmin;
use App\Jobs\KirimNotifikasiPesanan;
use App\Jobs\KirimPushAdmin;
use App\Mail\PesananAdmin;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\BlindIndex;
use App\Support\HargaDolar;
use App\Support\Internasional;
use App\Support\NotifikasiStok;
use App\Support\Pengaturan;
use App\Support\SakelarNotifikasi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Pembuatan pesanan.
 *
 * Robagai hal harus terjadi bersamaan atau tidak sama sekali:
 *   1. harga dan stok divalidasi ulang dari basis data, bukan dari keranjang;
 *   2. stok dikurangi dan reserved_quantity diisi, supaya tidak oversell;
 *   3. nomor pesanan dibuat unik;
 *   4. item disimpan sebagai snapshot, karena harga produk dapat berubah;
 *   5. riwayat status pertama dicatat.
 *
 * Seluruhnya dibungkus transaksi pendek. SQLite menulis secara berurutan, jadi
 * transaksi yang panjang akan memblokir keranjang pengguna lain.
 */
class PesananService
{
    /**
     * @param  array<string, string|null>  $data
     */
    public function buatDariKeranjang(
        Keranjang $keranjang,
        array $data,
        MetodePembayaran $metode,
        ?User $user = null,
    ): Order {
        $items = $keranjang->items();

        if ($items->isEmpty()) {
            throw new RuntimeException('Your cart is empty.');
        }

        $pesanan = DB::transaction(function () use ($keranjang, $items, $data, $metode, $user): Order {
            $subtotal = 0.0;
            $berat = 0;
            $barisPerItem = [];

            // Kunci varian dalam urutan id yang sama untuk semua checkout.
            // Dua pesanan yang memuat barang sama dalam urutan keranjang
            // berbeda tidak saling mengunci berlawanan (menghindari deadlock
            // dan retry yang tidak perlu saat rebutan stok).
            $itemsUrut = $items->sortBy('product_variant_id')->values();

            foreach ($itemsUrut as $item) {
                // Muat ulang dengan penguncian baca di dalam transaksi. Harga
                // dari keranjang tidak dipercaya.
                /** @var ProductVariant|null $varian */
                $varian = ProductVariant::query()
                    ->with('product')
                    ->whereKey($item->product_variant_id)
                    ->lockForUpdate()
                    ->first();

                if ($varian === null
                    || ! $varian->is_active
                    || ! ($varian->product->is_published ?? false)) {
                    throw new RuntimeException(
                        '"'.$item->product->judul().'" is no longer for sale.'
                    );
                }

                $tersedia = $varian->stokTersedia();

                if ($tersedia < $item->quantity) {
                    throw new RuntimeException(sprintf(
                        '%s has only %d left, but your cart asks for %d. Please update your cart.',
                        $varian->product->judul(),
                        $tersedia,
                        $item->quantity,
                    ));
                }

                // Harga baris dalam DOLAR — sama dengan yang dibaca pembeli di
                // halaman produk dan keranjang. Kolom orders.* tidak punya
                // satuan sendiri; sebelum ini isinya rupiah dan hanya
                // ditampilkan sebagai dolar lewat kurs, sehingga angka yang
                // ditagih PayPal bisa berbeda dari yang tampil di layar.
                $harga = HargaDolar::dariVarian($varian);
                $totalBaris = round($harga * $item->quantity, 2);
                $beratBaris = $varian->berat();

                $subtotal += $totalBaris;
                $berat += $beratBaris * $item->quantity;

                $barisPerItem[$item->id] = [
                    'product_id' => $varian->product_id,
                    'product_variant_id' => $varian->id,
                    'product_name' => $varian->product->judul(),
                    'variant_name' => $varian->nama(),
                    'sku' => $varian->sku_variant,
                    'unit_price' => $harga,
                    'quantity' => $item->quantity,
                    'subtotal' => $totalBaris,
                    'weight_gram' => $beratBaris,
                ];

                // Stok fisik TIDAK dikurangi di sini. Mengurangi stok fisik dan
                // menambah reserved sekaligus akan menghitung barang yang sama
                // dua kali, dan membuat stok dapat dijual lebih kecil dari yang
                // seharusnya. Stok fisik baru berkurang saat barang benar-benar
                // keluar, yaitu saat pesanan selesai (lihat PesananService::selesaikan).
                //
                // Penambahan tahanan dilakukan sebagai UPDATE bersyarat, bukan
                // lewat increment(). Di SQLite `lockForUpdate()` tidak menghasilkan
                // apa pun (grammar-nya mengembalikan string kosong), sehingga dua
                // checkout bersamaan dapat sama-sama lolos pemeriksaan stok di
                // atas. Syarat stok di dalam UPDATE membuat basis data sendiri
                // yang memutuskan — hanya satu yang berhasil.
                // Syarat ditulis sebagai reserved + qty <= stock (bukan
                // pengurangan) agar nilai unsigned tidak pernah underflow, dan
                // seluruhnya diputuskan atomik oleh basis data. Pembeli yang
                // kalah rebutan mendapat pesan stok terbaru, bukan stok basi.
                $direservasi = DB::table('product_variants')
                    ->where('id', $varian->id)
                    ->where('is_active', true)
                    ->whereRaw('reserved_quantity + ? <= stock_quantity', [(int) $item->quantity])
                    ->update(['reserved_quantity' => DB::raw('reserved_quantity + '.(int) $item->quantity)]);

                if ($direservasi !== 1) {
                    $segar = DB::table('product_variants')
                        ->where('id', $varian->id)
                        ->lockForUpdate()
                        ->first(['stock_quantity', 'reserved_quantity']);
                    $sisa = $segar === null
                        ? 0
                        : max(0, (int) $segar->stock_quantity - (int) $segar->reserved_quantity);

                    throw new RuntimeException(sprintf(
                        '%s no longer has enough stock: only %d left for your %d. Please update your cart.',
                        $varian->product->judul(),
                        $sisa,
                        $item->quantity,
                    ));
                }
            }

            // Baris pesanan tetap mengikuti urutan keranjang semula.
            $baris = [];

            foreach ($items as $item) {
                if (isset($barisPerItem[$item->id])) {
                    $baris[] = $barisPerItem[$item->id];
                }
            }

            $intl = ! Internasional::dalamNegeri((string) ($data['negara'] ?? 'ID'));

            // Tarif tetap adalah tarif domestik. Untuk luar negeri, ongkir baru
            // sah setelah admin memasukkan penawaran; menagih tarif domestik di
            // sini membuat pembeli membayar angka yang salah dan admin tidak
            // dapat mengubahnya setelah lunas.
            //
            // Rumus diskon/ongkir/pajak berada di Keranjang::biaya(), bukan
            // disalin lagi di sini. Halaman keranjang dan checkout sekarang
            // memakai satu rumus yang sama.
            $biaya = $keranjang->biaya($subtotal, $intl ? 0.0 : null);
            $kupon = $biaya['kupon'];
            $diskonBelanja = $biaya['diskon'];
            $pajak = $biaya['pajak'];
            $ongkirAkhir = $biaya['ongkir'];
            $total = $biaya['total'];

            $order = Order::query()->create([
                'order_number' => $this->nomorPesanan(),
                'user_id' => $user?->id,
                'guest_email' => $user === null ? $data['email'] : null,
                'guest_phone' => $user === null ? $data['telepon'] : null,
                'status' => StatusPesanan::Pending,
                'payment_status' => StatusPembayaran::Unpaid,
                'payment_method' => $metode,
                'subtotal' => round($subtotal, 2),
                'discount_amount' => $diskonBelanja,
                'tax_amount' => $pajak,
                'shipping_cost' => $ongkirAkhir,
                'grand_total' => $total,
                // Mata uang pesanan ini — bukan pengaturan gateway. Semua
                // nominal di atas sudah dolar, jadi kolom ini harus
                // mengatakannya; PayPal membacanya untuk menentukan mata uang
                // tagihan, dan laporan admin memakainya untuk menjumlahkan.
                'currency' => HargaDolar::MATA,
                'coupon_id' => $kupon?->id,
                'shipping_address_snapshot' => [
                    'label' => 'Alamat pengiriman',
                    'recipient_name' => $data['nama'],
                    'phone_number' => $data['telepon'],
                    'address_line_1' => $data['alamat1'],
                    'address_line_2' => $data['alamat2'] ?? null,
                    'city' => $data['kota'],
                    'state_province' => $data['provinsi'],
                    'postal_code' => $data['kodePos'],
                    'country' => $data['negara'] ?? 'ID',
                ],
                'shipping_courier' => $data['kurir'] ?? null,

                // Negara dalam huruf latin yang seragam. Ongkir internasional
                // dihitung manual oleh admin setelah pesanan masuk (lihat
                // catatan di bawah), jadi biayanya belum masuk di sini.
                'shipping_country' => $data['negara'] ?? 'ID',
                'shipping_currency' => HargaDolar::MATA,
                'shipping_is_intl' => $intl,
                'shipping_quoted_at' => $intl ? null : now(),
                'customer_note' => $data['catatan'] ?? null,
                // Pesanan yang belum dibayar dalam 24 jam dibatalkan penjadwal,
                // dan stok dikembalikan.
                'expires_at' => now()->addDay(),
            ]);

            foreach ($baris as $b) {
                $order->items()->create($b);
            }

            $order->statusHistory()->create([
                'from_status' => null,
                'to_status' => StatusPesanan::Pending->value,
                'note' => 'Order placed from the checkout page.',
            ]);

            if ($kupon !== null) {
                /* Kuota global dan batas per pelanggan diambil dalam satu
                 * UPDATE bersyarat. Dua checkout bersamaan bisa sama-sama
                 * lolos pemeriksaan di atas; hanya satu yang berhasil
                 * menambah used_count, dan pesanan satunya dibatalkan. */
                $kueri = DB::table('coupons')
                    ->where('id', $kupon->getKey())
                    ->where(function ($q): void {
                        $q->whereNull('quota')->orWhereColumn('used_count', '<', 'quota');
                    });

                $batas = $kupon->limit_per_customer;

                if ($batas !== null) {
                    // Identitas pembeli: akun bila sudah masuk, alamat surel
                    // (lewat indeks buta) bila tamu. Pesanan batal tidak
                    // dihitung karena kuotanya sudah dikembalikan.
                    $kolom = $user !== null ? 'orders.user_id' : 'orders.guest_email_bidx';
                    $nilai = $user !== null
                        ? $user->getKey()
                        : BlindIndex::buat($data['email'], 'guest_email_bidx');

                    $kueri->whereRaw(
                        '(select count(*) from orders where orders.coupon_id = coupons.id'
                        ." and orders.id <> ? and orders.status <> 'cancelled'"
                        ." and {$kolom} = ?) < ?",
                        [$order->getKey(), $nilai, (int) $batas],
                    );
                }

                $kena = $kueri->update(['used_count' => DB::raw('used_count + 1')]);

                if ($kena === 0) {
                    throw new RuntimeException(
                        'This coupon is no longer available for this customer.'
                    );
                }
            }

            $keranjang->kosongkan();

            return $order->fresh(['items']);
        }, 5);

        // Notifikasi dikirim SETELAH transaksi terselesaikan.
        //
        // Pekerjaan antrean yang dikirim di dalam transaksi dapat berjalan
        // sebelum datanya benar-benar tersimpan, terutama pada antrean
        // database yang diproses proses lain. Pada antrean sinkron, ia bahkan
        // memblokir permintaan checkout sampai surel terkirim.
        if (SakelarNotifikasi::kirimAktif('kirim_saat_dibuat')) {
            KirimNotifikasiPesanan::dispatch($pesanan->id, KirimNotifikasiPesanan::KEJADIAN_DIBUAT);
        }

        /* Pemilik toko juga diberi tahu.
         *
         * Tanpa ini, pesanan masuk dan tidak seorang pun tahu kecuali ada yang
         * membuka panel. Untuk toko yang dijalankan sambil mengerjakan hal
         * lain, itu berarti pesanan bisa menganggur berjam-jam.
         *
         * Job terpisah, bukan digabung dengan notifikasi pembeli: lihat catatan
         * di KirimNotifikasiAdmin tentang kenapa kegagalan salah satunya tidak
         * boleh menjatuhkan yang lain. */
        if (SakelarNotifikasi::kirimAktif('kirim_admin_saat_baru')) {
            KirimNotifikasiAdmin::dispatch($pesanan->id, PesananAdmin::BARU);
        }

        // Push ke ponsel admin: pesanan masuk dan stok yang berkurang karena
        // tahanan pesanan ini. Dikirim dari server agar sampai walau panel
        // tidak sedang terbuka.
        if (SakelarNotifikasi::kirimAktif('push_perangkat')) {
            KirimPushAdmin::dispatch(
                'New order',
                $pesanan->order_number.' · '.$pesanan->items->count().' item(s) · '.dolar($pesanan->grand_total),
                route('admin.orders.show', ['ulid' => $pesanan->ulid], false),
            );

            NotifikasiStok::periksa($pesanan->items->pluck('product_variant_id')->all());
        }

        return $pesanan;
    }

    /**
     * Nomor publik. Acak pada bagian akhir, sehingga nomor tidak berurutan dan
     * tidak dapat dipakai untuk menebak jumlah pesanan toko.
     */
    public function nomorPesanan(): string
    {
        $prefiks = Pengaturan::instance()->teks('order_prefix', config('iksan.order_prefix', 'IK'));
        $tanggal = now()->format('Ymd');

        for ($i = 0; $i < 10; $i++) {
            $nomor = sprintf('%s-%s-%s', $prefiks, $tanggal, Str::upper(Str::random(6)));

            if (! Order::query()->where('order_number', $nomor)->exists()) {
                return $nomor;
            }
        }

        return sprintf('%s-%s-%s', $prefiks, $tanggal, (string) Str::ulid());
    }
}
