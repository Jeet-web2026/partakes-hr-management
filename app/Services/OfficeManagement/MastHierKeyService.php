<?php

namespace App\Services\OfficeManagement;

use App\Enums\OfficeLevel;
use App\Models\HierKey;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MastHierKeyService
{
    /** An organisation can have at most 7 levels (Primary is level 1) */
    public const MAX_LEVELS = 7;

    public function listForOrganisation(string $orgaUin, string $search = '', ?OfficeLevel $level = null): Collection
    {
        // every hierarchy of the organisation, so the parent name shows even when the search hides the parent
        $names = HierKey::query()
            ->where('Orga_UIN', $orgaUin)
            ->pluck('Hiky_Levl_Name', 'Hiky_UIN');

        $rows = HierKey::query()
            ->with(['creator', 'modifier', 'status'])
            ->where('Orga_UIN', $orgaUin)
            ->when($search !== '', fn($q) => $q->where('Hiky_Levl_Name', 'like', "%{$search}%"))
            ->when($level, fn($q) => $q->where('Hiky_Levl', $level->value))
            ->orderBy('Hiky_Levl')
            ->get();

        foreach ($rows as $row) {
            $parent = (int) $row->Parn_Hiky_UIN;

            // display only, not saved
            $row->Parent_Name = $parent === 0
                ? OfficeLevel::Global->label()
                : ($names[$parent] ?? '-');
        }

        return $rows;
    }

    public function find(string $orgaUin, string $uin): ?HierKey
    {
        return HierKey::where('Orga_UIN', $orgaUin)->whereKey($uin)->first();
    }

    public function create(string $orgaUin, int $parentUin, string $name, int $status, string $userUin): HierKey
    {
        $level = $this->levelFor($orgaUin, $parentUin);

        return HierKey::create([
            'Orga_UIN' => $orgaUin,
            'Parn_Hiky_UIN' => $parentUin,
            'Hiky_Levl' => $level,
            'Hiky_Levl_Name' => $name,
            'Stau_UIN' => $status,
            'CrBy' => $userUin,
        ]);
    }

    public function update(HierKey $hierKey, array $data, string $userUin): HierKey
    {
        $parent = (int) ($data['Parn_Hiky_UIN'] ?? $hierKey->Parn_Hiky_UIN);

        // moved under another parent
        if ($parent !== (int) $hierKey->Parn_Hiky_UIN) {
            $hasChild = HierKey::query()
                ->where('Orga_UIN', $hierKey->Orga_UIN)
                ->where('Parn_Hiky_UIN', $hierKey->getKey())
                ->exists();

            if ($hasChild || $parent === (int) $hierKey->getKey()) {
                throw ValidationException::withMessages([
                    'formLevel' => 'This office has a child office under it, so its parent cannot be changed.',
                ]);
            }

            $data['Hiky_Levl'] = $this->levelFor((string) $hierKey->Orga_UIN, $parent);
        }

        $hierKey->fill($data + [
            'MoBy' => $userUin,
            'MoOn' => now(),
        ])->save();

        return $hierKey;
    }

    public function delete(HierKey $hierKey, string $userUin): void
    {
        // A hierarchy that has a child hierarchy under it cannot be deleted
        $hasChild = HierKey::query()
            ->where('Orga_UIN', $hierKey->Orga_UIN)
            ->where('Parn_Hiky_UIN', $hierKey->getKey())
            ->exists();

        if ($hasChild) {
            throw ValidationException::withMessages([
                'delete' => 'Delete the child office under it first.',
            ]);
        }

        // Block deletion while offices still use this level
        $inUse = DB::table('tbl_mast_office')
            ->where('Hiky_UIN', $hierKey->getKey())
            ->whereNull('DeOn')
            ->exists();

        if ($inUse) {
            throw ValidationException::withMessages([
                'delete' => 'This level is used by existing offices and cannot be deleted.',
            ]);
        }

        // Direct update so the soft delete doesn't touch the Modified columns
        HierKey::whereKey($hierKey->getKey())->update([
            'DeBy' => $userUin,
            'DeOn' => now(),
        ]);
    }

    /** Level of a new row = parent level + 1 (Primary is level 1) */
    protected function levelFor(string $orgaUin, int $parentUin): int
    {
        if ($parentUin === 0) {
            return OfficeLevel::Global->value + 1;
        }

        $parent = HierKey::query()
            ->where('Orga_UIN', $orgaUin)
            ->whereKey($parentUin)
            ->first();

        if (! $parent) {
            throw ValidationException::withMessages([
                'formLevel' => 'Select a valid parent office.',
            ]);
        }

        $level = (int) $parent->Hiky_Levl + 1;

        if ($level > self::MAX_LEVELS) {
            throw ValidationException::withMessages([
                'formLevel' => 'An organisation can have at most ' . self::MAX_LEVELS . ' levels.',
            ]);
        }

        return $level;
    }

    protected function assertLevelIsFree(string $orgaUin, int $level, mixed $ignoreUin = null): void
    {
        $exists = HierKey::query()
            ->where('Orga_UIN', $orgaUin)
            ->where('Hiky_Levl', $level)
            ->when($ignoreUin, fn($q) => $q->whereKeyNot($ignoreUin))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'formLevel' => 'This parent office already has a child office under it.',
            ]);
        }
    }

    /**
     * Parent Office dropdown: "Primary" (always first, not stored) + the organisation's own hierarchies below it.
     * An option is disabled when that parent already has a child or the 7-level limit is reached.
     *
     * @return array<int,array{uin:int,name:string,disabled:bool}>
     */
    public function parentOptions(string $orgaUin, mixed $ignoreUin = null): array
    {
        $rows = HierKey::query()
            ->where('Orga_UIN', $orgaUin)
            ->when($ignoreUin, fn($q) => $q->whereKeyNot($ignoreUin))   // the row being edited is not its own parent
            ->orderBy('Hiky_Levl')
            ->get(['Hiky_UIN', 'Parn_Hiky_UIN', 'Hiky_Levl', 'Hiky_Levl_Name']);

        $hasChild = $rows->pluck('Parn_Hiky_UIN')->map(fn($v) => (int) $v)->flip();

        $options = [[
            'uin' => 0,
            'name' => OfficeLevel::Global->label(),   // Primary
            'disabled' => $hasChild->has(0),
        ]];

        foreach ($rows as $row) {
            $uin = (int) $row->Hiky_UIN;

            $options[] = [
                'uin' => $uin,
                'name' => (string) $row->Hiky_Levl_Name,
                'disabled' => $hasChild->has($uin) || ((int) $row->Hiky_Levl + 1) > self::MAX_LEVELS,
            ];
        }

        return $options;
    }
}
