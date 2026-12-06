@extends('layouts.dashboard')

@section('judul', 'Checkout Penyewaan')

@section('konten')
@php
    $petaMetode = $daftarMetode->mapWithKeys(fn ($m) => [
        $m->id => [
            'id' => $m->id,
            'name' => $m->name,
            'type' => $m->type,
            'label_type' => $m->labelTipe(),
            'account_number' => $m->account_number,
            'account_name' => $m->account_name,
            'qris_url' => $m->qris_url,
            'instructions' => $m->instructions,
        ],
    ]);
    $metodeDefault = old('payment_method_id', $daftarMetode->first()?->id);
@endphp

<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <a href="{{ $urlKembali ?? route('alat.detail', $alatCamping) }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-zinc-500 transition hover:text-zinc-900">
            <x-ikon nama="panah-kiri" kelas="h-3.5 w-3.5" />
            {{ $labelKembali ?? 'Kembali ke detail alat' }}
        </a>
        <p class="mt-2 text-sm text-zinc-600">Lengkapi metode pembayaran, verifikasi NIK, dan dokumen identitas untuk mengajukan penyewaan.</p>
    </div>
</div>

<form
    id="form-checkout"
    action="{{ $aksiForm ?? route('pelanggan.checkout.simpan', $alatCamping) }}"
    method="POST"
    enctype="multipart/form-data"
    novalidate
    data-custom-submit
    class="grid min-w-0 grid-cols-1 gap-8 lg:grid-cols-12"
    x-data="{
        metodeId: '{{ $metodeDefault }}',
        petaMetode: @js($petaMetode),
        tersalin: false,
        modalQris: false,
        nik: '{{ preg_replace('/\D/', '', (string) old('nik', auth()->user()->nik)) }}',
        adaBuktiBayar: false,
        adaFotoKtp: false,
        setuju: {{ old('setuju_ketentuan') ? 'true' : 'false' }},
        sedangKompres: false,
        isSubmitting: false,
        nikTerakhirDicek: '',
        cekNikTimer: null,
        get metodeAktif() {
            return this.petaMetode[this.metodeId] ?? null;
        },
        get syaratKurang() {
            if (!this.metodeId) return 'Pilih metode pembayaran di Langkah 1 untuk melanjutkan.';
            if (!this.adaBuktiBayar) return 'Unggah bukti pembayaran di Langkah 1 untuk mengaktifkan tombol.';
            if (this.nik.length !== 16) return 'Masukkan 16 digit angka NIK di Langkah 2.';
            if (!this.adaFotoKtp) return 'Unggah foto KTP asli di Langkah 2.';
            if (!this.setuju) return 'Centang persetujuan ketentuan penyewaan di Langkah 3.';
            if (this.sedangKompres) return 'Sedang mengompres gambar, mohon tunggu sebentar...';
            return '';
        },
        get siapAjukan() {
            return this.syaratKurang === '' && !this.isSubmitting;
        },
        sinkronFile(event) {
            const target = event?.target;
            if (!target || target.type !== 'file') return;
            const ada = Boolean(target.files && target.files.length > 0);
            if (target.name === 'bukti_bayar') this.adaBuktiBayar = ada;
            if (target.name === 'foto_ktp_jaminan') this.adaFotoKtp = ada;
        },
        ketikNik() {
            this.nik = String(this.nik || '').replace(/\D/g, '').slice(0, 16);
            if (this.nik.length === 16 && this.nik !== this.nikTerakhirDicek) {
                window.clearTimeout(this.cekNikTimer);
                this.cekNikTimer = window.setTimeout(() => {
                    if (typeof window.cekNikCheckout === 'function') {
                        this.nikTerakhirDicek = this.nik;
                        window.cekNikCheckout(this.nik);
                    }
                }, 350);
            }
        },
        salinNomor(nomor) {
            if (!nomor) return;
            navigator.clipboard.writeText(nomor);
            this.tersalin = true;
            setTimeout(() => this.tersalin = false, 2000);
        },
        kirimPesanan(formEl) {
            if (this.isSubmitting) return;
            if (this.syaratKurang !== '') {
                const targetId = !this.adaBuktiBayar
                    ? 'langkah-pembayaran'
                    : (this.nik.length !== 16 || !this.adaFotoKtp)
                        ? 'langkah-identitas'
                        : 'langkah-persetujuan';
                document.getElementById(targetId)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }
            this.isSubmitting = true;
            // Pengaman reset otomatis jika navigasi terputus/gagal jaringan
            window.setTimeout(() => {
                this.isSubmitting = false;
            }, 25000);
            formEl.submit();
        }
    }"
    x-init="
        const inputBukti = $el.querySelector('input[name=\'bukti_bayar\']');
        const inputKtp = $el.querySelector('input[name=\'foto_ktp_jaminan\']');
        adaBuktiBayar = Boolean(inputBukti?.files?.length);
        adaFotoKtp = Boolean(inputKtp?.files?.length);
        if (nik.length === 16) {
            $nextTick(() => {
                if (typeof window.cekNikCheckout === 'function') {
                    nikTerakhirDicek = nik;
                    window.cekNikCheckout(nik);
                }
            });
        }
    "
    @change="sinkronFile($event)"
    @file-siap="sinkronFile($event)"
    @kompres-status="sedangKompres = Boolean($event.detail?.aktif)"
    @setuju-ketentuan-modal.window="setuju = true"
    @pageshow.window="isSubmitting = false"
    @submit.prevent="kirimPesanan($el)"
