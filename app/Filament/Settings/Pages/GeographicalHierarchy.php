<?php

namespace App\Filament\Settings\Pages;

use App\Filament\Candidatemanagement\Pages\Common\HasCompanyHeader;
use App\Services\OfficeManagement\GeographicalHierarchyService;
use BackedEnum;
use DomainException;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Throwable;

class GeographicalHierarchy extends Page
{
    use HasCompanyHeader;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-globe-alt';
    protected static ?string $navigationLabel = 'Geographical Hierarchy';
    protected static ?string $slug            = 'geographical-hierarchy';
    protected string $view                    = 'filament.settings.pages.geographical-hierarchy';

    // NOTE: no static $title here. OfficeLevels has none, so the company
    // header trait supplies the heading. A static title overrides it.

    #[Locked]
    public string $userUin = '';

    #[Locked]
    public string $orgaUin = '';

    public string $tab = 'layers';   // layers | values | relations (internal keys, labels are renamed in the view)

    // Step 1 - geographical hierarchy form
    public ?int $layerLevel = 1;
    public string $layerName = '';
    public string $layerType = 'Self';
    public ?string $layerSource = null;

    // Step 2 - geographical label form
    public ?int $valueLayer = null;
    public string $valueName = '';
    public ?int $valueSourceUin = null;

    // Step 3 - geographical name form
    public ?int $childLayer = null;
    public ?int $childValue = null;
    public ?int $parentLayer = null;
    public ?int $parentValue = null;

    public function mount(): void
    {
        $this->userUin = (string) Session::get('partaker_user_uin');
        $this->orgaUin = (string) Session::get('selected_orga_uin');

        if (! $this->userUin || ! $this->orgaUin) {
            $this->redirect(route('home'));
        }
    }

    // Same event OfficeLevels listens to, so the header + data follow the company switcher
    #[On('company-switched')]
    public function refreshOrganisation(): void
    {
        $this->orgaUin = (string) Session::get('selected_orga_uin');

        $this->reset([
            'layerName', 'layerSource', 'valueLayer', 'valueName', 'valueSourceUin',
            'childLayer', 'childValue', 'parentLayer', 'parentValue',
        ]);
    }

    private function svc(): GeographicalHierarchyService
    {
        return app(GeographicalHierarchyService::class);
    }

    // Uses session()->now so <x-globalresponse /> shows the message (same as OfficeLevels)
    private function run(callable $fn, string $ok): void
    {
        try {
            $fn();
            session()->now('success', $ok);
        } catch (DomainException $e) {
            session()->now('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);
            session()->now('error', 'Something went wrong. Please try again.');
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
        }, 'Geographical hierarchy created');
    }

    public function deleteLayer(int $uin): void
    {
        $this->run(fn () => $this->svc()->deleteLayer($uin), 'Geographical hierarchy deleted');
    }

    public function saveValue(): void
    {
        $this->run(function () {
            $this->svc()->createValue([
                'layer' => $this->valueLayer, 'name' => $this->valueName, 'source_uin' => $this->valueSourceUin,
            ]);
            $this->valueName = '';
            $this->valueSourceUin = null;
        }, 'Geographical label added');
    }

    public function deleteValue(int $uin): void
    {
        $this->run(fn () => $this->svc()->deleteValue($uin), 'Geographical label deleted');
    }

    public function saveRelation(): void
    {
        $this->run(function () {
            $this->svc()->createRelation((int) $this->parentValue, (int) $this->childValue);
            $this->childValue = null;
        }, 'Geographical name saved');
    }

    public function deleteRelation(int $uin): void
    {
        $this->run(fn () => $this->svc()->deleteRelation($uin), 'Geographical name removed');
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