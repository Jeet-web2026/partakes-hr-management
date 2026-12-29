<?php

namespace App\Filament\Settings\Pages;

use App\Filament\Candidatemanagement\Pages\Common\HasCompanyHeader;
use App\Models\InterviewStep;
use App\Models\MastIntvStep;
use App\Models\MastStau;
use App\Services\ApplicationManagement\MastIntvStepService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;
use Illuminate\Pagination\LengthAwarePaginator;
use Throwable;

class InterviewSteps extends Page
{
    use HasCompanyHeader, WithPagination;

    protected static ?string $navigationLabel = 'Recruitment Steps';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;
    protected static ?int $navigationSort = 12;
    protected static ?string $slug = 'interview-steps';

    protected string $view = 'filament.settings.pages.interview-steps';

    private const PER_PAGE_OPTIONS = [50, 100, 250];

    private const SORTABLE_FIELDS = ['stage', 'name'];

    public int|string $perPage = 100;

    /** Column the table is sorted by: 'stage' or 'name'. */
    #[Locked]
    public string $sortField = 'stage';

    /** 'asc' or 'desc'. */
    #[Locked]
    public string $sortDirection = 'asc';

    /** Selected stage (Stage_UIN). Read-only when editing, selectable when adding. */
    public ?string $editStage = null;

    #[Locked]
    public string $userUin = '';

    #[Locked]
    public string $orgaUin = '';

    #[Locked]
    public ?string $editingUin = null;

    /** True while the modal is in "Add" mode. */
    #[Locked]
    public bool $isAdding = false;

    /** Intv_Step_UINs of the saved rows shown in the modal; empty when the stage has no steps yet. */
    #[Locked]
    public array $editStepUins = [];

    /**
     * Step names (Intv_Step_Placeholder_Type), display-only. Also defines the row count.
     * Saved stage: its saved rows. New stage: the current organisation's own steps.
     */
    #[Locked]
    public array $editPlaceholders = [];

    /** Status dropdown options (Stau_UIN => Stau_Name); locked so validation can trust them. */
    #[Locked]
    public array $statusOptions = [];

    public string $search = '';

    /** Saved names (Intv_Step_Name), same positions as $editPlaceholders ('' = not set). */
    public array $editNames = [];

    /** Status (Stau_UIN) per row, same positions as $editPlaceholders. */
    public array $editStatuses = [];

    public function mount(): void
    {
        $this->userUin = (string) Session::get('partaker_user_uin');
        $this->orgaUin = (string) Session::get('selected_orga_uin');

        if (! $this->userUin || ! $this->orgaUin) {
            $this->redirect(route('home'));
        }
    }

    #[Computed]
    public function steps(): LengthAwarePaginator
    {
        $steps = app(MastIntvStepService::class)->listForOrganisation($this->orgaUin);
        $term  = mb_strtolower(trim($this->search));

        if ($term !== '') {
            $steps = $steps->filter(
                fn($step) => $this->displayNames($step)
                    ->contains(fn($name) => str_contains(mb_strtolower($name), $term))
            );
        }

        // Sort the whole list before slicing it into pages
        $steps = $this->sortSteps($steps);

        // Don't trust a page size sent from the browser
        $perPage = in_array((int) $this->perPage, self::PER_PAGE_OPTIONS, true)
            ? (int) $this->perPage
            : 100;

        $total = $steps->count();
        $page  = max(1, min((int) $this->getPage(), (int) ceil($total / $perPage)));

        return new LengthAwarePaginator(
            $steps->forPage($page, $perPage)->values(),
            $total,
            $perPage,
            $page,
        );
    }

