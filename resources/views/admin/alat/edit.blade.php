@extends('layouts.dashboard')

@section('judul', 'Edit Alat Camping')

@section('konten')
<a href="{{ route('admin.alat.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-zinc-500 transition hover:text-zinc-900">
    <x-ikon nama="panah-kiri" kelas="h-3.5 w-3.5" />
    Kembali ke Katalog Alat
</a>

<div class="mt-4 max-w-3xl">
    <h2 class="text-xl font-semibold tracking-tight text-stone-900 sm:text-2xl">Edit Alat Camping</h2>
    <p class="mt-1 text-sm text-[#4F6758]">Perbarui detail, tarif sewa, jumlah stok, atau foto untuk <span class="font-medium text-stone-900">{{ $alatCamping->nama_alat }}</span>.</p>

    <form action="{{ route('admin.alat.update', $alatCamping) }}" method="POST" enctype="multipart/form-data" class="kartu mt-5 space-y-5 p-5 sm:p-8">
        @csrf
        @method('PUT')
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div>
                <label for="nama_alat" class="label-input">Nama Alat</label>
                <input type="text" id="nama_alat" name="nama_alat" value="{{ old('nama_alat', $alatCamping->nama_alat) }}" required class="kolom-input">
            </div>
            <div>
                <label for="kategori_id" class="label-input">Kategori</label>
                <select id="kategori_id" name="kategori_id" required class="kolom-input">
                    @foreach ($daftarKategori as $kategori)
                        <option value="{{ $kategori->id }}" @selected(old('kategori_id', $alatCamping->kategori_id) == $kategori->id)>{{ $kategori->nama_kategori }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div>
                <label for="harga_per_hari" class="label-input">Harga Sewa / Hari (Rp)</label>
                <input type="number" id="harga_per_hari" name="harga_per_hari" value="{{ old('harga_per_hari', (int) $alatCamping->harga_per_hari) }}" min="0" required class="kolom-input tabular-nums">
            </div>
            <div>
                <label for="stok_total" class="label-input">Stok Total (Unit)</label>
                <input type="number" id="stok_total" name="stok_total" value="{{ old('stok_total', $alatCamping->stok_total) }}" min="0" required class="kolom-input tabular-nums">
            </div>
        </div>

        <div>
            <label for="deskripsi" class="label-input">Deskripsi Alat</label>
            <textarea id="deskripsi" name="deskripsi" rows="3" required class="kolom-input">{{ old('deskripsi', $alatCamping->deskripsi) }}</textarea>
        </div>

        <div>
            <label for="kelengkapan_standar" class="label-input">Kelengkapan Standar (pisahkan dengan koma)</label>
            <textarea id="kelengkapan_standar" name="kelengkapan_standar" rows="2" required class="kolom-input">{{ old('kelengkapan_standar', $alatCamping->kelengkapan_standar) }}</textarea>
        </div>

        @if ($alatCamping->gambar_url)
            <div>
                <span class="label-input">Foto Saat Ini</span>
                <img src="{{ $alatCamping->gambar_url }}" alt="{{ $alatCamping->nama_alat }}" class="h-36 rounded-xl border border-emerald-950/[0.08] object-cover">
            </div>
        @endif

        <x-unggah-berkas nama="gambar" label="Ganti Foto Alat (Opsional)" :wajib="false" />

        <div class="flex flex-col-reverse gap-3 border-t border-emerald-950/[0.06] pt-5 sm:flex-row sm:items-center sm:justify-end">
            <a href="{{ route('admin.alat.index') }}" class="tombol-garis w-full sm:w-auto">Batal</a>
            <button type="submit" class="tombol-utama w-full sm:w-auto">Simpan Perubahan</button>
        </div>
    </form>
</div>
@endsection
