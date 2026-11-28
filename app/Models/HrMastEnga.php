<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrMastEnga extends Model
{
    protected $table = 'hr_mast_enga_name';

    protected $primaryKey = 'Enga_UIN';

    public $timestamps = false;

    protected $fillable = [
        'Enga_UIN',
        'Enga_Name',
        'Enga_Type',
        'Pyrl_Aply',
        'Enga_Desp',
        'Stau_UIN',
        'CrBy',
        'CrOn',
        'MoBy',
        'MoOn',
    ];

    protected $casts = [
        'CrOn' => 'datetime',
        'MoOn' => 'datetime',
    ];
}
