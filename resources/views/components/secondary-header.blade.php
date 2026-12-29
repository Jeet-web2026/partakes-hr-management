@props([
'companyInformation' => null,
'userData' => null,
'backurl' => '',
'title' => '',
'backurlforSettings' => ''
])

@php
$selectedUin = session('selected_orga_uin');

// Accept a single record, an array of records, or a collection
$companies = $companyInformation instanceof \Illuminate\Support\Collection || is_array($companyInformation)
    ? collect($companyInformation)
    : collect([$companyInformation])->filter();

$current = $companies->first(
    fn ($info) => (string) data_get($info, 'Orga_UIN') === (string) $selectedUin
) ?? ($companies->count() === 1 ? $companies->first() : null);

$orgaName = data_get($current, 'organisation.Orga_Name')
    ?? data_get($current, 'Orga_Name');

$userName = session('partaker_user_data.User_Name')
    ?? data_get($userData, 'data.0.User_Name', '');
@endphp

<header class="border-b border-white/10 bg-white/[0.03]">
    <div class="mx-auto flex flex-wrap gap-3 max-w-5xl items-center justify-between px-6 py-4 relative">
        <div class="flex flex-wrap gap-2 items-start">
            <div class="relative flex flex-row items-center" data-menu>
                <button type="button" data-menu-toggle="companyMenu"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-full hover:bg-white/10 transition">
                    <!-- building icon -->
                    <i class="cursor-pointer lg:block text-2xl ri-menu-line"></i>
                </button>
                <div id="companyMenu" class="hidden absolute lg:right-0  lg:right-auto mt-2 w-56 rounded-md border border-white/10 bg-card shadow-xl z-30 py-1">
                    <div class="px-3 py-1.5 text-xs font-semibold text-muted-foreground">Current company</div>
                    <div class="border-t border-white/10 my-1"></div>

                    @if ($orgaName)
                    <div class="flex w-full items-center justify-between px-3 py-1.5 text-sm">
                        <span>{{ $orgaName }}</span>

                        <svg
                            class="check-icon text-primary"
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
                    </div>
                    @else
                    <p class="px-3 py-1.5 text-sm text-muted-foreground">No Company Details found.</p>
                    @endif
                </div>
            </div>

            <div>
                <div class="text-lg font-semibold" id="companyName">{{ $orgaName ?? 'No Company' }}</div>
                <p class="text-xs text-muted-foreground">{{ $userName }}</p>
            </div>
        </div>

        <div class="flex flex-col items-end">
            <div class="text-xl font-semibold lg:absolute lg:left-[45%]">{{ $title }}</div>
            <!-- Company switcher -->
            <div class="flex flex-col items-end gap-2 bg-card order-first lg:order-none">
                <div class="text-xl font-semibold lg:absolute lg:left-[45%] hidden">Agreements</div>

                <!-- Settings menu -->
                <div class="relative flex flex-row items-center" data-menu-wrapper>
                    <button
                        type="button"
                        class="menu-toggle-btn inline-flex items-center justify-center h-9 w-9 rounded-md hover:bg-white/10 transition"
                        aria-label="Menu">
                        <i class="ri-more-2-fill text-lg"></i>
                    </button>

                    <div
                        class="menu-dropdown hidden absolute right-0 top-[50px] mt-8 lg:mt-2 w-40 rounded-md border border-white/10 bg-slate-900 shadow-xl z-50 py-1">

                        <a href="{{ request()->is('applications/*')
                            ? '/candidate-management'
                            : (request()->is('settings/*') ? '/dashboard' : $backurl) }}"
                            class="flex items-center gap-2 px-3 py-2 text-sm text-white/80 hover:text-white hover:bg-white/10 transition">
                            <i class="ri-dashboard-line"></i>
                            Dashboard
                        </a>

                        <a href="{{ $backurlforSettings }}"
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
    </div>
    <x-settings-chooser-modal />
</header>