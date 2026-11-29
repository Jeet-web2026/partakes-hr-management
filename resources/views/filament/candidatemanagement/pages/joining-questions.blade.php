<x-filament-panels::page>
    @php
    $columns = [
    'employee' => 'Employee',
    'branchOffice' => \App\Models\EmplPosting::LOOKUPS['branchOffice'][0],
    'designation' => \App\Models\EmplPosting::LOOKUPS['designation'][0],
    'department' => \App\Models\EmplPosting::LOOKUPS['department'][0],
    'Strt_Dt' => 'Effective Date',
    'qa' => 'Joining Q&A',
    ];
    $defaults = array_keys($columns);
    $total = $this->totalQuestions;
    $counts = $this->answerCounts;
    $btn = 'pt-btn inline-flex h-9 items-center justify-center gap-2 px-3 text-sm transition';

    $cell = function ($application, string $key) use ($total, $counts) {
    $posting = $application->posting;

    return match ($key) {
    'employee' => $application->full_name ?: '-',
    'Strt_Dt' => $posting?->Strt_Dt?->format('d M Y') ?? '-',
    'qa' => ($counts[$application->Aply_UIN] ?? 0) . ' / ' . $total,
    default => $posting?->{$key}?->getAttribute(\App\Models\EmplPosting::LOOKUPS[$key][1]) ?: '-',
    };
    };
    @endphp

    <style>
        .dark .pt-input {
            background-color: #0b1220;
            border: 1px solid #242a37;
            border-radius: .5rem;
            color: #fff;
            color-scheme: dark;
        }

        .dark .pt-input:focus {
            outline: none;
            border-color: #3c83f6;
            box-shadow: 0 0 0 1px #3c83f6;
        }

        .dark .pt-btn {
            background-color: #0f172b;
            border: 1px solid #272f41;
            border-radius: .5rem;
            color: #fff;
        }

        .dark .pt-btn:hover:not(:disabled) {
            background-color: #111a2b;
            border-color: #3c83f6;
        }

        .dark .pt-panel {
            background-color: #0f172b;
            border: 1px solid #272f41;
            border-radius: .5rem;
            color: #cbd5e1;
        }

        .dark .pt-card {
            background-color: #111a2b;
            border: 1px solid #272f41;
            color: #fff;
        }

        .dark .pt-title {
            color: #60a5fa;
            border-bottom: 1px solid #272f41;
            text-transform: uppercase;
            letter-spacing: .05em;
        }

        .dark .pt-head {
            background-color: #111a2b;
            border-bottom: 1px solid #272f41;
            color: #cbd5e1;
        }

        .dark .pt-row {
            border-bottom: 1px solid #272f41;
        }

        .dark .pt-row:hover,
        .dark .pt-option:hover {
            background-color: rgb(255 255 255 / .05);
        }

        .dark .pt-muted {
            color: #cbd5e1;
        }

        /* Edit modal */
        .dark .fi-modal-window {
            background-color: #111a2b;
            box-shadow: 0 0 0 1px #272f41;
        }

        .dark .fi-modal-header {
            border-bottom: 1px solid #272f41;
            padding-bottom: 1.25rem;
        }

        .dark .fi-modal-footer {
            border-top: 1px solid #272f41;
            padding-top: 1.25rem;
        }

        .dark .fi-modal-heading {
            color: #60a5fa;
            text-transform: uppercase;
            letter-spacing: .05em;
        }

        .dark .fi-fo-field-label-content {
            color: #cbd5e1;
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

        /* 3-dots and select dropdowns */
        .dark .fi-dropdown-panel {
            background-color: #0f172b;
            box-shadow: 0 0 0 1px #272f41, 0 10px 25px rgb(0 0 0 / .4);
        }

        .dark .fi-dropdown-list-item:hover,
        .dark .fi-select-input-option:hover {
            background-color: rgb(255 255 255 / .05);
        }

        .dark .fi-dropdown-list-item-label,
        .dark .fi-dropdown-list-item .fi-icon {
            color: #fff;
        }
    </style>

    <div class="mt-8" x-data="{ cols: @js($defaults) }">
        {{-- Toolbar --}}
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <span class="pt-muted hidden sm:inline text-sm">Rows</span>
                <select wire:model.live.number="perPage" class="pt-input h-9 w-[90px] px-2 text-sm">
                    <option value="50">50</option>
                    <option value="100">100</option>
                    <option value="250">250</option>
                </select>

                <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search employees…"
                    class="pt-input h-9 w-[220px] lg:w-[350px] px-3 text-sm">
            </div>

            {{-- Columns --}}
            <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                <button type="button" @click="open = !open" class="{{ $btn }}" title="Show columns">
                    <i class="bi bi-window-plus"></i>
                </button>

                <div x-show="open" x-cloak class="pt-panel absolute right-0 z-50 mt-2 max-h-96 w-60 overflow-y-auto p-1 shadow-xl">
                    <div class="pt-title mb-1 px-2 py-2 text-xs font-semibold">Show columns</div>
                    @foreach ($columns as $key => $label)
                    <label class="pt-option flex cursor-pointer items-center gap-2 rounded px-2 py-1.5 text-sm">
                        <input type="checkbox" value="{{ $key }}" x-model="cols" style="accent-color: #3c83f6">
                        {{ $label }}
                    </label>
                    @endforeach
                </div>
            </div>
        </div>

        <x-globalresponse />

        {{-- Desktop Table --}}
        <div class="pt-card hidden overflow-x-auto rounded-xl lg:block">
            <table class="w-full text-sm">
                <thead>
                    <tr class="pt-head text-left text-xs font-semibold uppercase tracking-wider">
                        @foreach ($columns as $key => $label)
                        <th x-show="cols.includes('{{ $key }}')" x-cloak class="px-5 py-3">{{ $label }}</th>
                        @endforeach
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->applications as $application)
                    <tr wire:key="row-{{ $application->Aply_UIN }}" class="pt-row">
                        @foreach ($columns as $key => $label)
                        <td x-show="cols.includes('{{ $key }}')" x-cloak class="px-5 py-3">
                            {{ $cell($application, $key) }}
                        </td>
                        @endforeach
                        <td class="px-5 py-3 text-right">
                            <x-filament::dropdown placement="bottom-end" teleport>
                                <x-slot name="trigger">
                                    <x-filament::icon-button icon="heroicon-m-ellipsis-vertical" label="Actions" color="gray" />
                                </x-slot>
                                <x-filament::dropdown.list>
                                    <x-filament::dropdown.list.item icon="heroicon-m-pencil-square" x-on:click="close"
                                        wire:click="mountAction('editJoining', { application: {{ (int) $application->Aply_UIN }} })">
                                        Edit
                                    </x-filament::dropdown.list.item>
                                </x-filament::dropdown.list>
                            </x-filament::dropdown>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ count($columns) + 1 }}" class="pt-muted px-5 py-8 text-center">No verified employees found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Cards --}}
        <div class="space-y-3 lg:hidden">
            @forelse ($this->applications as $application)
            <div wire:key="card-{{ $application->Aply_UIN }}" class="pt-card rounded-xl p-4 text-sm">
                <div class="flex justify-end">
                    <x-filament::dropdown placement="bottom-end" teleport>
                        <x-slot name="trigger">
                            <x-filament::icon-button icon="heroicon-m-ellipsis-vertical" label="Actions" color="gray" />
                        </x-slot>
                        <x-filament::dropdown.list>
                            <x-filament::dropdown.list.item icon="heroicon-m-pencil-square" x-on:click="close"
                                wire:click="mountAction('editJoining', { application: {{ (int) $application->Aply_UIN }} })">
                                Edit
                            </x-filament::dropdown.list.item>
                        </x-filament::dropdown.list>
                    </x-filament::dropdown>
                </div>
                @foreach ($columns as $key => $label)
                <div x-show="cols.includes('{{ $key }}')" x-cloak class="flex justify-between gap-4 py-1">
                    <span class="pt-muted">{{ $label }}</span>
                    <span class="text-right">{{ $cell($application, $key) }}</span>
                </div>
                @endforeach
            </div>
            @empty
            <p class="pt-muted py-8 text-center text-sm">No verified employees found.</p>
            @endforelse
        </div>

        {{-- Pagination --}}
        <div class="pt-muted mt-4 flex items-center justify-between text-xs">
            <span>
                Showing {{ $this->applications->firstItem() ?? 0 }} to {{ $this->applications->lastItem() ?? 0 }}
                of {{ $this->applications->total() }} entries
            </span>
            <div class="flex items-center gap-2">
                <button type="button" wire:click="previousPage" @disabled($this->applications->onFirstPage())
                    class="{{ $btn }} disabled:opacity-40">Previous</button>
                <span class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg px-3 text-white"
                    style="background-color: #3c83f6">
                    {{ $this->applications->currentPage() }} / {{ $this->applications->lastPage() }}
                </span>
                <button type="button" wire:click="nextPage" @disabled(! $this->applications->hasMorePages())
                    class="{{ $btn }} disabled:opacity-40">Next</button>
            </div>
        </div>
    </div>
</x-filament-panels::page>