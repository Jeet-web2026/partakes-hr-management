<?php

return [
    // Stau_UIN (tbl_mast_stat.Stat_UIN) used for an active row
    'active_status' => 1,

    // Session keys that hold the logged-in user / organisation UIN (same as CandidateFlags)
    'session' => [
        'user' => 'user_uin',
        'org'  => 'orga_uin',
    ],

    // "System" layers pull their values from an existing master table.
    // ADJUST table / key / name to your real country and state masters.
    'system_sources' => [
        'country' => ['label' => 'Country', 'table' => 'tbl_mast_cutr', 'key' => 'Cutr_UIN', 'name' => 'Cutr_Name'],
        'state'   => ['label' => 'State',   'table' => 'tbl_mast_stet', 'key' => 'Stet_UIN', 'name' => 'Stet_Name'],
    ],
];
