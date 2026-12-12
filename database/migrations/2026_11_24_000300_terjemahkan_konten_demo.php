<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Terjemahkan judul dan deskripsi produk demo ke bahasa Inggris.
 *
 * Situs memakai bahasa Inggris, tetapi data awal menyalin title_id ke title_en
 * apa adanya, sehingga halaman berbahasa Inggris menampilkan "Knalpot ...".
 * Migrasi ini hanya menyentuh baris dengan judul demo yang dikenal dan
 * title_en yang masih sama dengan title_id; produk yang sudah disunting
 * pemilik toko tidak diubah.
 */
return new class extends Migration
{
    /** @var array<string, string> */
    private const JUDUL = [
        'Knalpot Full System NMAX V2 Titanium' => 'Full System Exhaust NMAX V2 Titanium',
        'Knalpot Full System PCX 160 Stainless' => 'Full System Exhaust PCX 160 Stainless',
        'Knalpot Full System Aerox 155 Racing' => 'Full System Exhaust Aerox 155 Racing',
        'Knalpot Full System Vario 160' => 'Full System Exhaust Vario 160',
        'Slip-On Racing Vario 160' => 'Slip-On Racing Vario 160',
        'Slip-On NMAX Standar Bunyi' => 'Slip-On NMAX Standard Sound',
        'Slip-On Beat FI Street' => 'Slip-On Beat FI Street',
        'Slip-On Mio M3 Daily' => 'Slip-On Mio M3 Daily',
        'Slip-On CB150R Sport' => 'Slip-On CB150R Sport',
        'Header Stainless Beat FI' => 'Stainless Header Beat FI',
        'Header Stainless Vario 125' => 'Stainless Header Vario 125',
        'Header Racing Jupiter MX' => 'Racing Header Jupiter MX',
        'Muffler Carbon R15' => 'Carbon Muffler R15',
        'Muffler Titanium CBR150R' => 'Titanium Muffler CBR150R',
        'Muffler Standar NMAX Original' => 'Standard Muffler NMAX Original',
        'Knalpot Racing Jupiter MX Drag' => 'Racing Exhaust Jupiter MX Drag',
        'Knalpot Racing Sonic 150R' => 'Racing Exhaust Sonic 150R',
        'Knalpot Racing Satria F150' => 'Racing Exhaust Satria F150',
        'Knalpot Racing Mio Drag 200cc' => 'Racing Exhaust Mio Drag 200cc',
        'Bracket Knalpot Universal' => 'Universal Exhaust Bracket',
        'Peredam Bunyi Baffle Universal' => 'Universal Baffle',
        'Per Paku Knalpot Stainless' => 'Stainless Exhaust Bolt Set',
        'Selang Fleksibel Knalpot 40mm' => '40mm Flexible Exhaust Hose',
        'Sarung Tangan Bengkel Anti Panas' => 'Heat-Resistant Workshop Gloves',
    ];

    private const RINGKASAN = [
        'Full System' => 'Complete header-to-muffler set, ready to fit without frame modifications',
        'Slip-On' => 'Replacement muffler for the standard pipe, no cutting required',
        'Header' => 'Stainless front pipe with smoother flow',
        'Muffler' => 'Silencer body that stays below the noise limit',
        'Racing' => 'Track use only, no noise reduction',
        'Aksesoris' => 'Fitting and maintenance accessories',
    ];

    private const KALIMAT = [
        'Pipa dibentuk dari mandrel bending sehingga diameter dalam tetap sama di seluruh tikungan.' => 'The pipe is mandrel-bent so the inner diameter stays constant through every bend.',
        'Sambungan memakai flange dan paku stainless, tanpa lem penyegel.' => 'Joints use flanges and stainless bolts, without sealant.',
        'Dudukan memakai karet peredam getaran, tidak mengubah titik las rangka.' => 'Mounts use vibration-damping rubber and do not alter the frame weld points.',
        'Diameter masuk disesuaikan dengan pipa standar, jadi tidak perlu penyesuaian.' => 'The inlet diameter matches the standard pipe, so no adjustment is needed.',
        'Peredam dalam dibagi dua ruang untuk menurunkan nada tanpa menyumbat aliran.' => 'The internal baffle is split into two chambers to lower the tone without blocking flow.',
        'Berat lebih ringan dibanding muffler bawaan.' => 'Lighter than the original muffler.',
        'Panjang pipa diukur agar torsi puncak tetap di putaran bawah sampai menengah.' => 'Pipe length is tuned to keep peak torque in the low-to-mid range.',
        'Material stainless tahan karat untuk pemakaian harian.' => 'Stainless material resists rust for daily use.',
        'Tingkat kebisingan diukur sebelum keluar dari bengkel.' => 'The noise level is measured before the unit leaves the workshop.',
        'Baffle dapat dilepas untuk pemakaian di lintasan.' => 'The baffle can be removed for track use.',
        'Dirancang untuk pemakaian lintasan, bukan jalan raya.' => 'Designed for track use, not public roads.',
        'Tanpa peredam, sehingga wajib memakai pelindung telinga.' => 'No silencer, so hearing protection is required.',
        'Dibuat dari bahan yang sama dengan unit utama.' => 'Made from the same materials as the main unit.',
        'Cocok untuk sebagian besar sepeda motor dengan pipa 38 sampai 51 mm.' => 'Fits most motorcycles with 38 to 51 mm pipes.',
    ];

    public function up(): void
    {
        $categories = DB::table('categories')->pluck('name_id', 'id');

        foreach (DB::table('products')->get() as $product) {
            $judulEn = self::JUDUL[$product->title_id] ?? null;

            if ($judulEn === null || $product->title_en !== $product->title_id) {
                continue;
            }

            $kategori = (string) ($categories[$product->category_id] ?? '');
            $ringkasan = self::RINGKASAN[$kategori] ?? 'Fitting and maintenance accessories';

            DB::table('products')->where('id', $product->id)->update([
                'title_en' => $judulEn,
                'excerpt_en' => $ringkasan.' for daily use.',
                'description_en' => str_replace(
                    array_keys(self::KALIMAT),
                    array_values(self::KALIMAT),
                    (string) $product->description_en,
                ),
            ]);
        }
    }

    public function down(): void
    {
        // Tidak dibalik: teks Inggris tetap lebih benar daripada judul yang
        // tercampur bahasa.
    }
};
