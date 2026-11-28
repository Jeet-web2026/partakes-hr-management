<?php

namespace Database\Seeders;

use App\Models\HrMastEnga;
use Illuminate\Database\Seeder;

class HrMastEngaSeeder extends Seeder
{
    public function run(): void
    {
        // [Enga_UIN, Enga_Name, Enga_Type, Pyrl_Aply, Enga_Desp]
        $rows = [
            [1001, 'Employee', 'Full-Time Employee', 'Yes', 'Works regular full working hours. Example : Accountant working 8 hours daily.'],
            [1002, 'Employee', 'Part-Time Employee', 'Yes', 'Works fewer hours than the normal full-time schedule. Example : Receptionist working 4 hours daily.'],
            [1003, 'Employee', 'Fixed-Term Employee', 'Yes', 'Appointed for a predetermined period. Example : HR executive appointed for 12 months.'],
            [1004, 'Employee', 'Contractual Employee', 'Yes', 'Directly employed under specified contractual terms. Example : IT support executive appointed for one year.'],
            [1005, 'Employee', 'Temporary Employee', 'Yes', 'Hired for a short-term staffing requirement. Example : Data entry operator hired for 3 months.'],
            [1006, 'Employee', 'Casual Employee', 'Yes', 'Engaged for occasional or irregular work. Example : Warehouse helper called when required.'],
            [1007, 'Employee', 'Seasonal Employee', 'Yes', 'Hired to meet seasonal business requirements. Example : Tea processing workers during harvesting season.'],
            [1008, 'Employee', 'Job-Sharing Employee', 'Yes', 'Shares one full-time position with another employee. Example : Two employees sharing one administrative position.'],
            [1009, 'Training', 'Intern', 'Yes, No', 'Engaged to gain practical experience. Example : B.Com student working in accounts for 3 months.'],
            [1010, 'Training', 'Trainee', 'Yes, No', 'Engaged for structured job-related skill development. Example : Graduate undergoing software development training.'],
            [1011, 'Training', 'Apprentice', 'Yes, No', 'Engaged under a formal apprenticeship arrangement. Example : ITI student undergoing industrial apprenticeship.'],
            [1012, 'External', 'Consultant', 'No', 'Provides specialized professional advice or expertise. Example : Financial consultant advising on tax planning.'],
            [1013, 'External', 'Freelancer', 'No', 'Completes independent assignments or deliverables. Example : Designer creating marketing materials.'],
            [1014, 'External', 'Retainer-Based Professional', 'No', 'Provides ongoing services against a periodic fee. Example : Legal advisor receiving monthly fees.'],
            [1015, 'External', 'Project-Based Professional', 'No', 'Engaged to complete a defined external project. Example : Developer building an inventory system.'],
            [1016, 'External', 'Outsourced / Third-Party Personnel', 'Yes, No', 'Supplied by an external agency or service provider. Example : Security guards supplied by an agency.'],
        ];

        $now = now();

        $data = array_map(fn(array $row) => [
            'Enga_UIN'  => $row[0],
            'Enga_Name' => $row[1],
            'Enga_Type' => $row[2],
            'Pyrl_Aply' => $row[3],
            'Enga_Desp' => $row[4],
            'Stau_UIN'  => 101,
            'CrBy'      => 102,
            'CrOn'      => $now,
            'MoBy'      => null,
            'MoOn'      => null,
        ], $rows);

        // Safe to re-run: keeps the original CrBy/CrOn and MoBy/MoOn
        HrMastEnga::upsert(
            $data,
            ['Enga_UIN'],
            ['Enga_Name', 'Enga_Type', 'Pyrl_Aply', 'Enga_Desp', 'Stau_UIN']
        );
    }
}
