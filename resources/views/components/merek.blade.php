@props(['terang' => false])

{{-- Logo resmi RimbaCamp --}}
<span class="inline-flex items-center gap-2.5">
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 64 64"
        fill="none"
        aria-hidden="true"
        @class(['h-6 w-6 shrink-0', 'text-white' => $terang, 'text-[#14532D]' => ! $terang])
    >
        <path d="M32 9L8 53H56L32 9Z" stroke="currentColor" stroke-width="5.2" stroke-linecap="round" stroke-linejoin="round" />
        <path d="M32 9V53" stroke="currentColor" stroke-width="4.8" stroke-linecap="round" />
        <path d="M20.5 53L32 32.5L43.5 53" stroke="currentColor" stroke-width="4.8" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
    <span @class(['text-[16px] font-semibold tracking-tight', 'text-white' => $terang, 'text-zinc-900' => ! $terang])>RimbaCamp</span>
</span>
