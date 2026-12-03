<!DOCTYPE html>
<html lang="id" class="bg-zinc-50">
<head>
    @include('partials.kepala')
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; }
        }
    </style>
</head>
<body class="min-h-screen bg-zinc-50 py-8 font-sans text-zinc-900 antialiased">
@php
    $sisaBayar = $penyewaan->sisaTagihan();
    $adalahDp = $penyewaan->tipe_pembayaran === 'dp' || $penyewaan->payment_type === 'dp';
@endphp

<div class="mx-auto max-w-2xl px-4">
    <div class="no-print mb-4 flex items-center justify-between">
        <a href="{{ route('petugas.verifikasi.detail', $penyewaan) }}" class="tombol-garis py-2 text-xs">
            <x-ikon nama="panah-kiri" kelas="h-3.5 w-3.5" />
            Kembali ke Detail
        </a>
        <button type="button" onclick="window.print()" class="tombol-utama py-2 text-xs">
            <x-ikon nama="laporan" kelas="h-3.5 w-3.5" />
            Cetak Struk
        </button>
    </div>

    <article class="rounded-xl border border-zinc-200 bg-white p-8">
        {{-- Header Toko --}}
        <div class="flex flex-col justify-between gap-4 border-b border-zinc-200 pb-6 sm:flex-row sm:items-start">
            <div>
                <x-merek />
                <p class="mt-2 text-xs text-zinc-500">Bukti Transaksi Penyewaan Perlengkapan Outdoor</p>
            </div>
            <div class="sm:text-right">
                <p class="font-mono text-sm font-semibold text-zinc-900">{{ $penyewaan->kode_booking }}</p>
                <p class="mt-0.5 text-xs text-zinc-500 tabular-nums">{{ $penyewaan->created_at->locale('id')->translatedFormat('d M Y, H:i') }}</p>
                <span class="mt-1.5 inline-block rounded border border-zinc-200 bg-zinc-50 px-2 py-0.5 text-[11px] font-medium text-zinc-700">
                    {{ $penyewaan->is_offline ? 'Transaksi Walk-in Toko' : 'Pesanan Online' }}
                </span>
            </div>
        </div>

        {{-- Info Penyewa & Jadwal --}}
        <div class="mt-6 grid gap-6 border-b border-zinc-200 pb-6 sm:grid-cols-2">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Penyewa</p>
                <p class="mt-1.5 text-sm font-semibold text-zinc-900">{{ $penyewaan->pelanggan->nama_lengkap }}</p>
                <p class="text-xs text-zinc-600 tabular-nums">{{ $penyewaan->pelanggan->no_hp ?? '-' }}</p>
                <p class="font-mono text-xs text-zinc-500">NIK: {{ $penyewaan->pelanggan->nik ?? '-' }}</p>
                <p class="mt-1 text-xs text-zinc-600">Jaminan: {{ \App\Models\Penyewaan::LABEL_STATUS[$penyewaan->status_jaminan_ktp] ?? $penyewaan->status_jaminan_ktp }}</p>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Jadwal & Status</p>
                <p class="mt-1.5 text-sm font-medium text-zinc-900 tabular-nums">
                    {{ $penyewaan->tanggal_sewa->locale('id')->translatedFormat('d M Y') }} &ndash; {{ $penyewaan->tanggal_kembali->locale('id')->translatedFormat('d M Y') }}
                </p>
                <p class="mt-1 text-xs text-zinc-600">
                    Status Sewa: <strong class="text-zinc-900">{{ \App\Models\Penyewaan::LABEL_STATUS[$penyewaan->status_sewa] ?? $penyewaan->status_sewa }}</strong>
                </p>
                @if ($penyewaan->pickup_at)
                    <p class="text-xs text-zinc-500 tabular-nums">Diambil: {{ $penyewaan->pickup_at->locale('id')->translatedFormat('d M Y, H:i') }}</p>
                @endif
            </div>
        </div>

        {{-- Rincian Alat --}}
        <div class="mt-6 border-b border-zinc-200 pb-6">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Daftar Perlengkapan</p>
            <div class="mt-3 w-full overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-zinc-200 text-xs text-zinc-500">
                        <tr>
                            <th class="py-2 pr-3 font-medium">Item</th>
                            <th class="whitespace-nowrap px-2 py-2 text-right font-medium">Qty</th>
                            <th class="whitespace-nowrap px-2 py-2 text-right font-medium">Tarif/Hari</th>
                            <th class="whitespace-nowrap py-2 pl-2 text-right font-medium">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @foreach ($penyewaan->detailPenyewaan as $detail)
                            <tr>
                                <td class="py-2.5 pr-3 font-medium text-zinc-900">{{ $detail->alat->nama_alat ?? '-' }}</td>
                                <td class="whitespace-nowrap px-2 py-2.5 text-right tabular-nums">{{ $detail->jumlah }}</td>
                                <td class="whitespace-nowrap px-2 py-2.5 text-right tabular-nums">@rupiah($detail->harga_satuan)</td>
                                <td class="whitespace-nowrap py-2.5 pl-2 text-right font-medium tabular-nums">@rupiah($detail->subtotal)</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Rincian Pembayaran & Pelunasan DP --}}
        <div class="mt-6 border-b border-zinc-200 pb-6">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Rincian Pembayaran</p>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between">
                    <dt class="text-zinc-600">Metode Pembayaran Awal</dt>
                    <dd class="font-medium text-zinc-900">{{ $penyewaan->paymentMethod?->name ?? 'Transfer' }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-zinc-600">Skema Pembayaran</dt>
                    <dd class="font-medium text-zinc-900">{{ $adalahDp ? 'DP (Uang Muka)' : 'Lunas' }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-zinc-600">Total Biaya Sewa</dt>
                    <dd class="font-semibold text-zinc-900 tabular-nums">@rupiah($penyewaan->total_harga)</dd>
                </div>
                @if ($adalahDp)
                    <div class="flex justify-between">
                        <dt class="text-zinc-600">DP Awal Dibayar</dt>
                        <dd class="font-medium text-zinc-900 tabular-nums">@rupiah($penyewaan->nominalDpAwal())</dd>
                    </div>
                @endif
                <div class="flex justify-between">
                    <dt class="text-zinc-600">Total Sudah Dibayar</dt>
                    <dd class="font-semibold text-[#14532D] tabular-nums">@rupiah($penyewaan->jumlah_dibayar)</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-zinc-600">Sisa Tagihan</dt>
                    <dd class="font-semibold tabular-nums {{ $sisaBayar > 0 ? 'text-red-700' : 'text-zinc-900' }}">@rupiah($sisaBayar)</dd>
                </div>
            </dl>

            @if ($penyewaan->settled_at)
                <div class="mt-4 rounded-lg border border-emerald-200/80 bg-emerald-50/40 p-4 text-xs">
                    <p class="font-semibold text-[#14532D]">Riwayat Pelunasan DP</p>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                        <p class="text-zinc-600">Metode: <strong class="text-zinc-900">{{ $penyewaan->settlement_method }}</strong></p>
                        <p class="text-zinc-600 tabular-nums">Waktu: <strong class="text-zinc-900">{{ $penyewaan->settled_at->locale('id')->translatedFormat('d M Y, H:i') }}</strong></p>
                        <p class="text-zinc-600">Diproses oleh: <strong class="text-zinc-900">{{ $penyewaan->settledBy?->nama_lengkap ?? '-' }}</strong></p>
                        @if ($penyewaan->settlement_note)
                            <p class="text-zinc-600">Catatan: <strong class="text-zinc-900">{{ $penyewaan->settlement_note }}</strong></p>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Lampiran Bukti DP Awal & Bukti Pelunasan DP --}}
            @if ($penyewaan->bukti_bayar_url || $penyewaan->settlement_proof_url)
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    @if ($penyewaan->bukti_bayar_url)
                        <div class="rounded-lg border border-zinc-200 p-3">
                            <p class="mb-2 text-[11px] font-medium text-zinc-500">{{ $adalahDp ? 'Bukti DP Awal' : 'Bukti Pembayaran' }}</p>
                            <img src="{{ $penyewaan->bukti_bayar_url }}" alt="Bukti Awal" class="h-28 w-full rounded bg-zinc-50 object-contain">
                        </div>
                    @endif
                    @if ($penyewaan->settlement_proof_url)
                        <div class="rounded-lg border border-zinc-200 p-3">
                            <p class="mb-2 text-[11px] font-medium text-zinc-500">Bukti Pelunasan DP</p>
                            <img src="{{ $penyewaan->settlement_proof_url }}" alt="Bukti Pelunasan" class="h-28 w-full rounded bg-zinc-50 object-contain">
                        </div>
                    @endif
                </div>
            @endif
        </div>

        {{-- Tanda Tangan --}}
        <div class="mt-8 grid grid-cols-2 gap-8 text-center text-xs text-zinc-500">
            <div>
                <p>Petugas Toko</p>
                <div class="mt-12 border-t border-zinc-300 pt-2 font-medium text-zinc-900">
                    {{ $penyewaan->petugas?->nama_lengkap ?? ($penyewaan->createdBy?->nama_lengkap ?? 'Petugas RimbaCamp') }}
                </div>
            </div>
            <div>
                <p>Penyewa</p>
                <div class="mt-12 border-t border-zinc-300 pt-2 font-medium text-zinc-900">
                    {{ $penyewaan->pelanggan->nama_lengkap }}
                </div>
            </div>
        </div>
    </article>
</div>
</body>
</html>
