<x-filament-panels::page>
    @php
    $labelCount = count($labels);

    $card = 'rounded-xl border border-white/10 bg-card';
    $th = 'px-5 py-3';
    $td = 'px-5 py-3 align-top';
    $label = 'mb-1 block text-sm font-medium';
    $input = 'h-10 w-full rounded-md border border-white/10 bg-transparent px-3 text-sm focus:outline-none focus:ring-1 focus:ring-primary disabled:cursor-not-allowed disabled:opacity-50 [&>option]:bg-slate-900';
    $hint = 'mt-1 text-xs text-muted-foreground';
    $error = 'mt-1 text-xs text-red-400';
    $btn = 'inline-flex h-9 items-center justify-center gap-2 rounded-md bg-[#3c83f6] px-4 text-sm font-medium text-white transition hover:bg-[#3c83f6]/90 disabled:cursor-not-allowed disabled:opacity-40';
    $btnGhost = 'inline-flex h-9 items-center justify-center gap-2 rounded-md border border-white/10 px-4 text-sm hover:bg-white/5';
    $theadRow = 'border-b border-white/10 bg-white/[0.04] text-left text-xs font-semibold uppercase tracking-wider text-muted-foreground';
    $trRow = 'border-b border-white/5 last:border-0 hover:bg-white/[0.03]';
    $pill = 'inline-flex items-center rounded border border-[#3c83f6]/30 bg-[#3c83f6]/15 px-2.5 py-0.5 text-xs font-medium text-[#3c83f6]';
    $pillGray = 'inline-flex items-center rounded border border-white/10 bg-white/10 px-2.5 py-0.5 text-xs font-medium text-muted-foreground';
    $delBtn = 'inline-flex h-8 w-8 items-center justify-center rounded-full text-red-400 transition hover:bg-white/10';
    $editBtn = 'inline-flex h-8 w-8 items-center justify-center rounded-full text-[#3c83f6] transition hover:bg-white/10';
    $okBtn = 'inline-flex h-8 w-8 items-center justify-center rounded-full text-green-400 transition hover:bg-white/10';
    $cancelBtn = 'inline-flex h-8 w-8 items-center justify-center rounded-full text-muted-foreground transition hover:bg-white/10';

    $tabs = [
    'hierarchy' => ['1 · Geographical Hierarchy', $headCount],
    'label' => ['2 · Geographical Head', $labelCount],
    'name' => ['3 · Geographical Name', $nameCount],
    ];
    @endphp

    <main class="mt-8">
        <x-globalresponse />

        {{-- ============ STEP NAVIGATION ============ --}}
        <div class="mb-4 flex flex-wrap items-center justify-between gap-1 border-b border-white/10">
            <div>
                @foreach ($tabs as $key => [$text, $count])
                <button type="button" wire:click="$set('tab', '{{ $key }}')"
                    @class([ '-mb-px inline-flex items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-medium transition' , 'border-[#3c83f6] text-[#3c83f6]'=> $tab === $key,
                    'border-transparent text-muted-foreground hover:text-white' => $tab !== $key,
                    ])>
                    {{ $text }}
                    <span class="rounded-full bg-white/10 px-2 py-0.5 text-xs">{{ $count }}</span>
                </button>
                @endforeach
            </div>
            <x-feedback-button page="10000019" />
        </div>

        <div class="grid items-start gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">

                {{-- ============ STEP 1 : GEOGRAPHICAL HIERARCHY ============ --}}
                @if ($tab === 'hierarchy')
                <div class="{{ $card }} p-5">
                    <h3 class="text-base font-semibold">Create geographical hierarchy</h3>
                    <p class="mb-4 mt-1 text-sm text-muted-foreground">
                        <span class="font-medium text-white">Primary</span> is system generated. Create your first hierarchy under it;
                        each new hierarchy is then created under the previous one, one at a time.
                    </p>

                    <form wire:submit="saveHierarchy" class="space-y-4">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="hierParent" class="{{ $label }}">Under</label>
                                <select id="hierParent" wire:model="hierParent" class="{{ $input }}">
                                    @foreach ($parentChoices as $h)
                                    <option value="{{ $h->Gehy_UIN }}">
                                        {{ $h->Parn_Name ? $h->Gehy_Name . ' < ' . $h->Parn_Name : $h->Gehy_Name }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="hierName" class="{{ $label }}">Geographical hierarchy name</label>
                                <input id="hierName" type="text" wire:model="hierName" maxlength="100"
                                    placeholder="e.g. Group Continental" class="{{ $input }}">
                                @error('hierName') <p class="{{ $error }}">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <button type="submit" wire:loading.attr="disabled" wire:target="saveHierarchy" class="{{ $btn }}">
                            <i class="bi bi-plus-lg"></i> Create
                        </button>
                    </form>
                </div>

                <div class="{{ $card }} overflow-x-auto">
                    <div class="px-5 pt-4">
                        <h3 class="text-base font-semibold">Geographical hierarchy</h3>
                        <p class="mb-3 mt-1 text-sm text-muted-foreground">{{ $headCount }} {{ \Illuminate\Support\Str::plural('hierarchy', $headCount) }} under Primary</p>
                    </div>

                    <table class="w-full text-sm">
                        <thead>
                            <tr class="{{ $theadRow }}">
                                <th class="{{ $th }}">Hierarchy</th>
                                <th class="{{ $th }}">Under</th>
                                <th class="{{ $th }} hidden">Head</th>
                                <th class="{{ $th }} text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($heads as $h)
                            @continue($h->Gehy_Name === 'Primary')
                            @php
                            $hLabel = $labels->firstWhere('Gehy_UIN', $h->Gehy_UIN);
                            $isEditing = $editKind === 'hier' && $editUin === (int) $h->Gehy_UIN;
                            @endphp
                            <tr wire:key="hier-{{ $h->Gehy_UIN }}" class="{{ $trRow }}">
                                <td class="{{ $td }}">
                                    @if ($isEditing)
                                    <input type="text" wire:model="editName" wire:keydown.enter="saveEdit" wire:keydown.escape="cancelEdit"
                                        maxlength="100" x-init="$nextTick(() => $el.focus())" class="{{ $input }}">
                                    @else
                                    <span class="{{ $h->Gehy_Syst ? 'font-semibold' : '' }}">
                                        {{ $h->Parn_Name ? $h->Gehy_Name . ' < ' . $h->Parn_Name : $h->Gehy_Name }}
                                    </span>
                                    @if ($h->Gehy_Syst)
                                    <span class="{{ $pill }} ml-2">System</span>
                                    @endif
                                    @endif
                                </td>

                                <td class="{{ $td }} text-muted-foreground">
                                    @if ($isEditing)
                                    <select wire:model="editParent" wire:keydown.escape="cancelEdit" class="{{ $input }}">
                                        @foreach ($editHierParentOptions as $o)
                                        <option value="{{ $o->Gehy_UIN }}">{{ $o->Gehy_Name }}</option>
                                        @endforeach
                                    </select>
                                    @else
                                    {{ $h->Parn_Name ?? '—' }}
                                    @endif
                                </td>

                                <td class="{{ $td }} hidden">
                                    @if ($h->Gehy_Syst)
                                    <span class="text-muted-foreground">—</span>
                                    @elseif ($hLabel)
                                    <span class="{{ $pillGray }}">{{ $hLabel->Gelb_Name }}</span>
                                    @else
                                    <span class="text-xs text-muted-foreground">Not added</span>
                                    @endif
                                </td>

                                <td class="{{ $td }} text-right">
                                    @if ($isEditing)
                                    <button type="button" wire:click="saveEdit" aria-label="Save" title="Save" class="{{ $okBtn }}">
                                        <i class="bi bi-check-lg"></i>
                                    </button>
                                    <button type="button" wire:click="cancelEdit" aria-label="Cancel" title="Cancel" class="{{ $cancelBtn }}">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                    @elseif (! $h->Gehy_Syst)
                                    <button type="button" wire:click="startEdit('hier', {{ $h->Gehy_UIN }})"
                                        aria-label="Edit {{ $h->Gehy_Name }}" title="Edit" class="{{ $editBtn }}">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    {{-- a hierarchy that has a hierarchy or a head under it cannot be deleted --}}
                                    @unless ($h->has_child)
                                    <button type="button"
                                        wire:click="deleteHierarchy({{ $h->Gehy_UIN }})"
                                        wire:confirm="Delete the geographical hierarchy “{{ $h->Gehy_Name }}”?"
                                        aria-label="Delete {{ $h->Gehy_Name }}" title="Delete" class="{{ $delBtn }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                    @endunless
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($headCount > 0)
                <div class="flex justify-end">
                    <button type="button" wire:click="$set('tab', 'label')" class="{{ $btnGhost }}">
                        Next: geographical head <i class="bi bi-arrow-right"></i>
                    </button>
                </div>
                @endif
                @endif

                {{-- ============ STEP 2 : GEOGRAPHICAL HEAD ============ --}}
                @if ($tab === 'label')
                <div class="{{ $card }} p-5">
                    <h3 class="text-base font-semibold">Add geographical head</h3>
                    <p class="mb-4 mt-1 text-sm text-muted-foreground">Each geographical hierarchy has exactly one head. The names you add in step 3 belong to that head.</p>

                    @if ($headCount === 0)
                    <div class="flex flex-col items-center gap-3 py-6 text-center">
                        <p class="text-sm text-muted-foreground">Create a geographical hierarchy before adding a head.</p>
                        <button type="button" wire:click="$set('tab', 'hierarchy')" class="{{ $btnGhost }}">Go to Geographical Hierarchy</button>
                    </div>
                    @elseif ($availableHeads->isEmpty())
                    <p class="py-4 text-sm text-muted-foreground">Every hierarchy already has its head. Create another hierarchy to add more.</p>
                    @else
                    <form wire:submit="saveLabel" class="space-y-4">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="labelHier" class="{{ $label }}">Geographical hierarchy</label>
                                <select id="labelHier" wire:model="labelHier" class="{{ $input }}">
                                    <option value="">Select…</option>
                                    @foreach ($availableHeads as $h)
                                    <option value="{{ $h->Gehy_UIN }}">
                                        {{ $h->Parn_Name ? $h->Gehy_Name . ' < ' . $h->Parn_Name : $h->Gehy_Name }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="labelName" class="{{ $label }}">Geographical head</label>
                                <input id="labelName" type="text" wire:model="labelName" maxlength="100"
                                    placeholder="e.g. Continental" class="{{ $input }}">
                            </div>

                            <div>
                                <label for="labelType" class="{{ $label }}">Mode</label>
                                <select id="labelType" wire:model.live="labelType" class="{{ $input }}">
                                    <option value="Self">Administrator</option>
                                    <option value="System">System</option>
                                </select>
                                <p class="{{ $hint }}">
                                    {{ $labelType === 'System'
                                        ? 'The system master (Country, State, District, Pincode…) is chosen when you add names in step 3.'
                                        : 'Names will be typed in manually.' }}
                                </p>
                            </div>
                        </div>

                        <button type="submit" wire:loading.attr="disabled" wire:target="saveLabel" class="{{ $btn }}">
                            <i class="bi bi-plus-lg"></i> Add
                        </button>
                    </form>
                    @endif
                </div>

                <div class="{{ $card }} overflow-x-auto">
                    <div class="px-5 pt-4">
                        <h3 class="text-base font-semibold">Geographical heads</h3>
                        <p class="mb-3 mt-1 text-sm text-muted-foreground">{{ $labelCount }} {{ \Illuminate\Support\Str::plural('head', $labelCount) }}</p>
                    </div>

                    <table class="w-full text-sm">
                        <thead>
                            <tr class="{{ $theadRow }}">
                                <th class="{{ $th }}">Head</th>
                                <th class="{{ $th }}">Mode</th>
                                <th class="{{ $th }}">Hierarchy</th>
                                <th class="{{ $th }} text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($labels as $l)
                            @php $isEditing = $editKind === 'label' && $editUin === (int) $l->Gelb_UIN; @endphp
                            <tr wire:key="label-{{ $l->Gelb_UIN }}" class="{{ $trRow }}">
                                <td class="{{ $td }}">
                                    @if ($isEditing)
                                    <input type="text" wire:model="editName" wire:keydown.enter="saveEdit" wire:keydown.escape="cancelEdit"
                                        maxlength="100" x-init="$nextTick(() => $el.focus())" class="{{ $input }}">
                                    @else
                                    <span class="text-white">{{ $l->Gelb_Name }}</span>
                                    @endif
                                </td>
                                <td class="{{ $td }}">
                                    <span class="{{ $l->Gelb_Type === 'System' ? $pill : 'inline-flex items-center rounded border border-green-500/30 bg-green-500/15 px-2.5 py-0.5 text-xs font-medium text-green-600' }}">
                                        {{ $l->Gelb_Type === 'System' ? 'System' : 'Administrator' }}
                                    </span>
                                </td>
                                <td class="{{ $td }}">{{ $l->Gehy_Name }}</td>
                                <td class="{{ $td }} text-right">
                                    @if ($isEditing)
                                    <button type="button" wire:click="saveEdit" aria-label="Save" title="Save" class="{{ $okBtn }}">
                                        <i class="bi bi-check-lg"></i>
                                    </button>
                                    <button type="button" wire:click="cancelEdit" aria-label="Cancel" title="Cancel" class="{{ $cancelBtn }}">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                    @else
                                    <button type="button" wire:click="startEdit('label', {{ $l->Gelb_UIN }})"
                                        aria-label="Edit {{ $l->Gelb_Name }}" title="Edit" class="{{ $editBtn }}">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    {{-- a head that has names under it cannot be deleted --}}
                                    @unless ($l->has_child)
                                    <button type="button"
                                        wire:click="deleteLabel({{ $l->Gelb_UIN }})"
                                        wire:confirm="Delete the head “{{ $l->Gelb_Name }}”?"
                                        aria-label="Delete {{ $l->Gelb_Name }}" title="Delete" class="{{ $delBtn }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                    @endunless
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-muted-foreground">No geographical heads yet.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($labelCount > 0)
                <div class="flex justify-end">
                    <button type="button" wire:click="$set('tab', 'name')" class="{{ $btnGhost }}">
                        Next: geographical name <i class="bi bi-arrow-right"></i>
                    </button>
                </div>
                @endif
                @endif

                {{-- ============ STEP 3 : GEOGRAPHICAL NAME ============ --}}
                @if ($tab === 'name')
                <div class="{{ $card }} p-5">
                    <h3 class="text-base font-semibold">Add geographical name</h3>
                    <p class="mb-4 mt-1 text-sm text-muted-foreground">Pick a head, then add as many names as you need under it.</p>

                    @if ($labelCount === 0)
                    <div class="flex flex-col items-center gap-3 py-6 text-center">
                        <p class="text-sm text-muted-foreground">Create a geographical head before adding names.</p>
                        <button type="button" wire:click="$set('tab', 'label')" class="{{ $btnGhost }}">Go to Geographical Head</button>
                    </div>
                    @else
                    <form wire:submit="saveName" class="space-y-4">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="nameLabel" class="{{ $label }}">Geographical head</label>
                                <select id="nameLabel" wire:model.live="nameLabel" class="{{ $input }}">
                                    <option value="">Select…</option>
                                    @foreach ($labels as $l)
                                    <option value="{{ $l->Gelb_UIN }}">
                                        {{ $l->Gelb_Name }} · {{ $l->Gehy_Name }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Below the top level every name sits under a parent name --}}
                            @if ($parentOptions)
                            <div wire:key="name-parent-{{ $nameLabel }}">
                                <label for="nameParent" class="{{ $label }}">Under (parent name)</label>
                                <select id="nameParent" wire:model="nameParent" class="{{ $input }}">
                                    <option value="">Select parent…</option>
                                    @foreach ($parentOptions as $uin => $text)
                                    <option wire:key="parent-opt-{{ $uin }}" value="{{ $uin }}">{{ $text }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @endif

                            @if ($selectedLabel)
                            @if ($selectedLabel->Gelb_Type === 'System')
                            {{-- System head => choose the system master, then tick one or many values from it --}}
                            <div wire:key="name-source-{{ $nameLabel }}">
                                <label for="nameSource" class="{{ $label }}">System master</label>
                                <select id="nameSource" wire:model.live="nameSource" class="{{ $input }}">
                                    <option value="">Select…</option>
                                    @foreach ($sources as $key => $text)
                                    <option value="{{ $key }}">{{ $text }}</option>
                                    @endforeach
                                </select>
                            </div>

                            @if ($nameSource)
                            <div class="sm:col-span-2" wire:key="name-values-{{ $nameLabel }}-{{ $nameSource }}">
                                <div class="mb-1 flex items-center justify-between gap-3">
                                    <label class="text-sm font-medium">
                                        {{ $sources[$nameSource] ?? 'Master' }}
                                        <span class="font-normal text-muted-foreground">· select one or more</span>
                                    </label>
                                    <button type="button" wire:click="pickAllShown" class="text-xs text-[#3c83f6] hover:underline">
                                        Select all shown
                                    </button>
                                </div>

                                <input type="text" wire:model.live.debounce.300ms="sourceSearch"
                                    placeholder="Search {{ strtolower($sources[$nameSource] ?? 'master') }}…"
                                    class="{{ $input }} mb-2">

                                <div class="max-h-64 overflow-y-auto rounded-md border border-white/10 p-1">
                                    @forelse ($sourceOptions as $uin => $text)
                                    <label wire:key="opt-{{ $nameSource }}-{{ $uin }}"
                                        class="flex cursor-pointer items-center gap-2 rounded px-2 py-1.5 text-sm hover:bg-white/5">
                                        <input type="checkbox" value="{{ $uin }}" wire:model.live="nameSourceUins"
                                            class="h-4 w-4 rounded border-white/20 bg-transparent">
                                        <span>{{ $text }}</span>
                                    </label>
                                    @empty
                                    <p class="px-2 py-3 text-sm text-muted-foreground">No matches.</p>
                                    @endforelse
                                </div>
                                <p class="{{ $hint }}">Showing up to 300 matches; use search to narrow down. Your picks stay selected while you search.</p>
                            </div>
                            @endif
                            @else
                            {{-- Administrator head => textbox --}}
                            <div wire:key="name-field-{{ $nameLabel }}"
                                x-init="$nextTick(() => $el.querySelector('input')?.focus())">
                                <label for="nameText" class="{{ $label }}">{{ $selectedLabel->Gelb_Name }} name</label>
                                <input id="nameText" type="text" wire:model="nameText" maxlength="150"
                                    placeholder="e.g. East Continental" class="{{ $input }}">
                                <p class="{{ $hint }}">Press Enter to add and keep typing.</p>
                            </div>
                            @endif
                            @endif
                        </div>

                        <button type="submit" @disabled(! $selectedLabel) wire:loading.attr="disabled" wire:target="saveName" class="{{ $btn }}">
                            <i class="bi bi-plus-lg"></i> Add
                        </button>
                    </form>
                    @endif
                </div>

                <div class="{{ $card }} overflow-x-auto">
                    <div class="flex flex-wrap items-end justify-between gap-3 px-5 pt-4">
                        <div>
                            <h3 class="text-base font-semibold">{{ $selectedLabel ? 'Names in ' . $selectedLabel->Gelb_Name : 'All geographical names' }}</h3>
                            <p class="mb-3 mt-1 text-sm text-muted-foreground">
                                {{ $names->total() }} {{ \Illuminate\Support\Str::plural('name', $names->total()) }}
                                @if (trim($nameSearch) !== '') matching “{{ $nameSearch }}” @endif
                            </p>
                        </div>

                        <div class="mb-3 w-full sm:w-72">
                            <input type="text" wire:model.live.debounce.300ms="nameSearch"
                                placeholder="Search name, head or parent…" class="{{ $input }}">
                        </div>
                    </div>

                    <table class="w-full text-sm">
                        <thead>
                            <tr class="{{ $theadRow }}">
                                <th class="{{ $th }}">Name</th>
                                <th class="{{ $th }}">Head</th>
                                <th class="{{ $th }} text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($names as $n)
                            @php $isEditing = $editKind === 'name' && $editUin === (int) $n->Genm_UIN; @endphp
                            <tr wire:key="gname-{{ $n->Genm_UIN }}" class="{{ $trRow }}">
                                <td class="{{ $td }}">
                                    @if ($isEditing)
                                    <input type="text" wire:model="editName" wire:keydown.enter="saveEdit" wire:keydown.escape="cancelEdit"
                                        maxlength="150" x-init="$nextTick(() => $el.focus())" class="{{ $input }}">
                                    @if ($editParentOptions)
                                    <select wire:key="edit-parent-{{ $editUin }}" wire:model="editParent"
                                        aria-label="Parent name" class="{{ $input }} mt-2">
                                        <option value="">Select parent…</option>
                                        @foreach ($editParentOptions as $uin => $text)
                                        <option wire:key="edit-parent-opt-{{ $uin }}" value="{{ $uin }}">{{ $text }}</option>
                                        @endforeach
                                    </select>
                                    @endif
                                    @else
                                    {{ $n->Genm_Name }}
                                    @endif
                                </td>
                                <td class="{{ $td }} text-muted-foreground">{{ $n->Gelb_Name ?? 'Primary' }}</td>
                                <td class="{{ $td }} text-right">
                                    @if ($isEditing)
                                    <button type="button" wire:click="saveEdit" aria-label="Save" title="Save" class="{{ $okBtn }}">
                                        <i class="bi bi-check-lg"></i>
                                    </button>
                                    <button type="button" wire:click="cancelEdit" aria-label="Cancel" title="Cancel" class="{{ $cancelBtn }}">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                    @else
                                    <button type="button" wire:click="startEdit('name', {{ $n->Genm_UIN }})"
                                        aria-label="Edit {{ $n->Genm_Name }}" title="Edit" class="{{ $editBtn }}">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    {{-- a name that has names under it cannot be deleted --}}
                                    @unless ($n->has_child)
                                    <button type="button"
                                        wire:click="deleteName({{ $n->Genm_UIN }})"
                                        wire:confirm="Delete the geographical name “{{ $n->Genm_Name }}”?"
                                        aria-label="Delete {{ $n->Genm_Name }}" title="Delete" class="{{ $delBtn }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                    @endunless
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-muted-foreground">
                                    @if (trim($nameSearch) !== '')
                                    No names match “{{ $nameSearch }}”.
                                    @else
                                    {{ $selectedLabel ? 'Add the first name for this head above.' : 'No geographical names yet. Choose a head above to start.' }}
                                    @endif
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>

                    {{-- ===== pagination ===== --}}
                    @if ($names->total() > 0)
                    @php
                    $cur = $names->currentPage();
                    $last = $names->lastPage();
                    $from = max(1, $cur - 2);
                    $to = min($last, $cur + 2);
                    $pg = 'inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-white/10 px-2 text-xs hover:bg-white/5 disabled:cursor-not-allowed disabled:opacity-40';
                    @endphp
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-white/10 px-5 py-3">
                        <div class="flex items-center gap-3 text-xs text-muted-foreground">
                            <span>Showing {{ $names->firstItem() }}–{{ $names->lastItem() }} of {{ $names->total() }}</span>
                            <select wire:model.live="perPage" aria-label="Rows per page"
                                class="h-8 rounded-md border border-white/10 bg-transparent px-2 text-xs [&>option]:bg-slate-900">
                                <option value="10">10 / page</option>
                                <option value="25">25 / page</option>
                                <option value="50">50 / page</option>
                            </select>
                        </div>

                        @if ($last > 1)
                        <div class="flex items-center gap-1">
                            <button type="button" wire:click="previousPage" @disabled($names->onFirstPage()) class="{{ $pg }}" aria-label="Previous page">
                                <i class="bi bi-chevron-left"></i>
                            </button>

                            @if ($from > 1)
                            <button type="button" wire:click="gotoPage(1)" class="{{ $pg }}">1</button>
                            @if ($from > 2) <span class="px-1 text-xs text-muted-foreground">…</span> @endif
                            @endif

                            @for ($i = $from; $i <= $to; $i++)
                                <button type="button" wire:click="gotoPage({{ $i }})" wire:key="pg-{{ $i }}"
                                class="{{ $pg }} {{ $i === $cur ? 'border-[#3c83f6] bg-[#3c83f6]/15 text-[#3c83f6]' : '' }}">{{ $i }}</button>
                                @endfor

                                @if ($to < $last)
                                    @if ($to < $last - 1) <span class="px-1 text-xs text-muted-foreground">…</span> @endif
                                    <button type="button" wire:click="gotoPage({{ $last }})" class="{{ $pg }}">{{ $last }}</button>
                                    @endif

                                    <button type="button" wire:click="nextPage" @disabled(! $names->hasMorePages()) class="{{ $pg }}" aria-label="Next page">
                                        <i class="bi bi-chevron-right"></i>
                                    </button>
                        </div>
                        @endif
                    </div>
                    @endif
                </div>
                @endif
            </div>

            {{-- ============ RIGHT SIDE : SELECTED VALUES + LIVE PREVIEW ============ --}}
            <div class="space-y-6 lg:sticky lg:top-20">

                @if ($tab === 'name' && $selectedLabel && $selectedLabel->Gelb_Type === 'System' && $nameSource)
                <div class="{{ $card }} p-5">
                    <h3 class="text-base font-semibold">Selected {{ strtolower($sources[$nameSource] ?? 'values') }}</h3>
                    <p class="mb-3 mt-1 text-sm text-muted-foreground">{{ count($pickedNames) }} selected</p>

                    {{-- parent first: hierarchy path + head --}}
                    <div class="mb-3 rounded-md border border-white/10 bg-white/[0.03] p-3">
                        <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Parent</p>
                        <div class="mt-1 flex flex-wrap items-center gap-1 text-sm">
                            @foreach ($parentPath as $p)
                            @if (! $loop->first)
                            <i class="bi bi-chevron-right text-[10px] text-muted-foreground" aria-hidden="true"></i>
                            @endif
                            <span class="{{ $loop->last ? 'font-medium' : 'text-muted-foreground' }}">{{ $p }}</span>
                            @endforeach
                        </div>
                        <p class="mt-2 text-xs text-muted-foreground">
                            Head: <span class="{{ $pill }} ml-1">{{ $selectedLabel->Gelb_Name }}</span>
                        </p>
                    </div>

                    {{-- then the selected names --}}
                    <div class="flex max-h-64 flex-wrap gap-2 overflow-y-auto">
                        @forelse ($pickedNames as $uin => $text)
                        <span wire:key="picked-{{ $uin }}" class="{{ $pill }} gap-1.5">
                            {{ $text }}
                            <button type="button" wire:click="unpick({{ $uin }})" aria-label="Remove {{ $text }}" title="Remove" class="hover:text-white">
                                <i class="bi bi-x-lg text-[10px]"></i>
                            </button>
                        </span>
                        @empty
                        <p class="text-sm text-muted-foreground">Nothing selected yet.</p>
                        @endforelse
                    </div>
                </div>
                @endif

                <div class="{{ $card }} p-5">
                    <h3 class="text-base font-semibold">Hierarchy preview</h3>
                    <p class="mb-3 mt-1 text-sm text-muted-foreground">Updates as you build</p>

                    @php $currentLabel = null; @endphp

                    @foreach ($tree as $n)
                    <div wire:key="tree-{{ $treePage }}-{{ $loop->index }}"
                        class="flex items-center gap-2 py-1 text-sm"
                        style="padding-left: {{ $n['depth'] * 1.25 }}rem">
                        @if ($n['depth'] > 0)
                        <span class="text-muted-foreground" aria-hidden="true">└</span>
                        @endif

                        @if ($n['type'] === 'head')
                        @php $currentLabel = $n['label'] ?? null; @endphp
                        <span class="font-semibold">{{ $n['name'] }}</span>
                        @else
                        <span class="font-medium text-[#3c83f6]">
                            {{ $n['name'] }}
                            @if ($n['parent']) &lt; {{ $n['parent'] }} @endif
                        </span>
                        @if ($currentLabel)
                        <span class="text-xs text-muted-foreground">({{ $currentLabel }})</span>
                        @endif
                        @endif
                    </div>
                    @endforeach

                    @if ($treeTotal === 0)
                    <p class="pt-3 text-sm text-muted-foreground">Hierarchies and names you add will appear under Primary as a tree.</p>
                    @endif

                    @if ($treeLast > 1)
                    @php $pgBtn = 'inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-white/10 px-2 text-xs hover:bg-white/5 disabled:cursor-not-allowed disabled:opacity-40'; @endphp
                    <div class="mt-3 flex items-center justify-between border-t border-white/10 pt-3">
                        <span class="text-xs text-muted-foreground">
                            {{ $treeFrom }}–{{ $treeTo }} of {{ $treeTotal }} · Page {{ $treePage }}/{{ $treeLast }}
                        </span>
                        <div class="flex items-center gap-1">
                            <button type="button" wire:click="previewPrev" @disabled($treePage <=1) class="{{ $pgBtn }}" aria-label="Previous page">
                                <i class="bi bi-chevron-left"></i>
                            </button>
                            <button type="button" wire:click="previewNext" @disabled($treePage>= $treeLast) class="{{ $pgBtn }}" aria-label="Next page">
                                <i class="bi bi-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </main>

    <script>
        var AGREEMENTS_URL = "{{ route('agreements-name.data') }}";
    </script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/4.0.0/jquery.min.js"></script>
    <script src="{{ asset('assets/header-functionality.js') }}"></script>
    <script src="{{ asset('assets/common.js') }}"></script>
</x-filament-panels::page>