@extends('layouts.dashboard')

@section('judul', 'Dashboard Admin')

@section('konten')
@php
    $daftarKpi = [
        ['Total Alat Camping', $statistik['total_alat'], 'tenda'],
        ['Kategori Alat', $statistik['total_kategori'], 'tag'],
        ['Penyewaan Aktif', $statistik['penyewaan_aktif'], 'jam'],
        ['Total Pembayaran Masuk', null, 'uang', $statistik['total_pendapatan']],
    ];
    $namaAdmin = strtok(trim(auth()->user()->nama_lengkap), ' ') ?: auth()->user()->nama_lengkap;
@endphp

{{-- Header sapaan & aksi responsif --}}
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h2 class="text-xl font-semibold tracking-tight text-stone-900 sm:text-2xl">
            Halo, {{ $namaAdmin }}
        </h2>
        <p class="mt-1 text-sm text-[#4F6758]">
            Ringkasan katalog perlengkapan, tren penyewaan, dan pembayaran masuk.
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2.5">
        <a href="{{ route('petugas.antrean') }}" class="tombol-garis w-full sm:w-auto">
            Antrean Verifikasi
        </a>
        <a href="{{ route('admin.alat.create') }}" class="tombol-utama w-full sm:w-auto">
            <x-ikon nama="tambah" kelas="h-4 w-4" />
            <span>Tambah Alat Katalog</span>
        </a>
    </div>
</div>