    /** Header click: same column flips the direction, a new column starts ascending. */
    public function sortBy(string $field): void
    {
        if (! in_array($field, self::SORTABLE_FIELDS, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField     = $field;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
        unset($this->steps);
    }

    /** The names as shown in a table row: saved name, or the placeholder when empty. */
    protected function displayNames($step): Collection
    {
        $names = (array) $step->Intv_Step_Name;

        return collect((array) $step->placeholder_list)
            ->map(fn($placeholder, $i) => (string) (filled($names[$i] ?? null) ? $names[$i] : $placeholder));
    }

    protected function sortSteps(Collection $steps): Collection
    {
        $direction = $this->sortDirection === 'desc' ? -1 : 1;

        return $steps->sort(function ($a, $b) use ($direction) {
            $byStage = strnatcasecmp((string) $a->stage?->Stage_Name, (string) $b->stage?->Stage_Name);
            $byName  = strnatcasecmp(
                $this->displayNames($a)->implode(' '),
                $this->displayNames($b)->implode(' '),
            );

            [$primary, $secondary] = $this->sortField === 'name'
                ? [$byName, $byStage]
                : [$byStage, $byName];

            // Stage sort keeps steps in step-number order inside each stage
            if ($this->sortField === 'stage') {
                $secondary = $a->Intv_Step_Numb <=> $b->Intv_Step_Numb;
            }

            return ($primary * $direction) ?: $secondary;
        })->values();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    /** Add mode: when the stage dropdown changes, reload the rows for that stage. */
    public function updatedEditStage($value): void
    {
        if (! $this->isAdding) {
            return;
        }

        $this->resetErrorBag();
        $this->loadAddRowsForStage($value ? (string) $value : null);

        if ($value && count($this->editPlaceholders) === 0) {
            $this->addError('editStage', 'No steps found for this stage.');
        }
    }

    /** Stau_UIN => Stau_Name, used by the table badge and the modal dropdown. */
    #[Computed]
    public function statusLabels(): array
    {
        return MastStau::query()
            ->whereIn('Stau_Name', ['Active', 'Inactive'])
            ->pluck('Stau_Name', 'Stau_UIN')
            ->all();
    }

    #[Computed]
    public function stages(): Collection
    {
        return InterviewStep::query()
            ->forOrganisation($this->orgaUin)
            ->orderBy('Stage_Name')
            ->get();
    }

    /** All active stages of this organisation. */
    #[Computed]
    public function activeStages(): Collection
    {
        return $this->stages
            ->filter(fn($stage) => (int) $stage->Stage_Status === MastIntvStepService::STATUS_ACTIVE)
            ->values();
    }

    /**
     * Fixed rows for a stage: row index (0-based) => fixed step name.
     * Empty for normal stages; Joining & Onboarding => its fixed rows. Resolved server-side.
     */
    public function fixedRowLabels(?string $stageUin): array
    {
        if (! $stageUin) {
            return [];
        }

        $stage = $this->stages->firstWhere('Stage_UIN', $stageUin);

        return $stage ? MastIntvStepService::fixedStepMap($stage->Stage_Name) : [];
    }

    /**
     * Fills the modal rows for the selected stage in Add mode.
     * A stage that already has steps loads its saved rows; otherwise the rows come from
     * the organisation's step labels, with fixed rows pre-filled and everything Active.
     */
    protected function loadAddRowsForStage(?string $stageUin): void
    {
        $this->editStepUins     = [];
        $this->editPlaceholders = [];
        $this->editNames        = [];
        $this->editStatuses     = [];

        $stage = $stageUin ? $this->stages->firstWhere('Stage_UIN', $stageUin) : null;

        if (! $stage) {
            return;
        }

        $rows = MastIntvStep::query()
            ->where('Orga_UIN', $this->orgaUin)
            ->where('Intv_Stage', $stageUin)
            ->orderBy('Intv_Step_Numb')
            ->get();

        if ($rows->isNotEmpty()) {
            $this->fillFromRows($rows);
            return;
        }

        $labels = app(MastIntvStepService::class)
            ->stepLabelsForOrganisation($this->orgaUin, $stage->Stage_Name);
        $fixed = MastIntvStepService::fixedStepMap($stage->Stage_Name);

        $this->editPlaceholders = array_values($labels);

        $this->editNames = collect(array_keys($labels))
            ->map(fn($i) => $fixed[$i] ?? '')
            ->values()
            ->all();

        $this->editStatuses = collect(array_keys($labels))
            ->map(fn($i) => (string) MastIntvStepService::STATUS_ACTIVE)
            ->values()
            ->all();
    }

    /** Fills the modal from saved rows (one DB row per step, in step order). */
    protected function fillFromRows(Collection $rows): void
    {
        $this->editStepUins     = $rows->pluck('Intv_Step_UIN')->map(fn($v) => (string) $v)->values()->all();
        $this->editPlaceholders = $rows->pluck('Intv_Step_Placeholder_Type')->values()->all();

        // Saved name -> shown as value; empty -> placeholder hint shows.
        $this->editNames = $rows
            ->map(fn($row) => trim((string) $row->Intv_Step_Name))
            ->values()
            ->all();

        $this->editStatuses = $rows
            ->map(fn($row) => (string) $row->Intv_Step_Stau)
            ->values()
            ->all();
    }

    /** Opens the modal in Add mode with the first active stage selected. */
    public function openAdd(): void
    {
        $this->closeEdit();

        $this->isAdding      = true;
        $this->statusOptions = $this->statusLabels;

        $first = $this->activeStages->first();

        if ($first) {
            $this->editStage = (string) $first->Stage_UIN;
            $this->updatedEditStage($this->editStage);
        }
    }

    public function openEdit(string $uin): void
    {
        $clicked = $this->findStep($uin);

        $rows = MastIntvStep::query()
            ->where('Orga_UIN', $this->orgaUin)
            ->where('Intv_Stage', $clicked->Intv_Stage)
            ->orderBy('Intv_Step_Numb')
            ->get();

        $this->isAdding   = false;
        $this->editingUin = (string) $clicked->getKey();
        $this->editStage  = $clicked->Intv_Stage !== null ? (string) $clicked->Intv_Stage : null;

        $this->fillFromRows($rows);

        $this->statusOptions = $this->statusLabels;

        $this->resetErrorBag();
    }

    public function closeEdit(): void
    {
        $this->reset([
            'isAdding',
            'editingUin',
            'editStepUins',
            'editNames',
            'editStatuses',
            'editPlaceholders',
            'statusOptions',
            'editStage',
        ]);

        $this->resetErrorBag();
    }

    public function save(): void
    {
        $count = count($this->editPlaceholders);

        if (! $this->editStage) {
            $this->addError('editStage', 'Please select a stage.');
            return;
        }

        if ($count === 0) {
            $this->addError('editStage', 'No steps found for this stage.');
            return;
        }

        // Add: stage must be an active stage. Edit: stage must belong to this org.
        $stageRule = $this->isAdding
            ? Rule::in($this->activeStages->pluck('Stage_UIN')->map(fn($v) => (string) $v)->all())
            : Rule::exists('tbl_mast_intv_stage', 'Stage_UIN')->where('Orga_UIN', $this->orgaUin);

        $this->validate([
            'editNames'      => ['required', 'array', 'size:' . $count],
            'editNames.*'    => ['nullable', 'string', 'max:100'],
            'editStatuses'   => ['required', 'array', 'size:' . $count],
            'editStatuses.*' => ['required', Rule::in(array_keys($this->statusOptions))],
            'editStage'      => ['required', $stageRule],
        ], [
            'editStage.required'      => 'Please select a stage.',
            'editStage.in'            => 'Invalid stage selected.',
            'editStatuses.*.required' => 'Please select a status.',
            'editStatuses.*.in'       => 'Invalid status selected.',
        ]);

        // Fixed rows always use their fixed names, whatever the client sent.
        $fixedMap = $this->fixedRowLabels($this->editStage);

        // Blank stays blank (placeholder is only a hint, never saved as a name).
        $names = collect(range(0, $count - 1))
            ->map(fn($i) => $fixedMap[$i] ?? trim((string) ($this->editNames[$i] ?? '')))
            ->all();

        $filled = array_filter($names, fn($n) => $n !== '');

        if (count($filled) !== count(array_unique(array_map('mb_strtolower', $filled)))) {
            $this->addError('editNames', 'Step names must be unique.');
            return;
        }

        // Saved rows present means update, even when opened from the Add button.
        $isUpdate = $this->editStepUins !== [];

        try {
            if (! $isUpdate) {
                app(MastIntvStepService::class)->addForStage(
                    $this->orgaUin,
                    $this->userUin,
                    (string) $this->editStage,
                    $names,
                    $this->editStatuses
                );
            } else {
                $rows = MastIntvStep::query()
                    ->where('Orga_UIN', $this->orgaUin)
                    ->whereIn('Intv_Step_UIN', $this->editStepUins)
                    ->get()
                    ->keyBy(fn($row) => (string) $row->Intv_Step_UIN);

                if ($rows->count() !== $count) {
                    $this->addError('editNames', 'Steps changed while editing. Please close and reopen.');
                    return;
                }

                DB::transaction(function () use ($rows, $names, $fixedMap) {
                    $service = app(MastIntvStepService::class);

                    foreach ($this->editStepUins as $i => $stepUin) {
                        // Fixed rows are never updated.
                        if (array_key_exists($i, $fixedMap)) {
                            continue;
                        }

                        $step = $rows[$stepUin];

                        $service->updateStep($step, [
                            'Intv_Step_Name' => $names[$i],               // this row's name ('' allowed)
                            'Intv_Step_Stau' => $this->editStatuses[$i],  // this row's status
                            'Intv_Stage'     => $step->Intv_Stage,        // keep each row's own stage
                        ], $this->userUin);
                    }
                });
            }
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $key    = array_key_exists('editStage', $errors) ? 'editStage' : 'editNames';

            $this->addError($key, (string) collect($errors)->flatten()->first());
            return;
        } catch (Throwable $e) {
            report($e);
            session()->now('error', 'Could not save the interview steps. Please try again.');
            return;
        }

        unset($this->steps);
        $this->closeEdit();

        session()->now('success', $isUpdate
            ? 'Interview step updated successfully.'
            : 'Interview steps added successfully.');
    }

    protected function findStep(string $uin)
    {
        $step = app(MastIntvStepService::class)
            ->listForOrganisation($this->orgaUin)
            ->firstWhere('Intv_Step_UIN', $uin);

        abort_unless($step, 404);

        return $step;
    }
}