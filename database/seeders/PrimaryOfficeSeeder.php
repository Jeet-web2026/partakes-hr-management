<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PrimaryOfficeSeeder extends Seeder
{
    /** The one system-set Primary Office, shared by every organisation */
    public const PRIMARY_OFFICE_UIN = 10001;

    public function run(): void
    {
        // insertOrIgnore: safe to run again, an existing Primary row is left untouched
        DB::table('tbl_mast_ofic')->insertOrIgnore([
            'Ofic_UIN' => self::PRIMARY_OFFICE_UIN,
            'Parn_Ofic_UIN' => 0,          // top of the tree
            'Hiky_UIN' => 0,               // not tied to an office type
            'Orga_UIN' => 0,               // system row, belongs to no organisation
            'Ofic_Code' => 'PRIMARY',
            'Ofic_Name' => 'Primary Office',
            'Stau_UIN' => 100201,          // active
            'CrBy' => 0,
            'CrOn' => now(),
        ]);
    }
}