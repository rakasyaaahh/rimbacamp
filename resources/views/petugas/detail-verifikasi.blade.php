@extends('layouts.dashboard')

@section('judul', 'Verifikasi '.$penyewaan->kode_booking)

@section('konten')
@php
    $pelanggan = $penyewaan->pelanggan;
    $sisaBayar = $penyewaan->sisaTagihan();
    $dpBelumLunas = $penyewaan->adalahDpBelumLunas();
    $nikValid = $dataApiNik['berhasil'] ?? false;
    $dataWilayah = $nikValid ? $dataApiNik['data'] : [];
    $nilaiTaksiranUnit = \App\Models\Denda::hitungNilaiUnit($penyewaan);
    $tarifHarianTransaksi = \App\Models\Denda::hitungTarifHarian($penyewaan);
    $tarifTelatPerHari = (int) round(\App\Models\Denda::hitungTarifTelatPerHari($penyewaan));
    $aturanTelat = \App\Models\Denda::ambilAturanKeterlambatan();
    $tanggalKembali = \Carbon\Carbon::parse($penyewaan->tanggal_kembali)->startOfDay();
    $hariTerlambat = \Carbon\Carbon::today()->gt($tanggalKembali)
        ? (int) $tanggalKembali->diffInDays(\Carbon\Carbon::today())
        : 0;
    $dendaTerlambatOtomatis = (int) round(\App\Models\Denda::hitungDendaKeterlambatan($penyewaan, $hariTerlambat));
    $metodeDefaultPelunasan = $daftarMetodePelunasan->firstWhere('type', 'cash')?->name
        ?? $daftarMetodePelunasan->first()?->name
        ?? 'Tunai di Toko';
@endphp

