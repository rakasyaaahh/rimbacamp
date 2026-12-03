<!DOCTYPE html>
<html lang="id" class="bg-zinc-100">
<head>
    @include('partials.kepala')
    <style>
        @page {
            size: 58mm auto;
            margin: 2mm;
        }

        .struk-kertas {
            width: 58mm;
            max-width: 100%;
            margin: 0 auto;
            padding: 4mm 3.5mm;
            background: #ffffff;
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 10.5px;
            line-height: 1.4;
            color: #18181b;
        }

        .struk-garis {
            border: 0;
            border-top: 1px dashed #a1a1aa;
            margin: 6px 0;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            html,
            body {
                width: 58mm !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
            }

            .struk-wadah {
                width: 58mm !important;
                max-width: 58mm !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .struk-kertas {
                width: 54mm !important;
                max-width: 54mm !important;
                margin: 0 auto !important;
                padding: 1.5mm 1mm !important;
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                font-size: 10px !important;
                line-height: 1.35 !important;
                color: #000000 !important;
            }

            .struk-garis {
                border-top-color: #000000 !important;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-zinc-100 py-6 font-sans text-zinc-900 antialiased">
@php
    $sisaBayar = $penyewaan->sisaTagihan();
    $adalahDp = $penyewaan->tipe_pembayaran === 'dp' || $penyewaan->payment_type === 'dp';
    $durasiHari = max(1, $penyewaan->tanggal_sewa->diffInDays($penyewaan->tanggal_kembali));
    $namaPetugas = $penyewaan->petugas?->nama_lengkap ?? ($penyewaan->createdBy?->nama_lengkap ?? 'Petugas RimbaCamp');
@endphp

<div class="struk-wadah mx-auto max-w-sm px-4">
    {{-- Tombol aksi layar (tidak ikut dicetak) --}}
    <div class="no-print mb-4 flex items-center justify-between gap-2">
        <a href="{{ route('petugas.verifikasi.detail', $penyewaan) }}" class="tombol-garis py-2 text-xs">
            <x-ikon nama="panah-kiri" kelas="h-3.5 w-3.5" />
            Kembali
        </a>
        <button type="button" onclick="window.print()" class="tombol-utama py-2 text-xs">
            <x-ikon nama="laporan" kelas="h-3.5 w-3.5" />
            Cetak Struk (58mm)
        </button>
    </div>

    {{-- Struk ukuran standar thermal 57/58mm --}}
    <article class="struk-kertas rounded-lg border border-zinc-200 shadow-sm">
        {{-- Header Toko --}}
        <div class="text-center">
            <p class="text-[13px] font-bold tracking-wider text-zinc-900">RIMBACAMP</p>
            <p class="text-[9.5px] text-zinc-600">Sewa Perlengkapan Outdoor</p>
            <p class="text-[9.5px] text-zinc-500">Bukti Transaksi Penyewaan</p>
        </div>

        <hr class="struk-garis">

        {{-- Info Kode & Waktu --}}
        <div class="space-y-0.5 text-[10px]">
            <div class="flex justify-between gap-2">
                <span class="text-zinc-500">Kode</span>
                <span class="font-semibold text-right">{{ $penyewaan->kode_booking }}</span>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-zinc-500">Waktu</span>
                <span class="tabular-nums text-right">{{ $penyewaan->created_at->format('d/m/Y H:i') }}</span>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-zinc-500">Tipe</span>
                <span class="text-right">{{ $penyewaan->is_offline ? 'Walk-in Toko' : 'Online' }}</span>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-zinc-500">Petugas</span>
                <span class="text-right truncate">{{ $namaPetugas }}</span>
            </div>
        </div>

        <hr class="struk-garis">

        {{-- Info Penyewa & Jadwal --}}
        <div class="space-y-0.5 text-[10px]">
            <p class="font-semibold">{{ $penyewaan->pelanggan->nama_lengkap }}</p>
            <p class="tabular-nums text-zinc-600">HP: {{ $penyewaan->pelanggan->no_hp ?? '-' }}</p>
            <p class="tabular-nums text-zinc-600">NIK: {{ $penyewaan->pelanggan->nik ?? '-' }}</p>
            <p class="text-zinc-600">Jaminan: {{ \App\Models\Penyewaan::LABEL_STATUS[$penyewaan->status_jaminan_ktp] ?? $penyewaan->status_jaminan_ktp }}</p>
            <p class="pt-0.5 tabular-nums">
                Sewa: {{ $penyewaan->tanggal_sewa->format('d/m/y') }} - {{ $penyewaan->tanggal_kembali->format('d/m/y') }} ({{ $durasiHari }} hr)
            </p>
            <p>Status: <span class="font-semibold">{{ \App\Models\Penyewaan::LABEL_STATUS[$penyewaan->status_sewa] ?? $penyewaan->status_sewa }}</span></p>
            @if ($penyewaan->pickup_at)
                <p class="tabular-nums text-zinc-600">Ambil: {{ $penyewaan->pickup_at->format('d/m/y H:i') }}</p>
            @endif
        </div>

        <hr class="struk-garis">

        {{-- Daftar Perlengkapan (Format Struk Kasir) --}}
        <div class="space-y-1.5 text-[10px]">
            <div class="flex justify-between font-semibold uppercase text-zinc-500">
                <span>Item</span>
                <span>Subtotal</span>
            </div>
            @foreach ($penyewaan->detailPenyewaan as $detail)
                <div>
                    <p class="font-semibold leading-tight break-words">{{ $detail->alat->nama_alat ?? '-' }}</p>
                    <div class="flex justify-between gap-2 tabular-nums text-zinc-600">
                        <span>{{ $detail->jumlah }} x @rupiah($detail->harga_satuan) x {{ $durasiHari }}hr</span>
                        <span class="font-semibold text-zinc-900 shrink-0">@rupiah($detail->subtotal)</span>
                    </div>
                </div>
            @endforeach
        </div>

        <hr class="struk-garis">

        {{-- Rincian Pembayaran --}}
        <div class="space-y-0.5 text-[10px]">
            <div class="flex justify-between gap-2">
                <span class="text-zinc-600">Metode</span>
                <span class="text-right font-medium">{{ $penyewaan->paymentMethod?->name ?? 'Transfer' }}</span>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-zinc-600">Skema</span>
                <span class="text-right font-medium">{{ $adalahDp ? 'DP (Uang Muka)' : 'Lunas' }}</span>
            </div>
            <div class="flex justify-between gap-2 pt-0.5">
                <span class="text-zinc-700 font-semibold">Total Sewa</span>
                <span class="font-bold tabular-nums">@rupiah($penyewaan->total_harga)</span>
            </div>
            @if ($adalahDp)
                <div class="flex justify-between gap-2">
                    <span class="text-zinc-600">DP Awal</span>
                    <span class="tabular-nums">@rupiah($penyewaan->nominalDpAwal())</span>
                </div>
            @endif
            <div class="flex justify-between gap-2">
                <span class="text-zinc-600">Sudah Bayar</span>
                <span class="font-semibold tabular-nums">@rupiah($penyewaan->jumlah_dibayar)</span>
            </div>
            <div class="flex justify-between gap-2 font-bold">
                <span>Sisa Tagihan</span>
                <span class="tabular-nums">@rupiah($sisaBayar)</span>
            </div>
        </div>

        @if ($penyewaan->settled_at)
            <hr class="struk-garis">
            <div class="space-y-0.5 text-[9.5px]">
                <p class="font-semibold uppercase">Pelunasan DP</p>
                <p>Metode: {{ $penyewaan->settlement_method }}</p>
                <p class="tabular-nums">Waktu: {{ $penyewaan->settled_at->format('d/m/Y H:i') }}</p>
                <p>Oleh: {{ $penyewaan->settledBy?->nama_lengkap ?? '-' }}</p>
                @if ($penyewaan->settlement_note)
                    <p>Catatan: {{ $penyewaan->settlement_note }}</p>
                @endif
            </div>
        @endif

        <hr class="struk-garis">

        {{-- Footer Struk --}}
        <div class="pt-1 text-center text-[9.5px] text-zinc-600">
            <p>Simpan struk ini sebagai bukti sewa.</p>
            <p>Kembalikan alat tepat waktu &amp; lengkap.</p>
            <p class="mt-1 font-semibold text-zinc-800">Terima Kasih</p>
        </div>
    </article>

    {{-- Lampiran bukti pembayaran hanya untuk pratinjau layar (tidak ikut tercetak di kertas 58mm) --}}
    @if ($penyewaan->bukti_bayar || $penyewaan->settlement_proof)
        <section class="no-print mt-6 rounded-xl border border-zinc-200 bg-white p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Lampiran Bukti (Hanya Layar)</p>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                @if ($penyewaan->bukti_bayar)
                    <div class="rounded-lg border border-zinc-200 p-2.5">
                        <p class="mb-1.5 text-[11px] font-medium text-zinc-500">{{ $adalahDp ? 'Bukti DP Awal' : 'Bukti Pembayaran' }}</p>
                        <img src="{{ asset('storage/'.$penyewaan->bukti_bayar) }}" alt="Bukti Awal" class="h-24 w-full rounded bg-zinc-50 object-contain">
                    </div>
                @endif
                @if ($penyewaan->settlement_proof)
                    <div class="rounded-lg border border-zinc-200 p-2.5">
                        <p class="mb-1.5 text-[11px] font-medium text-zinc-500">Bukti Pelunasan DP</p>
                        <img src="{{ asset('storage/'.$penyewaan->settlement_proof) }}" alt="Bukti Pelunasan" class="h-24 w-full rounded bg-zinc-50 object-contain">
                    </div>
                @endif
            </div>
        </section>
    @endif
</div>
</body>
</html>