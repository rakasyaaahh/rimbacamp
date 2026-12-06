@extends('layouts.dashboard')

@section('judul', 'Input Pesanan Offline')

@section('konten')
@php
    $dataAlatJson = $daftarAlat->mapWithKeys(fn ($alat) => [
        $alat->id => [
            'id' => $alat->id,
            'nama' => $alat->nama_alat,
            'kategori' => $alat->kategori->nama_kategori ?? '-',
            'harga' => (int) round((float) $alat->harga_per_hari),
            'stok' => (int) $alat->stok_tersedia,
        ],
    ]);

    $dataPelangganJson = $daftarPelanggan->map(fn ($p) => [
        'id' => $p->id,
        'nama' => $p->nama_lengkap,
        'email' => $p->email,
        'no_hp' => $p->no_hp ?? '-',
        'nik' => $p->nik ?? '',
    ])->values();

    $dataMetodeJson = $daftarMetode->mapWithKeys(fn ($m) => [
        $m->id => [
            'id' => $m->id,
            'name' => $m->name,
            'type' => $m->type,
        ],
    ]);

    $metodeTunaiDefault = $daftarMetode->firstWhere('type', 'cash')?->id
        ?? $daftarMetode->first()?->id
        ?? '';
@endphp

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <a href="{{ route('petugas.antrean') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-[#546C5D] transition-colors duration-200 hover:text-[#102A1B]">
            <x-ikon nama="panah-kiri" kelas="h-3.5 w-3.5" />
            Kembali ke Antrean Pesanan
        </a>
        <h2 class="mt-2 text-xl font-semibold tracking-tight text-stone-900 sm:text-2xl">Input Pesanan Offline</h2>
        <p class="mt-1 text-sm text-[#4F6758]">Catat penyewaan walk-in pelanggan yang datang langsung ke toko fisik.</p>
    </div>
</div>

