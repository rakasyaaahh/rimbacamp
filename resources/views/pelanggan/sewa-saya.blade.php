@extends('layouts.dashboard')

@section('judul', 'Sewa Saya')

@section('konten')
@php
    $ringkasan = [
        ['Total Pesanan', $ringkasanSewa['total'] ?? $daftarPenyewaan->count(), 'daftar'],
        ['Sedang Berjalan', $ringkasanSewa['berjalan'] ?? 0, 'jam'],
        ['Selesai', $ringkasanSewa['selesai'] ?? 0, 'cek-lingkaran'],
    ];
    $namaDepan = strtok(trim(auth()->user()->nama_lengkap), ' ') ?: auth()->user()->nama_lengkap;
@endphp

{{-- Header sapaan hangat + CTA Filled Pill Material 3 --}}
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h2 class="text-2xl font-semibold tracking-tight text-stone-900 sm:text-[26px]">
            Halo, {{ $namaDepan }}
        </h2>
        <p class="mt-1 text-sm text-[#4F6758]">
            Pantau status pesanan, jadwal sewa, dan jaminan KTP Anda di sini.
        </p>
    </div>
    <a
        href="{{ route('beranda') }}"
        class="tombol-utama w-full px-6 py-3 font-semibold sm:w-auto"
    >
        <x-ikon nama="katalog" kelas="h-4 w-4" />
        <span>Sewa Alat Baru</span>
    </a>
</div>

