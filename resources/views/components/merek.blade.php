@props(['terang' => false, 'dinamis' => false])

{{-- Alias kompatibel menuju komponen logo terpusat RimbaCamp --}}
<x-brand-logo variant="horizontal" :terang="$terang" :dinamis="$dinamis" {{ $attributes }} />
