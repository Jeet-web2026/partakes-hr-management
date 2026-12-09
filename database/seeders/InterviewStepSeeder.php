<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InterviewStepSeeder extends Seeder
{
    public function run(): void
    {
        // [Stage_UIN, Stage_Name, Stge_Desp, Stage_Sort]
        $groups = [
            '101' => [
                [10001, 'Manpower Requisition', 'Department raises a requirement for a new employee.', 1],
                [10002, 'Requisition Approval', 'Department Head → HR → Management approval, as applicable.', 1],
                [10003, 'Job Posting & Sourcing', 'Publish vacancy, collect applications and source candidates.', 1],
                [10004, 'Application Screening', 'Review CV, qualifications, experience and eligibility.', 1],
                [10005, 'Initial HR Screening', 'Verify candidate interest, salary expectations, availability and basic suitability.', 1],
                [10006, 'Interview Process', 'Conduct the required interview rounds and record evaluations.', 1],
                [10007, 'Final Evaluation & Selection', 'Consolidate interview scores and obtain selection approval.', 1],
                [10008, 'Background Verification', 'Verify employment, education, references and other required documents.', 1],
                [10009, 'Offer Management', 'Generate offer, issue it and track candidate acceptance.', 1],
                [10010, 'Joining & Onboarding', 'Confirm joining date and complete onboarding formalities.', 1],
            ],
        ];

        $rows = [];

        foreach ($groups as $orgaUin => $stages) {
            // PHP turns numeric array keys into integers
            $orgaUin = (string) $orgaUin;

            foreach ($stages as [$uin, $name, $description, $sort]) {
                $rows[] = [
                    'Stage_UIN'    => $uin,
                    'Stage_Name'   => $name,
                    'Stge_Desp'    => $description,
                    'Stage_Sort'   => $sort,
                    'Stage_Status' => 100201,
                    'Orga_UIN'     => $orgaUin,
                    'Cr_By'        => $orgaUin,
                    'Mo_By'        => $orgaUin,
                    'Cr_On'        => '2026-11-29 04:55:13',
                    'Mo_On'        => '2026-11-29 04:55:13',
                    'created_at'   => null,
                    'updated_at'   => null,
                ];
            }
        }

        // Existing rows stay as they are, so edits made in the app survive a re-run
        DB::table('tbl_mast_intv_stage')->upsert($rows, ['Stage_UIN'], ['Stage_UIN']);
    }
}
