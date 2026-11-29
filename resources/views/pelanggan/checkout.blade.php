@extends('layouts.dashboard')

@section('judul', 'Checkout Penyewaan')

@section('konten')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <a href="{{ route('alat.detail', $alatCamping) }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-zinc-500 transition hover:text-zinc-900">
            <x-ikon nama="panah-kiri" kelas="h-3.5 w-3.5" />
            Kembali ke detail alat
        </a>
        <p class="mt-2 text-sm text-zinc-600">Lengkapi metode pembayaran, verifikasi NIK, dan dokumen identitas untuk mengajukan penyewaan.</p>
    </div>
</div>

<form id="form-checkout" action="{{ route('pelanggan.checkout.simpan', $alatCamping) }}" method="POST" enctype="multipart/form-data" class="grid gap-8 lg:grid-cols-12">
    @csrf
    <input type="hidden" name="tanggal_sewa" value="{{ $tanggalSewa }}">
    <input type="hidden" name="tanggal_kembali" value="{{ $tanggalKembali }}">
    <input type="hidden" name="jumlah" value="{{ $jumlah }}">

    <div class="space-y-6 lg:col-span-7">
        {{-- Langkah 1: Pembayaran --}}
        <section class="kartu p-6">
            <div class="flex items-center gap-3">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#14532D] text-xs font-semibold text-white tabular-nums">1</span>
                <div>
                    <h2 class="text-sm font-semibold text-zinc-900">Pembayaran</h2>
                    <p class="text-xs text-zinc-500">Pilih DP atau lunas, lalu unggah bukti transfer.</p>
                </div>
            </div>

            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                @foreach (['lunas' => ['Bayar Lunas', '100% dari total', $totalHarga], 'dp' => ['Bayar DP', '50% sekarang, sisa di toko', $totalHarga * 0.5]] as $nilaiTipe => [$judulTipe, $ketTipe, $nominalTipe])
                    <label class="relative cursor-pointer">
                        <input type="radio" name="tipe_pembayaran" value="{{ $nilaiTipe }}" data-nominal="@rupiah($nominalTipe)" @checked(old('tipe_pembayaran', 'lunas') === $nilaiTipe) class="peer sr-only">
                        <div class="h-full rounded-xl border border-zinc-200 p-4 transition peer-checked:border-[#14532D] peer-checked:bg-emerald-50/40 peer-checked:ring-1 peer-checked:ring-[#14532D]">
                            <p class="text-sm font-semibold text-zinc-900">{{ $judulTipe }}</p>
                            <p class="text-xs text-zinc-500">{{ $ketTipe }}</p>
                            <p class="mt-3 text-lg font-semibold text-zinc-900 tabular-nums">@rupiah($nominalTipe)</p>
                        </div>
                        <span class="absolute right-3.5 top-3.5 hidden h-5 w-5 items-center justify-center rounded-md bg-[#14532D] text-white peer-checked:flex">
                            <x-ikon nama="cek" kelas="h-3 w-3" />
                        </span>
                    </label>
                @endforeach
            </div>

            <div class="mt-5 flex items-start gap-3 rounded-lg border border-zinc-200 bg-[#F7F8F7] p-4 text-sm">
                <x-ikon nama="kartu" kelas="mt-0.5 h-4 w-4 shrink-0 text-zinc-500" />
                <div class="space-y-0.5 text-zinc-600">
                    <p class="font-medium text-zinc-900">Transfer ke rekening toko</p>
                    <p>BCA <span class="font-mono text-zinc-900">123 456 7890</span> &middot; Mandiri <span class="font-mono text-zinc-900">987 654 3210</span></p>
                    <p class="text-xs text-zinc-500">a.n. RimbaCamp Outdoor</p>
                </div>
            </div>

            <div class="mt-5">
                <x-unggah-berkas nama="bukti_bayar" label="Bukti transfer" />
            </div>
        </section>

        {{-- Langkah 2: Identitas KTP --}}
        <section class="kartu p-6">
            <div class="flex items-center gap-3">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#14532D] text-xs font-semibold text-white tabular-nums">2</span>
                <div>
                    <h2 class="text-sm font-semibold text-zinc-900">Identitas Jaminan</h2>
                    <p class="text-xs text-zinc-500">Masukkan NIK dan unggah foto KTP asli Anda.</p>
                </div>
            </div>

            <div class="mt-5">
                <div class="flex items-center justify-between">
                    <label for="nik" class="label-input">NIK (16 digit)</label>
                    <span id="hitung-nik" class="mb-1.5 font-mono text-xs text-zinc-400 tabular-nums">0/16</span>
                </div>
                <div class="flex gap-2">
                    <input type="text" id="nik" name="nik" inputmode="numeric" maxlength="16" autocomplete="off" value="{{ old('nik', auth()->user()->nik) }}" required placeholder="3204xxxxxxxxxxxx" class="kolom-input font-mono tracking-widest">
                    <button type="button" id="tombol-cek-nik" disabled class="tombol-gelap shrink-0">
                        <svg id="putar-nik" class="hidden h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                        <span id="teks-cek-nik">Cek NIK</span>
                    </button>
                </div>

                {{-- Hasil pratinjau API NIK --}}
                <div id="hasil-nik" class="mt-4 hidden overflow-hidden rounded-lg border">
                    <div id="kepala-hasil-nik" class="flex items-center gap-2 px-4 py-2.5 text-sm font-medium"></div>
                    <dl id="isi-hasil-nik" class="hidden grid-cols-2 gap-px bg-zinc-200 sm:grid-cols-3"></dl>
                </div>
            </div>

            <div class="mt-5">
                <x-unggah-berkas nama="foto_ktp_jaminan" label="Foto KTP asli" keterangan="Hanya KTP yang diterima sebagai jaminan. NIK yang Anda masukkan wajib sama dengan NIK pada foto KTP." />
            </div>
        </section>

        {{-- Langkah 3: Persetujuan --}}
        <section class="kartu p-6">
            <div class="flex items-center gap-3">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#14532D] text-xs font-semibold text-white tabular-nums">3</span>
                <h2 class="text-sm font-semibold text-zinc-900">Persetujuan</h2>
            </div>

            <label class="mt-4 flex cursor-pointer items-start gap-3 rounded-lg border border-zinc-200 p-4 transition has-[:checked]:border-[#14532D] has-[:checked]:bg-emerald-50/40">
                <input type="checkbox" id="setuju_ketentuan" name="setuju_ketentuan" value="1" required @checked(old('setuju_ketentuan')) class="mt-0.5 h-4 w-4 rounded border-zinc-300 accent-[#14532D]">
                <span class="flex-1">
                    <span class="block text-sm font-medium text-zinc-900">Saya menyetujui Ketentuan Penyewaan RimbaCamp</span>
                    <span class="mt-1 block text-xs leading-relaxed text-zinc-500">
                        Wajib ambil dan kembalikan alat di toko (self-pickup) serta menyerahkan KTP fisik asli sesuai NIK sebagai jaminan.
                        <button type="button" id="tombol-buka-modal" class="ml-1 font-semibold text-[#14532D] underline hover:text-emerald-950">Lihat Ketentuan Lengkap</button>
                    </span>
                </span>
            </label>
        </section>
    </div>

    {{-- Ringkasan pesanan --}}
    <aside class="lg:col-span-5">
        <div class="kartu overflow-hidden lg:sticky lg:top-20">
            <x-gambar-alat :alat="$alatCamping" kelas="aspect-[16/9]" />
            <div class="p-6">
                <p class="text-[11px] font-medium uppercase tracking-wider text-zinc-500">{{ $alatCamping->kategori->nama_kategori }}</p>
                <h2 class="mt-1 font-semibold text-zinc-900">{{ $alatCamping->nama_alat }}</h2>

                <div class="mt-5 grid grid-cols-2 gap-3">
                    <div class="rounded-lg border border-zinc-200/80 bg-[#F7F8F7] p-3">
                        <p class="text-xs text-zinc-500">Tgl Ambil</p>
                        <p class="mt-0.5 text-sm font-semibold text-zinc-900 tabular-nums">{{ \Carbon\Carbon::parse($tanggalSewa)->locale('id')->translatedFormat('d M Y') }}</p>
                    </div>
                    <div class="rounded-lg border border-zinc-200/80 bg-[#F7F8F7] p-3">
                        <p class="text-xs text-zinc-500">Tgl Kembali</p>
                        <p class="mt-0.5 text-sm font-semibold text-zinc-900 tabular-nums">{{ \Carbon\Carbon::parse($tanggalKembali)->locale('id')->translatedFormat('d M Y') }}</p>
                    </div>
                </div>

                <dl class="mt-5 space-y-2.5 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">Tarif harian</dt>
                        <dd class="text-zinc-900 tabular-nums">@rupiah($alatCamping->harga_per_hari)</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">Durasi &times; jumlah</dt>
                        <dd class="text-zinc-900 tabular-nums">{{ $durasiHari }} hari &times; {{ $jumlah }} unit</dd>
                    </div>
                    <div class="flex justify-between border-t border-zinc-200 pt-3">
                        <dt class="font-medium text-zinc-900">Total sewa</dt>
                        <dd class="font-semibold text-zinc-900 tabular-nums">@rupiah($totalHarga)</dd>
                    </div>
                    <div class="flex items-center justify-between rounded-lg bg-[#14532D] px-4 py-3 text-white">
                        <dt class="text-sm">Bayar sekarang</dt>
                        <dd id="bayar-sekarang" class="text-lg font-semibold tabular-nums">@rupiah(old('tipe_pembayaran') === 'dp' ? $totalHarga * 0.5 : $totalHarga)</dd>
                    </div>
                </dl>

                <button type="submit" id="tombol-submit-checkout" class="tombol-utama mt-5 w-full py-3">
                    <span id="teks-submit-checkout">Ajukan Penyewaan</span>
                    <x-ikon nama="panah-kanan" kelas="h-4 w-4" />
                </button>
                <p class="mt-3 text-center text-xs text-zinc-500">Pesanan akan diverifikasi oleh petugas toko.</p>
            </div>
        </div>
    </aside>
