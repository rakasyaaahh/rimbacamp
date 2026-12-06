@extends('layouts.dashboard')

@section('judul', 'Metode Pembayaran')

@section('konten')
<div x-data="{
    modalTerbuka: false,
    modalPreviewQris: false,
    urlPreviewQris: '',
    judulPreviewQris: '',
    modeEdit: false,
    aksiUrl: '{{ route('admin.metode-pembayaran.store') }}',
    name: '',
    type: 'bank_transfer',
    accountNumber: '',
    accountName: '',
    instructions: '',
    isActive: true,
    qrisLama: '',
    bukaTambah() {
        this.modeEdit = false
        this.aksiUrl = '{{ route('admin.metode-pembayaran.store') }}'
        this.name = ''
        this.type = 'bank_transfer'
        this.accountNumber = ''
        this.accountName = 'RimbaCamp Outdoor'
        this.instructions = ''
        this.isActive = true
        this.qrisLama = ''
        this.modalTerbuka = true
    },
    bukaEdit(url, metode, urlQris) {
        this.modeEdit = true
        this.aksiUrl = url
        this.name = metode.name
        this.type = metode.type
        this.accountNumber = metode.account_number ?? ''
        this.accountName = metode.account_name ?? ''
        this.instructions = metode.instructions ?? ''
        this.isActive = Boolean(metode.is_active)
        this.qrisLama = urlQris ?? ''
        this.modalTerbuka = true
    },
    lihatQris(url, judul) {
        this.urlPreviewQris = url
        this.judulPreviewQris = judul
        this.modalPreviewQris = true
    }
}">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-xl font-semibold tracking-tight text-stone-900 sm:text-2xl">Metode Pembayaran</h2>
            <p class="mt-1 text-sm text-[#4F6758]">Kelola opsi pembayaran QRIS, e-wallet, transfer bank, dan tunai yang tersedia saat checkout maupun pelunasan.</p>
        </div>
        <button type="button" @click="bukaTambah()" class="tombol-utama w-full sm:w-auto">
            <x-ikon nama="tambah" kelas="h-4 w-4" />
            <span>Tambah Metode Pembayaran</span>
        </button>
    </div>

    <div class="kartu-tabel mt-6">
        <div class="w-full overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-emerald-950/[0.06] bg-[#F7FAF7] text-[11px] font-semibold uppercase tracking-wider text-[#556B5D]">
                    <tr>
                        <th class="px-6 py-3">Metode Pembayaran</th>
                        <th class="px-6 py-3">Tipe</th>
                        <th class="px-6 py-3">Detail Akun / QRIS</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-emerald-950/[0.06]">
                    @forelse ($daftarMetode as $metode)
                        @php
                            $urlQris = $metode->qris_url ?? '';
                        @endphp
                        <tr class="transition-colors duration-150 hover:bg-[#F7FAF7]">
                            <td class="px-6 py-4">
                                <p class="font-medium text-zinc-900">{{ $metode->name }}</p>
                                @if ($metode->instructions)
                                    <p class="mt-0.5 max-w-xs truncate text-xs text-zinc-500">{{ $metode->instructions }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <span class="inline-flex items-center rounded-full border border-emerald-950/[0.08] bg-[#F6F8F5] px-3 py-0.5 text-xs font-medium text-[#243D2D]">
                                    {{ $metode->labelTipe() }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                @if ($metode->type === 'qris')
                                    <div class="flex items-center gap-3">
                                        @if ($urlQris)
                                            <button type="button" @click="lihatQris('{{ $urlQris }}', @js($metode->name))" class="group relative h-10 w-10 overflow-hidden rounded-lg border border-zinc-200 bg-white">
                                                <img src="{{ $urlQris }}" alt="{{ $metode->name }}" class="h-full w-full object-cover">
                                            </button>
                                        @endif
                                        <div class="text-xs">
                                            <p class="font-medium text-zinc-900">{{ $metode->account_name ?? 'Merchant QRIS' }}</p>
                                            @if ($urlQris)
                                                <button type="button" @click="lihatQris('{{ $urlQris }}', @js($metode->name))" class="text-[#14532D] hover:underline">Lihat QRIS</button>
                                            @else
                                                <span class="text-zinc-400">Belum ada gambar QRIS</span>
                                            @endif
                                        </div>
                                    </div>
                                @elseif (in_array($metode->type, ['bank_transfer', 'ewallet'], true))
                                    <p class="font-mono text-xs font-semibold text-zinc-900 tabular-nums">{{ $metode->account_number }}</p>
                                    <p class="text-xs text-zinc-500">a.n. {{ $metode->account_name ?? '-' }}</p>
                                @else
                                    <p class="text-xs text-zinc-600">{{ $metode->account_name ?? 'Pembayaran tunai di kasir' }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <form action="{{ route('admin.metode-pembayaran.toggle', $metode) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" @class([
                                        'inline-flex transform-gpu items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium transition-[background-color,transform] duration-200 active:scale-95',
                                        'border-[#14532D]/15 bg-[#DCF1E3] text-[#14532D] hover:bg-[#CBEAD5]' => $metode->is_active,
                                        'border-stone-900/10 bg-[#EFEFEA] text-[#4E5A52] hover:bg-[#E4E4DE]' => ! $metode->is_active,
                                    ])>
                                        <span @class(['h-1.5 w-1.5 rounded-full', 'bg-[#166534]' => $metode->is_active, 'bg-zinc-400' => ! $metode->is_active])></span>
                                        {{ $metode->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button" @click="bukaEdit('{{ route('admin.metode-pembayaran.update', $metode) }}', @js($metode), '{{ $urlQris }}')" class="tombol-garis px-3 py-1.5 text-xs">
                                        <x-ikon nama="edit" kelas="h-3.5 w-3.5" />
                                        Edit
                                    </button>
                                    <form action="{{ route('admin.metode-pembayaran.destroy', $metode) }}" method="POST" onsubmit="return confirm('Hapus metode pembayaran ini?')">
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
                            <td colspan="5" class="px-6 py-14 text-center text-sm text-zinc-500">Belum ada metode pembayaran yang terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tambah / Edit Metode Pembayaran --}}
    <div x-show="modalTerbuka" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-[#07150D]/45 p-4 backdrop-blur-xs">
        <div @click.outside="modalTerbuka = false" class="kartu max-h-[88dvh] w-[calc(100%-1.5rem)] max-w-lg overflow-y-auto rounded-2xl p-4 shadow-[0_18px_44px_rgba(15,40,25,0.14)] sm:w-full sm:p-6">
            <div class="flex items-center justify-between border-b border-emerald-950/[0.06] px-6 py-4">
                <h3 class="text-sm font-semibold text-[#102A1B]" x-text="modeEdit ? 'Edit Metode Pembayaran' : 'Tambah Metode Pembayaran'"></h3>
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
                        <label for="pm_name" class="label-input">Nama Metode</label>
                        <input type="text" id="pm_name" name="name" x-model="name" required class="kolom-input" placeholder="Contoh: Transfer Bank BCA">
                    </div>
                    <div>
                        <label for="pm_type" class="label-input">Tipe Pembayaran</label>
                        <select id="pm_type" name="type" x-model="type" required class="kolom-input">
                            <option value="qris">QRIS</option>
                            <option value="bank_transfer">Transfer Bank</option>
                            <option value="ewallet">E-Wallet</option>
                            <option value="cash">Tunai di Toko</option>
                        </select>
                    </div>
                </div>

                {{-- Field rekening / nomor e-wallet untuk Transfer Bank & E-Wallet --}}
                <div x-show="type === 'bank_transfer' || type === 'ewallet'" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="pm_account_number" class="label-input" x-text="type === 'ewallet' ? 'Nomor E-Wallet' : 'Nomor Rekening'"></label>
                        <input type="text" id="pm_account_number" name="account_number" x-model="accountNumber" :required="type === 'bank_transfer' || type === 'ewallet'" class="kolom-input font-mono tabular-nums" placeholder="1234567890">
                    </div>
                    <div>
                        <label for="pm_account_name" class="label-input">Atas Nama</label>
                        <input type="text" id="pm_account_name" name="account_name" x-model="accountName" class="kolom-input" placeholder="RimbaCamp Outdoor">
                    </div>
                </div>

                {{-- Field QRIS --}}
                <div x-show="type === 'qris'" class="space-y-4">
                    <div>
                        <label for="pm_qris_account_name" class="label-input">Nama Merchant QRIS</label>
                        <input type="text" id="pm_qris_account_name" name="account_name" x-model="accountName" :disabled="type !== 'qris'" class="kolom-input" placeholder="RimbaCamp Outdoor">
                    </div>
                    <div>
                        <label for="pm_qris_image" class="label-input">Upload Gambar Kode QRIS</label>
                        <template x-if="qrisLama">
                            <div class="mb-2 flex items-center gap-3 rounded-lg border border-zinc-200 bg-[#F7F8F7] p-2.5">
                                <img :src="qrisLama" alt="QRIS Saat Ini" class="h-14 w-14 rounded border border-zinc-200 bg-white object-contain">
                                <span class="text-xs text-zinc-600">Gambar QRIS saat ini. Unggah file baru untuk mengganti.</span>
                            </div>
                        </template>
                        <input type="file" id="pm_qris_image" name="qris_image" accept="image/png,image/jpeg,image/webp" class="kolom-input text-base sm:text-sm">
                        <p class="mt-1 text-xs text-zinc-500">Format JPG, PNG, atau WEBP maksimal 15 MB (otomatis dikompresi).</p>
                    </div>
                </div>

                <div>
                    <label for="pm_instructions" class="label-input">Instruksi Pembayaran (Opsional)</label>
                    <textarea id="pm_instructions" name="instructions" x-model="instructions" rows="3" class="kolom-input" placeholder="Catatan singkat cara bayar untuk pelanggan..."></textarea>
                </div>

                <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-emerald-950/[0.08] bg-[#F6F8F5] px-3.5 py-2.5 text-sm">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" x-model="isActive" class="h-4 w-4 rounded border-zinc-300 accent-[#14532D]">
                    <span class="font-medium text-zinc-800">Aktifkan metode pembayaran ini</span>
                </label>

                <div class="flex flex-col-reverse gap-2 border-t border-zinc-200 pt-4 sm:flex-row sm:justify-end">
                    <button type="button" @click="modalTerbuka = false" class="tombol-garis w-full sm:w-auto">Batal</button>
                    <button type="submit" class="tombol-utama w-full sm:w-auto" x-text="modeEdit ? 'Simpan Perubahan' : 'Simpan Metode'"></button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Preview Gambar QRIS --}}
    <div x-show="modalPreviewQris" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-[#07150D]/55 p-4 backdrop-blur-xs">
        <div @click.outside="modalPreviewQris = false" class="kartu max-h-[88dvh] w-[calc(100%-1.5rem)] max-w-lg overflow-y-auto rounded-2xl p-4 text-center shadow-[0_18px_44px_rgba(15,40,25,0.18)] sm:w-full sm:p-6">
            <div class="flex items-center justify-between pb-3">
                <h3 class="text-sm font-semibold text-[#102A1B]" x-text="judulPreviewQris"></h3>
                <button type="button" @click="modalPreviewQris = false" class="inline-flex h-8 w-8 items-center justify-center rounded-full text-[#667D6F] transition-colors duration-200 hover:bg-[#F2F6F1] hover:text-[#102A1B]">
                    <x-ikon nama="silang" kelas="h-4 w-4" />
                </button>
            </div>
            <div class="rounded-lg border border-zinc-200 bg-white p-4">
                <img :src="urlPreviewQris" :alt="judulPreviewQris" class="mx-auto w-full max-h-56 object-contain sm:max-h-64">
            </div>
            <div class="mt-4 flex justify-end gap-2">
                <a :href="urlPreviewQris" download="qris-rimbacamp.png" class="tombol-utama w-full text-xs">Unduh Gambar QRIS</a>
            </div>
        </div>
    </div>
</div>
@endsection