<div x-data="{
    modalPelunasan: false,
    modalGambar: false,
    gambarPreviewUrl: '',
    gambarPreviewJudul: '',
    bukaGambar(url, judul) {
        this.gambarPreviewUrl = url;
        this.gambarPreviewJudul = judul;
        this.modalGambar = true;
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('petugas.antrean') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-zinc-500 transition hover:text-zinc-900">
            <x-ikon nama="panah-kiri" kelas="h-3.5 w-3.5" />
            Kembali ke antrean
        </a>

        <div class="flex flex-wrap items-center gap-2">
            @if ($dpBelumLunas)
                <button type="button" @click="modalPelunasan = true" class="tombol-utama px-3.5 py-1.5 text-xs">
                    Input Pelunasan DP
                </button>
            @endif
            <a href="{{ route('petugas.verifikasi.struk', $penyewaan) }}" target="_blank" class="tombol-garis px-3.5 py-1.5 text-xs">
                <x-ikon nama="laporan" kelas="h-3.5 w-3.5" />
                Cetak Struk
            </a>
        </div>
    </div>

    <div class="mt-4 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex items-center gap-3.5">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#14532D] text-base font-semibold text-emerald-50">
                {{ strtoupper(substr($pelanggan->nama_lengkap, 0, 1)) }}
            </span>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-lg font-semibold tracking-tight text-[#102A1B]">{{ $pelanggan->nama_lengkap }}</h2>
                    @if ($penyewaan->is_offline)
                        <span class="rounded-full bg-[#E8F1EB] px-2.5 py-0.5 text-[11px] font-semibold text-[#133A22]">Pesanan Offline (Walk-in)</span>
                    @endif
                </div>
                <p class="mt-0.5 flex flex-wrap items-center gap-x-3 text-xs text-[#546C5D]">
                    <span class="font-mono text-[#102A1B]">{{ $penyewaan->kode_booking }}</span>
                    <span class="tabular-nums">{{ $pelanggan->no_hp ?? '-' }}</span>
                    <span>{{ $pelanggan->email }}</span>
                </p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-lencana-status :status="$penyewaan->status_sewa" />
            <x-lencana-status :status="$penyewaan->status_jaminan_ktp" />
            @if ($dpBelumLunas)
                <span class="inline-flex items-center rounded-full border border-amber-900/10 bg-[#FEF3DC] px-3 py-1 text-xs font-medium text-[#854D0E] tabular-nums">
                    DP Dibayar (Sisa: @rupiah($sisaBayar))
                </span>
            @elseif ($penyewaan->adalahDpSudahLunas())
                <span class="inline-flex items-center rounded-full border border-[#14532D]/15 bg-[#DCF1E3] px-3 py-1 text-xs font-medium text-[#14532D]">
                    DP Lunas
                </span>
            @endif
        </div>
    </div>

    <div class="kartu mt-6 p-6">
        <x-alur-sewa :status="$penyewaan->status_sewa" />
    </div>

    {{-- Perbandingan dokumen dan data NIK berdampingan --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        {{-- Bukti Pembayaran Awal / DP Awal --}}
        <section class="kartu overflow-hidden">
            <div class="flex items-center justify-between border-b border-zinc-200/80 px-5 py-3.5">
                <h3 class="flex items-center gap-2 text-sm font-semibold text-zinc-900">
                    <x-ikon nama="kartu" kelas="h-4 w-4 text-zinc-400" />
                    {{ ($penyewaan->tipe_pembayaran === 'dp' || $penyewaan->payment_type === 'dp') ? 'Bukti DP Awal' : 'Bukti Pembayaran' }}
                </h3>
                @if ($penyewaan->bukti_bayar_url)
                    <button type="button" @click="bukaGambar(@js($penyewaan->bukti_bayar_url), 'Bukti Pembayaran Awal')" class="inline-flex items-center gap-1 text-xs font-medium text-[#14532D] hover:underline">
                        <x-ikon nama="mata" kelas="h-3.5 w-3.5" />
                        Perbesar
                    </button>
                @endif
            </div>
            <div class="flex aspect-[4/3] items-center justify-center bg-[#F4F4F5] p-3">
                @if ($penyewaan->bukti_bayar_url)
                    <img src="{{ $penyewaan->bukti_bayar_url }}" alt="Bukti Pembayaran Awal" class="max-h-full rounded-lg object-contain">
                @else
                    <p class="text-center text-xs text-zinc-500">
                        {{ $penyewaan->paymentMethod?->type === 'cash' ? 'Pembayaran Tunai di Toko (tanpa lampiran transfer)' : 'Berkas tidak tersedia' }}
                    </p>
                @endif
            </div>
            <div class="border-t border-zinc-200/80 bg-[#FAFAFA] px-5 py-2.5 text-xs text-zinc-600">
                Metode: <strong class="text-zinc-900">{{ $penyewaan->paymentMethod?->name ?? 'Transfer Bank' }}</strong>
            </div>
        </section>

        {{-- Foto KTP Jaminan --}}
        <section class="kartu overflow-hidden">
            <div class="flex items-center justify-between border-b border-zinc-200/80 px-5 py-3.5">
                <h3 class="flex items-center gap-2 text-sm font-semibold text-zinc-900">
                    <x-ikon nama="identitas" kelas="h-4 w-4 text-zinc-400" />
                    Foto KTP Jaminan
                </h3>
                @if ($penyewaan->foto_ktp_url)
                    <button type="button" @click="bukaGambar(@js($penyewaan->foto_ktp_url), 'Foto KTP Jaminan')" class="inline-flex items-center gap-1 text-xs font-medium text-[#14532D] hover:underline">
                        <x-ikon nama="mata" kelas="h-3.5 w-3.5" />
                        Perbesar
                    </button>
                @endif
            </div>
            <div class="flex aspect-[4/3] items-center justify-center bg-[#F4F4F5] p-3">
                @if ($penyewaan->foto_ktp_url)
                    <img src="{{ $penyewaan->foto_ktp_url }}" alt="Foto KTP Jaminan" class="max-h-full rounded-lg object-contain">
                @else
                    <p class="text-center text-xs text-zinc-500">
                        {{ $penyewaan->ktp_physical_match ? 'KTP fisik asli diverifikasi langsung oleh petugas di toko' : 'Berkas tidak tersedia' }}
                    </p>
                @endif
            </div>
            <div class="border-t border-zinc-200/80 bg-[#FAFAFA] px-5 py-2.5 text-xs text-zinc-600">
                Status KTP: <strong class="text-zinc-900">{{ \App\Models\Penyewaan::LABEL_STATUS[$penyewaan->status_jaminan_ktp] ?? $penyewaan->status_jaminan_ktp }}</strong>
            </div>
        </section>

        {{-- Data NIK --}}
        <section class="kartu overflow-hidden">
            <div class="flex items-center justify-between border-b border-zinc-200/80 px-5 py-3.5">
                <h3 class="flex items-center gap-2 text-sm font-semibold text-zinc-900">
                    <x-ikon nama="lokasi" kelas="h-4 w-4 text-zinc-400" />
                    Data NIK (parse1337)
                </h3>
                <span @class([
                    'rounded-full border px-2.5 py-0.5 text-[11px] font-medium',
                    'border-[#14532D]/15 bg-[#DCF1E3] text-[#14532D]' => $nikValid,
                    'border-[#B3261E]/15 bg-[#FDEEEC] text-[#8C1D18]' => ! $nikValid,
                ])>
                    {{ $nikValid ? 'Valid' : 'Tidak valid' }}
                </span>
            </div>
            <div class="p-5">
                <p class="text-xs text-[#546C5D]">NIK yang diinput</p>
                <p class="mt-1 rounded-xl border border-emerald-950/[0.06] bg-[#F6F8F5] px-3 py-2 font-mono text-sm tracking-widest text-[#102A1B]">{{ $pelanggan->nik ?? '-' }}</p>

                @if ($nikValid)
                    <dl class="mt-4 divide-y divide-zinc-100 text-sm">
                        @foreach (['jenis_kelamin' => 'Jenis kelamin', 'tanggal_lahir' => 'Tanggal lahir', 'provinsi' => 'Provinsi', 'kota_kabupaten' => 'Kota/Kab.', 'kecamatan' => 'Kecamatan', 'kode_pos' => 'Kode pos'] as $kunciWilayah => $labelWilayah)
                            <div class="flex justify-between gap-4 py-2">
                                <dt class="text-zinc-500">{{ $labelWilayah }}</dt>
                                <dd class="text-right font-medium text-zinc-900 tabular-nums">{{ $dataWilayah[$kunciWilayah] ?? '-' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @else
                    <div class="mt-4 flex items-start gap-2 rounded-lg border border-red-200/80 bg-red-50/60 p-3 text-xs text-red-700">
                        <x-ikon nama="peringatan" kelas="h-4 w-4 shrink-0" />
                        {{ $dataApiNik['pesan'] ?? 'Pelanggan belum mengisi NIK.' }}
                    </div>
                @endif
            </div>
        </section>
    </div>

    {{-- Bagian Bukti Pelunasan DP (jika DP sudah dilunasi) --}}
    @if ($penyewaan->settled_at)
        <section class="kartu mt-6 overflow-hidden">
            <div class="flex items-center justify-between border-b border-zinc-200/80 px-6 py-3.5">
                <div class="flex items-center gap-2">
                    <x-ikon nama="cek-lingkaran" kelas="h-4 w-4 text-[#14532D]" />
                    <h3 class="text-sm font-semibold text-zinc-900">Bukti Pelunasan DP</h3>
                </div>
                @if ($penyewaan->settlement_proof_url)
                    <button type="button" @click="bukaGambar(@js($penyewaan->settlement_proof_url), 'Bukti Pelunasan DP')" class="inline-flex items-center gap-1 text-xs font-medium text-[#14532D] hover:underline">
                        <x-ikon nama="mata" kelas="h-3.5 w-3.5" />
                        Perbesar Bukti
                    </button>
                @endif
            </div>
            <div class="grid gap-6 p-6 md:grid-cols-12">
                <div class="md:col-span-4">
                    <div class="flex aspect-[4/3] items-center justify-center rounded-lg border border-zinc-200 bg-[#F4F4F5] p-3">
                        @if ($penyewaan->settlement_proof_url)
                            <img src="{{ $penyewaan->settlement_proof_url }}" alt="Bukti Pelunasan DP" class="max-h-full rounded object-contain">
                        @else
                            <span class="text-xs text-zinc-400">Tidak ada gambar</span>
                        @endif
                    </div>
                </div>
                <div class="flex flex-col justify-center md:col-span-8">
                    <dl class="grid gap-4 sm:grid-cols-2">
                        <div class="rounded-xl border border-emerald-950/[0.06] bg-[#F6F8F5] p-3.5">
                            <dt class="text-xs text-[#546C5D]">Metode Pelunasan</dt>
                            <dd class="mt-1 text-sm font-semibold text-[#102A1B]">{{ $penyewaan->settlement_method ?? '-' }}</dd>
                        </div>
                        <div class="rounded-xl border border-emerald-950/[0.06] bg-[#F6F8F5] p-3.5">
                            <dt class="text-xs text-[#546C5D]">Waktu Pelunasan</dt>
                            <dd class="mt-1 text-sm font-semibold text-[#102A1B] tabular-nums">{{ $penyewaan->settled_at->locale('id')->translatedFormat('d M Y, H:i') }}</dd>
                        </div>
                        <div class="rounded-xl border border-emerald-950/[0.06] bg-[#F6F8F5] p-3.5">
                            <dt class="text-xs text-[#546C5D]">Diproses Oleh</dt>
                            <dd class="mt-1 text-sm font-semibold text-[#102A1B]">{{ $penyewaan->settledBy?->nama_lengkap ?? '-' }}</dd>
                        </div>
                        <div class="rounded-xl border border-emerald-950/[0.06] bg-[#F6F8F5] p-3.5">
                            <dt class="text-xs text-[#546C5D]">Status Pembayaran</dt>
                            <dd class="mt-1 text-sm font-semibold text-[#14532D]">Lunas (@rupiah($penyewaan->total_harga))</dd>
                        </div>
                    </dl>
                    @if ($penyewaan->settlement_note)
                        <p class="mt-3 text-xs text-zinc-600">Catatan: {{ $penyewaan->settlement_note }}</p>
                    @endif
                </div>
            </div>
        </section>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        {{-- Rincian pesanan & pembayaran --}}
        <section class="kartu p-6 lg:col-span-1">
            <h3 class="text-sm font-semibold text-zinc-900">Rincian Pesanan</h3>
            <div class="mt-4 space-y-4">
                @foreach ($penyewaan->detailPenyewaan as $detail)
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-zinc-900">{{ $detail->alat->nama_alat ?? '-' }}</p>
                            <p class="text-xs text-zinc-500 tabular-nums">
                                {{ $detail->alat->kategori->nama_kategori ?? 'Perlengkapan' }} &middot; {{ $detail->jumlah }} unit &times; @rupiah($detail->harga_satuan)
                            </p>
                            <p class="mt-1 text-xs leading-relaxed text-zinc-500">{{ $detail->alat->kelengkapan_standar ?? '' }}</p>
                        </div>
                        <span class="shrink-0 text-xs font-semibold text-zinc-900 tabular-nums">@rupiah($detail->subtotal)</span>
                    </div>
                @endforeach
            </div>
            <dl class="mt-5 space-y-2.5 border-t border-zinc-200 pt-4 text-sm">
                <div class="flex justify-between">
                    <dt class="text-zinc-500">Jadwal</dt>
                    <dd class="text-zinc-900 tabular-nums">{{ $penyewaan->tanggal_sewa->locale('id')->translatedFormat('d M') }} &ndash; {{ $penyewaan->tanggal_kembali->locale('id')->translatedFormat('d M Y') }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-zinc-500">Metode awal</dt>
                    <dd class="text-zinc-900">{{ $penyewaan->paymentMethod?->name ?? 'Transfer' }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-zinc-500">Total sewa</dt>
                    <dd class="font-semibold text-zinc-900 tabular-nums">@rupiah($penyewaan->total_harga)</dd>
                </div>
                @if ($penyewaan->tipe_pembayaran === 'dp' || $penyewaan->payment_type === 'dp')
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">DP awal</dt>
                        <dd class="font-medium text-zinc-900 tabular-nums">@rupiah($penyewaan->nominalDpAwal())</dd>
                    </div>
                @endif
                <div class="flex justify-between">
                    <dt class="text-zinc-500">Total dibayar</dt>
                    <dd class="font-semibold text-[#14532D] tabular-nums">@rupiah($penyewaan->jumlah_dibayar)</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-zinc-500">Sisa pelunasan</dt>
                    <dd @class(['font-semibold tabular-nums', 'text-red-700' => $sisaBayar > 0, 'text-zinc-900' => $sisaBayar == 0])>@rupiah($sisaBayar)</dd>
                </div>
            </dl>

            @if ($dpBelumLunas)
                <button type="button" @click="modalPelunasan = true" class="tombol-utama mt-5 w-full">
                    Input Pelunasan DP
                </button>
            @endif
        </section>

        {{-- Panel aksi petugas --}}
        <section class="kartu p-6 lg:col-span-2">
            <h3 class="text-sm font-semibold text-zinc-900">Tindakan Petugas</h3>

            @if ($penyewaan->status_sewa === 'menunggu_acc')
                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <form action="{{ route('petugas.verifikasi.setujui', $penyewaan) }}" method="POST" class="flex flex-col rounded-xl border border-emerald-200/80 bg-emerald-50/40 p-5">
                        @csrf
                        @method('PATCH')
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#14532D] text-white">
                            <x-ikon nama="cek" kelas="h-4 w-4" />
                        </span>
                        <p class="mt-4 font-semibold text-zinc-900">ACC Pesanan</p>
                        <p class="mt-1 flex-1 text-sm text-zinc-600">Bukti bayar valid dan NIK sesuai foto KTP. Status menjadi Siap Diambil.</p>
                        <button type="submit" class="tombol-utama mt-5 w-full">Setujui Pesanan</button>
                    </form>

                    <form action="{{ route('petugas.verifikasi.tolak', $penyewaan) }}" method="POST" class="flex flex-col rounded-xl border border-red-200/80 bg-red-50/40 p-5">
                        @csrf
                        @method('PATCH')
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-red-700 text-white">
                            <x-ikon nama="silang" kelas="h-4 w-4" />
                        </span>
                        <p class="mt-4 font-semibold text-zinc-900">Tolak Pesanan</p>
                        <textarea name="catatan_penolakan" rows="2" required minlength="5" placeholder="Tulis alasan penolakan..." class="kolom-input mt-3 flex-1">{{ old('catatan_penolakan') }}</textarea>
                        <button type="submit" class="tombol-bahaya mt-3 w-full">Tolak Pesanan</button>
                    </form>
                </div>
            @elseif ($penyewaan->status_sewa === 'siap_diambil')
                <form action="{{ route('petugas.verifikasi.serah-terima', $penyewaan) }}" method="POST" class="mt-4 rounded-xl border border-zinc-200 bg-[#F7F8F7] p-5">
                    @csrf
                    @method('PATCH')
                    <div class="flex items-start gap-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#14532D] text-white">
                            <x-ikon nama="serah" kelas="h-4 w-4" />
                        </span>
                        <div>
                            <p class="font-semibold text-zinc-900">Serah Terima di Toko</p>
                            <ul class="mt-2 space-y-1.5 text-sm text-zinc-600">
                                <li class="flex items-center gap-2"><x-ikon nama="cek" kelas="h-4 w-4 text-[#14532D]" /> Cocokkan KTP fisik dengan NIK di atas, lalu tahan di toko</li>
                                @if ($sisaBayar > 0)
                                    <li class="flex items-center gap-2"><x-ikon nama="peringatan" kelas="h-4 w-4 text-amber-700" /> Terdapat sisa pelunasan DP sebesar <strong class="text-zinc-900 tabular-nums">@rupiah($sisaBayar)</strong> — gunakan tombol <strong>Input Pelunasan DP</strong> untuk mencatat bukti pelunasan</li>
                                @else
                                    <li class="flex items-center gap-2"><x-ikon nama="cek" kelas="h-4 w-4 text-[#14532D]" /> Pembayaran sudah lunas</li>
                                @endif
                                <li class="flex items-center gap-2"><x-ikon nama="cek" kelas="h-4 w-4 text-[#14532D]" /> Serahkan alat beserta kelengkapan standar</li>
                            </ul>
                        </div>
                    </div>
                    <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                        <button type="submit" class="tombol-utama w-full sm:w-auto">Konfirmasi Serah Terima</button>
                        @if ($dpBelumLunas)
                            <button type="button" @click="modalPelunasan = true" class="tombol-garis w-full sm:w-auto">
                                Input Pelunasan DP Sekarang
                            </button>
                        @endif
                    </div>
                </form>
            @elseif ($penyewaan->status_sewa === 'sedang_disewa')
                @php
                    $dendaBelumLunasTersimpan = (int) $penyewaan->denda->where('status_bayar', 'belum_lunas')->sum('nominal_denda');
                @endphp

                @if ($dpBelumLunas)
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-300 bg-amber-50/80 p-4 text-sm">
                        <div>
                            <p class="font-semibold text-amber-950">Lunasi DP terlebih dahulu (Sisa: <span class="tabular-nums">@rupiah($sisaBayar)</span>)</p>
                            <p class="mt-0.5 text-xs text-amber-800">Pesanan tidak dapat diselesaikan atau diproses pengembaliannya sebelum sisa pembayaran DP dilunasi.</p>
                        </div>
                        <button type="button" @click="modalPelunasan = true" class="tombol-utama px-4 py-2 text-xs">
                            Input Pelunasan DP
                        </button>
                    </div>
                @endif

                <form action="{{ route('petugas.verifikasi.pengembalian', $penyewaan) }}" method="POST"
                    x-data="{
                        dpBelumLunas: {{ $dpBelumLunas ? 'true' : 'false' }},
                        sisaDp: {{ (int) $sisaBayar }},
                        tanggalBatas: '{{ $tanggalKembali->toDateString() }}',
                        tanggalAktual: '{{ old('tanggal_dikembalikan_aktual', now()->toDateString()) }}',
                        tarifTelatPerHari: {{ $tarifTelatPerHari }},
                        persen: {{ old('persen_kerusakan', 0) }},
                        nilaiUnit: {{ $nilaiTaksiranUnit }},
                        dendaTersimpan: {{ $dendaBelumLunasTersimpan }},
                        dendaDilunasi: {{ old('status_bayar_denda') === 'lunas' ? 'true' : 'false' }},
                        get hariTerlambat() {
                            if (!this.tanggalAktual || !this.tanggalBatas) return 0;
                            const batas = new Date(this.tanggalBatas + 'T00:00:00Z');
                            const aktual = new Date(this.tanggalAktual + 'T00:00:00Z');
                            if (Number.isNaN(batas.getTime()) || Number.isNaN(aktual.getTime()) || aktual <= batas) return 0;
                            return Math.round((aktual - batas) / (1000 * 60 * 60 * 24));
                        },
                        get dendaTelat() { return this.hariTerlambat * this.tarifTelatPerHari },
                        get dendaKerusakan() { return Math.round(this.nilaiUnit * (Math.min(100, Math.max(0, Number(this.persen) || 0)) / 100)) },
                        get totalDenda() { return this.dendaKerusakan + this.dendaTelat + this.dendaTersimpan },
                        get totalAkhirKembali() { return (this.dpBelumLunas ? this.sisaDp : 0) + this.totalDenda },
                        formatRp(n) { return 'Rp ' + Number(n || 0).toLocaleString('id-ID') }
                    }"
                    @class([
                        'mt-4 rounded-2xl border p-5',
                        'border-emerald-950/[0.08] bg-[#F6F8F5]' => ! $dpBelumLunas,
                        'border-emerald-950/[0.06] bg-stone-50/70 opacity-75' => $dpBelumLunas,
                    ])>
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status_bayar_denda" :value="totalDenda > 0 ? (dendaDilunasi ? 'lunas' : 'belum_lunas') : 'lunas'">

                    <div class="flex items-start gap-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#102A1B] text-white">
                            <x-ikon nama="kembali" kelas="h-4 w-4" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-semibold text-[#102A1B]">Pengembalian di Toko &amp; Selesaikan Pesanan</p>
                                @if ($dpBelumLunas)
                                    <span class="rounded-full border border-amber-900/10 bg-[#FEF3DC] px-3 py-0.5 text-xs font-medium text-[#854D0E]">
                                        Lunasi DP terlebih dahulu
                                    </span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-[#546C5D]">
                                Batas jadwal kembali: <strong class="text-[#102A1B]">{{ $tanggalKembali->locale('id')->translatedFormat('d M Y') }}</strong> &middot;
                                Nilai taksiran ganti unit (10x tarif harian): <strong class="text-[#102A1B] tabular-nums">@rupiah($nilaiTaksiranUnit)</strong>
                            </p>

                            <fieldset @disabled($dpBelumLunas) class="mt-4 space-y-4">
                                {{-- Blok 1: Status Waktu Pengembalian & Denda Keterlambatan (Otomatis) --}}
                                <div class="rounded-xl border border-emerald-950/[0.08] bg-white p-4">
                                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                        <div>
                                            <p class="text-xs font-semibold uppercase tracking-wider text-[#546C5D]">1. Denda Keterlambatan (Otomatis)</p>
                                            <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                                <span
                                                    x-show="hariTerlambat === 0"
                                                    class="inline-flex items-center gap-1.5 rounded-full border border-[#14532D]/15 bg-[#DCF1E3] px-3 py-1 text-xs font-semibold text-[#14532D]"
                                                >
                                                    <span class="h-1.5 w-1.5 rounded-full bg-[#166534]"></span>
                                                    Tepat Waktu &middot; 0 hari terlambat
                                                </span>
                                                <span
                                                    x-show="hariTerlambat > 0"
                                                    x-cloak
                                                    class="inline-flex items-center gap-1.5 rounded-full border border-rose-900/10 bg-[#FFE4E6] px-3 py-1 text-xs font-semibold text-[#9F1239]"
                                                >
                                                    <span class="h-1.5 w-1.5 rounded-full bg-[#E11D48]"></span>
                                                    Terlambat <span x-text="hariTerlambat"></span> Hari
                                                </span>
                                            </div>
                                        </div>

                                        <div class="w-full sm:w-48">
                                            <label for="tanggal_dikembalikan_aktual" class="label-input">Tanggal Kembali Aktual</label>
                                            <input
                                                type="date"
                                                id="tanggal_dikembalikan_aktual"
                                                name="tanggal_dikembalikan_aktual"
                                                x-model="tanggalAktual"
                                                min="{{ $penyewaan->tanggal_sewa->toDateString() }}"
                                                class="kolom-input py-2 text-xs tabular-nums"
                                            >
                                        </div>
                                    </div>

                                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-950/[0.06] bg-[#F4F7F3] px-3.5 py-2.5 text-xs">
                                        <span class="text-[#4F6758]">
                                            <template x-if="hariTerlambat > 0">
                                                <span>
                                                    <strong class="text-[#102A1B]" x-text="hariTerlambat"></strong> hari &times;
                                                    <span class="tabular-nums" x-text="formatRp(tarifTelatPerHari)"></span>/hari
                                                    ({{ $aturanTelat['mode'] === 'nominal_tetap' ? 'tarif tetap toko' : $aturanTelat['persen'].'% tarif harian' }})
                                                </span>
                                            </template>
                                            <template x-if="hariTerlambat === 0">
                                                <span>Pengembalian tidak melewati jadwal kembali. Tidak ada denda keterlambatan.</span>
                                            </template>
                                        </span>
                                        <strong class="text-sm text-[#102A1B] tabular-nums" x-text="formatRp(dendaTelat)"></strong>
                                    </div>
                                </div>

                                {{-- Blok 2: Denda Kerusakan (Opsional) --}}
                                <div class="rounded-xl border border-emerald-950/[0.08] bg-white p-4 space-y-3.5">
                                    <p class="text-xs font-semibold uppercase tracking-wider text-[#546C5D]">2. Denda Kerusakan Alat (Opsional)</p>
                                    <div>
                                        <label class="label-input">Tingkat Kerusakan Alat (%)</label>
                                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-6">
                                            @foreach ([0 => '0% Baik', 10 => '10% Ringan', 25 => '25% Sedang', 50 => '50% Berat', 75 => '75% Parah', 100 => '100% Total'] as $nilaiPersen => $labelPersen)
                                                <button type="button" @click="persen = {{ $nilaiPersen }}"
                                                    :class="Number(persen) === {{ $nilaiPersen }} ? 'border-[#14532D] bg-[#14532D] text-white' : 'border-emerald-950/[0.1] bg-[#F6F8F5] text-[#243D2D] hover:border-[#AECBB8]'"
                                                    class="rounded-xl border px-2.5 py-2 text-xs font-medium transition-colors duration-200 disabled:cursor-not-allowed">
                                                    {{ $labelPersen }}
                                                </button>
                                            @endforeach
                                        </div>
                                        <div class="mt-3 flex items-center gap-3">
                                            <label for="persen_kerusakan" class="text-xs font-medium text-[#4F6758]">Persentase kustom (0 - 100%):</label>
                                            <input type="number" id="persen_kerusakan" name="persen_kerusakan" x-model.number="persen" min="0" max="100" class="kolom-input w-24 py-1.5 text-center font-mono">
                                        </div>
                                    </div>

                                    <div>
                                        <label for="catatan_kondisi" class="label-input">Catatan Kondisi Alat</label>
                                        <input type="text" id="catatan_kondisi" name="catatan_kondisi" value="{{ old('catatan_kondisi', 'Lengkap dan kondisi baik') }}" class="kolom-input">
                                    </div>
                                </div>

                                {{-- Ringkasan Total Akhir Pengembalian --}}
                                <div class="space-y-2 rounded-xl border border-emerald-950/[0.08] bg-[#F4F7F3] p-4 text-xs">
                                    <p class="font-semibold uppercase tracking-wider text-[#546C5D]">Ringkasan Total Akhir Pengembalian</p>
                                    <div class="flex justify-between pt-1 text-[#4F6758]">
                                        <span>Sisa Pelunasan DP</span>
                                        <span class="font-semibold text-[#102A1B] tabular-nums">
                                            @if ($dpBelumLunas)
                                                @rupiah($sisaBayar)
                                            @else
                                                Rp 0 (Sudah Lunas)
                                            @endif
                                        </span>
                                    </div>
                                    <div class="flex justify-between" :class="dendaTelat > 0 ? 'text-[#9F1239]' : 'text-[#4F6758]'">
                                        <span>Denda Keterlambatan (<span x-text="hariTerlambat"></span> hari)</span>
                                        <span class="font-semibold tabular-nums" x-text="formatRp(dendaTelat)"></span>
                                    </div>
                                    <div class="flex justify-between text-[#4F6758]">
                                        <span>Denda Kerusakan (<span x-text="persen"></span>% &times; @rupiah($nilaiTaksiranUnit))</span>
                                        <span class="font-semibold text-[#102A1B] tabular-nums" x-text="formatRp(dendaKerusakan)"></span>
                                    </div>
                                    @if ($dendaBelumLunasTersimpan > 0)
                                        <div class="flex justify-between text-amber-800">
                                            <span>Denda Belum Lunas Tercatat</span>
                                            <span class="font-semibold tabular-nums">@rupiah($dendaBelumLunasTersimpan)</span>
                                        </div>
                                    @endif
                                    <div class="flex justify-between border-t border-emerald-950/[0.08] pt-2.5 text-sm">
                                        <span class="font-semibold text-[#102A1B]">Total Harus Dibayar Saat Kembali</span>
                                        <span class="font-semibold text-[#14532D] tabular-nums" x-text="formatRp(totalAkhirKembali)"></span>
                                    </div>
                                </div>

                                <div x-show="totalDenda > 0" x-cloak class="rounded-xl border border-amber-900/15 bg-[#FEF3DC]/80 p-3.5">
                                    <label class="flex cursor-pointer items-start gap-2.5 text-xs text-amber-950">
                                        <input type="checkbox" x-model="dendaDilunasi" :required="totalDenda > 0 && !dpBelumLunas" class="mt-0.5 h-4 w-4 rounded border-zinc-300 accent-[#14532D]">
                                        <span>
                                            <strong class="block">Wajib Pelunasan Denda di Toko</strong>
                                            Konfirmasi bahwa total denda sebesar <strong class="tabular-nums" x-text="formatRp(totalDenda)"></strong> telah dibayar lunas bersamaan saat pengembalian alat.
                                        </span>
                                    </label>
                                </div>
                            </fieldset>
                        </div>
                    </div>

                    @if ($dpBelumLunas)
                        <button type="button" disabled class="tombol-gelap mt-5 w-full sm:w-auto">
                            Selesaikan Pesanan (Lunasi DP terlebih dahulu)
                        </button>
                    @else
                        <button type="submit" class="tombol-gelap mt-5 w-full sm:w-auto">
                            Konfirmasi Pengembalian &amp; Selesaikan Pesanan
                        </button>
                    @endif
                </form>
            @else
                <div class="mt-4 rounded-xl border border-emerald-950/[0.08] bg-[#F6F8F5] p-5 text-sm text-[#4F6758]">
                    <p>Transaksi telah berstatus <strong class="text-[#102A1B]">{{ \App\Models\Penyewaan::LABEL_STATUS[$penyewaan->status_sewa] }}</strong>{{ $penyewaan->petugas ? ' oleh '.$penyewaan->petugas->nama_lengkap : '' }}.</p>
                    @if ($penyewaan->catatan_penolakan)
                        <p class="mt-2 text-[#B3261E]">Alasan penolakan: {{ $penyewaan->catatan_penolakan }}</p>
                    @endif
                    @if ($penyewaan->tanggal_dikembalikan_aktual)
                        <p class="mt-2">
                            Dikembalikan pada <strong class="text-[#102A1B]">{{ $penyewaan->tanggal_dikembalikan_aktual->locale('id')->translatedFormat('d F Y') }}</strong>
                            @if (($penyewaan->hari_terlambat ?? 0) > 0)
                                <span class="ml-1 inline-flex items-center rounded-full border border-amber-900/10 bg-[#FEF3DC] px-2.5 py-0.5 text-[11px] font-semibold text-[#854D0E]">Terlambat {{ $penyewaan->hari_terlambat }} hari</span>
                            @else
                                <span class="ml-1 inline-flex items-center rounded-full border border-[#14532D]/15 bg-[#DCF1E3] px-2.5 py-0.5 text-[11px] font-semibold text-[#14532D]">Tepat Waktu</span>
                            @endif
                            &middot; {{ $penyewaan->catatan_kondisi }}
                        </p>
                    @endif
                </div>

                @if ($penyewaan->denda->isNotEmpty())
                    <div class="mt-4 rounded-xl border border-emerald-950/[0.08] bg-white p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-[#546C5D]">Catatan Denda Tercatat</p>
                        <div class="mt-3 space-y-2">
                            @foreach ($penyewaan->denda as $itemDenda)
                                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-emerald-950/[0.06] pt-2 text-sm">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span @class([
                                            'rounded-full border px-2.5 py-0.5 text-[11px] font-semibold capitalize',
                                            'border-amber-900/10 bg-[#FEF3DC] text-[#854D0E]' => $itemDenda->jenis_denda === 'keterlambatan',
                                            'border-rose-900/10 bg-[#FFE4E6] text-[#9F1239]' => $itemDenda->jenis_denda === 'kerusakan',
                                        ])>{{ $itemDenda->jenis_denda }}</span>
                                        <span class="text-xs text-[#4F6758]">{{ $itemDenda->keterangan }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-[#102A1B] tabular-nums">@rupiah($itemDenda->nominal_denda)</span>
                                        <span @class([
                                            'rounded-full border px-2.5 py-0.5 text-[11px] font-medium',
                                            'border-[#14532D]/15 bg-[#DCF1E3] text-[#14532D]' => $itemDenda->status_bayar === 'lunas',
                                            'border-amber-900/10 bg-[#FEF3DC] text-[#854D0E]' => $itemDenda->status_bayar !== 'lunas',
                                        ])>{{ $itemDenda->status_bayar === 'lunas' ? 'Lunas' : 'Belum Lunas' }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endif
        </section>
    </div>

    {{-- Modal Input Pelunasan DP --}}
    @if ($dpBelumLunas)
        <div x-show="modalPelunasan" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-[#07150D]/45 p-4 backdrop-blur-xs">
            <div @click.outside="modalPelunasan = false" class="kartu max-h-[88dvh] w-[calc(100%-1.5rem)] max-w-lg overflow-y-auto rounded-2xl p-4 shadow-[0_18px_44px_rgba(15,40,25,0.14)] sm:w-full sm:p-6">
                <div class="flex items-center justify-between border-b border-emerald-950/[0.06] px-6 py-4">
                    <div>
                        <h3 class="text-sm font-semibold text-[#102A1B]">Input Pelunasan DP</h3>
                        <p class="mt-0.5 font-mono text-xs text-[#61786A]">{{ $penyewaan->kode_booking }}</p>
                    </div>
                    <button type="button" @click="modalPelunasan = false" class="inline-flex h-8 w-8 items-center justify-center rounded-full text-[#667D6F] transition-colors duration-200 hover:bg-[#F2F6F1] hover:text-[#102A1B]">
                        <x-ikon nama="silang" kelas="h-4 w-4" />
                    </button>
                </div>

                <form :action="aksiPelunasan" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div class="space-y-2 rounded-xl border border-emerald-950/[0.06] bg-[#F6F8F5] p-4 text-xs">
                        <div class="flex justify-between text-zinc-600">
                            <span>Total Biaya Sewa</span>
                            <span class="font-medium text-zinc-900 tabular-nums">@rupiah($penyewaan->total_harga)</span>
                        </div>
                        <div class="flex justify-between text-zinc-600">
                            <span>DP Awal Sudah Dibayar</span>
                            <span class="font-medium text-zinc-900 tabular-nums">@rupiah($penyewaan->nominalDpAwal())</span>
                        </div>
                        <div class="flex justify-between border-t border-zinc-200 pt-2 text-sm">
                            <span class="font-semibold text-zinc-900">Sisa Tagihan Pelunasan</span>
                            <span class="font-semibold text-[#14532D] tabular-nums">@rupiah($sisaBayar)</span>
                        </div>
                    </div>

                    <div>
                        <label for="detail_settlement_method" class="label-input">Metode Pelunasan</label>
                        <select id="detail_settlement_method" name="settlement_method" required class="kolom-input">
                            @foreach ($daftarMetodePelunasan as $metode)
                                <option value="{{ $metode->name }}" @selected(old('settlement_method', $metodeDefaultPelunasan) === $metode->name)>{{ $metode->name }} ({{ $metode->labelTipe() }})</option>
                            @endforeach
                        </select>
                    </div>

                    <x-unggah-berkas nama="settlement_proof" label="Unggah Bukti Pelunasan" keterangan="Wajib unggah bukti pelunasan (foto kwitansi/nota tunai atau screenshot transfer/QRIS)." />

                    <div>
                        <label for="detail_settlement_note" class="label-input">Catatan Pelunasan (Opsional)</label>
                        <textarea id="detail_settlement_note" name="settlement_note" rows="2" class="kolom-input" placeholder="Contoh: Dilunasi tunai saat pengambilan alat">{{ old('settlement_note') }}</textarea>
                    </div>

                    <div class="flex flex-col-reverse gap-2 border-t border-zinc-200 pt-4 sm:flex-row sm:justify-end">
                        <button type="button" @click="modalPelunasan = false" class="tombol-garis w-full sm:w-auto">Batal</button>
                        <button type="submit" class="tombol-utama w-full sm:w-auto">Simpan Pelunasan DP</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Pratinjau Gambar Dokumen (mendukung Base64 Data URI tanpa terblokir browser) --}}
    <div x-show="modalGambar" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-[#07150D]/60 p-4 backdrop-blur-xs">
        <div @click.outside="modalGambar = false" class="kartu max-h-[88dvh] w-[calc(100%-1.5rem)] max-w-2xl overflow-y-auto rounded-2xl p-4 shadow-[0_18px_44px_rgba(15,40,25,0.18)] sm:w-full sm:p-6">
            <div class="flex items-center justify-between border-b border-emerald-950/[0.06] px-5 py-3.5">
                <h3 class="text-sm font-semibold text-[#102A1B]" x-text="gambarPreviewJudul"></h3>
                <button type="button" @click="modalGambar = false" class="inline-flex h-8 w-8 items-center justify-center rounded-full text-[#667D6F] transition-colors duration-200 hover:bg-[#F2F6F1] hover:text-[#102A1B]">
                    <x-ikon nama="silang" kelas="h-4 w-4" />
                </button>
            </div>
            <div class="flex flex-1 items-center justify-center overflow-auto bg-[#F4F4F5] p-4">
                <img :src="gambarPreviewUrl" :alt="gambarPreviewJudul" class="mx-auto w-full max-h-56 rounded-lg object-contain sm:max-h-64">
            </div>
            <div class="flex flex-col-reverse gap-2 border-t border-zinc-200 bg-white px-5 py-3 sm:flex-row sm:justify-end">
                <button type="button" @click="modalGambar = false" class="tombol-garis w-full text-xs sm:w-auto">Tutup</button>
                <a :href="gambarPreviewUrl" download="dokumen-rimbacamp.png" class="tombol-utama w-full text-xs sm:w-auto">Unduh Gambar</a>
            </div>
        </div>
    </div>
</div>
@endsection
