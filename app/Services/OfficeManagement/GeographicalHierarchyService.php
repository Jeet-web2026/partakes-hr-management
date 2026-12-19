<?php

namespace App\Services\OfficeManagement;

use DomainException;
use Illuminate\Pagination\LengthAwarePaginator;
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

    /** key => [table, id column, name column]  (replace with your real master tables) */
    private function sourceMap(): array
    {
        return [
            'country'  => ['tbl_mast_cutr',     'Admn_Cutr_Mast_UIN', 'Name'],
            'state'    => ['tbl_mast_stat',     'Stat_UIN',           'Stat_Comp_Name'],
            'district' => ['tbl_mast_dist',     'Dist_UIN',           'Dist_Comp_Name'],
            'pincode'  => ['tbl_mast_pin_code', 'Pin_code_UIN',       'pin_code_No'],
        ];
    }

    private function sourceMapNew(): array
    {
        return [
            'country' => [
                'table' => 'tbl_mast_cutr',
                'id' => 'Admn_Cutr_Mast_UIN',
                'name' => 'Name',
            ],

            'state' => [
                'table' => 'tbl_mast_stat',
                'id' => 'Stat_UIN',
                'name' => 'Stat_Comp_Name',
                'parent' => [
                    'table' => 'tbl_mast_cutr',
                    'id' => 'Admn_Cutr_Mast_UIN',
                    'name' => 'Name',
                    'foreign_key' => 'Cutr_UIN',
                ],
            ],

            'district' => [
                'table' => 'tbl_mast_dist',
                'id' => 'Dist_UIN',
                'name' => 'Dist_Comp_Name',
                'parent' => [
                    'table' => 'tbl_mast_stat',
                    'id' => 'Stat_UIN',
                    'name' => 'Stat_Comp_Name',
                    'foreign_key' => 'Stat_UIN',
                ],
            ],

            'pincode' => [
                'table' => 'tbl_mast_pin_code',
                'id' => 'Pin_code_UIN',
                'name' => 'pin_code_No',
            ],
        ];
    }

    /**
     * Values of the chosen master (searchable, capped so big masters like pincode stay fast).
     *
     * @return array<int|string,string> source row UIN => name
     */
    public function sourceOptions(
        ?string $key,
        ?string $search = null,
        int $limit = 300
    ): array {
        $map = $this->sourceMapNew();

        if (! $key || ! isset($map[$key])) {
            return [];
        }

        $config = $map[$key];

        $query = DB::table($config['table'] . ' as source')
            ->select([
                "source.{$config['id']} as source_uin",
                "source.{$config['name']} as source_name",
            ]);

        if (isset($config['parent'])) {
            $parent = $config['parent'];

            $query->leftJoin(
                $parent['table'] . ' as parent',
                "source.{$parent['foreign_key']}",
                '=',
                "parent.{$parent['id']}"
            );

            $query->addSelect(
                "parent.{$parent['name']} as parent_name"
            );
        }

        if ($search !== null && trim($search) !== '') {
            $query->where(
                "source.{$config['name']}",
                'like',
                '%' . trim($search) . '%'
            );
        }

        return $query
            ->orderBy("source.{$config['name']}")
            ->limit($limit)
            ->get()
            ->mapWithKeys(function ($row) {
                $text = $row->source_name;

                if (isset($row->parent_name) && $row->parent_name !== '') {
                    $text .= ' < ' . $row->parent_name;
                }

                return [
                    $row->source_uin => $text,
                ];
            })
            ->all();
    }

    /**
     * Names of specific picked master rows (right-side "selected" list + saving).
     *
     * @param  array<int,int>  $uins
     * @return array<int|string,string> source row UIN => name
     */
    public function sourceNames(?string $key, array $uins): array
    {
        $map = $this->sourceMap();

        if (! $key || ! isset($map[$key]) || ! $uins) {
            return [];
        }

        [$table, $id, $name] = $map[$key];

        return DB::table($table)->whereIn($id, $uins)->orderBy($name)->pluck($name, $id)->all();
    }

    private function now(int $user): array
    {
        return ['Stau_UIN' => self::ACTIVE, 'CrBy' => $user, 'CrOn' => now()];
    }

    // ---------- Primary (ONE system row, id 10001, used by all organisations) ----------

    /**
     * Returns the shared Primary row. It is seeded by the migration;
     * this only checks that it exists.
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

    /**
     * Flat list in tree order (Primary first), each row has ->depth, ->Parn_Name
     * and ->has_child (true when another hierarchy or a head sits under it).
     */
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

        // hierarchies that already have a child hierarchy
        $hasChildHier = $all->pluck('Parn_Gehy_UIN')->map(fn($v) => (int) $v)->flip();

        // hierarchies that already have a head
        $hasHead = DB::table(self::LABL)->where('Orga_UIN', $orga)
            ->pluck('Gehy_UIN')->map(fn($v) => (int) $v)->flip();

        $byParent = $all->groupBy(fn($r) => (int) $r->Parn_Gehy_UIN);
        $out      = collect();

        $walk = function (int $parent, int $depth) use (&$walk, $byParent, $out, $hasChildHier, $hasHead) {
            foreach ($byParent->get($parent, []) as $row) {
                $uin = (int) $row->Gehy_UIN;

                $row->depth     = $depth;
                $row->has_child = $hasChildHier->has($uin) || $hasHead->has($uin);
                $out->push($row);
                $walk($uin, $depth + 1);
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
        // if (
        //     ! $parentRow->Gehy_Syst
        //     && DB::table(self::HIER)->where('Orga_UIN', $orga)->where('Parn_Gehy_UIN', $parent)->exists()
        // ) {
        //     throw new DomainException('This hierarchy already has one hierarchy under it. Only one is allowed.');
        // }

        return (int) DB::table(self::HIER)->insertGetId([
            'Orga_UIN' => $orga,                 // the hierarchy belongs to the organisation that creates it
            'Parn_Gehy_UIN' => $parent,
            'Gehy_Name' => $name,
            'Gehy_Syst' => 0,
        ] + $this->now($user));
    }

    /** Rename a hierarchy. Only the name changes; Primary cannot be renamed. */
    public function renameHierarchy(int $orga, int $uin, string $name): void
    {
        $name = trim($name);

        if ($name === '' || mb_strlen($name) > 100) {
            throw new DomainException('Enter a geographical hierarchy name (max 100 characters).');
        }

        $row = DB::table(self::HIER)->where('Orga_UIN', $orga)->where('Gehy_UIN', $uin)->first();

        if (! $row) {
            throw new DomainException('Geographical hierarchy not found.');
        }
        if ($row->Gehy_Syst) {
            throw new DomainException('Primary is system generated and cannot be edited.');
        }

        DB::table(self::HIER)->where('Orga_UIN', $orga)->where('Gehy_UIN', $uin)->update(['Gehy_Name' => $name]);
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

    /** Each row has ->has_child (true when names exist under the head). */
    public function labels(int $orga): Collection
    {
        $rows = DB::table(self::LABL . ' as l')
            ->join(self::HIER . ' as h', 'h.Gehy_UIN', '=', 'l.Gehy_UIN')
            ->where('l.Orga_UIN', $orga)
            ->orderBy('h.Gehy_UIN')
            ->get(['l.*', 'h.Gehy_Name', 'h.Parn_Gehy_UIN']);

        $hasNames = DB::table(self::NAME)->where('Orga_UIN', $orga)
            ->distinct()->pluck('Gelb_UIN')->map(fn($v) => (int) $v)->flip();

        // plain foreach on purpose: Collection::each() stops when the callback returns false
        foreach ($rows as $r) {
            $r->has_child = $hasNames->has((int) $r->Gelb_UIN);
        }

        return $rows;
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

    /** Rename a head. Only the name changes (hierarchy and mode stay as they are). */
    public function renameLabel(int $orga, int $uin, string $name): void
    {
        $name = trim($name);

        if ($name === '' || mb_strlen($name) > 100) {
            throw new DomainException('Enter a geographical head (max 100 characters).');
        }

        if (! DB::table(self::LABL)->where('Orga_UIN', $orga)->where('Gelb_UIN', $uin)->exists()) {
            throw new DomainException('Geographical head not found.');
        }

        DB::table(self::LABL)->where('Orga_UIN', $orga)->where('Gelb_UIN', $uin)->update(['Gelb_Name' => $name]);
    }

    public function deleteLabel(int $orga, int $uin): void
    {
        if (DB::table(self::NAME)->where('Orga_UIN', $orga)->where('Gelb_UIN', $uin)->exists()) {
            throw new DomainException('Delete the geographical names under this head first.');
        }

        DB::table(self::LABL)->where('Orga_UIN', $orga)->where('Gelb_UIN', $uin)->delete();
    }

    // ---------- Step 3: geographical name (many per head, each under a parent) ----------

    /** Total names (tab badge) */
    public function nameCount(int $orga): int
    {
        return DB::table(self::NAME)->where('Orga_UIN', $orga)->count();
    }

    /** One name row (used by the inline edit) */
    public function findName(int $orga, int $uin): ?object
    {
        return DB::table(self::NAME)->where('Orga_UIN', $orga)->where('Genm_UIN', $uin)->first();
    }

    /**
     * Paginated + searchable names. Search matches the name, its head and its parent.
     * Each row has ->has_child (true when another name sits under it).
     */
    public function namesPage(int $orga, ?string $search = null, int $perPage = 10): LengthAwarePaginator
    {
        $q = DB::table(self::NAME . ' as n')
            ->join(self::LABL . ' as l', 'l.Gelb_UIN', '=', 'n.Gelb_UIN')
            ->leftJoin(self::NAME . ' as p', 'p.Genm_UIN', '=', 'n.Parn_Genm_UIN')
            ->where('n.Orga_UIN', $orga);

        $search = trim((string) $search);

        if ($search !== '') {
            $like = '%' . $search . '%';

            $q->where(function ($w) use ($like) {
                $w->where('n.Genm_Name', 'like', $like)
                    ->orWhere('l.Gelb_Name', 'like', $like)
                    ->orWhere('p.Genm_Name', 'like', $like);
            });
        }

        $paginator = $q->orderBy('l.Gehy_UIN')
            ->orderBy('n.Genm_Name')
            ->select(['n.*', 'l.Gelb_Name', 'p.Genm_Name as Parn_Name'])
            ->paginate($perPage);

        // has_child only for the rows on this page
        $ids = $paginator->getCollection()->pluck('Genm_UIN')->all();

        $parents = $ids
            ? DB::table(self::NAME)->where('Orga_UIN', $orga)
            ->whereIn('Parn_Genm_UIN', $ids)->distinct()
            ->pluck('Parn_Genm_UIN')->map(fn($v) => (int) $v)->flip()
            : collect();

        foreach ($paginator->getCollection() as $r) {
            $r->has_child = $parents->has((int) $r->Genm_UIN);
        }

        return $paginator;
    }

    /** Administrator head: one typed name */
    public function createName(int $orga, int $user, int $labelUin, string $name, int $parent = 0): void
    {
        $label = DB::table(self::LABL)->where('Orga_UIN', $orga)->where('Gelb_UIN', $labelUin)->first();

        if (! $label) {
            throw new DomainException('Select a geographical head.');
        }
        if ($label->Gelb_Type === 'System') {
            throw new DomainException('This is a system head. Select values from a system master.');
        }

        $name = trim($name);

        if ($name === '' || mb_strlen($name) > 150) {
            throw new DomainException('Enter a geographical name (max 150 characters).');
        }

        $parent = $this->resolveParent($orga, $labelUin, $parent);

        $dup = DB::table(self::NAME)->where('Orga_UIN', $orga)->where('Gelb_UIN', $labelUin)
            ->where('Parn_Genm_UIN', $parent)->whereRaw('LOWER(Genm_Name) = ?', [mb_strtolower($name)])->exists();

        if ($dup) {
            throw new DomainException('This name already exists under this head.');
        }

        DB::table(self::NAME)->insert([
            'Orga_UIN' => $orga,
            'Gelb_UIN' => $labelUin,
            'Parn_Genm_UIN' => $parent,
            'Genm_Name' => $name,
            'Genm_Srce' => null,
            'Genm_Srce_UIN' => null,
        ] + $this->now($user));
    }

    /**
     * System head: save many values of one master (Country / State / District / Pincode) at once.
     * Values already saved under the head are skipped.
     *
     * @param  array<int,int|string>  $sourceUins
     * @return int number of rows added
     */
    public function createSystemNames(int $orga, int $user, int $labelUin, ?string $sourceKey, array $sourceUins, int $parent = 0): int
    {
        $label = DB::table(self::LABL)->where('Orga_UIN', $orga)->where('Gelb_UIN', $labelUin)->first();

        if (! $label) {
            throw new DomainException('Select a geographical head.');
        }
        if ($label->Gelb_Type !== 'System') {
            throw new DomainException('This is an administrator head. Type the name instead.');
        }

        $parent = $this->resolveParent($orga, $labelUin, $parent);
        if (! $sourceKey || ! array_key_exists($sourceKey, $this->systemSources())) {
            throw new DomainException('Select a system master.');
        }

        $uins = array_values(array_unique(array_map('intval', $sourceUins)));

        if (! $uins) {
            throw new DomainException('Select at least one value.');
        }

        $names = $this->sourceNames($sourceKey, $uins);

        if (count($names) !== count($uins)) {
            throw new DomainException('Some selected values are invalid.');
        }

        $already = DB::table(self::NAME)
            ->where('Orga_UIN', $orga)
            ->where('Gelb_UIN', $labelUin)
            ->where('Genm_Srce', $sourceKey)
            ->whereIn('Genm_Srce_UIN', $uins)
            ->pluck('Genm_Srce_UIN')
            ->map(fn($v) => (int) $v)
            ->all();

        $rows = [];

        foreach ($names as $uin => $name) {
            if (in_array((int) $uin, $already, true)) {
                continue;
            }

            $rows[] = [
                'Orga_UIN' => $orga,
                'Gelb_UIN' => $labelUin,
                'Parn_Genm_UIN' => $parent,
                'Genm_Name' => $name,
                'Genm_Srce' => $sourceKey,        // which master the value came from
                'Genm_Srce_UIN' => (int) $uin,    // row picked from that master
            ] + $this->now($user);
        }

        if (! $rows) {
            throw new DomainException('All selected values are already added under this head.');
        }

        DB::table(self::NAME)->insert($rows);

        return count($rows);
    }

    /**
     * Rename a geographical name. Only the name changes; head, parent and
     * system-master link (Genm_Srce / Genm_Srce_UIN) stay as they are.
     */
    public function renameName(int $orga, int $uin, string $name): void
    {
        $name = trim($name);

        if ($name === '' || mb_strlen($name) > 150) {
            throw new DomainException('Enter a geographical name (max 150 characters).');
        }

        $row = DB::table(self::NAME)->where('Orga_UIN', $orga)->where('Genm_UIN', $uin)->first();

        if (! $row) {
            throw new DomainException('Geographical name not found.');
        }

        $dup = DB::table(self::NAME)
            ->where('Orga_UIN', $orga)
            ->where('Gelb_UIN', $row->Gelb_UIN)
            ->where('Parn_Genm_UIN', $row->Parn_Genm_UIN)
            ->where('Genm_UIN', '!=', $uin)
            ->whereRaw('LOWER(Genm_Name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($dup) {
            throw new DomainException('This name already exists under this head.');
        }

        DB::table(self::NAME)->where('Orga_UIN', $orga)->where('Genm_UIN', $uin)->update(['Genm_Name' => $name]);
    }

    public function deleteName(int $orga, int $uin): void
    {
        if (DB::table(self::NAME)->where('Orga_UIN', $orga)->where('Parn_Genm_UIN', $uin)->exists()) {
            throw new DomainException('Delete the names under it first.');
        }

        DB::table(self::NAME)->where('Orga_UIN', $orga)->where('Genm_UIN', $uin)->delete();
    }

    // ---------- Live preview: hierarchy -> its names -> child hierarchy ----------

    /**
     * Rows in display order. 'type' is head (hierarchy + its head) or value (name + parent name).
     *
     * @return array<int,array{type:string,depth:int,name:string,label:?string,parent:?string}>
     */
    public function tree(int $orga): array
    {
        $labels = $this->labels($orga)->keyBy(fn($l) => (int) $l->Gehy_UIN);

        $names = DB::table(self::NAME)->where('Orga_UIN', $orga)->orderBy('Genm_Name')
            ->get(['Genm_UIN', 'Gelb_UIN', 'Parn_Genm_UIN', 'Genm_Name']);

        $nameById = $names->pluck('Genm_Name', 'Genm_UIN');
        $byLabel  = $names->groupBy(fn($r) => (int) $r->Gelb_UIN);

        $heads = $this->hierarchies($orga);
        $known = $heads->pluck('Gehy_UIN')->map(fn($i) => (int) $i)->flip();

        $childrenOf = $heads
            ->sortBy('Gehy_UIN')
            ->groupBy(fn($h) => (int) ($h->Parn_Gehy_UIN ?? 0));

        $roots = $heads->filter(
            fn($h) => ! $h->Parn_Gehy_UIN || ! $known->has((int) $h->Parn_Gehy_UIN)
        )->sortBy('Gehy_UIN');

        $out  = [];
        $seen = [];

        $walk = function ($h, int $depth) use (&$walk, &$out, &$seen, $childrenOf, $labels, $byLabel, $nameById) {
            $uin = (int) $h->Gehy_UIN;

            if (isset($seen[$uin])) {
                return;
            }
            $seen[$uin] = true;

            $label = $labels->get($uin);

            $out[] = [
                'type'   => 'head',
                'depth'  => $depth,
                'name'   => $h->Gehy_Name,
                'label'  => $h->Gehy_Syst ? 'System' : $label?->Gelb_Name,
                'parent' => null,
            ];

            if ($label) {
                foreach ($byLabel->get((int) $label->Gelb_UIN, []) as $n) {
                    $out[] = [
                        'type'   => 'value',
                        'depth'  => $depth + 1,
                        'name'   => $n->Genm_Name,
                        'label'  => null,
                        'parent' => $nameById->get($n->Parn_Genm_UIN),
                    ];
                }
            }

            foreach ($childrenOf->get($uin, []) as $child) {
                $walk($child, $depth + 1);
            }
        };

        foreach ($roots as $root) {
            $walk($root, 0);
        }

        return $out;
    }

    /**
     * Move a hierarchy under another parent.
     *
     * If the chosen parent is one of the hierarchy's own descendants, the two are swapped:
     * the chosen descendant first moves up to the hierarchy's old parent (its own children
     * go with it), then the hierarchy goes under it. No loop, nothing becomes unreachable.
     */
    public function setHierarchyParent(int $orga, int $uin, int $parent): void
    {
        $heads = $this->hierarchies($orga)->keyBy(fn($h) => (int) $h->Gehy_UIN);
        $row   = $heads->get($uin);

        if (! $row || $row->Gehy_Syst) {
            throw new DomainException('Hierarchy not found.');
        }
        if ($parent === $uin) {
            throw new DomainException('A hierarchy cannot be placed under itself.');
        }
        if (! $heads->has($parent)) {
            throw new DomainException('Parent not found.');
        }

        $oldParent = (int) $row->Parn_Gehy_UIN;

        // walk up from the new parent: meeting $uin means the new parent is one of its descendants
        $isDescendant = false;
        $cur          = $parent;
        $guard        = 0;

        while ($cur && $guard++ < 50) {
            if ($cur === $uin) {
                $isDescendant = true;
                break;
            }
            $cur = (int) ($heads->get($cur)?->Parn_Gehy_UIN ?? 0);
        }

        // names under a moved head point to names of its OLD parent head, so they would break
        $this->assertNoParentNames($orga, $uin);

        if ($isDescendant) {
            $this->assertNoParentNames($orga, $parent);
        }

        DB::transaction(function () use ($orga, $uin, $parent, $oldParent, $isDescendant) {
            if ($isDescendant) {
                // lift the chosen descendant (with its own children) to the old parent first
                DB::table(self::HIER)
                    ->where('Orga_UIN', $orga)
                    ->where('Gehy_UIN', $parent)
                    ->update(['Parn_Gehy_UIN' => $oldParent]);
            }

            DB::table(self::HIER)
                ->where('Orga_UIN', $orga)
                ->where('Gehy_UIN', $uin)
                ->update(['Parn_Gehy_UIN' => $parent]);
        });
    }

    /** Refuse to move a hierarchy whose head already has names saved under a parent name */
    private function assertNoParentNames(int $orga, int $hier): void
    {
        $label = $this->labels($orga)->firstWhere('Gehy_UIN', $hier);

        if (
            $label && DB::table(self::NAME)
            ->where('Orga_UIN', $orga)
            ->where('Gelb_UIN', $label->Gelb_UIN)
            ->where('Parn_Genm_UIN', '>', 0)
            ->exists()
        ) {
            throw new DomainException('This hierarchy already has names under a parent. Re-parent or delete those names first.');
        }
    }

    // ---------- Parent of a name ----------

    /** All hierarchies above this one, nearest parent first (Primary excluded) */
    private function ancestorUins(int $orga, int $hier): array
    {
        $parentOf = DB::table(self::HIER)->where('Orga_UIN', $orga)->pluck('Parn_Gehy_UIN', 'Gehy_UIN');

        $out = [];
        $current = (int) ($parentOf[$hier] ?? 0);

        while ($current && $current !== self::PRIMARY_UIN && ! in_array($current, $out, true)) {
            $out[] = $current;
            $current = (int) ($parentOf[$current] ?? 0);
        }

        return $out;
    }

    /**
     * @return array<int,string> names a value under this head can sit under.
     * Only the names of the IMMEDIATE parent level are listed (not every level above it).
     */
    public function parentNameOptions(int $orga, int $labelUin): array
    {
        $hier = (int) DB::table(self::LABL)->where('Orga_UIN', $orga)->where('Gelb_UIN', $labelUin)->value('Gehy_UIN');
        $ancestors = $this->ancestorUins($orga, $hier);

        if (! $ancestors) {
            return [];
        }

        $immediateParent = $ancestors[0];   // nearest hierarchy above this one

        return DB::table(self::NAME . ' as n')
            ->join(self::LABL . ' as l', 'l.Gelb_UIN', '=', 'n.Gelb_UIN')
            ->where('n.Orga_UIN', $orga)
            ->where('l.Gehy_UIN', $immediateParent)
            ->orderBy('n.Genm_Name')
            ->get(['n.Genm_UIN', 'n.Genm_Name', 'l.Gelb_Name'])
            ->mapWithKeys(fn($r) => [(int) $r->Genm_UIN => "{$r->Genm_Name} ({$r->Gelb_Name})"])
            ->all();
    }

    /** Top level saves 0; every lower level must pick a valid parent */
    private function resolveParent(int $orga, int $labelUin, int $parent): int
    {
        $hier = (int) DB::table(self::LABL)->where('Orga_UIN', $orga)->where('Gelb_UIN', $labelUin)->value('Gehy_UIN');

        if (! $this->ancestorUins($orga, $hier)) {
            return 0;
        }

        if (! array_key_exists($parent, $this->parentNameOptions($orga, $labelUin))) {
            throw new DomainException('Select the parent name. If the list is empty, add names in the level above first.');
        }

        return $parent;
    }

    /** Fix names that were saved earlier without a parent */
    public function setNameParent(int $orga, int $uin, int $parent): void
    {
        $row = $this->findName($orga, $uin);

        if (! $row) {
            throw new DomainException('Geographical name not found.');
        }

        $parent = $this->resolveParent($orga, (int) $row->Gelb_UIN, $parent);

        DB::table(self::NAME)->where('Orga_UIN', $orga)->where('Genm_UIN', $uin)
            ->update(['Parn_Genm_UIN' => $parent]);
    }
}
