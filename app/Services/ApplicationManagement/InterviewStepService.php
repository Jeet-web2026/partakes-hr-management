<?php

namespace App\Services\ApplicationManagement;

use App\Models\InterviewStep;
use App\Repositories\Contracts\InterviewStepRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InterviewStepService
{
    private const TEMPLATE_ORG = '101';

    public function __construct(
        private readonly InterviewStepRepositoryInterface $steps,
    ) {}

    public function list(bool $onlyActive = false, string $orgUin): Collection
    {
        return $onlyActive ? $this->steps->getActive($orgUin) : $this->steps->all();
    }

    public function create(array $data): InterviewStep
    {
        return $this->steps->create($data);
    }

    public function update(InterviewStep $step, array $data): InterviewStep
    {
        return $this->steps->update($step, $data);
    }

    public function delete(InterviewStep $step): bool
    {
        return $this->steps->delete($step);
    }

    public function seedDefaults(string $orgUin, string $userUin): int
    {
        return DB::transaction(function () use ($orgUin, $userUin) {
            $templates = InterviewStep::query()
                ->forOrganisation(self::TEMPLATE_ORG)
                ->where('Cr_By', self::TEMPLATE_ORG)
                ->orderBy('Stage_UIN')
                ->lockForUpdate()
                ->get();

            if (InterviewStep::query()->forOrganisation($orgUin)->exists()) {
                return 0;
            }

            foreach ($templates as $index => $template) {
                $template->replicate()->forceFill([
                    'Orga_UIN'   => $orgUin,
                    'Cr_By'      => $userUin,
                    'Mo_By'      => $userUin,
                    'Stage_Sort' => $index + 1,
                ])->save();
            }

            return $templates->count();
        });
    }

    public function listForOrganisation(string $orgaUin): Collection
    {
        return InterviewStep::query()
            ->with('status')
            ->forOrganisation($orgaUin)
            // Template rows (Orga_UIN = 101) are seed data only and must not
            // appear in the report. They are copied to each new org on setup.
            ->where('Orga_UIN', '!=', self::TEMPLATE_ORG)
            ->orderBy('Stage_Sort')
            ->get();
    }

    public function updateStep(InterviewStep $stage, array $data, string $userUin): InterviewStep
    {
        $duplicate = InterviewStep::query()
            ->forOrganisation($stage->Orga_UIN)
            ->where('Stage_Name', $data['Stage_Name'])
            ->whereKeyNot($stage->getKey())
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'editName' => 'A stage with this name already exists.',
            ]);
        }

        $stage->update($data + ['Mo_By' => $userUin]);

        return $stage;
    }
}
