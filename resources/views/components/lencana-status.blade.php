@props(['status'])

@php
    // Lencana status pill tonal bergaya Material 3
    $warna = match ($status) {
        'menunggu_acc', 'ditahan_di_toko' => 'border-amber-900/10 bg-[#FEF3DC] text-[#854D0E]',
        'ditolak', 'dibatalkan' => 'border-[#B3261E]/15 bg-[#FDEEEC] text-[#8C1D18]',
        'siap_diambil', 'dikembalikan' => 'border-[#14532D]/15 bg-[#DCF1E3] text-[#14532D]',
        'sedang_disewa' => 'border-[#14532D]/10 bg-[#E6EFE9] text-[#133A22]',
        'selesai' => 'border-stone-900/8 bg-[#EFEFEA] text-[#4E5A52]',
        default => 'border-stone-900/8 bg-[#EFEFEA] text-[#4E5A52]',
    };
@endphp

<span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border px-3 py-1 text-xs font-medium {{ $warna }}">
    <span class="h-1.5 w-1.5 rounded-full bg-current opacity-80"></span>
    {{ \App\Models\Penyewaan::LABEL_STATUS[$status] ?? $status }}
</span>
