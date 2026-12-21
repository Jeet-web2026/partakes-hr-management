<?php

namespace App\Services\ApplicationManagement;

use App\Jobs\CreateDefaultInterviewStepsJob;
use App\Models\MastIntvStep;
use App\Repositories\Contracts\InterviewStepRepositoryInterface;
use App\Repositories\Contracts\MastIntvStepRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MastIntvStepService
{
    public const STATUS_ACTIVE   = 100201;
    public const STATUS_INACTIVE = 100202;

    /** Organisation whose rows in tbl_mast_intv_step act as the template. */
    public const TEMPLATE_ORGA_UIN = '101';

    /** Stage whose named rows are locked (fixed name, always active, not editable). */
    public const OFFER_ACCEPTED_STAGE = 'Joining & Onboarding';

    public function __construct(
        protected MastIntvStepRepositoryInterface $steps,
        protected InterviewStepRepositoryInterface $stageInterface
    ) {}

    /* ---------------------------------------------------------------------
     | Template helpers (read live from org 101, no cache)
     * ------------------------------------------------------------------- */


    public function stepLabelsForOrganisation(string $orgaUin, ?string $stageName): array
    {
        $rows = MastIntvStep::query()
            ->with('stage')
            ->where('Orga_UIN', $orgaUin)
            ->whereNull('Del_By')
            ->orderBy('Intv_Step_Numb')
            ->get()
            ->reject(fn($s) => self::isFixedStageName($s->stage?->Stage_Name)); // fixed stage's rows differ, skip

        $sourceStage = $rows->first()?->Intv_Stage;

        $labels = $rows
            ->where('Intv_Stage', $sourceStage)
            ->mapWithKeys(fn($s) => [((int) $s->Intv_Step_Numb) - 1 => $s->Intv_Step_Placeholder_Type])
            ->all();

        if (empty($labels)) {
            $labels = self::stepLabelsForStage($stageName); // org 101 fallback
        }

        return array_replace($labels, self::fixedStepMap($stageName));
    }
    public static function isFixedStageName(?string $name): bool
    {
        return mb_strtolower(trim((string) $name)) === mb_strtolower(self::OFFER_ACCEPTED_STAGE);
    }

    /** Org 101's step rows for a stage name, ordered by step number. */
    protected static function templateRowsForStage(?string $stageName): SupportCollection
    {
        $wanted = mb_strtolower(trim((string) $stageName));

        return MastIntvStep::query()
            ->with('stage')
            ->where('Orga_UIN', self::TEMPLATE_ORGA_UIN)
            ->whereNull('Del_By')
            ->orderBy('Intv_Step_Numb')
            ->get()
            ->filter(fn($s) => mb_strtolower(trim((string) $s->stage?->Stage_Name)) === $wanted)
            ->values();
    }

    /**
     * Fixed rows for a stage: row index (0-based) => fixed step name.
     * Only the Offer Accepted stage has fixed rows (template rows that carry a name).
     */
    public static function fixedStepMap(?string $stageName): array
    {
        if (! self::isFixedStageName($stageName)) {
            return [];
        }

        return self::templateRowsForStage($stageName)
            ->filter(fn($s) => filled($s->Intv_Step_Name))
            ->mapWithKeys(fn($s) => [((int) $s->Intv_Step_Numb) - 1 => $s->Intv_Step_Placeholder_Type])
            ->all();
    }

    /** Step labels (placeholders) for a stage, row index (0-based) => label. */
    public static function stepLabelsForStage(?string $stageName): array
    {
        return self::templateRowsForStage($stageName)
            ->mapWithKeys(fn($s) => [((int) $s->Intv_Step_Numb) - 1 => $s->Intv_Step_Placeholder_Type])
            ->all();
    }

    /* ---------------------------------------------------------------------
     | Queries
     * ------------------------------------------------------------------- */

    public function queryForOrganisation(string $orgaUin): Builder
    {
        return $this->steps->queryForOrganisation($orgaUin);
    }

    public function listForOrganisation(string $orgaUin): Collection
    {
        return $this->steps->allForOrganisation($orgaUin);
    }

    /* ---------------------------------------------------------------------
     | Creation / sync
     * ------------------------------------------------------------------- */

    public function ensureDefaultStepsQueued(string $orgaUin, string $userId): void
    {
        // Always dispatch: the job creates missing rows and refreshes existing ones from org 101.
        if ($orgaUin === self::TEMPLATE_ORGA_UIN) {
            return;
        }

        CreateDefaultInterviewStepsJob::dispatch($orgaUin, $userId);
    }

    /**
     * Sync this organisation's steps with org 101:
     *  - missing rows are created (stage remapped by Stage_Name, Cr_By/Mo_By = logged-in user)
     *  - existing rows get the template's placeholder; fixed rows also get the template's name/status
     *  - user-edited name/status on editable rows are left untouched
     */
    public function createDefaultSteps(string $orgaUin, string $userId): void
    {
        if ($orgaUin === self::TEMPLATE_ORGA_UIN) {
            return;
        }

        // template stage id => lower-cased stage name
        $templateStages = $this->stageInterface->getActive(self::TEMPLATE_ORGA_UIN)
            ->mapWithKeys(fn($s) => [(string) $s->getKey() => mb_strtolower(trim($s->Stage_Name))]);

        // this organisation's stages keyed by lower-cased stage name
        $orgStages = $this->stageInterface->getActive($orgaUin)
            ->keyBy(fn($s) => mb_strtolower(trim($s->Stage_Name)));

        $templateRows = MastIntvStep::query()
            ->where('Orga_UIN', self::TEMPLATE_ORGA_UIN)
            ->whereNull('Del_By')
            ->orderBy('Intv_Step_Numb')
            ->get()
            ->groupBy(fn($r) => (string) $r->Intv_Stage);

        DB::transaction(function () use ($orgaUin, $userId, $templateStages, $orgStages, $templateRows) {
            foreach ($templateRows as $templateStageId => $rows) {
                $stageName = $templateStages[(string) $templateStageId] ?? null;
                $orgStage  = $stageName ? $orgStages->get($stageName) : null;

                if (! $orgStage) {
                    continue; // this organisation has no matching stage
                }

                foreach ($rows as $row) {
                    $existing = MastIntvStep::query()
                        ->where('Orga_UIN', $orgaUin)
                        ->where('Intv_Stage', $orgStage->getKey())
                        ->where('Intv_Step_Numb', $row->Intv_Step_Numb)
                        ->first();

                    $isFixed = filled($row->Intv_Step_Name);

                    if (! $existing) {
                        $this->steps->create([
                            'Intv_Step_Numb'             => $row->Intv_Step_Numb,
                            'Intv_Step_Name'             => $row->Intv_Step_Name,
                            'Intv_Step_Placeholder_Type' => $row->Intv_Step_Placeholder_Type,
                            'Intv_Step_Stau'             => $row->Intv_Step_Stau,
                            'Orga_UIN'                   => $orgaUin,
                            'Cr_By'                      => $userId,
                            'Mo_By'                      => $userId,
                            'Intv_Stage'                 => $orgStage->getKey(),
                        ]);

                        continue;
                    }

                    $changes = ['Intv_Step_Placeholder_Type' => $row->Intv_Step_Placeholder_Type];

                    if ($isFixed) {
                        $changes['Intv_Step_Name'] = $row->Intv_Step_Name;
                        $changes['Intv_Step_Stau'] = $row->Intv_Step_Stau;
                    }

                    $changes['Mo_By'] = $userId;

                    $this->steps->update($existing, $changes);
                }
            }
        });

        DB::table('tbl_mast_intv_stage')
            ->where('Orga_UIN', $orgaUin)
            ->update(['Stage_Status' => self::STATUS_ACTIVE]);
    }

    /**
     * Create all step rows for one stage (used by the "Add" flow).
     *
     * Labels come from org 101's template rows for this stage. Names/statuses come
     * from the given arrays, except fixed rows (Offer Accepted) whose names and
     * status are forced from the template (client input ignored).
     */
    public function createStepsForStage(
        string $orgaUin,
        string $userId,
        $stage,
        array $names = [],
        array $statuses = [],
        int|string $defaultStatus = self::STATUS_ACTIVE
    ): void {
        $fixedMap = self::fixedStepMap($stage->Stage_Name);
        $labels   = $this->stepLabelsForOrganisation($orgaUin, $stage->Stage_Name);
        
        DB::transaction(function () use ($orgaUin, $userId, $stage, $fixedMap, $labels, $names, $statuses, $defaultStatus) {
            foreach ($labels as $i => $label) {
                $isFixed = array_key_exists($i, $fixedMap);
                $name    = $isFixed ? $label : trim((string) ($names[$i] ?? ''));

                $this->steps->create([
                    'Intv_Step_Numb'             => $i + 1,
                    'Intv_Step_Name'             => $name !== '' ? $name : null,
                    'Intv_Step_Placeholder_Type' => $label,
                    'Intv_Step_Stau'             => $isFixed
                        ? self::STATUS_ACTIVE
                        : ($statuses[$i] ?? $defaultStatus),
                    'Orga_UIN'                   => $orgaUin,
                    'Cr_By'                      => $userId,
                    'Mo_By'                      => $userId,
                    'Intv_Stage'                 => $stage->getKey(),
                ]);
            }
        });
    }

    /**
     * "Add" flow from the Interview Steps page: validates the stage, then
     * creates all of its step rows.
     *
     * @throws ValidationException
     */
    public function addForStage(
        string $orgaUin,
        string $userId,
        string $stageUin,
        array $names,
        array $statuses
    ): void {
        $stage = $this->stageInterface->getActive($orgaUin)
            ->first(fn($s) => (string) $s->getKey() === $stageUin);

        if (! $stage) {
            throw ValidationException::withMessages([
                'editStage' => 'Invalid or inactive stage.',
            ]);
        }

        if (MastIntvStep::query()->where('Intv_Stage', $stage->getKey())->exists()) {
            throw ValidationException::withMessages([
                'editStage' => 'This stage already has interview steps.',
            ]);
        }

        $this->createStepsForStage($orgaUin, $userId, $stage, $names, $statuses);
    }

    /* ---------------------------------------------------------------------
     | Update / delete
     * ------------------------------------------------------------------- */

    /**
     * @throws ValidationException when the step is one of a stage's fixed steps
     */
    public function updateStep(MastIntvStep $step, array $data, string $userId): MastIntvStep
    {
        $fixedMap = self::fixedStepMap($step->stage?->Stage_Name);

        if (array_key_exists(((int) $step->Intv_Step_Numb) - 1, $fixedMap)) {
            throw ValidationException::withMessages([
                'editNames' => 'This step is fixed and cannot be edited.',
            ]);
        }

        $changes = array_intersect_key(
            $data,
            array_flip(['Intv_Step_Name', 'Intv_Step_Stau', 'Intv_Stage'])
        );

        $changes['Mo_By'] = $userId;

        return $this->steps->update($step, $changes);
    }

    public function deleteStep(MastIntvStep $step, string $userId): bool
    {
        return $this->steps->softDelete($step, $userId);
    }
}
