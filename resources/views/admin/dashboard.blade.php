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
@endphp

<div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <p class="text-sm text-zinc-600">Ringkasan data katalog, grafik penyewaan, dan pendapatan masuk.</p>
    <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
        <a href="{{ route('petugas.antrean') }}" class="tombol-garis w-full sm:w-auto">
            Antrean Verifikasi
        </a>
        <a href="{{ route('admin.alat.create') }}" class="tombol-utama w-full sm:w-auto">
            <x-ikon nama="tambah" kelas="h-4 w-4" />
            Tambah Alat Katalog
        </a>
    </div>
</div>

{{-- Kartu KPI --}}
<div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ($daftarKpi as $kpi)
        <div class="min-w-0 rounded-xl border border-[#E4E4E7] bg-white p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="truncate text-xs font-medium text-zinc-500">{{ $kpi[0] }}</span>
                <x-ikon :nama="$kpi[2]" kelas="h-4 w-4 shrink-0 text-zinc-400" />
            </div>
            <p class="mt-3 break-words text-xl font-semibold tracking-tight text-zinc-900 tabular-nums sm:text-2xl">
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
<div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
    <section class="min-w-0 rounded-xl border border-zinc-200 bg-white p-4 sm:p-6 lg:col-span-8">
        <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
                <h2 class="text-sm font-semibold text-zinc-900">Pendapatan &amp; Jumlah Penyewaan</h2>
                <p class="mt-0.5 text-xs text-zinc-500">Rekap 6 bulan terakhir</p>
            </div>
            <span class="shrink-0 rounded-md border border-zinc-200 bg-zinc-50 px-2.5 py-1 text-[11px] font-medium text-zinc-600">6 Bulan</span>
        </div>
        <div class="relative mt-5 h-64 w-full overflow-hidden">
            <canvas id="grafik-pendapatan"></canvas>
        </div>
    </section>

    <section class="min-w-0 rounded-xl border border-zinc-200 bg-white p-4 sm:p-6 lg:col-span-4">
        <div>
            <h2 class="text-sm font-semibold text-zinc-900">Distribusi Status Sewa</h2>
            <p class="mt-0.5 text-xs text-zinc-500">Proporsi status seluruh transaksi</p>
        </div>
        <div class="relative mt-4 flex h-44 w-full items-center justify-center overflow-hidden">
            <canvas id="grafik-status"></canvas>
        </div>
        <div class="mt-4 space-y-2 border-t border-zinc-100 pt-3">
            @foreach ($grafikKategori as $itemKategori)
                <div class="flex items-center justify-between text-xs">
                    <span class="text-zinc-600">{{ $itemKategori['label'] }}</span>
                    <span class="font-semibold text-zinc-900 tabular-nums">{{ $itemKategori['total'] }} alat</span>
                </div>
            @endforeach
        </div>
    </section>
</div>

{{-- Tabel transaksi terbaru --}}
<div class="mt-6 overflow-hidden rounded-xl border border-zinc-200 bg-white">
    <div class="flex items-center justify-between border-b border-zinc-200 px-6 py-4">
        <div>
            <h2 class="text-sm font-semibold text-zinc-900">Transaksi Penyewaan Terbaru</h2>
            <p class="mt-0.5 text-xs text-zinc-500">Menampilkan hingga 5 pengajuan sewa terbaru.</p>
        </div>
        <a href="{{ route('admin.laporan.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-zinc-600 transition hover:text-zinc-900">
            Lihat Semua
            <x-ikon nama="panah-kanan" kelas="h-3.5 w-3.5" />
        </a>
    </div>

    <div class="w-full overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-200 bg-zinc-50 text-[11px] font-medium uppercase tracking-wider text-zinc-500">
                <tr>
                    <th class="px-6 py-3">Kode Booking</th>
                    <th class="px-6 py-3">Pelanggan</th>
                    <th class="px-6 py-3">Perlengkapan</th>
                    <th class="px-6 py-3">Jadwal Sewa</th>
                    <th class="px-6 py-3">Dibayar</th>
                    <th class="px-6 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($transaksiTerbaru as $sewa)
                    <tr class="transition hover:bg-zinc-50/70">
                        <td class="whitespace-nowrap px-6 py-3.5 font-mono text-xs font-medium text-zinc-900">
                            <a href="{{ route('petugas.verifikasi.detail', $sewa) }}" class="hover:text-[#14532D] hover:underline">
                                {{ $sewa->kode_booking }}
                            </a>
                        </td>
                        <td class="whitespace-nowrap px-6 py-3.5 text-zinc-800">{{ $sewa->pelanggan->nama_lengkap ?? '-' }}</td>
                        <td class="px-6 py-3.5 text-zinc-600">
                            @foreach ($sewa->detailPenyewaan as $detail)
                                <span class="block max-w-[220px] truncate">{{ $detail->alat->nama_alat ?? '-' }} ({{ $detail->jumlah }}x)</span>
                            @endforeach
                        </td>
                        <td class="whitespace-nowrap px-6 py-3.5 text-xs text-zinc-600 tabular-nums">
                            {{ $sewa->tanggal_sewa->locale('id')->translatedFormat('d M') }} s/d {{ $sewa->tanggal_kembali->locale('id')->translatedFormat('d M Y') }}
                        </td>
                        <td class="whitespace-nowrap px-6 py-3.5 font-medium text-zinc-900 tabular-nums">@rupiah($sewa->jumlah_dibayar)</td>
                        <td class="whitespace-nowrap px-6 py-3.5"><x-lencana-status :status="$sewa->status_sewa" /></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-sm text-zinc-500">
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
    const dataBulanan = @json($grafikBulanan);
    const dataStatus = @json($grafikStatus);

    new Chart(document.getElementById('grafik-pendapatan'), {
        type: 'bar',
        data: {
            labels: dataBulanan.map(item => item.label),
            datasets: [
                {
                    label: 'Pendapatan (Rp)',
                    data: dataBulanan.map(item => item.pendapatan),
                    backgroundColor: '#14532D',
                    borderRadius: 6,
                    yAxisID: 'y',
                },
                {
                    label: 'Jumlah Transaksi',
                    data: dataBulanan.map(item => item.transaksi),
                    type: 'line',
                    borderColor: '#18181B',
                    backgroundColor: '#18181B',
                    tension: 0.3,
                    yAxisID: 'y1',
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        font: { size: 11 },
                        callback: (val) => 'Rp ' + Number(val).toLocaleString('id-ID')
                    }
                },
                y1: {
                    beginAtZero: true,
                    position: 'right',
                    grid: { drawOnChartArea: false },
                    ticks: { stepSize: 1, font: { size: 11 } }
                }
            }
        }
    });

    const totalStatus = dataStatus.reduce((acc, item) => acc + item.total, 0);
    new Chart(document.getElementById('grafik-status'), {
        type: 'doughnut',
        data: {
            labels: totalStatus ? dataStatus.map(item => item.label) : ['Belum ada transaksi'],
            datasets: [{
                data: totalStatus ? dataStatus.map(item => item.total) : [1],
                backgroundColor: totalStatus ? ['#D97706', '#14532D', '#18181B', '#059669', '#DC2626'] : ['#E4E4E7'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '66%',
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } }
        }
    });
</script>
@endpush
