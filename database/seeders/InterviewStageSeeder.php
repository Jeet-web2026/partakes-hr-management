<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InterviewStageSeeder extends Seeder
{
    private const ORGA_UIN = '101';
    private const USER_ID  = '101';

    private const STATUS_ACTIVE   = 100201;
    private const STATUS_INACTIVE = 100202;

    /**
     * Stage name (tbl_mast_intv_stage.Stage_Name) => 7 step labels.
     * "fixed" = row index (0-based) that is locked: name forced, always active.
     */
    private function definitions(): array
    {
        $defaults = [
            'Introduction',
            'Written / Skill Test 1',
            'Intimate',
            'Verbal Interview Round 1',
            'Verbal Interview Round 2',
            'Verbal Interview Final Round',
            'Salary Expectation/Negotiation',
        ];

        $offerAccepted = $defaults;
        $fixedNames = [
            4 => 'Offer letter issued/ acceptance',
            5 => 'Employee document update',
            6 => 'Employee joining & posting',
        ];
        foreach ($fixedNames as $i => $name) {
            $offerAccepted[$i] = $name;
        }

        return [
            'Manpower Requisition' => ['labels' => $defaults,      'fixed' => []],
            'Joining & Onboarding' => ['labels' => $offerAccepted, 'fixed' => array_keys($fixedNames)],
        ];
    }

    public function run(): void
    {
        DB::transaction(function () {
            foreach ($this->definitions() as $stageName => $def) {
                $stageUin = DB::table('tbl_mast_intv_stage')
                    ->where('Orga_UIN', self::ORGA_UIN)
                    ->where('Stage_Name', $stageName)
                    ->value('Stage_UIN'); // <-- adjust if your PK column is named differently

                if (! $stageUin) {
                    $this->command?->warn("Stage '{$stageName}' not found for org " . self::ORGA_UIN . ' — skipped.');
                    continue;
                }

                foreach ($def['labels'] as $i => $label) {
                    $isFixed = in_array($i, $def['fixed'], true);

                    DB::table('tbl_mast_intv_step')->updateOrInsert(
                        [
                            'Orga_UIN'       => self::ORGA_UIN,
                            'Intv_Stage'     => $stageUin,
                            'Intv_Step_Numb' => $i + 1,
                        ],
                        [
                            'Intv_Step_Name'             => $isFixed ? $label : null,
                            'Intv_Step_Placeholder_Type' => $label,
                            'Intv_Step_Stau'             => $isFixed ? self::STATUS_ACTIVE : self::STATUS_INACTIVE,
                            'Cr_By'                      => self::USER_ID,
                            'Mo_By'                      => self::USER_ID,
                        ]
                    );
                }
            }
        });
    }
}