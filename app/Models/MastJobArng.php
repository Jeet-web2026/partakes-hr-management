<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MastJobArng extends Model
{
    protected $table = 'hr_mast_arrgment_name';
    protected $primaryKey = 'Armt_UIN';

    public const CREATED_AT = 'CrOn';
    public const UPDATED_AT = 'MoOn';

    protected $fillable = [
        'Armt_Name',
        'Armt_Desp',
        'Stau_UIN',
        'CrBy',
        'MoBy',
    ];

    public function postings(): HasMany
    {
        return $this->hasMany(EmplPosting::class, 'Armt_UIN', 'Armt_UIN');
    }
}
