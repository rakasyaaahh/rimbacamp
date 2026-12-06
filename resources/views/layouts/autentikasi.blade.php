<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F6F8F5]">
<head>
    @include('partials.kepala')
</head>
<body class="min-h-full overflow-x-clip bg-[#F6F8F5] font-sans text-[#102A1B] antialiased">
    <x-notifikasi :sembunyikanValidasi="View::hasSection('validasi_inline')" />
    <div class="flex min-h-screen flex-col lg:flex-row">
        {{-- Panel kiri: kartu visual outdoor bergaya Material 3 (desktop) --}}
        <aside class="hidden lg:flex lg:w-[48%] lg:p-4 xl:w-[46%] xl:p-5">
            <div class="m3-auth-enter relative flex w-full flex-col justify-between overflow-hidden rounded-[28px] bg-[#0B1F14] p-10 shadow-[0_24px_48px_-20px_rgba(12,42,24,0.28)] ring-1 ring-[#14532D]/10 xl:p-12">
                <img
                    src="https://images.unsplash.com/photo-1760715143101-74df20342df3?auto=format&fit=crop&w=1400&q=80"
                    alt="Tenda camping di lembah pegunungan saat pagi hari"
                    class="pointer-events-none absolute inset-0 h-full w-full object-cover object-center"
                >
                {{-- Scrim gradien lembut agar teks & tombol navigasi tetap tajam --}}
                <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#07150D]/88 via-[#0A1F13]/32 to-[#07150D]/42"></div>
                <div class="pointer-events-none absolute inset-x-0 bottom-0 h-1/2 bg-gradient-to-t from-[#06130B]/70 to-transparent"></div>

                {{-- Header panel visual: logo RimbaCamp + pill kembali ke Beranda --}}
                <div class="relative z-10 flex items-center justify-between gap-4">
                    <a
                        href="{{ route('beranda') }}"
                        class="inline-flex items-center rounded-full px-1 py-1 transition-opacity duration-200 hover:opacity-90"
                    >
                        <x-brand-logo variant="horizontal" terang />
                    </a>

                    <a
                        href="{{ route('beranda') }}"
                        class="group inline-flex transform-gpu items-center gap-1.5 rounded-full border border-emerald-100/20 bg-[#0C2215]/48 px-3.5 py-1.5 text-xs font-medium text-emerald-50 backdrop-blur-md transition-[background-color,transform] duration-200 ease-out hover:bg-[#143723]/72 active:scale-95"
                    >
                        <x-ikon nama="panah-kiri" kelas="h-3.5 w-3.5 transform-gpu transition-transform duration-200 ease-out group-hover:-translate-x-0.5" />
                        <span>Beranda</span>
                    </a>
                </div>

                {{-- Teks narasi di sisi bawah kartu visual --}}
                <div class="relative z-10 max-w-md">
                    <span class="inline-flex items-center gap-2 rounded-full border border-emerald-200/20 bg-[#0C2416]/50 px-3 py-1 text-[11px] font-medium tracking-wide text-emerald-100 backdrop-blur-md">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                        @yield('panel_badge', 'Sewa Perlengkapan Outdoor')
                    </span>
                    <h2 class="mt-4 text-3xl font-semibold leading-[1.2] tracking-tight text-white">
                        @yield('panel_judul', 'Siapkan perjalanan Anda, kami siapkan perlengkapannya.')
                    </h2>
                    <p class="mt-3 text-sm leading-relaxed text-emerald-50/85">
                        @yield('panel_deskripsi', 'Cek ketersediaan stok harian secara langsung, pesan online, lalu ambil perlengkapan langsung di toko.')
                    </p>
                </div>
            </div>
        </aside>

        {{-- Panel kanan: area bertekstur topografi halus + kartu form Material 3 + footer --}}
        <main class="relative flex min-w-0 flex-1 flex-col justify-between overflow-x-clip px-5 py-6 sm:px-10 sm:py-8 lg:px-12">
            {{-- Pola SVG garis kontur peta topografi gunung halus (opasitas ~4%) --}}
            <svg
                aria-hidden="true"
                class="pointer-events-none absolute inset-0 h-full w-full text-[#14532D] opacity-[0.045]"
                xmlns="http://www.w3.org/2000/svg"
            >
                <defs>
                    <pattern id="rimba-topo-pattern" width="420" height="420" patternUnits="userSpaceOnUse">
                        <g fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round">
                            <path d="M-40 90 C 30 35, 115 20, 175 68 C 235 116, 295 100, 365 55 C 405 30, 440 45, 460 90" />
                            <path d="M-40 135 C 40 85, 115 72, 172 112 C 232 154, 302 144, 372 98 C 412 72, 442 88, 460 135" />
                            <path d="M-40 185 C 45 140, 118 132, 176 164 C 238 198, 308 192, 378 148 C 416 124, 445 138, 460 185" />
                            <path d="M-40 245 C 38 205, 128 212, 192 246 C 258 280, 330 264, 392 222 C 424 200, 446 210, 460 245" />
                            <path d="M-40 310 C 48 275, 134 282, 204 316 C 272 348, 342 332, 404 292 C 430 275, 448 282, 460 310" />
                            <path d="M-40 375 C 52 342, 142 350, 212 380 C 282 410, 352 396, 412 360 C 434 346, 448 352, 460 375" />
                            <path d="M78 82 C 115 58, 165 62, 184 94 C 202 124, 172 158, 124 154 C 76 150, 48 102, 78 82 Z" />
                            <path d="M104 96 C 126 84, 154 88, 162 106 C 170 124, 148 138, 124 134 C 100 130, 88 106, 104 96 Z" />
                            <path d="M258 276 C 296 248, 354 252, 374 288 C 394 324, 358 362, 308 358 C 258 354, 224 302, 258 276 Z" />
                            <path d="M286 292 C 308 276, 340 280, 350 300 C 360 320, 338 338, 312 334 C 286 330, 268 304, 286 292 Z" />
                        </g>
                    </pattern>
                </defs>
                <rect width="100%" height="100%" fill="url(#rimba-topo-pattern)" />
            </svg>

            {{-- Header ringkas di layar mobile --}}
            <div class="relative z-10 mx-auto mb-4 flex w-full @yield('lebar_form', 'max-w-[440px]') items-center justify-between gap-3 lg:hidden">
                <a href="{{ route('beranda') }}" class="inline-flex items-center">
                    <x-brand-logo variant="horizontal" />
                </a>
                <a
                    href="{{ route('beranda') }}"
                    class="inline-flex transform-gpu items-center gap-1.5 rounded-full bg-[#E5EFE8] px-3.5 py-1.5 text-xs font-medium text-[#133A22] transition-[background-color,transform] duration-200 ease-out hover:bg-[#D7EFE0] active:scale-95"
                >
                    <x-ikon nama="panah-kiri" kelas="h-3.5 w-3.5" />
                    <span>Beranda</span>
                </a>
            </div>

            {{-- Kartu form Elevated Tonal Surface --}}
            <div class="m3-auth-enter-delay relative z-10 mx-auto my-auto w-full @yield('lebar_form', 'max-w-[440px]') py-2">
                <div class="rounded-[28px] border border-emerald-950/[0.06] bg-white/95 p-7 shadow-[0_8px_30px_rgb(15,40,25,0.04)] backdrop-blur-sm sm:p-10">
                    @yield('konten')
                </div>
            </div>

            {{-- Footer jangkar visual bawah --}}
            <footer class="relative z-10 pt-5 text-center text-xs text-stone-400">
                &copy; {{ now()->year }} RimbaCamp &middot; Penyewaan Perlengkapan Outdoor
            </footer>
        </main>
    </div>
    @include('partials.kompres-gambar')
</body>
</html>
