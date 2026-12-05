<?php

namespace App\Services\OfficeManagement;

use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GeographicalHierarchyService
{
    private const ACTIVE      = 100201;
    private const HIER        = 'tbl_mast_geog_hier';
    private const LABL        = 'tbl_mast_geog_labl';   // "Geographical Head" in the UI
    private const NAME        = 'tbl_mast_geog_name';

    /** The one system-set Primary row (seeded by the migration), shared by every organisation */
    private const PRIMARY_UIN = 10001;

    // ---------- System master ----------

    /** @return array<string,string> key => label */
    public function systemSources(): array
    {
        return [
            'country'  => 'Country',
            'state'    => 'State',
            'district' => 'District',
            'pincode'  => 'Pincode',
        ];
    }

    /** @return array<int|string,string> source row UIN => name */
    public function sourceOptions(?string $key): array
    {
        // key => [table, id column, name column]  (replace with your real master tables)
        $map = [
            'country'  => ['tbl_mast_cutr',  'Admn_Cutr_Mast_UIN', 'Name'],
            'state'    => ['tbl_mast_stat',    'Stat_UIN', 'Stat_Comp_Name'],
            'district' => ['tbl_mast_dist', 'Dist_UIN', 'Dist_Comp_Name'],
            'pincode'  => ['tbl_mast_pin_code',  'Pin_code_UIN', 'pin_code_No'],
        ];

        if (! $key || ! isset($map[$key])) {
            return [];
        }

        [$table, $id, $name] = $map[$key];

        return DB::table($table)->orderBy($name)->pluck($name, $id)->all();
    }

    private function now(int $user): array
    {
        return ['Stau_UIN' => self::ACTIVE, 'CrBy' => $user, 'CrOn' => now()];
    }

    // ---------- Primary (ONE system row, id 10001, used by all organisations) ----------

    /**
     * Returns the shared Primary row. It is seeded by the migration;
     * the insert below only runs as a safety net if the row is missing.
     * ($orga is kept so existing callers do not change.)
     */
    public function ensurePrimary(int $orga, int $user): object
    {
        $row = DB::table(self::HIER)->where('Gehy_UIN', self::PRIMARY_UIN)->first();

        if (! $row) {
            throw new \RuntimeException('System Primary (10001) is missing from tbl_mast_geog_hier. Run the migration that seeds it.');
        }

        return $row;
    }

    /** UIN of Primary (default value of the "Under" dropdown) */
    public function primaryUin(int $orga, int $user): int
    {
        return (int) $this->ensurePrimary($orga, $user)->Gehy_UIN;
    }

    // ---------- Step 1: geographical hierarchy ----------

    /** Flat list in tree order (Primary first), each row has ->depth and ->Parn_Name */
    public function hierarchies(int $orga): Collection
    {
        $all = DB::table(self::HIER . ' as h')
            ->leftJoin(self::HIER . ' as p', 'p.Gehy_UIN', '=', 'h.Parn_Gehy_UIN')
            ->where(function ($q) use ($orga) {
                $q->where('h.Orga_UIN', $orga)                 // this organisation's own hierarchies
                    ->orWhere('h.Gehy_UIN', self::PRIMARY_UIN);  // + the shared Primary
            })
            ->orderBy('h.Gehy_UIN')
            ->get(['h.*', 'p.Gehy_Name as Parn_Name']);

        $byParent = $all->groupBy(fn($r) => (int) $r->Parn_Gehy_UIN);
        $out      = collect();

        $walk = function (int $parent, int $depth) use (&$walk, $byParent, $out) {
            foreach ($byParent->get($parent, []) as $row) {
                $row->depth = $depth;
                $out->push($row);
                $walk((int) $row->Gehy_UIN, $depth + 1);
            }
        };
        $walk(0, 0);

        return $out;
    }

    public function createHierarchy(int $orga, int $user, int $parent, string $name): int
    {
        $name = trim($name);

        if ($name === '' || mb_strlen($name) > 100) {
            throw new DomainException('Enter a geographical hierarchy name (max 100 characters).');
        }

        // the parent is either the shared Primary or one of this organisation's own hierarchies
        $parentRow = DB::table(self::HIER)
            ->where('Gehy_UIN', $parent)
            ->where(function ($q) use ($orga) {
                $q->where('Orga_UIN', $orga)->orWhere('Gehy_UIN', self::PRIMARY_UIN);
            })
            ->first();

        if (! $parentRow) {
            throw new DomainException('Select a valid parent.');
        }

        // one parent -> one child hierarchy, except Primary which can have many
        if (
            ! $parentRow->Gehy_Syst
            && DB::table(self::HIER)->where('Orga_UIN', $orga)->where('Parn_Gehy_UIN', $parent)->exists()
        ) {
            throw new DomainException('This hierarchy already has one hierarchy under it. Only one is allowed.');
        }

        return (int) DB::table(self::HIER)->insertGetId([
            'Orga_UIN' => $orga,                 // the hierarchy belongs to the organisation that creates it
            'Parn_Gehy_UIN' => $parent,
            'Gehy_Name' => $name,
            'Gehy_Syst' => 0,
        ] + $this->now($user));
    }

    public function deleteHierarchy(int $orga, int $uin): void
    {
        if ($uin === self::PRIMARY_UIN) {
            throw new DomainException('Primary is system generated and cannot be deleted.');
        }

        $row = DB::table(self::HIER)->where('Orga_UIN', $orga)->where('Gehy_UIN', $uin)->first();

        if (! $row) {
            throw new DomainException('Geographical hierarchy not found.');
        }
        if ($row->Gehy_Syst) {
            throw new DomainException('Primary is system generated and cannot be deleted.');
        }
        if (DB::table(self::HIER)->where('Orga_UIN', $orga)->where('Parn_Gehy_UIN', $uin)->exists()) {
            throw new DomainException('Delete the hierarchy under it first.');
        }
        if (DB::table(self::LABL)->where('Orga_UIN', $orga)->where('Gehy_UIN', $uin)->exists()) {
            throw new DomainException('Delete its head first.');
        }

        DB::table(self::HIER)->where('Gehy_UIN', $uin)->delete();
    }

    // ---------- Step 2: geographical head (one per hierarchy) ----------

    public function labels(int $orga): Collection
    {
        return DB::table(self::LABL . ' as l')
            ->join(self::HIER . ' as h', 'h.Gehy_UIN', '=', 'l.Gehy_UIN')
            ->where('l.Orga_UIN', $orga)
            ->orderBy('h.Gehy_UIN')
            ->get(['l.*', 'h.Gehy_Name', 'h.Parn_Gehy_UIN']);
    }

    public function createLabel(int $orga, int $user, int $hier, string $name, string $type): void
    {
        $name = trim($name);

        // The UI calls it "Administrator"; the database stores it as "Self".
        if ($type === 'Administrator') {
            $type = 'Self';
        }

        if ($name === '' || mb_strlen($name) > 100) {
            throw new DomainException('Enter a geographical head (max 100 characters).');
        }

        $head = DB::table(self::HIER)->where('Orga_UIN', $orga)->where('Gehy_UIN', $hier)->first();

        if (! $head || $head->Gehy_Syst) {
            throw new DomainException('Select a geographical hierarchy.');
        }
        if (DB::table(self::LABL)->where('Orga_UIN', $orga)->where('Gehy_UIN', $hier)->exists()) {
            throw new DomainException('This hierarchy already has a head. Only one is allowed.');
        }
        if (! in_array($type, ['Self', 'System'], true)) {
            throw new DomainException('Invalid mode.');
        }

        // The system master (Country, State, ...) is NOT chosen here; it is chosen per name in Step 3.
        DB::table(self::LABL)->insert([
            'Orga_UIN' => $orga,
            'Gehy_UIN' => $hier,
            'Gelb_Name' => $name,
            'Gelb_Type' => $type,
            'Gelb_Srce' => null,
        ] + $this->now($user));
    }

    public function deleteLabel(int $orga, int $uin): void
    {
        if (DB::table(self::NAME)->where('Orga_UIN', $orga)->where('Gelb_UIN', $uin)->exists()) {
            throw new DomainException('Delete the geographical names under this head first.');
        }

        DB::table(self::LABL)->where('Orga_UIN', $orga)->where('Gelb_UIN', $uin)->delete();
    }

    // ---------- Step 3: geographical name (many per head) ----------

    public function names(int $orga): Collection
    {
        return DB::table(self::NAME . ' as n')
            ->join(self::LABL . ' as l', 'l.Gelb_UIN', '=', 'n.Gelb_UIN')
            ->leftJoin(self::NAME . ' as p', 'p.Genm_UIN', '=', 'n.Parn_Genm_UIN')
            ->where('n.Orga_UIN', $orga)
            ->orderBy('l.Gehy_UIN')->orderBy('n.Genm_Name')
            ->get(['n.*', 'l.Gelb_Name', 'p.Genm_Name as Parn_Name']);
    }

    /**
     * Which parent names may a new name under $labelUin pick from?
     * Hierarchy directly under Primary => no parent needed.
     */
    public function parentScope(int $orga, int $labelUin): array
    {
        $none  = ['needed' => false, 'parent_head' => null, 'parent_label' => null, 'options' => collect()];
        $label = DB::table(self::LABL)->where('Orga_UIN', $orga)->where('Gelb_UIN', $labelUin)->first();

        if (! $label) {
            return $none;
        }

        $head       = DB::table(self::HIER)->where('Gehy_UIN', $label->Gehy_UIN)->first();
        $parentHead = $head ? DB::table(self::HIER)->where('Gehy_UIN', $head->Parn_Gehy_UIN)->first() : null;

        if (! $parentHead || $parentHead->Gehy_Syst) {
            return $none;
        }

        $parentLabel = DB::table(self::LABL)->where('Orga_UIN', $orga)->where('Gehy_UIN', $parentHead->Gehy_UIN)->first();

        return [
            'needed'       => true,
            'parent_head'  => $parentHead->Gehy_Name,
            'parent_label' => $parentLabel,
            'options'      => $parentLabel
                ? DB::table(self::NAME)->where('Orga_UIN', $orga)->where('Gelb_UIN', $parentLabel->Gelb_UIN)->orderBy('Genm_Name')->get()
                : collect(),
        ];
    }

    public function createName(int $orga, int $user, int $labelUin, string $name, ?int $parentName, ?string $sourceKey, ?int $sourceUin): void
    {
        $label = DB::table(self::LABL)->where('Orga_UIN', $orga)->where('Gelb_UIN', $labelUin)->first();

        if (! $label) {
            throw new DomainException('Select a geographical head.');
        }

        // System head: pick the master (Country, State, District, Pincode...) and then a value from it
        if ($label->Gelb_Type === 'System') {
            if (! $sourceKey || ! array_key_exists($sourceKey, $this->systemSources())) {
                throw new DomainException('Select a system master.');
            }

            $options = $this->sourceOptions($sourceKey);

            if (! $sourceUin || ! isset($options[$sourceUin])) {
                throw new DomainException('Select a value from the master.');
            }
            $name = $options[$sourceUin];
        } else {
            // Administrator head: the name is typed in a textbox
            $sourceKey = null;
            $sourceUin = null;
        }

        $name = trim($name);

        if ($name === '' || mb_strlen($name) > 150) {
            throw new DomainException('Enter a geographical name (max 150 characters).');
        }

        // Parent rule: must be a name of the parent hierarchy's head
        $scope  = $this->parentScope($orga, $labelUin);
        $parent = 0;

        if ($scope['needed']) {
            if (! $scope['parent_label']) {
                throw new DomainException('Create the head for "' . $scope['parent_head'] . '" first.');
            }
            if (! $parentName || ! $scope['options']->contains('Genm_UIN', $parentName)) {
                throw new DomainException('Select the parent under "' . $scope['parent_head'] . '".');
            }
            $parent = $parentName;
        }

        $dup = DB::table(self::NAME)->where('Orga_UIN', $orga)->where('Gelb_UIN', $labelUin)
            ->where('Parn_Genm_UIN', $parent)->whereRaw('LOWER(Genm_Name) = ?', [mb_strtolower($name)])->exists();

        if ($dup) {
            throw new DomainException('This name already exists under the same parent.');
        }

        DB::table(self::NAME)->insert([
            'Orga_UIN' => $orga,
            'Gelb_UIN' => $labelUin,
            'Parn_Genm_UIN' => $parent,
            'Genm_Name' => $name,
            'Genm_Srce' => $sourceKey,        // which master the value came from
            'Genm_Srce_UIN' => $sourceUin,    // row picked from that master
        ] + $this->now($user));
    }

    public function deleteName(int $orga, int $uin): void
    {
        if (DB::table(self::NAME)->where('Orga_UIN', $orga)->where('Parn_Genm_UIN', $uin)->exists()) {
            throw new DomainException('Delete the names under it first.');
        }

        DB::table(self::NAME)->where('Orga_UIN', $orga)->where('Genm_UIN', $uin)->delete();
    }

    // ---------- Live preview: Primary -> names tree ----------

    public function tree(int $orga): array
    {
        $rows = DB::table(self::NAME . ' as n')
            ->join(self::LABL . ' as l', 'l.Gelb_UIN', '=', 'n.Gelb_UIN')
            ->where('n.Orga_UIN', $orga)
            ->orderBy('n.Genm_Name')
            ->get(['n.Genm_UIN', 'n.Parn_Genm_UIN', 'n.Genm_Name', 'l.Gelb_Name']);

        $byParent = $rows->groupBy(fn($r) => (int) $r->Parn_Genm_UIN);
        $out      = [['name' => 'Primary', 'label' => 'System', 'depth' => 0]];

        $walk = function (int $parent, int $depth) use (&$walk, $byParent, &$out) {
            foreach ($byParent->get($parent, []) as $r) {
                $out[] = ['name' => $r->Genm_Name, 'label' => $r->Gelb_Name, 'depth' => $depth];
                $walk((int) $r->Genm_UIN, $depth + 1);
            }
        };
        $walk(0, 1);

        return $out;
    }
}
