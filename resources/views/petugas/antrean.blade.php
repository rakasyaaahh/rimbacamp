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
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-zinc-600">Verifikasi pesanan, serah terima alat, pelunasan DP, dan pengembalian di toko.</p>
        <a href="{{ route('petugas.offline.create') }}" class="tombol-utama w-full sm:w-auto">
            <x-ikon nama="tambah" kelas="h-4 w-4" />
            Input Pesanan Offline
        </a>
    </div>

    {{-- Statistik antrean bersih --}}
    <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 xl:grid-cols-4">
        @foreach ($kartuStatistik as $kunciStatus => [$labelStatistik, $ikonStatistik])
            <a
                href="{{ route('petugas.antrean', ['status' => $kunciStatus]) }}"
                @class([
                    'group min-w-0 rounded-xl border bg-white p-4 transition sm:p-5',
                    'border-[#14532D] ring-1 ring-[#14532D]' => $filterStatus === $kunciStatus,
                    'border-zinc-200 hover:border-zinc-300' => $filterStatus !== $kunciStatus,
                ])
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="truncate text-xs font-medium text-zinc-500">{{ $labelStatistik }}</span>
                    <x-ikon :nama="$ikonStatistik" kelas="h-4 w-4 shrink-0 text-zinc-400 group-hover:text-zinc-600" />
                </div>
                <p class="mt-3 text-xl font-semibold tracking-tight text-zinc-900 tabular-nums sm:text-2xl">{{ $ringkasanAntrean[$kunciStatus] }}</p>
            </a>
        @endforeach
    </div>

    {{-- Tabel antrean --}}
    <div class="mt-6 overflow-hidden rounded-xl border border-zinc-200 bg-white">
        <div class="flex flex-col gap-3 border-b border-zinc-200 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-sm font-semibold text-zinc-900">
                {{ is_string($filterStatus) && $filterStatus !== '' ? (\App\Models\Penyewaan::LABEL_STATUS[$filterStatus] ?? 'Pesanan') : 'Semua Antrean Aktif' }}
            </h2>
            @if ($filterStatus)
                <a href="{{ route('petugas.antrean') }}" class="inline-flex items-center gap-1 text-xs font-medium text-zinc-500 hover:text-zinc-900">
                    <x-ikon nama="silang" kelas="h-3.5 w-3.5" />
                    Hapus filter
                </a>
            @endif
        </div>

        <div class="w-full overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-200 bg-zinc-50 text-[11px] font-medium uppercase tracking-wider text-zinc-500">
                    <tr>
                        <th class="px-6 py-3">Pelanggan</th>
                        <th class="px-6 py-3">Alat</th>
                        <th class="px-6 py-3">Jadwal</th>
                        <th class="px-6 py-3">Pembayaran</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200">
                    @forelse ($daftarAntrean as $item)
                        @php
                            $dpBelumLunas = $item->adalahDpBelumLunas();
                            $sisaTagihan = $item->sisaTagihan();
                        @endphp
                        <tr class="transition hover:bg-zinc-50/70">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-semibold text-white">
                                        {{ strtoupper(substr($item->pelanggan->nama_lengkap, 0, 1)) }}
                                    </span>
                                    <div>
                                        <div class="flex items-center gap-1.5">
                                            <p class="font-medium text-zinc-900">{{ $item->pelanggan->nama_lengkap }}</p>
                                            @if ($item->is_offline)
                                                <span class="rounded border border-zinc-200 bg-zinc-100 px-1.5 py-0.5 text-[10px] font-medium text-zinc-700">Walk-in</span>
                                            @endif
                                        </div>
                                        <p class="font-mono text-xs text-zinc-500">{{ $item->kode_booking }}</p>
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
                                    <span class="mt-1 inline-flex items-center rounded-md border border-amber-200/80 bg-amber-50/80 px-2 py-0.5 text-[11px] font-medium text-amber-800">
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
                                <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-lg border border-zinc-200 bg-zinc-50 text-zinc-400">
                                    <x-ikon nama="kotak-masuk" kelas="h-5 w-5" />
                                </span>
                                <p class="mt-3 font-medium text-zinc-900">Antrean kosong</p>
                                <p class="mt-1 text-sm text-zinc-500">Tidak ada pesanan pada status ini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Input Pelunasan DP --}}
    <div x-show="modalPelunasan" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/50 p-4 backdrop-blur-xs">
        <div @click.outside="modalPelunasan = false" class="kartu flex max-h-[90vh] w-full max-w-md flex-col overflow-hidden shadow-xl">
            <div class="flex items-center justify-between border-b border-zinc-200 px-6 py-4">
                <div>
                    <h3 class="text-sm font-semibold text-zinc-900">Input Pelunasan DP</h3>
                    <p class="mt-0.5 font-mono text-xs text-zinc-500" x-text="kodeBooking + ' — ' + namaPelanggan"></p>
                </div>
                <button type="button" @click="modalPelunasan = false" class="rounded-lg p-1 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-900">
                    <x-ikon nama="silang" kelas="h-4 w-4" />
                </button>
            </div>

            <form :action="aksiPelunasan" method="POST" enctype="multipart/form-data" class="space-y-4 overflow-y-auto p-6">
                @csrf
                @method('PATCH')

                <div class="space-y-2 rounded-lg border border-zinc-200 bg-[#F7F8F7] p-4 text-xs">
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
                    <input type="file" id="antrean_settlement_proof" name="settlement_proof" accept="image/png,image/jpeg,image/webp" required class="kolom-input py-2 text-xs">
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
