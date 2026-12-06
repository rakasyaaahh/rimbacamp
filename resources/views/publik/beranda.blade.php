@extends('layouts.publik')

@section('judul', 'Sewa Perlengkapan Outdoor')

@php
    $posterHero = 'https://images.unsplash.com/photo-1760715650044-4e588c2dd2e2?auto=format&fit=crop&w=1800&q=80';
@endphp

@section('hero')
    {{-- Full-bleed video hero dengan poster & fallback gambar otomatis --}}
    <section class="relative -mt-[68px] flex min-h-[430px] items-center overflow-hidden bg-[#091810] pt-28 pb-20 sm:-mt-[72px] sm:min-h-[490px] sm:pt-32 sm:pb-24 md:min-h-[540px] md:pt-36 md:pb-24">
        {{-- Gambar fallback otomatis saat video belum tersedia atau masih memuat (prioritas utama LCP) --}}
        <img
            src="{{ $posterHero }}"
            alt="Tenda camping di alam pegunungan saat matahari terbit"
            fetchpriority="high"
            decoding="async"
            class="absolute inset-0 h-full w-full object-cover object-center"
        >

        {{-- Latar belakang video autoplay ambient (preload metadata agar tidak memblokir FCP/LCP) --}}
        <video
            id="hero-video-bg"
            autoplay
            muted
            loop
            playsinline
            preload="metadata"
            poster="{{ $posterHero }}"
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 h-full w-full object-cover object-center opacity-0 transition-opacity duration-700 gerak-luwes"
        >
            <source src="{{ asset('videos/hero-camping.mp4') }}" type="video/mp4">
        </video>

        {{-- Scrim gradien seimbang agar teks hero tetap tajam terbaca --}}
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#07140D]/82 via-[#091A11]/46 to-[#07140D]/58"></div>
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#07140D]/55 via-[#07140D]/20 to-transparent"></div>

        <div class="relative z-10 mx-auto w-full max-w-6xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <div class="max-w-2xl">
                <span
                    data-reveal
                    class="inline-flex items-center gap-2 rounded-full border border-emerald-200/20 bg-[#0D2718]/55 px-3.5 py-1.5 text-xs font-medium tracking-wide text-emerald-100 backdrop-blur-md sm:text-[13px]"
                >
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                    Sewa Perlengkapan Outdoor Terpercaya
                </span>
                <h1
                    data-reveal
                    style="--reveal-delay: 80ms"
                    class="mt-4 max-w-2xl text-2xl font-semibold leading-tight tracking-tight text-white sm:mt-5 sm:text-4xl md:text-5xl md:leading-[1.12]"
                >
                    Perlengkapan Siap Pakai untuk Perjalanan Anda.
                </h1>
                <p
                    data-reveal
                    style="--reveal-delay: 160ms"
                    class="mt-4 max-w-xl text-sm leading-relaxed text-emerald-50/90 sm:text-base"
                >
                    Cek ketersediaan stok harian secara langsung, pesan online dalam hitungan menit, dan ambil di toko.
                </p>
            </div>
        </div>
    </section>
@endsection