<form
    action="{{ route('petugas.offline.store') }}"
    method="POST"
    enctype="multipart/form-data"
    class="grid min-w-0 grid-cols-1 gap-6 lg:grid-cols-12 lg:gap-8"
    x-data="{
        modePelanggan: '{{ old('mode_pelanggan', 'baru') }}',
        cariPelanggan: '',
        userId: '{{ old('user_id', '') }}',
        daftarPelanggan: @js($dataPelangganJson),
        daftarAlat: @js($dataAlatJson),
        daftarMetode: @js($dataMetodeJson),
        tanggalSewa: '{{ old('tanggal_sewa', $hariIni) }}',
        tanggalKembali: '{{ old('tanggal_kembali', $besok) }}',
        hariIni: '{{ $hariIni }}',
        items: @js(old('items', [['alat_id' => $daftarAlat->first()?->id ? (string) $daftarAlat->first()->id : '', 'jumlah' => 1]])),
        paymentMethodId: '{{ old('payment_method_id', $metodeTunaiDefault) }}',
        tipePembayaran: '{{ old('tipe_pembayaran', 'lunas') }}',
        dpAmount: {{ (int) old('dp_amount', 0) }},
        dpDieditManual: {{ old('dp_amount') ? 'true' : 'false' }},
        statusAwal: '{{ old('status_awal', 'sedang_disewa') }}',
        nikBaru: '{{ old('nik', '') }}',

        get pelangganTersaring() {
            const q = this.cariPelanggan.trim().toLowerCase();
            if (!q) return this.daftarPelanggan;
            return this.daftarPelanggan.filter(p =>
                p.nama.toLowerCase().includes(q) ||
                p.email.toLowerCase().includes(q) ||
                (p.nik && p.nik.includes(q))
            );
        },

        get pelangganTerpilih() {
            return this.daftarPelanggan.find(p => String(p.id) === String(this.userId)) ?? null;
        },

        get durasiHari() {
            if (!this.tanggalSewa || !this.tanggalKembali) return 1;
            const d1 = new Date(this.tanggalSewa + 'T00:00:00');
            const d2 = new Date(this.tanggalKembali + 'T00:00:00');
            const diff = Math.round((d2 - d1) / (1000 * 60 * 60 * 24));
            return Math.max(1, diff);
        },

        get totalHarga() {
            return this.items.reduce((sum, row) => {
                const alat = this.daftarAlat[row.alat_id];
                if (!alat) return sum;
                const qty = Math.max(1, Number(row.jumlah) || 1);
                return sum + (alat.harga * qty * this.durasiHari);
            }, 0);
        },

        get metodeAktif() {
            return this.daftarMetode[this.paymentMethodId] ?? null;
        },

        get dpNominalOtomatis() {
            return Math.round(this.totalHarga * 0.5);
        },

        get dpFinal() {
            if (this.tipePembayaran !== 'dp') return 0;
            return this.dpDieditManual ? Number(this.dpAmount || 0) : this.dpNominalOtomatis;
        },

        get sisaPelunasan() {
            if (this.tipePembayaran !== 'dp') return 0;
            return Math.max(0, this.totalHarga - this.dpFinal);
        },

        get bayarSekarang() {
            return this.tipePembayaran === 'dp' ? this.dpFinal : this.totalHarga;
        },

        infoAlat(id) {
            return this.daftarAlat[id] ?? null;
        },

        tambahBaris() {
            this.items.push({ alat_id: '', jumlah: 1 });
        },

        hapusBaris(idx) {
            if (this.items.length > 1) {
                this.items.splice(idx, 1);
            }
        },

        tambahSatuHari(tanggalStr) {
            const dasar = (!tanggalStr || tanggalStr < this.hariIni) ? this.hariIni : tanggalStr;
            const [tahun, bulan, hari] = dasar.split('-').map(Number);
            const tanggal = new Date(Date.UTC(tahun, bulan - 1, hari + 1));
            return tanggal.toISOString().slice(0, 10);
        },

        minKembali() {
            return this.tambahSatuHari(this.tanggalSewa);
        },

        async sesuaikanTanggalDanStok() {
            if (!this.tanggalSewa || this.tanggalSewa < this.hariIni) {
                this.tanggalSewa = this.hariIni;
            }
            if (!this.tanggalKembali || this.tanggalKembali <= this.tanggalSewa) {
                this.tanggalKembali = this.minKembali();
            }
            await this.perbaruiStokTanggal();
        },

        async perbaruiStokTanggal() {
            if (!this.tanggalSewa || !this.tanggalKembali || this.tanggalKembali <= this.tanggalSewa) return;
            try {
                const url = '{{ route('petugas.offline.cek-stok') }}?tanggal_sewa=' + encodeURIComponent(this.tanggalSewa) + '&tanggal_kembali=' + encodeURIComponent(this.tanggalKembali);
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const json = await res.json();
                Object.entries(json.stok || {}).forEach(([id, stok]) => {
                    if (this.daftarAlat[id]) {
                        this.daftarAlat[id].stok = Number(stok);
                    }
                });
            } catch (e) {}
        },

        formatRp(n) {
            return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
        }
    }"
