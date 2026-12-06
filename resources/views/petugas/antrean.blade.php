@extends('layouts.dashboard')

@section('judul', 'Antrean Pesanan')

@section('konten')
@php
    $kartuStatistik = [
        'menunggu_acc' => ['Menunggu ACC', 'jam'],
        'siap_diambil' => ['Siap Diambil', 'toko'],
        'sedang_disewa' => ['Sedang Disewa', 'kubus'],
        'selesai' => ['Selesai', 'cek-lingkaran'],
    ];
    $metodeDefaultPelunasan = $daftarMetodePelunasan->firstWhere('type', 'cash')?->name
        ?? $daftarMetodePelunasan->first()?->name
        ?? 'Tunai di Toko';
@endphp

<div x-data="{
    modalPelunasan: false,
    aksiPelunasan: '',
    kodeBooking: '',
    namaPelanggan: '',
    totalSewa: 0,
    dpAwal: 0,
    sisaTagihan: 0,
    metodePelunasan: @js($metodeDefaultPelunasan),
    catatanPelunasan: '',
    bukaPelunasan(url, data) {
        this.aksiPelunasan = url;
        this.kodeBooking = data.kode;
        this.namaPelanggan = data.pelanggan;
        this.totalSewa = data.total;
        this.dpAwal = data.dp;
        this.sisaTagihan = data.sisa;
        this.metodePelunasan = @js($metodeDefaultPelunasan);
        this.catatanPelunasan = '';
        this.modalPelunasan = true;
    },
    formatRp(n) {
        return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
    }
}">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-xl font-semibold tracking-tight text-stone-900 sm:text-2xl">Antrean Pesanan</h2>
            <p class="mt-1 text-sm text-[#4F6758]">Verifikasi pesanan, serah terima alat, pelunasan DP, dan pengembalian di toko.</p>
        </div>
        <a href="{{ route('petugas.offline.create') }}" class="tombol-utama w-full sm:w-auto">
            <x-ikon nama="tambah" kelas="h-4 w-4" />
            <span>Input Pesanan Offline</span>
        </a>
    </div>

    {{-- Statistik antrean Material You (2x2 di mobile, 4 kolom di desktop) --}}
    <div class="mt-6 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
        @foreach ($kartuStatistik as $kunciStatus => [$labelStatistik, $ikonStatistik])
            <a
                href="{{ route('petugas.antrean', ['status' => $kunciStatus]) }}"
                @class([
                    'group min-w-0 transform-gpu rounded-2xl border bg-white p-4 shadow-[0_2px_12px_rgb(15,40,25,0.03)] transition-[transform,border-color,box-shadow] duration-300 hover:-translate-y-0.5 sm:p-5',
                    'border-[#14532D] bg-[#F7FCF8] ring-1 ring-[#14532D]/35' => $filterStatus === $kunciStatus,
                    'border-emerald-950/[0.08] hover:border-[#BFD6C7] hover:shadow-[0_10px_24px_-12px_rgba(20,83,45,0.12)]' => $filterStatus !== $kunciStatus,
                ])
            >
                <div class="flex items-start justify-between gap-2">
                    <span class="text-[11px] font-medium leading-snug text-[#546C5D] sm:text-xs">{{ $labelStatistik }}</span>
                    <span class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-900/[0.06] text-[#14532D] sm:inline-flex">
                        <x-ikon :nama="$ikonStatistik" kelas="h-[18px] w-[18px]" />
                    </span>
                </div>
                <p class="mt-2.5 text-xl font-semibold tracking-tight text-[#102A1B] tabular-nums sm:mt-3 sm:text-2xl">{{ $ringkasanAntrean[$kunciStatus] }}</p>
            </a>
        @endforeach
    </div>

    {{-- Tabel antrean --}}
    <div class="kartu-tabel mt-6">
        <div class="flex flex-col gap-3 border-b border-emerald-950/[0.06] px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-sm font-semibold text-[#102A1B]">
                {{ is_string($filterStatus) && $filterStatus !== '' ? (\App\Models\Penyewaan::LABEL_STATUS[$filterStatus] ?? 'Pesanan') : 'Semua Antrean Aktif' }}
            </h2>
            @if ($filterStatus)
                <a href="{{ route('petugas.antrean') }}" class="inline-flex items-center gap-1 rounded-full bg-[#F2F6F1] px-3 py-1 text-xs font-medium text-[#4F6758] transition-colors duration-200 hover:bg-[#E4EFE7] hover:text-[#102A1B]">
                    <x-ikon nama="silang" kelas="h-3.5 w-3.5" />
                    Hapus filter
                </a>
            @endif
        </div>

        <div class="w-full overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-emerald-950/[0.06] bg-[#F7FAF7] text-[11px] font-semibold uppercase tracking-wider text-[#556B5D]">
                    <tr>
                        <th class="px-6 py-3">Pelanggan</th>
                        <th class="px-6 py-3">Alat</th>
                        <th class="px-6 py-3">Jadwal</th>
                        <th class="px-6 py-3">Pembayaran</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-emerald-950/[0.06]">
                    @forelse ($daftarAntrean as $item)
                        @php
                            $dpBelumLunas = $item->adalahDpBelumLunas();
                            $sisaTagihan = $item->sisaTagihan();
                        @endphp
                        <tr class="transition-colors duration-150 hover:bg-[#F7FAF7]">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#14532D] text-xs font-semibold text-emerald-50">
                                        {{ strtoupper(substr($item->pelanggan->nama_lengkap, 0, 1)) }}
                                    </span>
                                    <div>
                                        <div class="flex items-center gap-1.5">
                                            <p class="font-medium text-[#102A1B]">{{ $item->pelanggan->nama_lengkap }}</p>
                                            @if ($item->is_offline)
                                                <span class="rounded-full bg-[#E8F1EB] px-2 py-0.5 text-[10px] font-semibold text-[#133A22]">Walk-in</span>
                                            @endif
                                        </div>
                                        <p class="font-mono text-xs text-[#61786A]">{{ $item->kode_booking }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                @foreach ($item->detailPenyewaan as $detail)
                                    <p class="max-w-[220px] truncate font-medium text-zinc-900">{{ $detail->alat->nama_alat ?? '-' }}</p>
                                    <p class="text-xs text-zinc-500 tabular-nums">{{ $detail->jumlah }} unit</p>
                                @endforeach
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-zinc-600 tabular-nums">
                                {{ $item->tanggal_sewa->locale('id')->translatedFormat('d M') }} &ndash; {{ $item->tanggal_kembali->locale('id')->translatedFormat('d M') }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 tabular-nums">
                                <p class="font-medium text-zinc-900">@rupiah($item->total_harga)</p>
                                @if ($dpBelumLunas)
                                    <span class="mt-1 inline-flex items-center rounded-full border border-amber-900/10 bg-[#FEF3DC] px-2.5 py-0.5 text-[11px] font-medium text-[#854D0E]">
                                        DP Dibayar (Sisa: @rupiah($sisaTagihan))
                                    </span>
                                @elseif ($item->adalahDpSudahLunas())
                                    <p class="text-xs text-[#14532D]">DP Lunas &middot; {{ $item->settlement_method ?? $item->paymentMethod?->name ?? 'Lunas' }}</p>
                                @else
                                    <p class="text-xs text-zinc-500">Lunas &middot; {{ $item->paymentMethod?->name ?? 'Transfer' }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-4"><x-lencana-status :status="$item->status_sewa" /></td>
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <div class="inline-flex flex-col items-end gap-1">
                                    <div class="inline-flex items-center gap-2">
                                        @if ($dpBelumLunas)
                                            <button
                                                type="button"
                                                @click="bukaPelunasan('{{ route('petugas.verifikasi.pelunasan-dp', $item) }}', @js(['kode' => $item->kode_booking, 'pelanggan' => $item->pelanggan->nama_lengkap, 'total' => (int) $item->total_harga, 'dp' => $item->nominalDpAwal(), 'sisa' => $sisaTagihan]))"
                                                class="tombol-utama whitespace-nowrap px-3 py-1.5 text-xs"
                                            >
                                                Input Pelunasan DP
                                            </button>
                                        @endif
                                        @if ($item->status_sewa === 'sedang_disewa' && $dpBelumLunas)
                                            <a href="{{ route('petugas.verifikasi.detail', $item) }}" class="tombol-garis whitespace-nowrap px-3 py-1.5 text-xs">
                                                Lihat Detail
                                            </a>
                                        @else
                                            <a href="{{ route('petugas.verifikasi.detail', $item) }}" class="tombol-garis whitespace-nowrap px-3 py-1.5 text-xs">
                                                Proses
                                                <x-ikon nama="panah-kanan" kelas="h-3.5 w-3.5" />
                                            </a>
                                        @endif
                                    </div>
                                    @if ($item->status_sewa === 'sedang_disewa' && $dpBelumLunas)
                                        <span class="text-[11px] font-medium text-amber-700">Lunasi DP terlebih dahulu</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center">
                                <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-900/[0.06] text-[#14532D]">
                                    <x-ikon nama="kotak-masuk" kelas="h-5 w-5" />
                                </span>
                                <p class="mt-3 font-semibold text-[#102A1B]">Antrean kosong</p>
                                <p class="mt-1 text-sm text-[#546C5D]">Tidak ada pesanan pada status ini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($daftarAntrean->hasPages())
            <div class="border-t border-emerald-950/[0.06] px-6 py-4">
                {{ $daftarAntrean->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Input Pelunasan DP --}}
    <div x-show="modalPelunasan" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-[#07150D]/45 p-4 backdrop-blur-xs">
        <div @click.outside="modalPelunasan = false" class="kartu max-h-[88dvh] w-[calc(100%-1.5rem)] max-w-lg overflow-y-auto rounded-2xl p-4 shadow-[0_18px_44px_rgba(15,40,25,0.14)] sm:w-full sm:p-6">
            <div class="flex items-center justify-between border-b border-emerald-950/[0.06] px-6 py-4">
                <div>
                    <h3 class="text-sm font-semibold text-[#102A1B]">Input Pelunasan DP</h3>
                    <p class="mt-0.5 font-mono text-xs text-[#61786A]" x-text="kodeBooking + ' — ' + namaPelanggan"></p>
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
                        <span class="font-medium text-zinc-900 tabular-nums" x-text="formatRp(totalSewa)"></span>
                    </div>
                    <div class="flex justify-between text-zinc-600">
                        <span>DP Awal Sudah Dibayar</span>
                        <span class="font-medium text-zinc-900 tabular-nums" x-text="formatRp(dpAwal)"></span>
                    </div>
                    <div class="flex justify-between border-t border-zinc-200 pt-2 text-sm">
                        <span class="font-semibold text-zinc-900">Sisa Tagihan Pelunasan</span>
                        <span class="font-semibold text-[#14532D] tabular-nums" x-text="formatRp(sisaTagihan)"></span>
                    </div>
                </div>

                <div>
                    <label for="antrean_settlement_method" class="label-input">Metode Pelunasan</label>
                    <select id="antrean_settlement_method" name="settlement_method" x-model="metodePelunasan" required class="kolom-input">
                        @foreach ($daftarMetodePelunasan as $metode)
                            <option value="{{ $metode->name }}">{{ $metode->name }} ({{ $metode->labelTipe() }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="antrean_settlement_proof" class="label-input">Unggah Bukti Pelunasan</label>
                    <input type="file" id="antrean_settlement_proof" name="settlement_proof" accept="image/png,image/jpeg,image/webp" required class="kolom-input text-base sm:text-sm">
                    <p class="mt-1 text-xs text-zinc-500">JPG, PNG, atau WEBP maksimal 15 MB (otomatis dikompresi) (foto kwitansi/nota bila tunai atau screenshot transfer/QRIS).</p>
                </div>

                <div>
                    <label for="antrean_settlement_note" class="label-input">Catatan Pelunasan (Opsional)</label>
                    <textarea id="antrean_settlement_note" name="settlement_note" x-model="catatanPelunasan" rows="2" class="kolom-input" placeholder="Contoh: Diterima tunai saat pengambilan alat di toko"></textarea>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-zinc-200 pt-4 sm:flex-row sm:justify-end">
                    <button type="button" @click="modalPelunasan = false" class="tombol-garis w-full sm:w-auto">Batal</button>
                    <button type="submit" class="tombol-utama w-full sm:w-auto">Simpan Pelunasan DP</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
