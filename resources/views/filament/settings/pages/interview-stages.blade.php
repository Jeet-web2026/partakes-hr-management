<x-filament-panels::page>
    <main class="mt-8">
        {{-- Flash messages --}}
        <x-globalresponse />

        <h1 class="text-left text-2xl font-semibold">Recruitment Stages</h1>
        <!-- Toolbar -->
        <div class="mb-6 hidden">
            <div class="flex items-center justify-between gap-3">
                <div class="relative w-full">
                    <svg
                        class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground pointer-events-none"
                        xmlns="http://www.w3.org/2000/svg"
                        width="16"
                        height="16"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2">
                        <circle cx="11" cy="11" r="8" />
                        <path d="m21 21-4.3-4.3" />
                    </svg>

                    <input
                        type="text"
                        wire:model.live.debounce.400ms="search"
                        placeholder="Search interview stages…"
                        class="h-9 w-full rounded-md border border-white/10 bg-transparent pl-9 pr-3 text-sm placeholder:text-muted-foreground focus:outline-none focus:ring-1 focus:ring-primary">
                </div>
            </div>
        </div>

        <div class="flex justify-end items-end mb-3">
            <x-feedback-button page="10000013" />
        </div>
        <!-- Table -->
        <div class="rounded-xl border border-white/10 bg-card overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-white/10 bg-white/[0.04] text-left text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                        <th class="px-5 py-3">Stage</th>
                        <th class="px-5 py-3">Stage Name</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($this->stages as $stage)
                    <tr wire:key="stage-{{ $stage->getKey() }}" class="border-b border-white/5 last:border-0 hover:bg-white/[0.03]">
                        <td class="px-5 py-3 whitespace-nowrap">Stage {{ $loop->iteration }}</td>
                        <td class="px-5 py-3">
                            <div>{{ $stage->Stage_Name }}</div>

                            @if ($stage->description !== '')
                            <div class="mt-0.5 text-xs text-muted-foreground">({{ $stage->description }})</div>
                            @endif
                        </td>
                        <td class="px-5 py-3">
                            @if ($stage->status->Stau_Name === 'Active')
                            <span class="inline-flex rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-xs font-medium text-emerald-400">Active</span>
                            @else
                            <span class="inline-flex rounded-full bg-white/10 px-2.5 py-0.5 text-xs font-medium text-muted-foreground">Inactive</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-right">
                            <div x-data="{ open: false }" class="relative inline-block text-left">
                                <button
                                    type="button"
                                    @click="open = !open"
                                    @keydown.escape.window="open = false"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-full hover:bg-white/10 transition"
                                    aria-haspopup="true"
                                    :aria-expanded="open">
                                    <i class="bi bi-three-dots-vertical"></i>
                                </button>

                                <div
                                    x-show="open"
                                    x-cloak
                                    @click.outside="open = false"
                                    x-transition.origin.top.right
                                    class="absolute right-0 z-40 mt-1 w-36 rounded-md border border-white/10 bg-card py-1 shadow-xl">
                                    <button
                                        type="button"
                                        wire:click="openEdit('{{ $stage->getKey() }}', {{ $loop->iteration }})"
                                        @click="open = false"
                                        class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm hover:bg-white/5">
                                        <i class="bi bi-pencil-square"></i> Edit
                                    </button>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="px-5 py-10 text-center text-muted-foreground">No interview stages found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </main>

    {{-- Edit modal --}}
    @if ($editingId)
    <div
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4"
        wire:keydown.escape.window="closeEdit">
        <div class="w-full max-w-md rounded-xl border border-white/10 bg-card p-5 shadow-xl">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-base font-semibold">Edit interview stage</h3>
                <button type="button" wire:click="closeEdit"
                    class="h-8 w-8 rounded-full hover:bg-white/10 flex items-center justify-center">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <form wire:submit="save" class="space-y-4">
                <div>
                    <label class="mb-1 block text-sm font-medium">Stage Name</label>
                    <input
                        type="text"
                        wire:model="editName"
                        maxlength="100"
                        class="h-10 w-full rounded-md border border-white/10 bg-transparent px-3 text-sm focus:outline-none focus:ring-1 focus:ring-primary" readonly>
                    @error('editName')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="editDescription" class="mb-1 block text-sm font-medium">Description</label>
                    <textarea
                        id="editDescription"
                        wire:model="editDescription"
                        rows="3"
                        disabled
                        class="w-full resize-none rounded-md border border-white/10 bg-white/5 px-3 py-2 text-sm text-muted-foreground cursor-not-allowed"></textarea>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium">Status</label>
                    <select
                        wire:model="editStatus"
                        class="h-10 w-full rounded-md border border-white/10 bg-transparent px-3 text-sm text-white focus:outline-none">
                        <option value="100201" class="bg-slate-800">Active</option>
                        <option value="100202" class="bg-slate-800">Inactive</option>
                    </select>
                    @error('editStatus')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="closeEdit"
                        class="px-3 py-2 rounded border border-white/10 text-sm hover:bg-white/5">
                        Cancel
                    </button>
                    <button type="submit"
                        class="px-3 py-2 rounded bg-[#3c83f6] text-white text-sm hover:bg-[#3c83f6]/90">
                        Save
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <script>
        var AGREEMENTS_URL = "{{ route('agreements-name.data') }}";
    </script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/4.0.0/jquery.min.js"></script>
    <script src="{{ asset('assets/header-functionality.js') }}"></script>
    <script src="{{ asset('assets/common.js') }}"></script>
</x-filament-panels::page>