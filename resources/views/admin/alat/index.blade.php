@extends('layouts.dashboard')

@section('judul', 'Kelola Katalog Alat')

@section('konten')
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h2 class="text-xl font-semibold tracking-tight text-stone-900 sm:text-2xl">Kelola Katalog Alat</h2>
        <p class="mt-1 text-sm text-[#4F6758]">Tambah, perbarui, dan atur stok alat camping yang tampil di katalog publik.</p>
    </div>
    <a href="{{ route('admin.alat.create') }}" class="tombol-utama w-full sm:w-auto">
        <x-ikon nama="tambah" kelas="h-4 w-4" />
        <span>Tambah Alat</span>
    </a>
</div>

{{-- Filter kategori pill Material 3 --}}
<div class="mt-6 flex flex-wrap gap-2">
    <a
        href="{{ route('admin.alat.index') }}"
        @class([
            'transform-gpu rounded-full border px-4 py-1.5 text-xs font-medium transition-[background-color,border-color,color,transform] duration-200 active:scale-95',
            'border-[#14532D] bg-[#14532D] text-white' => ! $kategoriId,
            'border-emerald-950/[0.08] bg-white text-[#4F6758] hover:border-[#BFD6C7] hover:bg-[#F3F8F4] hover:text-[#102A1B]' => $kategoriId,
        ])
    >
        Semua
    </a>
    @foreach ($daftarKategori as $kategori)
        @php $aktif = (string) $kategoriId === (string) $kategori->id; @endphp
        <a
            href="{{ route('admin.alat.index', ['kategori_id' => $kategori->id]) }}"
            @class([
                'transform-gpu rounded-full border px-4 py-1.5 text-xs font-medium transition-[background-color,border-color,color,transform] duration-200 active:scale-95',
                'border-[#14532D] bg-[#14532D] text-white' => $aktif,
                'border-emerald-950/[0.08] bg-white text-[#4F6758] hover:border-[#BFD6C7] hover:bg-[#F3F8F4] hover:text-[#102A1B]' => ! $aktif,
            ])
        >
            {{ $kategori->nama_kategori }}
        </a>
    @endforeach
</div>

{{-- Tabel daftar katalog alat --}}
<div class="kartu-tabel mt-6">
    <div class="w-full overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-emerald-950/[0.06] bg-[#F7FAF7] text-[11px] font-semibold uppercase tracking-wider text-[#556B5D]">
                <tr>
                    <th class="px-6 py-3">Alat Camping</th>
                    <th class="px-6 py-3">Kategori</th>
                    <th class="px-6 py-3">Harga / Hari</th>
                    <th class="px-6 py-3">Stok Total</th>
                    <th class="px-6 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-emerald-950/[0.06]">
                @forelse ($daftarAlat as $alat)
                    <tr class="transition-colors duration-150 hover:bg-[#F7FAF7]">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3.5">
                                <x-gambar-alat :alat="$alat" kelas="h-11 w-16 shrink-0 rounded-xl border border-emerald-950/[0.08]" />
                                <div class="min-w-0">
                                    <p class="font-medium text-[#102A1B]">{{ $alat->nama_alat }}</p>
                                    <p class="max-w-xs truncate text-xs text-[#546C5D]">{{ $alat->deskripsi }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-[#4F6758]">{{ $alat->kategori->nama_kategori }}</td>
                        <td class="whitespace-nowrap px-6 py-4 font-medium text-[#102A1B] tabular-nums">@rupiah($alat->harga_per_hari)</td>
                        <td class="whitespace-nowrap px-6 py-4 text-[#243D2D] tabular-nums">{{ $alat->stok_total }} unit</td>
                        <td class="whitespace-nowrap px-6 py-4 text-right">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('admin.alat.edit', $alat) }}" class="tombol-garis px-3.5 py-1.5 text-xs">
                                    <x-ikon nama="edit" kelas="h-3.5 w-3.5" />
                                    Edit
                                </a>
                                <form action="{{ route('admin.alat.destroy', $alat) }}" method="POST" onsubmit="return confirm('Hapus alat ini dari katalog?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex transform-gpu items-center gap-1.5 rounded-full border border-[#F2C6C4] bg-white px-3.5 py-1.5 text-xs font-medium text-[#B3261E] transition-[background-color,transform] duration-200 hover:bg-[#FDEEEC] active:scale-[0.98]">
                                        <x-ikon nama="hapus" kelas="h-3.5 w-3.5" />
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-14 text-center text-sm text-zinc-500">Belum ada data alat camping.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($daftarAlat->hasPages())
        <div class="border-t border-emerald-950/[0.06] px-6 py-4">
            {{ $daftarAlat->links() }}
        </div>
    @endif
</div>
@endsection
