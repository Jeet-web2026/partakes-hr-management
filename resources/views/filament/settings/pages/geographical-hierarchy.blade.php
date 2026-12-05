<x-filament-panels::page>
    @php
        $labelCount = count($labels);

        $card   = 'rounded-xl border border-white/10 bg-card';
        $th     = 'px-5 py-3';
        $td     = 'px-5 py-3 align-top';
        $label  = 'mb-1 block text-sm font-medium';
        $input  = 'h-10 w-full rounded-md border border-white/10 bg-transparent px-3 text-sm focus:outline-none focus:ring-1 focus:ring-primary disabled:cursor-not-allowed disabled:opacity-50 [&>option]:bg-slate-900';
        $hint   = 'mt-1 text-xs text-muted-foreground';
        $error  = 'mt-1 text-xs text-red-400';
        $btn    = 'inline-flex h-9 items-center justify-center gap-2 rounded-md bg-[#3c83f6] px-4 text-sm font-medium text-white transition hover:bg-[#3c83f6]/90 disabled:cursor-not-allowed disabled:opacity-40';
        $btnGhost = 'inline-flex h-9 items-center justify-center gap-2 rounded-md border border-white/10 px-4 text-sm hover:bg-white/5';
        $theadRow = 'border-b border-white/10 bg-white/[0.04] text-left text-xs font-semibold uppercase tracking-wider text-muted-foreground';
        $trRow    = 'border-b border-white/5 last:border-0 hover:bg-white/[0.03]';
        $pill     = 'inline-flex items-center rounded border border-[#3c83f6]/30 bg-[#3c83f6]/15 px-2.5 py-0.5 text-xs font-medium text-[#3c83f6]';
        $pillGray = 'inline-flex items-center rounded border border-white/10 bg-white/10 px-2.5 py-0.5 text-xs font-medium text-muted-foreground';
        $delBtn   = 'inline-flex h-8 w-8 items-center justify-center rounded-full text-red-400 transition hover:bg-white/10';

        $tabs = [
            'hierarchy' => ['1 · Geographical Hierarchy', $headCount],
            'label'     => ['2 · Geographical Label',     $labelCount],
            'name'      => ['3 · Geographical Name',      $nameCount],
        ];
    @endphp

    <main class="mt-8">
        <x-globalresponse />

        {{-- ============ STEP NAVIGATION ============ --}}
        <div class="mb-4 flex flex-wrap items-center gap-1 border-b border-white/10">
            @foreach ($tabs as $key => [$text, $count])
                <button type="button" wire:click="$set('tab', '{{ $key }}')"
                    @class([
                        '-mb-px inline-flex items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-medium transition',
                        'border-[#3c83f6] text-[#3c83f6]' => $tab === $key,
                        'border-transparent text-muted-foreground hover:text-white' => $tab !== $key,
                    ])>
                    {{ $text }}
                    <span class="rounded-full bg-white/10 px-2 py-0.5 text-xs">{{ $count }}</span>
                </button>
            @endforeach
        </div>

        <div class="grid items-start gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">

                {{-- ============ STEP 1 : GEOGRAPHICAL HIERARCHY ============ --}}
                @if ($tab === 'hierarchy')
                    <div class="{{ $card }} p-5">
                        <h3 class="text-base font-semibold">Create geographical hierarchy</h3>
                        <p class="mb-4 mt-1 text-sm text-muted-foreground">
                            <span class="font-medium text-white">Primary</span> is system generated. Create your first hierarchy under it;
                            further hierarchies can sit under Primary or under any hierarchy you have created.
                        </p>

                        <form wire:submit="saveHierarchy" class="space-y-4">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="hierParent" class="{{ $label }}">Under</label>
                                    <select id="hierParent" wire:model="hierParent" class="{{ $input }}">
                                        @foreach ($heads as $h)
                                            <option value="{{ $h->Gehy_UIN }}">{{ str_repeat('— ', $h->depth) }}{{ $h->Gehy_Name }}{{ $h->Gehy_Syst ? ' (system)' : '' }}</option>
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
                                    <th class="{{ $th }}">Label</th>
                                    <th class="{{ $th }} text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($heads as $h)
                                    @php $hLabel = $labels->firstWhere('Gehy_UIN', $h->Gehy_UIN); @endphp
                                    <tr wire:key="hier-{{ $h->Gehy_UIN }}" class="{{ $trRow }}">
                                        <td class="{{ $td }}" style="padding-left: {{ 1.25 + $h->depth * 1.25 }}rem">
                                            @if ($h->depth > 0)
                                                <span class="mr-1 text-muted-foreground" aria-hidden="true">└</span>
                                            @endif
                                            <span class="{{ $h->Gehy_Syst ? 'font-semibold' : '' }}">{{ $h->Gehy_Name }}</span>
                                            @if ($h->Gehy_Syst)
                                                <span class="{{ $pill }} ml-2">System</span>
                                            @endif
                                        </td>
                                        <td class="{{ $td }} text-muted-foreground">{{ $h->Parn_Name ?? '—' }}</td>
                                        <td class="{{ $td }}">
                                            @if ($h->Gehy_Syst)
                                                <span class="text-muted-foreground">—</span>
                                            @elseif ($hLabel)
                                                <span class="{{ $pillGray }}">{{ $hLabel->Gelb_Name }}</span>
                                            @else
                                                <span class="text-xs text-muted-foreground">Not added</span>
                                            @endif
                                        </td>
                                        <td class="{{ $td }} text-right">
                                            @unless ($h->Gehy_Syst)
                                                <button type="button"
                                                    wire:click="deleteHierarchy({{ $h->Gehy_UIN }})"
                                                    wire:confirm="Delete the geographical hierarchy “{{ $h->Gehy_Name }}”?"
                                                    aria-label="Delete {{ $h->Gehy_Name }}" title="Delete" class="{{ $delBtn }}">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            @endunless
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($headCount > 0)
                        <div class="flex justify-end">
                            <button type="button" wire:click="$set('tab', 'label')" class="{{ $btnGhost }}">
                                Next: geographical label <i class="bi bi-arrow-right"></i>
                            </button>
                        </div>
                    @endif
                @endif

                {{-- ============ STEP 2 : GEOGRAPHICAL LABEL ============ --}}
                @if ($tab === 'label')
                    <div class="{{ $card }} p-5">
                        <h3 class="text-base font-semibold">Add geographical label</h3>
                        <p class="mb-4 mt-1 text-sm text-muted-foreground">Each geographical hierarchy has exactly one label. The names you add in step 3 belong to that label.</p>

                        @if ($headCount === 0)
                            <div class="flex flex-col items-center gap-3 py-6 text-center">
                                <p class="text-sm text-muted-foreground">Create a geographical hierarchy before adding a label.</p>
                                <button type="button" wire:click="$set('tab', 'hierarchy')" class="{{ $btnGhost }}">Go to Geographical Hierarchy</button>
                            </div>
                        @elseif ($availableHeads->isEmpty())
                            <p class="py-4 text-sm text-muted-foreground">Every hierarchy already has its label. Create another hierarchy to add more.</p>
                        @else
                            <form wire:submit="saveLabel" class="space-y-4">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label for="labelHier" class="{{ $label }}">Geographical hierarchy</label>
                                        <select id="labelHier" wire:model="labelHier" class="{{ $input }}">
                                            <option value="">Select…</option>
                                            @foreach ($availableHeads as $h)
                                                <option value="{{ $h->Gehy_UIN }}">{{ str_repeat('— ', $h->depth - 1) }}{{ $h->Gehy_Name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label for="labelName" class="{{ $label }}">Geographical label</label>
                                        <input id="labelName" type="text" wire:model="labelName" maxlength="100"
                                            placeholder="e.g. Continental" class="{{ $input }}">
                                    </div>

                                    <div>
                                        <label for="labelType" class="{{ $label }}">Type</label>
                                        <select id="labelType" wire:model.live="labelType" class="{{ $input }}">
                                            <option value="Self">Self (names typed in by us)</option>
                                            <option value="System">System (names come from a master)</option>
                                        </select>
                                    </div>

                                    @if ($labelType === 'System')
                                        <div>
                                            <label for="labelSource" class="{{ $label }}">System master</label>
                                            <select id="labelSource" wire:model="labelSource" class="{{ $input }}">
                                                <option value="">Select…</option>
                                                @foreach ($sources as $key => $text)
                                                    <option value="{{ $key }}">{{ $text }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endif
                                </div>

                                <button type="submit" wire:loading.attr="disabled" wire:target="saveLabel" class="{{ $btn }}">
                                    <i class="bi bi-plus-lg"></i> Add
                                </button>
                            </form>
                        @endif
                    </div>

                    <div class="{{ $card }} overflow-x-auto">
                        <div class="px-5 pt-4">
                            <h3 class="text-base font-semibold">Geographical labels</h3>
                            <p class="mb-3 mt-1 text-sm text-muted-foreground">{{ $labelCount }} {{ \Illuminate\Support\Str::plural('label', $labelCount) }}</p>
                        </div>

                        <table class="w-full text-sm">
                            <thead>
                                <tr class="{{ $theadRow }}">
                                    <th class="{{ $th }}">Hierarchy</th>
                                    <th class="{{ $th }}">Label</th>
                                    <th class="{{ $th }}">Type</th>
                                    <th class="{{ $th }}">Master</th>
                                    <th class="{{ $th }} text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($labels as $l)
                                    <tr wire:key="label-{{ $l->Gelb_UIN }}" class="{{ $trRow }}">
                                        <td class="{{ $td }}">{{ $l->Gehy_Name }}</td>
                                        <td class="{{ $td }}"><span class="{{ $pill }}">{{ $l->Gelb_Name }}</span></td>
                                        <td class="{{ $td }}"><span class="{{ $l->Gelb_Type === 'System' ? $pill : $pillGray }}">{{ $l->Gelb_Type }}</span></td>
                                        <td class="{{ $td }} text-muted-foreground">{{ $sources[$l->Gelb_Srce] ?? '—' }}</td>
                                        <td class="{{ $td }} text-right">
                                            <button type="button"
                                                wire:click="deleteLabel({{ $l->Gelb_UIN }})"
                                                wire:confirm="Delete the label “{{ $l->Gelb_Name }}”?"
                                                aria-label="Delete {{ $l->Gelb_Name }}" title="Delete" class="{{ $delBtn }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-5 py-10 text-center text-muted-foreground">No geographical labels yet.</td></tr>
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
                        <p class="mb-4 mt-1 text-sm text-muted-foreground">Pick a label, then add as many names as you need under it.</p>

                        @if ($labelCount === 0)
                            <div class="flex flex-col items-center gap-3 py-6 text-center">
                                <p class="text-sm text-muted-foreground">Create a geographical label before adding names.</p>
                                <button type="button" wire:click="$set('tab', 'label')" class="{{ $btnGhost }}">Go to Geographical Label</button>
                            </div>
                        @else
                            <form wire:submit="saveName" class="space-y-4">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label for="nameLabel" class="{{ $label }}">Geographical label</label>
                                        <select id="nameLabel" wire:model.live="nameLabel" class="{{ $input }}">
                                            <option value="">Select…</option>
                                            @foreach ($labels as $l)
                                                <option value="{{ $l->Gelb_UIN }}">{{ $l->Gelb_Name }} · {{ $l->Gehy_Name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    @if ($selectedLabel && $scope['needed'])
                                        <div wire:key="name-parent-{{ $nameLabel }}">
                                            <label for="nameParent" class="{{ $label }}">Parent · {{ $scope['parent_head'] }}</label>
                                            <select id="nameParent" wire:model="nameParent" class="{{ $input }}">
                                                <option value="">Select…</option>
                                                @foreach ($scope['options'] as $o)
                                                    <option value="{{ $o->Genm_UIN }}">{{ $o->Genm_Name }}</option>
                                                @endforeach
                                            </select>
                                            @if (! $scope['parent_label'])
                                                <p class="{{ $error }}">Create the label for “{{ $scope['parent_head'] }}” first.</p>
                                            @endif
                                        </div>
                                    @endif

                                    @if ($selectedLabel)
                                        {{-- wire:key + x-init: re-focus the field whenever the label changes --}}
                                        <div wire:key="name-field-{{ $nameLabel }}"
                                             x-init="$nextTick(() => $el.querySelector('input, select')?.focus())">
                                            @if ($selectedLabel->Gelb_Type === 'System')
                                                <label for="nameSourceUin" class="{{ $label }}">{{ $selectedLabel->Gelb_Name }} <span class="font-normal text-muted-foreground">· from master</span></label>
                                                <select id="nameSourceUin" wire:model="nameSourceUin" class="{{ $input }}">
                                                    <option value="">Select…</option>
                                                    @foreach ($sourceOptions as $uin => $name)
                                                        <option value="{{ $uin }}">{{ $name }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <label for="nameText" class="{{ $label }}">{{ $selectedLabel->Gelb_Name }} name</label>
                                                <input id="nameText" type="text" wire:model="nameText" maxlength="150"
                                                    placeholder="e.g. East Continental" class="{{ $input }}">
                                                <p class="{{ $hint }}">Press Enter to add and keep typing.</p>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                <button type="submit" @disabled(! $selectedLabel) wire:loading.attr="disabled" wire:target="saveName" class="{{ $btn }}">
                                    <i class="bi bi-plus-lg"></i> Add
                                </button>
                            </form>
                        @endif
                    </div>

                    <div class="{{ $card }} overflow-x-auto">
                        <div class="px-5 pt-4">
                            <h3 class="text-base font-semibold">{{ $selectedLabel ? 'Names in ' . $selectedLabel->Gelb_Name : 'All geographical names' }}</h3>
                            <p class="mb-3 mt-1 text-sm text-muted-foreground">{{ count($names) }} {{ \Illuminate\Support\Str::plural('name', count($names)) }}</p>
                        </div>

                        <table class="w-full text-sm">
                            <thead>
                                <tr class="{{ $theadRow }}">
                                    <th class="{{ $th }}">Label</th>
                                    <th class="{{ $th }}">Name</th>
                                    <th class="{{ $th }}">Parent</th>
                                    <th class="{{ $th }} text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($names as $n)
                                    <tr wire:key="gname-{{ $n->Genm_UIN }}" class="{{ $trRow }}">
                                        <td class="{{ $td }}"><span class="{{ $pill }}">{{ $n->Gelb_Name }}</span></td>
                                        <td class="{{ $td }}">{{ $n->Genm_Name }}</td>
                                        <td class="{{ $td }} text-muted-foreground">{{ $n->Parn_Name ?? 'Primary' }}</td>
                                        <td class="{{ $td }} text-right">
                                            <button type="button"
                                                wire:click="deleteName({{ $n->Genm_UIN }})"
                                                wire:confirm="Delete the geographical name “{{ $n->Genm_Name }}”?"
                                                aria-label="Delete {{ $n->Genm_Name }}" title="Delete" class="{{ $delBtn }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-5 py-10 text-center text-muted-foreground">
                                            {{ $selectedLabel ? 'Add the first name for this label above.' : 'No geographical names yet. Choose a label above to start.' }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- ============ LIVE PREVIEW ============ --}}
            <div class="{{ $card }} p-5 lg:sticky lg:top-20">
                <h3 class="text-base font-semibold">Hierarchy preview</h3>
                <p class="mb-3 mt-1 text-sm text-muted-foreground">Updates as you build</p>

                @foreach ($tree as $n)
                    <div wire:key="tree-{{ $loop->index }}"
                         class="flex items-center gap-2 py-1 text-sm"
                         style="padding-left: {{ $n['depth'] * 1.25 }}rem">
                        @if ($n['depth'] > 0)
                            <span class="text-muted-foreground" aria-hidden="true">└</span>
                        @endif
                        <span class="font-medium">{{ $n['name'] }}</span>
                        <span class="{{ $pillGray }}">{{ $n['label'] }}</span>
                    </div>
                @endforeach

                @if (count($tree) === 1)
                    <p class="pt-3 text-sm text-muted-foreground">Names you add will appear under Primary as a tree.</p>
                @endif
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