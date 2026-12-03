@extends('layouts.dashboard')

@section('judul', 'Kelola Denda')

@section('konten')
@php
    $petaTransaksi = $daftarPenyewaan->mapWithKeys(fn ($s) => [
        $s->id => [
            'kode' => $s->kode_booking,
            'tarif_harian' => $s->tarif_harian_unit,
            'nilai_unit' => $s->nilai_taksiran_unit,
        ],
    ]);
@endphp

<div x-data="{
    modalTerbuka: false,
    modeEdit: false,
    aksiUrl: '{{ route('admin.denda.store') }}',
    penyewaanId: '',
    jenisDenda: 'kerusakan',
    persenKerusakan: 10,
    hariTerlambat: 1,
    keterangan: '',
    nominalDenda: '',
    statusBayar: 'belum_lunas',
    petaTransaksi: @js($petaTransaksi),
    get infoSewa() {
        return this.petaTransaksi[this.penyewaanId] ?? { tarif_harian: 0, nilai_unit: 0 }
    },
    terapkanPersen(persen) {
        this.persenKerusakan = persen
        if (!this.penyewaanId) return
        const nominal = Math.round(this.infoSewa.nilai_unit * (persen / 100))
        this.nominalDenda = nominal
        this.keterangan = `Kerusakan ${persen}% dari taksiran unit`
    },
    terapkanTerlambat() {
        if (!this.penyewaanId) return
        const hari = Math.max(1, Number(this.hariTerlambat) || 1)
        this.nominalDenda = Math.round(this.infoSewa.tarif_harian * hari)
        this.keterangan = `Terlambat ${hari} hari (100% tarif harian per hari)`
    },
    formatRp(n) {
        return 'Rp ' + Number(n || 0).toLocaleString('id-ID')
    },
    bukaTambah() {
        this.modeEdit = false
        this.aksiUrl = '{{ route('admin.denda.store') }}'
        this.penyewaanId = ''
        this.jenisDenda = 'kerusakan'
        this.persenKerusakan = 10
        this.hariTerlambat = 1
        this.keterangan = ''
        this.nominalDenda = ''
        this.statusBayar = 'belum_lunas'
        this.modalTerbuka = true
    },
    bukaEdit(url, denda) {
        this.modeEdit = true
        this.aksiUrl = url
        this.penyewaanId = String(denda.penyewaan_id)
        this.jenisDenda = denda.jenis_denda
        this.keterangan = denda.keterangan
        this.nominalDenda = parseInt(denda.nominal_denda)
        this.statusBayar = denda.status_bayar
        this.modalTerbuka = true
    }
}">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-zinc-600">Standar ketentuan ganti rugi kerusakan berbasis persentase dan pencatatan denda pelanggan.</p>
        <button type="button" @click="bukaTambah()" class="tombol-utama w-full sm:w-auto">
            <x-ikon nama="tambah" kelas="h-4 w-4" />
            Tambah Denda
        </button>
    </div>

    {{-- Standar Ketentuan Persentase Denda Toko --}}
    <div class="mt-6 rounded-xl border border-zinc-200 bg-white p-4 sm:p-5">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-semibold text-zinc-900">Standar Ketentuan Ganti Rugi & Denda Toko</h2>
                <p class="text-xs text-zinc-500">Nilai taksiran ganti unit baru ditetapkan sebesar 10x tarif sewa harian alat yang disewa. Denda keterlambatan sebesar 100% tarif harian per hari.</p>
            </div>
        </div>
        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ($skalaKerusakan as $persen => $detailSkala)
                <div class="rounded-lg border border-zinc-200/80 bg-[#F7F8F7] p-3.5">
                    <span class="inline-block rounded-md bg-zinc-900 px-2 py-0.5 font-mono text-xs font-semibold text-white">{{ $persen }}%</span>
                    <p class="mt-2 text-xs font-semibold text-zinc-900">{{ $detailSkala['label'] }}</p>
                    <p class="mt-1 text-[11px] leading-relaxed text-zinc-600">{{ $detailSkala['rincian'] }}</p>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Tabel Catatan Denda --}}
    <div class="mt-6 overflow-hidden rounded-xl border border-zinc-200 bg-white">
        <div class="w-full overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-200 bg-zinc-50 text-[11px] font-medium uppercase tracking-wider text-zinc-500">
                    <tr>
                        <th class="px-6 py-3">Kode Booking</th>
                        <th class="px-6 py-3">Pelanggan</th>
                        <th class="px-6 py-3">Jenis Denda</th>
                        <th class="px-6 py-3">Keterangan</th>
                        <th class="px-6 py-3">Nominal</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200">
                    @forelse ($daftarDenda as $denda)
                        <tr class="transition hover:bg-zinc-50/70">
                            <td class="whitespace-nowrap px-6 py-4 font-mono text-xs font-medium text-zinc-900">{{ $denda->penyewaan->kode_booking ?? '-' }}</td>
                            <td class="whitespace-nowrap px-6 py-4 text-zinc-800">{{ $denda->penyewaan->pelanggan->nama_lengkap ?? '-' }}</td>
                            <td class="whitespace-nowrap px-6 py-4 capitalize text-zinc-600">{{ $denda->jenis_denda }}</td>
                            <td class="px-6 py-4 text-zinc-600">{{ $denda->keterangan }}</td>
                            <td class="whitespace-nowrap px-6 py-4 font-medium text-zinc-900 tabular-nums">@rupiah($denda->nominal_denda)</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <span @class([
                                    'inline-flex items-center gap-1.5 rounded-md border px-2 py-0.5 text-xs font-medium',
                                    'border-emerald-200/80 bg-emerald-50/70 text-[#14532D]' => $denda->status_bayar === 'lunas',
                                    'border-amber-200/80 bg-amber-50/70 text-amber-800' => $denda->status_bayar !== 'lunas',
                                ])>
                                    {{ $denda->status_bayar === 'lunas' ? 'Lunas' : 'Belum Lunas' }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <div class="inline-flex items-center gap-2">
                                    @if ($denda->status_bayar !== 'lunas')
                                        <form action="{{ route('admin.denda.lunasi', $denda) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="tombol-utama px-3 py-1.5 text-xs">Lunasi</button>
                                        </form>
                                    @endif
                                    <button type="button" @click="bukaEdit('{{ route('admin.denda.update', $denda) }}', @js($denda))" class="tombol-garis px-3 py-1.5 text-xs">
                                        <x-ikon nama="edit" kelas="h-3.5 w-3.5" />
                                        Edit
                                    </button>
                                    <form action="{{ route('admin.denda.destroy', $denda) }}" method="POST" onsubmit="return confirm('Hapus catatan denda ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="tombol-bahaya px-3 py-1.5 text-xs">
                                            <x-ikon nama="hapus" kelas="h-3.5 w-3.5" />
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-14 text-center text-sm text-zinc-500">Belum ada catatan denda keterlambatan atau kerusakan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tambah/Edit Denda dengan Kalkulator Otomatis --}}
    <div x-show="modalTerbuka" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/50 p-4 backdrop-blur-xs">
        <div @click.outside="modalTerbuka = false" class="kartu flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden shadow-xl">
            <div class="flex items-center justify-between border-b border-zinc-200 px-6 py-4">
                <h3 class="text-sm font-semibold text-zinc-900" x-text="modeEdit ? 'Edit Catatan Denda' : 'Tambah Catatan Denda'"></h3>
                <button type="button" @click="modalTerbuka = false" class="rounded-lg p-1 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-900">
                    <x-ikon nama="silang" kelas="h-4 w-4" />
                </button>
            </div>
            <form :action="aksiUrl" method="POST" class="space-y-4 overflow-y-auto p-6">
                @csrf
                <template x-if="modeEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <div>
                    <label class="label-input">Transaksi Penyewaan</label>
                    <select name="penyewaan_id" x-model="penyewaanId" @change="jenisDenda === 'kerusakan' ? terapkanPersen(persenKerusakan) : terapkanTerlambat()" required class="kolom-input">
                        <option value="">Pilih transaksi penyewaan</option>
                        @foreach ($daftarPenyewaan as $sewa)
                            <option value="{{ $sewa->id }}">{{ $sewa->kode_booking }} - {{ $sewa->pelanggan->nama_lengkap ?? '-' }} (Taksiran Unit @rupiah($sewa->nilai_taksiran_unit))</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="label-input">Jenis Denda</label>
                        <select name="jenis_denda" x-model="jenisDenda" @change="jenisDenda === 'kerusakan' ? terapkanPersen(persenKerusakan) : terapkanTerlambat()" required class="kolom-input">
                            <option value="kerusakan">Kerusakan</option>
                            <option value="keterlambatan">Keterlambatan</option>
                        </select>
                    </div>
                    <div>
                        <label class="label-input">Status Bayar</label>
                        <select name="status_bayar" x-model="statusBayar" required class="kolom-input">
                            <option value="belum_lunas">Belum Lunas</option>
                            <option value="lunas">Lunas</option>
                        </select>
                    </div>
                </div>

                {{-- Kalkulator Otomatis Persentase Kerusakan atau Hari Keterlambatan --}}
                <div x-show="penyewaanId" class="rounded-lg border border-zinc-200 bg-[#F7F8F7] p-4">
                    <div class="flex items-center justify-between text-xs text-zinc-600">
                        <span>Taksiran Nilai Unit (10x Sewa Harian)</span>
                        <strong class="text-zinc-900 tabular-nums" x-text="formatRp(infoSewa.nilai_unit)"></strong>
                    </div>

                    <div x-show="jenisDenda === 'kerusakan'" class="mt-3">
                        <p class="mb-2 text-xs font-medium text-zinc-700">Hitung Otomatis Berdasarkan Persentase Kerusakan:</p>
                        <div class="grid grid-cols-3 gap-1.5 sm:grid-cols-5">
                            @foreach ([10, 25, 50, 75, 100] as $pilihanPersen)
                                <button type="button" @click="terapkanPersen({{ $pilihanPersen }})"
                                    :class="Number(persenKerusakan) === {{ $pilihanPersen }} ? 'border-[#14532D] bg-[#14532D] text-white' : 'border-zinc-200 bg-white text-zinc-700 hover:border-zinc-400'"
                                    class="rounded-lg border py-1.5 text-xs font-semibold transition">
                                    {{ $pilihanPersen }}%
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div x-show="jenisDenda === 'keterlambatan'" class="mt-3 flex flex-wrap items-center gap-3">
                        <span class="text-xs text-zinc-700">Jumlah Hari Terlambat:</span>
                        <input type="number" x-model.number="hariTerlambat" @input="terapkanTerlambat()" min="1" class="kolom-input w-20 bg-white py-1.5 text-center font-mono">
                        <span class="text-xs text-zinc-500">x <span x-text="formatRp(infoSewa.tarif_harian)"></span></span>
                    </div>
                </div>

                <div>
                    <label class="label-input">Nominal Denda (Rp)</label>
                    <input type="number" name="nominal_denda" x-model="nominalDenda" min="0" required class="kolom-input font-mono" placeholder="50000">
                </div>
                <div>
                    <label class="label-input">Keterangan</label>
                    <input type="text" name="keterangan" x-model="keterangan" required class="kolom-input" placeholder="Contoh: Kerusakan 25% sobek kecil atau telat 1 hari">
                </div>
                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <button type="button" @click="modalTerbuka = false" class="tombol-garis w-full sm:w-auto">Batal</button>
                    <button type="submit" class="tombol-utama w-full sm:w-auto" x-text="modeEdit ? 'Simpan Perubahan' : 'Simpan Denda'"></button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
