@props(['status'])

@php
    // Tahapan alur penyewaan
    $daftarTahap = ['menunggu_acc' => 'Menunggu ACC', 'siap_diambil' => 'Siap Diambil', 'sedang_disewa' => 'Disewa', 'selesai' => 'Selesai'];
    $urutanAktif = array_search($status, array_keys($daftarTahap), true);
@endphp

@if ($urutanAktif === false)
    <div class="flex items-center gap-2 rounded-2xl border border-[#B3261E]/15 bg-[#FDEEEC] px-3.5 py-2.5 text-sm font-medium text-[#8C1D18]">
        <x-ikon nama="silang" kelas="h-4 w-4 shrink-0" />
        Pesanan {{ strtolower(\App\Models\Penyewaan::LABEL_STATUS[$status] ?? $status) }}
    </div>
@else
    <ol class="flex w-full items-start justify-between">
        @foreach (array_values($daftarTahap) as $urutan => $labelTahap)
            <li @class(['flex min-w-0 items-center', 'flex-1' => ! $loop->last])>
                <div class="flex min-w-0 flex-col items-center gap-1.5">
                    <span @class([
                        'flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold tabular-nums sm:h-7 sm:w-7 sm:text-xs',
                        'bg-[#14532D] text-white' => $urutan < $urutanAktif || $status === 'selesai',
                        'border-2 border-[#14532D] bg-[#EAF5EE] text-[#14532D]' => $urutan === $urutanAktif && $status !== 'selesai',
                        'border border-[#D5E2D9] bg-[#F4F7F3] text-[#7A8F82]' => $urutan > $urutanAktif,
                    ])>
                        @if ($urutan < $urutanAktif || $status === 'selesai')
                            <x-ikon nama="cek" kelas="h-3.5 w-3.5" />
                        @else
                            {{ $urutan + 1 }}
                        @endif
                    </span>
                    <span @class(['max-w-[68px] text-center text-[10px] leading-tight font-medium sm:max-w-none sm:text-[11px]', 'text-[#102A1B]' => $urutan <= $urutanAktif, 'text-[#7A8F82]' => $urutan > $urutanAktif])>{{ $labelTahap }}</span>
                </div>
                @unless ($loop->last)
                    <span @class(['mx-1 mb-5 h-0.5 flex-1 rounded-full sm:mx-2', 'bg-[#14532D]' => $urutan < $urutanAktif, 'bg-[#DCE7DF]' => $urutan >= $urutanAktif])></span>
                @endunless
            </li>
        @endforeach
    </ol>
@endif