>
    @csrf

    <div class="space-y-6 lg:col-span-7">
        {{-- 1. Data Penyewa --}}
        <section class="kartu p-6">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#14532D] text-xs font-semibold text-white tabular-nums">1</span>
                    <div>
                        <h2 class="text-sm font-semibold text-zinc-900">Data Penyewa</h2>
                        <p class="text-xs text-zinc-500">Pilih pelanggan terdaftar atau input penyewa baru walk-in.</p>
                    </div>
                </div>
            </div>

            <div class="mt-5 grid grid-cols-2 gap-2 rounded-lg border border-zinc-200 bg-[#F7F8F7] p-1">
                <button
                    type="button"
                    @click="modePelanggan = 'baru'"
                    :class="modePelanggan === 'baru' ? 'bg-white text-zinc-900 shadow-xs' : 'text-zinc-600 hover:text-zinc-900'"
                    class="rounded-md px-3 py-2 text-xs font-semibold transition"
                >
                    Penyewa Baru (Walk-in)
                </button>
                <button
                    type="button"
                    @click="modePelanggan = 'terdaftar'"
                    :class="modePelanggan === 'terdaftar' ? 'bg-white text-zinc-900 shadow-xs' : 'text-zinc-600 hover:text-zinc-900'"
                    class="rounded-md px-3 py-2 text-xs font-semibold transition"
                >
                    Pelanggan Terdaftar
                </button>
                <input type="hidden" name="mode_pelanggan" :value="modePelanggan">
            </div>

            {{-- Mode 1: Pelanggan Terdaftar --}}
            <div x-show="modePelanggan === 'terdaftar'" x-cloak class="mt-4 space-y-3">
                <div>
                    <label for="cari_pelanggan" class="label-input">Cari Nama, Email, atau NIK Pelanggan</label>
                    <input
                        type="search"
                        id="cari_pelanggan"
                        x-model="cariPelanggan"
                        placeholder="Ketik nama, email, atau 16 digit NIK..."
                        class="kolom-input"
                    >
                </div>
                <div>
                    <label for="user_id" class="label-input">Pilih Pelanggan</label>
                    <select id="user_id" name="user_id" x-model="userId" :required="modePelanggan === 'terdaftar'" :disabled="modePelanggan !== 'terdaftar'" class="kolom-input">
                        <option value="">-- Pilih akun pelanggan --</option>
                        <template x-for="p in pelangganTersaring" :key="p.id">
                            <option :value="String(p.id)" x-text="p.nama + ' (' + (p.nik || 'Belum ada NIK') + ') — ' + p.email"></option>
                        </template>
                    </select>
                </div>
                <template x-if="pelangganTerpilih">
                    <div class="rounded-lg border border-zinc-200 bg-[#F7F8F7] px-4 py-3 text-xs text-zinc-600">
                        <p>Terpilih: <strong class="text-zinc-900" x-text="pelangganTerpilih.nama"></strong> &middot; HP: <span class="tabular-nums" x-text="pelangganTerpilih.no_hp"></span></p>
                    </div>
                </template>
            </div>

            {{-- Mode 2: Penyewa Baru Walk-in --}}
            <div x-show="modePelanggan === 'baru'" class="mt-4 space-y-4">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="nama_lengkap" class="label-input">Nama Lengkap (Sesuai KTP)</label>
                        <input type="text" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap') }}" :required="modePelanggan === 'baru'" :disabled="modePelanggan !== 'baru'" class="kolom-input" placeholder="Nama lengkap penyewa">
                    </div>
                    <div>
                        <div class="flex items-center justify-between">
                            <label for="nik_baru" class="label-input">NIK (16 Digit)</label>
                            <span class="mb-1.5 font-mono text-xs text-zinc-400 tabular-nums" x-text="nikBaru.length + '/16'"></span>
                        </div>
                        <input
                            type="text"
                            id="nik_baru"
                            name="nik"
                            x-model="nikBaru"
                            @input="nikBaru = nikBaru.replace(/\D/g, '').slice(0, 16)"
                            maxlength="16"
                            inputmode="numeric"
                            :required="modePelanggan === 'baru'"
                            :disabled="modePelanggan !== 'baru'"
                            class="kolom-input font-mono tracking-wider"
                            placeholder="3204xxxxxxxxxxxx"
                        >
                        <p class="mt-1 text-[11px] text-zinc-500">Jika NIK sudah terdaftar di sistem, pesanan otomatis ditautkan ke akun tersebut.</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="no_hp" class="label-input">No. HP / WhatsApp</label>
                        <input type="tel" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" :required="modePelanggan === 'baru'" :disabled="modePelanggan !== 'baru'" class="kolom-input tabular-nums" placeholder="08xxxxxxxxxx">
                    </div>
                    <div>
                        <label for="email_baru" class="label-input">Email (Opsional)</label>
                        <input type="email" id="email_baru" name="email" value="{{ old('email') }}" :disabled="modePelanggan !== 'baru'" class="kolom-input" placeholder="Kosongkan bila tidak ada">
                    </div>
                </div>
            </div>
        </section>

        {{-- 2. Jadwal Sewa & Pilihan Alat Multi-Item --}}
        <section class="kartu p-6">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#14532D] text-xs font-semibold text-white tabular-nums">2</span>
                    <div>
                        <h2 class="text-sm font-semibold text-zinc-900">Jadwal & Pilihan Alat Camping</h2>
                        <p class="text-xs text-zinc-500">Tambahkan satu atau beberapa perlengkapan sekaligus.</p>
                    </div>
                </div>
                <span class="rounded-md border border-zinc-200 bg-zinc-50 px-2.5 py-1 text-xs font-medium text-zinc-700 tabular-nums" x-text="durasiHari + ' Hari'"></span>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="tanggal_sewa" class="label-input">Tanggal Ambil</label>
                    <input type="date" id="tanggal_sewa" name="tanggal_sewa" x-model="tanggalSewa" min="{{ $hariIni }}" @change="sesuaikanTanggalDanStok()" required class="kolom-input tabular-nums">
                </div>
                <div>
                    <label for="tanggal_kembali" class="label-input">Tanggal Kembali</label>
                    <input type="date" id="tanggal_kembali" name="tanggal_kembali" x-model="tanggalKembali" :min="minKembali()" @change="sesuaikanTanggalDanStok()" required class="kolom-input tabular-nums">
                </div>
            </div>

            <div class="mt-5 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Daftar Alat Disewa</span>
                    <button type="button" @click="tambahBaris()" class="tombol-garis px-3 py-1.5 text-xs">
                        <x-ikon nama="tambah" kelas="h-3.5 w-3.5" />
                        Tambah Alat
                    </button>
                </div>

                <template x-for="(baris, idx) in items" :key="idx">
                    <div class="grid gap-3 rounded-xl border border-zinc-200 bg-[#F7F8F7] p-3.5 sm:grid-cols-12 sm:items-end">
                        <div class="sm:col-span-7">
                            <label class="mb-1 block text-xs font-medium text-zinc-700">Alat Camping</label>
                            <select :name="'items[' + idx + '][alat_id]'" x-model="baris.alat_id" required class="kolom-input bg-white">
                                <option value="">-- Pilih alat tersedia --</option>
                                <template x-for="alat in Object.values(daftarAlat)" :key="alat.id">
                                    <option
                                        :value="String(alat.id)"
                                        :disabled="alat.stok <= 0"
                                        x-text="alat.nama + ' (Stok: ' + alat.stok + ' | ' + formatRp(alat.harga) + '/hr)'"
                                    ></option>
                                </template>
                            </select>
                        </div>

                        <div class="sm:col-span-3">
                            <label class="mb-1 block text-xs font-medium text-zinc-700">Jumlah</label>
                            <input
                                type="number"
                                :name="'items[' + idx + '][jumlah]'"
                                x-model.number="baris.jumlah"
                                min="1"
                                :max="infoAlat(baris.alat_id)?.stok || 99"
                                required
                                class="kolom-input bg-white text-center font-mono tabular-nums"
                            >
                        </div>

                        <div class="flex items-center justify-between gap-2 sm:col-span-2 sm:justify-end">
                            <span class="text-xs font-semibold text-zinc-700 tabular-nums sm:hidden" x-text="infoAlat(baris.alat_id) ? formatRp(infoAlat(baris.alat_id).harga * (baris.jumlah || 1) * durasiHari) : '-'"></span>
                            <button
                                type="button"
                                @click="hapusBaris(idx)"
                                :disabled="items.length === 1"
                                class="rounded-lg border border-zinc-200 bg-white p-2.5 text-zinc-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-700 disabled:opacity-40"
                                title="Hapus baris"
                            >
                                <x-ikon nama="hapus" kelas="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        {{-- 3. Verifikasi Identitas & Pembayaran di Toko --}}
        <section class="kartu p-6">
            <div class="flex items-center gap-3">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#14532D] text-xs font-semibold text-white tabular-nums">3</span>
                <div>
                    <h2 class="text-sm font-semibold text-zinc-900">Verifikasi KTP & Pembayaran di Toko</h2>
                    <p class="text-xs text-zinc-500">Catat jaminan KTP, metode pembayaran, dan status awal barang.</p>
                </div>
            </div>

            <div class="mt-5 space-y-4">
                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-zinc-200 bg-[#F7F8F7] p-4">
                    <input type="hidden" name="ktp_physical_match" value="0">
                    <input type="checkbox" name="ktp_physical_match" value="1" @checked(old('ktp_physical_match', true)) class="mt-0.5 h-4 w-4 rounded border-zinc-300 accent-[#14532D]">
                    <span>
                        <span class="block text-sm font-medium text-zinc-900">KTP Asli Sudah Diverifikasi &amp; Ditahan di Toko</span>
                        <span class="mt-0.5 block text-xs text-zinc-500">Petugas telah memeriksa kesesuaian KTP fisik asli penyewa dan menyimpannya sebagai jaminan.</span>
                    </span>
                </label>

                <div>
                    <label for="foto_ktp_jaminan" class="label-input">Upload Foto KTP (Opsional jika KTP fisik sudah diverifikasi)</label>
                    <input type="file" id="foto_ktp_jaminan" name="foto_ktp_jaminan" accept="image/png,image/jpeg,image/webp" class="kolom-input text-base sm:text-sm">
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="payment_method_id" class="label-input">Metode Pembayaran</label>
                        <select id="payment_method_id" name="payment_method_id" x-model="paymentMethodId" required class="kolom-input">
                            @foreach ($daftarMetode as $metode)
                                <option value="{{ $metode->id }}">{{ $metode->name }} ({{ $metode->labelTipe() }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="status_awal" class="label-input">Status Awal Pesanan</label>
                        <select id="status_awal" name="status_awal" x-model="statusAwal" required class="kolom-input">
                            <option value="sedang_disewa">Sedang Disewa (Langsung Bawa Pulang)</option>
                            <option value="siap_diambil">Siap Diambil (Booking di Toko)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <span class="label-input">Jenis Pembayaran</span>
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <label class="cursor-pointer">
                            <input type="radio" name="tipe_pembayaran" value="lunas" x-model="tipePembayaran" class="peer sr-only">
                            <div class="rounded-lg border border-zinc-200 p-3.5 transition peer-checked:border-[#14532D] peer-checked:bg-emerald-50/40 peer-checked:ring-1 peer-checked:ring-[#14532D]">
                                <p class="text-sm font-semibold text-zinc-900">Lunas</p>
                                <p class="text-xs text-zinc-500">Dibayar penuh 100% sekarang</p>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="tipe_pembayaran" value="dp" x-model="tipePembayaran" class="peer sr-only">
                            <div class="rounded-lg border border-zinc-200 p-3.5 transition peer-checked:border-[#14532D] peer-checked:bg-emerald-50/40 peer-checked:ring-1 peer-checked:ring-[#14532D]">
                                <p class="text-sm font-semibold text-zinc-900">DP (Uang Muka)</p>
                                <p class="text-xs text-zinc-500">Sebagian di muka, sisa menyusul</p>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- Nominal DP bila pilih DP --}}
                <div x-show="tipePembayaran === 'dp'" x-cloak class="grid grid-cols-1 gap-4 rounded-xl border border-zinc-200 bg-[#F7F8F7] p-4 md:grid-cols-2">
                    <div>
                        <label for="dp_amount" class="label-input">Nominal DP Dibayar (Rp)</label>
                        <input
                            type="number"
                            id="dp_amount"
                            name="dp_amount"
                            :value="dpFinal"
                            @input="dpDieditManual = true; dpAmount = $event.target.value"
                            min="1"
                            :max="Math.max(1, totalHarga - 1)"
                            :disabled="tipePembayaran !== 'dp'"
                            class="kolom-input bg-white font-mono tabular-nums"
                        >
                    </div>
                    <div class="flex flex-col justify-center">
                        <span class="text-xs text-zinc-500">Sisa Pelunasan</span>
                        <p class="mt-1 text-lg font-semibold text-amber-800 tabular-nums" x-text="formatRp(sisaPelunasan)"></p>
                    </div>
                </div>

                <div>
                    <label for="offline_bukti_bayar" class="label-input">
                        Upload Bukti Pembayaran
                        <span class="font-normal text-zinc-500" x-text="metodeAktif?.type === 'cash' ? '(Opsional untuk Tunai di Toko)' : '(Foto/Screenshot Transfer atau QRIS)'"></span>
                    </label>
                    <input type="file" id="offline_bukti_bayar" name="bukti_bayar" accept="image/png,image/jpeg,image/webp" class="kolom-input text-base sm:text-sm">
                </div>
            </div>
        </section>
    </div>

    {{-- Ringkasan Transaksi Walk-in --}}
    <aside class="lg:col-span-5">
        <div class="kartu p-6 lg:sticky lg:top-20">
            <h2 class="text-base font-semibold text-zinc-900">Ringkasan Pesanan Offline</h2>
            <p class="mt-1 text-xs text-zinc-500">Kalkulasi biaya dihitung otomatis berdasarkan durasi dan item yang dipilih.</p>

            <div class="mt-5 space-y-2.5 border-t border-zinc-200 pt-4 text-sm">
                <template x-for="(baris, idx) in items" :key="idx">
                    <div class="flex justify-between gap-2" x-show="infoAlat(baris.alat_id)">
                        <span class="truncate text-zinc-600">
                            <span x-text="infoAlat(baris.alat_id)?.nama"></span>
                            (<span class="tabular-nums" x-text="(baris.jumlah || 1) + 'x &middot; ' + durasiHari + ' hr'"></span>)
                        </span>
                        <span class="shrink-0 font-medium text-zinc-900 tabular-nums" x-text="formatRp((infoAlat(baris.alat_id)?.harga || 0) * (baris.jumlah || 1) * durasiHari)"></span>
                    </div>
                </template>
            </div>

            <dl class="mt-5 space-y-2.5 border-t border-zinc-200 pt-4 text-sm">
                <div class="flex justify-between">
                    <dt class="text-zinc-500">Durasi sewa</dt>
                    <dd class="font-medium text-zinc-900 tabular-nums" x-text="durasiHari + ' hari'"></dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-zinc-500">Metode bayar</dt>
                    <dd class="font-medium text-zinc-900" x-text="metodeAktif?.name ?? '-'"></dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-zinc-500">Status awal</dt>
                    <dd class="font-medium text-zinc-900" x-text="statusAwal === 'sedang_disewa' ? 'Sedang Disewa' : 'Siap Diambil'"></dd>
                </div>
                <div class="flex justify-between border-t border-zinc-200 pt-3">
                    <dt class="font-semibold text-zinc-900">Total Biaya Sewa</dt>
                    <dd class="font-semibold text-zinc-900 tabular-nums" x-text="formatRp(totalHarga)"></dd>
                </div>
                <div x-show="tipePembayaran === 'dp'" x-cloak class="flex justify-between text-xs text-amber-800">
                    <dt>Sisa Pelunasan Nanti</dt>
                    <dd class="font-semibold tabular-nums" x-text="formatRp(sisaPelunasan)"></dd>
                </div>
                <div class="flex items-center justify-between rounded-lg bg-[#14532D] px-4 py-3 text-white">
                    <dt class="text-sm" x-text="tipePembayaran === 'dp' ? 'Bayar DP Sekarang' : 'Bayar Lunas Sekarang'"></dt>
                    <dd class="text-lg font-semibold tabular-nums" x-text="formatRp(bayarSekarang)"></dd>
                </div>
            </dl>

            <button type="submit" class="tombol-utama mt-5 w-full py-3">
                Simpan Pesanan Offline
                <x-ikon nama="panah-kanan" kelas="h-4 w-4" />
            </button>
        </div>
    </aside>
</form>
@endsection
