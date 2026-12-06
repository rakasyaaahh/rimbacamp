@extends('layouts.dashboard')

@section('judul', 'Laporan Transaksi')

@section('konten')
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h2 class="text-xl font-semibold tracking-tight text-stone-900 sm:text-2xl">Laporan Transaksi</h2>
        <p class="mt-1 text-sm text-[#4F6758]">Rekap seluruh transaksi penyewaan online maupun walk-in dan status pembayaran pelanggan.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('petugas.offline.create') }}" class="tombol-utama w-full sm:w-auto">
            <x-ikon nama="tambah" kelas="h-4 w-4" />
            <span>Input Pesanan Offline</span>
        </a>
        <a href="{{ route('admin.laporan.export', request()->only(['tanggal_mulai', 'tanggal_akhir', 'status_sewa'])) }}" class="tombol-garis w-full sm:w-auto">
            <x-ikon nama="unduh" kelas="h-4 w-4 text-[#14532D]" />
            <span>Export Excel (.xlsx)</span>
        </a>
        <a href="{{ route('admin.laporan.pdf', request()->query()) }}" target="_blank" rel="noopener" class="tombol-garis w-full sm:w-auto">
            <x-ikon nama="laporan" kelas="h-4 w-4 text-[#14532D]" />
            <span>Cetak Laporan (PDF)</span>
        </a>
    </div>
</div>

