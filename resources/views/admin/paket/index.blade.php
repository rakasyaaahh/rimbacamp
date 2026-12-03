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
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-zinc-600">Kelola bundel paket penyewaan perlengkapan camping.</p>
        <button type="button" @click="bukaTambah()" class="tombol-utama w-full sm:w-auto">
            <x-ikon nama="tambah" kelas="h-4 w-4" />
            Tambah Paket Sewa
        </button>
    </div>

    <div class="mt-6 overflow-hidden rounded-xl border border-zinc-200 bg-white">
        <div class="w-full overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-200 bg-zinc-50 text-[11px] font-medium uppercase tracking-wider text-zinc-500">
                    <tr>
                        <th class="px-6 py-3">Nama Paket</th>
                        <th class="px-6 py-3">Isi Perlengkapan</th>
                        <th class="px-6 py-3">Harga Paket</th>
                        <th class="px-6 py-3">Dibuat</th>
                        <th class="px-6 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200">
                    @forelse ($daftarPaket as $paket)
                        <tr class="transition hover:bg-zinc-50/70">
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
    <div x-show="modalTerbuka" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/50 p-4 backdrop-blur-xs">
        <div @click.outside="modalTerbuka = false" class="kartu flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden shadow-xl">
            <div class="flex items-center justify-between border-b border-zinc-200 px-6 py-4">
                <h3 class="text-sm font-semibold text-zinc-900" x-text="modeEdit ? 'Edit Paket Sewa' : 'Tambah Paket Sewa'"></h3>
                <button type="button" @click="modalTerbuka = false" class="rounded-lg p-1 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-900">
                    <x-ikon nama="silang" kelas="h-4 w-4" />
                </button>
            </div>
            <form :action="aksiUrl" method="POST" enctype="multipart/form-data" class="space-y-4 overflow-y-auto p-6">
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
                            <div class="flex items-center gap-2">
                                <select :name="`item_alat[${idx}][alat_id]`" x-model="item.alat_id" required class="kolom-input flex-1">
                                    <option value="">Pilih alat camping</option>
                                    @foreach ($daftarAlat as $alat)
                                        <option value="{{ $alat->id }}">{{ $alat->nama_alat }}</option>
                                    @endforeach
                                </select>
                                <input type="number" :name="`item_alat[${idx}][jumlah_dalam_paket]`" x-model="item.jumlah_dalam_paket" min="1" required class="kolom-input w-20 text-center" placeholder="Qty">
                                <button type="button" @click="hapusBarisAlat(idx)" class="rounded-lg p-2 text-zinc-400 hover:bg-red-50 hover:text-red-700" title="Hapus baris">
                                    <x-ikon nama="silang" kelas="h-4 w-4" />
                                </button>
                            </div>
                        </template>
                    </div>
                </div>
                <div>
                    <label class="label-input">Foto Paket (Opsional)</label>
                    <input type="file" name="gambar" accept="image/png,image/jpeg,image/webp" class="kolom-input">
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
