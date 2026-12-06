<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F6F8F5]">
<head>
    @include('partials.kepala')
</head>
<body class="min-h-full overflow-x-clip bg-[#F6F8F5] font-sans text-[#102A1B] antialiased">
    @php
        $pengguna = auth()->user();
        $adalahAdmin = $pengguna->peran === 'admin';
        $adalahPetugas = in_array($pengguna->peran, ['petugas', 'admin'], true);

        $grupArea = $adalahAdmin ? 'Admin' : ($adalahPetugas ? 'Petugas' : 'Pelanggan');
        $jumlahUnitKeranjangDashboard = ! $adalahPetugas ? \App\Http\Controllers\KeranjangController::totalUnit() : 0;
        $notifPesananData = $notifikasiPesanan ?? ['count' => 0, 'items' => []];
        $jumlahPesananMasuk = (int) ($notifPesananData['count'] ?? 0);
        $daftarPesananMasuk = $notifPesananData['items'] ?? [];

        $daftarMenuAdmin = [
            ['label' => 'Dashboard Admin', 'ikon' => 'grafik', 'url' => route('admin.dashboard'), 'aktif' => request()->routeIs('admin.dashboard')],
            ['label' => 'Kategori Alat', 'ikon' => 'tag', 'url' => route('admin.kategori.index'), 'aktif' => request()->routeIs('admin.kategori.*')],
            ['label' => 'Kelola Katalog Alat', 'ikon' => 'tenda', 'url' => route('admin.alat.index'), 'aktif' => request()->routeIs('admin.alat.*')],
            ['label' => 'Paket Sewa', 'ikon' => 'paket', 'url' => route('admin.paket.index'), 'aktif' => request()->routeIs('admin.paket.*')],
            ['label' => 'Metode Pembayaran', 'ikon' => 'kartu', 'url' => route('admin.metode-pembayaran.index'), 'aktif' => request()->routeIs('admin.metode-pembayaran.*')],
            ['label' => 'Kelola Denda', 'ikon' => 'uang', 'url' => route('admin.denda.index'), 'aktif' => request()->routeIs('admin.denda.*')],
            ['label' => 'Manajemen Pengguna', 'ikon' => 'pengguna', 'url' => route('admin.pengguna.index'), 'aktif' => request()->routeIs('admin.pengguna.*')],
            ['label' => 'Laporan Transaksi', 'ikon' => 'laporan', 'url' => route('admin.laporan.index'), 'aktif' => request()->routeIs('admin.laporan.*')],
        ];

        $daftarMenu = $adalahPetugas
            ? [
                ['label' => 'Antrean Pesanan', 'ikon' => 'kotak-masuk', 'url' => route('petugas.antrean'), 'aktif' => request()->routeIs('petugas.antrean') || request()->routeIs('petugas.verifikasi.*'), 'badge_notif' => $jumlahPesananMasuk],
                ['label' => 'Input Pesanan Offline', 'ikon' => 'tambah', 'url' => route('petugas.offline.create'), 'aktif' => request()->routeIs('petugas.offline.*')],
            ]
            : [
                ['label' => 'Sewa Saya', 'ikon' => 'daftar', 'url' => route('pelanggan.sewa-saya'), 'aktif' => request()->routeIs('pelanggan.sewa-saya')],
                ['label' => 'Keranjang Sewa', 'ikon' => 'keranjang', 'url' => route('keranjang.index'), 'aktif' => request()->routeIs('keranjang.*'), 'badge_cart' => $jumlahUnitKeranjangDashboard],
                ['label' => 'Akun & Profil', 'ikon' => 'pengguna', 'url' => route('pelanggan.profil.edit'), 'aktif' => request()->routeIs('pelanggan.profil.*')],
                ['label' => 'Katalog Alat', 'ikon' => 'katalog', 'url' => route('beranda'), 'aktif' => false],
            ];

        $tanggalHariIni = now('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y');
        $inisialPengguna = strtoupper(mb_substr(trim($pengguna->nama_lengkap), 0, 1));
    @endphp

    {{-- Latar gelap sidebar mobile --}}
    <div id="latar-sidebar" class="fixed inset-0 z-40 hidden bg-[#07150D]/40 backdrop-blur-xs lg:hidden" onclick="alihkanSidebar()"></div>

    {{-- Sidebar kiri bergaya Material You minimalis (Pelanggan, Petugas, Admin) --}}
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 flex w-[268px] -translate-x-full flex-col border-r border-emerald-950/[0.08] bg-white transition-transform duration-250 ease-out lg:translate-x-0">
        <div class="flex h-16 items-center justify-between px-5">
            <a href="{{ route('beranda') }}" class="inline-flex items-center rounded-xl px-1 py-1 transition-opacity duration-200 hover:opacity-85">
                <x-brand-logo variant="horizontal" />
            </a>
            <button
                type="button"
                class="inline-flex h-9 w-9 transform-gpu items-center justify-center rounded-full text-[#546C5D] transition-[background-color,color,transform] duration-200 hover:bg-emerald-950/[0.05] hover:text-[#102A1B] active:scale-95 lg:hidden"
                onclick="alihkanSidebar()"
                aria-label="Tutup menu"
            >
                <x-ikon nama="silang" kelas="h-4 w-4" />
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-3.5 py-2.5" aria-label="Navigasi Panel">
            @if ($adalahAdmin)
                <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-[#7A8F82]">Manajemen</p>
                <ul class="mt-2 space-y-1">
                    @foreach ($daftarMenuAdmin as $menuAdmin)
                        <li>
                            <a href="{{ $menuAdmin['url'] }}" @class([
                                'group flex transform-gpu items-center gap-3 rounded-xl px-3.5 py-2.5 text-[13.5px] transition-[background-color,color,transform] duration-200 ease-out active:scale-[0.98]',
                                'bg-emerald-900/10 font-semibold text-emerald-950' => $menuAdmin['aktif'],
                                'font-medium text-[#4A6153] hover:bg-emerald-950/[0.04] hover:text-[#102A1B]' => ! $menuAdmin['aktif'],
                            ])>
                                <x-ikon :nama="$menuAdmin['ikon']" @class([
                                    'h-[18px] w-[18px] shrink-0 transition-colors duration-200',
                                    'text-[#14532D]' => $menuAdmin['aktif'],
                                    'text-[#6E8577] group-hover:text-[#14532D]' => ! $menuAdmin['aktif'],
                                ]) />
                                <span class="truncate">{{ $menuAdmin['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-6 px-3 text-[11px] font-semibold uppercase tracking-wider text-[#7A8F82]">Operasional Toko</p>
            @else
                <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-[#7A8F82]">{{ $adalahPetugas ? 'Operasional Toko' : 'Menu Pelanggan' }}</p>
            @endif

            <ul class="mt-2 space-y-1">
                @foreach ($daftarMenu as $menu)
                    <li>
                        <a href="{{ $menu['url'] }}" @class([
                            'group flex transform-gpu items-center gap-3 rounded-xl px-3.5 py-2.5 text-[13.5px] transition-[background-color,color,transform] duration-200 ease-out active:scale-[0.98]',
                            'bg-emerald-900/10 font-semibold text-emerald-950' => $menu['aktif'],
                            'font-medium text-[#4A6153] hover:bg-emerald-950/[0.04] hover:text-[#102A1B]' => ! $menu['aktif'],
                        ])>
                            <x-ikon :nama="$menu['ikon']" @class([
                                'h-[18px] w-[18px] shrink-0 transition-colors duration-200',
                                'text-[#14532D]' => $menu['aktif'],
                                'text-[#6E8577] group-hover:text-[#14532D]' => ! $menu['aktif'],
                            ]) />
                            <span class="truncate">{{ $menu['label'] }}</span>
                            @if (array_key_exists('badge_notif', $menu))
                                <span
                                    data-order-notif-badge
                                    @class([
                                        'ml-auto inline-flex min-w-5 items-center justify-center rounded-full bg-[#FEF3DC] px-2 py-0.5 text-[11px] font-semibold text-[#854D0E] ring-1 ring-amber-900/10 tabular-nums',
                                        'hidden' => $menu['badge_notif'] <= 0,
                                    ])
                                >
                                    {{ $menu['badge_notif'] }}
                                </span>
                            @elseif (array_key_exists('badge_cart', $menu))
                                <span
                                    data-cart-badge
                                    data-cart-badge-hide-zero
                                    @class([
                                        'ml-auto inline-flex min-w-5 items-center justify-center rounded-full bg-emerald-900/10 px-2 py-0.5 text-[11px] font-semibold text-emerald-950 tabular-nums',
                                        'hidden' => $menu['badge_cart'] <= 0,
                                    ])
                                >
                                    {{ $menu['badge_cart'] }}
                                </span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>

            @if (! $adalahPetugas)
                <div class="mt-6 rounded-xl border border-emerald-900/[0.07] bg-emerald-900/[0.04] p-4">
                    <div class="flex items-center gap-2 text-xs font-semibold text-[#102A1B]">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-lg bg-emerald-900/10 text-[#14532D]">
                            <x-ikon nama="tameng" kelas="h-3.5 w-3.5" />
                        </span>
                        <span>Ketentuan Sewa</span>
                    </div>
                    <ul class="mt-2.5 space-y-1.5 text-xs leading-relaxed text-[#4F6758]">
                        <li>Ambil &amp; kembalikan alat langsung di toko.</li>
                        <li>Wajib serahkan KTP fisik asli sebagai jaminan.</li>
                    </ul>
                </div>
            @endif
        </nav>

        {{-- Blok profil pengguna --}}
        <div class="p-3.5">
            <div class="flex items-center gap-3 rounded-xl border border-emerald-950/[0.06] bg-[#F6F8F5] p-2.5">
                @if (! $adalahPetugas)
                    <a
                        href="{{ route('pelanggan.profil.edit') }}"
                        title="Kelola Akun & Profil"
                        class="group flex min-w-0 flex-1 items-center gap-3 rounded-lg transition-opacity duration-200 hover:opacity-85"
                    >
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#14532D] text-xs font-semibold text-emerald-50">
                            {{ $inisialPengguna }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-semibold text-[#102A1B] group-hover:text-[#14532D]">{{ $pengguna->nama_lengkap }}</p>
                            <p class="truncate text-[11px] capitalize text-[#556E5F]">{{ $pengguna->peran }} &middot; Pengaturan</p>
                        </div>
                    </a>
                @else
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#14532D] text-xs font-semibold text-emerald-50">
                        {{ $inisialPengguna }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-semibold text-[#102A1B]">{{ $pengguna->nama_lengkap }}</p>
                        <p class="truncate text-[11px] capitalize text-[#556E5F]">{{ $pengguna->peran }}</p>
                    </div>
                @endif
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button
                        type="submit"
                        title="Keluar"
                        aria-label="Keluar dari akun"
                        class="inline-flex h-8 w-8 shrink-0 transform-gpu items-center justify-center rounded-full text-[#667D6F] transition-[background-color,color,transform] duration-200 ease-out hover:bg-[#FDEEEC] hover:text-[#B3261E] active:scale-95"
                    >
                        <x-ikon nama="keluar" kelas="h-4 w-4" />
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Area konten utama di atas tonal surface #F6F8F5 --}}
    <div class="min-w-0 overflow-x-clip lg:pl-[268px]">
        {{-- Topbar ringan menyatu dengan surface --}}
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-emerald-950/[0.06] bg-[#F6F8F5]/85 px-4 backdrop-blur-md sm:gap-4 sm:px-8">
            <button
                type="button"
                class="-ml-1 inline-flex h-9 w-9 shrink-0 transform-gpu items-center justify-center rounded-full text-[#243D2D] transition-[background-color,transform] duration-200 hover:bg-emerald-950/[0.06] active:scale-95 lg:hidden"
                onclick="alihkanSidebar()"
                aria-label="Buka menu"
            >
                <x-ikon nama="menu" kelas="h-5 w-5" />
            </button>

            <div class="flex min-w-0 flex-1 items-center gap-2 text-sm">
                <span class="hidden font-medium text-[#6A8072] sm:inline">{{ $grupArea }}</span>
                <span class="hidden text-[#B4C4B9] sm:inline">/</span>
                <h1 class="truncate font-semibold tracking-tight text-[#102A1B]">@yield('judul')</h1>
            </div>

            <div class="flex shrink-0 items-center gap-2.5 sm:gap-3">
                <span class="hidden items-center gap-2 rounded-full bg-white/85 px-3.5 py-1.5 text-xs font-medium text-[#4F6758] ring-1 ring-emerald-950/[0.06] tabular-nums sm:inline-flex">
                    <x-ikon nama="kalender" kelas="h-3.5 w-3.5 text-[#14532D]" />
                    <span>{{ $tanggalHariIni }}</span>
                </span>

                @if ($adalahPetugas)
                    {{-- Ikon Lonceng & Dropdown Notifikasi Pesanan Masuk (Khusus Admin & Petugas) --}}
                    <div
                        class="relative"
                        x-data="{ notifTerbuka: false }"
                        @click.outside="notifTerbuka = false"
                        @keydown.escape.window="notifTerbuka = false"
                        data-order-notif-root
                        data-order-notif-url="{{ route('petugas.notifikasi-pesanan') }}"
                        data-order-notif-initial="{{ $jumlahPesananMasuk }}"
                    >
                        <button
                            type="button"
                            @click="notifTerbuka = !notifTerbuka"
                            :aria-expanded="notifTerbuka"
                            aria-label="Notifikasi pesanan masuk"
                            class="relative inline-flex h-10 w-10 transform-gpu items-center justify-center rounded-full bg-white/90 text-[#183824] ring-1 ring-emerald-950/[0.08] transition-[background-color,color,transform] duration-200 ease-out hover:bg-[#E6F2EA] hover:text-[#14532D] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#14532D]/40 active:scale-95"
                        >
                            <x-ikon nama="lonceng" kelas="h-[19px] w-[19px]" />
                            <span
                                data-order-notif-badge
                                @class([
                                    'absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-[#14532D] px-1.5 text-[10px] font-semibold text-white ring-2 ring-[#F6F8F5] tabular-nums',
                                    'hidden' => $jumlahPesananMasuk <= 0,
                                ])
                            >
                                {{ $jumlahPesananMasuk }}
                            </span>
                        </button>

                        <div
                            x-show="notifTerbuka"
                            x-transition:enter="transition duration-200 ease-out"
                            x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                            x-transition:leave="transition duration-150 ease-in"
                            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                            x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                            x-cloak
                            class="absolute right-0 mt-2.5 w-80 origin-top-right transform-gpu overflow-hidden rounded-2xl border border-emerald-950/[0.08] bg-white shadow-[0_16px_38px_-12px_rgba(15,40,25,0.18)] sm:w-96"
                        >
                            <div class="flex items-center justify-between border-b border-emerald-950/[0.06] bg-[#F7FAF7] px-4 py-3">
                                <div>
                                    <p class="text-sm font-semibold text-[#102A1B]">Pesanan Masuk</p>
                                    <p class="text-[11px] text-[#546C5D]">Menunggu verifikasi petugas</p>
                                </div>
                                <span
                                    data-order-notif-summary
                                    class="rounded-full bg-[#FEF3DC] px-2.5 py-0.5 text-[11px] font-semibold text-[#854D0E] ring-1 ring-amber-900/10 tabular-nums"
                                >
                                    {{ $jumlahPesananMasuk }} menunggu
                                </span>
                            </div>

                            <div class="max-h-80 overflow-y-auto p-2">
                                <div data-order-notif-list class="space-y-1">
                                    @foreach ($daftarPesananMasuk as $itemNotif)
                                        <a
                                            href="{{ $itemNotif['url'] }}"
                                            class="group flex items-start justify-between gap-3 rounded-xl px-3 py-2.5 transition-colors duration-200 hover:bg-[#F3F8F4]"
                                        >
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-2">
                                                    <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-amber-600"></span>
                                                    <p class="truncate text-xs font-semibold text-[#102A1B] group-hover:text-[#14532D]">
                                                        {{ $itemNotif['nama_penyewa'] }}
                                                    </p>
                                                </div>
                                                <p class="mt-0.5 truncate pl-3.5 font-mono text-[11px] text-[#546C5D]">
                                                    {{ $itemNotif['kode_booking'] }} &middot; {{ $itemNotif['waktu_relatif'] }}
                                                </p>
                                            </div>
                                            <span class="shrink-0 text-xs font-semibold text-[#14532D] tabular-nums">
                                                {{ $itemNotif['total_harga'] }}
                                            </span>
                                        </a>
                                    @endforeach
                                </div>

                                <div
                                    data-order-notif-empty
                                    @class([
                                        'flex flex-col items-center justify-center px-4 py-8 text-center',
                                        'hidden' => count($daftarPesananMasuk) > 0,
                                    ])
                                >
                                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-900/[0.06] text-[#14532D]">
                                        <x-ikon nama="cek-lingkaran" kelas="h-5 w-5" />
                                    </span>
                                    <p class="mt-2.5 text-xs font-medium text-[#4F6758]">
                                        Belum ada pesanan baru menunggu verifikasi
                                    </p>
                                </div>
                            </div>

                            <div class="border-t border-emerald-950/[0.06] bg-[#FAFDFB] p-2">
                                <a
                                    href="{{ route('petugas.antrean', ['status' => 'menunggu_acc']) }}"
                                    class="flex w-full items-center justify-center gap-1.5 rounded-xl px-3 py-2 text-xs font-semibold text-[#14532D] transition-colors duration-200 hover:bg-[#E6F2EA]"
                                >
                                    <span>Lihat semua verifikasi</span>
                                    <x-ikon nama="panah-kanan" kelas="h-3.5 w-3.5" />
                                </a>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </header>

        @php
            $sembunyikanDockMobile = request()->routeIs('pelanggan.checkout', 'pelanggan.checkout.*', 'pelanggan.checkout-keranjang', 'pelanggan.checkout-keranjang.*');
        @endphp

        <main @class([
            'mx-auto max-w-6xl px-4 py-5 sm:px-8 sm:py-7 lg:pb-8',
            'pb-10' => $sembunyikanDockMobile,
            'pb-24' => ! $sembunyikanDockMobile,
        ])>
            @yield('konten')
        </main>
    </div>

    <x-notifikasi />

    {{-- Floating Icon-Only Slim Dock bergaya iOS Liquid Glass (Seragam Pelanggan, Petugas, Admin; disembunyikan di halaman checkout) --}}
    @if (! $sembunyikanDockMobile)
    @if ($adalahAdmin)
        @php
            $aktifDashboardMobile = request()->routeIs('admin.dashboard');
            $aktifAntreanMobile = request()->routeIs('petugas.antrean') || request()->routeIs('petugas.verifikasi.*');
            $aktifKatalogAdminMobile = request()->routeIs('admin.alat.*');
            $aktifLaporanMobile = request()->routeIs('admin.laporan.*');
        @endphp
        <nav
            data-mobile-dock
            class="nav-bawah-kapsul fixed bottom-[max(0.75rem,env(safe-area-inset-bottom))] left-1/2 z-30 flex w-fit max-w-[calc(100vw-2rem)] -translate-x-1/2 transform-gpu items-center gap-1.5 rounded-full border border-white/55 bg-white/40 p-1.5 shadow-[inset_0_1px_1px_rgba(255,255,255,0.75),inset_0_-1px_1px_rgba(15,23,42,0.05),0_10px_30px_rgba(15,23,42,0.12)] backdrop-blur-2xl backdrop-saturate-[180%] transition-[transform,opacity] duration-250 ease-out lg:hidden"
            aria-label="Navigasi Admin Mobile"
        >
            <a
                href="{{ route('admin.dashboard') }}"
                aria-label="Dashboard Admin"
                title="Dashboard Admin"
                @if ($aktifDashboardMobile) aria-current="page" @endif
                @class([
                    'relative inline-flex h-11 w-[52px] transform-gpu items-center justify-center rounded-full transition-[transform,background-color,color] duration-200 ease-out active:scale-90',
                    'bg-emerald-900/15 text-emerald-950 shadow-[inset_0_1px_0_rgba(255,255,255,0.5)]' => $aktifDashboardMobile,
                    'text-stone-700/80 hover:bg-white/35 hover:text-stone-950' => ! $aktifDashboardMobile,
                ])
            >
                <x-ikon nama="grafik" :kelas="$aktifDashboardMobile ? 'h-[22px] w-[22px] stroke-[2.1]' : 'h-[22px] w-[22px] stroke-[1.7]'" />
                <span class="sr-only">Dashboard</span>
            </a>

            <a
                href="{{ route('petugas.antrean') }}"
                aria-label="Antrean Pesanan"
                title="Antrean Pesanan"
                @if ($aktifAntreanMobile) aria-current="page" @endif
                @class([
                    'relative inline-flex h-11 w-[52px] transform-gpu items-center justify-center rounded-full transition-[transform,background-color,color] duration-200 ease-out active:scale-90',
                    'bg-emerald-900/15 text-emerald-950 shadow-[inset_0_1px_0_rgba(255,255,255,0.5)]' => $aktifAntreanMobile,
                    'text-stone-700/80 hover:bg-white/35 hover:text-stone-950' => ! $aktifAntreanMobile,
                ])
            >
                <x-ikon nama="kotak-masuk" :kelas="$aktifAntreanMobile ? 'h-[22px] w-[22px] stroke-[2.1]' : 'h-[22px] w-[22px] stroke-[1.7]'" />
                <span
                    data-order-notif-badge
                    @class([
                        'absolute right-2 top-1.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-amber-600 px-1 text-[10px] font-semibold leading-none text-white ring-2 ring-white/80 tabular-nums',
                        'hidden' => $jumlahPesananMasuk <= 0,
                    ])
                >
                    {{ $jumlahPesananMasuk }}
                </span>
                <span class="sr-only">Antrean Pesanan</span>
            </a>

            <a
                href="{{ route('admin.alat.index') }}"
                aria-label="Kelola Katalog"
                title="Kelola Katalog"
                @if ($aktifKatalogAdminMobile) aria-current="page" @endif
                @class([
                    'relative inline-flex h-11 w-[52px] transform-gpu items-center justify-center rounded-full transition-[transform,background-color,color] duration-200 ease-out active:scale-90',
                    'bg-emerald-900/15 text-emerald-950 shadow-[inset_0_1px_0_rgba(255,255,255,0.5)]' => $aktifKatalogAdminMobile,
                    'text-stone-700/80 hover:bg-white/35 hover:text-stone-950' => ! $aktifKatalogAdminMobile,
                ])
            >
                <x-ikon nama="tenda" :kelas="$aktifKatalogAdminMobile ? 'h-[22px] w-[22px] stroke-[2.1]' : 'h-[22px] w-[22px] stroke-[1.7]'" />
                <span class="sr-only">Kelola Katalog</span>
            </a>

            <a
                href="{{ route('admin.laporan.index') }}"
                aria-label="Laporan Transaksi"
                title="Laporan Transaksi"
                @if ($aktifLaporanMobile) aria-current="page" @endif
                @class([
                    'relative inline-flex h-11 w-[52px] transform-gpu items-center justify-center rounded-full transition-[transform,background-color,color] duration-200 ease-out active:scale-90',
                    'bg-emerald-900/15 text-emerald-950 shadow-[inset_0_1px_0_rgba(255,255,255,0.5)]' => $aktifLaporanMobile,
                    'text-stone-700/80 hover:bg-white/35 hover:text-stone-950' => ! $aktifLaporanMobile,
                ])
            >
                <x-ikon nama="laporan" :kelas="$aktifLaporanMobile ? 'h-[22px] w-[22px] stroke-[2.1]' : 'h-[22px] w-[22px] stroke-[1.7]'" />
                <span class="sr-only">Laporan Transaksi</span>
            </a>
        </nav>
    @elseif ($adalahPetugas)
        @php
            $statusAntreanSaatIni = request()->query('status');
            $aktifRingkasanPetugas = request()->routeIs('petugas.antrean') && ! filled($statusAntreanSaatIni);
            $aktifAntreanPetugas = (request()->routeIs('petugas.antrean') && $statusAntreanSaatIni === 'menunggu_acc') || request()->routeIs('petugas.verifikasi.*');
            $aktifOfflinePetugas = request()->routeIs('petugas.offline.*');
            $aktifPengembalianPetugas = request()->routeIs('petugas.antrean') && $statusAntreanSaatIni === 'sedang_disewa';
        @endphp
        <nav
            data-mobile-dock
            class="nav-bawah-kapsul fixed bottom-[max(0.75rem,env(safe-area-inset-bottom))] left-1/2 z-30 flex w-fit max-w-[calc(100vw-2rem)] -translate-x-1/2 transform-gpu items-center gap-1.5 rounded-full border border-white/55 bg-white/40 p-1.5 shadow-[inset_0_1px_1px_rgba(255,255,255,0.75),inset_0_-1px_1px_rgba(15,23,42,0.05),0_10px_30px_rgba(15,23,42,0.12)] backdrop-blur-2xl backdrop-saturate-[180%] transition-[transform,opacity] duration-250 ease-out lg:hidden"
            aria-label="Navigasi Petugas Mobile"
        >
            <a
                href="{{ route('petugas.antrean') }}"
                aria-label="Ringkasan"
                title="Ringkasan"
                @if ($aktifRingkasanPetugas) aria-current="page" @endif
                @class([
                    'relative inline-flex h-11 w-[52px] transform-gpu items-center justify-center rounded-full transition-[transform,background-color,color] duration-200 ease-out active:scale-90',
                    'bg-emerald-900/15 text-emerald-950 shadow-[inset_0_1px_0_rgba(255,255,255,0.5)]' => $aktifRingkasanPetugas,
                    'text-stone-700/80 hover:bg-white/35 hover:text-stone-950' => ! $aktifRingkasanPetugas,
                ])
            >
                <x-ikon nama="grafik" :kelas="$aktifRingkasanPetugas ? 'h-[22px] w-[22px] stroke-[2.1]' : 'h-[22px] w-[22px] stroke-[1.7]'" />
                <span class="sr-only">Ringkasan</span>
            </a>

            <a
                href="{{ route('petugas.antrean', ['status' => 'menunggu_acc']) }}"
                aria-label="Antrean Pesanan"
                title="Antrean Pesanan"
                @if ($aktifAntreanPetugas) aria-current="page" @endif
                @class([
                    'relative inline-flex h-11 w-[52px] transform-gpu items-center justify-center rounded-full transition-[transform,background-color,color] duration-200 ease-out active:scale-90',
                    'bg-emerald-900/15 text-emerald-950 shadow-[inset_0_1px_0_rgba(255,255,255,0.5)]' => $aktifAntreanPetugas,
                    'text-stone-700/80 hover:bg-white/35 hover:text-stone-950' => ! $aktifAntreanPetugas,
                ])
            >
                <x-ikon nama="kotak-masuk" :kelas="$aktifAntreanPetugas ? 'h-[22px] w-[22px] stroke-[2.1]' : 'h-[22px] w-[22px] stroke-[1.7]'" />
                <span
                    data-order-notif-badge
                    @class([
                        'absolute right-2 top-1.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-amber-600 px-1 text-[10px] font-semibold leading-none text-white ring-2 ring-white/80 tabular-nums',
                        'hidden' => $jumlahPesananMasuk <= 0,
                    ])
                >
                    {{ $jumlahPesananMasuk }}
                </span>
                <span class="sr-only">Antrean Pesanan</span>
            </a>

            <a
                href="{{ route('petugas.offline.create') }}"
                aria-label="Input Offline"
                title="Input Offline"
                @if ($aktifOfflinePetugas) aria-current="page" @endif
                @class([
                    'relative inline-flex h-11 w-[52px] transform-gpu items-center justify-center rounded-full transition-[transform,background-color,color] duration-200 ease-out active:scale-90',
                    'bg-emerald-900/15 text-emerald-950 shadow-[inset_0_1px_0_rgba(255,255,255,0.5)]' => $aktifOfflinePetugas,
                    'text-stone-700/80 hover:bg-white/35 hover:text-stone-950' => ! $aktifOfflinePetugas,
                ])
            >
                <x-ikon nama="tambah" :kelas="$aktifOfflinePetugas ? 'h-[22px] w-[22px] stroke-[2.1]' : 'h-[22px] w-[22px] stroke-[1.7]'" />
                <span class="sr-only">Input Offline</span>
            </a>

            <a
                href="{{ route('petugas.antrean', ['status' => 'sedang_disewa']) }}"
                aria-label="Pengembalian"
                title="Pengembalian"
                @if ($aktifPengembalianPetugas) aria-current="page" @endif
                @class([
                    'relative inline-flex h-11 w-[52px] transform-gpu items-center justify-center rounded-full transition-[transform,background-color,color] duration-200 ease-out active:scale-90',
                    'bg-emerald-900/15 text-emerald-950 shadow-[inset_0_1px_0_rgba(255,255,255,0.5)]' => $aktifPengembalianPetugas,
                    'text-stone-700/80 hover:bg-white/35 hover:text-stone-950' => ! $aktifPengembalianPetugas,
                ])
            >
                <x-ikon nama="kembali" :kelas="$aktifPengembalianPetugas ? 'h-[22px] w-[22px] stroke-[2.1]' : 'h-[22px] w-[22px] stroke-[1.7]'" />
                <span class="sr-only">Pengembalian</span>
            </a>
        </nav>
    @else
        {{-- Floating Icon-Only Slim Dock Pelanggan --}}
        @php
            $aktifSewaSayaMobile = request()->routeIs('pelanggan.sewa-saya');
            $aktifKeranjangMobile = request()->routeIs('keranjang.*');
            $aktifProfilMobile = request()->routeIs('pelanggan.profil.*');
        @endphp
        <nav
            data-mobile-dock
            class="nav-bawah-kapsul fixed bottom-[max(0.75rem,env(safe-area-inset-bottom))] left-1/2 z-30 flex w-fit max-w-[calc(100vw-2rem)] -translate-x-1/2 transform-gpu items-center gap-1.5 rounded-full border border-white/55 bg-white/40 p-1.5 shadow-[inset_0_1px_1px_rgba(255,255,255,0.75),inset_0_-1px_1px_rgba(15,23,42,0.05),0_10px_30px_rgba(15,23,42,0.12)] backdrop-blur-2xl backdrop-saturate-[180%] transition-[transform,opacity] duration-250 ease-out lg:hidden"
            aria-label="Navigasi Pelanggan Mobile"
        >
            <a
                href="{{ route('beranda') }}#katalog"
                aria-label="Katalog"
                title="Katalog"
                class="relative inline-flex h-11 w-[52px] transform-gpu items-center justify-center rounded-full text-stone-700/80 transition-[transform,background-color,color] duration-200 ease-out hover:bg-white/35 hover:text-stone-950 active:scale-90"
            >
                <x-ikon nama="katalog" kelas="h-[22px] w-[22px] stroke-[1.7]" />
                <span class="sr-only">Katalog</span>
            </a>

            <a
                href="{{ route('keranjang.index') }}"
                aria-label="Keranjang"
                title="Keranjang"
                @if ($aktifKeranjangMobile) aria-current="page" @endif
                @class([
                    'relative inline-flex h-11 w-[52px] transform-gpu items-center justify-center rounded-full transition-[transform,background-color,color] duration-200 ease-out active:scale-90',
                    'bg-emerald-900/15 text-emerald-950 shadow-[inset_0_1px_0_rgba(255,255,255,0.5)]' => $aktifKeranjangMobile,
                    'text-stone-700/80 hover:bg-white/35 hover:text-stone-950' => ! $aktifKeranjangMobile,
                ])
            >
                <x-ikon nama="keranjang" :kelas="$aktifKeranjangMobile ? 'h-[22px] w-[22px] stroke-[2.1]' : 'h-[22px] w-[22px] stroke-[1.7]'" />
                <span
                    data-cart-badge
                    data-cart-badge-hide-zero
                    @class([
                        'absolute right-2 top-1.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-emerald-700 px-1 text-[10px] font-semibold leading-none text-white ring-2 ring-white/80 tabular-nums',
                        'hidden' => $jumlahUnitKeranjangDashboard <= 0,
                    ])
                >
                    {{ $jumlahUnitKeranjangDashboard }}
                </span>
                <span class="sr-only">Keranjang</span>
            </a>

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
        </nav>
    @endif
    @endif

    <script>
        function alihkanSidebar() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
            document.getElementById('latar-sidebar').classList.toggle('hidden');
        }
    </script>
    @include('partials.kompres-gambar')
    @stack('skrip')
</body>
</html>
