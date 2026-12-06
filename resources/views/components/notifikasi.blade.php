@props(['sembunyikanValidasi' => false])

@php
    $daftarToast = [];
    $pesanTercatat = [];

    $tambahToast = function (string $tipe, ?string $pesan, string $judul = '') use (&$daftarToast, &$pesanTercatat): void {
        if (! filled($pesan)) {
            return;
        }

        $kunci = $tipe.'|'.trim($pesan);
        if (isset($pesanTercatat[$kunci])) {
            return;
        }

        $pesanTercatat[$kunci] = true;
        $daftarToast[] = [
            'tipe' => $tipe,
            'judul' => $judul,
            'pesan' => $pesan,
            'daftar' => [],
        ];
    };

    $tambahToast('success', session('sukses'));
    $tambahToast('success', session('success'));
    $tambahToast('success', session('status'));

    $tambahToast('warning', session('warning'));
    $tambahToast('warning', session('peringatan'));
    $tambahToast('warning', session('info'));

    $tambahToast('error', session('galat'));
    $tambahToast('error', session('error'));

    if (! $sembunyikanValidasi && $errors->any()) {
        $daftarToast[] = [
            'tipe' => 'error',
            'judul' => 'Periksa kembali isian Anda',
            'pesan' => '',
            'daftar' => $errors->all(),
        ];
    }
@endphp

{{-- Unified Floating Liquid-Glass Toast Stack (Flash Sesi + AJAX Toast) --}}
<div
    id="m3-toast-container"
    aria-live="polite"
    aria-atomic="false"
    class="pointer-events-none fixed inset-x-4 top-20 z-[70] flex flex-col gap-2.5 sm:inset-x-auto sm:right-6 sm:top-24 sm:w-full sm:max-w-sm"
>
    @foreach ($daftarToast as $toast)
        @php
            $tipe = $toast['tipe'];
            $ikon = match ($tipe) {
                'error' => 'peringatan',
                'warning' => 'info',
                default => 'cek-lingkaran',
            };
            $kelasIkon = match ($tipe) {
                'error' => 'bg-rose-500/10 text-rose-700',
                'warning' => 'bg-amber-500/10 text-amber-800',
                default => 'bg-emerald-900/10 text-emerald-800',
            };
        @endphp
        <div
            data-toast-item
            data-toast-duration="4500"
            role="{{ $tipe === 'error' ? 'alert' : 'status' }}"
            class="m3-toast-enter pointer-events-auto flex transform-gpu items-start gap-3 rounded-2xl border border-stone-900/[0.08] bg-white/90 px-4 py-3.5 text-stone-900 shadow-[0_12px_32px_rgba(15,23,42,0.12)] backdrop-blur-xl backdrop-saturate-150 transition-[opacity,transform] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
        >
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl {{ $kelasIkon }}" aria-hidden="true">
                <x-ikon :nama="$ikon" kelas="h-4 w-4" />
            </span>

            <div class="min-w-0 flex-1 pt-0.5">
                @if (filled($toast['judul']))
                    <p class="text-xs font-semibold leading-snug text-stone-900">{{ $toast['judul'] }}</p>
                @endif

                @if (filled($toast['pesan']))
                    <p @class([
                        'text-[13px] leading-relaxed',
                        'mt-0.5 text-stone-600' => filled($toast['judul']),
                        'font-medium text-stone-800' => ! filled($toast['judul']),
                    ])>{{ $toast['pesan'] }}</p>
                @endif

                @if (! empty($toast['daftar']))
                    <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs leading-relaxed text-rose-700">
                        @foreach ($toast['daftar'] as $pesanGalat)
                            <li>{{ $pesanGalat }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <button
                type="button"
                data-toast-close
                aria-label="Tutup notifikasi"
                class="-mr-1 -mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-stone-400 transition-colors duration-200 hover:bg-stone-900/[0.06] hover:text-stone-700"
            >
                <x-ikon nama="silang" kelas="h-3.5 w-3.5" />
            </button>
        </div>
    @endforeach
</div>
