@extends('layouts.autentikasi')

@section('judul', 'Daftar')
@section('validasi_inline', '1')
@section('lebar_form', 'max-w-[500px]')
@section('panel_badge', 'Mulai Petualangan Baru')
@section('panel_judul', 'Daftar sekali, pesan perlengkapan lebih cepat kapan saja.')
@section('panel_deskripsi', 'Pantau riwayat penyewaan, simpan keranjang multi-kategori, dan nikmati proses ambil di toko yang praktis.')

@section('konten')
<div>
    {{-- Jangkar visual atas: logo mark RimbaCamp dalam wadah tonal hijau lembut --}}
    <div class="mb-5 inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-900/5 p-2 ring-1 ring-emerald-950/[0.06]">
        <x-brand-logo variant="mark" class="h-6 w-auto" />
    </div>

    <h1 class="text-[25px] font-semibold tracking-tight text-[#102A1B] sm:text-[26px]">Buat akun pelanggan</h1>
    <p class="mt-1.5 text-sm leading-relaxed text-[#4F6758]">
        Lengkapi data diri Anda menggunakan alamat email <span class="font-medium text-[#14532D]">@gmail.com</span>.
    </p>
</div>

<form action="{{ route('register.proses') }}" method="POST" class="mt-6 space-y-4">
    @csrf

    {{-- Nama lengkap --}}
    <div>
        <label for="nama_lengkap" class="mb-2 block text-xs font-semibold tracking-wide text-[#243D2D]">Nama lengkap</label>
        <div class="group relative">
            <span class="pointer-events-none absolute inset-y-0 left-3.5 my-auto inline-flex h-5 w-5 items-center justify-center text-[#6A8072] transition-colors duration-200 group-focus-within:text-[#14532D]">
                <x-ikon nama="pengguna" kelas="h-[18px] w-[18px]" />
            </span>
            <input
                type="text"
                id="nama_lengkap"
                name="nama_lengkap"
                value="{{ old('nama_lengkap') }}"
                required
                autofocus
                autocomplete="name"
                aria-invalid="{{ $errors->has('nama_lengkap') ? 'true' : 'false' }}"
                @class([
                    'm3-input-auth pl-11',
                    'm3-input-auth-error' => $errors->has('nama_lengkap'),
                ])
                placeholder="Sesuai KTP"
            >
        </div>
        @error('nama_lengkap')
            <p class="mt-2 flex items-start gap-1.5 rounded-xl bg-[#FDEEEC] px-3 py-2 text-xs font-medium text-[#8C1D18]">
                <x-ikon nama="peringatan" kelas="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#B3261E]" />
                <span>{{ $message }}</span>
            </p>
        @enderror
    </div>

    {{-- Email & No. HP / WhatsApp --}}
    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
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

        <div>
            <label for="no_hp" class="mb-2 block text-xs font-semibold tracking-wide text-[#243D2D]">No. HP / WhatsApp</label>
            <div class="group relative">
                <span class="pointer-events-none absolute inset-y-0 left-3.5 my-auto inline-flex h-5 w-5 items-center justify-center text-[#6A8072] transition-colors duration-200 group-focus-within:text-[#14532D]">
                    <x-ikon nama="telepon" kelas="h-[18px] w-[18px]" />
                </span>
                <input
                    type="tel"
                    id="no_hp"
                    name="no_hp"
                    value="{{ old('no_hp') }}"
                    required
                    autocomplete="tel"
                    aria-invalid="{{ $errors->has('no_hp') ? 'true' : 'false' }}"
                    @class([
                        'm3-input-auth pl-11 tabular-nums',
                        'm3-input-auth-error' => $errors->has('no_hp'),
                    ])
                    placeholder="08xxxxxxxxxx"
                >
            </div>
            @error('no_hp')
                <p class="mt-2 flex items-start gap-1.5 rounded-xl bg-[#FDEEEC] px-3 py-2 text-xs font-medium text-[#8C1D18]">
                    <x-ikon nama="peringatan" kelas="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#B3261E]" />
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>
    </div>

    {{-- Kata Sandi & Konfirmasi Kata Sandi --}}
    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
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
                    autocomplete="new-password"
                    aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                    @class([
                        'm3-input-auth pl-11 pr-11',
                        'm3-input-auth-error' => $errors->has('password'),
                    ])
                    placeholder="Min. 6 karakter"
                >
                <button
                    type="button"
                    @click="tampilSandi = !tampilSandi"
                    :aria-label="tampilSandi ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                    :aria-pressed="tampilSandi"
                    class="absolute inset-y-0 right-1.5 my-auto inline-flex h-9 w-9 transform-gpu items-center justify-center rounded-full text-[#546C5D] transition-[background-color,color,transform] duration-200 ease-out hover:bg-[#E6F1E9] hover:text-[#14532D] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#14532D]/40 active:scale-95"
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

        <div x-data="{ tampilKonfirmasi: false }">
            <label for="password_confirmation" class="mb-2 block text-xs font-semibold tracking-wide text-[#243D2D]">Konfirmasi kata sandi</label>
            <div class="group relative">
                <span class="pointer-events-none absolute inset-y-0 left-3.5 my-auto inline-flex h-5 w-5 items-center justify-center text-[#6A8072] transition-colors duration-200 group-focus-within:text-[#14532D]">
                    <x-ikon nama="gembok" kelas="h-[18px] w-[18px]" />
                </span>
                <input
                    type="password"
                    :type="tampilKonfirmasi ? 'text' : 'password'"
                    id="password_confirmation"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}"
                    @class([
                        'm3-input-auth pl-11 pr-11',
                        'm3-input-auth-error' => $errors->has('password_confirmation'),
                    ])
                    placeholder="Ketik ulang"
                >
                <button
                    type="button"
                    @click="tampilKonfirmasi = !tampilKonfirmasi"
                    :aria-label="tampilKonfirmasi ? 'Sembunyikan konfirmasi kata sandi' : 'Tampilkan konfirmasi kata sandi'"
                    :aria-pressed="tampilKonfirmasi"
                    class="absolute inset-y-0 right-1.5 my-auto inline-flex h-9 w-9 transform-gpu items-center justify-center rounded-full text-[#546C5D] transition-[background-color,color,transform] duration-200 ease-out hover:bg-[#E6F1E9] hover:text-[#14532D] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#14532D]/40 active:scale-95"
                >
                    <span x-show="!tampilKonfirmasi" class="inline-flex">
                        <x-ikon nama="mata" kelas="h-[18px] w-[18px]" />
                    </span>
                    <span x-show="tampilKonfirmasi" x-cloak class="inline-flex">
                        <x-ikon nama="mata-tutup" kelas="h-[18px] w-[18px]" />
                    </span>
                </button>
            </div>
            @error('password_confirmation')
                <p class="mt-2 flex items-start gap-1.5 rounded-xl bg-[#FDEEEC] px-3 py-2 text-xs font-medium text-[#8C1D18]">
                    <x-ikon nama="peringatan" kelas="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#B3261E]" />
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>
    </div>

    <div class="pt-1.5">
        <button
            type="submit"
            class="group inline-flex w-full transform-gpu items-center justify-center gap-2 rounded-full bg-[#14532D] px-6 py-3.5 text-sm font-semibold text-white shadow-[0_10px_24px_-10px_rgba(20,83,45,0.5)] transition-[background-color,transform,box-shadow] duration-250 ease-out hover:bg-[#0F3F22] hover:shadow-[0_14px_28px_-10px_rgba(20,83,45,0.58)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#14532D] focus-visible:ring-offset-2 focus-visible:ring-offset-white active:scale-[0.98]"
        >
            <span>Daftar</span>
            <x-ikon nama="panah-kanan" kelas="h-4 w-4 transform-gpu transition-transform duration-300 ease-out group-hover:translate-x-1" />
        </button>
    </div>
</form>

<p class="mt-5 text-center text-sm text-[#546C5D]">
    Sudah punya akun?
    <a
        href="{{ route('login') }}"
        class="font-semibold text-[#14532D] decoration-[#14532D]/45 underline-offset-4 transition-colors duration-200 hover:text-[#0F3F22] hover:underline"
    >
        Masuk di sini
    </a>
</p>
@endsection
