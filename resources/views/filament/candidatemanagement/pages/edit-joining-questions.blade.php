<x-filament-panels::page>
    <style>
        .ep-wrap {
            max-width: 64rem;
            margin: 0 auto;
            width: 100%;
            padding: 2rem 1.5rem;
        }

        .ep-muted {
            color: #94a3b8;
        }

        .figma-button-primary {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            background-color: #2563eb;
            color: #fff;
            font-size: .875rem;
            font-weight: 600;
            border-radius: .375rem;
            padding: .6rem 1.25rem;
        }

        .figma-button-primary:hover {
            background-color: #1d4ed8;
        }

        .figma-button-primary:disabled {
            opacity: .5;
        }

        .dark .fi-input-wrp {
            background-color: #0b1220;
            border-radius: .5rem;
        }

        .dark .fi-input-wrp:not(.fi-invalid) {
            box-shadow: 0 0 0 1px #242a37;
        }

        .dark .fi-input-wrp:not(.fi-invalid):focus-within {
            box-shadow: 0 0 0 2px #3c83f6;
        }

        .dark .fi-input,
        .dark .fi-select-input-btn {
            color: #fff;
            color-scheme: dark;
        }

        .dark .fi-fo-field-label-content {
            color: #cbd5e1;
        }

        .dark .fi-dropdown-panel {
            background-color: #0f172b;
            box-shadow: 0 0 0 1px #272f41, 0 10px 25px rgb(0 0 0 / .4);
        }

        .dark .fi-fieldset {
            border-color: #272f41;
        }

        .dark .fi-fieldset legend {
            color: #cbd5e1;
        }

        /* Tabs */
        .dark .fi-sc-tabs.fi-contained {
            background-color: #111a2b;
            box-shadow: 0 0 0 1px #272f41;
        }

        .dark .fi-tabs.fi-contained {
            border-color: #272f41;
        }

        .dark .fi-tabs-item.fi-active {
            background-color: #1b2740;
        }

        .dark .fi-tabs-item.fi-active .fi-tabs-item-label {
            color: #60a5fa;
        }

        /* Action bar stays in reach on long tabs */
        .ep-actions {
            position: sticky;
            bottom: 0;
            z-index: 10;
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: .75rem;
            padding: 1rem;
            background-color: #fff;
            border-radius: 15px;
        }

        .dark .ep-actions {
            background-color: #0b1220;
        }
    </style>

    <x-secondary-header
        :backurl="\App\Filament\Candidatemanagement\Pages\JoiningQuestions::getUrl()"
        :companyInformation="$this->selectedCompany"
        :userData="session('partake_user_data')"
        title="Joining Questions"
        backurlforSettings="https://partakers.in/dashboard" />

    <div class="ep-wrap">
        <x-globalresponse />

        {{-- Employee --}}
        <div class="mb-6">
            <h1 class="text-xl font-semibold">{{ $this->application->full_name }}</h1>
            @if ($updatedOn)
            <p class="ep-muted mt-1 text-sm">
                Last updated:
                {{ \Carbon\Carbon::parse($updatedOn)->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST
            </p>
            @endif
        </div>

        {{-- Active tab is kept in the URL hash, e.g. #separation --}}
        <form wire:submit="save" wire:key="joining-form" class="space-y-6"
            x-data="{
                restored: false,
                submittedTab: '',
                tabs() {
                    return [...this.$root.querySelectorAll('[role=tablist] > [role=tab]')]
                },
                slug(tab) {
                    return tab.dataset.tabKey.split('::')[0]
                },
                select(slug) {
                    this.tabs().find((tab) => this.slug(tab) === slug)?.click()
                },
                sync() {
                    const tabs = this.tabs()
                    const selected = tabs.findIndex((tab) => tab.getAttribute('aria-selected') === 'true')

                    if (selected < 0) return // tabs not initialised yet

                    if (! this.restored) { // first load: open the tab named in the hash
                        this.restored = true
                        const wanted = tabs.findIndex((tab) => '#' + this.slug(tab) === window.location.hash)

                        if (wanted >= 0 && wanted !== selected) {
                            tabs[wanted].click()
                            return
                        }
                    }

                    history.replaceState(history.state, '', '#' + this.slug(tabs[selected]))
                },
                init() {
                    new MutationObserver(() => this.sync()).observe(this.$root, {
                        subtree: true,
                        childList: true,
                        attributes: true,
                        attributeFilter: ['aria-selected'],
                    })
                    this.$nextTick(() => this.sync())
                },
            }"
            x-on:submit="submittedTab = window.location.hash.slice(1)"
            x-on:joining-saved.window="setTimeout(() => select(submittedTab))"
            x-on:hashchange.window="select(window.location.hash.slice(1))">
            {{ $this->form }}

            <div class="ep-actions">
                <div class="flex gap-3">
                    <x-filament::button color="gray" tag="a"
                        :href="\App\Filament\Candidatemanagement\Pages\JoiningQuestions::getUrl()">
                        Cancel
                    </x-filament::button>
                    <button type="submit" class="figma-button-primary" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save"><i class="bi bi-check2-circle"></i> Save all</span>
                        <span wire:loading wire:target="save">Saving...</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/4.0.0/jquery.min.js"></script>
    <script src="{{ asset('assets/header-functionality.js') }}"></script>
    <script src="{{ asset('assets/common.js') }}"></script>
</x-filament-panels::page>