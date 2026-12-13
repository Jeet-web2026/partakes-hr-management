@php
$expiry = filled($plan?->Sbcr_Last_Dt) ? \Illuminate\Support\Carbon::parse($plan->Sbcr_Last_Dt) : null;
$isExpired = $expiry?->isPast() ?? false;
$planName = data_get($plan, 'Plan_Name', 'Basic'); // adjust: your plan name column
@endphp

<div x-data x-show="$store.sidebar.isOpen" x-cloak class=" bg-[#121C2E] border-r border-gray-600 px-4 py-4">
    <a href="{{ $subscriptionUrl }}"
        class="group flex w-full items-center gap-2.5 rounded-lg bg-slate-800/60 px-3 py-2.5 transition-all duration-150 hover:bg-slate-700/60 hover:ring-1 hover:ring-slate-600/50">
        <x-filament::icon icon="heroicon-o-shield-check" class="h-5 w-5 flex-shrink-0 text-blue-400" />

        <div class="min-w-0 flex-1">
            <p class="text-xs font-medium leading-tight text-white transition-colors group-hover:text-blue-300">
                {{ $plan ? $planName . ' Plan' : 'No Active Plan' }}
            </p>
            @if ($expiry)
            <p class="mt-0.5 truncate text-[10px] {{ $isExpired ? 'text-red-400' : 'text-gray-400' }}">
                {{ $isExpired ? 'Expired' : 'Expires' }} {{ $expiry->format('jS M Y') }}
            </p>
            @endif
        </div>

        <x-filament::icon icon="heroicon-o-chevron-right" class="ml-auto h-4 w-4 flex-shrink-0 text-gray-500 transition-colors group-hover:text-white" />
    </a>
</div>