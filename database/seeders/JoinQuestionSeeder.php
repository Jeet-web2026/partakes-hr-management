<?php

namespace Database\Seeders;

use App\Models\MastJoinQstn;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JoinQuestionSeeder extends Seeder
{
    private const STATUS_ACTIVE = 101;
    private const CREATED_BY = 102;

    private const QUESTIONS = [
        [100001, 'Payroll', 'Employee Code', '(Unique code in same organization)'],
        [100002, 'Payroll', 'Organization Group Code', 'Organization Group Code'],
        [100003, 'Payroll', 'Joining Date', 'Not Applicable'],
        [100004, 'Payroll', 'Organization Group Joining Date', 'Not Applicable'],
        [100005, 'Payroll', 'Engagement Type', 'Pert Time/Full Time'],
        [100006, 'Payroll', 'Joining Type', 'Physically / Virtually'],
        [100007, 'Payroll', 'Internet / Wifi Password', 'Yes / No'],
        [100008, 'Payroll', 'Employee Office Email', null],
        [100009, 'Payroll', 'Used Own Laptop', 'Yes / No'],
        [100010, 'Payroll', 'Own Laptop Identification Number', null],
        [100011, 'Payroll', 'Printer driver Install in Laptop', 'Yes / No'],
        [100012, 'Payroll', 'Transportation Facility', 'Office pickup and drop, if provided.'],
        [100013, 'Payroll', 'First Day induction Activity', 'Yes / No'],
        [100014, 'Payroll', 'Generate Software Credential', 'Yes / No'],
        [100015, 'Payroll', 'Mobile Device ID & Description', null],
        [100016, 'Payroll', 'Tab Device ID & Description', null],
        [100017, 'Payroll', 'Laptop Device ID & Description', null],
        [100018, 'Payroll', 'Other Device Name, ID & Description', null],
        [100019, 'Payroll', '2 Wheeler No & Description', null],
        [100020, 'Payroll', '4 Wheeler No & Description', null],
        [100021, 'Payroll', 'Resignation Intimation', 'Verbal/email/writen letter'],
        [100022, 'Payroll', 'Resign Letter Attachment', 'Browse'],
        [100023, 'Payroll', 'Approved By', '(Employee Name)'],
        [100024, 'Payroll', 'Last Working Date :', 'Not Applicable'],
        [100025, 'Payroll', 'Separation Type', null],
        [100026, 'Payroll', 'Appointment Letter No', null],
        [100027, 'Payroll', 'Employment Agreement', 'Yes / No'],
        [100028, 'Payroll', 'Employee Handbook', 'Yes / No'],
        [100029, 'Payroll', 'Confidentiality Agreement (NDA)', 'Yes / No'],
        [100030, 'Payroll', 'Code of Conduct Document', 'Yes / No'],
        [100031, 'Payroll', 'Joining Kit', 'Yes / No'],
        [100032, 'Payroll', 'Employee Identification Card', 'Yes / No'],
        [100033, 'Payroll', 'Access Card No', 'Yes / No'],
        [100034, 'Payroll', 'SIM Number', null],
        [100035, 'Payroll', 'Visiting Card', 'Yes / No'],
        [100036, 'Payroll', 'Parking Pass No', null],
        [100037, 'Payroll', 'Storage Key No', null],
        [100038, 'Payroll', 'Locker Key No', null],
        [100039, 'Payroll', 'Corporate Credit Card Number', null],
        [100040, 'Payroll', 'Corporate Debit Card Number', null],
    ];

    public function run(): void
    {
        $now = now();

        $rows = array_map(fn(array $q) => [
            'Join_Qstn_UIN' => $q[0],
            'Join_Catg'     => $q[1],
            'Join_Qstn'     => $q[2],
            'Join_Answ'     => $q[3],
            'Isue_Dt'       => MastJoinQstn::DATE_APPLICABLE,
            'Stau_UIN'      => self::STATUS_ACTIVE,
            'CrBy'          => self::CREATED_BY,
            'CrOn'          => $now,
            'NoBy'          => null,
            'MoOn'          => null,
        ], self::QUESTIONS);

        // Idempotent: safe to re-run; CrBy / CrOn are not overwritten on update.
        DB::table('hr_mast_Join_Qstn')->upsert(
            $rows,
            ['Join_Qstn_UIN'],
            ['Join_Catg', 'Join_Qstn', 'Join_Answ', 'Isue_Dt', 'Stau_UIN']
        );
    }
}
