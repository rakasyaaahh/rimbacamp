<?php

namespace App\Exports;

use App\Models\Penyewaan;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class LaporanTransaksiExcelExport
{
    private const WARNA_UTAMA = '14532D';

    private const WARNA_UTAMA_MUDA = 'ECFDF5';

    private const WARNA_SLATE_GELAP = '1E293B';

    private const WARNA_ZEBRA = 'F8FAFC';

    private const WARNA_GARIS = 'CBD5E1';

    private const FORMAT_RUPIAH = '"Rp "#,##0';

    /**
     * @param  Collection<int, Penyewaan>  $daftarTransaksi
     * @param  array{tanggal_mulai?: ?string, tanggal_akhir?: ?string, status_sewa?: ?string}  $filter
     */
    public function __construct(
        private readonly Collection $daftarTransaksi,
        private readonly array $filter = [],
    ) {}

    // Bangun workbook Excel lengkap dengan dua sheet terformat rapi
    // Catatan: PhpSpreadsheet 5 menulis file sementara ke sys_get_temp_dir() (/tmp di
    // Vercel) dan hasil akhir di-stream lewat php://output, jadi tidak ada tulis ke folder proyek.
    public function buatSpreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator('RimbaCamp')
            ->setTitle('Laporan Transaksi Penyewaan RimbaCamp')
            ->setSubject('Rekap Transaksi Penyewaan');

        $spreadsheet->getDefaultStyle()
            ->getFont()
            ->setName('Calibri')
            ->setSize(10);

        $sheetRekap = $spreadsheet->getActiveSheet();
        $sheetRekap->setTitle('Rekap Transaksi');
        $this->isiSheetRekap($sheetRekap);

        $sheetRincian = $spreadsheet->createSheet();
        $sheetRincian->setTitle('Rincian Item');
        $this->isiSheetRincianItem($sheetRincian);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    // Simpan isi workbook ke output stream PHP
    public function tulisKeOutput(): void
    {
        $writer = new Xlsx($this->buatSpreadsheet());
        $writer->save('php://output');
    }

    private function isiSheetRekap(Worksheet $sheet): void
    {
        $sheet->setShowGridlines(true);

        // Banner judul utama
        $sheet->mergeCells('A1:N1');
        $sheet->setCellValue('A1', 'RIMBACAMP OUTDOOR — LAPORAN TRANSAKSI PENYEWAAN');
        $sheet->getRowDimension(1)->setRowHeight(32);
        $sheet->getStyle('A1:N1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::WARNA_UTAMA]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
                'indent' => 1,
            ],
        ]);

        // Subjudul informasi filter & waktu cetak
        $sheet->mergeCells('A2:N2');
        $sheet->setCellValue('A2', $this->teksMetadataFilter());
        $sheet->getRowDimension(2)->setRowHeight(21);
        $sheet->getStyle('A2:N2')->applyFromArray([
            'font' => ['size' => 9.5, 'color' => ['rgb' => self::WARNA_UTAMA]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::WARNA_UTAMA_MUDA]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
                'indent' => 1,
            ],
            'borders' => [
                'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'A7F3D0']],
            ],
        ]);

        $sheet->getRowDimension(3)->setRowHeight(8);

        // Kartu Ringkasan KPI (Baris 4-5)
        $this->isiKartuRingkasan($sheet);
        $sheet->getRowDimension(6)->setRowHeight(10);

        // Header Tabel (Baris 7)
        $kolomHeader = [
            'A' => 'No',
            'B' => 'Kode Booking',
            'C' => 'Tipe',
            'D' => 'Pelanggan',
            'E' => 'No. HP',
            'F' => 'Daftar Perlengkapan',
            'G' => 'Tgl Sewa',
            'H' => 'Tgl Kembali',
            'I' => 'Durasi (Hr)',
            'J' => 'Metode & Skema',
            'K' => 'Total Sewa',
            'L' => 'Sudah Dibayar',
            'M' => 'Sisa Tagihan',
            'N' => 'Status Sewa',
        ];

        foreach ($kolomHeader as $kolom => $judul) {
            $sheet->setCellValue("{$kolom}7", $judul);
        }

        $sheet->getRowDimension(7)->setRowHeight(28);
        $sheet->getStyle('A7:N7')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::WARNA_SLATE_GELAP]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::WARNA_SLATE_GELAP]],
            ],
        ]);

        // Baris Data Transaksi
        $barisAwalData = 8;
        $baris = $barisAwalData;

        if ($this->daftarTransaksi->isEmpty()) {
            $sheet->mergeCells("A{$baris}:N{$baris}");
            $sheet->setCellValue("A{$baris}", 'Tidak ada data transaksi untuk filter yang dipilih.');
            $sheet->getRowDimension($baris)->setRowHeight(28);
            $sheet->getStyle("A{$baris}:N{$baris}")->applyFromArray([
                'font' => ['italic' => true, 'color' => ['rgb' => '64748B']],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::WARNA_GARIS]],
                ],
            ]);
            $baris++;
        } else {
            foreach ($this->daftarTransaksi as $index => $sewa) {
                $durasiHari = max(1, $sewa->tanggal_sewa->diffInDays($sewa->tanggal_kembali));
                $daftarAlatTeks = $sewa->detailPenyewaan
                    ->map(fn ($detail) => ($detail->alat->nama_alat ?? '-')." ({$detail->jumlah}x)")
                    ->implode("\n");
                $jumlahBarisAlat = max(1, $sewa->detailPenyewaan->count());

                $metode = $sewa->paymentMethod?->name ?? 'Transfer';
                $skema = ($sewa->tipe_pembayaran === 'dp' || $sewa->payment_type === 'dp') ? 'DP' : 'Lunas';
                $labelStatus = Penyewaan::LABEL_STATUS[$sewa->status_sewa] ?? $sewa->status_sewa;

                $sheet->setCellValue("A{$baris}", $index + 1);
                $sheet->setCellValueExplicit("B{$baris}", (string) $sewa->kode_booking, DataType::TYPE_STRING);
                $sheet->setCellValue("C{$baris}", $sewa->is_offline ? 'Walk-in' : 'Online');
                $sheet->setCellValue("D{$baris}", $sewa->pelanggan->nama_lengkap ?? '-');
                $sheet->setCellValueExplicit("E{$baris}", (string) ($sewa->pelanggan->no_hp ?? '-'), DataType::TYPE_STRING);
                $sheet->setCellValue("F{$baris}", $daftarAlatTeks ?: '-');
                $sheet->setCellValue("G{$baris}", ExcelDate::PHPToExcel($sewa->tanggal_sewa->startOfDay()));
                $sheet->setCellValue("H{$baris}", ExcelDate::PHPToExcel($sewa->tanggal_kembali->startOfDay()));
                $sheet->setCellValue("I{$baris}", $durasiHari);
                $sheet->setCellValue("J{$baris}", "{$metode} ({$skema})");
                $sheet->setCellValue("K{$baris}", (float) $sewa->total_harga);
                $sheet->setCellValue("L{$baris}", (float) $sewa->jumlah_dibayar);
                $sheet->setCellValue("M{$baris}", (float) $sewa->sisaTagihan());
                $sheet->setCellValue("N{$baris}", $labelStatus);

                $warnaBaris = $index % 2 === 1 ? self::WARNA_ZEBRA : 'FFFFFF';
                $sheet->getStyle("A{$baris}:N{$baris}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $warnaBaris]],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']],
                        'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::WARNA_GARIS]],
                        'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::WARNA_GARIS]],
                    ],
                ]);

                $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B{$baris}")->getFont()->setName('Consolas')->setSize(9.5);
                $sheet->getStyle("C{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("F{$baris}")->getAlignment()->setWrapText(true);
                $sheet->getStyle("G{$baris}:H{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("G{$baris}:H{$baris}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
                $sheet->getStyle("I{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("K{$baris}:M{$baris}")->getNumberFormat()->setFormatCode(self::FORMAT_RUPIAH);
                $sheet->getStyle("K{$baris}:M{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                if ($sewa->sisaTagihan() > 0 && ! in_array($sewa->status_sewa, ['ditolak', 'dibatalkan'], true)) {
                    $sheet->getStyle("M{$baris}")->getFont()->setBold(true)->setColor(['rgb' => 'B91C1C']);
                }

                $this->terapkanGayaStatus($sheet, "N{$baris}", $sewa->status_sewa);
                $sheet->getRowDimension($baris)->setRowHeight(max(22, $jumlahBarisAlat * 15 + 6));

                $baris++;
            }

            $barisAkhirData = $baris - 1;

            // Baris Grand Total
            $sheet->mergeCells("A{$baris}:J{$baris}");
            $sheet->setCellValue("A{$baris}", 'TOTAL KESELURUHAN');
            $sheet->setCellValue("K{$baris}", "=SUM(K{$barisAwalData}:K{$barisAkhirData})");
            $sheet->setCellValue("L{$baris}", "=SUM(L{$barisAwalData}:L{$barisAkhirData})");
            $sheet->setCellValue("M{$baris}", "=SUM(M{$barisAwalData}:M{$barisAkhirData})");
            $sheet->setCellValue("N{$baris}", $this->daftarTransaksi->count().' Transaksi');

            $sheet->getRowDimension($baris)->setRowHeight(25);
            $sheet->getStyle("A{$baris}:N{$baris}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10.5, 'color' => ['rgb' => self::WARNA_UTAMA]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::WARNA_UTAMA_MUDA]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::WARNA_UTAMA]],
                    'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => self::WARNA_UTAMA]],
                    'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::WARNA_GARIS]],
                    'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::WARNA_GARIS]],
                ],
            ]);
            $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("K{$baris}:M{$baris}")->getNumberFormat()->setFormatCode(self::FORMAT_RUPIAH);
            $sheet->getStyle("K{$baris}:M{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("N{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $sheet->setAutoFilter("A7:N{$barisAkhirData}");
        }

        // Lebar kolom proporsional
        $lebarKolom = [
            'A' => 6,
            'B' => 20,
            'C' => 10,
            'D' => 22,
            'E' => 16,
            'F' => 34,
            'G' => 13,
            'H' => 13,
            'I' => 11,
            'J' => 24,
            'K' => 16,
            'L' => 16,
            'M' => 16,
            'N' => 17,
        ];
        foreach ($lebarKolom as $kolom => $lebar) {
            $sheet->getColumnDimension($kolom)->setWidth($lebar);
        }

        $sheet->freezePane('A8');
        $this->aturSetupCetak($sheet);
    }

    private function isiKartuRingkasan(Worksheet $sheet): void
    {
        $totalTransaksi = $this->daftarTransaksi->count();
        $transaksiSelesai = $this->daftarTransaksi->where('status_sewa', 'selesai')->count();
        $totalNilaiSewa = (float) $this->daftarTransaksi
            ->whereNotIn('status_sewa', ['ditolak', 'dibatalkan'])
            ->sum('total_harga');
        $totalPemasukan = (float) $this->daftarTransaksi
            ->whereIn('status_sewa', ['siap_diambil', 'sedang_disewa', 'selesai'])
            ->sum('jumlah_dibayar');
        $totalSisaDp = (float) $this->daftarTransaksi
            ->whereNotIn('status_sewa', ['ditolak', 'dibatalkan'])
            ->sum(fn (Penyewaan $sewa) => $sewa->sisaTagihan());

        $kartu = [
            ['range' => 'A%d:C%d', 'label' => 'TOTAL TRANSAKSI', 'nilai' => $totalTransaksi, 'format' => '#,##0', 'warnaNilai' => '0F172A'],
            ['range' => 'D%d:E%d', 'label' => 'TRANSAKSI SELESAI', 'nilai' => $transaksiSelesai, 'format' => '#,##0', 'warnaNilai' => '0F172A'],
            ['range' => 'F%d:H%d', 'label' => 'TOTAL NILAI SEWA AKTIF', 'nilai' => $totalNilaiSewa, 'format' => self::FORMAT_RUPIAH, 'warnaNilai' => '0F172A'],
            ['range' => 'I%d:K%d', 'label' => 'PEMBAYARAN MASUK', 'nilai' => $totalPemasukan, 'format' => self::FORMAT_RUPIAH, 'warnaNilai' => self::WARNA_UTAMA],
            ['range' => 'L%d:N%d', 'label' => 'SISA TAGIHAN DP', 'nilai' => $totalSisaDp, 'format' => self::FORMAT_RUPIAH, 'warnaNilai' => $totalSisaDp > 0 ? 'B91C1C' : '0F172A'],
        ];

        $sheet->getRowDimension(4)->setRowHeight(17);
        $sheet->getRowDimension(5)->setRowHeight(24);

        foreach ($kartu as $item) {
            $rangeLabel = sprintf($item['range'], 4, 4);
            $rangeNilai = sprintf($item['range'], 5, 5);
            $kolomAwal = explode(':', $rangeLabel)[0];
            $kolomNilai = explode(':', $rangeNilai)[0];

            $sheet->mergeCells($rangeLabel);
            $sheet->mergeCells($rangeNilai);

            $sheet->setCellValue($kolomAwal, $item['label']);
            $sheet->setCellValue($kolomNilai, $item['nilai']);

            $sheet->getStyle($rangeLabel)->applyFromArray([
                'font' => ['bold' => true, 'size' => 8.5, 'color' => ['rgb' => '64748B']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::WARNA_ZEBRA]],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::WARNA_GARIS]],
                    'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::WARNA_GARIS]],
                    'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::WARNA_GARIS]],
                ],
            ]);

            $sheet->getStyle($rangeNilai)->applyFromArray([
                'font' => ['bold' => true, 'size' => 11.5, 'color' => ['rgb' => $item['warnaNilai']]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFFFF']],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::WARNA_GARIS]],
                    'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::WARNA_GARIS]],
                    'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::WARNA_GARIS]],
                ],
            ]);

            $sheet->getStyle($rangeNilai)->getNumberFormat()->setFormatCode($item['format']);
        }
    }

    private function isiSheetRincianItem(Worksheet $sheet): void
    {
        $sheet->setShowGridlines(true);

        $sheet->mergeCells('A1:K1');
        $sheet->setCellValue('A1', 'RIMBACAMP OUTDOOR — RINCIAN ITEM PER TRANSAKSI');
        $sheet->getRowDimension(1)->setRowHeight(30);
        $sheet->getStyle('A1:K1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12.5, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::WARNA_UTAMA]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
                'indent' => 1,
            ],
        ]);

        $sheet->mergeCells('A2:K2');
        $sheet->setCellValue('A2', $this->teksMetadataFilter());
        $sheet->getRowDimension(2)->setRowHeight(20);
        $sheet->getStyle('A2:K2')->applyFromArray([
            'font' => ['size' => 9.5, 'color' => ['rgb' => self::WARNA_UTAMA]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::WARNA_UTAMA_MUDA]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
                'indent' => 1,
            ],
        ]);

        $sheet->getRowDimension(3)->setRowHeight(8);

        $headers = [
            'A' => 'No',
            'B' => 'Kode Booking',
            'C' => 'Tgl Sewa',
            'D' => 'Pelanggan',
            'E' => 'Nama Alat Camping',
            'F' => 'Kategori',
            'G' => 'Qty',
            'H' => 'Tarif / Hari',
            'I' => 'Durasi (Hr)',
            'J' => 'Subtotal',
            'K' => 'Status Sewa',
        ];

        foreach ($headers as $kolom => $judul) {
            $sheet->setCellValue("{$kolom}4", $judul);
        }

        $sheet->getRowDimension(4)->setRowHeight(26);
        $sheet->getStyle('A4:K4')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::WARNA_SLATE_GELAP]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::WARNA_SLATE_GELAP]],
            ],
        ]);

        $barisAwal = 5;
        $baris = $barisAwal;
        $nomor = 1;

        foreach ($this->daftarTransaksi as $sewa) {
            $durasiHari = max(1, $sewa->tanggal_sewa->diffInDays($sewa->tanggal_kembali));
            $labelStatus = Penyewaan::LABEL_STATUS[$sewa->status_sewa] ?? $sewa->status_sewa;

            foreach ($sewa->detailPenyewaan as $detail) {
                $sheet->setCellValue("A{$baris}", $nomor);
                $sheet->setCellValueExplicit("B{$baris}", (string) $sewa->kode_booking, DataType::TYPE_STRING);
                $sheet->setCellValue("C{$baris}", ExcelDate::PHPToExcel($sewa->tanggal_sewa->startOfDay()));
                $sheet->setCellValue("D{$baris}", $sewa->pelanggan->nama_lengkap ?? '-');
                $sheet->setCellValue("E{$baris}", $detail->alat->nama_alat ?? '-');
                $sheet->setCellValue("F{$baris}", $detail->alat->kategori->nama_kategori ?? '-');
                $sheet->setCellValue("G{$baris}", (int) $detail->jumlah);
                $sheet->setCellValue("H{$baris}", (float) $detail->harga_satuan);
                $sheet->setCellValue("I{$baris}", $durasiHari);
                $sheet->setCellValue("J{$baris}", (float) $detail->subtotal);
                $sheet->setCellValue("K{$baris}", $labelStatus);

                $warnaBaris = ($nomor - 1) % 2 === 1 ? self::WARNA_ZEBRA : 'FFFFFF';
                $sheet->getStyle("A{$baris}:K{$baris}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $warnaBaris]],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']],
                    ],
                ]);

                $sheet->getStyle("A{$baris}:C{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B{$baris}")->getFont()->setName('Consolas')->setSize(9.5);
                $sheet->getStyle("C{$baris}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
                $sheet->getStyle("G{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("I{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("H{$baris}")->getNumberFormat()->setFormatCode(self::FORMAT_RUPIAH);
                $sheet->getStyle("J{$baris}")->getNumberFormat()->setFormatCode(self::FORMAT_RUPIAH);
                $sheet->getStyle("H{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("J{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $this->terapkanGayaStatus($sheet, "K{$baris}", $sewa->status_sewa);

                $sheet->getRowDimension($baris)->setRowHeight(21);
                $baris++;
                $nomor++;
            }
        }

        if ($baris > $barisAwal) {
            $barisAkhir = $baris - 1;
            $sheet->mergeCells("A{$baris}:F{$baris}");
            $sheet->setCellValue("A{$baris}", 'TOTAL ITEM & SUBTOTAL');
            $sheet->setCellValue("G{$baris}", "=SUM(G{$barisAwal}:G{$barisAkhir})");
            $sheet->setCellValue("J{$baris}", "=SUM(J{$barisAwal}:J{$barisAkhir})");

            $sheet->getRowDimension($baris)->setRowHeight(24);
            $sheet->getStyle("A{$baris}:K{$baris}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => self::WARNA_UTAMA]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::WARNA_UTAMA_MUDA]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::WARNA_UTAMA]],
                    'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => self::WARNA_UTAMA]],
                ],
            ]);
            $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("G{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("J{$baris}")->getNumberFormat()->setFormatCode(self::FORMAT_RUPIAH);
            $sheet->getStyle("J{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $sheet->setAutoFilter("A4:K{$barisAkhir}");
        }

        foreach ([
            'A' => 6,
            'B' => 20,
            'C' => 13,
            'D' => 22,
            'E' => 34,
            'F' => 24,
            'G' => 8,
            'H' => 15,
            'I' => 11,
            'J' => 16,
            'K' => 17,
        ] as $kolom => $lebar) {
            $sheet->getColumnDimension($kolom)->setWidth($lebar);
        }

        $sheet->freezePane('A5');
        $this->aturSetupCetak($sheet);
    }

    private function terapkanGayaStatus(Worksheet $sheet, string $koordinat, string $status): void
    {
        [$latar, $teks] = match ($status) {
            'selesai' => ['DCFCE7', '166534'],
            'sedang_disewa' => ['DBEAFE', '1E40AF'],
            'siap_diambil' => ['E0E7FF', '3730A3'],
            'menunggu_acc' => ['FEF3C7', '92400E'],
            'ditolak', 'dibatalkan' => ['FEE2E2', '991B1B'],
            default => ['F1F5F9', '334155'],
        };

        $sheet->getStyle($koordinat)->applyFromArray([
            'font' => ['bold' => true, 'size' => 9.5, 'color' => ['rgb' => $teks]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $latar]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
    }

    private function teksMetadataFilter(): string
    {
        $mulai = $this->filter['tanggal_mulai'] ?? null;
        $akhir = $this->filter['tanggal_akhir'] ?? null;
        $status = $this->filter['status_sewa'] ?? null;

        $periode = match (true) {
            $mulai && $akhir => "{$mulai} s/d {$akhir}",
            (bool) $mulai => "Mulai {$mulai}",
            (bool) $akhir => "Sampai {$akhir}",
            default => 'Semua Periode',
        };

        $labelStatus = $status ? (Penyewaan::LABEL_STATUS[$status] ?? $status) : 'Semua Status';
        $waktuEkspor = now()->locale('id')->translatedFormat('d M Y, H:i').' WIB';

        return "Periode: {$periode}   |   Status: {$labelStatus}   |   Diekspor: {$waktuEkspor}";
    }

    private function aturSetupCetak(Worksheet $sheet): void
    {
        $pageSetup = $sheet->getPageSetup();
        $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $pageSetup->setFitToWidth(1);
        $pageSetup->setFitToHeight(0);
    }
}
