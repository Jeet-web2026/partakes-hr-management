@props([
'companyInformation' => null,
'userData' => null,
'backurl' => '',
'title' => '',
'backurlforSettings' => ''
])

@php
$userUin = session('partaker_user_uin');

$companyInformation = $companyInformation
    ?? ($userUin ? app(\App\Services\AgreementService::class)->getCompanyInformation($userUin) : []);
$companies = collect(is_iterable($companyInformation) ? $companyInformation : []);

$userData = $userData ?? session('partaker_user_data', []);
$userData = is_array($userData) ? $userData : [];

$selectedUin = session('selected_orga_uin');

$selected = $companies->first(fn ($info) => (string) $info->Orga_UIN === (string) $selectedUin)
    ?? ($companies->count() === 1 ? $companies->first() : null);
@endphp


<header class="w-full">
    <div class="mx-auto flex gap-3 items-center justify-between py-4 relative">
        <div class="flex flex-row relative items-center">
            <div class="flex flex-wrap gap-2 items-center">
                <i
                    class="cursor-pointer hidden lg:block text-2xl"
                    x-bind:class="$store.sidebar.isOpen ? 'ri-menu-line' : 'ri-menu-line'"
                    x-on:click="$store.sidebar.isOpen = !$store.sidebar.isOpen"></i>
                <div class="relative" data-menu>
                    <button type="button" data-menu-toggle="companyMenu"
                        class="flex items-center gap-2 rounded-md hover:bg-white/10 transition px-2 py-1">
                        <span class="text-left">
                            <span class="block text-lg font-semibold" id="companyName">{{ $selected?->organisation?->Orga_Name ?? 'Select company' }}</span>
                            <span class="block text-xs text-muted-foreground">{{ $userData['User_Name'] ?? '' }}</span>
                        </span>
                    </button>

                    <div id="companyMenu" class="hidden absolute lg:left-0 mt-2 w-56 rounded-md border border-white/10 bg-card shadow-xl z-30 py-1">
                        <div class="px-3 py-1.5 text-xs font-semibold text-muted-foreground">Switch company</div>
                        <div class="border-t border-white/10 my-1"></div>
                        <!-- Companies -->
                        @forelse($companies as $info)
                        @php $isSelected = $selected && (string) $info->Orga_UIN === (string) $selected->Orga_UIN; @endphp
                        <form method="POST" action="{{ route('select-organisation') }}">
                            @csrf
                            <input type="hidden" name="Orga_UIN" value="{{ $info->Orga_UIN }}">
                            <button type="submit"
                                @disabled($isSelected)
                                data-company="{{ $info->organisation?->Orga_Name }}"
                                data-company-id="{{ $info->Orga_UIN }}"
                                class="company-item flex w-full items-center justify-between px-3 py-1.5 text-sm hover:bg-white/5">
                                <span>{{ $info->organisation?->Orga_Name }}</span>

                                <svg
                                    class="check-icon {{ $isSelected ? 'text-primary' : 'hidden' }}"
                                    xmlns="http://www.w3.org/2000/svg"
                                    width="16"
                                    height="16"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>
                            </button>
                        </form>
                        @empty
                        <p class="px-3 py-1.5 text-sm text-muted-foreground">No Company Details found.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>


        <div class="flex flex-col items-end gap-2">

            <!-- Settings menu -->
            <div class="relative flex flex-row items-center order-first lg:order-none" x-data="{ open: false }" @click.outside="open = false">
                <button
                    type="button"
                    @click="open = !open"
                    class="inline-flex items-center justify-center h-9 w-9 rounded-md hover:bg-white/10 transition"
                    aria-label="Menu">
                    <i class="ri-more-2-fill text-lg"></i>
                </button>

                <div
                    x-show="open"
                    x-cloak
                    x-transition
                    class="absolute right-0 top-[50px] mt-8 lg:mt-2 w-40 rounded-md border border-white/10 bg-card shadow-xl z-50 py-1">
                    @unless (request()->is('dashboard', 'dashboard/*', 'candidate-management', 'candidate-management/*', 'employee-posting', 'employee-posting/*', 'joining-questions', 'joining-questions/*'))
                    <a
                        href="/dashboard"
                        class="flex items-center gap-2 px-3 py-2 text-sm text-white/80 hover:text-white hover:bg-white/10 transition">
                        <i class="ri-dashboard-line"></i>
                        Dashboard
                    </a>
                    @endunless

                    <a
                        href="{{ $backurlforSettings }}"
                        class="flex items-center gap-2 px-3 py-2 text-sm text-white/80 hover:text-white hover:bg-white/10 transition">
                        <i class="ri-home-9-line"></i>
                        Home
                    </a>

                    <button type="button"
                        onclick="document.getElementById('settingsChooser').showModal()"
                        class="flex w-full items-center gap-2 px-3 py-2 text-sm text-white/80 hover:text-white hover:bg-white/10 transition">
                        <i class="bi bi-gear"></i>
                        Settings
                    </button>
                </div>
            </div>
        </div>
    </div>
    <x-settings-chooser-modal />
</header>