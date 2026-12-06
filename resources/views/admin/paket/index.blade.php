@extends('layouts.dashboard')

@section('judul', 'Paket Sewa')

@section('konten')
<div x-data="{
    modalTerbuka: false,
    modeEdit: false,
    aksiUrl: '{{ route('admin.paket.store') }}',
    namaPaket: '',
    hargaPaket: '',
    deskripsi: '',
    itemAlat: [{ alat_id: '', jumlah_dalam_paket: 1 }],
    bukaTambah() {
        this.modeEdit = false
        this.aksiUrl = '{{ route('admin.paket.store') }}'
        this.namaPaket = ''
        this.hargaPaket = ''
        this.deskripsi = ''
        this.itemAlat = [{ alat_id: '', jumlah_dalam_paket: 1 }]
        this.modalTerbuka = true
    },
    bukaEdit(url, paket) {
        this.modeEdit = true
        this.aksiUrl = url
        this.namaPaket = paket.nama_paket
        this.hargaPaket = parseInt(paket.harga_paket)
        this.deskripsi = paket.deskripsi
        this.itemAlat = paket.detail_paket.length
            ? paket.detail_paket.map(d => ({ alat_id: String(d.alat_id), jumlah_dalam_paket: d.jumlah_dalam_paket }))
            : [{ alat_id: '', jumlah_dalam_paket: 1 }]
        this.modalTerbuka = true
    },
    tambahBarisAlat() {
        this.itemAlat.push({ alat_id: '', jumlah_dalam_paket: 1 })
    },
    hapusBarisAlat(index) {
        if (this.itemAlat.length > 1) this.itemAlat.splice(index, 1)
    }
}">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-xl font-semibold tracking-tight text-stone-900 sm:text-2xl">Paket Sewa</h2>
            <p class="mt-1 text-sm text-[#4F6758]">Kelola bundel paket penyewaan perlengkapan camping.</p>
        </div>
        <button type="button" @click="bukaTambah()" class="tombol-utama w-full sm:w-auto">
            <x-ikon nama="tambah" kelas="h-4 w-4" />
            <span>Tambah Paket Sewa</span>
        </button>
    </div>

    <div class="kartu-tabel mt-6">
        <div class="w-full overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-emerald-950/[0.06] bg-[#F7FAF7] text-[11px] font-semibold uppercase tracking-wider text-[#556B5D]">
                    <tr>
                        <th class="px-6 py-3">Nama Paket</th>
                        <th class="px-6 py-3">Isi Perlengkapan</th>
                        <th class="px-6 py-3">Harga Paket</th>
                        <th class="px-6 py-3">Dibuat</th>
                        <th class="px-6 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-emerald-950/[0.06]">
                    @forelse ($daftarPaket as $paket)
                        <tr class="transition-colors duration-150 hover:bg-[#F7FAF7]">
                            <td class="px-6 py-4">
                                <p class="font-medium text-zinc-900">{{ $paket->nama_paket }}</p>
                                <p class="max-w-xs truncate text-xs text-zinc-500">{{ $paket->deskripsi }}</p>
                            </td>
                            <td class="px-6 py-4 text-zinc-600">
                                @forelse ($paket->detailPaket as $detail)
                                    <span class="block text-xs">{{ $detail->alat->nama_alat ?? '-' }} ({{ $detail->jumlah_dalam_paket }}x)</span>
                                @empty
                                    <span class="text-xs text-zinc-400">-</span>
                                @endforelse
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 font-medium text-zinc-900 tabular-nums">@rupiah($paket->harga_paket)</td>
                            <td class="whitespace-nowrap px-6 py-4 text-xs text-zinc-500 tabular-nums">{{ $paket->created_at?->locale('id')->translatedFormat('d M Y') ?? '-' }}</td>
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button" @click="bukaEdit('{{ route('admin.paket.update', $paket) }}', @js($paket))" class="tombol-garis px-3 py-1.5 text-xs">
                                        <x-ikon nama="edit" kelas="h-3.5 w-3.5" />
                                        Edit
                                    </button>
                                    <form action="{{ route('admin.paket.destroy', $paket) }}" method="POST" onsubmit="return confirm('Hapus paket sewa ini?')">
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
                            <td colspan="5" class="px-6 py-14 text-center text-sm text-zinc-500">Belum ada paket sewa yang tersedia.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tambah/Edit Paket Sewa --}}
    <div x-show="modalTerbuka" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-[#07150D]/45 p-4 backdrop-blur-xs">
        <div @click.outside="modalTerbuka = false" class="kartu max-h-[88dvh] w-[calc(100%-1.5rem)] max-w-lg overflow-y-auto rounded-2xl p-4 shadow-[0_18px_44px_rgba(15,40,25,0.14)] sm:w-full sm:p-6">
            <div class="flex items-center justify-between border-b border-emerald-950/[0.06] px-6 py-4">
                <h3 class="text-sm font-semibold text-[#102A1B]" x-text="modeEdit ? 'Edit Paket Sewa' : 'Tambah Paket Sewa'"></h3>
                <button type="button" @click="modalTerbuka = false" class="inline-flex h-8 w-8 items-center justify-center rounded-full text-[#667D6F] transition-colors duration-200 hover:bg-[#F2F6F1] hover:text-[#102A1B]">
                    <x-ikon nama="silang" kelas="h-4 w-4" />
                </button>
            </div>
            <form :action="aksiUrl" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <template x-if="modeEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="label-input">Nama Paket</label>
                        <input type="text" name="nama_paket" x-model="namaPaket" required class="kolom-input" placeholder="Contoh: Paket Pendaki 2 Orang">
                    </div>
                    <div>
                        <label class="label-input">Harga Paket / Hari (Rp)</label>
                        <input type="number" name="harga_paket" x-model="hargaPaket" min="0" required class="kolom-input" placeholder="120000">
                    </div>
                </div>
                <div>
                    <label class="label-input">Deskripsi Paket</label>
                    <textarea name="deskripsi" x-model="deskripsi" rows="2" required class="kolom-input" placeholder="Ringkasan perlengkapan dan keunggulan paket..."></textarea>
                </div>
                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <label class="label-input mb-0">Rincian Alat dalam Paket</label>
                        <button type="button" @click="tambahBarisAlat()" class="text-xs font-semibold text-[#14532D] hover:underline">+ Tambah Item Alat</button>
                    </div>
                    <div class="space-y-2">
                        <template x-for="(item, idx) in itemAlat" :key="idx">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                <select :name="`item_alat[${idx}][alat_id]`" x-model="item.alat_id" required class="kolom-input min-w-0 flex-1">
                                    <option value="">Pilih alat camping</option>
                                    @foreach ($daftarAlat as $alat)
                                        <option value="{{ $alat->id }}">{{ $alat->nama_alat }}</option>
                                    @endforeach
                                </select>
                                <input type="number" :name="`item_alat[${idx}][jumlah_dalam_paket]`" x-model="item.jumlah_dalam_paket" min="1" required class="kolom-input w-full text-center sm:w-20" placeholder="Qty">
                                <button type="button" @click="hapusBarisAlat(idx)" class="rounded-lg p-2 text-zinc-400 hover:bg-red-50 hover:text-red-700" title="Hapus baris">
                                    <x-ikon nama="silang" kelas="h-4 w-4" />
                                </button>
                            </div>
                        </template>
                    </div>
                </div>
                <div>
                    <label class="label-input">Foto Paket (Opsional)</label>
                    <input type="file" name="gambar" accept="image/png,image/jpeg,image/webp" class="kolom-input text-base sm:text-sm">
                </div>
                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <button type="button" @click="modalTerbuka = false" class="tombol-garis w-full sm:w-auto">Batal</button>
                    <button type="submit" class="tombol-utama w-full sm:w-auto" x-text="modeEdit ? 'Simpan Perubahan' : 'Simpan Paket'"></button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
