@extends('layouts.publik')

@section('judul', 'Keranjang Sewa')

@section('konten')
<div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="mb-2 flex items-center gap-2 text-xs font-medium text-zinc-500">
            <a href="{{ route('beranda') }}" class="transition hover:text-zinc-900">Katalog</a>
            <span>/</span>
            <span class="text-zinc-900">Keranjang Sewa</span>
        </nav>
        <h1 class="text-2xl font-semibold tracking-tight text-zinc-900">Keranjang Penyewaan</h1>
        <p class="mt-1 text-sm text-zinc-600">Anda dapat memilih beberapa perlengkapan dari berbagai kategori sekaligus dalam satu transaksi.</p>
    </div>

    <a href="{{ route('beranda') }}#katalog" class="tombol-garis w-full sm:w-auto">
        <x-ikon nama="tambah" kelas="h-4 w-4" />
        Tambah Alat Lain
    </a>
</div>

@if ($daftarItem->isEmpty())
    <div class="kartu mt-8 flex flex-col items-center px-6 py-16 text-center">
        <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-900/[0.06] text-[#14532D] ring-1 ring-emerald-950/[0.05]">
            <x-ikon nama="keranjang" kelas="h-6 w-6" />
        </span>
        <p class="mt-4 text-base font-semibold text-[#102A1B]">Keranjang sewa masih kosong</p>
        <p class="mt-1 max-w-md text-sm text-[#546C5D]">Pilih tenda, perlengkapan tidur, alat masak, atau perlengkapan outdoor lainnya dari berbagai kategori.</p>
        <a href="{{ route('beranda') }}#katalog" class="tombol-utama mt-6 px-6 py-3">
            Jelajahi Katalog
            <x-ikon nama="panah-kanan" kelas="h-4 w-4" />
        </a>
    </div>
@else
    <div class="mt-8 grid gap-8 lg:grid-cols-12">
        {{-- Daftar Item & Jadwal --}}
        <div class="space-y-4 lg:col-span-8">
            <form action="{{ route('keranjang.perbarui') }}" method="POST" class="kartu overflow-hidden">
                @csrf
                @method('PATCH')

                <div
                    class="border-b border-emerald-950/[0.06] bg-[#F7FAF7] p-4 sm:p-5"
                    x-data="{
                        hariIni: '{{ now()->toDateString() }}',
                        tglSewa: '{{ old('tanggal_sewa', $tanggalSewa) }}',
                        tglKembali: '{{ old('tanggal_kembali', $tanggalKembali) }}',
                        tambahSatuHari(tanggalStr) {
                            const dasar = (!tanggalStr || tanggalStr < this.hariIni) ? this.hariIni : tanggalStr;
                            const [tahun, bulan, hari] = dasar.split('-').map(Number);
                            const tanggal = new Date(Date.UTC(tahun, bulan - 1, hari + 1));
                            return tanggal.toISOString().slice(0, 10);
                        },
                        minKembali() {
                            return this.tambahSatuHari(this.tglSewa);
                        },
                        sesuaikanTanggal() {
                            if (!this.tglSewa || this.tglSewa < this.hariIni) {
                                this.tglSewa = this.hariIni;
                            }
                            if (!this.tglKembali || this.tglKembali <= this.tglSewa) {
                                this.tglKembali = this.minKembali();
                            }
                        }
                    }"
                >
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:gap-4">
                        <div class="grid flex-1 grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="keranjang_tanggal_sewa" class="label-input">Tanggal Ambil</label>
                                <input
                                    type="date"
                                    id="keranjang_tanggal_sewa"
                                    name="tanggal_sewa"
                                    x-model="tglSewa"
                                    min="{{ now()->toDateString() }}"
                                    @change="sesuaikanTanggal()"
                                    required
                                    class="kolom-input bg-white tabular-nums"
                                >
                            </div>
                            <div>
                                <label for="keranjang_tanggal_kembali" class="label-input">Tanggal Kembali</label>
                                <input
                                    type="date"
                                    id="keranjang_tanggal_kembali"
                                    name="tanggal_kembali"
                                    x-model="tglKembali"
                                    :min="minKembali()"
                                    @change="sesuaikanTanggal()"
                                    required
                                    class="kolom-input bg-white tabular-nums"
                                >
                            </div>
                        </div>
                        <button type="submit" class="tombol-gelap w-full shrink-0 px-4 py-2.5 text-xs sm:w-auto">
                            Perbarui Jadwal &amp; Jumlah
                        </button>
                    </div>
                    <p class="mt-2.5 text-xs text-zinc-500 tabular-nums">
                        Durasi sewa saat ini: <strong class="text-zinc-900">{{ $durasiHari }} hari</strong>
                    </p>
                </div>

                <div class="divide-y divide-emerald-950/[0.06]">
                    @foreach ($daftarItem as $item)
                        @php
                            $alat = $item->alat;
                        @endphp
                        <div class="flex flex-col gap-3.5 p-4 sm:flex-row sm:items-center sm:justify-between sm:gap-4 sm:p-5">
                            <div class="flex min-w-0 items-start gap-3.5 sm:gap-4">
                                <a href="{{ route('alat.detail', $alat) }}" class="w-20 shrink-0 overflow-hidden rounded-xl border border-emerald-950/[0.08] sm:w-24">
                                    <x-gambar-alat :alat="$alat" kelas="aspect-[4/3]" />
                                </a>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[11px] font-medium uppercase tracking-wider text-zinc-500">
                                        {{ $alat->kategori->nama_kategori ?? 'Perlengkapan' }}
                                    </p>
                                    <a href="{{ route('alat.detail', $alat) }}" class="mt-0.5 line-clamp-2 text-sm font-semibold text-zinc-900 hover:text-[#14532D]">
                                        {{ $alat->nama_alat }}
                                    </a>
                                    <p class="mt-1 text-xs text-zinc-500 tabular-nums">
                                        @rupiah($alat->harga_per_hari) / hari &middot; Tersedia: {{ $item->stok_tersedia }} unit
                                    </p>
                                    @if (! $item->stok_cukup)
                                        <p class="mt-1 text-xs font-medium text-red-700">
                                            Stok tidak cukup pada tanggal ini (maks. {{ $item->stok_tersedia }} unit)
                                        </p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-3 border-t border-zinc-100 pt-3 sm:justify-end sm:gap-4 sm:border-0 sm:pt-0">
                                <div class="flex items-center gap-2">
                                    <label for="jumlah-{{ $alat->id }}" class="text-xs text-zinc-500">Qty</label>
                                    <input
                                        type="number"
                                        id="jumlah-{{ $alat->id }}"
                                        name="jumlah[{{ $alat->id }}]"
                                        value="{{ old("jumlah.{$alat->id}", $item->jumlah) }}"
                                        min="1"
                                        max="{{ max(1, $alat->stok_total) }}"
                                        required
                                        class="kolom-input w-16 py-1.5 text-center text-sm font-semibold tabular-nums sm:w-20"
                                    >
                                </div>

                                <div class="min-w-[95px] text-right sm:min-w-[105px]">
                                    <p class="text-sm font-semibold text-zinc-900 tabular-nums">@rupiah($item->subtotal)</p>
                                    <p class="text-[11px] text-zinc-500 tabular-nums">{{ $durasiHari }} hr &times; {{ $item->jumlah }} unit</p>
                                </div>

                                <button
                                    type="submit"
                                    form="hapus-item-{{ $alat->id }}"
                                    title="Hapus dari keranjang"
                                    aria-label="Hapus {{ $alat->nama_alat }}"
                                    class="flex h-9 w-9 transform-gpu items-center justify-center rounded-full border border-emerald-950/[0.08] text-[#667D6F] transition-[background-color,border-color,color,transform] duration-200 hover:border-[#F2C6C4] hover:bg-[#FDEEEC] hover:text-[#B3261E] active:scale-95"
                                >
                                    <x-ikon nama="hapus" kelas="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </form>

            {{-- Form terpisah untuk hapus item & kosongkan keranjang --}}
            @foreach ($daftarItem as $item)
                <form id="hapus-item-{{ $item->alat->id }}" action="{{ route('keranjang.hapus', $item->alat) }}" method="POST" class="hidden">
                    @csrf
                    @method('DELETE')
                </form>
            @endforeach

            <div class="flex justify-end">
                <form action="{{ route('keranjang.kosongkan') }}" method="POST" onsubmit="return confirm('Kosongkan seluruh item dari keranjang?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-medium text-zinc-500 transition hover:text-red-700">
                        <x-ikon nama="hapus" kelas="h-3.5 w-3.5" />
                        Kosongkan Keranjang
                    </button>
                </form>
            </div>
        </div>

        {{-- Ringkasan Total --}}
        <aside class="lg:col-span-4">
            <div class="kartu p-4 sm:p-6 lg:sticky lg:top-24">
                <h2 class="text-sm font-semibold text-zinc-900">Ringkasan Keranjang</h2>

                <dl class="mt-4 space-y-2.5 border-b border-zinc-200/80 pb-4 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">Jumlah jenis alat</dt>
                        <dd class="font-medium text-zinc-900 tabular-nums">{{ $daftarItem->count() }} item</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">Total unit</dt>
                        <dd class="font-medium text-zinc-900 tabular-nums">{{ $daftarItem->sum('jumlah') }} unit</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">Kategori berbeda</dt>
                        <dd class="font-medium text-zinc-900 tabular-nums">{{ $daftarItem->pluck('alat.kategori_id')->unique()->count() }} kategori</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">Jadwal sewa</dt>
                        <dd class="text-right font-medium text-zinc-900 tabular-nums">
                            {{ \Carbon\Carbon::parse($tanggalSewa)->locale('id')->translatedFormat('d M') }} &ndash; {{ \Carbon\Carbon::parse($tanggalKembali)->locale('id')->translatedFormat('d M Y') }}
                        </dd>
                    </div>
                </dl>

                <div class="mt-4 flex items-center justify-between">
                    <span class="text-sm font-semibold text-zinc-900">Total Biaya Sewa</span>
                    <span class="text-xl font-semibold text-[#14532D] tabular-nums">@rupiah($totalHarga)</span>
                </div>

                @if ($semuaStokCukup)
                    <a href="{{ route('pelanggan.checkout-keranjang') }}" class="tombol-utama mt-5 w-full py-3">
                        Lanjut ke Checkout
                        <x-ikon nama="panah-kanan" kelas="h-4 w-4" />
                    </a>
                    @guest
                        <p class="mt-3 text-center text-xs text-zinc-500">Anda akan diarahkan untuk masuk terlebih dahulu sebelum menyelesaikan checkout.</p>
                    @endguest
                @else
                    <button type="button" disabled class="tombol-utama mt-5 w-full py-3">
                        Sesuaikan Jumlah / Jadwal Terlebih Dahulu
                    </button>
                @endif
            </div>
        </aside>
    </div>
@endif
@endsection
