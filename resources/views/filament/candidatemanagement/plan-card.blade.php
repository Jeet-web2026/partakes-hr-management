@php
$planName = data_get($company, 'plan_name', 'Basic'); // adjust key
$expiresAt = data_get($company, 'plan_expires_at'); // adjust key
$expires = $expiresAt ? \Illuminate\Support\Carbon::parse($expiresAt)->format('jS M Y') : null;
@endphp

<div class="px-4 py-4 mt-auto bg-[#121C2E] border-r border-gray-600" x-show="$store.sidebar.isOpen" x-cloak>
    <a href="#" class="flex items-center gap-3 rounded-xl bg-white/5 px-3 py-3 transition hover:bg-white/10">
        <x-heroicon-o-shield-check class="h-6 w-6 text-blue-400" />
        <div class="min-w-0 flex-1">
            <div class="text-sm font-semibold text-white">{{ $planName }} Plan</div>
            @if ($expires)
            <div class="text-xs text-gray-400">Expires {{ $expires }}</div>
            @endif
        </div>
        <x-heroicon-o-chevron-right class="h-4 w-4 text-gray-500" />
    </a>
</div>