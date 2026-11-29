<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JobArrangementSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $rows = [
            [
                'Armt_UIN'  => 1001,
                'Armt_Name' => 'On-Site',
                'Armt_Desp' => "Works at the organization's designated workplace. Example : Accountant working from the office.",
            ],
            [
                'Armt_UIN'  => 1002,
                'Armt_Name' => 'Remote',
                'Armt_Desp' => "Works outside the organization's office. Example : Developer working from home.",
            ],
            [
                'Armt_UIN'  => 1003,
                'Armt_Name' => 'Hybrid',
                'Armt_Desp' => 'Combines office-based and remote working. Example : Employee working 3 days in office and 2 days remotely.',
            ],
            [
                'Armt_UIN'  => 1004,
                'Armt_Name' => 'Field-Based',
                'Armt_Desp' => 'Works at customer locations or external project sites. Example : Sales executive visiting customers.',
            ],
        ];

        $rows = array_map(fn($row) => $row + [
            'Stau_UIN' => 101,
            'CrBy'     => 102,
            'CrOn'     => $now,
        ], $rows);

        // Safe to re-run: existing rows are updated, not duplicated
        DB::table('hr_mast_arrgment_name')->upsert(
            $rows,
            ['Armt_UIN'],
            ['Armt_Name', 'Armt_Desp', 'Stau_UIN']
        );
    }
}
