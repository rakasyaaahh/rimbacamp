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
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-zinc-600">Pemisahan akun pengelola toko (Admin & Petugas) dengan daftar pelanggan yang mendaftar.</p>
        <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
            <button type="button" @click="bukaTambah('petugas')" class="tombol-utama w-full sm:w-auto">
                <x-ikon nama="tambah" kelas="h-4 w-4" />
                Tambah Admin / Petugas
            </button>
            <button type="button" @click="bukaTambah('pelanggan')" class="tombol-garis w-full sm:w-auto">
                <x-ikon nama="tambah" kelas="h-4 w-4" />
                Tambah Pelanggan
            </button>
        </div>
    </div>

    {{-- Tab Pemisah Internal Toko vs Pelanggan --}}
    <div class="mt-6 flex w-full items-center gap-2 overflow-x-auto border-b border-zinc-200">
        <button type="button" @click="tabAktif = 'staf'"
            :class="tabAktif === 'staf' ? 'border-[#14532D] text-[#14532D]' : 'border-transparent text-zinc-500 hover:text-zinc-900'"
            class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-semibold transition">
            <span>Akun Internal (Admin & Petugas)</span>
            <span class="rounded-md bg-zinc-100 px-2 py-0.5 text-xs font-medium text-zinc-700 tabular-nums">{{ $daftarStaf->count() }}</span>
        </button>
        <button type="button" @click="tabAktif = 'pelanggan'"
            :class="tabAktif === 'pelanggan' ? 'border-[#14532D] text-[#14532D]' : 'border-transparent text-zinc-500 hover:text-zinc-900'"
            class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-semibold transition">
            <span>Pelanggan Terdaftar</span>
            <span class="rounded-md bg-zinc-100 px-2 py-0.5 text-xs font-medium text-zinc-700 tabular-nums">{{ $daftarPelanggan->count() }}</span>
        </button>
    </div>

    {{-- Tab 1: Akun Internal Admin & Petugas --}}
    <div x-show="tabAktif === 'staf'" class="mt-5 overflow-hidden rounded-xl border border-zinc-200 bg-white">
        <div class="w-full overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-200 bg-zinc-50 text-[11px] font-medium uppercase tracking-wider text-zinc-500">
                    <tr>
                        <th class="px-6 py-3">Pengelola Toko</th>
                        <th class="px-6 py-3">No. HP</th>
                        <th class="px-6 py-3">Peran</th>
                        <th class="px-6 py-3">Terdaftar</th>
                        <th class="px-6 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200">
                    @forelse ($daftarStaf as $staf)
                        <tr class="transition hover:bg-zinc-50/70">
                            <td class="px-6 py-4">
                                <p class="font-medium text-zinc-900">{{ $staf->nama_lengkap }}</p>
                                <p class="text-xs text-zinc-500">{{ $staf->email }}</p>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-zinc-600 tabular-nums">{{ $staf->no_hp ?? '-' }}</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <span @class([
                                    'inline-flex items-center rounded-md border px-2.5 py-0.5 text-xs font-medium capitalize',
                                    'border-emerald-200/80 bg-emerald-50/70 text-[#14532D]' => $staf->peran === 'admin',
                                    'border-zinc-300 bg-zinc-100 text-zinc-800' => $staf->peran === 'petugas',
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
    <div x-show="tabAktif === 'pelanggan'" x-cloak class="mt-5 overflow-hidden rounded-xl border border-zinc-200 bg-white">
        <div class="w-full overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-200 bg-zinc-50 text-[11px] font-medium uppercase tracking-wider text-zinc-500">
                    <tr>
                        <th class="px-6 py-3">Pelanggan</th>
                        <th class="px-6 py-3">No. HP</th>
                        <th class="px-6 py-3">NIK & Domisili</th>
                        <th class="px-6 py-3">Total Sewa</th>
                        <th class="px-6 py-3">Terdaftar</th>
                        <th class="px-6 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200">
                    @forelse ($daftarPelanggan as $pelanggan)
                        <tr class="transition hover:bg-zinc-50/70">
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
    <div x-show="modalTerbuka" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/50 p-4 backdrop-blur-xs">
        <div @click.outside="modalTerbuka = false" class="kartu flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden shadow-xl">
            <div class="flex items-center justify-between border-b border-zinc-200 px-6 py-4">
                <h3 class="text-sm font-semibold text-zinc-900" x-text="modeEdit ? 'Edit Akun Pengguna' : (peran === 'pelanggan' ? 'Tambah Akun Pelanggan' : 'Tambah Akun Admin / Petugas')"></h3>
                <button type="button" @click="modalTerbuka = false" class="rounded-lg p-1 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-900">
                    <x-ikon nama="silang" kelas="h-4 w-4" />
                </button>
            </div>
            <form :action="aksiUrl" method="POST" class="space-y-4 overflow-y-auto p-6">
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
