@props([
    'variant' => 'horizontal',
    'terang' => false,
    'dinamis' => false,
])

@if ($variant === 'mark')
    <img
        src="{{ asset('images/logo-rimbacamp-mark.png') }}"
        alt="Logo RimbaCamp"
        width="556"
        height="216"
        decoding="async"
        {{ $attributes->class([
            'h-6 w-auto shrink-0 object-contain',
            'merek-dinamis-ikon' => $dinamis,
            'brightness-110 drop-shadow-[0_2px_8px_rgba(0,0,0,0.45)]' => ! $dinamis && $terang,
        ]) }}
    >
@elseif ($variant === 'full')
    <img
        src="{{ asset($terang ? 'images/logo-rimbacamp-full.png' : 'images/logo-rimbacamp-full-gelap.png') }}"
        alt="RimbaCamp — Penyewaan Alat Camping"
        width="560"
        height="364"
        decoding="async"
        {{ $attributes->class([
            'h-16 w-auto max-w-full shrink-0 object-contain sm:h-20',
            'drop-shadow-[0_6px_18px_rgba(0,0,0,0.4)]' => $terang,
        ]) }}
    >
@else
    <span {{ $attributes->class(['inline-flex items-center gap-2.5']) }}>
        <img
            src="{{ asset('images/logo-rimbacamp-mark.png') }}"
            alt="Logo RimbaCamp"
            width="556"
            height="216"
            decoding="async"
            @class([
                'h-7 w-auto shrink-0 object-contain sm:h-8',
                'merek-dinamis-ikon' => $dinamis,
                'brightness-110 drop-shadow-[0_2px_8px_rgba(0,0,0,0.45)]' => ! $dinamis && $terang,
            ])
        >
        <span @class([
            'text-[16px] font-semibold tracking-tight',
            'merek-dinamis-teks' => $dinamis,
            'text-white' => ! $dinamis && $terang,
            'text-stone-900' => ! $dinamis && ! $terang,
        ])>RimbaCamp</span>
    </span>
@endif
