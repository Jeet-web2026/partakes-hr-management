<?php

namespace App\Filament\Settings\Pages;

use App\Services\OfficeManagement\GeographicalHierarchyService;
use BackedEnum;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class GeographicalHierarchy extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-globe-alt';
    protected static ?string $navigationLabel = 'Geographical Hierarchy';
    protected static ?string $title           = 'Geographical Hierarchy';
    protected static ?string $slug            = 'geographical-hierarchy';
    protected string $view                    = 'filament.settings.pages.geographical-hierarchy';

    public string $tab = 'layers';   // layers | values | relations

    // Step 1 - layer form
    public ?int $layerLevel = 1;
    public string $layerName = '';
    public string $layerType = 'Self';
    public ?string $layerSource = null;

    // Step 2 - value form
    public ?int $valueLayer = null;
    public string $valueName = '';
    public ?int $valueSourceUin = null;

    // Step 3 - relation form
    public ?int $childLayer = null;
    public ?int $childValue = null;
    public ?int $parentLayer = null;
    public ?int $parentValue = null;

    private function svc(): GeographicalHierarchyService
    {
        return app(GeographicalHierarchyService::class);
    }

    private function run(callable $fn, string $ok): void
    {
        try {
            $fn();
            Notification::make()->title($ok)->success()->send();
        } catch (DomainException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function updatedLayerType(): void   { $this->layerSource = null; }
    public function updatedValueLayer(): void  { $this->valueName = ''; $this->valueSourceUin = null; }
    public function updatedChildLayer(): void  { $this->childValue = null; $this->parentLayer = null; $this->parentValue = null; }
    public function updatedParentLayer(): void { $this->parentValue = null; }

    public function saveLayer(): void
    {
        $this->run(function () {
            $this->svc()->createLayer([
                'level' => $this->layerLevel, 'name' => $this->layerName,
                'type' => $this->layerType, 'source' => $this->layerSource,
            ]);
            $this->layerName = '';
            $this->layerSource = null;
        }, 'Layer created');
    }

    public function deleteLayer(int $uin): void
    {
        $this->run(fn () => $this->svc()->deleteLayer($uin), 'Layer deleted');
    }

    public function saveValue(): void
    {
        $this->run(function () {
            $this->svc()->createValue([
                'layer' => $this->valueLayer, 'name' => $this->valueName, 'source_uin' => $this->valueSourceUin,
            ]);
            $this->valueName = '';
            $this->valueSourceUin = null;
        }, 'Value added');
    }

    public function deleteValue(int $uin): void
    {
        $this->run(fn () => $this->svc()->deleteValue($uin), 'Value deleted');
    }

    public function saveRelation(): void
    {
        $this->run(function () {
            $this->svc()->createRelation((int) $this->parentValue, (int) $this->childValue);
            $this->childValue = null;
        }, 'Relation saved');
    }

    public function deleteRelation(int $uin): void
    {
        $this->run(fn () => $this->svc()->deleteRelation($uin), 'Relation removed');
    }

    protected function getViewData(): array
    {
        $svc    = $this->svc();
        $layers = $svc->layers();

        $selected = $layers->firstWhere('Gely_UIN', $this->valueLayer);
        $child    = $layers->firstWhere('Gely_UIN', $this->childLayer);

        return [
            'layers'          => $layers,
            'nextLevel'       => ((int) $layers->max('Gely_Levl')) + 1,
            'sources'         => $svc->systemSources(),
            'values'          => $svc->values($this->valueLayer),
            'sourceOptions'   => $selected && $selected->Gely_Type === 'System' ? $svc->sourceOptions($selected->Gely_Srce) : [],
            'selectedLayer'   => $selected,
            'childValues'     => $this->childLayer ? $svc->values($this->childLayer) : collect(),
            'parentLayers'    => $child ? $layers->filter(fn ($l) => $l->Gely_UIN !== $child->Gely_UIN && $l->Gely_Levl <= $child->Gely_Levl) : collect(),
            'parentValues'    => $this->parentLayer ? $svc->values($this->parentLayer) : collect(),
            'relations'       => $svc->relations(),
            'tree'            => $svc->tree(),
        ];
    }
}