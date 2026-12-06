@extends('layouts.dashboard')

@section('judul', 'Kategori Alat')

@section('konten')
<div x-data="{
    modalTerbuka: false,
    modeEdit: false,
    aksiUrl: '{{ route('admin.kategori.store') }}',
    namaKategori: '',
    bukaTambah() {
        this.modeEdit = false
        this.aksiUrl = '{{ route('admin.kategori.store') }}'
        this.namaKategori = ''
        this.modalTerbuka = true
    },
    bukaEdit(url, nama) {
        this.modeEdit = true
        this.aksiUrl = url
        this.namaKategori = nama
        this.modalTerbuka = true
    }
}">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-xl font-semibold tracking-tight text-stone-900 sm:text-2xl">Kategori Alat</h2>
            <p class="mt-1 text-sm text-[#4F6758]">Kelola kategori pengelompokan alat camping di katalog.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.alat.index') }}" class="tombol-garis w-full sm:w-auto">Kelola Alat Katalog</a>
            <button type="button" @click="bukaTambah()" class="tombol-utama w-full sm:w-auto">
                <x-ikon nama="tambah" kelas="h-4 w-4" />
                <span>Tambah Kategori</span>
            </button>
        </div>
    </div>

    <div class="kartu-tabel mt-6">
        <div class="w-full overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-emerald-950/[0.06] bg-[#F7FAF7] text-[11px] font-semibold uppercase tracking-wider text-[#556B5D]">
                    <tr>
                        <th class="px-6 py-3">Nama Kategori</th>
                        <th class="px-6 py-3">Slug</th>
                        <th class="px-6 py-3">Jumlah Alat</th>
                        <th class="px-6 py-3">Ditambahkan</th>
                        <th class="px-6 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-emerald-950/[0.06]">
                    @forelse ($daftarKategori as $kategori)
                        <tr class="transition-colors duration-150 hover:bg-[#F7FAF7]">
                            <td class="px-6 py-4 font-medium text-zinc-900">{{ $kategori->nama_kategori }}</td>
                            <td class="px-6 py-4 font-mono text-xs text-zinc-500">{{ $kategori->slug }}</td>
                            <td class="px-6 py-4 text-zinc-700 tabular-nums">{{ $kategori->alat_camping_count }} item</td>
                            <td class="px-6 py-4 text-xs text-zinc-500 tabular-nums">{{ $kategori->created_at?->locale('id')->translatedFormat('d M Y') ?? '-' }}</td>
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button" @click="bukaEdit('{{ route('admin.kategori.update', $kategori) }}', @js($kategori->nama_kategori))" class="tombol-garis px-3 py-1.5 text-xs">
                                        <x-ikon nama="edit" kelas="h-3.5 w-3.5" />
                                        Edit
                                    </button>
                                    <form action="{{ route('admin.kategori.destroy', $kategori) }}" method="POST" onsubmit="return confirm('Hapus kategori ini?')">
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
                            <td colspan="5" class="px-6 py-14 text-center text-sm text-zinc-500">Belum ada kategori alat yang terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tambah/Edit Kategori --}}
    <div x-show="modalTerbuka" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-[#07150D]/45 p-4 backdrop-blur-xs">
        <div @click.outside="modalTerbuka = false" class="kartu max-h-[88dvh] w-[calc(100%-1.5rem)] max-w-lg overflow-y-auto rounded-2xl p-4 shadow-[0_18px_44px_rgba(15,40,25,0.14)] sm:w-full sm:p-6">
            <div class="flex items-center justify-between border-b border-emerald-950/[0.06] px-6 py-4">
                <h3 class="text-sm font-semibold text-[#102A1B]" x-text="modeEdit ? 'Edit Kategori Alat' : 'Tambah Kategori Alat'"></h3>
                <button type="button" @click="modalTerbuka = false" class="inline-flex h-8 w-8 items-center justify-center rounded-full text-[#667D6F] transition-colors duration-200 hover:bg-[#F2F6F1] hover:text-[#102A1B]">
                    <x-ikon nama="silang" kelas="h-4 w-4" />
                </button>
            </div>
            <form :action="aksiUrl" method="POST" class="space-y-4">
                @csrf
                <template x-if="modeEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <div>
                    <label for="nama_kategori" class="label-input">Nama Kategori</label>
                    <input type="text" id="nama_kategori" name="nama_kategori" x-model="namaKategori" required class="kolom-input" placeholder="Contoh: Tenda & Shelter">
                </div>
                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <button type="button" @click="modalTerbuka = false" class="tombol-garis w-full sm:w-auto">Batal</button>
                    <button type="submit" class="tombol-utama w-full sm:w-auto" x-text="modeEdit ? 'Simpan Perubahan' : 'Simpan Kategori'"></button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
