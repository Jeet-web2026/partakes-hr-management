<?php

namespace App\Services\OfficeManagement;

use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GeographicalHierarchyService
{
    private const LAYER = 'tbl_mast_geog_layer';
    private const VALUE = 'tbl_mast_geog_value';
    private const REL   = 'tbl_tran_geog_relation';

    private function org(): int
    {
        return (int) session(config('geography.session.org'));
    }

    private function user(): int
    {
        return (int) session(config('geography.session.user'));
    }

    private function createAudit(): array
    {
        return ['Orga_UIN' => $this->org(), 'Stau_UIN' => config('geography.active_status'), 'CrBy' => $this->user(), 'CrOn' => now()];
    }

    private function softDelete(string $table, string $pk, int $uin): void
    {
        DB::table($table)->where($pk, $uin)->where('Orga_UIN', $this->org())
            ->update(['DeBy' => $this->user(), 'DeOn' => now()]);
    }

    /* ------------------------------------------------------------ Layers */

    public function layers(): Collection
    {
        return DB::table(self::LAYER)->where('Orga_UIN', $this->org())->whereNull('DeOn')
            ->orderBy('Gely_Levl')->orderBy('Gely_UIN')->get();
    }

    public function systemSources(): array
    {
        return collect(config('geography.system_sources'))->map(fn ($s) => $s['label'])->all();
    }

    public function createLayer(array $d): int
    {
        $level = (int) ($d['level'] ?? 0);
        $name  = trim($d['name'] ?? '');
        $type  = $d['type'] ?? 'Self';
        $src   = $type === 'System' ? ($d['source'] ?? null) : null;

        if ($name === '') throw new DomainException('Layer name is required.');
        if ($level < 1) throw new DomainException('Layer level must be 1 or more.');
        if ($type === 'System' && ! isset(config('geography.system_sources')[$src])) {
            throw new DomainException('Select the system master this layer reads from.');
        }

        $layers = $this->layers();
        // Layer 1, 2, 3 ... must be created without gaps (several layers may share one level, e.g. Country/State/Territory).
        if ($level > ((int) $layers->max('Gely_Levl')) + 1) {
            throw new DomainException('Create Layer ' . (((int) $layers->max('Gely_Levl')) + 1) . ' first - levels cannot skip.');
        }
        if ($layers->contains(fn ($l) => mb_strtolower($l->Gely_Name) === mb_strtolower($name))) {
            throw new DomainException("A layer named \"{$name}\" already exists.");
        }

        return DB::table(self::LAYER)->insertGetId($this->createAudit() + [
            'Gely_Levl' => $level, 'Gely_Name' => $name, 'Gely_Type' => $type, 'Gely_Srce' => $src,
        ]);
    }

    public function deleteLayer(int $uin): void
    {
        $has = DB::table(self::VALUE)->where('Orga_UIN', $this->org())->where('Gely_UIN', $uin)->whereNull('DeOn')->exists();
        if ($has) throw new DomainException('Remove this layer\'s values before deleting the layer.');
        $this->softDelete(self::LAYER, 'Gely_UIN', $uin);
    }

    /* ------------------------------------------------------------ Values */

    public function sourceOptions(?string $source): array
    {
        $cfg = config("geography.system_sources.{$source}");
        if (! $cfg) return [];
        return DB::table($cfg['table'])->orderBy($cfg['name'])->pluck($cfg['name'], $cfg['key'])->all();
    }

    public function values(?int $layerUin = null): Collection
    {
        return DB::table(self::VALUE . ' as v')
            ->join(self::LAYER . ' as l', 'l.Gely_UIN', '=', 'v.Gely_UIN')
            ->where('v.Orga_UIN', $this->org())->whereNull('v.DeOn')
            ->when($layerUin, fn ($q) => $q->where('v.Gely_UIN', $layerUin))
            ->orderBy('l.Gely_Levl')->orderBy('v.Gevl_Name')
            ->get(['v.*', 'l.Gely_Name', 'l.Gely_Levl', 'l.Gely_Type']);
    }

    public function createValue(array $d): int
    {
        $layer = $this->layers()->firstWhere('Gely_UIN', (int) ($d['layer'] ?? 0));
        if (! $layer) throw new DomainException('Select a layer.');

        $srcUin = null;
        if ($layer->Gely_Type === 'System') {
            $srcUin  = (int) ($d['source_uin'] ?? 0);
            $options = $this->sourceOptions($layer->Gely_Srce);
            if (! isset($options[$srcUin])) throw new DomainException('Select a value from the master list.');
            $name = $options[$srcUin];
        } else {
            $name = trim($d['name'] ?? '');
            if ($name === '') throw new DomainException('Value name is required.');
        }

        $dup = $this->values($layer->Gely_UIN)->contains(fn ($v) =>
            ($srcUin && (int) $v->Gevl_Srce_UIN === $srcUin) || mb_strtolower($v->Gevl_Name) === mb_strtolower($name));
        if ($dup) throw new DomainException("\"{$name}\" already exists in {$layer->Gely_Name}.");

        return DB::table(self::VALUE)->insertGetId($this->createAudit() + [
            'Gely_UIN' => $layer->Gely_UIN, 'Gevl_Name' => $name, 'Gevl_Srce_UIN' => $srcUin,
        ]);
    }

    public function deleteValue(int $uin): void
    {
        $used = DB::table(self::REL)->where('Orga_UIN', $this->org())->whereNull('DeOn')
            ->where(fn ($q) => $q->where('Prnt_Gevl_UIN', $uin)->orWhere('Chld_Gevl_UIN', $uin))->exists();
        if ($used) throw new DomainException('This value is used in a relation. Remove the relation first.');
        $this->softDelete(self::VALUE, 'Gevl_UIN', $uin);
    }

    /* --------------------------------------------------------- Relations */

    public function relations(): Collection
    {
        return DB::table(self::REL . ' as r')
            ->join(self::VALUE . ' as p', 'p.Gevl_UIN', '=', 'r.Prnt_Gevl_UIN')
            ->join(self::LAYER . ' as pl', 'pl.Gely_UIN', '=', 'p.Gely_UIN')
            ->join(self::VALUE . ' as c', 'c.Gevl_UIN', '=', 'r.Chld_Gevl_UIN')
            ->join(self::LAYER . ' as cl', 'cl.Gely_UIN', '=', 'c.Gely_UIN')
            ->where('r.Orga_UIN', $this->org())->whereNull('r.DeOn')
            ->orderBy('pl.Gely_Levl')->orderBy('p.Gevl_Name')->orderBy('c.Gevl_Name')
            ->get(['r.Gerl_UIN', 'p.Gevl_Name as parent_name', 'pl.Gely_Name as parent_layer',
                   'c.Gevl_Name as child_name', 'cl.Gely_Name as child_layer']);
    }

    public function createRelation(int $parentUin, int $childUin): int
    {
        if ($parentUin === $childUin) throw new DomainException('A value cannot be its own parent.');

        $values = $this->values()->keyBy('Gevl_UIN');
        $parent = $values->get($parentUin);
        $child  = $values->get($childUin);
        if (! $parent || ! $child) throw new DomainException('Select both the parent and the child value.');
        if ($parent->Gely_UIN === $child->Gely_UIN) throw new DomainException('Parent and child must be in different layers.');
        if ($parent->Gely_Levl > $child->Gely_Levl) throw new DomainException('The parent layer must be above (or at the same level as) the child layer.');

        $links = DB::table(self::REL)->where('Orga_UIN', $this->org())->whereNull('DeOn')->get();

        if ($links->contains('Chld_Gevl_UIN', $childUin)) {
            throw new DomainException("{$child->Gevl_Name} already has a parent. Remove that relation first.");
        }
        // cycle guard: the child must not already be an ancestor of the parent
        for ($cur = $parentUin, $guard = 0; $cur && $guard < 100; $guard++) {
            if ($cur === $childUin) throw new DomainException('This relation would create a loop.');
            $cur = (int) optional($links->firstWhere('Chld_Gevl_UIN', $cur))->Prnt_Gevl_UIN;
        }

        return DB::table(self::REL)->insertGetId($this->createAudit() + [
            'Prnt_Gevl_UIN' => $parentUin, 'Chld_Gevl_UIN' => $childUin,
        ]);
    }

    public function deleteRelation(int $uin): void
    {
        $this->softDelete(self::REL, 'Gerl_UIN', $uin);
    }

    /* -------------------------------------------------------------- Tree */

    /** Flat, depth-annotated list (parents first) for rendering the hierarchy. */
    public function tree(): array
    {
        $values   = $this->values();
        $links    = DB::table(self::REL)->where('Orga_UIN', $this->org())->whereNull('DeOn')->get();
        $children = $links->groupBy('Prnt_Gevl_UIN');
        $childIds = $links->pluck('Chld_Gevl_UIN')->all();
        $byId     = $values->keyBy('Gevl_UIN');

        $out = [];
        $walk = function ($uin, $depth) use (&$walk, &$out, $byId, $children) {
            if (! ($v = $byId->get($uin)) || $depth > 20) return;
            $out[] = ['name' => $v->Gevl_Name, 'layer' => $v->Gely_Name, 'level' => $v->Gely_Levl, 'depth' => $depth];
            foreach ($children->get($uin, []) as $l) $walk($l->Chld_Gevl_UIN, $depth + 1);
        };
        foreach ($values->whereNotIn('Gevl_UIN', $childIds) as $root) $walk($root->Gevl_UIN, 0);

        return $out;
    }
}