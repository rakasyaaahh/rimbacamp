@extends('layouts.autentikasi')

@section('judul', 'Masuk')
@section('validasi_inline', '1')

@section('konten')
<div>
    {{-- Jangkar visual atas: logo mark RimbaCamp dalam wadah tonal hijau lembut --}}
    <div class="mb-5 inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-900/5 p-2 ring-1 ring-emerald-950/[0.06]">
        <x-brand-logo variant="mark" class="h-6 w-auto" />
    </div>

    <h1 class="text-[25px] font-semibold tracking-tight text-[#102A1B] sm:text-[26px]">Masuk ke RimbaCamp</h1>
    <p class="mt-1.5 text-sm leading-relaxed text-[#4F6758]">Kelola penyewaan dan status pesanan perlengkapan Anda.</p>
</div>

<form action="{{ route('login.proses') }}" method="POST" class="mt-7 space-y-4">
    @csrf
    <div>
        <label for="email" class="mb-2 block text-xs font-semibold tracking-wide text-[#243D2D]">Email</label>
        <div class="group relative">
            <span class="pointer-events-none absolute inset-y-0 left-3.5 my-auto inline-flex h-5 w-5 items-center justify-center text-[#6A8072] transition-colors duration-200 group-focus-within:text-[#14532D]">
                <x-ikon nama="surat" kelas="h-[18px] w-[18px]" />
            </span>
            <input
                type="email"
                id="email"
                name="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="email"
                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                @class([
                    'm3-input-auth pl-11',
                    'm3-input-auth-error' => $errors->has('email'),
                ])
                placeholder="nama@gmail.com"
            >
        </div>
        @error('email')
            <p class="mt-2 flex items-start gap-1.5 rounded-xl bg-[#FDEEEC] px-3 py-2 text-xs font-medium text-[#8C1D18]">
                <x-ikon nama="peringatan" kelas="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#B3261E]" />
                <span>{{ $message }}</span>
            </p>
        @enderror
    </div>

    <div x-data="{ tampilSandi: false }">
        <label for="password" class="mb-2 block text-xs font-semibold tracking-wide text-[#243D2D]">Kata sandi</label>
        <div class="group relative">
            <span class="pointer-events-none absolute inset-y-0 left-3.5 my-auto inline-flex h-5 w-5 items-center justify-center text-[#6A8072] transition-colors duration-200 group-focus-within:text-[#14532D]">
                <x-ikon nama="gembok" kelas="h-[18px] w-[18px]" />
            </span>
            <input
                type="password"
                :type="tampilSandi ? 'text' : 'password'"
                id="password"
                name="password"
                required
                autocomplete="current-password"
                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                @class([
                    'm3-input-auth pl-11 pr-12',
                    'm3-input-auth-error' => $errors->has('password'),
                ])
                placeholder="Masukkan kata sandi"
            >
            <button
                type="button"
                @click="tampilSandi = !tampilSandi"
                :aria-label="tampilSandi ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                :aria-pressed="tampilSandi"
                class="absolute inset-y-0 right-2 my-auto inline-flex h-9 w-9 transform-gpu items-center justify-center rounded-full text-[#546C5D] transition-[background-color,color,transform] duration-200 ease-out hover:bg-[#E6F1E9] hover:text-[#14532D] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#14532D]/40 active:scale-95"
            >
                <span x-show="!tampilSandi" class="inline-flex">
                    <x-ikon nama="mata" kelas="h-[18px] w-[18px]" />
                </span>
                <span x-show="tampilSandi" x-cloak class="inline-flex">
                    <x-ikon nama="mata-tutup" kelas="h-[18px] w-[18px]" />
                </span>
            </button>
        </div>
        @error('password')
            <p class="mt-2 flex items-start gap-1.5 rounded-xl bg-[#FDEEEC] px-3 py-2 text-xs font-medium text-[#8C1D18]">
                <x-ikon nama="peringatan" kelas="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#B3261E]" />
                <span>{{ $message }}</span>
            </p>
        @enderror
    </div>

    <div class="pt-1.5">
        <button
            type="submit"
            class="group inline-flex w-full transform-gpu items-center justify-center gap-2 rounded-full bg-[#14532D] px-6 py-3.5 text-sm font-semibold text-white shadow-[0_10px_24px_-10px_rgba(20,83,45,0.5)] transition-[background-color,transform,box-shadow] duration-250 ease-out hover:bg-[#0F3F22] hover:shadow-[0_14px_28px_-10px_rgba(20,83,45,0.58)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#14532D] focus-visible:ring-offset-2 focus-visible:ring-offset-white active:scale-[0.98]"
        >
            <span>Masuk</span>
            <x-ikon nama="panah-kanan" kelas="h-4 w-4 transform-gpu transition-transform duration-300 ease-out group-hover:translate-x-1" />
        </button>
    </div>
</form>

<p class="mt-5 text-center text-sm text-[#546C5D]">
    Belum punya akun?
    <a
        href="{{ route('register') }}"
        class="font-semibold text-[#14532D] decoration-[#14532D]/45 underline-offset-4 transition-colors duration-200 hover:text-[#0F3F22] hover:underline"
    >
        Daftar sekarang
    </a>
</p>

{{-- Blok Akun Demo Tonal Material 3 (1 blok rapi + 3 chip sejajar) --}}
<div class="mt-6 rounded-2xl border border-emerald-950/[0.05] bg-[#F2F6F1] p-4">
    <div class="flex items-center justify-between gap-2 text-xs text-[#526B5C]">
        <span class="font-medium text-[#243D2D]">Akun demo</span>
        <span>
            Sandi: <code class="rounded-md bg-white px-1.5 py-0.5 font-mono text-[11px] font-medium text-[#133A22] ring-1 ring-emerald-950/[0.06]">password</code>
        </span>
    </div>
    <div class="mt-3 grid grid-cols-3 gap-2">
        @foreach (['admin@gmail.com' => 'Admin', 'petugas@gmail.com' => 'Petugas', 'pelanggan@gmail.com' => 'Pelanggan'] as $emailDemo => $peranDemo)
            <button
                type="button"
                data-email="{{ $emailDemo }}"
                aria-pressed="false"
                class="isi-demo inline-flex transform-gpu items-center justify-center rounded-full border border-[#D4E3D8] bg-white px-3 py-2 text-xs font-medium text-[#133A22] transition-[background-color,border-color,color,transform] duration-200 ease-out hover:border-[#B6D2BF] hover:bg-[#E2F0E6] hover:text-[#0B351C] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#14532D]/40 active:scale-95 aria-pressed:border-[#14532D] aria-pressed:bg-[#14532D] aria-pressed:text-white aria-pressed:hover:bg-[#0F3F22] aria-pressed:hover:text-white"
            >
                {{ $peranDemo }}
            </button>
        @endforeach
    </div>
</div>

<script>
    // Isi otomatis email dan kata sandi akun demo
    const tombolDemo = document.querySelectorAll('.isi-demo');
    tombolDemo.forEach((tombol) => {
        tombol.addEventListener('click', () => {
            const inputEmail = document.getElementById('email');
            const inputPassword = document.getElementById('password');
            if (inputEmail) inputEmail.value = tombol.dataset.email;
            if (inputPassword) inputPassword.value = 'password';

            tombolDemo.forEach((chip) => {
                chip.setAttribute('aria-pressed', String(chip === tombol));
            });
        });
    });
</script>
@endsection
