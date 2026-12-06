<!DOCTYPE html>
<html lang="id" class="scroll-smooth bg-white">
<head>
    @include('partials.kepala')
</head>
<body class="min-h-screen overflow-x-clip bg-white font-sans text-zinc-900 antialiased">
    @php
        $kategoriNavbar = $kategoriNavbar ?? $daftarKategori ?? collect();
        $penggunaAktif = auth()->user();
        $jumlahUnitKeranjang = \App\Http\Controllers\KeranjangController::totalUnit();
        $jumlahKeranjang = $jumlahUnitKeranjang;
        $tujuanKeranjang = route('keranjang.index');
        $labelKeranjang = 'Keranjang Sewa';

        if ($penggunaAktif) {
            if ($penggunaAktif->peran === 'petugas') {
                $jumlahKeranjang = $jumlahPesananAktifNavbar ?? 0;
                $tujuanKeranjang = route('petugas.antrean');
                $labelKeranjang = 'Antrean Pesanan';
            } elseif ($penggunaAktif->peran === 'admin') {
                $jumlahKeranjang = $jumlahPesananAktifNavbar ?? 0;
                $tujuanKeranjang = route('admin.dashboard');
                $labelKeranjang = 'Dashboard Admin';
            }
        }

        $adalahPelangganAtauTamu = ! $penggunaAktif || $penggunaAktif->peran === 'pelanggan';
        $ruteBeranda = request()->routeIs('beranda');
        $adaHero = View::hasSection('hero');
        $kategoriAktifId = request()->query('kategori_id');
        $inisialPengguna = $penggunaAktif ? strtoupper(mb_substr(trim($penggunaAktif->nama_lengkap), 0, 1)) : '';
    @endphp

    {{-- Navbar floating/sticky neutral frosted glass adaptif scroll --}}
    <header
        x-data="{
            menuMobile: false,
            kategoriTerbuka: false,
            akunTerbuka: false,
            scrolled: false,
            adaHero: {{ $adaHero ? 'true' : 'false' }},
            aktifNav: '{{ $kategoriAktifId ? 'kategori' : '' }}',
            get modeGlass() {
                return this.adaHero && !this.scrolled;
            }
        }"
        x-init="scrolled = window.scrollY > 24"
        @scroll.window.passive="scrolled = window.scrollY > 24"
        @click.outside="menuMobile = false"
        @keydown.escape.window="kategoriTerbuka = false; akunTerbuka = false; menuMobile = false"
        :data-nav-surface="modeGlass ? 'glass' : 'solid'"
        data-nav-surface="{{ $adaHero ? 'glass' : 'solid' }}"
        class="group/nav sticky top-0 z-[60] px-3 pt-3 sm:px-6 lg:px-8"
    >
        {{-- Backdrop scrim lembut di belakang menu mobile --}}
        <div
            x-show="menuMobile"
            x-transition:enter="transition-opacity duration-250 ease-out"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity duration-200 ease-in"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            x-cloak
            @click="menuMobile = false"
            aria-hidden="true"
            class="fixed inset-0 z-40 bg-neutral-950/25 backdrop-blur-[2px] md:hidden"
        ></div>

        <div
            class="relative z-50 mx-auto grid h-14 max-w-6xl grid-cols-[auto_1fr_auto] items-center gap-3 rounded-full border px-3.5 backdrop-blur-xl transition-[background-color,border-color,color,box-shadow] duration-300 ease-out sm:h-[60px] sm:px-5 group-data-[nav-surface=glass]/nav:border-white/15 group-data-[nav-surface=glass]/nav:bg-neutral-950/35 group-data-[nav-surface=glass]/nav:text-white group-data-[nav-surface=glass]/nav:backdrop-saturate-150 group-data-[nav-surface=glass]/nav:shadow-[inset_0_1px_0_rgba(255,255,255,0.14),0_8px_32px_rgba(0,0,0,0.22)] group-data-[nav-surface=solid]/nav:border-stone-900/[0.08] group-data-[nav-surface=solid]/nav:bg-white/85 group-data-[nav-surface=solid]/nav:text-stone-900 group-data-[nav-surface=solid]/nav:shadow-[0_8px_28px_rgba(15,23,42,0.06)]"
        >
            {{-- Kolom Kiri: Logo RimbaCamp --}}
            <a href="{{ route('beranda') }}" class="inline-flex shrink-0 transform-gpu items-center rounded-full px-1 py-1 transition-transform duration-200 ease-out active:scale-95">
                <x-brand-logo variant="horizontal" dinamis />
            </a>

            {{-- Kolom Tengah: Menu navigasi seimbang di tengah --}}
            <div class="flex items-center justify-center">
                <nav class="hidden items-center gap-2 text-sm font-medium md:flex lg:gap-3" aria-label="Navigasi Utama">
                    {{-- Dropdown Kategori --}}
                    <div class="relative" @click.outside="kategoriTerbuka = false">
                        <button
                            type="button"
                            @click="kategoriTerbuka = !kategoriTerbuka; akunTerbuka = false"
                            :aria-expanded="kategoriTerbuka"
                            class="inline-flex transform-gpu items-center gap-1.5 rounded-full px-3.5 py-1.5 text-sm font-medium transition-colors duration-200 active:scale-95"
                            :class="(kategoriTerbuka || aktifNav === 'kategori')
                                ? (modeGlass ? 'bg-white/15 text-white' : 'bg-stone-900/[0.07] text-stone-950')
                                : (modeGlass ? 'text-white/85 hover:bg-white/10 hover:text-white' : 'text-stone-600 hover:bg-stone-900/[0.05] hover:text-stone-950')"
                        >
                            <span>Kategori</span>
                            <x-ikon nama="chevron-bawah" kelas="h-3.5 w-3.5 transition-transform duration-200 ease-out" ::class="kategoriTerbuka && 'rotate-180'" />
                        </button>

                        <div
                            x-show="kategoriTerbuka"
                            x-transition:enter="transition duration-200 ease-out"
                            x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                            x-transition:leave="transition duration-150 ease-in"
                            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                            x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                            x-cloak
                            class="absolute left-1/2 mt-3 w-64 -translate-x-1/2 origin-top transform-gpu rounded-2xl border border-stone-900/[0.08] bg-white/95 p-2 shadow-[0_16px_40px_rgba(15,23,42,0.12)] backdrop-blur-xl"
                        >
                            <p class="px-3 pb-1.5 pt-1 text-[11px] font-semibold uppercase tracking-wider text-stone-400">Pilih Kategori</p>
                            <a
                                href="{{ route('beranda') }}#katalog"
                                @click="kategoriTerbuka = false; aktifNav = 'kategori'"
                                @class([
                                    'flex items-center justify-between rounded-xl px-3 py-2 text-sm font-medium transition-colors duration-200',
                                    'bg-emerald-900/10 text-emerald-950' => $ruteBeranda && ! $kategoriAktifId,
                                    'text-stone-700 hover:bg-stone-900/[0.05] hover:text-stone-950' => ! ($ruteBeranda && ! $kategoriAktifId),
                                ])
                            >
                                <span>Semua Perlengkapan</span>
                                <x-ikon nama="panah-kanan" kelas="h-3.5 w-3.5 opacity-60" />
                            </a>
                            <div class="my-1.5 border-t border-stone-900/[0.06]"></div>
                            @foreach ($kategoriNavbar as $kategoriItem)
                                @php
                                    $kategoriDipilih = (string) $kategoriAktifId === (string) $kategoriItem->id;
                                @endphp
                                <a
                                    href="{{ route('beranda', ['kategori_id' => $kategoriItem->id]) }}#katalog"
                                    @click="kategoriTerbuka = false; aktifNav = 'kategori'"
                                    @class([
                                        'flex items-center justify-between rounded-xl px-3 py-2 text-sm font-medium transition-colors duration-200',
                                        'bg-emerald-900/10 text-emerald-950' => $kategoriDipilih,
                                        'text-stone-700 hover:bg-stone-900/[0.05] hover:text-stone-950' => ! $kategoriDipilih,
                                    ])
                                >
                                    <span>{{ $kategoriItem->nama_kategori }}</span>
                                    @if ($kategoriDipilih)
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-700"></span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <a
                        href="{{ $ruteBeranda ? '#cara-sewa' : route('beranda').'#cara-sewa' }}"
                        @click="aktifNav = 'cara-sewa'"
                        class="transform-gpu rounded-full px-3.5 py-1.5 text-sm font-medium transition-colors duration-200 active:scale-95"
                        :class="aktifNav === 'cara-sewa'
                            ? (modeGlass ? 'bg-white/15 text-white' : 'bg-stone-900/[0.07] text-stone-950')
                            : (modeGlass ? 'text-white/85 hover:bg-white/10 hover:text-white' : 'text-stone-600 hover:bg-stone-900/[0.05] hover:text-stone-950')"
                    >
                        Cara Sewa
                    </a>
                    <a
                        href="#kontak"
                        @click="aktifNav = 'kontak'"
                        class="transform-gpu rounded-full px-3.5 py-1.5 text-sm font-medium transition-colors duration-200 active:scale-95"
                        :class="aktifNav === 'kontak'
                            ? (modeGlass ? 'bg-white/15 text-white' : 'bg-stone-900/[0.07] text-stone-950')
                            : (modeGlass ? 'text-white/85 hover:bg-white/10 hover:text-white' : 'text-stone-600 hover:bg-stone-900/[0.05] hover:text-stone-950')"
                    >
                        Kontak
                    </a>
                </nav>
            </div>

            {{-- Kolom Kanan: Profil / Masuk & Daftar + Ikon Keranjang --}}
            <div class="flex items-center justify-end gap-2 sm:gap-2.5">
                @auth
                    @php
                        $ruteDashboard = match ($penggunaAktif->peran) {
                            'admin' => route('admin.dashboard'),
                            'petugas' => route('petugas.antrean'),
                            default => route('pelanggan.sewa-saya'),
                        };
                    @endphp
                    <div class="relative hidden sm:block" @click.outside="akunTerbuka = false">
                        <button
                            type="button"
                            @click="akunTerbuka = !akunTerbuka; kategoriTerbuka = false"
                            :aria-expanded="akunTerbuka"
                            class="inline-flex transform-gpu items-center gap-2 rounded-full border py-1.5 pl-1.5 pr-3.5 text-sm font-medium transition-[background-color,border-color,color,transform] duration-200 ease-out active:scale-95"
                            :class="modeGlass
                                ? 'border-white/12 bg-white/10 text-white hover:bg-white/16'
                                : 'border-stone-900/[0.06] bg-stone-900/[0.04] text-stone-800 hover:bg-stone-900/[0.08]'"
                        >
                            <span
                                class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold transition-colors duration-200"
                                :class="modeGlass ? 'bg-emerald-600/90 text-white' : 'bg-emerald-900 text-white'"
                            >
                                {{ $inisialPengguna }}
                            </span>
                            <span class="max-w-[130px] truncate">{{ $penggunaAktif->nama_lengkap }}</span>
                            <x-ikon nama="chevron-bawah" kelas="h-3.5 w-3.5 opacity-70 transition-transform duration-200 ease-out" ::class="akunTerbuka && 'rotate-180'" />
                        </button>

                        <div
                            x-show="akunTerbuka"
                            x-transition:enter="transition duration-200 ease-out"
                            x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                            x-transition:leave="transition duration-150 ease-in"
                            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                            x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                            x-cloak
                            class="absolute right-0 mt-3 w-60 origin-top-right transform-gpu rounded-2xl border border-stone-900/[0.08] bg-white/95 p-2 shadow-[0_16px_40px_rgba(15,23,42,0.12)] backdrop-blur-xl"
                        >
                            <div class="flex items-center gap-3 rounded-xl bg-stone-100/80 px-3 py-2.5">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-900 text-xs font-semibold text-white">
                                    {{ $inisialPengguna }}
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-semibold text-stone-900">{{ $penggunaAktif->nama_lengkap }}</p>
                                    <p class="text-[11px] capitalize text-stone-500">{{ $penggunaAktif->peran }}</p>
                                </div>
                            </div>

                            <div class="mt-1.5 space-y-0.5">
                                <a href="{{ $ruteDashboard }}" class="flex items-center justify-between rounded-xl px-3 py-2 text-sm font-medium text-stone-700 transition-colors duration-200 hover:bg-stone-900/[0.05] hover:text-stone-950">
                                    <span>{{ $penggunaAktif->peran === 'pelanggan' ? 'Sewa Saya' : 'Panel Dashboard' }}</span>
                                    <x-ikon nama="panah-kanan" kelas="h-3.5 w-3.5 opacity-60" />
                                </a>
                                @if ($penggunaAktif->peran === 'pelanggan')
                                    <a href="{{ route('keranjang.index') }}" class="flex items-center justify-between rounded-xl px-3 py-2 text-sm font-medium text-stone-700 transition-colors duration-200 hover:bg-stone-900/[0.05] hover:text-stone-950">
                                        <span>Keranjang Sewa</span>
                                        <span data-cart-badge class="rounded-full bg-emerald-900/10 px-2 py-0.5 text-[11px] font-semibold text-emerald-950 tabular-nums">{{ $jumlahUnitKeranjang }}</span>
                                    </a>
                                    <a href="{{ route('pelanggan.profil.edit') }}" class="flex items-center justify-between rounded-xl px-3 py-2 text-sm font-medium text-stone-700 transition-colors duration-200 hover:bg-stone-900/[0.05] hover:text-stone-950">
                                        <span>Akun &amp; Profil</span>
                                        <x-ikon nama="panah-kanan" kelas="h-3.5 w-3.5 opacity-60" />
                                    </a>
                                @endif
                            </div>

                            <div class="mt-1.5 border-t border-stone-900/[0.06] pt-1.5">
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-sm font-medium text-red-700 transition-colors duration-200 hover:bg-red-50">
                                        <x-ikon nama="keluar" kelas="h-4 w-4" />
                                        <span>Keluar</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @else
                    <a
                        href="{{ route('login') }}"
                        class="hidden transform-gpu items-center justify-center rounded-full px-4 py-1.5 text-sm font-medium transition-colors duration-200 active:scale-95 sm:inline-flex"
                        :class="modeGlass
                            ? 'text-white/90 hover:bg-white/10 hover:text-white'
                            : 'text-stone-700 hover:bg-stone-900/[0.05] hover:text-stone-950'"
                    >
                        Masuk
                    </a>
                    <a
                        href="{{ route('register') }}"
                        class="hidden transform-gpu items-center justify-center rounded-full px-4 py-1.5 text-sm font-semibold transition-colors duration-200 active:scale-95 md:inline-flex"
                        :class="modeGlass
                            ? 'bg-white text-stone-950 hover:bg-stone-100'
                            : 'bg-emerald-900 text-white hover:bg-emerald-800'"
                    >
                        Daftar
                    </a>
                @endauth

                {{-- Tombol Ikon Keranjang / Panel + Badge Angka Bersih --}}
                <a
                    href="{{ $tujuanKeranjang }}"
                    title="{{ $labelKeranjang }}"
                    aria-label="{{ $labelKeranjang }}"
                    class="relative inline-flex h-10 w-10 transform-gpu items-center justify-center rounded-full border transition-[background-color,border-color,color,transform] duration-200 ease-out active:scale-95"
                    :class="modeGlass
                        ? 'border-white/12 bg-white/10 text-white hover:bg-white/18'
                        : 'border-stone-900/[0.06] bg-stone-900/[0.04] text-stone-800 hover:bg-stone-900/[0.08]'"
                >
                    <x-ikon nama="keranjang" kelas="h-[18px] w-[18px]" />
                    <span
                        @if ($adalahPelangganAtauTamu) data-cart-badge @endif
                        class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-emerald-600 px-1.5 text-[11px] font-semibold text-white ring-2 tabular-nums transition-colors duration-200"
                        :class="modeGlass ? 'ring-neutral-950/40' : 'ring-white'"
                    >
                        {{ $jumlahKeranjang }}
                    </span>
                </a>

                {{-- Tombol Menu Mobile dengan morph ikon halus --}}
                <button
                    type="button"
                    @click="menuMobile = !menuMobile; kategoriTerbuka = false; akunTerbuka = false"
                    :aria-expanded="menuMobile"
                    aria-controls="panel-menu-mobile"
                    aria-label="Menu navigasi"
                    class="inline-flex h-10 w-10 transform-gpu items-center justify-center rounded-full border transition-[background-color,border-color,color,transform] duration-300 ease-out active:scale-95 md:hidden"
                    :class="modeGlass
                        ? 'border-white/12 bg-white/10 text-white hover:bg-white/18'
                        : 'border-stone-900/[0.06] bg-stone-900/[0.04] text-stone-800 hover:bg-stone-900/[0.08]'"
                >
                    <span class="relative flex h-5 w-5 items-center justify-center" aria-hidden="true">
                        <span
                            class="absolute inset-0 flex transform-gpu items-center justify-center transition-[transform,opacity] duration-250 ease-out"
                            :class="menuMobile ? 'rotate-90 scale-75 opacity-0' : 'rotate-0 scale-100 opacity-100'"
                        >
                            <x-ikon nama="menu" kelas="h-5 w-5" />
                        </span>
                        <span
                            class="absolute inset-0 flex transform-gpu items-center justify-center transition-[transform,opacity] duration-250 ease-out"
                            :class="menuMobile ? 'rotate-0 scale-100 opacity-100' : '-rotate-90 scale-75 opacity-0'"
                        >
                            <x-ikon nama="silang" kelas="h-5 w-5" />
                        </span>
                    </span>
                </button>
            </div>
        </div>

        {{-- Panel Navigasi Mobile Melayang Terpisah (Liquid-Glass Adaptif, Anti-Layout Shift) --}}
        <div
            id="panel-menu-mobile"
            x-show="menuMobile"
            x-transition:enter="transition-[opacity,transform] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
            x-transition:enter-start="opacity-0 -translate-y-2 scale-[0.97]"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition-[opacity,transform] duration-200 ease-in"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 -translate-y-1.5 scale-[0.98]"
            x-cloak
            class="absolute inset-x-3 top-full z-50 mt-2.5 origin-top transform-gpu sm:inset-x-6 lg:inset-x-8 md:hidden"
        >
            <div
                class="mx-auto max-h-[calc(100dvh-6.5rem)] max-w-6xl overflow-y-auto overscroll-contain rounded-2xl border p-4 backdrop-blur-2xl backdrop-saturate-150 transition-[background-color,border-color,color,box-shadow] duration-300 ease-out"
                :class="modeGlass
                    ? 'border-white/15 bg-neutral-950/75 text-white shadow-[inset_0_1px_0_rgba(255,255,255,0.12),0_16px_40px_rgba(0,0,0,0.35)]'
                    : 'border-stone-900/[0.08] bg-white/88 text-stone-900 shadow-[0_16px_40px_rgba(15,23,42,0.10)]'"
            >
                <div>
                    <p
                        class="px-2 pb-2 text-[11px] font-semibold uppercase tracking-wider transition-colors duration-300 ease-out"
                        :class="modeGlass ? 'text-white/55' : 'text-stone-400'"
                    >
                        Kategori
                    </p>
                    <div class="flex flex-wrap gap-1.5">
                        @php
                            $semuaKategoriAktif = $ruteBeranda && ! $kategoriAktifId;
                        @endphp
                        <a
                            href="{{ route('beranda') }}#katalog"
                            @click="menuMobile = false"
                            class="rounded-full px-3.5 py-1.5 text-xs font-medium transition-colors duration-300 ease-out"
                            :class="modeGlass
                                ? '{{ $semuaKategoriAktif ? 'bg-emerald-400/20 text-emerald-100 ring-1 ring-inset ring-emerald-300/30' : 'bg-white/10 text-white/90 hover:bg-white/18 hover:text-white' }}'
                                : '{{ $semuaKategoriAktif ? 'bg-emerald-900/10 text-emerald-950' : 'bg-stone-100 text-stone-700 hover:bg-stone-200/70' }}'"
                        >
                            Semua Perlengkapan
                        </a>
                        @foreach ($kategoriNavbar as $kategoriItem)
                            @php
                                $kategoriDipilih = (string) $kategoriAktifId === (string) $kategoriItem->id;
                            @endphp
                            <a
                                href="{{ route('beranda', ['kategori_id' => $kategoriItem->id]) }}#katalog"
                                @click="menuMobile = false"
                                class="rounded-full px-3.5 py-1.5 text-xs font-medium transition-colors duration-300 ease-out"
                                :class="modeGlass
                                    ? '{{ $kategoriDipilih ? 'bg-emerald-400/20 text-emerald-100 ring-1 ring-inset ring-emerald-300/30' : 'bg-white/10 text-white/90 hover:bg-white/18 hover:text-white' }}'
                                    : '{{ $kategoriDipilih ? 'bg-emerald-900/10 text-emerald-950' : 'bg-stone-100 text-stone-700 hover:bg-stone-200/70' }}'"
                            >
                                {{ $kategoriItem->nama_kategori }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <div
                    class="mt-3.5 space-y-1 border-t pt-3 transition-colors duration-300 ease-out"
                    :class="modeGlass ? 'border-white/10' : 'border-stone-900/[0.06]'"
                >
                    <a
                        href="{{ $ruteBeranda ? '#cara-sewa' : route('beranda').'#cara-sewa' }}"
                        @click="menuMobile = false"
                        class="flex items-center justify-between rounded-xl px-3 py-2 text-sm font-medium transition-colors duration-300 ease-out"
                        :class="modeGlass ? 'text-white/90 hover:bg-white/10 hover:text-white' : 'text-stone-700 hover:bg-stone-900/[0.05] hover:text-stone-950'"
                    >
                        <span>Cara Sewa</span>
                        <x-ikon nama="panah-kanan" kelas="h-3.5 w-3.5 opacity-55" />
                    </a>
                    <a
                        href="#kontak"
                        @click="menuMobile = false"
                        class="flex items-center justify-between rounded-xl px-3 py-2 text-sm font-medium transition-colors duration-300 ease-out"
                        :class="modeGlass ? 'text-white/90 hover:bg-white/10 hover:text-white' : 'text-stone-700 hover:bg-stone-900/[0.05] hover:text-stone-950'"
                    >
                        <span>Kontak</span>
                        <x-ikon nama="panah-kanan" kelas="h-3.5 w-3.5 opacity-55" />
                    </a>
                </div>

                <div
                    class="mt-3.5 flex flex-col gap-2.5 border-t pt-3.5 transition-colors duration-300 ease-out"
                    :class="modeGlass ? 'border-white/10' : 'border-stone-900/[0.06]'"
                >
                    @auth
                        @if ($penggunaAktif->peran === 'pelanggan')
                            <a
                                href="{{ route('pelanggan.profil.edit') }}"
                                @click="menuMobile = false"
                                class="flex items-center justify-between gap-3 rounded-xl px-3 py-2.5 transition-colors duration-300 ease-out"
                                :class="modeGlass ? 'bg-white/[0.08] hover:bg-white/[0.14]' : 'bg-stone-100/80 hover:bg-stone-200/70'"
                            >
                                <div class="flex min-w-0 items-center gap-3">
                                    <span
                                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-semibold transition-colors duration-300 ease-out"
                                        :class="modeGlass ? 'bg-emerald-500/25 text-emerald-100 ring-1 ring-inset ring-emerald-300/25' : 'bg-emerald-900 text-white'"
                                    >
                                        {{ $inisialPengguna }}
                                    </span>
                                    <div class="min-w-0">
                                        <p
                                            class="truncate text-xs font-semibold transition-colors duration-300 ease-out"
                                            :class="modeGlass ? 'text-white' : 'text-stone-900'"
                                        >
                                            {{ $penggunaAktif->nama_lengkap }}
                                        </p>
                                        <p
                                            class="text-[11px] transition-colors duration-300 ease-out"
                                            :class="modeGlass ? 'text-white/65' : 'text-stone-500'"
                                        >
                                            Akun &amp; Profil
                                        </p>
                                    </div>
                                </div>
                                <x-ikon nama="panah-kanan" kelas="h-3.5 w-3.5 shrink-0 opacity-60" />
                            </a>
                        @else
                            <div
                                class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition-colors duration-300 ease-out"
                                :class="modeGlass ? 'bg-white/[0.08]' : 'bg-stone-100/80'"
                            >
                                <span
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-semibold transition-colors duration-300 ease-out"
                                    :class="modeGlass ? 'bg-emerald-500/25 text-emerald-100 ring-1 ring-inset ring-emerald-300/25' : 'bg-emerald-900 text-white'"
                                >
                                    {{ $inisialPengguna }}
                                </span>
                                <div class="min-w-0">
                                    <p
                                        class="truncate text-xs font-semibold transition-colors duration-300 ease-out"
                                        :class="modeGlass ? 'text-white' : 'text-stone-900'"
                                    >
                                        {{ $penggunaAktif->nama_lengkap }}
                                    </p>
                                    <p
                                        class="text-[11px] capitalize transition-colors duration-300 ease-out"
                                        :class="modeGlass ? 'text-white/65' : 'text-stone-500'"
                                    >
                                        {{ $penggunaAktif->peran }}
                                    </p>
                                </div>
                            </div>
                        @endif
                        <div class="flex items-center gap-2.5">
                            <a
                                href="{{ $ruteDashboard }}"
                                @click="menuMobile = false"
                                class="flex-1 rounded-full px-4 py-2.5 text-center text-sm font-semibold transition-colors duration-300 ease-out"
                                :class="modeGlass ? 'bg-white text-neutral-950 hover:bg-white/90' : 'bg-emerald-900 text-white hover:bg-emerald-800'"
                            >
                                {{ $penggunaAktif->peran === 'pelanggan' ? 'Sewa Saya' : 'Dashboard' }}
                            </a>
                            @if ($penggunaAktif->peran === 'pelanggan')
                                <a
                                    href="{{ route('keranjang.index') }}"
                                    @click="menuMobile = false"
                                    class="flex-1 rounded-full border px-4 py-2.5 text-center text-sm font-medium transition-colors duration-300 ease-out"
                                    :class="modeGlass ? 'border-white/15 bg-white/10 text-white hover:bg-white/18' : 'border-stone-900/[0.08] bg-stone-100/80 text-stone-800 hover:bg-stone-200/70'"
                                >
                                    Keranjang (<span data-cart-badge>{{ $jumlahUnitKeranjang }}</span>)
                                </a>
                            @endif
                        </div>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button
                                type="submit"
                                class="w-full rounded-full border px-4 py-2.5 text-sm font-medium transition-colors duration-300 ease-out"
                                :class="modeGlass ? 'border-rose-400/20 bg-rose-500/15 text-rose-200 hover:bg-rose-500/25' : 'border-red-200 bg-red-50/70 text-red-700 hover:bg-red-100/70'"
                            >
                                Keluar
                            </button>
                        </form>
                    @else
                        <div class="flex items-center gap-2.5">
                            <a
                                href="{{ route('login') }}"
                                @click="menuMobile = false"
                                class="flex-1 rounded-full border px-4 py-2.5 text-center text-sm font-medium transition-colors duration-300 ease-out"
                                :class="modeGlass ? 'border-white/15 bg-white/10 text-white hover:bg-white/18' : 'border-stone-900/[0.08] bg-stone-100/80 text-stone-800 hover:bg-stone-200/70'"
                            >
                                Masuk
                            </a>
                            <a
                                href="{{ route('register') }}"
                                @click="menuMobile = false"
                                class="flex-1 rounded-full px-4 py-2.5 text-center text-sm font-semibold transition-colors duration-300 ease-out"
                                :class="modeGlass ? 'bg-white text-neutral-950 hover:bg-white/90' : 'bg-emerald-900 text-white hover:bg-emerald-800'"
                            >
                                Daftar
                            </a>
                        </div>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <x-notifikasi />

    @yield('hero')

    @hasSection('konten_penuh')
        <main>
            @yield('konten_penuh')
        </main>
    @else
        <main class="min-h-[calc(100vh-14rem)] bg-[#F6F8F5]">
            <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-10 lg:px-8">
                @yield('konten')
            </div>
        </main>
    @endif

    {{-- Footer kontak & informasi toko --}}
    <footer id="kontak" class="border-t border-zinc-200 bg-white pb-20 md:pb-0">
        <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                <div class="lg:col-span-2">
                    <a href="{{ route('beranda') }}" class="inline-block">
                        <x-brand-logo variant="full" class="h-16 w-auto sm:h-20" />
                    </a>
                    <p class="mt-3.5 max-w-md text-sm leading-relaxed text-zinc-600">
                        Penyewaan perlengkapan outdoor terawat dengan stok harian yang transparan, pemesanan online praktis, dan pengambilan langsung di toko.
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Operasional Toko</p>
                    <ul class="mt-3 space-y-2 text-sm text-zinc-600">
                        <li>Ambil &amp; kembali langsung di toko</li>
                        <li>Setiap hari, 08.00 &ndash; 21.00 WIB</li>
                        <li>Wajib jaminan KTP fisik asli</li>
                    </ul>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Kontak</p>
                    <ul class="mt-3 space-y-2 text-sm text-zinc-600">
                        <li>halo@rimbacamp.id</li>
                        <li class="tabular-nums">+62 812-3456-7890</li>
                    </ul>
                </div>
            </div>

            <div class="mt-10 flex flex-col items-start justify-between gap-2 border-t border-zinc-200/80 pt-6 text-xs text-zinc-500 sm:flex-row sm:items-center">
                <p>&copy; {{ now()->year }} RimbaCamp. Seluruh hak cipta dilindungi.</p>
                <p>Layanan Self-Pickup &middot; Jaminan KTP Asli</p>
            </div>
        </div>
    </footer>

    {{-- Floating Icon-Only Slim Dock bergaya iOS Liquid Glass --}}
    @unless (request()->is('pelanggan/checkout*'))
    @php
        $pelangganLoginMobile = $penggunaAktif && $penggunaAktif->peran === 'pelanggan';
        $aktifKatalogMobile = request()->routeIs('beranda') || request()->routeIs('alat.detail') || request()->routeIs('paket.detail');
        $aktifKeranjangMobile = request()->routeIs('keranjang.*');
        $aktifSewaSayaMobile = request()->routeIs('pelanggan.sewa-saya');
        $aktifProfilMobile = request()->routeIs('pelanggan.profil.*');
        $labelKeranjangMobile = $penggunaAktif && $penggunaAktif->peran !== 'pelanggan' ? 'Panel' : 'Keranjang';
    @endphp
    <nav
        data-mobile-dock
        class="nav-bawah-kapsul fixed bottom-2 left-1/2 z-50 flex w-fit max-w-[calc(100vw-2rem)] -translate-x-1/2 transform-gpu items-center gap-1.5 rounded-full border border-white/55 bg-white/40 p-1.5 shadow-[inset_0_1px_1px_rgba(255,255,255,0.75),inset_0_-1px_1px_rgba(15,23,42,0.05),0_10px_30px_rgba(15,23,42,0.12)] backdrop-blur-2xl backdrop-saturate-[180%] transition-[transform,opacity] duration-250 ease-out md:hidden"
        aria-label="Navigasi Mobile"
    >
        <a
            href="{{ route('beranda') }}#katalog"
            aria-label="Katalog"
            title="Katalog"
            @if ($aktifKatalogMobile) aria-current="page" @endif
            @class([
                'relative inline-flex h-11 w-[52px] transform-gpu items-center justify-center rounded-full transition-[transform,background-color,color] duration-200 ease-out active:scale-90',
                'bg-emerald-900/15 text-emerald-950 shadow-[inset_0_1px_0_rgba(255,255,255,0.5)]' => $aktifKatalogMobile,
                'text-stone-700/80 hover:bg-white/35 hover:text-stone-950' => ! $aktifKatalogMobile,
            ])
        >
            <x-ikon nama="katalog" :kelas="$aktifKatalogMobile ? 'h-[22px] w-[22px] stroke-[2.1]' : 'h-[22px] w-[22px] stroke-[1.7]'" />
            <span class="sr-only">Katalog</span>
        </a>

        <a
            href="{{ $tujuanKeranjang }}"
            aria-label="{{ $labelKeranjangMobile }}"
            title="{{ $labelKeranjangMobile }}"
            @if ($aktifKeranjangMobile) aria-current="page" @endif
            @class([
                'relative inline-flex h-11 w-[52px] transform-gpu items-center justify-center rounded-full transition-[transform,background-color,color] duration-200 ease-out active:scale-90',
                'bg-emerald-900/15 text-emerald-950 shadow-[inset_0_1px_0_rgba(255,255,255,0.5)]' => $aktifKeranjangMobile,
                'text-stone-700/80 hover:bg-white/35 hover:text-stone-950' => ! $aktifKeranjangMobile,
            ])
        >
            <x-ikon nama="keranjang" :kelas="$aktifKeranjangMobile ? 'h-[22px] w-[22px] stroke-[2.1]' : 'h-[22px] w-[22px] stroke-[1.7]'" />
            <span
                @if ($adalahPelangganAtauTamu) data-cart-badge data-cart-badge-hide-zero @endif
                @class([
                    'absolute right-2 top-1.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-emerald-700 px-1 text-[10px] font-semibold leading-none text-white ring-2 ring-white/80 tabular-nums',
                    'hidden' => $jumlahKeranjang <= 0,
                ])
            >
                {{ $jumlahKeranjang }}
            </span>
            <span class="sr-only">{{ $labelKeranjangMobile }}</span>
        </a>

        @if ($pelangganLoginMobile)
            <a
                href="{{ route('pelanggan.sewa-saya') }}"
                aria-label="Sewa Saya"
                title="Sewa Saya"
                @if ($aktifSewaSayaMobile) aria-current="page" @endif
                @class([
                    'relative inline-flex h-11 w-[52px] transform-gpu items-center justify-center rounded-full transition-[transform,background-color,color] duration-200 ease-out active:scale-90',
                    'bg-emerald-900/15 text-emerald-950 shadow-[inset_0_1px_0_rgba(255,255,255,0.5)]' => $aktifSewaSayaMobile,
                    'text-stone-700/80 hover:bg-white/35 hover:text-stone-950' => ! $aktifSewaSayaMobile,
                ])
            >
                <x-ikon nama="daftar" :kelas="$aktifSewaSayaMobile ? 'h-[22px] w-[22px] stroke-[2.1]' : 'h-[22px] w-[22px] stroke-[1.7]'" />
                <span class="sr-only">Sewa Saya</span>
            </a>

            <a
                href="{{ route('pelanggan.profil.edit') }}"
                aria-label="Profil"
                title="Profil"
                @if ($aktifProfilMobile) aria-current="page" @endif
                @class([
                    'relative inline-flex h-11 w-[52px] transform-gpu items-center justify-center rounded-full transition-[transform,background-color,color] duration-200 ease-out active:scale-90',
                    'bg-emerald-900/15 text-emerald-950 shadow-[inset_0_1px_0_rgba(255,255,255,0.5)]' => $aktifProfilMobile,
                    'text-stone-700/80 hover:bg-white/35 hover:text-stone-950' => ! $aktifProfilMobile,
                ])
            >
                <x-ikon nama="pengguna" :kelas="$aktifProfilMobile ? 'h-[22px] w-[22px] stroke-[2.1]' : 'h-[22px] w-[22px] stroke-[1.7]'" />
                <span class="sr-only">Profil</span>
            </a>
        @elseif ($penggunaAktif)
            @php
                $tujuanAkunMobile = $penggunaAktif->peran === 'admin'
                    ? route('admin.dashboard')
                    : route('petugas.antrean');
            @endphp
            <a
                href="{{ $tujuanAkunMobile }}"
                aria-label="Dashboard"
                title="Dashboard"
                class="relative inline-flex h-11 w-[52px] transform-gpu items-center justify-center rounded-full text-stone-700/80 transition-[transform,background-color,color] duration-200 ease-out hover:bg-white/35 hover:text-stone-950 active:scale-90"
            >
                <x-ikon nama="daftar" kelas="h-[22px] w-[22px] stroke-[1.7]" />
                <span class="sr-only">Dashboard</span>
            </a>
        @else
            <a
                href="{{ route('login') }}"
                aria-label="Masuk"
                title="Masuk"
                class="relative inline-flex h-11 w-[52px] transform-gpu items-center justify-center rounded-full text-stone-700/80 transition-[transform,background-color,color] duration-200 ease-out hover:bg-white/35 hover:text-stone-950 active:scale-90"
            >
                <x-ikon nama="pengguna" kelas="h-[22px] w-[22px] stroke-[1.7]" />
                <span class="sr-only">Masuk</span>
            </a>
        @endif
    </nav>
    @endunless

    @include('partials.kompres-gambar')
    @stack('skrip')
</body>
</html>