</form>

{{-- Modal Pernyataan dan Ketentuan Pelanggan --}}
<div id="modal-pernyataan" class="fixed inset-0 z-50 hidden items-center justify-center bg-zinc-950/50 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="judul-modal-pernyataan">
    <div class="kartu flex max-h-[85vh] w-full max-w-2xl flex-col overflow-hidden shadow-xl">
        <div class="flex items-center justify-between border-b border-zinc-200 px-6 py-4">
            <div class="flex items-center gap-2.5">
                <x-ikon nama="tameng" kelas="h-5 w-5 text-[#14532D]" />
                <h3 id="judul-modal-pernyataan" class="text-base font-semibold text-zinc-900">Pernyataan & Ketentuan Pelanggan</h3>
            </div>
            <button type="button" id="tombol-tutup-modal" class="rounded-lg p-1.5 text-zinc-400 transition hover:bg-zinc-100 hover:text-zinc-900" aria-label="Tutup">
                <x-ikon nama="silang" kelas="h-4 w-4" />
            </button>
        </div>

        <div class="space-y-4 overflow-y-auto px-6 py-5 text-sm leading-relaxed text-zinc-600">
            <p class="font-medium text-zinc-900">Dengan mengajukan penyewaan alat camping di RimbaCamp, saya sebagai pelanggan menyatakan dan menyetujui seluruh ketentuan berikut ini:</p>

            <div class="rounded-lg border border-zinc-200/80 bg-[#F7F8F7] p-4">
                <h4 class="font-semibold text-zinc-900">1. Pengambilan dan Pengembalian di Toko (Self-Pickup)</h4>
                <p class="mt-1 text-xs leading-relaxed text-zinc-600">Seluruh proses pengambilan maupun pengembalian perlengkapan wajib dilakukan secara langsung di toko fisik RimbaCamp sesuai tanggal sewa dan tanggal kembali yang tertera pada pesanan. Pelanggan wajib memeriksa kondisi serta jumlah kelengkapan standar bersama petugas saat serah terima berlangsung.</p>
            </div>

            <div class="rounded-lg border border-zinc-200/80 bg-[#F7F8F7] p-4">
                <h4 class="font-semibold text-zinc-900">2. Penyerahan Jaminan KTP Fisik Asli</h4>
                <p class="mt-1 text-xs leading-relaxed text-zinc-600">Pelanggan wajib menyerahkan satu kartu KTP fisik asli yang masih berlaku dan sesuai dengan nomor 16 digit NIK yang diisikan pada formulir checkout. Identitas selain KTP tidak dapat diterima sebagai jaminan. KTP fisik akan disimpan secara aman oleh pihak toko selama masa sewa dan dikembalikan setelah seluruh alat kembali dalam kondisi lengkap.</p>
            </div>

            <div class="rounded-lg border border-zinc-200/80 bg-[#F7F8F7] p-4">
                <h4 class="font-semibold text-zinc-900">3. Tanggung Jawab Kelengkapan, Kerusakan, dan Keterlambatan</h4>
                <p class="mt-1 text-xs leading-relaxed text-zinc-600">Pelanggan bertanggung jawab penuh menjaga kebersihan, keutuhan fungsi, dan kelengkapan standar alat selama masa penyewaan. Apabila terjadi keterlambatan pengembalian melewati jadwal, kehilangan bagian alat, atau kerusakan akibat kelalaian penggunaan, pelanggan bersedia melunasi sisa pembayaran serta biaya denda sesuai ketentuan yang berlaku di toko.</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-zinc-200 bg-[#FAFAFA] px-6 py-4">
            <button type="button" id="tombol-batal-modal" class="tombol-garis px-4 py-2 text-xs">Tutup</button>
            <button type="button" id="tombol-setuju-modal" class="tombol-utama px-4 py-2 text-xs">Saya Mengerti & Setuju</button>
        </div>
    </div>
</div>
@endsection

@push('skrip')
<script>
    // Perbarui nominal bayar sesuai tipe pembayaran
    document.querySelectorAll('input[name="tipe_pembayaran"]').forEach((pilihan) => {
        pilihan.addEventListener('change', () => document.getElementById('bayar-sekarang').textContent = pilihan.dataset.nominal);
    });

    const masukanNik = document.getElementById('nik');
    const tombolNik = document.getElementById('tombol-cek-nik');
    const hasilNik = document.getElementById('hasil-nik');
    const kepalaHasil = document.getElementById('kepala-hasil-nik');
    const isiHasil = document.getElementById('isi-hasil-nik');

    const perbaruiNik = () => {
        masukanNik.value = masukanNik.value.replace(/\D/g, '').slice(0, 16);
        document.getElementById('hitung-nik').textContent = `${masukanNik.value.length}/16`;
        tombolNik.disabled = masukanNik.value.length !== 16;
    };
    masukanNik.addEventListener('input', perbaruiNik);
    perbaruiNik();

    const tampilkanHasil = (berhasil, pesan, data = null) => {
        hasilNik.classList.remove('hidden');
        hasilNik.className = `mt-4 overflow-hidden rounded-lg border ${berhasil ? 'border-emerald-200/80' : 'border-red-200/80'}`;
        kepalaHasil.className = `flex items-center gap-2 px-4 py-2.5 text-sm font-medium ${berhasil ? 'bg-emerald-50/70 text-[#14532D]' : 'bg-red-50/70 text-red-700'}`;
        kepalaHasil.textContent = pesan;
        isiHasil.replaceChildren();
        isiHasil.classList.toggle('hidden', !data);
        isiHasil.classList.toggle('grid', !!data);
        if (!data) return;
        const label = { jenis_kelamin: 'Jenis Kelamin', tanggal_lahir: 'Tanggal Lahir', provinsi: 'Provinsi', kota_kabupaten: 'Kota/Kabupaten', kecamatan: 'Kecamatan', kode_pos: 'Kode Pos' };
        Object.entries(label).forEach(([kunci, judul]) => {
            const sel = document.createElement('div');
            sel.className = 'bg-white px-4 py-3';
            sel.innerHTML = '<dt class="text-xs text-zinc-500"></dt><dd class="mt-0.5 text-sm font-medium text-zinc-900"></dd>';
            sel.querySelector('dt').textContent = judul;
            sel.querySelector('dd').textContent = data[kunci] ?? '-';
            isiHasil.appendChild(sel);
        });
    };

    tombolNik.addEventListener('click', async () => {
        tombolNik.disabled = true;
        document.getElementById('putar-nik').classList.remove('hidden');
        document.getElementById('teks-cek-nik').textContent = 'Memeriksa';
        try {
            const respon = await fetch(@json(route('pelanggan.cek-nik')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ nik: masukanNik.value }),
            });
            const hasil = await respon.json();
            tampilkanHasil(!!hasil.berhasil, hasil.pesan ?? hasil.message ?? 'NIK tidak valid.', hasil.berhasil ? hasil.data : null);
        } catch (galat) {
            tampilkanHasil(false, 'Gagal terhubung ke server. Periksa koneksi Anda.');
        } finally {
            document.getElementById('putar-nik').classList.add('hidden');
            document.getElementById('teks-cek-nik').textContent = 'Cek NIK';
            tombolNik.disabled = masukanNik.value.length !== 16;
        }
    });

    // Proteksi double-submit saat klik Ajukan Penyewaan berkali-kali
    const formCheckout = document.getElementById('form-checkout');
    const tombolSubmitCheckout = document.getElementById('tombol-submit-checkout');
    formCheckout.addEventListener('submit', (e) => {
        if (formCheckout.dataset.terkirim === '1') {
            e.preventDefault();
            return;
        }
        formCheckout.dataset.terkirim = '1';
        tombolSubmitCheckout.disabled = true;
        document.getElementById('teks-submit-checkout').textContent = 'Memproses Pesanan...';
    });

    // Kontrol modal pernyataan pelanggan
    const modalPernyataan = document.getElementById('modal-pernyataan');
    const bukaModal = () => {
        modalPernyataan.classList.remove('hidden');
        modalPernyataan.classList.add('flex');
    };
    const tutupModal = () => {
        modalPernyataan.classList.add('hidden');
        modalPernyataan.classList.remove('flex');
    };

    document.getElementById('tombol-buka-modal').addEventListener('click', bukaModal);
    document.getElementById('tombol-tutup-modal').addEventListener('click', tutupModal);
    document.getElementById('tombol-batal-modal').addEventListener('click', tutupModal);
    modalPernyataan.addEventListener('click', (e) => {
        if (e.target === modalPernyataan) tutupModal();
    });
    document.getElementById('tombol-setuju-modal').addEventListener('click', () => {
        document.getElementById('setuju_ketentuan').checked = true;
        tutupModal();
    });
</script>
@endpush
