<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Transaksi Penyewaan - RimbaCamp</title>
    <style>
        @page {
            margin: 16mm 14mm 18mm 14mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: "DejaVu Sans", Helvetica, sans-serif;
            font-size: 9.5px;
            line-height: 1.45;
            color: #182920;
            background-color: #FFFFFF;
        }

        /* Kop Dokumen */
        .kop-tabel {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .kop-tabel td {
            vertical-align: top;
            padding: 0;
        }

        .kop-brand-tabel {
            border-collapse: collapse;
        }

        .kop-brand-tabel td {
            vertical-align: middle;
        }

        .kop-logo {
            height: 36px;
            width: auto;
            display: block;
        }

        .kop-nama {
            font-size: 16px;
            font-weight: 700;
            color: #14532D;
            letter-spacing: -0.3px;
            margin: 0;
        }

        .kop-tagline {
            font-size: 9px;
            color: #4F6758;
            margin: 1px 0 0 0;
        }

        .kop-kontak {
            font-size: 8px;
            color: #64786C;
            margin: 5px 0 0 0;
        }

        .kop-kanan {
            text-align: right;
        }

        .judul-dokumen {
            font-size: 13.5px;
            font-weight: 700;
            color: #102A1B;
            letter-spacing: 0.4px;
            margin: 0;
        }

        .meta-dokumen {
            font-size: 8.5px;
            color: #4F6758;
            margin: 3px 0 0 0;
        }

        .meta-dokumen strong {
            color: #102A1B;
        }

        .garis-kop {
            border-top: 2px solid #14532D;
            border-bottom: 1px solid #C8DACF;
            height: 3px;
            margin-bottom: 14px;
        }

        /* Ringkasan KPI */
        .kpi-tabel {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 14px -8px;
        }

        .kpi-kartu {
            width: 25%;
            background-color: #F4F7F3;
            border: 1px solid #D7E3DC;
            border-radius: 6px;
            padding: 9px 11px;
            vertical-align: top;
        }

        .kpi-label {
            font-size: 8px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #546C5D;
            margin: 0 0 4px 0;
        }

        .kpi-nilai {
            font-size: 13.5px;
            font-weight: 700;
            color: #102A1B;
            margin: 0;
        }

        .kpi-nilai-utama {
            color: #14532D;
        }

        .kpi-sub {
            font-size: 7.5px;
            color: #5C7365;
            margin: 2px 0 0 0;
        }

        /* Tabel Transaksi */
        .data-tabel {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #D7E3DC;
        }

        .data-tabel thead {
            display: table-header-group;
        }

        .data-tabel th {
            background-color: #14532D;
            color: #FFFFFF;
            font-size: 8px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.35px;
            padding: 8px 7px;
            text-align: left;
            border-right: 1px solid #1E633A;
        }

        .data-tabel th:last-child {
            border-right: none;
        }

        .data-tabel th.rata-tengah,
        .data-tabel td.rata-tengah {
            text-align: center;
        }

        .data-tabel th.rata-kanan,
        .data-tabel td.rata-kanan {
            text-align: right;
        }

        .data-tabel tbody tr {
            page-break-inside: avoid;
        }

        .data-tabel tbody tr.baris-genap td {
            background-color: #FAFBF9;
        }

        .data-tabel tbody td {
            padding: 7px;
            border-bottom: 1px solid #E4ECE7;
            vertical-align: top;
            font-size: 8.5px;
            color: #263B2F;
        }

        .kode-booking {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 8px;
            font-weight: 700;
            color: #102A1B;
        }

        .nama-pelanggan {
            font-weight: 700;
            color: #102A1B;
            margin: 0;
        }

        .sub-teks {
            font-size: 7.5px;
            color: #607569;
            margin: 2px 0 0 0;
        }

        .tag-tipe {
            display: inline-block;
            margin-top: 2px;
            padding: 1px 5px;
            border-radius: 3px;
            font-size: 7px;
            font-weight: 700;
        }

        .tag-online {
            background-color: #E8F1EB;
            color: #14532D;
        }

        .tag-walkin {
            background-color: #FEF3DC;
            color: #854D0E;
        }

        .item-alat {
            margin: 0 0 2px 0;
            line-height: 1.35;
        }

        .item-alat:last-child {
            margin-bottom: 0;
        }

        /* Badge Status Tonal */
        .badge-status {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 9px;
            font-size: 7.5px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-menunggu_acc {
            background-color: #FEF3DC;
            color: #854D0E;
        }

        .status-siap_diambil {
            background-color: #CCFBF1;
            color: #115E59;
        }

        .status-sedang_disewa {
            background-color: #DCF1E3;
            color: #14532D;
        }

        .status-selesai {
            background-color: #D1FAE5;
            color: #065F46;
        }

        .status-ditolak,
        .status-dibatalkan {
            background-color: #FFE4E6;
            color: #9F1239;
        }

        .nominal {
            font-weight: 700;
            color: #102A1B;
            white-space: nowrap;
        }

        .sisa-dp {
            font-size: 7px;
            color: #92400E;
            margin: 2px 0 0 0;
            white-space: nowrap;
        }

        /* Baris Total */
        .baris-total td {
            background-color: #ECF3EE !important;
            border-top: 1.5px solid #14532D;
            border-bottom: none;
            padding: 8px 7px;
            font-weight: 700;
            color: #102A1B;
            font-size: 9px;
        }

        .kosong-box {
            text-align: center;
            padding: 26px 12px !important;
            color: #607569;
            font-size: 9px;
        }

        /* Blok Pengesahan */
        .pengesahan-wrap {
            margin-top: 20px;
            page-break-inside: avoid;
        }

        .pengesahan-tabel {
            width: 100%;
            border-collapse: collapse;
        }

        .pengesahan-catatan {
            width: 62%;
            vertical-align: bottom;
            font-size: 8px;
            color: #5C7365;
            padding-right: 16px;
        }

        .pengesahan-ttd {
            width: 38%;
            text-align: center;
            vertical-align: top;
        }

        .ttd-kota {
            font-size: 8.5px;
            color: #4F6758;
            margin: 0;
        }

        .ttd-jabatan {
            font-size: 9px;
            font-weight: 700;
            color: #102A1B;
            margin: 2px 0 0 0;
        }

        .ttd-ruang {
            height: 46px;
        }

        .ttd-nama {
            display: inline-block;
            min-width: 160px;
            border-top: 1px solid #14532D;
            padding-top: 4px;
            font-size: 9px;
            font-weight: 700;
            color: #102A1B;
            margin: 0;
        }

        /* Footer Tetap di Setiap Halaman */
        .footer-halaman {
            position: fixed;
            left: 0;
            right: 0;
            bottom: -11mm;
            border-top: 0.75px solid #D7E3DC;
            padding-top: 4px;
            font-size: 7.5px;
            color: #64786C;
        }
    </style>
</head>
<body>
    @php
        $formatRp = fn (float|int|string|null $angka): string => 'Rp '.number_format((float) ($angka ?? 0), 0, ',', '.');

        if ($tanggalMulai && $tanggalAkhir) {
            $teksPeriode = \Carbon\Carbon::parse($tanggalMulai)->locale('id')->translatedFormat('d M Y')
                .' – '
                .\Carbon\Carbon::parse($tanggalAkhir)->locale('id')->translatedFormat('d M Y');
        } elseif ($tanggalMulai) {
            $teksPeriode = 'Mulai '.\Carbon\Carbon::parse($tanggalMulai)->locale('id')->translatedFormat('d M Y');
        } elseif ($tanggalAkhir) {
            $teksPeriode = 'Sampai '.\Carbon\Carbon::parse($tanggalAkhir)->locale('id')->translatedFormat('d M Y');
        } else {
            $teksPeriode = 'Semua Periode';
        }

        $teksStatusFilter = $statusSewa
            ? (\App\Models\Penyewaan::LABEL_STATUS[$statusSewa] ?? ucfirst(str_replace('_', ' ', $statusSewa)))
            : 'Semua Status';
    @endphp

    {{-- Footer otomatis pada setiap halaman --}}
    <div class="footer-halaman">
        Dokumen dihasilkan otomatis oleh Sistem RimbaCamp &middot; Laporan Resmi Transaksi Penyewaan
    </div>

    {{-- Kop Dokumen --}}
    <table class="kop-tabel">
        <tr>
            <td style="width: 56%;">
                <table class="kop-brand-tabel">
                    <tr>
                        @if ($logoBase64)
                            <td style="padding-right: 10px;">
                                <img src="{{ $logoBase64 }}" alt="Logo RimbaCamp" class="kop-logo">
                            </td>
                        @endif
                        <td>
                            <p class="kop-nama">RimbaCamp</p>
                            <p class="kop-tagline">Penyewaan Perlengkapan Outdoor &amp; Camping</p>
                        </td>
                    </tr>
                </table>
                <p class="kop-kontak">
                    halo@rimbacamp.id &nbsp;|&nbsp; +62 812-3456-7890 &nbsp;|&nbsp; Layanan Self-Pickup Setiap Hari, 08.00 – 21.00 WIB
                </p>
            </td>
            <td style="width: 44%;" class="kop-kanan">
                <p class="judul-dokumen">LAPORAN TRANSAKSI PENYEWAAN</p>
                <p class="meta-dokumen">Periode: <strong>{{ $teksPeriode }}</strong></p>
                <p class="meta-dokumen">Filter Status: <strong>{{ $teksStatusFilter }}</strong></p>
                <p class="meta-dokumen">Dicetak: <strong>{{ $waktuCetak->translatedFormat('d M Y, H:i') }} WIB</strong></p>
            </td>
        </tr>
    </table>
    <div class="garis-kop"></div>

    {{-- Blok Ringkasan KPI --}}
    <table class="kpi-tabel">
        <tr>
            <td class="kpi-kartu">
                <p class="kpi-label">Total Transaksi</p>
                <p class="kpi-nilai">{{ number_format($totalTransaksi, 0, ',', '.') }}</p>
                <p class="kpi-sub">Sesuai filter laporan aktif</p>
            </td>
            <td class="kpi-kartu">
                <p class="kpi-label">Transaksi Selesai</p>
                <p class="kpi-nilai">{{ number_format($transaksiSelesai, 0, ',', '.') }}</p>
                <p class="kpi-sub">Alat telah dikembalikan tuntas</p>
            </td>
            <td class="kpi-kartu">
                <p class="kpi-label">Total Nilai Sewa</p>
                <p class="kpi-nilai">{{ $formatRp($totalNilaiSewa) }}</p>
                <p class="kpi-sub">Akumulasi tagihan penyewaan</p>
            </td>
            <td class="kpi-kartu">
                <p class="kpi-label">Total Pembayaran Masuk</p>
                <p class="kpi-nilai kpi-nilai-utama">{{ $formatRp($totalPemasukan) }}</p>
                <p class="kpi-sub">
                    @if ($totalDenda > 0)
                        Termasuk denda tercatat: {{ $formatRp($totalDenda) }}
                    @else
                        DP &amp; pelunasan transaksi terverifikasi
                    @endif
                </p>
            </td>
        </tr>
    </table>

    {{-- Tabel Rincian Transaksi --}}
    <table class="data-tabel">
        <thead>
            <tr>
                <th style="width: 4%;" class="rata-tengah">No</th>
                <th style="width: 13%;">Kode Booking</th>
                <th style="width: 16%;">Pelanggan &amp; Tipe</th>
                <th style="width: 21%;">Rincian Alat &amp; Qty</th>
                <th style="width: 13%;">Jadwal Sewa</th>
                <th style="width: 11%;" class="rata-tengah">Status</th>
                <th style="width: 11%;" class="rata-kanan">Total Tagihan</th>
                <th style="width: 11%;" class="rata-kanan">Pembayaran Masuk</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarTransaksi as $index => $sewa)
                @php
                    $dpBelumLunas = $sewa->adalahDpBelumLunas();
                    $statusKode = $sewa->status_sewa ?? 'menunggu_acc';
                    $labelStatus = \App\Models\Penyewaan::LABEL_STATUS[$statusKode] ?? ucfirst(str_replace('_', ' ', (string) $statusKode));
                    $koleksiDenda = $sewa->denda ?? collect();
                    $dendaTelatBaris = (float) $koleksiDenda->where('jenis_denda', 'keterlambatan')->sum('nominal_denda');
                    $dendaRusakBaris = (float) $koleksiDenda->where('jenis_denda', 'kerusakan')->sum('nominal_denda');
                    $koleksiDetail = $sewa->detailPenyewaan ?? collect();
                    $tglSewaTeks = $sewa->tanggal_sewa?->locale('id')->translatedFormat('d M') ?? '-';
                    $tglKembaliTeks = $sewa->tanggal_kembali?->locale('id')->translatedFormat('d M Y') ?? '-';
                    $durasiBaris = ($sewa->tanggal_sewa && $sewa->tanggal_kembali)
                        ? max(1, (int) $sewa->tanggal_sewa->diffInDays($sewa->tanggal_kembali))
                        : 1;
                @endphp
                <tr class="{{ $index % 2 === 1 ? 'baris-genap' : '' }}">
                    <td class="rata-tengah">{{ $index + 1 }}</td>
                    <td>
                        <div class="kode-booking">{{ $sewa->kode_booking ?? '-' }}</div>
                        <p class="sub-teks">{{ $sewa->created_at?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y') ?? '-' }}</p>
                    </td>
                    <td>
                        <p class="nama-pelanggan">{{ $sewa->pelanggan?->nama_lengkap ?? ($sewa->is_offline ? 'Pelanggan Walk-in' : '-') }}</p>
                        @if ($sewa->pelanggan?->no_hp)
                            <p class="sub-teks">{{ $sewa->pelanggan->no_hp }}</p>
                        @endif
                        <span class="tag-tipe {{ $sewa->is_offline ? 'tag-walkin' : 'tag-online' }}">
                            {{ $sewa->is_offline ? 'Walk-in' : 'Online' }}
                        </span>
                    </td>
                    <td>
                        @forelse ($koleksiDetail as $detail)
                            <p class="item-alat">&bull; {{ $detail->alat?->nama_alat ?? 'Alat dihapus' }} ({{ (int) ($detail->jumlah ?? 1) }}x)</p>
                        @empty
                            <p class="sub-teks">-</p>
                        @endforelse
                    </td>
                    <td>
                        <div>{{ $tglSewaTeks }} – {{ $tglKembaliTeks }}</div>
                        <p class="sub-teks">{{ $durasiBaris }} hari</p>
                    </td>
                    <td class="rata-tengah">
                        <span class="badge-status status-{{ $statusKode }}">{{ $labelStatus }}</span>
                    </td>
                    <td class="rata-kanan">
                        <div class="nominal">{{ $formatRp($sewa->total_harga) }}</div>
                        @if ($dendaTelatBaris > 0)
                            <p class="sisa-dp">+ Denda Telat {{ $formatRp($dendaTelatBaris) }}</p>
                        @endif
                        @if ($dendaRusakBaris > 0)
                            <p class="sisa-dp">+ Denda Rusak {{ $formatRp($dendaRusakBaris) }}</p>
                        @endif
                    </td>
                    <td class="rata-kanan">
                        <div class="nominal">{{ $formatRp($sewa->jumlah_dibayar) }}</div>
                        @if ($dpBelumLunas)
                            <p class="sisa-dp">DP (Sisa {{ $formatRp($sewa->sisaTagihan()) }})</p>
                        @else
                            <p class="sub-teks">{{ strtoupper((string) ($sewa->tipe_pembayaran ?? 'lunas')) }}</p>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="kosong-box">
                        Tidak ditemukan data transaksi penyewaan pada periode dan filter status yang dipilih.
                    </td>
                </tr>
            @endforelse

            @if ($daftarTransaksi->isNotEmpty())
                <tr class="baris-total">
                    <td colspan="6" class="rata-kanan">TOTAL KESELURUHAN ({{ number_format($totalTransaksi, 0, ',', '.') }} Transaksi)</td>
                    <td class="rata-kanan">{{ $formatRp($totalNilaiSewa) }}</td>
                    <td class="rata-kanan">{{ $formatRp($totalPemasukan) }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    {{-- Blok Pengesahan --}}
    <div class="pengesahan-wrap">
        <table class="pengesahan-tabel">
            <tr>
                <td class="pengesahan-catatan">
                    <strong>Catatan:</strong> Total Pembayaran Masuk menghitung nominal pembayaran (DP maupun Lunas) dari transaksi yang telah disetujui, sedang disewa, dan selesai.
                    @if ($totalDenda > 0)
                        Total denda tercatat pada periode ini sebesar <strong>{{ $formatRp($totalDenda) }}</strong>.
                    @endif
                </td>
                <td class="pengesahan-ttd">
                    <p class="ttd-kota">Dicetak pada {{ $waktuCetak->translatedFormat('d F Y') }}</p>
                    <p class="ttd-jabatan">Administrator RimbaCamp</p>
                    <div class="ttd-ruang"></div>
                    <p class="ttd-nama">{{ $namaAdmin }}</p>
                </td>
            </tr>
        </table>
    </div>

    {{-- Penomoran Halaman Otomatis (Halaman X dari Y) di kanan bawah setiap halaman --}}
    <script type="text/php">
        if (isset($pdf)) {
            $pdf->page_script('
                $font = $fontMetrics->get_font("Helvetica", "normal");
                $size = 7.5;
                $teks = "Halaman " . $PAGE_NUM . " dari " . $PAGE_COUNT;
                $lebarTeks = $fontMetrics->get_text_width($teks, $font, $size);
                $x = $pdf->get_width() - 39.7 - $lebarTeks;
                $y = $pdf->get_height() - 28;
                $pdf->text($x, $y, $teks, $font, $size, [0.39, 0.47, 0.42]);
            ');
        }
    </script>
</body>
</html>
