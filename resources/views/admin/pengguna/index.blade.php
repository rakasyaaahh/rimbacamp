@extends('layouts.dashboard')

@section('judul', 'Manajemen Pengguna')

@section('konten')
<div x-data="{
    tabAktif: 'staf',
    modalTerbuka: false,
    modeEdit: false,
    aksiUrl: '{{ route('admin.pengguna.store') }}',
    namaLengkap: '',
    email: '',
    noHp: '',
    peran: 'petugas',
    nik: '',
    bukaTambah(peranDefault) {
        this.modeEdit = false
        this.aksiUrl = '{{ route('admin.pengguna.store') }}'
        this.namaLengkap = ''
        this.email = ''
        this.noHp = ''
        this.peran = peranDefault
        this.nik = ''
        this.modalTerbuka = true
    },
    bukaEdit(url, akun) {
        this.modeEdit = true
        this.aksiUrl = url
        this.namaLengkap = akun.nama_lengkap
        this.email = akun.email
        this.noHp = akun.no_hp ?? ''
        this.peran = akun.peran
        this.nik = akun.nik ?? ''
        this.modalTerbuka = true
    }
}">
    {{-- Header dan Tombol Aksi Terpisah --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-xl font-semibold tracking-tight text-stone-900 sm:text-2xl">Manajemen Pengguna</h2>
            <p class="mt-1 text-sm text-[#4F6758]">Pemisahan akun pengelola toko (Admin &amp; Petugas) dengan daftar pelanggan yang mendaftar.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" @click="bukaTambah('petugas')" class="tombol-utama w-full sm:w-auto">
                <x-ikon nama="tambah" kelas="h-4 w-4" />
                <span>Tambah Admin / Petugas</span>
            </button>
            <button type="button" @click="bukaTambah('pelanggan')" class="tombol-garis w-full sm:w-auto">
                <x-ikon nama="tambah" kelas="h-4 w-4" />
                <span>Tambah Pelanggan</span>
            </button>
        </div>
    </div>

    {{-- Tab Pemisah Internal Toko vs Pelanggan --}}
    <div class="mt-6 flex w-full items-center gap-2 overflow-x-auto border-b border-emerald-950/[0.08]">
        <button type="button" @click="tabAktif = 'staf'"
            :class="tabAktif === 'staf' ? 'border-[#14532D] text-[#14532D]' : 'border-transparent text-[#546C5D] hover:text-[#102A1B]'"
            class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-semibold transition-colors duration-200">
            <span>Akun Internal (Admin & Petugas)</span>
            <span class="rounded-full bg-emerald-900/[0.07] px-2.5 py-0.5 text-xs font-semibold text-[#14532D] tabular-nums">{{ $daftarStaf->count() }}</span>
        </button>
        <button type="button" @click="tabAktif = 'pelanggan'"
            :class="tabAktif === 'pelanggan' ? 'border-[#14532D] text-[#14532D]' : 'border-transparent text-[#546C5D] hover:text-[#102A1B]'"
            class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-semibold transition-colors duration-200">
            <span>Pelanggan Terdaftar</span>
            <span class="rounded-full bg-emerald-900/[0.07] px-2.5 py-0.5 text-xs font-semibold text-[#14532D] tabular-nums">{{ $daftarPelanggan->count() }}</span>
        </button>
    </div>

    {{-- Tab 1: Akun Internal Admin & Petugas --}}
    <div x-show="tabAktif === 'staf'" class="kartu-tabel mt-5">
        <div class="w-full overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-emerald-950/[0.06] bg-[#F7FAF7] text-[11px] font-semibold uppercase tracking-wider text-[#556B5D]">
                    <tr>
                        <th class="px-6 py-3">Pengelola Toko</th>
                        <th class="px-6 py-3">No. HP</th>
                        <th class="px-6 py-3">Peran</th>
                        <th class="px-6 py-3">Terdaftar</th>
                        <th class="px-6 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-emerald-950/[0.06]">
                    @forelse ($daftarStaf as $staf)
                        <tr class="transition-colors duration-150 hover:bg-[#F7FAF7]">
                            <td class="px-6 py-4">
                                <p class="font-medium text-zinc-900">{{ $staf->nama_lengkap }}</p>
                                <p class="text-xs text-zinc-500">{{ $staf->email }}</p>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-zinc-600 tabular-nums">{{ $staf->no_hp ?? '-' }}</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <span @class([
                                    'inline-flex items-center rounded-full border px-3 py-0.5 text-xs font-medium capitalize',
                                    'border-[#14532D]/15 bg-[#DCF1E3] text-[#14532D]' => $staf->peran === 'admin',
                                    'border-[#14532D]/10 bg-[#E6EFE9] text-[#133A22]' => $staf->peran === 'petugas',
                                ])>
                                    {{ $staf->peran }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-xs text-zinc-500 tabular-nums">{{ $staf->created_at?->locale('id')->translatedFormat('d M Y') ?? '-' }}</td>
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button" @click="bukaEdit('{{ route('admin.pengguna.update', $staf) }}', @js($staf))" class="tombol-garis px-3 py-1.5 text-xs">
                                        <x-ikon nama="edit" kelas="h-3.5 w-3.5" />
                                        Edit
                                    </button>
                                    @if ($staf->id !== auth()->id())
                                        <form action="{{ route('admin.pengguna.destroy', $staf) }}" method="POST" onsubmit="return confirm('Hapus akun pengelola ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="tombol-bahaya px-3 py-1.5 text-xs">
                                                <x-ikon nama="hapus" kelas="h-3.5 w-3.5" />
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-14 text-center text-sm text-zinc-500">Belum ada akun admin atau petugas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Tab 2: Daftar Pelanggan --}}
    <div x-show="tabAktif === 'pelanggan'" x-cloak class="kartu-tabel mt-5">
        <div class="w-full overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-emerald-950/[0.06] bg-[#F7FAF7] text-[11px] font-semibold uppercase tracking-wider text-[#556B5D]">
                    <tr>
                        <th class="px-6 py-3">Pelanggan</th>
                        <th class="px-6 py-3">No. HP</th>
                        <th class="px-6 py-3">NIK & Domisili</th>
                        <th class="px-6 py-3">Total Sewa</th>
                        <th class="px-6 py-3">Terdaftar</th>
                        <th class="px-6 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-emerald-950/[0.06]">
                    @forelse ($daftarPelanggan as $pelanggan)
                        <tr class="transition-colors duration-150 hover:bg-[#F7FAF7]">
                            <td class="px-6 py-4">
                                <p class="font-medium text-zinc-900">{{ $pelanggan->nama_lengkap }}</p>
                                <p class="text-xs text-zinc-500">{{ $pelanggan->email }}</p>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-zinc-600 tabular-nums">{{ $pelanggan->no_hp ?? '-' }}</td>
                            <td class="px-6 py-4">
                                <p class="font-mono text-xs text-zinc-900">{{ $pelanggan->nik ?? 'Belum verifikasi NIK' }}</p>
                                @if ($pelanggan->kota_kabupaten)
                                    <p class="text-xs text-zinc-500">{{ $pelanggan->kota_kabupaten }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-zinc-700 tabular-nums">{{ $pelanggan->penyewaan_count }} kali</td>
                            <td class="whitespace-nowrap px-6 py-4 text-xs text-zinc-500 tabular-nums">{{ $pelanggan->created_at?->locale('id')->translatedFormat('d M Y') ?? '-' }}</td>
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button" @click="bukaEdit('{{ route('admin.pengguna.update', $pelanggan) }}', @js($pelanggan))" class="tombol-garis px-3 py-1.5 text-xs">
                                        <x-ikon nama="edit" kelas="h-3.5 w-3.5" />
                                        Edit
                                    </button>
                                    <form action="{{ route('admin.pengguna.destroy', $pelanggan) }}" method="POST" onsubmit="return confirm('Hapus akun pelanggan ini?')">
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
                            <td colspan="6" class="px-6 py-14 text-center text-sm text-zinc-500">Belum ada pelanggan terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tambah/Edit Pengguna --}}
    <div x-show="modalTerbuka" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-[#07150D]/45 p-4 backdrop-blur-xs">
        <div @click.outside="modalTerbuka = false" class="kartu max-h-[88dvh] w-[calc(100%-1.5rem)] max-w-lg overflow-y-auto rounded-2xl p-4 shadow-[0_18px_44px_rgba(15,40,25,0.14)] sm:w-full sm:p-6">
            <div class="flex items-center justify-between border-b border-emerald-950/[0.06] px-6 py-4">
                <h3 class="text-sm font-semibold text-[#102A1B]" x-text="modeEdit ? 'Edit Akun Pengguna' : (peran === 'pelanggan' ? 'Tambah Akun Pelanggan' : 'Tambah Akun Admin / Petugas')"></h3>
                <button type="button" @click="modalTerbuka = false" class="inline-flex h-8 w-8 items-center justify-center rounded-full text-[#667D6F] transition-colors duration-200 hover:bg-[#F2F6F1] hover:text-[#102A1B]">
                    <x-ikon nama="silang" kelas="h-4 w-4" />
                </button>
            </div>
            <form :action="aksiUrl" method="POST" class="space-y-4">
                @csrf
                <template x-if="modeEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="label-input">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" x-model="namaLengkap" required class="kolom-input">
                    </div>
                    <div>
                        <label class="label-input">Peran Akun</label>
                        <select name="peran" x-model="peran" required class="kolom-input">
                            <option value="admin">Admin</option>
                            <option value="petugas">Petugas</option>
                            <option value="pelanggan">Pelanggan</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="label-input">Email</label>
                        <input type="email" name="email" x-model="email" required class="kolom-input">
                    </div>
                    <div>
                        <label class="label-input">No. HP</label>
                        <input type="text" name="no_hp" x-model="noHp" class="kolom-input">
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div x-show="peran === 'pelanggan'">
                        <label class="label-input">NIK (Opsional, 16 digit)</label>
                        <input type="text" name="nik" x-model="nik" maxlength="16" class="kolom-input font-mono">
                    </div>
                    <div :class="peran !== 'pelanggan' ? 'md:col-span-2' : ''">
                        <label class="label-input" x-text="modeEdit ? 'Password Baru (Opsional)' : 'Password'"></label>
                        <input type="password" name="password" :required="!modeEdit" minlength="6" class="kolom-input" placeholder="Minimal 6 karakter">
                    </div>
                </div>
                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <button type="button" @click="modalTerbuka = false" class="tombol-garis w-full sm:w-auto">Batal</button>
                    <button type="submit" class="tombol-utama w-full sm:w-auto" x-text="modeEdit ? 'Simpan Perubahan' : 'Simpan Akun'"></button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