@section('konten_penuh')
<div x-data="pencarianKatalog('{{ $tanggalAmbilDefault ?? now()->toDateString() }}', '{{ $tanggalKembaliDefault ?? now()->addDay()->toDateString() }}')" x-init="inisialisasi()">
    {{-- Section Showcase Kategori + Floating Horizontal Booking Bar --}}
    <section class="bg-[#F6FAF7] pb-12 sm:pb-16">
        {{-- Floating Horizontal Booking & Search Bar bergaya Material 3 --}}
        <div data-reveal="scale" class="relative z-20 mx-auto -mt-8 max-w-6xl px-4 sm:-mt-10 sm:px-6 lg:px-8">
            <div class="rounded-3xl border border-[#D4E2D8] bg-white/95 p-3 shadow-[0_18px_44px_-14px_rgba(12,42,24,0.14)] backdrop-blur-md md:p-3.5">
                <div class="flex flex-col gap-2.5 md:flex-row md:items-center md:gap-2">
                    <div class="grid flex-1 grid-cols-2 gap-2 md:grid-cols-4 md:gap-1.5">
                        {{-- Kolom 1: Tgl Ambil --}}
                        <div class="m3-search-field border-zinc-200/70 md:border-transparent">
                            <label for="tgl-ambil" class="block text-[11px] font-medium text-[#526B5C] sm:text-xs">Tgl Ambil</label>
                            <input
                                type="date"
                                id="tgl-ambil"
                                x-model="tanggalAmbil"
                                min="{{ now()->toDateString() }}"
                                @input="hitungKembali(true)"
                                @change="hitungKembali(true)"
                                class="mt-1 w-full min-w-0 cursor-pointer border-0 bg-transparent p-0 text-xs font-semibold text-[#102A1B] tabular-nums focus:outline-none focus:ring-0 sm:text-sm"
                            >
                        </div>

                        {{-- Kolom 2: Durasi --}}
                        <div class="m3-search-field border-zinc-200/70 md:border-transparent">
                            <label for="durasi-sewa" class="block text-[11px] font-medium text-[#526B5C] sm:text-xs">Durasi</label>
                            <select
                                id="durasi-sewa"
                                x-model="durasi"
                                @change="hitungKembali(true)"
                                class="mt-1 w-full min-w-0 cursor-pointer border-0 bg-transparent p-0 text-xs font-semibold text-[#102A1B] focus:outline-none focus:ring-0 sm:text-sm"
                            >
                                <option value="1">1 Hari</option>
                                <option value="2">2 Hari</option>
                                <option value="3">3 Hari</option>
                                <option value="4">4&ndash;7 Hari</option>
                            </select>
                        </div>

                        {{-- Kolom 3: Maks. Pengembalian --}}
                        <div
                            class="m3-search-field col-span-2 border-zinc-200/70 sm:col-span-1 md:border-transparent"
                            :class="{ 'm3-sync-flash': baruSinkron }"
                        >
                            <label for="tgl-kembali" class="block text-[11px] font-medium text-[#526B5C] sm:text-xs">Maks. Pengembalian</label>
                            <input
                                type="date"
                                id="tgl-kembali"
                                x-model="tanggalKembali"
                                :min="minKembali()"
                                @change="sinkronDariKembali()"
                                class="mt-1 w-full min-w-0 cursor-pointer border-0 bg-transparent p-0 text-xs font-semibold text-[#102A1B] tabular-nums focus:outline-none focus:ring-0 sm:text-sm"
                            >
                        </div>

                        {{-- Kolom 4: Cari --}}
                        <div class="m3-search-field col-span-2 border-zinc-200/70 sm:col-span-1 md:border-transparent">
                            <label for="cari-alat" class="block text-[11px] font-medium text-[#526B5C] sm:text-xs">Cari</label>
                            <input
                                type="search"
                                id="cari-alat"
                                x-model="kataKunci"
                                @input="filterKatalog()"
                                @keydown.enter.prevent="cariDanGulir()"
                                placeholder="Cari tenda, carrier, kompor..."
                                class="mt-1 w-full min-w-0 border-0 bg-transparent p-0 text-sm font-medium text-[#102A1B] placeholder:font-normal placeholder:text-zinc-400 focus:outline-none focus:ring-0"
                            >
                        </div>
                    </div>

                    {{-- Kolom 5: Tombol Cari Material 3 Filled Pill --}}
                    <div class="md:pl-2">
                        <button
                            type="button"
                            @click="cariDanGulir()"
                            class="inline-flex w-full transform-gpu items-center justify-center gap-2 rounded-full bg-[#14532D] px-7 py-3.5 text-sm font-semibold text-white shadow-[0_8px_20px_-8px_rgba(20,83,45,0.55)] transition-[transform,background-color,box-shadow] duration-250 gerak-luwes hover:bg-[#0F3F22] hover:shadow-[0_12px_24px_-8px_rgba(20,83,45,0.65)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#14532D] focus-visible:ring-offset-2 active:scale-95 md:w-auto"
                        >
                            <x-ikon nama="cari" kelas="h-4 w-4" />
                            Cari
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Showcase Pilihan Kategori --}}
        <div class="mx-auto mt-10 max-w-6xl px-4 sm:mt-14 sm:px-6 lg:px-8">
            <div data-reveal>
                <h2 class="text-lg font-semibold tracking-tight text-[#102A1B] sm:text-xl">Pilihan Kategori</h2>
                <p class="mt-1 text-sm text-[#4F6758]">Pilih kategori perlengkapan sesuai rencana perjalanan Anda.</p>
            </div>

            <div class="mt-5 grid grid-cols-2 gap-3 sm:mt-6 sm:gap-4 lg:grid-cols-4">
                <div data-reveal style="--reveal-delay: 0ms" class="h-full">
                    <a
                        href="{{ route('beranda') }}#katalog"
                        @class([
                            'kartu-hover-m3 group flex h-full transform-gpu flex-col rounded-2xl border p-4 active:scale-[0.98] sm:p-5',
                            'border-[#14532D] bg-[#EAF5EE] ring-1 ring-[#14532D]/35 shadow-[0_8px_20px_-10px_rgba(20,83,45,0.2)]' => ! $kategoriId,
                            'border-[#DAE6DD] bg-white hover:-translate-y-1 hover:border-[#B8D4C2] hover:shadow-[0_10px_24px_-10px_rgba(20,83,45,0.14)]' => $kategoriId,
                        ])
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span @class([
                                'flex h-10 w-10 shrink-0 transform-gpu items-center justify-center rounded-xl border transition-[background-color,border-color,transform] duration-200 ease-out group-hover:scale-[1.04]',
                                'border-[#14532D] bg-[#14532D] text-white' => ! $kategoriId,
                                'border-[#D9E6DD] bg-[#F1F7F3] text-[#1D472E] group-hover:border-[#BDD6C6] group-hover:bg-[#E1F0E6]' => $kategoriId,
                            ])>
                                <x-ikon nama="katalog" kelas="h-4 w-4" />
                            </span>
                            <x-ikon nama="panah-kanan" @class([
                                'h-4 w-4 shrink-0 transform-gpu transition-[transform,color] duration-300 ease-out group-hover:translate-x-1',
                                'text-[#14532D]' => ! $kategoriId,
                                'text-zinc-400 group-hover:text-[#14532D]' => $kategoriId,
                            ]) />
                        </div>
                        <p class="mt-3.5 text-[13px] font-semibold leading-snug text-[#102A1B] sm:mt-4 sm:text-sm">Semua Kategori</p>
                        <p class="mt-auto pt-1.5 text-xs text-[#546C5D] tabular-nums">{{ $totalSemuaAlat }} perlengkapan</p>
                    </a>
                </div>

                @foreach ($daftarKategori as $kategori)
                    @php
                        $aktifKategori = (string) $kategoriId === (string) $kategori->id;
                        $namaLower = strtolower($kategori->nama_kategori);
                        $ikonKategori = match (true) {
                            str_contains($namaLower, 'tenda') => 'tenda',
                            str_contains($namaLower, 'tidur') || str_contains($namaLower, 'tas') => 'tas',
                            str_contains($namaLower, 'masak') || str_contains($namaLower, 'penerangan') => 'api',
                            default => 'tag',
                        };
                        $jedaKategori = min(($loop->index + 1) * 55, 330);
                    @endphp
                    <div data-reveal style="--reveal-delay: {{ $jedaKategori }}ms" class="h-full">
                        <a
                            href="{{ route('beranda', ['kategori_id' => $kategori->id]) }}#katalog"
                            @class([
                                'kartu-hover-m3 group flex h-full transform-gpu flex-col rounded-2xl border p-4 active:scale-[0.98] sm:p-5',
                                'border-[#14532D] bg-[#EAF5EE] ring-1 ring-[#14532D]/35 shadow-[0_8px_20px_-10px_rgba(20,83,45,0.2)]' => $aktifKategori,
                                'border-[#DAE6DD] bg-white hover:-translate-y-1 hover:border-[#B8D4C2] hover:shadow-[0_10px_24px_-10px_rgba(20,83,45,0.14)]' => ! $aktifKategori,
                            ])
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span @class([
                                    'flex h-10 w-10 shrink-0 transform-gpu items-center justify-center rounded-xl border transition-[background-color,border-color,transform] duration-200 ease-out group-hover:scale-[1.04]',
                                    'border-[#14532D] bg-[#14532D] text-white' => $aktifKategori,
                                    'border-[#D9E6DD] bg-[#F1F7F3] text-[#1D472E] group-hover:border-[#BDD6C6] group-hover:bg-[#E1F0E6]' => ! $aktifKategori,
                                ])>
                                    <x-ikon :nama="$ikonKategori" kelas="h-4 w-4" />
                                </span>
                                <x-ikon nama="panah-kanan" @class([
                                    'h-4 w-4 shrink-0 transform-gpu transition-[transform,color] duration-300 ease-out group-hover:translate-x-1',
                                    'text-[#14532D]' => $aktifKategori,
                                    'text-zinc-400 group-hover:text-[#14532D]' => ! $aktifKategori,
                                ]) />
                            </div>
                            <p class="mt-3.5 text-[13px] font-semibold leading-snug text-[#102A1B] sm:mt-4 sm:text-sm">{{ $kategori->nama_kategori }}</p>
                            <p class="mt-auto pt-1.5 text-xs text-[#546C5D] tabular-nums">{{ $jumlahPerKategori[$kategori->id] ?? 0 }} perlengkapan</p>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Section Katalog Utama --}}
    <section id="katalog" class="scroll-mt-24 bg-white py-12 sm:py-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div data-reveal class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="text-2xl font-semibold tracking-tight text-[#102A1B]">Katalog Alat Camping</h2>
                    <p class="mt-1 text-sm text-[#4F6758]">
                        <span id="jumlah-tampil" x-text="jumlahTampil" class="font-semibold text-[#102A1B] tabular-nums">{{ $daftarAlat->count() }}</span> perlengkapan tersedia untuk disewa
                    </p>
                </div>

                <a
                    href="{{ route('beranda') }}#katalog"
                    @click="if (kataKunci) { $event.preventDefault(); resetPencarian(); }"
                    class="group inline-flex transform-gpu items-center gap-2 self-start rounded-full border border-[#D1DFD5] bg-[#F6FAF7] px-4 py-2 text-sm font-medium text-[#183824] transition-[transform,background-color,border-color] duration-250 gerak-luwes hover:border-[#AECBB8] hover:bg-[#E6F2EA] active:scale-95 sm:self-auto"
                >
                    Lihat Semua
                    <x-ikon nama="panah-kanan" kelas="h-3.5 w-3.5 transition-transform duration-300 gerak-luwes group-hover:translate-x-1" />
                </a>
            </div>

            {{-- Grid Kartu Produk --}}
            <div class="mt-6 grid grid-cols-2 gap-3 sm:mt-8 sm:gap-6 lg:grid-cols-3">
                @forelse ($daftarAlat as $alat)
                    @php
                        $urlDetail = route('alat.detail', $alat);
                        $jedaKartu = ($loop->index % 6) * 55;
                    @endphp
                    <div
                        data-nama="{{ strtolower($alat->nama_alat.' '.$alat->kategori->nama_kategori) }}"
                        data-reveal
                        style="--reveal-delay: {{ $jedaKartu }}ms"
                        class="kartu-alat h-full"
                    >
                        <article
                            class="kartu-hover-m3 group flex h-full transform-gpu flex-col overflow-hidden rounded-2xl border border-zinc-200/85 bg-white hover:-translate-y-1 hover:border-[#B8D4C2] hover:shadow-[0_12px_28px_-12px_rgba(20,83,45,0.15)]"
                        >
                            <a
                                href="{{ $urlDetail }}"
                                :href="'{{ $urlDetail }}?tanggal_sewa=' + tanggalAmbil + '&tanggal_kembali=' + tanggalKembali + '&jumlah=1'"
                                class="block"
                            >
                                <x-gambar-alat :alat="$alat">
                                    <div class="absolute left-2 top-2 origin-top-left scale-90 sm:left-3 sm:top-3 sm:scale-100">
                                        <x-ketersediaan :sisa="$alat->sisa_hari_ini" />
                                    </div>
                                </x-gambar-alat>
                            </a>

                            <div class="flex flex-1 flex-col p-3 sm:p-5">
                                <p class="truncate text-[10px] font-medium uppercase tracking-wider text-[#55705F] sm:text-[11px]">
                                    {{ $alat->kategori->nama_kategori }}
                                </p>
                                <h3 class="mt-1 line-clamp-2 text-xs font-semibold leading-snug text-[#102A1B] sm:mt-1.5 sm:text-base">
                                    <a
                                        href="{{ $urlDetail }}"
                                        :href="'{{ $urlDetail }}?tanggal_sewa=' + tanggalAmbil + '&tanggal_kembali=' + tanggalKembali + '&jumlah=1'"
                                        class="transition-colors duration-200 hover:text-[#14532D]"
                                    >
                                        {{ $alat->nama_alat }}
                                    </a>
                                </h3>
                                <p class="hidden text-sm leading-relaxed text-zinc-500 sm:mt-2 sm:line-clamp-2 sm:block">
                                    {{ $alat->deskripsi }}
                                </p>

                                <div class="mt-auto pt-3 sm:pt-5">
                                    <div class="flex flex-col gap-0.5 border-t border-zinc-100 pt-2.5 sm:flex-row sm:items-baseline sm:justify-between sm:pt-4">
                                        <span class="text-[11px] text-zinc-500 sm:text-xs">Tarif sewa</span>
                                        <p class="text-sm font-semibold text-[#102A1B] tabular-nums sm:text-base">
                                            @rupiah($alat->harga_per_hari)<span class="text-[11px] font-normal text-zinc-500 sm:text-xs"> / hari</span>
                                        </p>
                                    </div>

                                    <div class="mt-2.5 grid grid-cols-1 gap-1.5 sm:mt-4 sm:grid-cols-2 sm:gap-2">
                                        <a
                                            href="{{ $urlDetail }}"
                                            :href="'{{ $urlDetail }}?tanggal_sewa=' + tanggalAmbil + '&tanggal_kembali=' + tanggalKembali + '&jumlah=1'"
                                            @class([
                                                'inline-flex transform-gpu items-center justify-center gap-1.5 rounded-full border border-[#D4E2D8] bg-[#F5FAF6] px-3 py-2 text-[11px] font-medium text-[#163723] transition-[background-color,border-color,color,transform] duration-200 ease-out hover:border-[#B4CFBD] hover:bg-[#E4F1E8] active:scale-[0.97] sm:px-3.5 sm:py-2.5 sm:text-xs',
                                                'sm:col-span-2' => auth()->check() && auth()->user()->peran !== 'pelanggan',
                                            ])
                                        >
                                            Detail &amp; Jadwal
                                        </a>

                                        @if (! auth()->check() || auth()->user()->peran === 'pelanggan')
                                            <form action="{{ route('keranjang.tambah', $alat) }}" method="POST" data-ajax-cart>
                                                @csrf
                                                <input type="hidden" name="tanggal_sewa" :value="tanggalAmbil">
                                                <input type="hidden" name="tanggal_kembali" :value="tanggalKembali">
                                                <input type="hidden" name="jumlah" value="1">
                                                <button
                                                    type="submit"
                                                    @disabled($alat->stok_total <= 0)
                                                    class="inline-flex w-full transform-gpu items-center justify-center gap-1.5 rounded-full bg-[#14532D] px-3 py-2 text-[11px] font-medium text-white transition-[background-color,transform] duration-200 ease-out hover:bg-[#0F3F22] active:scale-[0.97] disabled:cursor-not-allowed disabled:opacity-50 disabled:active:scale-100 sm:px-3.5 sm:py-2.5 sm:text-xs"
                                                >
                                                    <x-ikon nama="keranjang" kelas="h-3.5 w-3.5 shrink-0" />
                                                    <span>+ Keranjang</span>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>
                @empty
                    <div class="col-span-full flex flex-col items-center rounded-2xl border border-[#DAE6DD] bg-[#F6FAF7] px-6 py-16 text-center">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl border border-[#D1DFD5] bg-white text-[#4E6A58]">
                            <x-ikon nama="kubus" />
                        </span>
                        <p class="mt-4 font-semibold text-[#102A1B]">Belum ada perlengkapan</p>
                        <p class="mt-1 text-sm text-[#546C5D]">Kategori ini belum memiliki alat camping yang terdaftar.</p>
                    </div>
                @endforelse
            </div>

            {{-- Pagination katalog --}}
            @if ($daftarAlat->hasPages())
                <div class="mt-8">
                    {{ $daftarAlat->links() }}
                </div>
            @endif

            {{-- State kosong pencarian --}}
            <div x-show="jumlahTampil === 0" x-cloak class="mt-8 rounded-2xl border border-[#DAE6DD] bg-[#F6FAF7] px-6 py-12 text-center">
                <p class="text-sm font-medium text-[#102A1B]">Tidak ada perlengkapan yang sesuai dengan kata kunci tersebut.</p>
                <p class="mt-1 text-sm text-[#546C5D]">Coba kata kunci lain atau tampilkan semua katalog.</p>
                <button type="button" @click="resetPencarian()" class="tombol-garis mt-4 rounded-full px-5">
                    Tampilkan Semua Alat
                </button>
            </div>
        </div>
    </section>

    {{-- Section Cara Sewa --}}
    <section id="cara-sewa" class="scroll-mt-24 border-t border-[#E1ECE4] bg-[#F6FAF7] py-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div data-reveal class="max-w-xl">
                <h2 class="text-2xl font-semibold tracking-tight text-[#102A1B]">Cara Sewa di RimbaCamp</h2>
                <p class="mt-1 text-sm text-[#4F6758]">Proses penyewaan ringkas dari pengecekan stok hingga pengambilan perlengkapan di toko.</p>
            </div>

            <div class="mt-8 grid gap-5 md:grid-cols-3">
                @foreach ([
                    ['01', 'Pilih Alat & Jadwal', 'Tentukan tanggal pengambilan dan durasi sewa untuk memastikan stok tersedia pada hari keberangkatan Anda.'],
                    ['02', 'Pesan Online & Verifikasi', 'Pilih pembayaran DP 50% atau lunas, unggah bukti transfer, serta verifikasi NIK dan foto KTP asli.'],
                    ['03', 'Ambil di Toko (Self-Pickup)', 'Setelah pesanan disetujui petugas, ambil perlengkapan di toko dengan menyerahkan KTP fisik asli sebagai jaminan.'],
                ] as $indeksLangkah => [$nomorLangkah, $judulLangkah, $isiLangkah])
                    <div data-reveal style="--reveal-delay: {{ $indeksLangkah * 80 }}ms" class="h-full">
                        <div class="kartu-hover-m3 h-full transform-gpu rounded-2xl border border-[#DAE6DD] bg-white p-6 hover:-translate-y-1 hover:border-[#B8D4C2] hover:shadow-[0_10px_24px_-10px_rgba(20,83,45,0.13)]">
                            <span class="inline-flex items-center rounded-full bg-[#D7EFE0] px-2.5 py-1 font-mono text-xs font-semibold text-[#0B351C] tabular-nums">{{ $nomorLangkah }}</span>
                            <h3 class="mt-4 text-base font-semibold text-[#102A1B]">{{ $judulLangkah }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-[#4F6758]">{{ $isiLangkah }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</div>
@endsection

@push('skrip')
<script>
    // Logika sinkronisasi tanggal otomatis & filter pencarian katalog
    function pencarianKatalog(hariIni, besok) {
        return {
            tanggalAmbil: hariIni,
            durasi: '1',
            tanggalKembali: besok,
            kataKunci: '',
            jumlahTampil: {{ $daftarAlat->count() }},
            baruSinkron: false,
            timerSinkron: null,

            inisialisasi() {
                const selisih = this.hitungSelisihHari(this.tanggalAmbil, this.tanggalKembali);
                if (selisih >= 4) {
                    this.durasi = '4';
                } else if (selisih >= 1) {
                    this.durasi = String(selisih);
                } else {
                    this.durasi = '1';
                    this.hitungKembali(false);
                }
            },

            tambahHari(tanggalStr, jumlahHari) {
                if (!tanggalStr) return hariIni;
                const [tahun, bulan, hari] = tanggalStr.split('-').map(Number);
                const tanggal = new Date(Date.UTC(tahun, bulan - 1, hari + jumlahHari));
                return tanggal.toISOString().slice(0, 10);
            },

            hitungSelisihHari(mulaiStr, akhirStr) {
                if (!mulaiStr || !akhirStr) return 1;
                const [t1, b1, h1] = mulaiStr.split('-').map(Number);
                const [t2, b2, h2] = akhirStr.split('-').map(Number);
                const ms = Date.UTC(t2, b2 - 1, h2) - Date.UTC(t1, b1 - 1, h1);
                return Math.round(ms / 86400000);
            },

            minKembali() {
                const dasar = (!this.tanggalAmbil || this.tanggalAmbil < hariIni) ? hariIni : this.tanggalAmbil;
                return this.tambahHari(dasar, 1);
            },

            tandaiSinkron() {
                this.baruSinkron = false;
                clearTimeout(this.timerSinkron);
                requestAnimationFrame(() => {
                    this.baruSinkron = true;
                    this.timerSinkron = setTimeout(() => {
                        this.baruSinkron = false;
                    }, 680);
                });
            },

            hitungKembali(denganAnimasi = false) {
                if (!this.tanggalAmbil || this.tanggalAmbil < hariIni) {
                    this.tanggalAmbil = hariIni;
                }
                const hari = Math.max(1, parseInt(this.durasi, 10) || 1);
                const hasilBaru = this.tambahHari(this.tanggalAmbil, hari);
                const berubah = hasilBaru !== this.tanggalKembali;
                this.tanggalKembali = hasilBaru;
                if (denganAnimasi && berubah) {
                    this.tandaiSinkron();
                }
            },

            sinkronDariKembali() {
                const minimal = this.minKembali();
                if (!this.tanggalKembali || this.tanggalKembali < minimal) {
                    this.tanggalKembali = minimal;
                }
                const selisih = Math.max(1, this.hitungSelisihHari(this.tanggalAmbil, this.tanggalKembali));
                this.durasi = selisih >= 4 ? '4' : String(selisih);
            },

            filterKatalog() {
                const kata = this.kataKunci.trim().toLowerCase();
                let hitung = 0;
                document.querySelectorAll('.kartu-alat').forEach((kartu) => {
                    const cocok = kartu.dataset.nama.includes(kata);
                    kartu.classList.toggle('hidden', !cocok);
                    if (cocok) {
                        kartu.removeAttribute('data-reveal');
                        kartu.classList.remove('is-revealed');
                        kartu.style.removeProperty('--reveal-delay');
                        hitung++;
                    }
                });
                this.jumlahTampil = hitung;
            },

            cariDanGulir() {
                this.filterKatalog();
                const target = document.getElementById('katalog');
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            },

            resetPencarian() {
                this.kataKunci = '';
                this.filterKatalog();
            },
        };
    }
</script>
@endpush
