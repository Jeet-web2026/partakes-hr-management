<x-filament-panels::page>
    @php
        $layerCount    = count($layers);
        $valueCount    = count($values);
        $relationCount = count($relations);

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

        $pickedChild  = $childValue  ? collect($childValues)->firstWhere('Gevl_UIN', $childValue)  : null;
        $pickedParent = $parentValue ? collect($parentValues)->firstWhere('Gevl_UIN', $parentValue) : null;

        $tabs = [
            'layers'    => ['1 · Geographical Hierarchy', $layerCount],
            'values'    => ['2 · Geographical Label',     $valueCount],
            'relations' => ['3 · Geographical Name',      $relationCount],
        ];
    @endphp

    <main class="mt-8">
        <x-globalresponse />

        {{-- ============ STEP NAVIGATION ============ --}}
        <div class="mb-4 flex flex-wrap items-center gap-1 border-b border-white/10">
            @foreach ($tabs as $key => [$text, $count])
                <button
                    type="button"
                    wire:click="$set('tab', '{{ $key }}')"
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
                @if ($tab === 'layers')
                    <div class="{{ $card }} p-5">
                        <h3 class="text-base font-semibold">Create geographical hierarchy</h3>
                        <p class="mb-4 mt-1 text-sm text-muted-foreground">
                            Levels run 1, 2, 3 … Several hierarchies can share a level (e.g. Country, State and Territory at level 4).
                        </p>

                        <form wire:submit="saveLayer" class="space-y-4">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="layerLevel" class="{{ $label }}">Hierarchy level</label>
                                    <input id="layerLevel" type="number" min="1" wire:model="layerLevel" class="{{ $input }}">
                                    <p class="{{ $hint }}">
                                        Next new level is {{ $nextLevel }}.
                                        @if ((int) $layerLevel !== (int) $nextLevel)
                                            <button type="button" wire:click="$set('layerLevel', {{ $nextLevel }})"
                                                class="font-medium text-[#3c83f6] hover:underline">Use {{ $nextLevel }}</button>
                                        @endif
                                    </p>
                                    @error('layerLevel') <p class="{{ $error }}">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label for="layerName" class="{{ $label }}">Hierarchy name</label>
                                    <input id="layerName" type="text" wire:model="layerName" maxlength="100"
                                        placeholder="e.g. Group Continental" class="{{ $input }}">
                                    @error('layerName') <p class="{{ $error }}">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label for="layerType" class="{{ $label }}">Type</label>
                                    <select id="layerType" wire:model.live="layerType" class="{{ $input }}">
                                        <option value="Self">Self (labels typed in by us)</option>
                                        <option value="System">System (labels come from a master)</option>
                                    </select>
                                </div>

                                @if ($layerType === 'System')
                                    <div>
                                        <label for="layerSource" class="{{ $label }}">System master</label>
                                        <select id="layerSource" wire:model="layerSource" class="{{ $input }}">
                                            <option value="">Select…</option>
                                            @foreach ($sources as $key => $text)
                                                <option value="{{ $key }}">{{ $text }}</option>
                                            @endforeach
                                        </select>
                                        @error('layerSource') <p class="{{ $error }}">{{ $message }}</p> @enderror
                                    </div>
                                @endif
                            </div>

                            <button type="submit" wire:loading.attr="disabled" wire:target="saveLayer" class="{{ $btn }}">
                                <i class="bi bi-plus-lg"></i> Create
                            </button>
                        </form>
                    </div>

                    <div class="{{ $card }} overflow-x-auto">
                        <div class="px-5 pt-4">
                            <h3 class="text-base font-semibold">Geographical hierarchy</h3>
                            <p class="mb-3 mt-1 text-sm text-muted-foreground">{{ $layerCount }} {{ \Illuminate\Support\Str::plural('entry', $layerCount) }}</p>
                        </div>

                        <table class="w-full text-sm">
                            <thead>
                                <tr class="{{ $theadRow }}">
                                    <th class="{{ $th }}">Level</th>
                                    <th class="{{ $th }}">Name</th>
                                    <th class="{{ $th }}">Type</th>
                                    <th class="{{ $th }}">Master</th>
                                    <th class="{{ $th }} text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($layers as $l)
                                    <tr wire:key="layer-{{ $l->Gely_UIN }}" class="{{ $trRow }}">
                                        <td class="{{ $td }}"><span class="{{ $pill }}">Level {{ $l->Gely_Levl }}</span></td>
                                        <td class="{{ $td }}">{{ $l->Gely_Name }}</td>
                                        <td class="{{ $td }}">
                                            <span class="{{ $l->Gely_Type === 'System' ? $pill : $pillGray }}">{{ $l->Gely_Type }}</span>
                                        </td>
                                        <td class="{{ $td }} text-muted-foreground">{{ $sources[$l->Gely_Srce] ?? '—' }}</td>
                                        <td class="{{ $td }} text-right">
                                            <button type="button"
                                                wire:click="deleteLayer({{ $l->Gely_UIN }})"
                                                wire:confirm="Delete the geographical hierarchy “{{ $l->Gely_Name }}”?"
                                                aria-label="Delete {{ $l->Gely_Name }}" title="Delete"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-full text-red-400 transition hover:bg-white/10">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-5 py-10 text-center text-muted-foreground">
                                            No geographical hierarchy yet. Start with level 1 using the form above.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($layerCount > 0)
                        <div class="flex justify-end">
                            <button type="button" wire:click="$set('tab', 'values')" class="{{ $btnGhost }}">
                                Next: geographical label <i class="bi bi-arrow-right"></i>
                            </button>
                        </div>
                    @endif
                @endif

                {{-- ============ STEP 2 : GEOGRAPHICAL LABEL ============ --}}
                @if ($tab === 'values')
                    <div class="{{ $card }} p-5">
                        <h3 class="text-base font-semibold">Add geographical label</h3>
                        <p class="mb-4 mt-1 text-sm text-muted-foreground">Pick a hierarchy, then add the labels that belong to it.</p>

                        @if ($layerCount === 0)
                            <div class="flex flex-col items-center gap-3 py-6 text-center">
                                <p class="text-sm text-muted-foreground">Create at least one geographical hierarchy before adding labels.</p>
                                <button type="button" wire:click="$set('tab', 'layers')" class="{{ $btnGhost }}">Go to Geographical Hierarchy</button>
                            </div>
                        @else
                            <form wire:submit="saveValue" class="space-y-4">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label for="valueLayer" class="{{ $label }}">Geographical hierarchy</label>
                                        <select id="valueLayer" wire:model.live="valueLayer" class="{{ $input }}">
                                            <option value="">Select…</option>
                                            @foreach ($layers as $l)
                                                <option value="{{ $l->Gely_UIN }}">Level {{ $l->Gely_Levl }} · {{ $l->Gely_Name }} ({{ $l->Gely_Type }})</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    @if ($selectedLayer)
                                        {{-- wire:key + x-init: re-focus the field whenever the hierarchy changes --}}
                                        <div wire:key="value-field-{{ $valueLayer }}"
                                             x-init="$nextTick(() => $el.querySelector('input, select')?.focus())">
                                            @if ($selectedLayer->Gely_Type === 'System')
                                                <label for="valueSourceUin" class="{{ $label }}">{{ $selectedLayer->Gely_Name }} <span class="font-normal text-muted-foreground">· from master</span></label>
                                                <select id="valueSourceUin" wire:model="valueSourceUin" class="{{ $input }}">
                                                    <option value="">Select…</option>
                                                    @foreach ($sourceOptions as $uin => $name)
                                                        <option value="{{ $uin }}">{{ $name }}</option>
                                                    @endforeach
                                                </select>
                                                @error('valueSourceUin') <p class="{{ $error }}">{{ $message }}</p> @enderror
                                            @else
                                                <label for="valueName" class="{{ $label }}">Label name</label>
                                                <input id="valueName" type="text" wire:model="valueName" maxlength="100"
                                                    placeholder="e.g. East Continental" class="{{ $input }}">
                                                <p class="{{ $hint }}">Press Enter to add and keep typing.</p>
                                                @error('valueName') <p class="{{ $error }}">{{ $message }}</p> @enderror
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                <button type="submit" @disabled(! $selectedLayer) wire:loading.attr="disabled" wire:target="saveValue" class="{{ $btn }}">
                                    <i class="bi bi-plus-lg"></i> Add
                                </button>
                            </form>
                        @endif
                    </div>

                    <div class="{{ $card }} overflow-x-auto">
                        <div class="px-5 pt-4">
                            <h3 class="text-base font-semibold">{{ $selectedLayer ? 'Labels in ' . $selectedLayer->Gely_Name : 'All geographical labels' }}</h3>
                            <p class="mb-3 mt-1 text-sm text-muted-foreground">{{ $valueCount }} {{ \Illuminate\Support\Str::plural('label', $valueCount) }}</p>
                        </div>

                        <table class="w-full text-sm">
                            <thead>
                                <tr class="{{ $theadRow }}">
                                    <th class="{{ $th }}">Hierarchy</th>
                                    <th class="{{ $th }}">Label</th>
                                    <th class="{{ $th }} text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($values as $v)
                                    <tr wire:key="value-{{ $v->Gevl_UIN }}" class="{{ $trRow }}">
                                        <td class="{{ $td }}">
                                            <span class="inline-flex items-center gap-2">
                                                <span class="{{ $pill }}">L{{ $v->Gely_Levl }}</span>
                                                <span class="text-muted-foreground">{{ $v->Gely_Name }}</span>
                                            </span>
                                        </td>
                                        <td class="{{ $td }}">{{ $v->Gevl_Name }}</td>
                                        <td class="{{ $td }} text-right">
                                            <button type="button"
                                                wire:click="deleteValue({{ $v->Gevl_UIN }})"
                                                wire:confirm="Delete the geographical label “{{ $v->Gevl_Name }}”?"
                                                aria-label="Delete {{ $v->Gevl_Name }}" title="Delete"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-full text-red-400 transition hover:bg-white/10">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-5 py-10 text-center text-muted-foreground">
                                            {{ $selectedLayer ? 'Add the first label for this hierarchy above.' : 'No geographical labels yet. Choose a hierarchy above to start.' }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($valueCount > 0)
                        <div class="flex justify-end">
                            <button type="button" wire:click="$set('tab', 'relations')" class="{{ $btnGhost }}">
                                Next: geographical name <i class="bi bi-arrow-right"></i>
                            </button>
                        </div>
                    @endif
                @endif

                {{-- ============ STEP 3 : GEOGRAPHICAL NAME ============ --}}
                @if ($tab === 'relations')
                    <div class="{{ $card }} p-5">
                        <h3 class="text-base font-semibold">Map child to parent</h3>
                        <p class="mb-4 mt-1 text-sm text-muted-foreground">One parent can have many children; a child has exactly one parent.</p>

                        <form wire:submit="saveRelation" class="space-y-4">
                            <div class="grid gap-4 sm:grid-cols-2">

                                {{-- Child --}}
                                <div class="space-y-4 rounded-xl border border-white/10 p-4">
                                    <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Child</p>

                                    <div>
                                        <label for="childLayer" class="{{ $label }}">Geographical hierarchy</label>
                                        <select id="childLayer" wire:model.live="childLayer" class="{{ $input }}">
                                            <option value="">Select…</option>
                                            @foreach ($layers as $l)
                                                <option value="{{ $l->Gely_UIN }}">Level {{ $l->Gely_Levl }} · {{ $l->Gely_Name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label for="childValue" class="{{ $label }}">Geographical label</label>
                                        <select id="childValue" wire:model.live="childValue" @disabled(! $childLayer) class="{{ $input }}">
                                            <option value="">{{ $childLayer ? 'Select…' : 'Choose a hierarchy first' }}</option>
                                            @foreach ($childValues as $v)
                                                <option value="{{ $v->Gevl_UIN }}">{{ $v->Gevl_Name }}</option>
                                            @endforeach
                                        </select>
                                        @error('childValue') <p class="{{ $error }}">{{ $message }}</p> @enderror
                                    </div>
                                </div>

                                {{-- Parent --}}
                                <div class="space-y-4 rounded-xl border border-white/10 p-4">
                                    <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Parent</p>

                                    <div>
                                        <label for="parentLayer" class="{{ $label }}">Geographical hierarchy</label>
                                        <select id="parentLayer" wire:model.live="parentLayer" @disabled(! $childLayer) class="{{ $input }}">
                                            <option value="">{{ $childLayer ? 'Select…' : 'Pick the child hierarchy first' }}</option>
                                            @foreach ($parentLayers as $l)
                                                <option value="{{ $l->Gely_UIN }}">Level {{ $l->Gely_Levl }} · {{ $l->Gely_Name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label for="parentValue" class="{{ $label }}">Geographical label</label>
                                        <select id="parentValue" wire:model.live="parentValue" @disabled(! $parentLayer) class="{{ $input }}">
                                            <option value="">{{ $parentLayer ? 'Select…' : 'Choose a hierarchy first' }}</option>
                                            @foreach ($parentValues as $v)
                                                <option value="{{ $v->Gevl_UIN }}">{{ $v->Gevl_Name }}</option>
                                            @endforeach
                                        </select>
                                        @error('parentValue') <p class="{{ $error }}">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            </div>

                            {{-- Live confirmation sentence --}}
                            <p class="rounded-md bg-white/[0.04] px-4 py-3 text-sm text-muted-foreground" aria-live="polite">
                                @if ($pickedChild && $pickedParent)
                                    <span class="font-medium text-white">{{ $pickedChild->Gevl_Name }}</span>
                                    will sit under
                                    <span class="font-medium text-white">{{ $pickedParent->Gevl_Name }}</span>.
                                @else
                                    Choose a child and a parent to see what will be linked.
                                @endif
                            </p>

                            <button type="submit" @disabled(! ($pickedChild && $pickedParent)) wire:loading.attr="disabled" wire:target="saveRelation" class="{{ $btn }}">
                                <i class="bi bi-link-45deg"></i> Save
                            </button>
                        </form>
                    </div>

                    <div class="{{ $card }} overflow-x-auto">
                        <div class="px-5 pt-4">
                            <h3 class="text-base font-semibold">Geographical names</h3>
                            <p class="mb-3 mt-1 text-sm text-muted-foreground">{{ $relationCount }} {{ \Illuminate\Support\Str::plural('mapping', $relationCount) }}</p>
                        </div>

                        <table class="w-full text-sm">
                            <thead>
                                <tr class="{{ $theadRow }}">
                                    <th class="{{ $th }}">Parent</th>
                                    <th class="{{ $th }}">Child</th>
                                    <th class="{{ $th }} text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($relations as $r)
                                    <tr wire:key="relation-{{ $r->Gerl_UIN }}" class="{{ $trRow }}">
                                        <td class="{{ $td }}">
                                            {{ $r->parent_name }}
                                            <span class="ml-1 text-xs text-muted-foreground">{{ $r->parent_layer }}</span>
                                        </td>
                                        <td class="{{ $td }}">
                                            {{ $r->child_name }}
                                            <span class="ml-1 text-xs text-muted-foreground">{{ $r->child_layer }}</span>
                                        </td>
                                        <td class="{{ $td }} text-right">
                                            <button type="button"
                                                wire:click="deleteRelation({{ $r->Gerl_UIN }})"
                                                wire:confirm="Remove the link between {{ $r->parent_name }} and {{ $r->child_name }}?"
                                                aria-label="Remove {{ $r->parent_name }} to {{ $r->child_name }}" title="Remove"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-full text-red-400 transition hover:bg-white/10">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-5 py-10 text-center text-muted-foreground">
                                            No geographical names yet. Link each child to its parent using the form above.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- ============ LIVE HIERARCHY PREVIEW ============ --}}
            <div class="{{ $card }} p-5 lg:sticky lg:top-20">
                <h3 class="text-base font-semibold">Hierarchy preview</h3>
                <p class="mb-3 mt-1 text-sm text-muted-foreground">Updates as you build</p>

                @forelse ($tree as $n)
                    <div wire:key="tree-{{ $loop->index }}"
                         class="flex items-center gap-2 py-1 text-sm"
                         style="padding-left: {{ $n['depth'] * 1.25 }}rem">
                        @if ($n['depth'] > 0)
                            <span class="text-muted-foreground" aria-hidden="true">└</span>
                        @endif
                        <span class="font-medium">{{ $n['name'] }}</span>
                        <span class="{{ $pillGray }}">{{ $n['layer'] }}</span>
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-muted-foreground">
                        Nothing to show yet. Names you save will appear here as a tree.
                    </p>
                @endforelse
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