>
    @csrf
    @if (! ($dariKeranjang ?? false))
        <input type="hidden" name="tanggal_sewa" value="{{ $tanggalSewa }}">
        <input type="hidden" name="tanggal_kembali" value="{{ $tanggalKembali }}">
        <input type="hidden" name="jumlah" value="{{ $jumlah }}">
    @endif

    <div class="space-y-5 lg:col-span-7 sm:space-y-6">
        {{-- Langkah 1: Pembayaran & Metode Pembayaran --}}
        <section id="langkah-pembayaran" class="kartu p-4 sm:p-6">
            <div class="flex items-center gap-3">
                <span class="flex h-7 w-7 items-center justify-center rounded-xl bg-[#14532D] text-xs font-semibold text-white tabular-nums">1</span>
                <div>
                    <h2 class="text-sm font-semibold text-zinc-900">Skema & Metode Pembayaran</h2>
                    <p class="text-xs text-zinc-500">Pilih pembayaran lunas atau DP 50%, lalu pilih metode tujuan pembayaran.</p>
                </div>
            </div>

            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                @foreach (['lunas' => ['Bayar Lunas', '100% dari total', $totalHarga], 'dp' => ['Bayar DP', '50% sekarang, sisa di toko', $totalHarga * 0.5]] as $nilaiTipe => [$judulTipe, $ketTipe, $nominalTipe])
                    <label class="relative cursor-pointer">
                        <input type="radio" name="tipe_pembayaran" value="{{ $nilaiTipe }}" data-nominal="@rupiah($nominalTipe)" @checked(old('tipe_pembayaran', 'lunas') === $nilaiTipe) class="peer sr-only">
                        <div class="h-full rounded-xl border border-emerald-950/[0.08] p-4 transition-[border-color,background-color] duration-200 peer-checked:border-[#14532D] peer-checked:bg-[#EAF5EE]/60 peer-checked:ring-1 peer-checked:ring-[#14532D]">
                            <p class="text-sm font-semibold text-[#102A1B]">{{ $judulTipe }}</p>
                            <p class="text-xs text-[#546C5D]">{{ $ketTipe }}</p>
                            <p class="mt-3 text-lg font-semibold text-[#102A1B] tabular-nums">@rupiah($nominalTipe)</p>
                        </div>
                        <span class="absolute right-3.5 top-3.5 hidden h-5 w-5 items-center justify-center rounded-full bg-[#14532D] text-white peer-checked:flex">
                            <x-ikon nama="cek" kelas="h-3 w-3" />
                        </span>
                    </label>
                @endforeach
            </div>

            {{-- Pilihan Metode Pembayaran Aktif --}}
            <div class="mt-6">
                <span class="label-input">Pilih Metode Pembayaran</span>
                @if ($daftarMetode->isEmpty())
                    <p class="rounded-lg border border-amber-200 bg-amber-50/70 p-3 text-xs text-amber-800">
                        Belum ada metode pembayaran aktif yang tersedia. Silakan hubungi admin toko.
                    </p>
                @else
                    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                        @foreach ($daftarMetode as $metode)
                            <label class="cursor-pointer">
                                <input
                                    type="radio"
                                    name="payment_method_id"
                                    value="{{ $metode->id }}"
                                    x-model="metodeId"
                                    required
                                    class="peer sr-only"
                                >
                                <div class="rounded-xl border border-emerald-950/[0.08] bg-white px-3.5 py-2.5 transition-[border-color,background-color] duration-200 peer-checked:border-[#14532D] peer-checked:bg-[#EAF5EE]/60 peer-checked:ring-1 peer-checked:ring-[#14532D]">
                                    <p class="truncate text-xs font-semibold text-zinc-900">{{ $metode->name }}</p>
                                    <p class="mt-0.5 text-[11px] text-zinc-500">{{ $metode->labelTipe() }}</p>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    {{-- Detail Metode Pembayaran Terpilih --}}
                    <template x-if="metodeAktif">
                        <div class="mt-4 min-w-0 rounded-xl border border-emerald-950/[0.07] bg-[#F6F8F5] p-4">
                            {{-- Tampilan QRIS --}}
                            <template x-if="metodeAktif.type === 'qris'">
                                <div class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-center">
                                    <div class="shrink-0">
                                        <template x-if="metodeAktif.qris_url">
                                            <div class="mx-auto w-fit max-w-full rounded-lg border border-zinc-200 bg-white p-2">
                                                <img :src="metodeAktif.qris_url" :alt="metodeAktif.name" class="mx-auto h-44 w-44 object-contain sm:h-52 sm:w-52">
                                            </div>
                                        </template>
                                        <template x-if="!metodeAktif.qris_url">
                                            <div class="mx-auto flex h-44 w-44 max-w-full items-center justify-center rounded-lg border border-dashed border-zinc-300 bg-white text-center text-[11px] text-zinc-400 sm:h-52 sm:w-52">
                                                QRIS belum diunggah
                                            </div>
                                        </template>
                                    </div>
                                    <div class="min-w-0 flex-1 space-y-2 text-sm">
                                        <div>
                                            <p class="font-semibold text-zinc-900" x-text="metodeAktif.name"></p>
                                            <p class="text-xs text-zinc-500" x-show="metodeAktif.account_name">a.n. <span x-text="metodeAktif.account_name"></span></p>
                                        </div>
                                        <p class="text-xs leading-relaxed text-zinc-600" x-show="metodeAktif.instructions" x-text="metodeAktif.instructions"></p>
                                        <div class="flex flex-wrap gap-2 pt-1" x-show="metodeAktif.qris_url">
                                            <button type="button" @click="modalQris = true" class="tombol-garis px-3 py-1.5 text-xs">
                                                <x-ikon nama="mata" kelas="h-3.5 w-3.5" />
                                                Perbesar QRIS
                                            </button>
                                            <a :href="metodeAktif.qris_url" download class="tombol-garis px-3 py-1.5 text-xs">
                                                <x-ikon nama="unggah" kelas="h-3.5 w-3.5 rotate-180" />
                                                Unduh QRIS
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            {{-- Tampilan Transfer Bank / E-Wallet --}}
                            <template x-if="metodeAktif.type === 'bank_transfer' || metodeAktif.type === 'ewallet'">
                                <div class="space-y-2.5 text-sm">
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <p class="text-xs text-zinc-500" x-text="metodeAktif.label_type"></p>
                                            <p class="font-semibold text-zinc-900" x-text="metodeAktif.name"></p>
                                        </div>
                                        <div class="flex w-full items-center justify-between gap-2 rounded-lg border border-zinc-200 bg-white px-3 py-1.5 sm:w-auto">
                                            <span class="truncate font-mono text-sm font-semibold text-zinc-900 tabular-nums" x-text="metodeAktif.account_number"></span>
                                            <button
                                                type="button"
                                                @click="salinNomor(metodeAktif.account_number)"
                                                class="shrink-0 rounded border border-zinc-200 bg-zinc-50 px-2 py-0.5 text-[11px] font-medium text-zinc-700 transition hover:border-[#14532D] hover:text-[#14532D]"
                                                x-text="tersalin ? 'Tersalin!' : 'Salin Nomor'"
                                            ></button>
                                        </div>
                                    </div>
                                    <p class="text-xs text-zinc-600" x-show="metodeAktif.account_name">
                                        Atas nama: <strong class="text-zinc-900" x-text="metodeAktif.account_name"></strong>
                                    </p>
                                    <p class="text-xs leading-relaxed text-zinc-600" x-show="metodeAktif.instructions" x-text="metodeAktif.instructions"></p>
                                </div>
                            </template>

                            {{-- Tampilan Tunai --}}
                            <template x-if="metodeAktif.type === 'cash'">
                                <div class="text-xs leading-relaxed text-zinc-600">
                                    <p class="text-sm font-semibold text-zinc-900" x-text="metodeAktif.name"></p>
                                    <p class="mt-1" x-text="metodeAktif.instructions"></p>
                                </div>
                            </template>
                        </div>
                    </template>
                @endif
            </div>

            <div class="mt-5">
                <x-unggah-berkas nama="bukti_bayar" label="Bukti pembayaran" />
            </div>
        </section>

        {{-- Langkah 2: Identitas KTP --}}
        <section id="langkah-identitas" class="kartu p-4 sm:p-6">
            <div class="flex items-center gap-3">
                <span class="flex h-7 w-7 items-center justify-center rounded-xl bg-[#14532D] text-xs font-semibold text-white tabular-nums">2</span>
                <div>
                    <h2 class="text-sm font-semibold text-zinc-900">Identitas Jaminan</h2>
                    <p class="text-xs text-zinc-500">Masukkan NIK dan unggah foto KTP asli Anda.</p>
                </div>
            </div>

            <div class="mt-5">
                <div class="flex items-center justify-between">
                    <label for="nik" class="label-input">NIK (16 digit)</label>
                    <span id="hitung-nik" class="mb-1.5 font-mono text-xs text-zinc-400 tabular-nums" x-text="`${nik.length}/16`">0/16</span>
                </div>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <input
                        type="text"
                        id="nik"
                        name="nik"
                        x-model="nik"
                        @input="ketikNik()"
                        inputmode="numeric"
                        maxlength="16"
                        autocomplete="off"
                        required
                        placeholder="3204xxxxxxxxxxxx"
                        class="kolom-input font-mono tracking-wider sm:tracking-widest"
                    >
                    <button type="button" id="tombol-cek-nik" :disabled="nik.length !== 16" class="tombol-gelap w-full shrink-0 sm:w-auto">
                        <svg id="putar-nik" class="hidden h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                        <span id="teks-cek-nik">Cek NIK</span>
                    </button>
                </div>

                {{-- Hasil pratinjau API NIK --}}
                <div id="hasil-nik" class="mt-4 hidden overflow-hidden rounded-lg border">
                    <div id="kepala-hasil-nik" class="flex items-center gap-2 px-4 py-2.5 text-sm font-medium"></div>
                    <dl id="isi-hasil-nik" class="hidden grid-cols-1 gap-2.5 bg-zinc-200 sm:grid-cols-2"></dl>
                </div>
            </div>

            <div class="mt-5">
                <x-unggah-berkas nama="foto_ktp_jaminan" label="Foto KTP asli" keterangan="Hanya KTP yang diterima sebagai jaminan. NIK yang Anda masukkan wajib sama dengan NIK pada foto KTP." />
            </div>
        </section>

        {{-- Langkah 3: Persetujuan --}}
        <section id="langkah-persetujuan" class="kartu p-4 sm:p-6">
            <div class="flex items-center gap-3">
                <span class="flex h-7 w-7 items-center justify-center rounded-xl bg-[#14532D] text-xs font-semibold text-white tabular-nums">3</span>
                <h2 class="text-sm font-semibold text-[#102A1B]">Persetujuan</h2>
            </div>

            <label class="mt-4 flex cursor-pointer items-start gap-3 rounded-xl border border-emerald-950/[0.08] p-4 transition-[border-color,background-color] duration-200 has-[:checked]:border-[#14532D] has-[:checked]:bg-[#EAF5EE]/60">
                <input type="checkbox" id="setuju_ketentuan" name="setuju_ketentuan" value="1" x-model="setuju" required class="mt-0.5 h-4 w-4 rounded border-zinc-300 accent-[#14532D]">
                <span class="flex-1">
                    <span class="block text-sm font-medium text-zinc-900">Saya menyetujui Ketentuan Penyewaan RimbaCamp</span>
                    <span class="mt-1 block text-xs leading-relaxed text-zinc-500">
                        Wajib ambil dan kembalikan alat di toko (self-pickup) serta menyerahkan KTP fisik asli sesuai NIK sebagai jaminan.
                        <button type="button" id="tombol-buka-modal" class="ml-1 font-semibold text-[#14532D] underline hover:text-emerald-950">Lihat Ketentuan Lengkap</button>
                    </span>
                </span>
            </label>
        </section>
    </div>

    {{-- Ringkasan pesanan --}}
    <aside class="lg:col-span-5">
        <div class="kartu overflow-hidden lg:sticky lg:top-20">
            @if (($daftarItemCheckout ?? collect())->count() === 1)
                <x-gambar-alat :alat="$alatCamping" kelas="aspect-[16/9]" />
            @endif
            <div class="p-4 sm:p-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-zinc-900">Ringkasan Perlengkapan ({{ ($daftarItemCheckout ?? collect())->count() }} item)</h2>
                    <span class="text-xs text-zinc-500 tabular-nums">{{ $durasiHari }} hari</span>
                </div>

                <div class="mt-4 divide-y divide-zinc-200/80 border-y border-zinc-200/80">
                    @foreach (($daftarItemCheckout ?? collect([(object) ['alat' => $alatCamping, 'jumlah' => $jumlah, 'subtotal' => $totalHarga]])) as $itemCheckout)
                        <div class="flex items-start justify-between gap-3 py-3">
                            <div class="min-w-0">
                                <p class="text-[11px] font-medium uppercase tracking-wider text-zinc-500">
                                    {{ $itemCheckout->alat->kategori->nama_kategori ?? '-' }}
                                </p>
                                <p class="truncate text-sm font-semibold text-zinc-900">{{ $itemCheckout->alat->nama_alat }}</p>
                                <p class="mt-0.5 text-xs text-zinc-500 tabular-nums">
                                    {{ $itemCheckout->jumlah }} unit &times; @rupiah($itemCheckout->alat->harga_per_hari)/hari &times; {{ $durasiHari }} hari
                                </p>
                            </div>
                            <p class="shrink-0 text-sm font-semibold text-zinc-900 tabular-nums">@rupiah($itemCheckout->subtotal)</p>
                        </div>
                    @endforeach
                </div>

                <div class="mt-5 grid grid-cols-2 gap-3">
                    <div class="rounded-lg border border-zinc-200/80 bg-[#F7F8F7] p-3">
                        <p class="text-xs text-zinc-500">Tgl Ambil</p>
                        <p class="mt-0.5 text-sm font-semibold text-zinc-900 tabular-nums">{{ \Carbon\Carbon::parse($tanggalSewa)->locale('id')->translatedFormat('d M Y') }}</p>
                    </div>
                    <div class="rounded-lg border border-zinc-200/80 bg-[#F7F8F7] p-3">
                        <p class="text-xs text-zinc-500">Tgl Kembali</p>
                        <p class="mt-0.5 text-sm font-semibold text-zinc-900 tabular-nums">{{ \Carbon\Carbon::parse($tanggalKembali)->locale('id')->translatedFormat('d M Y') }}</p>
                    </div>
                </div>

                <dl class="mt-5 space-y-2.5 text-sm">
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                        <dt class="text-zinc-500">Total unit &amp; durasi</dt>
                        <dd class="text-zinc-900 tabular-nums">{{ ($daftarItemCheckout ?? collect())->sum('jumlah') ?: $jumlah }} unit &middot; {{ $durasiHari }} hari</dd>
                    </div>
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between" x-show="metodeAktif">
                        <dt class="text-zinc-500">Metode bayar</dt>
                        <dd class="font-medium text-zinc-900" x-text="metodeAktif?.name"></dd>
                    </div>
                    <div class="flex flex-col gap-1 border-t border-zinc-200 pt-3 sm:flex-row sm:items-center sm:justify-between">
                        <dt class="font-medium text-zinc-900">Total sewa</dt>
                        <dd class="font-semibold text-zinc-900 tabular-nums">@rupiah($totalHarga)</dd>
                    </div>
                    <div class="flex flex-col gap-1 rounded-lg bg-[#14532D] px-4 py-3 text-white sm:flex-row sm:items-center sm:justify-between">
                        <dt class="text-sm">Bayar sekarang</dt>
                        <dd id="bayar-sekarang" class="text-lg font-semibold tabular-nums">@rupiah(old('tipe_pembayaran') === 'dp' ? $totalHarga * 0.5 : $totalHarga)</dd>
                    </div>
                </dl>

                <button
                    type="submit"
                    id="tombol-submit-checkout"
                    :disabled="!siapAjukan"
                    :aria-busy="isSubmitting || sedangKompres ? 'true' : 'false'"
                    class="tombol-utama mt-5 w-full py-3"
                >
                    <svg x-show="isSubmitting || sedangKompres" x-cloak class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" />
                        <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                    </svg>
                    <span id="teks-submit-checkout" x-text="isSubmitting ? 'Memproses Pesanan...' : (sedangKompres ? 'Mengompres Gambar...' : 'Ajukan Penyewaan')">Ajukan Penyewaan</span>
                    <x-ikon x-show="!isSubmitting && !sedangKompres" nama="panah-kanan" kelas="h-4 w-4" />
                </button>

                <p
                    x-show="syaratKurang !== '' && !isSubmitting"
                    x-cloak
                    class="mt-2.5 rounded-xl border border-amber-900/10 bg-[#FEF3DC]/80 px-3 py-2 text-center text-xs font-medium text-[#854D0E]"
                    x-text="syaratKurang"
                ></p>
                <p x-show="syaratKurang === '' || isSubmitting" class="mt-3 text-center text-xs text-[#546C5D]">
                    Pesanan akan diverifikasi oleh petugas toko.
                </p>
            </div>
        </div>
    </aside>

    {{-- Modal Perbesar Kode QRIS --}}
    <div x-show="modalQris" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-[#07150D]/55 p-4 backdrop-blur-xs">
        <div @click.outside="modalQris = false" class="kartu max-h-[88dvh] w-[calc(100%-1.5rem)] overflow-y-auto rounded-2xl p-4 text-center shadow-[0_18px_44px_rgba(15,40,25,0.18)] sm:w-full sm:max-w-lg sm:p-6">
            <div class="flex items-center justify-between pb-3">
                <h3 class="text-sm font-semibold text-[#102A1B]" x-text="metodeAktif?.name"></h3>
                <button type="button" @click="modalQris = false" class="inline-flex h-8 w-8 items-center justify-center rounded-full text-[#667D6F] transition-colors duration-200 hover:bg-[#F2F6F1] hover:text-[#102A1B]">
                    <x-ikon nama="silang" kelas="h-4 w-4" />
                </button>
            </div>
            <div class="rounded-xl border border-emerald-950/[0.08] bg-white p-4">
                <img :src="metodeAktif?.qris_url" :alt="metodeAktif?.name" class="mx-auto max-h-80 object-contain">
            </div>
            <div class="mt-4 flex gap-2">
                <a :href="metodeAktif?.qris_url" download class="tombol-utama flex-1 text-xs">Unduh QRIS</a>
                <button type="button" @click="modalQris = false" class="tombol-garis text-xs">Tutup</button>
            </div>
        </div>
    </div>
</form>

{{-- Modal Pernyataan dan Ketentuan Pelanggan --}}
<div id="modal-pernyataan" class="fixed inset-0 z-50 hidden items-center justify-center bg-[#07150D]/50 p-3 backdrop-blur-xs sm:p-4" role="dialog" aria-modal="true" aria-labelledby="judul-modal-pernyataan">
        <div class="kartu flex max-h-[88dvh] w-[calc(100%-1.5rem)] max-w-2xl flex-col overflow-y-auto rounded-2xl p-4 shadow-[0_18px_44px_rgba(15,40,25,0.18)] sm:w-full sm:p-6">
        <div class="flex items-center justify-between border-b border-emerald-950/[0.06] px-4 py-3.5 sm:px-6 sm:py-4">
            <div class="flex items-center gap-2.5">
                <x-ikon nama="tameng" kelas="h-5 w-5 text-[#14532D]" />
                <h3 id="judul-modal-pernyataan" class="text-sm font-semibold text-[#102A1B] sm:text-base">Pernyataan &amp; Ketentuan Pelanggan</h3>
            </div>
            <button type="button" id="tombol-tutup-modal" class="inline-flex h-8 w-8 items-center justify-center rounded-full text-[#667D6F] transition-colors duration-200 hover:bg-[#F2F6F1] hover:text-[#102A1B]" aria-label="Tutup">
                <x-ikon nama="silang" kelas="h-4 w-4" />
            </button>
        </div>

        <div class="space-y-4 overflow-y-auto px-4 py-4 text-sm leading-relaxed text-[#4F6758] sm:px-6 sm:py-5">
            <p class="font-medium text-[#102A1B]">Dengan mengajukan penyewaan alat camping di RimbaCamp, saya sebagai pelanggan menyatakan dan menyetujui seluruh ketentuan berikut ini:</p>

            <div class="rounded-xl border border-emerald-950/[0.06] bg-[#F6F8F5] p-4">
                <h4 class="font-semibold text-[#102A1B]">1. Pengambilan dan Pengembalian di Toko (Self-Pickup)</h4>
                <p class="mt-1 text-xs leading-relaxed text-[#4F6758]">Seluruh proses pengambilan maupun pengembalian perlengkapan wajib dilakukan secara langsung di toko fisik RimbaCamp sesuai tanggal sewa dan tanggal kembali yang tertera pada pesanan. Pelanggan wajib memeriksa kondisi serta jumlah kelengkapan standar bersama petugas saat serah terima berlangsung.</p>
            </div>

            <div class="rounded-xl border border-emerald-950/[0.06] bg-[#F6F8F5] p-4">
                <h4 class="font-semibold text-[#102A1B]">2. Penyerahan Jaminan KTP Fisik Asli</h4>
                <p class="mt-1 text-xs leading-relaxed text-[#4F6758]">Pelanggan wajib menyerahkan satu kartu KTP fisik asli yang masih berlaku dan sesuai dengan nomor 16 digit NIK yang diisikan pada formulir checkout. Identitas selain KTP tidak dapat diterima sebagai jaminan. KTP fisik akan disimpan secara aman oleh pihak toko selama masa sewa dan dikembalikan setelah seluruh alat kembali dalam kondisi lengkap.</p>
            </div>

            <div class="rounded-xl border border-emerald-950/[0.06] bg-[#F6F8F5] p-4">
                <h4 class="font-semibold text-[#102A1B]">3. Tanggung Jawab Kelengkapan, Kerusakan, dan Keterlambatan</h4>
                <p class="mt-1 text-xs leading-relaxed text-[#4F6758]">Pelanggan bertanggung jawab penuh menjaga kebersihan, keutuhan fungsi, dan kelengkapan standar alat selama masa penyewaan. Apabila terjadi keterlambatan pengembalian melewati jadwal, kehilangan bagian alat, atau kerusakan akibat kelalaian penggunaan, pelanggan bersedia melunasi sisa pembayaran serta biaya denda sesuai ketentuan yang berlaku di toko.</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-emerald-950/[0.06] bg-[#F7FAF7] px-6 py-4">
            <button type="button" id="tombol-batal-modal" class="tombol-garis px-4 py-2 text-xs">Tutup</button>
            <button type="button" id="tombol-setuju-modal" class="tombol-utama px-4 py-2 text-xs">Saya Mengerti &amp; Setuju</button>
        </div>
    </div>
</div>
@endsection

@push('skrip')
<script>
    // Perbarui nominal bayar sesuai tipe pembayaran
    document.querySelectorAll('input[name="tipe_pembayaran"]').forEach((pilihan) => {
        pilihan.addEventListener('change', () => document.getElementById('bayar-sekarang').textContent = pilihan.dataset.nominal);
    });

    const masukanNik = document.getElementById('nik');
    const tombolNik = document.getElementById('tombol-cek-nik');
    const hasilNik = document.getElementById('hasil-nik');
    const kepalaHasil = document.getElementById('kepala-hasil-nik');
    const isiHasil = document.getElementById('isi-hasil-nik');

    const tampilkanHasil = (berhasil, pesan, data = null) => {
        hasilNik.classList.remove('hidden');
        hasilNik.className = `mt-4 overflow-hidden rounded-xl border ${berhasil ? 'border-emerald-200/80' : 'border-red-200/80'}`;
        kepalaHasil.className = `flex items-center gap-2 px-4 py-2.5 text-sm font-medium ${berhasil ? 'bg-emerald-50/70 text-[#14532D]' : 'bg-red-50/70 text-red-700'}`;
        kepalaHasil.textContent = pesan;
        isiHasil.replaceChildren();
        isiHasil.classList.toggle('hidden', !data);
        isiHasil.classList.toggle('grid', !!data);
        if (!data) return;
        const label = { jenis_kelamin: 'Jenis Kelamin', tanggal_lahir: 'Tanggal Lahir', provinsi: 'Provinsi', kota_kabupaten: 'Kota/Kabupaten', kecamatan: 'Kecamatan', kode_pos: 'Kode Pos' };
        Object.entries(label).forEach(([kunci, judul]) => {
            const sel = document.createElement('div');
            sel.className = 'bg-white px-4 py-3';
            sel.innerHTML = '<dt class="text-xs text-zinc-500"></dt><dd class="mt-0.5 text-sm font-medium text-zinc-900"></dd>';
            sel.querySelector('dt').textContent = judul;
            sel.querySelector('dd').textContent = data[kunci] ?? '-';
            isiHasil.appendChild(sel);
        });
    };

    let sedangCekNik = false;
    const jalankanCekNik = async (nilaiNik) => {
        const nikBersih = String(nilaiNik ?? masukanNik.value ?? '').replace(/\D/g, '').slice(0, 16);
        if (nikBersih.length !== 16 || sedangCekNik) return;

        sedangCekNik = true;
        tombolNik.disabled = true;
        document.getElementById('putar-nik').classList.remove('hidden');
        document.getElementById('teks-cek-nik').textContent = 'Memeriksa';

        try {
            const respon = await fetch(@json(route('pelanggan.cek-nik')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ nik: nikBersih }),
            });
            const hasil = await respon.json();
            tampilkanHasil(!!hasil.berhasil, hasil.pesan ?? hasil.message ?? 'NIK tidak valid.', hasil.berhasil ? hasil.data : null);
        } catch {
            tampilkanHasil(false, 'Pratinjau NIK gagal dimuat sementara. Anda tetap dapat mengajukan penyewaan untuk diverifikasi server.');
        } finally {
            sedangCekNik = false;
            document.getElementById('putar-nik').classList.add('hidden');
            document.getElementById('teks-cek-nik').textContent = 'Cek NIK';
            tombolNik.disabled = masukanNik.value.replace(/\D/g, '').length !== 16;
        }
    };

    window.cekNikCheckout = jalankanCekNik;
    tombolNik.addEventListener('click', () => jalankanCekNik(masukanNik.value));

    // Kontrol modal pernyataan pelanggan
    const modalPernyataan = document.getElementById('modal-pernyataan');
    const bukaModal = () => {
        modalPernyataan.classList.remove('hidden');
        modalPernyataan.classList.add('flex');
    };
    const tutupModal = () => {
        modalPernyataan.classList.add('hidden');
        modalPernyataan.classList.remove('flex');
    };

    document.getElementById('tombol-buka-modal').addEventListener('click', bukaModal);
    document.getElementById('tombol-tutup-modal').addEventListener('click', tutupModal);
    document.getElementById('tombol-batal-modal').addEventListener('click', tutupModal);
    modalPernyataan.addEventListener('click', (e) => {
        if (e.target === modalPernyataan) tutupModal();
    });
    document.getElementById('tombol-setuju-modal').addEventListener('click', () => {
        const checkbox = document.getElementById('setuju_ketentuan');
        checkbox.checked = true;
        checkbox.dispatchEvent(new Event('change', { bubbles: true }));
        window.dispatchEvent(new CustomEvent('setuju-ketentuan-modal'));
        tutupModal();
    });
</script>
@endpush
