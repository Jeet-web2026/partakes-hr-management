<x-filament-panels::page>
    @php
        $layerCount    = count($layers);
        $valueCount    = count($values);
        $relationCount = count($relations);

        $th = 'px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400';
        $td = 'px-4 py-3 align-middle';
        $fieldLabel = 'mb-1.5 block text-sm font-medium text-gray-950 dark:text-white';
        $hint  = 'mt-1.5 text-xs text-gray-500 dark:text-gray-400';
        $error = 'mt-1.5 text-xs text-danger-600 dark:text-danger-400';

        // Names for the "this will happen" sentence on the Relations tab
        $pickedChild  = $childValue  ? collect($childValues)->firstWhere('Gevl_UIN', $childValue)  : null;
        $pickedParent = $parentValue ? collect($parentValues)->firstWhere('Gevl_UIN', $parentValue) : null;
    @endphp

    {{-- ============ STEP NAVIGATION ============ --}}
    <x-filament::tabs label="Hierarchy setup steps">
        <x-filament::tabs.item
            :active="$tab === 'layers'"
            wire:click="$set('tab', 'layers')"
            icon="heroicon-m-square-3-stack-3d"
            :badge="$layerCount"
        >
            1 · Layers
        </x-filament::tabs.item>

        <x-filament::tabs.item
            :active="$tab === 'values'"
            wire:click="$set('tab', 'values')"
            icon="heroicon-m-list-bullet"
            :badge="$valueCount"
        >
            2 · Values
        </x-filament::tabs.item>

        <x-filament::tabs.item
            :active="$tab === 'relations'"
            wire:click="$set('tab', 'relations')"
            icon="heroicon-m-arrows-right-left"
            :badge="$relationCount"
        >
            3 · Relations
        </x-filament::tabs.item>
    </x-filament::tabs>

    <div class="grid items-start gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">

            {{-- ============ STEP 1 : LAYERS ============ --}}
            @if ($tab === 'layers')
                <x-filament::section
                    heading="Create layer"
                    description="Layers run 1, 2, 3 … Several layers can share a level (e.g. Country, State and Territory at Layer 4)."
                >
                    <form wire:submit="saveLayer" class="space-y-5">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="layerLevel" class="{{ $fieldLabel }}">Layer level</label>
                                <x-filament::input.wrapper :valid="! $errors->has('layerLevel')">
                                    <x-filament::input id="layerLevel" type="number" min="1" wire:model="layerLevel" />
                                </x-filament::input.wrapper>
                                <p class="{{ $hint }}">
                                    Next new level is {{ $nextLevel }}.
                                    @if ((int) $layerLevel !== (int) $nextLevel)
                                        <button type="button" wire:click="$set('layerLevel', {{ $nextLevel }})"
                                            class="font-medium text-primary-600 hover:underline dark:text-primary-400">
                                            Use {{ $nextLevel }}
                                        </button>
                                    @endif
                                </p>
                                @error('layerLevel') <p class="{{ $error }}">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="layerName" class="{{ $fieldLabel }}">Layer name</label>
                                <x-filament::input.wrapper :valid="! $errors->has('layerName')">
                                    <x-filament::input id="layerName" type="text" wire:model="layerName" placeholder="e.g. Group Continental" />
                                </x-filament::input.wrapper>
                                @error('layerName') <p class="{{ $error }}">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="layerType" class="{{ $fieldLabel }}">Type</label>
                                <x-filament::input.wrapper>
                                    <x-filament::input.select id="layerType" wire:model.live="layerType">
                                        <option value="Self">Self (values typed in by us)</option>
                                        <option value="System">System (values come from a master)</option>
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                            </div>

                            @if ($layerType === 'System')
                                <div>
                                    <label for="layerSource" class="{{ $fieldLabel }}">System master</label>
                                    <x-filament::input.wrapper :valid="! $errors->has('layerSource')">
                                        <x-filament::input.select id="layerSource" wire:model="layerSource">
                                            <option value="">Select…</option>
                                            @foreach ($sources as $key => $label)
                                                <option value="{{ $key }}">{{ $label }}</option>
                                            @endforeach
                                        </x-filament::input.select>
                                    </x-filament::input.wrapper>
                                    @error('layerSource') <p class="{{ $error }}">{{ $message }}</p> @enderror
                                </div>
                            @endif
                        </div>

                        <x-filament::button type="submit" icon="heroicon-m-plus" wire:loading.attr="disabled" wire:target="saveLayer">
                            Create layer
                        </x-filament::button>
                    </form>
                </x-filament::section>

                <x-filament::section heading="Layers" :description="$layerCount . ' ' . \Illuminate\Support\Str::plural('layer', $layerCount)">
                    @if ($layerCount === 0)
                        <div class="flex flex-col items-center gap-2 py-8 text-center">
                            <x-filament::icon icon="heroicon-o-square-3-stack-3d" class="h-8 w-8 text-gray-400" />
                            <p class="text-sm font-medium text-gray-950 dark:text-white">No layers yet</p>
                            <p class="max-w-sm text-sm text-gray-500 dark:text-gray-400">
                                Start with Layer 1, the top of your hierarchy, using the form above.
                            </p>
                        </div>
                    @else
                        <div class="-mx-6 -mb-6 overflow-x-auto border-t border-gray-200 dark:border-white/10">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50 dark:bg-white/5">
                                    <tr>
                                        <th scope="col" class="{{ $th }}">Level</th>
                                        <th scope="col" class="{{ $th }}">Name</th>
                                        <th scope="col" class="{{ $th }}">Type</th>
                                        <th scope="col" class="{{ $th }}">Master</th>
                                        <th scope="col" class="{{ $th }} text-right"><span class="sr-only">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                                    @foreach ($layers as $l)
                                        <tr wire:key="layer-{{ $l->Gely_UIN }}" class="transition hover:bg-gray-50 dark:hover:bg-white/5">
                                            <td class="{{ $td }}">
                                                <x-filament::badge color="gray">Layer {{ $l->Gely_Levl }}</x-filament::badge>
                                            </td>
                                            <td class="{{ $td }} font-medium text-gray-950 dark:text-white">{{ $l->Gely_Name }}</td>
                                            <td class="{{ $td }}">
                                                <x-filament::badge :color="$l->Gely_Type === 'System' ? 'info' : 'gray'">
                                                    {{ $l->Gely_Type }}
                                                </x-filament::badge>
                                            </td>
                                            <td class="{{ $td }} text-gray-500 dark:text-gray-400">{{ $sources[$l->Gely_Srce] ?? '—' }}</td>
                                            <td class="{{ $td }} text-right">
                                                <x-filament::icon-button
                                                    icon="heroicon-m-trash"
                                                    color="danger"
                                                    label="Delete layer {{ $l->Gely_Name }}"
                                                    tooltip="Delete"
                                                    wire:click="deleteLayer({{ $l->Gely_UIN }})"
                                                    wire:confirm="Delete the layer “{{ $l->Gely_Name }}”?"
                                                />
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-filament::section>

                @if ($layerCount > 0)
                    <div class="flex justify-end">
                        <x-filament::button color="gray" icon="heroicon-m-arrow-right" icon-position="after" wire:click="$set('tab', 'values')">
                            Next: add values
                        </x-filament::button>
                    </div>
                @endif
            @endif

            {{-- ============ STEP 2 : VALUES ============ --}}
            @if ($tab === 'values')
                <x-filament::section heading="Add value" description="Pick a layer, then add the values that belong to it.">
                    @if ($layerCount === 0)
                        <div class="flex flex-col items-center gap-3 py-6 text-center">
                            <p class="text-sm text-gray-500 dark:text-gray-400">Create at least one layer before adding values.</p>
                            <x-filament::button color="gray" size="sm" wire:click="$set('tab', 'layers')">Go to Layers</x-filament::button>
                        </div>
                    @else
                        <form wire:submit="saveValue" class="space-y-5">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="valueLayer" class="{{ $fieldLabel }}">Layer</label>
                                    <x-filament::input.wrapper>
                                        <x-filament::input.select id="valueLayer" wire:model.live="valueLayer">
                                            <option value="">Select layer…</option>
                                            @foreach ($layers as $l)
                                                <option value="{{ $l->Gely_UIN }}">Layer {{ $l->Gely_Levl }} · {{ $l->Gely_Name }} ({{ $l->Gely_Type }})</option>
                                            @endforeach
                                        </x-filament::input.select>
                                    </x-filament::input.wrapper>
                                </div>

                                @if ($selectedLayer)
                                    {{-- wire:key + x-init: re-focus the field whenever the layer changes --}}
                                    <div wire:key="value-field-{{ $valueLayer }}"
                                         x-init="$nextTick(() => $el.querySelector('input, select')?.focus())">
                                        @if ($selectedLayer->Gely_Type === 'System')
                                            <label for="valueSourceUin" class="{{ $fieldLabel }}">{{ $selectedLayer->Gely_Name }} <span class="font-normal text-gray-500 dark:text-gray-400">· from master</span></label>
                                            <x-filament::input.wrapper :valid="! $errors->has('valueSourceUin')">
                                                <x-filament::input.select id="valueSourceUin" wire:model="valueSourceUin">
                                                    <option value="">Select…</option>
                                                    @foreach ($sourceOptions as $uin => $name)
                                                        <option value="{{ $uin }}">{{ $name }}</option>
                                                    @endforeach
                                                </x-filament::input.select>
                                            </x-filament::input.wrapper>
                                            @error('valueSourceUin') <p class="{{ $error }}">{{ $message }}</p> @enderror
                                        @else
                                            <label for="valueName" class="{{ $fieldLabel }}">Value name</label>
                                            <x-filament::input.wrapper :valid="! $errors->has('valueName')">
                                                <x-filament::input id="valueName" type="text" wire:model="valueName" placeholder="e.g. East Continental" />
                                            </x-filament::input.wrapper>
                                            <p class="{{ $hint }}">Press Enter to add and keep typing.</p>
                                            @error('valueName') <p class="{{ $error }}">{{ $message }}</p> @enderror
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <x-filament::button type="submit" icon="heroicon-m-plus" :disabled="! $selectedLayer" wire:loading.attr="disabled" wire:target="saveValue">
                                Add value
                            </x-filament::button>
                        </form>
                    @endif
                </x-filament::section>

                <x-filament::section
                    :heading="$selectedLayer ? 'Values in ' . $selectedLayer->Gely_Name : 'All values'"
                    :description="$valueCount . ' ' . \Illuminate\Support\Str::plural('value', $valueCount)"
                >
                    @if ($valueCount === 0)
                        <div class="flex flex-col items-center gap-2 py-8 text-center">
                            <x-filament::icon icon="heroicon-o-list-bullet" class="h-8 w-8 text-gray-400" />
                            <p class="text-sm font-medium text-gray-950 dark:text-white">No values yet</p>
                            <p class="max-w-sm text-sm text-gray-500 dark:text-gray-400">
                                {{ $selectedLayer ? 'Add the first value for this layer above.' : 'Choose a layer above to start adding values.' }}
                            </p>
                        </div>
                    @else
                        <div class="-mx-6 -mb-6 overflow-x-auto border-t border-gray-200 dark:border-white/10">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50 dark:bg-white/5">
                                    <tr>
                                        <th scope="col" class="{{ $th }}">Layer</th>
                                        <th scope="col" class="{{ $th }}">Value</th>
                                        <th scope="col" class="{{ $th }} text-right"><span class="sr-only">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                                    @foreach ($values as $v)
                                        <tr wire:key="value-{{ $v->Gevl_UIN }}" class="transition hover:bg-gray-50 dark:hover:bg-white/5">
                                            <td class="{{ $td }}">
                                                <span class="inline-flex items-center gap-2">
                                                    <x-filament::badge color="gray">L{{ $v->Gely_Levl }}</x-filament::badge>
                                                    <span class="text-gray-500 dark:text-gray-400">{{ $v->Gely_Name }}</span>
                                                </span>
                                            </td>
                                            <td class="{{ $td }} font-medium text-gray-950 dark:text-white">{{ $v->Gevl_Name }}</td>
                                            <td class="{{ $td }} text-right">
                                                <x-filament::icon-button
                                                    icon="heroicon-m-trash"
                                                    color="danger"
                                                    label="Delete value {{ $v->Gevl_Name }}"
                                                    tooltip="Delete"
                                                    wire:click="deleteValue({{ $v->Gevl_UIN }})"
                                                    wire:confirm="Delete the value “{{ $v->Gevl_Name }}”?"
                                                />
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-filament::section>

                @if ($valueCount > 0)
                    <div class="flex justify-end">
                        <x-filament::button color="gray" icon="heroicon-m-arrow-right" icon-position="after" wire:click="$set('tab', 'relations')">
                            Next: map relations
                        </x-filament::button>
                    </div>
                @endif
            @endif

            {{-- ============ STEP 3 : RELATIONS ============ --}}
            @if ($tab === 'relations')
                <x-filament::section heading="Map child to parent" description="One parent can have many children; a child has exactly one parent.">
                    <form wire:submit="saveRelation" class="space-y-5">
                        <div class="grid gap-4 sm:grid-cols-2">

                            {{-- Child --}}
                            <div class="space-y-4 rounded-xl border border-gray-200 p-4 dark:border-white/10">
                                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Child</p>

                                <div>
                                    <label for="childLayer" class="{{ $fieldLabel }}">Layer</label>
                                    <x-filament::input.wrapper>
                                        <x-filament::input.select id="childLayer" wire:model.live="childLayer">
                                            <option value="">Select…</option>
                                            @foreach ($layers as $l)
                                                <option value="{{ $l->Gely_UIN }}">Layer {{ $l->Gely_Levl }} · {{ $l->Gely_Name }}</option>
                                            @endforeach
                                        </x-filament::input.select>
                                    </x-filament::input.wrapper>
                                </div>

                                <div>
                                    <label for="childValue" class="{{ $fieldLabel }}">Value</label>
                                    <x-filament::input.wrapper :disabled="! $childLayer" :valid="! $errors->has('childValue')">
                                        <x-filament::input.select id="childValue" wire:model.live="childValue" :disabled="! $childLayer">
                                            <option value="">{{ $childLayer ? 'Select…' : 'Choose a layer first' }}</option>
                                            @foreach ($childValues as $v)
                                                <option value="{{ $v->Gevl_UIN }}">{{ $v->Gevl_Name }}</option>
                                            @endforeach
                                        </x-filament::input.select>
                                    </x-filament::input.wrapper>
                                    @error('childValue') <p class="{{ $error }}">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            {{-- Parent --}}
                            <div class="space-y-4 rounded-xl border border-gray-200 p-4 dark:border-white/10">
                                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Parent</p>

                                <div>
                                    <label for="parentLayer" class="{{ $fieldLabel }}">Layer</label>
                                    <x-filament::input.wrapper :disabled="! $childLayer">
                                        <x-filament::input.select id="parentLayer" wire:model.live="parentLayer" :disabled="! $childLayer">
                                            <option value="">{{ $childLayer ? 'Select…' : 'Pick the child layer first' }}</option>
                                            @foreach ($parentLayers as $l)
                                                <option value="{{ $l->Gely_UIN }}">Layer {{ $l->Gely_Levl }} · {{ $l->Gely_Name }}</option>
                                            @endforeach
                                        </x-filament::input.select>
                                    </x-filament::input.wrapper>
                                </div>

                                <div>
                                    <label for="parentValue" class="{{ $fieldLabel }}">Value</label>
                                    <x-filament::input.wrapper :disabled="! $parentLayer" :valid="! $errors->has('parentValue')">
                                        <x-filament::input.select id="parentValue" wire:model.live="parentValue" :disabled="! $parentLayer">
                                            <option value="">{{ $parentLayer ? 'Select…' : 'Choose a layer first' }}</option>
                                            @foreach ($parentValues as $v)
                                                <option value="{{ $v->Gevl_UIN }}">{{ $v->Gevl_Name }}</option>
                                            @endforeach
                                        </x-filament::input.select>
                                    </x-filament::input.wrapper>
                                    @error('parentValue') <p class="{{ $error }}">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                        {{-- Live confirmation sentence --}}
                        <p class="rounded-lg bg-gray-50 px-4 py-3 text-sm text-gray-600 dark:bg-white/5 dark:text-gray-300" aria-live="polite">
                            @if ($pickedChild && $pickedParent)
                                <span class="font-medium text-gray-950 dark:text-white">{{ $pickedChild->Gevl_Name }}</span>
                                will sit under
                                <span class="font-medium text-gray-950 dark:text-white">{{ $pickedParent->Gevl_Name }}</span>.
                            @else
                                Choose a child and a parent to see what will be linked.
                            @endif
                        </p>

                        <x-filament::button type="submit" icon="heroicon-m-link" :disabled="! ($pickedChild && $pickedParent)" wire:loading.attr="disabled" wire:target="saveRelation">
                            Save relation
                        </x-filament::button>
                    </form>
                </x-filament::section>

                <x-filament::section heading="Relations" :description="$relationCount . ' ' . \Illuminate\Support\Str::plural('relation', $relationCount)">
                    @if ($relationCount === 0)
                        <div class="flex flex-col items-center gap-2 py-8 text-center">
                            <x-filament::icon icon="heroicon-o-arrows-right-left" class="h-8 w-8 text-gray-400" />
                            <p class="text-sm font-medium text-gray-950 dark:text-white">No relations yet</p>
                            <p class="max-w-sm text-sm text-gray-500 dark:text-gray-400">Link each child value to its parent using the form above.</p>
                        </div>
                    @else
                        <div class="-mx-6 -mb-6 overflow-x-auto border-t border-gray-200 dark:border-white/10">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50 dark:bg-white/5">
                                    <tr>
                                        <th scope="col" class="{{ $th }}">Parent</th>
                                        <th scope="col" class="{{ $th }}">Child</th>
                                        <th scope="col" class="{{ $th }} text-right"><span class="sr-only">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                                    @foreach ($relations as $r)
                                        <tr wire:key="relation-{{ $r->Gerl_UIN }}" class="transition hover:bg-gray-50 dark:hover:bg-white/5">
                                            <td class="{{ $td }}">
                                                <span class="font-medium text-gray-950 dark:text-white">{{ $r->parent_name }}</span>
                                                <span class="ml-1 text-xs text-gray-500 dark:text-gray-400">{{ $r->parent_layer }}</span>
                                            </td>
                                            <td class="{{ $td }}">
                                                <span class="font-medium text-gray-950 dark:text-white">{{ $r->child_name }}</span>
                                                <span class="ml-1 text-xs text-gray-500 dark:text-gray-400">{{ $r->child_layer }}</span>
                                            </td>
                                            <td class="{{ $td }} text-right">
                                                <x-filament::icon-button
                                                    icon="heroicon-m-x-mark"
                                                    color="danger"
                                                    label="Remove relation {{ $r->parent_name }} to {{ $r->child_name }}"
                                                    tooltip="Remove"
                                                    wire:click="deleteRelation({{ $r->Gerl_UIN }})"
                                                    wire:confirm="Remove the link between {{ $r->parent_name }} and {{ $r->child_name }}?"
                                                />
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-filament::section>
            @endif
        </div>

        {{-- ============ LIVE HIERARCHY PREVIEW ============ --}}
        <x-filament::section heading="Hierarchy preview" description="Updates as you build" class="lg:sticky lg:top-20">
            @forelse ($tree as $n)
                <div wire:key="tree-{{ $loop->index }}"
                     class="flex items-center gap-2 py-1 text-sm"
                     style="padding-left: {{ $n['depth'] * 1.25 }}rem">
                    @if ($n['depth'] > 0)
                        <span class="text-gray-400 dark:text-gray-600" aria-hidden="true">└</span>
                    @endif
                    <span class="font-medium text-gray-950 dark:text-white">{{ $n['name'] }}</span>
                    <x-filament::badge color="gray" size="xs">{{ $n['layer'] }}</x-filament::badge>
                </div>
            @empty
                <div class="flex flex-col items-center gap-2 py-6 text-center">
                    <x-filament::icon icon="heroicon-o-share" class="h-7 w-7 text-gray-400" />
                    <p class="text-sm text-gray-500 dark:text-gray-400">Nothing to show yet. Relations you save will appear here as a tree.</p>
                </div>
            @endforelse
        </x-filament::section>
    </div>
</x-filament-panels::page>