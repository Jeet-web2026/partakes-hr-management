<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TranJoinAnsw extends Model
{
    public const CREATED_AT = 'CrOn';
    public const UPDATED_AT = 'MoOn';

    protected $table = 'hr_tran_join_Answ';
    protected $primaryKey = 'Join_Qstn_Tran_UIN';

    protected $fillable = [
        'Orga_UIN',
        'Empl_UIN',
        'Join_Qstn_UIN',
        'Join_Qstn_Answ',
        'Join_Isue_Dt',
        'Status',
        'CrBy',
        'MoBy',
    ];

    protected $casts = [
        'Join_Isue_Dt' => 'date',
        'Status' => 'integer',
        'CrOn' => 'datetime',
        'MoOn' => 'datetime',
    ];

    public function question(): BelongsTo
    {
        return $this->belongsTo(MastJoinQstn::class, 'Join_Qstn_UIN', 'Join_Qstn_UIN');
    }
}