{{-- Filter Laporan --}}
<form action="{{ route('admin.laporan.index') }}" method="GET" class="kartu mt-5 grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
    <div>
        <label class="label-input">Dari Tanggal</label>
        <input type="date" name="tanggal_mulai" value="{{ $tanggalMulai }}" class="kolom-input">
    </div>
    <div>
        <label class="label-input">Sampai Tanggal</label>
        <input type="date" name="tanggal_akhir" value="{{ $tanggalAkhir }}" class="kolom-input">
    </div>
    <div>
        <label class="label-input">Status Sewa</label>
        <select name="status_sewa" class="kolom-input">
            <option value="">Semua Status</option>
            @foreach (['menunggu_acc' => 'Menunggu ACC', 'siap_diambil' => 'Siap Diambil', 'sedang_disewa' => 'Sedang Disewa', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan'] as $kode => $label)
                <option value="{{ $kode }}" @selected($statusSewa === $kode)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="flex items-end gap-2">
        <button type="submit" class="tombol-utama flex-1">Filter</button>
        <a href="{{ route('admin.laporan.index') }}" class="tombol-garis">Reset</a>
    </div>
</form>

<div class="mt-6 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-3">
    <div class="min-w-0 transform-gpu rounded-2xl border border-emerald-950/[0.08] bg-white p-4 shadow-[0_2px_12px_rgb(15,40,25,0.03)] transition-[transform,border-color,box-shadow] duration-300 hover:-translate-y-0.5 hover:border-[#BFD6C7] hover:shadow-[0_10px_24px_-12px_rgba(20,83,45,0.12)] sm:p-5">
        <div class="flex items-start justify-between gap-2">
            <span class="text-[11px] font-medium leading-snug text-[#546C5D] sm:text-xs">Total Transaksi</span>
            <span class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-900/[0.06] text-[#14532D] sm:inline-flex">
                <x-ikon nama="laporan" kelas="h-[18px] w-[18px]" />
            </span>
        </div>
        <p class="mt-2.5 text-xl font-semibold tracking-tight text-[#102A1B] tabular-nums sm:mt-3 sm:text-2xl">{{ $totalTransaksi }}</p>
    </div>
    <div class="min-w-0 transform-gpu rounded-2xl border border-emerald-950/[0.08] bg-white p-4 shadow-[0_2px_12px_rgb(15,40,25,0.03)] transition-[transform,border-color,box-shadow] duration-300 hover:-translate-y-0.5 hover:border-[#BFD6C7] hover:shadow-[0_10px_24px_-12px_rgba(20,83,45,0.12)] sm:p-5">
        <div class="flex items-start justify-between gap-2">
            <span class="text-[11px] font-medium leading-snug text-[#546C5D] sm:text-xs">Transaksi Selesai</span>
            <span class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-900/[0.06] text-[#14532D] sm:inline-flex">
                <x-ikon nama="cek-lingkaran" kelas="h-[18px] w-[18px]" />
            </span>
        </div>
        <p class="mt-2.5 text-xl font-semibold tracking-tight text-[#102A1B] tabular-nums sm:mt-3 sm:text-2xl">{{ $transaksiSelesai }}</p>
    </div>
    <div class="col-span-2 min-w-0 transform-gpu rounded-2xl border border-emerald-950/[0.08] bg-white p-4 shadow-[0_2px_12px_rgb(15,40,25,0.03)] transition-[transform,border-color,box-shadow] duration-300 hover:-translate-y-0.5 hover:border-[#BFD6C7] hover:shadow-[0_10px_24px_-12px_rgba(20,83,45,0.12)] sm:p-5 lg:col-span-1">
        <div class="flex items-start justify-between gap-2">
            <span class="text-[11px] font-medium leading-snug text-[#546C5D] sm:text-xs">Total Pembayaran Masuk</span>
            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-900/[0.06] text-[#14532D]">
                <x-ikon nama="uang" kelas="h-[18px] w-[18px]" />
            </span>
        </div>
        <p class="mt-2.5 break-words text-xl font-semibold tracking-tight text-[#102A1B] tabular-nums sm:mt-3 sm:text-2xl">@rupiah($totalPemasukan)</p>
    </div>
</div>

<div class="kartu-tabel mt-6">
    <div class="w-full overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-emerald-950/[0.06] bg-[#F7FAF7] text-[11px] font-semibold uppercase tracking-wider text-[#556B5D]">
                <tr>
                    <th class="px-6 py-3">Kode Booking</th>
                    <th class="px-6 py-3">Pelanggan</th>
                    <th class="px-6 py-3">Alat</th>
                    <th class="px-6 py-3">Jadwal</th>
                    <th class="px-6 py-3">Pembayaran</th>
                    <th class="px-6 py-3">Status</th>
                    <th class="px-6 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-emerald-950/[0.06]">
                @forelse ($daftarTransaksi as $sewa)
                    @php
                        $dpBelumLunas = $sewa->adalahDpBelumLunas();
                    @endphp
                    <tr class="transition-colors duration-150 hover:bg-[#F7FAF7]">
                        <td class="whitespace-nowrap px-6 py-4 font-mono text-xs font-medium text-[#102A1B]">
                            {{ $sewa->kode_booking }}
                            @if ($sewa->is_offline)
                                <span class="ml-1 rounded-full bg-[#E8F1EB] px-2 py-0.5 font-sans text-[10px] font-semibold text-[#133A22]">Walk-in</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-zinc-800">{{ $sewa->pelanggan->nama_lengkap ?? '-' }}</td>
                        <td class="px-6 py-4 text-zinc-600">
                            @foreach ($sewa->detailPenyewaan as $detail)
                                <span class="block max-w-[200px] truncate">{{ $detail->alat->nama_alat ?? '-' }} ({{ $detail->jumlah }}x)</span>
                            @endforeach
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-xs text-zinc-600 tabular-nums">
                            {{ $sewa->tanggal_sewa->locale('id')->translatedFormat('d M') }} s/d {{ $sewa->tanggal_kembali->locale('id')->translatedFormat('d M Y') }}
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 tabular-nums">
                            <p class="font-medium text-zinc-900">@rupiah($sewa->jumlah_dibayar)</p>
                            @if ($dpBelumLunas)
                                <p class="text-[11px] font-medium text-amber-700">DP Dibayar (Sisa: @rupiah($sewa->sisaTagihan()))</p>
                            @else
                                <p class="text-xs text-zinc-500">{{ strtoupper($sewa->tipe_pembayaran) }} &middot; Total @rupiah($sewa->total_harga)</p>
                            @endif
                            @if ($sewa->denda->isNotEmpty())
                                @php
                                    $telatRow = (float) $sewa->denda->where('jenis_denda', 'keterlambatan')->sum('nominal_denda');
                                    $rusakRow = (float) $sewa->denda->where('jenis_denda', 'kerusakan')->sum('nominal_denda');
                                @endphp
                                <div class="mt-1 flex flex-wrap gap-1">
                                    @if ($telatRow > 0)
                                        <span class="inline-flex items-center rounded-full bg-[#FEF3DC] px-2 py-0.5 text-[10px] font-semibold text-[#854D0E]">Telat: @rupiah($telatRow)</span>
                                    @endif
                                    @if ($rusakRow > 0)
                                        <span class="inline-flex items-center rounded-full bg-[#FFE4E6] px-2 py-0.5 text-[10px] font-semibold text-[#9F1239]">Rusak: @rupiah($rusakRow)</span>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <form action="{{ route('admin.laporan.status', $sewa) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <select name="status_sewa" onchange="this.form.submit()" class="rounded-xl border border-[#D2E0D6] bg-[#F6F8F5] px-3 py-1.5 text-xs font-medium text-[#102A1B] focus:border-[#14532D] focus:bg-white focus:outline-none">
                                    @foreach (['menunggu_acc' => 'Menunggu ACC', 'siap_diambil' => 'Siap Diambil', 'sedang_disewa' => 'Sedang Disewa', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan'] as $kode => $label)
                                        <option value="{{ $kode }}" @selected($sewa->status_sewa === $kode) @disabled($kode === 'selesai' && $dpBelumLunas)>
                                            {{ ($kode === 'selesai' && $dpBelumLunas) ? 'Selesai (Lunasi DP dahulu)' : $label }}
                                        </option>
                                    @endforeach
                                </select>
                            </form>
                            @if ($sewa->status_sewa === 'sedang_disewa' && $dpBelumLunas)
                                <p class="mt-1 text-[11px] font-medium text-amber-700">Lunasi DP terlebih dahulu</p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-right">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('petugas.verifikasi.detail', $sewa) }}" @class([
                                    'px-3 py-1.5 text-xs',
                                    'tombol-utama' => $dpBelumLunas,
                                    'tombol-garis' => ! $dpBelumLunas,
                                ])>
                                    {{ $dpBelumLunas ? 'Input Pelunasan DP' : 'Lihat' }}
                                </a>
                                <form action="{{ route('admin.laporan.destroy', $sewa) }}" method="POST" onsubmit="return confirm('Hapus transaksi ini secara permanen?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="tombol-bahaya px-3 py-1.5 text-xs">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-14 text-center text-sm text-zinc-500">Belum ada transaksi penyewaan yang tercatat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($daftarTransaksi->hasPages())
        <div class="border-t border-emerald-950/[0.06] px-6 py-4">
            {{ $daftarTransaksi->links() }}
        </div>
    @endif
</div>
@endsection
