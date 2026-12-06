@extends('layouts.dashboard')

@section('judul', 'Akun & Profil')

@section('konten')
@php
    $inisialProfil = strtoupper(mb_substr(trim($pengguna->nama_lengkap), 0, 1));
@endphp

<div>
    <h2 class="text-2xl font-semibold tracking-tight text-stone-900 sm:text-[26px]">Pengaturan Akun</h2>
    <p class="mt-1 text-sm text-[#4F6758]">Kelola data identitas penyewa dan keamanan kata sandi akun RimbaCamp Anda.</p>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-12">
    {{-- Kartu 1: Informasi Pribadi & Identitas --}}
    <section class="kartu p-5 sm:p-7 lg:col-span-7">
        {{-- Header Profil --}}
        <div class="flex flex-wrap items-center gap-4 border-b border-emerald-950/[0.06] pb-5">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#14532D] text-base font-semibold text-emerald-50">
                {{ $inisialProfil }}
            </span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="truncate text-base font-semibold text-[#102A1B]">{{ $pengguna->nama_lengkap }}</h3>
                    <span class="inline-flex items-center rounded-full bg-emerald-900/10 px-2.5 py-0.5 text-[11px] font-semibold capitalize text-emerald-950">
                        {{ $pengguna->peran }}
                    </span>
                </div>
                <p class="mt-0.5 truncate text-xs text-[#546C5D]">{{ $pengguna->email }}</p>
            </div>
        </div>

        @if (session('sukses_profil'))
            <div class="mt-5 flex items-start gap-3 rounded-xl border border-[#BFE0C9] bg-[#E8F5EC] px-4 py-3 text-sm text-[#14532D]">
                <x-ikon nama="cek-lingkaran" kelas="mt-0.5 h-4 w-4 shrink-0" />
                <p class="flex-1">{{ session('sukses_profil') }}</p>
            </div>
        @endif

        <form action="{{ route('pelanggan.profil.update') }}" method="POST" class="mt-6 space-y-5">
            @csrf
            @method('PUT')

            {{-- Nama Lengkap --}}
            <div>
                <label for="nama_lengkap" class="label-input">Nama Lengkap</label>
                <div class="group relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3.5 my-auto inline-flex h-5 w-5 items-center justify-center text-[#6A8072] transition-colors duration-200 group-focus-within:text-[#14532D]">
                        <x-ikon nama="pengguna" kelas="h-[18px] w-[18px]" />
                    </span>
                    <input
                        type="text"
                        id="nama_lengkap"
                        name="nama_lengkap"
                        value="{{ old('nama_lengkap', $pengguna->nama_lengkap) }}"
                        required
                        autocomplete="name"
                        aria-invalid="{{ $errors->updateProfile->has('nama_lengkap') ? 'true' : 'false' }}"
                        @class([
                            'kolom-input pl-11',
                            'border-[#B3261E]/75 bg-[#FFF8F7] focus:border-[#B3261E] focus:ring-[#B3261E]/15' => $errors->updateProfile->has('nama_lengkap'),
                        ])
                        placeholder="Sesuai KTP"
                    >
                </div>
                @error('nama_lengkap', 'updateProfile')
                    <p class="mt-2 flex items-start gap-1.5 rounded-xl bg-[#FDEEEC] px-3 py-2 text-xs font-medium text-[#8C1D18]">
                        <x-ikon nama="peringatan" kelas="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#B3261E]" />
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            {{-- Email (Read-only) --}}
            <div>
                <label for="email_akun" class="label-input">Alamat Email</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3.5 my-auto inline-flex h-5 w-5 items-center justify-center text-[#7E9285]">
                        <x-ikon nama="surat" kelas="h-[18px] w-[18px]" />
                    </span>
                    <input
                        type="email"
                        id="email_akun"
                        value="{{ $pengguna->email }}"
                        readonly
                        disabled
                        class="w-full cursor-not-allowed rounded-xl border border-emerald-950/[0.06] bg-[#F4F7F3] py-2.5 pl-11 pr-3.5 text-sm text-[#546C5D]"
                    >
                </div>
                <p class="mt-1.5 text-xs text-[#6A8072]">Email terdaftar bersifat tetap untuk menjaga konsistensi riwayat penyewaan Anda.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                {{-- NIK 16 Digit KTP --}}
                <div x-data="{ nik: @js((string) old('nik', $pengguna->nik ?? '')) }">
                    <div class="flex items-center justify-between gap-2">
                        <label for="nik" class="label-input">NIK (16 Digit KTP)</label>
                        <span class="mb-1.5 font-mono text-[11px] text-[#6A8072] tabular-nums" x-text="nik.length + '/16'"></span>
                    </div>
                    <div class="group relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3.5 my-auto inline-flex h-5 w-5 items-center justify-center text-[#6A8072] transition-colors duration-200 group-focus-within:text-[#14532D]">
                            <x-ikon nama="identitas" kelas="h-[18px] w-[18px]" />
                        </span>
                        <input
                            type="text"
                            id="nik"
                            name="nik"
                            x-model="nik"
                            @input="nik = nik.replace(/\D/g, '').slice(0, 16)"
                            inputmode="numeric"
                            maxlength="16"
                            autocomplete="off"
                            aria-invalid="{{ $errors->updateProfile->has('nik') ? 'true' : 'false' }}"
                            @class([
                                'kolom-input pl-11 font-mono tracking-wider tabular-nums',
                                'border-[#B3261E]/75 bg-[#FFF8F7] focus:border-[#B3261E] focus:ring-[#B3261E]/15' => $errors->updateProfile->has('nik'),
                            ])
                            placeholder="3204xxxxxxxxxxxx"
                        >
                    </div>
                    <p class="mt-1.5 text-xs leading-relaxed text-[#6A8072]">Digunakan untuk mencocokkan jaminan KTP saat pengambilan alat.</p>
                    @error('nik', 'updateProfile')
                        <p class="mt-2 flex items-start gap-1.5 rounded-xl bg-[#FDEEEC] px-3 py-2 text-xs font-medium text-[#8C1D18]">
                            <x-ikon nama="peringatan" kelas="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#B3261E]" />
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                {{-- No. HP / WhatsApp --}}
                <div>
                    <label for="no_hp" class="label-input">No. HP / WhatsApp</label>
                    <div class="group relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3.5 my-auto inline-flex h-5 w-5 items-center justify-center text-[#6A8072] transition-colors duration-200 group-focus-within:text-[#14532D]">
                            <x-ikon nama="telepon" kelas="h-[18px] w-[18px]" />
                        </span>
                        <input
                            type="tel"
                            id="no_hp"
                            name="no_hp"
                            value="{{ old('no_hp', $pengguna->no_hp) }}"
                            maxlength="20"
                            autocomplete="tel"
                            aria-invalid="{{ $errors->updateProfile->has('no_hp') ? 'true' : 'false' }}"
                            @class([
                                'kolom-input pl-11 tabular-nums',
                                'border-[#B3261E]/75 bg-[#FFF8F7] focus:border-[#B3261E] focus:ring-[#B3261E]/15' => $errors->updateProfile->has('no_hp'),
                            ])
                            placeholder="08xxxxxxxxxx"
                        >
                    </div>
                    <p class="mt-1.5 text-xs text-[#6A8072]">Nomor aktif untuk konfirmasi pengambilan alat di toko.</p>
                    @error('no_hp', 'updateProfile')
                        <p class="mt-2 flex items-start gap-1.5 rounded-xl bg-[#FDEEEC] px-3 py-2 text-xs font-medium text-[#8C1D18]">
                            <x-ikon nama="peringatan" kelas="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#B3261E]" />
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>
            </div>

            @if ($pengguna->kota_kabupaten || $pengguna->provinsi)
                <div class="rounded-xl border border-emerald-900/[0.07] bg-emerald-900/[0.04] px-4 py-3 text-xs text-[#4F6758]">
                    <p class="font-semibold text-[#102A1B]">Domisili KTP Terverifikasi</p>
                    <p class="mt-0.5">
                        {{ collect([$pengguna->kecamatan, $pengguna->kota_kabupaten, $pengguna->provinsi, $pengguna->kode_pos])->filter()->implode(', ') }}
                    </p>
                </div>
            @endif

            <div class="flex justify-end border-t border-emerald-950/[0.06] pt-5">
                <button type="submit" class="tombol-utama w-full px-6 py-3 font-semibold sm:w-auto">
                    <x-ikon nama="cek" kelas="h-4 w-4" />
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </section>

    {{-- Kartu 2: Keamanan & Ubah Kata Sandi --}}
    <section class="kartu flex flex-col p-5 sm:p-7 lg:col-span-5">
        <div class="flex items-start gap-3.5 border-b border-emerald-950/[0.06] pb-5">
            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-900/[0.06] text-[#14532D]">
                <x-ikon nama="gembok" kelas="h-5 w-5" />
            </span>
            <div>
                <h3 class="text-base font-semibold text-[#102A1B]">Keamanan &amp; Kata Sandi</h3>
                <p class="mt-0.5 text-xs leading-relaxed text-[#546C5D]">Gunakan kata sandi kuat minimal 8 karakter untuk melindungi akun Anda.</p>
            </div>
        </div>

        @if (session('sukses_password'))
            <div class="mt-5 flex items-start gap-3 rounded-xl border border-[#BFE0C9] bg-[#E8F5EC] px-4 py-3 text-sm text-[#14532D]">
                <x-ikon nama="cek-lingkaran" kelas="mt-0.5 h-4 w-4 shrink-0" />
                <p class="flex-1">{{ session('sukses_password') }}</p>
            </div>
        @endif

        <form action="{{ route('pelanggan.profil.password') }}" method="POST" class="mt-6 flex flex-1 flex-col space-y-4">
            @csrf
            @method('PUT')

            {{-- Kata Sandi Saat Ini --}}
            <div x-data="{ tampil: false }">
                <label for="current_password" class="label-input">Kata Sandi Saat Ini</label>
                <div class="group relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3.5 my-auto inline-flex h-5 w-5 items-center justify-center text-[#6A8072] transition-colors duration-200 group-focus-within:text-[#14532D]">
                        <x-ikon nama="gembok" kelas="h-[18px] w-[18px]" />
                    </span>
                    <input
                        type="password"
                        :type="tampil ? 'text' : 'password'"
                        id="current_password"
                        name="current_password"
                        required
                        autocomplete="current-password"
                        aria-invalid="{{ $errors->updatePassword->has('current_password') ? 'true' : 'false' }}"
                        @class([
                            'kolom-input pl-11 pr-11',
                            'border-[#B3261E]/75 bg-[#FFF8F7] focus:border-[#B3261E] focus:ring-[#B3261E]/15' => $errors->updatePassword->has('current_password'),
                        ])
                        placeholder="Masukkan kata sandi saat ini"
                    >
                    <button
                        type="button"
                        @click="tampil = !tampil"
                        :aria-label="tampil ? 'Sembunyikan kata sandi saat ini' : 'Tampilkan kata sandi saat ini'"
                        :aria-pressed="tampil"
                        class="absolute inset-y-0 right-1.5 my-auto inline-flex h-8 w-8 transform-gpu items-center justify-center rounded-full text-[#546C5D] transition-[background-color,color,transform] duration-200 hover:bg-[#E6F1E9] hover:text-[#14532D] active:scale-95"
                    >
                        <span x-show="!tampil" class="inline-flex"><x-ikon nama="mata" kelas="h-[18px] w-[18px]" /></span>
                        <span x-show="tampil" x-cloak class="inline-flex"><x-ikon nama="mata-tutup" kelas="h-[18px] w-[18px]" /></span>
                    </button>
                </div>
                @error('current_password', 'updatePassword')
                    <p class="mt-2 flex items-start gap-1.5 rounded-xl bg-[#FDEEEC] px-3 py-2 text-xs font-medium text-[#8C1D18]">
                        <x-ikon nama="peringatan" kelas="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#B3261E]" />
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            {{-- Kata Sandi Baru --}}
            <div x-data="{ tampil: false }">
                <label for="new_password" class="label-input">Kata Sandi Baru</label>
                <div class="group relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3.5 my-auto inline-flex h-5 w-5 items-center justify-center text-[#6A8072] transition-colors duration-200 group-focus-within:text-[#14532D]">
                        <x-ikon nama="gembok" kelas="h-[18px] w-[18px]" />
                    </span>
                    <input
                        type="password"
                        :type="tampil ? 'text' : 'password'"
                        id="new_password"
                        name="password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        aria-invalid="{{ $errors->updatePassword->has('password') ? 'true' : 'false' }}"
                        @class([
                            'kolom-input pl-11 pr-11',
                            'border-[#B3261E]/75 bg-[#FFF8F7] focus:border-[#B3261E] focus:ring-[#B3261E]/15' => $errors->updatePassword->has('password'),
                        ])
                        placeholder="Minimal 8 karakter"
                    >
                    <button
                        type="button"
                        @click="tampil = !tampil"
                        :aria-label="tampil ? 'Sembunyikan kata sandi baru' : 'Tampilkan kata sandi baru'"
                        :aria-pressed="tampil"
                        class="absolute inset-y-0 right-1.5 my-auto inline-flex h-8 w-8 transform-gpu items-center justify-center rounded-full text-[#546C5D] transition-[background-color,color,transform] duration-200 hover:bg-[#E6F1E9] hover:text-[#14532D] active:scale-95"
                    >
                        <span x-show="!tampil" class="inline-flex"><x-ikon nama="mata" kelas="h-[18px] w-[18px]" /></span>
                        <span x-show="tampil" x-cloak class="inline-flex"><x-ikon nama="mata-tutup" kelas="h-[18px] w-[18px]" /></span>
                    </button>
                </div>
                @error('password', 'updatePassword')
                    <p class="mt-2 flex items-start gap-1.5 rounded-xl bg-[#FDEEEC] px-3 py-2 text-xs font-medium text-[#8C1D18]">
                        <x-ikon nama="peringatan" kelas="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#B3261E]" />
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            {{-- Konfirmasi Kata Sandi Baru --}}
            <div x-data="{ tampil: false }">
                <label for="new_password_confirmation" class="label-input">Konfirmasi Kata Sandi Baru</label>
                <div class="group relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3.5 my-auto inline-flex h-5 w-5 items-center justify-center text-[#6A8072] transition-colors duration-200 group-focus-within:text-[#14532D]">
                        <x-ikon nama="gembok" kelas="h-[18px] w-[18px]" />
                    </span>
                    <input
                        type="password"
                        :type="tampil ? 'text' : 'password'"
                        id="new_password_confirmation"
                        name="password_confirmation"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        aria-invalid="{{ $errors->updatePassword->has('password_confirmation') ? 'true' : 'false' }}"
                        @class([
                            'kolom-input pl-11 pr-11',
                            'border-[#B3261E]/75 bg-[#FFF8F7] focus:border-[#B3261E] focus:ring-[#B3261E]/15' => $errors->updatePassword->has('password_confirmation'),
                        ])
                        placeholder="Ulangi kata sandi baru"
                    >
                    <button
                        type="button"
                        @click="tampil = !tampil"
                        :aria-label="tampil ? 'Sembunyikan konfirmasi kata sandi' : 'Tampilkan konfirmasi kata sandi'"
                        :aria-pressed="tampil"
                        class="absolute inset-y-0 right-1.5 my-auto inline-flex h-8 w-8 transform-gpu items-center justify-center rounded-full text-[#546C5D] transition-[background-color,color,transform] duration-200 hover:bg-[#E6F1E9] hover:text-[#14532D] active:scale-95"
                    >
                        <span x-show="!tampil" class="inline-flex"><x-ikon nama="mata" kelas="h-[18px] w-[18px]" /></span>
                        <span x-show="tampil" x-cloak class="inline-flex"><x-ikon nama="mata-tutup" kelas="h-[18px] w-[18px]" /></span>
                    </button>
                </div>
                @error('password_confirmation', 'updatePassword')
                    <p class="mt-2 flex items-start gap-1.5 rounded-xl bg-[#FDEEEC] px-3 py-2 text-xs font-medium text-[#8C1D18]">
                        <x-ikon nama="peringatan" kelas="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#B3261E]" />
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <div class="mt-auto border-t border-emerald-950/[0.06] pt-5">
                <button type="submit" class="tombol-utama w-full px-6 py-3 font-semibold">
                    <x-ikon nama="tameng" kelas="h-4 w-4" />
                    <span>Perbarui Kata Sandi</span>
                </button>
            </div>
        </form>
    </section>
</div>
@endsection