{{-- Kartu statistik Material You (rounded-2xl + wadah ikon rounded-xl) --}}
<div class="mt-6 grid grid-cols-3 gap-2.5 sm:mt-7 sm:gap-5">
    @foreach ($ringkasan as [$labelRingkas, $nilaiRingkas, $ikonRingkas])
        <div class="kartu-hover-m3 transform-gpu rounded-2xl border border-emerald-950/[0.08] bg-white p-4 shadow-[0_2px_12px_rgb(15,40,25,0.03)] hover:-translate-y-0.5 hover:border-[#BFD6C7] hover:shadow-[0_10px_24px_-12px_rgba(20,83,45,0.12)] sm:p-5">
            <div class="flex items-start justify-between gap-2">
                <span class="text-[11px] font-medium leading-snug text-[#546C5D] sm:text-xs">{{ $labelRingkas }}</span>
                <span class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-900/[0.06] text-[#14532D] sm:inline-flex">
                    <x-ikon :nama="$ikonRingkas" kelas="h-[18px] w-[18px]" />
                </span>
            </div>
            <p class="mt-2.5 text-2xl font-semibold tracking-tight text-[#102A1B] tabular-nums sm:mt-3 sm:text-3xl">{{ $nilaiRingkas }}</p>
        </div>
    @endforeach
</div>

{{-- Daftar penyewaan / Empty State --}}
<div class="mt-6 space-y-4 sm:mt-7 sm:space-y-5">
    @forelse ($daftarPenyewaan as $sewa)
        @php
            $sisaBayar = $sewa->sisaTagihan();
            $dpBelumLunas = $sewa->adalahDpBelumLunas();
        @endphp
        <article class="kartu-hover-m3 transform-gpu overflow-hidden rounded-2xl border border-emerald-950/[0.08] bg-white shadow-[0_2px_12px_rgb(15,40,25,0.03)] hover:-translate-y-0.5 hover:border-[#BFD6C7] hover:shadow-[0_12px_26px_-12px_rgba(20,83,45,0.13)]">
            <div class="flex flex-col gap-2.5 border-b border-emerald-950/[0.06] bg-[#F7FAF7] px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div class="flex items-center justify-between gap-3 sm:justify-start">
                    <span class="rounded-full bg-white px-3 py-1 font-mono text-xs font-semibold text-[#102A1B] ring-1 ring-emerald-950/[0.08]">
                        {{ $sewa->kode_booking }}
                    </span>
                    <span class="text-xs text-[#61786A]">{{ $sewa->created_at->locale('id')->diffForHumans() }}</span>
                </div>
                <div class="flex flex-wrap gap-1.5 sm:gap-2">
                    <x-lencana-status :status="$sewa->status_sewa" />
                    <x-lencana-status :status="$sewa->status_jaminan_ktp" />
                </div>
            </div>

            <div class="grid gap-5 p-5 sm:p-6 lg:grid-cols-12 lg:items-center lg:gap-6">
                <div class="min-w-0 space-y-3.5 lg:col-span-5 sm:space-y-4">
                    @foreach ($sewa->detailPenyewaan as $detail)
                        <div class="flex items-center gap-3.5">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-900/[0.06] text-[#14532D]">
                                <x-ikon nama="tenda" kelas="h-[18px] w-[18px]" />
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-[#102A1B]">{{ $detail->alat->nama_alat ?? 'Alat dihapus' }}</p>
                                <p class="text-xs text-[#546C5D] tabular-nums">
                                    {{ $detail->alat->kategori->nama_kategori ?? 'Perlengkapan' }} &middot; {{ $detail->jumlah }} unit &middot; @rupiah($detail->harga_satuan)/hari
                                </p>
                            </div>
                        </div>
                    @endforeach
                    <div class="inline-flex items-center gap-2 rounded-full bg-[#F6F8F5] px-3 py-1.5 text-xs font-medium text-[#3E5848] ring-1 ring-emerald-950/[0.05] tabular-nums">
                        <x-ikon nama="kalender" kelas="h-3.5 w-3.5 text-[#14532D]" />
                        <span>{{ $sewa->tanggal_sewa->locale('id')->translatedFormat('d M') }} &ndash; {{ $sewa->tanggal_kembali->locale('id')->translatedFormat('d M Y') }}</span>
                    </div>
                </div>

                <div class="lg:col-span-4">
                    <x-alur-sewa :status="$sewa->status_sewa" />
                </div>

                <div class="rounded-xl border border-emerald-950/[0.06] bg-[#F6F8F5] p-4 lg:col-span-3">
                    <p class="text-xs text-[#546C5D]">
                        Total ({{ $sewa->tipe_pembayaran === 'dp' ? 'DP' : 'Lunas' }})
                        @if ($sewa->paymentMethod)
                            &middot; {{ $sewa->paymentMethod->name }}
                        @endif
                    </p>
                    <p class="mt-1 text-lg font-semibold tracking-tight text-[#102A1B] tabular-nums">@rupiah($sewa->total_harga)</p>
                    <p class="mt-1 text-xs text-[#546C5D]">
                        Dibayar <span class="font-semibold text-[#14532D] tabular-nums">@rupiah($sewa->jumlah_dibayar)</span>
                    </p>
                    @if ($dpBelumLunas)
                        <p class="mt-1.5 inline-flex items-center rounded-full bg-[#FEF3DC] px-2.5 py-0.5 text-[11px] font-semibold text-[#854D0E] tabular-nums">
                            Sisa DP: @rupiah($sisaBayar)
                        </p>
                    @elseif ($sewa->settled_at)
                        <p class="mt-1.5 text-xs font-medium text-[#14532D]">Pelunasan tercatat ({{ $sewa->settlement_method }})</p>
                    @endif

                    @php
                        $dendaTelatPelanggan = $sewa->denda->where('jenis_denda', 'keterlambatan');
                        $dendaRusakPelanggan = $sewa->denda->where('jenis_denda', 'kerusakan');
                    @endphp
                    @if ($dendaTelatPelanggan->isNotEmpty() || $dendaRusakPelanggan->isNotEmpty())
                        <div class="mt-2.5 space-y-1 border-t border-emerald-950/[0.06] pt-2 text-[11px]">
                            @if ($dendaTelatPelanggan->isNotEmpty())
                                <div class="flex items-center justify-between text-[#854D0E]">
                                    <span>Denda Keterlambatan{{ ($sewa->hari_terlambat ?? 0) > 0 ? " ({$sewa->hari_terlambat} hari)" : '' }}</span>
                                    <span class="font-semibold tabular-nums">@rupiah($dendaTelatPelanggan->sum('nominal_denda'))</span>
                                </div>
                            @endif
                            @if ($dendaRusakPelanggan->isNotEmpty())
                                <div class="flex items-center justify-between text-[#9F1239]">
                                    <span>Denda Kerusakan</span>
                                    <span class="font-semibold tabular-nums">@rupiah($dendaRusakPelanggan->sum('nominal_denda'))</span>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            @if ($sewa->status_sewa === 'ditolak' && $sewa->catatan_penolakan)
                <div class="flex items-start gap-3 border-t border-[#B3261E]/10 bg-[#FDEEEC] px-5 py-3.5 text-sm text-[#8C1D18] sm:px-6">
                    <x-ikon nama="peringatan" kelas="mt-0.5 h-4 w-4 shrink-0 text-[#B3261E]" />
                    <div>
                        <p class="font-semibold">Alasan penolakan</p>
                        <p class="mt-0.5 text-[#9B221C]">{{ $sewa->catatan_penolakan }}</p>
                    </div>
                </div>
            @elseif ($sewa->status_sewa === 'siap_diambil')
                <div class="flex items-start gap-3 border-t border-[#14532D]/10 bg-[#EAF5EE] px-5 py-3.5 text-sm text-[#14532D] sm:px-6">
                    <x-ikon nama="toko" kelas="mt-0.5 h-4 w-4 shrink-0" />
                    <p>Pesanan disetujui. Datang ke toko membawa <strong class="font-semibold">KTP fisik asli</strong> untuk serah terima alat.</p>
                </div>
            @endif
        </article>
    @empty
        {{-- Empty State Material You (rounded-2xl proporsional + kontur topografi halus) --}}
        <div class="relative overflow-hidden rounded-2xl border border-emerald-950/[0.08] bg-white px-6 py-16 text-center shadow-[0_2px_12px_rgb(15,40,25,0.03)] sm:py-20">
            <svg
                aria-hidden="true"
                class="pointer-events-none absolute inset-0 h-full w-full text-[#14532D] opacity-[0.035]"
                xmlns="http://www.w3.org/2000/svg"
            >
                <defs>
                    <pattern id="sewa-empty-topo" width="420" height="420" patternUnits="userSpaceOnUse">
                        <g fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round">
                            <path d="M-40 90 C 30 35, 115 20, 175 68 C 235 116, 295 100, 365 55 C 405 30, 440 45, 460 90" />
                            <path d="M-40 140 C 40 90, 115 76, 172 116 C 232 158, 302 148, 372 102 C 412 76, 442 92, 460 140" />
                            <path d="M-40 195 C 45 150, 118 142, 176 174 C 238 208, 308 202, 378 158 C 416 134, 445 148, 460 195" />
                            <path d="M-40 265 C 38 225, 128 232, 192 266 C 258 300, 330 284, 392 242 C 424 220, 446 230, 460 265" />
                            <path d="M-40 335 C 48 300, 134 307, 204 341 C 272 373, 342 357, 404 317 C 430 300, 448 307, 460 335" />
                            <path d="M84 86 C 120 62, 168 66, 186 98 C 204 128, 174 162, 126 158 C 78 154, 52 106, 84 86 Z" />
                            <path d="M262 280 C 298 252, 356 256, 376 292 C 396 328, 360 366, 310 362 C 260 358, 226 306, 262 280 Z" />
                        </g>
                    </pattern>
                </defs>
                <rect width="100%" height="100%" fill="url(#sewa-empty-topo)" />
            </svg>

            <div class="relative z-10 flex flex-col items-center">
                <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-900/[0.06] p-2 ring-1 ring-emerald-950/[0.05]">
                    <x-brand-logo variant="mark" class="h-6 w-auto" />
                </span>
                <p class="mt-4 text-lg font-semibold tracking-tight text-[#102A1B]">Belum ada penyewaan</p>
                <p class="mt-1.5 max-w-sm text-sm leading-relaxed text-[#546C5D]">
                    Mulai perjalanan Anda dengan memilih perlengkapan camping siap pakai dari katalog RimbaCamp.
                </p>
                <a
                    href="{{ route('beranda') }}"
                    class="group tombol-utama mt-6 px-6 py-3 font-semibold"
                >
                    <span>Jelajahi Katalog</span>
                    <x-ikon nama="panah-kanan" kelas="h-4 w-4 transform-gpu transition-transform duration-300 ease-out group-hover:translate-x-1" />
                </a>
            </div>
        </div>
    @endforelse

    @if ($daftarPenyewaan->hasPages())
        <div class="pt-2">
            {{ $daftarPenyewaan->links() }}
        </div>
    @endif
</div>
@endsection
