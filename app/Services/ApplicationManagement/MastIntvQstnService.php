<?php

namespace App\Services\ApplicationManagement;

use App\Models\MastIntvQstn;
use App\Repositories\Contracts\MastIntvQstnRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MastIntvQstnService
{
    private const USAGE_TABLE  = 'tbl_mast_intv_query_and_status_update';
    private const USAGE_COLUMN = 'Ques_UIN';

    // ADJUST: department master table / columns
    private const DEPT_TABLE = 'tbl_mast_dept';

    public function __construct(protected MastIntvQstnRepositoryInterface $questions) {}

    public function listForOrganisation(string $orgaUin, ?string $search = null): Collection
    {
        return $this->questions->listForOrganisation($orgaUin, $search);
    }

    public function find(string $orgaUin, string $uin): ?MastIntvQstn
    {
        return $this->questions->findInOrganisation($orgaUin, $uin);
    }

    public function create(
        string $orgaUin,
        string $text,
        string|int $status,
        string $userUin,
        int $marks,
        string $deptUin,
    ): MastIntvQstn {
        return MastIntvQstn::create([
            'Question_Text'  => $text,
            'Qstn_Mark'      => $marks,
            'Intv_qstn_Stau' => $status,
            'Dept_UIN'       => $deptUin,
            'Orga_UIN'       => $orgaUin,
            'Cr_By'          => $userUin,
            'Mo_By'          => $userUin,
        ]);
    }

    public function update(MastIntvQstn $question, array $data, string $userId): MastIntvQstn
    {
        if ($this->isUsed($question)) {
            throw ValidationException::withMessages([
                'formText' => 'This question has already been used and can no longer be edited.',
            ]);
        }

        $changes = array_intersect_key(
            $data,
            array_flip(['Question_Text', 'Intv_qstn_Stau', 'Qstn_Mark', 'Dept_UIN'])
        );

        if (isset($changes['Question_Text'])) {
            $changes['Question_Text'] = trim($changes['Question_Text']);
        }

        $changes['Mo_By'] = $userId;

        return $this->questions->update($question, $changes);
    }

    public function delete(MastIntvQstn $question, string $userId): bool
    {
        if ($this->isUsed($question)) {
            throw ValidationException::withMessages([
                'delete' => 'This question is used for other employees and cannot be deleted.',
            ]);
        }

        return $this->questions->softDelete($question, $userId);
    }

    public function paginateForOrganisation(string $orgaUin, string $search = '', int $perPage = 50): LengthAwarePaginator
    {
        return $this->questions->paginateForOrganisation($orgaUin, $search, $perPage);
    }

    public function isUsed(MastIntvQstn $question): bool
    {
        return in_array($question->getKey(), $this->usedUins([$question->getKey()]), true);
    }

    /**
     * One query for a whole page of rows (no N+1).
     * Returns the subset of $uins that are already used.
     */
    public function usedUins(array $uins): array
    {
        if (! $uins) {
            return [];
        }

        return DB::table(self::USAGE_TABLE)
            // ->whereNull('deleted_at')   // ADJUST: if the usage table is soft-deleted
            ->whereIn(self::USAGE_COLUMN, $uins)
            ->distinct()
            ->pluck(self::USAGE_COLUMN)
            ->map(fn ($v) => (string) $v)
            ->all();
    }

    /** Departments for the dropdown (id => name). */
    public function departmentsForOrganisation(string $orgaUin): \Illuminate\Support\Collection
    {
        return DB::table(self::DEPT_TABLE)           // ADJUST table / column names
            ->where('Orga_UIN', $orgaUin)
            ->orderBy('Dept_Name')
            ->pluck('Dept_Name', 'Dept_UIN');
    }

    public function departmentExists(string $orgaUin, string $deptUin): bool
    {
        return DB::table(self::DEPT_TABLE)
            ->where('Orga_UIN', $orgaUin)
            ->where('Dept_UIN', $deptUin)
            ->exists();
    }
}