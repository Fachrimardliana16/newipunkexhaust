{{--
    Gaya dasar untuk dokumen cetak (label, resi, invoice, surat jalan).

    Dipisah sebagai partial agar SATU sumber untuk semua dokumen cetak, dan
    supaya dokumen yang dirangkai dalam satu PDF juga memakai gaya yang sama.

    Variabel:
      $lebar  — lebar halaman dalam CSS (mis. "100mm" untuk label, "210mm" A4)
      $tinggi — tinggi halaman dalam CSS (mis. "150mm" untuk label, "297mm" A4)
      $margin — margin halaman dalam CSS (mis. "4mm")

    Kenapa tidak memuat CSS aplikasi (resources/css/app.css): berkas itu
    berisi aturan untuk layar — variabel tema, media query, utility Tailwind.
    Dompdf memprosesnya sebagian, mengabaikan sisanya tanpa pesan, dan hasilnya
    berubah setiap kali CSS aplikasi disunting. Gaya di sini sengaja sedikit
    dan mandiri.

    Tata letak label memakai <table>, bukan flexbox. dompdf tidak mengenal
    flex: `display:flex` diabaikan tanpa pesan, dan dua kolom yang seharusnya
    berdampingan tercetak bertumpuk. Table adalah satu-satunya cara menaruh
    dua blok bersebelahan yang benar-benar didukung dompdf.
--}}
<style>
    @page { size: {{ $lebar ?? '148mm' }} {{ $tinggi ?? '210mm' }}; margin: {{ $margin ?? '6mm' }}; }

    * { box-sizing: border-box; }

    /* Margin halaman ditulis pada @page, bukan pada html.
       dompdf memakai margin elemen html sebagai pengganti margin @page:
       `html { margin: 0 }` menghapus margin 4mm dan seluruh label bergeser
       ke tepi kertas — terukur, isi mulai dari piksel 0. Body saja. */
    body {
        margin: 0;
        padding: 0;
        font-family: 'DejaVu Sans', ui-monospace, monospace;
        font-size: 10px;
        line-height: 1.3;
        color: #000;
        background: #fff;
        /* Alamat panjang tanpa spasi (nomor resi, kode pos) tidak boleh
           melebarkan tabel melewati lebar kertas. Tanpa ini dompdf membiarkan
           baris memanjang keluar halaman, dan tepi kanan label terpotong. */
        overflow-wrap: break-word;
        word-wrap: break-word;
    }

    /*
     * Satu label per halaman. Ditulis pada wadah, bukan pada baris pemisah
     * terpisah: dua page-break untuk satu label menghasilkan halaman kosong
     * di tengah rangkaian, dan label yang dicetak jadi dua kali lipat
     * jumlah pesanan yang dipilih.
     *
     * .label-terakhir memutus break untuk label paling akhir. Dipakai kelas
     * eksplisit, bukan :last-child: dompdf mengabaikan :last-child pada aturan
     * ini tanpa pesan, dan label terakhir yang tetap memaksa break menghasilkan
     * satu halaman kosong sesudahnya. Terukur: 4 label -> 5 halaman, dan
     * halaman kelima kosong (646 byte, hanya latar).
     */
    .label {
        page-break-after: always;
        break-after: page;
    }

    .label-terakhir {
        page-break-after: auto !important;
        break-after: auto !important;
    }

    .tengah { text-align: center; }
    .kanan { text-align: right; }
    .rapat { margin: 0; }
    .besar { font-size: 14px; font-weight: 700; }
    .kecil { font-size: 9px; }
    .alamat { font-size: 10px; line-height: 1.3; }

    .putus { border-top: 1px dashed #000; margin: 6px 0; }
    .tebal { border-top: 2px solid #000; margin: 6px 0; }

    .baris { display: flex; justify-content: space-between; gap: 8px; }

    table { width: 100%; border-collapse: collapse; }
    td { padding: 1px 0; vertical-align: top; }

    .kotak-resi {
        border: 1.5px solid #000;
        padding: 4px;
        margin: 5px 0;
        text-align: center;
    }
    .nomor-resi { font-size: 13px; font-weight: 700; letter-spacing: 0.06em; }

    /* ── Label pengiriman ─────────────────────────────────────────────
       Bentuknya mengikuti label kurir A5 (148x210 mm): satu kotak berbingkai,
       dipisah garis tebal per bagian. Kotak per bagian, bukan flexbox —
       dompdf mengabaikan `display:flex`, dan dua kolom yang seharusnya
       bersebelahan akan tercetak bertumpuk. Dua kolom di sini memakai
       <table> karena itulah yang benar-benar didukung dompdf. */

    .kotak-label { border: 1.5px solid #000; }

    .kepala-label { width: 100%; border-collapse: collapse; }
    .kepala-label td { padding: 2.2mm 4mm; vertical-align: middle; }
    .kepala-label .kanan { text-align: right; }

    .logo-toko { max-width: 34mm; max-height: 6mm; }
    .merek { font-size: 16px; font-weight: 700; line-height: 1.1; }

    .kurir {
        font-size: 22px;
        font-weight: 700;
        line-height: 1;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .bagian { border-top: 1.5px solid #000; padding: 2mm 4mm; }

    .barcode { text-align: center; }
    .barcode img { width: 124mm; height: 20mm; display: block; margin: 0 auto; }

    .resi-baris { font-size: 13.5px; font-weight: 700; margin-top: 1.6mm; }

    .cod-baris { text-align: center; }
    .cod-besar { font-size: 24px; font-weight: 700; line-height: 1.1; }
    .layanan-baris { font-size: 12.5px; font-weight: 700; margin-top: 1mm; }

    .dua-kolom { width: 100%; border-collapse: collapse; }
    .dua-kolom td { width: 50%; padding: 2.2mm 4mm; vertical-align: top; }
    .dua-kolom td.sisi-kiri { border-right: 1.5px solid #000; }

    .meta-baris { font-size: 12px; font-weight: 700; }

    /* ── Potongan yang dipakai bersama label, invoice, dan surat jalan ──
       Bingkai dan garis pemisah sama tebalnya dengan label supaya ketiga
       dokumen terbaca sebagai satu keluarga, bukan tiga gaya berbeda. */

    .kotak { border: 1.5px solid #000; }

    .tiga-kolom { width: 100%; border-collapse: collapse; }
    .tiga-kolom td { padding: 2.5mm 3mm; vertical-align: top; }
    .tiga-kolom td.sisi-kiri { border-right: 1.5px solid #000; }

    .tabel-isi { width: 100%; border-collapse: collapse; }
    .tabel-isi th {
        text-align: left;
        padding: 2mm 3mm;
        border-bottom: 1.5px solid #000;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }
    .tabel-isi td {
        padding: 2mm 3mm;
        border-bottom: 1px solid #000;
        vertical-align: top;
    }
    .tabel-isi tr.baris-akhir td { border-bottom: 0; }

    .isi-baris {
        font-size: 12px;
        font-weight: 700;
        line-height: 1.45;
        padding-left: 4mm;
        text-indent: -4mm;
    }

    .nama-penerima { font-size: 12.5px; font-weight: 700; }
    .alamat-penerima {
        font-size: 11px;
        line-height: 1.4;
        font-weight: 700;
        margin: 1.2mm 0;
        word-wrap: break-word;
    }
    .telp-penerima { font-size: 11.5px; font-weight: 700; }

    .catatan-baris { font-size: 12px; line-height: 1.4; }

    .kaki-label { font-size: 9.5px; font-style: italic; line-height: 1.3; }

    /* ── Identitas toko pada label pengiriman ──────────────────────────
       Menambahkan website, surel, telepon, dan tagline supaya label terbaca
       sebagai dokumen resmi toko, bukan sekadar kertas tempel. Ukuran huruf
       kecil dipilih agar penambahan ini tidak mendorong label A5 ke halaman
       kedua meski isinya dua barang, catatan, dan tanda air SALINAN. */
    .kepala-merek { line-height: 1.15; }
    .situs-toko {
        font-size: 8.5px;
        font-weight: 700;
        letter-spacing: 0.02em;
        margin-top: 1mm;
    }
    .label-atas {
        font-size: 7.5px;
        font-weight: 700;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: #333;
        margin-bottom: 1.2mm;
    }
    .tracking-label { font-size: 10px; letter-spacing: 0.08em; }

    .meta-kolom { width: 100%; border-collapse: collapse; }
    .meta-kolom td { width: 33.33%; padding: 1.6mm 4mm; vertical-align: top; }
    .meta-kolom td.sisi-kiri { border-right: 1px solid #000; }
    .meta-label {
        font-size: 7.5px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #333;
        margin-right: 1mm;
    }

    .label-blok {
        font-size: 7.5px;
        font-weight: 700;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        color: #333;
        margin-bottom: 0.8mm;
    }
    .telp-label {
        font-size: 8px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #333;
    }
        .kontak-kecil { font-size: 8px; line-height: 1.35; }
    .kontak-tegas { font-weight: 700; }

    .kaki-label-area { background-color: #f5f5f4; padding: 1.8mm 4mm; }
    .kaki-grid { width: 100%; border-collapse: collapse; }
    .kaki-grid td { padding: 0; vertical-align: top; }
    .kaki-merek { font-size: 11px; font-weight: 700; line-height: 1.2; }
    .kaki-tegas { font-size: 9.5px; font-weight: 700; line-height: 1.2; }
    .kaki-kontak { margin-top: 0.8mm; }
    .kaki-label-area .kaki-label { margin-top: 0.8mm; font-size: 9px; }
</style>
