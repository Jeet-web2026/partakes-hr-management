<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MastJoinQstn extends Model
{
    public const CREATED_AT = 'CrOn';
    public const UPDATED_AT = 'MoOn';

    public const DATE_APPLICABLE = 'Applicable';
    public const DATE_NOT_APPLICABLE = 'Not Applicable';

    protected $table = 'hr_mast_Join_Qstn';
    protected $primaryKey = 'Join_Qstn_UIN';

    protected $fillable = [
        'Join_Catg',
        'Join_Qstn',
        'Join_Answ',
        'Isue_Dt',
        'Stau_UIN',
        'CrBy',
        'NoBy',
    ];

    protected $casts = [
        'Stau_UIN' => 'integer',
        'CrOn' => 'datetime',
        'MoOn' => 'datetime',
    ];

    public function answers(): HasMany
    {
        return $this->hasMany(TranJoinAnsw::class, 'Join_Qstn_UIN', 'Join_Qstn_UIN');
    }

    public function hasIssueDate(): bool
    {
        return $this->Isue_Dt === self::DATE_APPLICABLE;
    }
}
