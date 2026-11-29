<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MastStauSeeder extends Seeder
{
    private const TRIGGER = 'before_tbl_mast_stau_insert';

    public function run(): void
    {
        $org = 101;

        $user    = 'General User can use';
        $mark    = 'To Mark as an non in';

        $rows = [
            [2,      'Blank',                '',                      103],
            [101,    'System Own',           'System Keep the owne',  102],

            [100201, 'Active',               'General User can Sel',  103],
            [100202, 'Inactive',             'General User can Sel',  103],
            [100203, 'Update',               'General User can onl',  103],
            [100204, 'Pending',              $user,                   103],
            [100205, 'Close',                'General User can Vie',  103],
            [100206, 'Not Verify',           $user,                   103],
            [100207, 'Verifyed',             $user,                   103],
            [100208, 'Audited',              $user,                   103],
            [100209, 'Delete',               'General User can not',  103],
            [100210, 'Hide',                 '',                      103],
            [100211, 'Yes',                  '',                      103],
            [100212, 'NO',                   '',                      103],
            [100213, 'Individual',           'To Mark for an indiv',  103],
            [100214, 'Organization',         $mark,                   103],
            [100215, 'Approved',             $mark,                   103],
            [100216, 'Rejected',             $mark,                   103],

            // Candidate stages
            [100501, 'New Candidate',        $mark,                   103],
            [100502, 'Candidate Short List', $mark,                   103],
            [100503, 'Schedule Interview',   $mark,                   103],
            [100504, 'Candidate Selected',   $mark,                   103],
            [100505, 'Offer Letter Issued',  $mark,                   103],
            [100506, 'Offer Accepted',       $mark,                   103],
            [100507, 'Not Interested',       $mark,                   103],

            // Employee posting statuses
            [100601, 'Join',                 $mark,                   103],
            [100602, 'Suspend',              $mark,                   103],
            [100603, 'Transfer',             $mark,                   103],
            [100604, 'Deputation',           $mark,                   103],
            [100605, 'Hold',                 $mark,                   103],
            [100606, 'Absconding',           $mark,                   103],
            [100607, ' Job Abandonment',     $mark,                   103],
            [100608, 'Resigned',             $mark,                   103],
        ];

        $data = array_map(fn($r) => [
            'Stau_UIN'  => $r[0],
            'Orga_UIN'  => $org,
            'Stau_Name' => $r[1],
            'Stau_Desp' => $r[2],
            'CrBy'      => $r[3],
            'MoBy'      => $r[3],
            'MoOn'      => null,
            'VfOn'      => null,
            'VfBy'      => $r[3],
        ], $rows);

        // The table has a BEFORE INSERT trigger that overwrites Stau_UIN with the
        // current timestamp. That would break these fixed IDs, so drop it while
        // seeding and put it back afterwards.
        $hadTrigger = DB::table('information_schema.TRIGGERS')
            ->where('TRIGGER_SCHEMA', DB::getDatabaseName())
            ->where('TRIGGER_NAME', self::TRIGGER)
            ->exists();

        DB::unprepared('DROP TRIGGER IF EXISTS ' . self::TRIGGER);

        try {
            DB::table('tbl_mast_stau')->upsert(
                $data,
                ['Stau_UIN'],
                ['Orga_UIN', 'Stau_Name', 'Stau_Desp', 'CrBy', 'MoBy', 'MoOn', 'VfOn', 'VfBy']
            );
        } finally {
            if ($hadTrigger) {
                DB::unprepared(
                    'CREATE TRIGGER ' . self::TRIGGER . ' BEFORE INSERT ON tbl_mast_stau '
                        . 'FOR EACH ROW SET new.Stau_UIN = UNIX_TIMESTAMP(NOW())'
                );
            }
        }
    }
}