{{-- Kartu KPI Material You (2x2 di mobile, 4 kolom di desktop) --}}
<div class="mt-6 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
    @foreach ($daftarKpi as $kpi)
        <div class="min-w-0 transform-gpu rounded-2xl border border-emerald-950/[0.08] bg-white p-4 shadow-[0_2px_12px_rgb(15,40,25,0.03)] transition-[transform,border-color,box-shadow] duration-300 hover:-translate-y-0.5 hover:border-[#BFD6C7] hover:shadow-[0_10px_24px_-12px_rgba(20,83,45,0.12)] sm:p-5">
            <div class="flex items-start justify-between gap-2">
                <span class="text-[11px] font-medium leading-snug text-[#546C5D] sm:text-xs">{{ $kpi[0] }}</span>
                <span class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-900/[0.06] text-[#14532D] sm:inline-flex">
                    <x-ikon :nama="$kpi[2]" kelas="h-[18px] w-[18px]" />
                </span>
            </div>
            <p class="mt-2.5 break-words text-lg font-semibold tracking-tight text-[#102A1B] tabular-nums sm:mt-3 sm:text-2xl">
                @if (isset($kpi[3]))
                    @rupiah($kpi[3])
                @else
                    {{ $kpi[1] }}
                @endif
            </p>
        </div>
    @endforeach
</div>

{{-- Grafik Pendapatan dan Status Penyewaan --}}
<div class="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-12">
    <section class="kartu min-w-0 p-4 sm:p-6 lg:col-span-8">
        <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
                <h3 class="text-sm font-semibold text-[#102A1B]">Pendapatan &amp; Jumlah Penyewaan</h3>
                <p class="mt-0.5 text-xs text-[#546C5D]">Rekap 6 bulan terakhir</p>
            </div>
            <span class="shrink-0 rounded-full border border-emerald-950/[0.08] bg-[#F6F8F5] px-3 py-1 text-[11px] font-medium text-[#4F6758]">6 Bulan</span>
        </div>
        <div class="relative mt-5 h-[240px] w-full sm:h-[280px]">
            <canvas id="grafik-pendapatan"></canvas>
        </div>
    </section>

    <section class="kartu min-w-0 p-4 sm:p-6 lg:col-span-4">
        <div>
            <h3 class="text-sm font-semibold text-[#102A1B]">Distribusi Status Sewa</h3>
            <p class="mt-0.5 text-xs text-[#546C5D]">Proporsi status seluruh transaksi</p>
        </div>
        <div class="relative mt-4 h-[220px] w-full sm:h-[240px]">
            <canvas id="grafik-status"></canvas>
        </div>
        <div class="mt-4 space-y-2 border-t border-emerald-950/[0.06] pt-3.5">
            @foreach ($grafikKategori as $itemKategori)
                <div class="flex items-center justify-between text-xs">
                    <span class="text-[#546C5D]">{{ $itemKategori['label'] }}</span>
                    <span class="font-semibold text-[#102A1B] tabular-nums">{{ $itemKategori['total'] }} alat</span>
                </div>
            @endforeach
        </div>
    </section>
</div>

{{-- Tabel transaksi terbaru --}}
<div class="kartu-tabel mt-6">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-emerald-950/[0.06] px-4 py-4 sm:px-6">
        <div>
            <h3 class="text-sm font-semibold text-[#102A1B]">Transaksi Penyewaan Terbaru</h3>
            <p class="mt-0.5 text-xs text-[#546C5D]">Menampilkan hingga 5 pengajuan sewa terbaru.</p>
        </div>
        <a href="{{ route('admin.laporan.index') }}" class="inline-flex items-center gap-1.5 rounded-full bg-[#F2F6F1] px-3.5 py-1.5 text-xs font-medium text-[#183824] transition-colors duration-200 hover:bg-[#E2EFE6]">
            <span>Lihat Semua</span>
            <x-ikon nama="panah-kanan" kelas="h-3.5 w-3.5" />
        </a>
    </div>

    <div class="w-full overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-emerald-950/[0.06] bg-[#F7FAF7] text-[11px] font-semibold uppercase tracking-wider text-[#556B5D]">
                <tr>
                    <th class="px-4 py-3 sm:px-6">Kode Booking</th>
                    <th class="px-4 py-3 sm:px-6">Pelanggan</th>
                    <th class="px-4 py-3 sm:px-6">Perlengkapan</th>
                    <th class="px-4 py-3 sm:px-6">Jadwal Sewa</th>
                    <th class="px-4 py-3 sm:px-6">Dibayar</th>
                    <th class="px-4 py-3 sm:px-6">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-emerald-950/[0.06]">
                @forelse ($transaksiTerbaru as $sewa)
                    <tr class="transition-colors duration-150 hover:bg-[#F7FAF7]">
                        <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-medium text-[#102A1B] sm:px-6">
                            <a href="{{ route('petugas.verifikasi.detail', $sewa) }}" class="hover:text-[#14532D] hover:underline">
                                {{ $sewa->kode_booking }}
                            </a>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5 text-stone-800 sm:px-6">{{ $sewa->pelanggan->nama_lengkap ?? '-' }}</td>
                        <td class="px-4 py-3.5 text-stone-600 sm:px-6">
                            @foreach ($sewa->detailPenyewaan as $detail)
                                <span class="block max-w-[220px] truncate">{{ $detail->alat->nama_alat ?? '-' }} ({{ $detail->jumlah }}x)</span>
                            @endforeach
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5 text-xs text-stone-600 tabular-nums sm:px-6">
                            {{ $sewa->tanggal_sewa->locale('id')->translatedFormat('d M') }} s/d {{ $sewa->tanggal_kembali->locale('id')->translatedFormat('d M Y') }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5 font-medium text-[#102A1B] tabular-nums sm:px-6">@rupiah($sewa->jumlah_dibayar)</td>
                        <td class="whitespace-nowrap px-4 py-3.5 sm:px-6"><x-lencana-status :status="$sewa->status_sewa" /></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-sm text-[#546C5D]">
                            Belum ada transaksi penyewaan yang tercatat.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('skrip')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
    (function () {
        if (typeof window.Chart === 'undefined') return;

        const dataBulanan = @json($grafikBulanan);
        const dataStatus = @json($grafikStatus);
        const gridColor = 'rgba(15, 40, 25, 0.06)';
        const tickColor = '#546C5D';

        const canvasPendapatan = document.getElementById('grafik-pendapatan');
        if (canvasPendapatan) {
            new Chart(canvasPendapatan, {
                type: 'bar',
                data: {
                    labels: dataBulanan.map((item) => item.label),
                    datasets: [
                        {
                            label: 'Pendapatan (Rp)',
                            data: dataBulanan.map((item) => item.pendapatan),
                            backgroundColor: '#14532D',
                            hoverBackgroundColor: '#166534',
                            borderRadius: 8,
                            borderSkipped: false,
                            maxBarThickness: 36,
                            yAxisID: 'y',
                        },
                        {
                            label: 'Jumlah Transaksi',
                            data: dataBulanan.map((item) => item.transaksi),
                            type: 'line',
                            borderColor: '#0D9488',
                            backgroundColor: 'rgba(13, 148, 136, 0.12)',
                            pointBackgroundColor: '#FFFFFF',
                            pointBorderColor: '#0D9488',
                            pointBorderWidth: 2,
                            pointRadius: 4,
                            pointHoverRadius: 6,
                            borderWidth: 2.5,
                            tension: 0.35,
                            yAxisID: 'y1',
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    layout: { padding: { top: 8 } },
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                usePointStyle: true,
                                pointStyle: 'circle',
                                boxWidth: 8,
                                padding: 16,
                                color: tickColor,
                                font: { size: 11, weight: '500' },
                            },
                        },
                        tooltip: {
                            backgroundColor: 'rgba(16, 42, 27, 0.92)',
                            padding: 10,
                            cornerRadius: 10,
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { color: tickColor, font: { size: 11 } },
                        },
                        y: {
                            beginAtZero: true,
                            grace: '15%',
                            border: { display: false },
                            grid: { color: gridColor },
                            ticks: {
                                color: tickColor,
                                font: { size: 11 },
                                callback: (val) => 'Rp ' + Number(val).toLocaleString('id-ID'),
                            },
                        },
                        y1: {
                            beginAtZero: true,
                            grace: '15%',
                            position: 'right',
                            border: { display: false },
                            grid: { drawOnChartArea: false },
                            ticks: {
                                stepSize: 1,
                                color: tickColor,
                                font: { size: 11 },
                            },
                        },
                    },
                },
            });
        }

        const canvasStatus = document.getElementById('grafik-status');
        if (canvasStatus) {
            const totalStatus = dataStatus.reduce((acc, item) => acc + item.total, 0);
            new Chart(canvasStatus, {
                type: 'doughnut',
                data: {
                    labels: totalStatus ? dataStatus.map((item) => item.label) : ['Belum ada transaksi'],
                    datasets: [
                        {
                            data: totalStatus ? dataStatus.map((item) => item.total) : [1],
                            backgroundColor: totalStatus
                                ? ['#D97706', '#0F766E', '#14532D', '#10B981', '#E11D48']
                                : ['#E5ECE7'],
                            borderColor: '#FFFFFF',
                            borderWidth: 2,
                            hoverOffset: 6,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '68%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                usePointStyle: true,
                                pointStyle: 'circle',
                                boxWidth: 8,
                                padding: 12,
                                color: tickColor,
                                font: { size: 11, weight: '500' },
                            },
                        },
                        tooltip: {
                            backgroundColor: 'rgba(16, 42, 27, 0.92)',
                            padding: 10,
                            cornerRadius: 10,
                        },
                    },
                },
            });
        }
    })();
</script>
@endpush
