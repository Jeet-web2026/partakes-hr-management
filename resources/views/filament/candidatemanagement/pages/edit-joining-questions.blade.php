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

        /* Section blocks: one navy palette (same as the list page cards) */
        .dark .fi-section {
            background-color: #111a2b;
            box-shadow: 0 0 0 1px #272f41;
        }

        .dark .fi-section-header {
            background-color: transparent;
        }

        .dark .fi-section-header-heading {
            color: #60a5fa;
            text-transform: uppercase;
            letter-spacing: .05em;
        }

        .dark .fi-section-content-ctn {
            background-color: transparent;
            border-color: #272f41;
            box-shadow: none;
        }

        .dark .fi-section-content {
            background-color: transparent;
        }

        .dark .fi-fieldset {
            border-color: #272f41;
        }

        .dark .fi-fieldset legend {
            color: #cbd5e1;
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

        <form wire:submit="save" class="space-y-6">
            {{ $this->form }}

            <div class="flex justify-end gap-3">
                <x-filament::button color="gray" tag="a"
                    :href="\App\Filament\Candidatemanagement\Pages\JoiningQuestions::getUrl()">
                    Cancel
                </x-filament::button>
                <button type="submit" class="figma-button-primary" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save"><i class="bi bi-check2-circle"></i> Save</span>
                    <span wire:loading wire:target="save">Saving...</span>
                </button>
            </div>
        </form>
    </div>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/4.0.0/jquery.min.js"></script>
    <script src="{{ asset('assets/header-functionality.js') }}"></script>
    <script src="{{ asset('assets/common.js') }}"></script>
</x-filament-panels::page>