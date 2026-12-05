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

    #[Locked]
    public string $userUin = '';

    #[Locked]
    public string $orgaUin = '';

    public string $tab = 'hierarchy';   // hierarchy | label (shown as "Geographical Head") | name

    // Step 1 - geographical hierarchy (built as one chain: Primary -> A -> B -> ...)
    public ?int $hierParent = null;     // always the end of the chain
    public string $hierName = '';

    // Step 2 - geographical head (one per hierarchy)
    public ?int $labelHier = null;
    public string $labelName = '';
    public string $labelType = 'Self';
    public ?string $labelSource = null;

    // Step 3 - geographical name (many per head)
    public ?int $nameLabel = null;
    public string $nameText = '';
    public ?int $nameParent = null;
    public ?int $nameSourceUin = null;

    public function mount(): void
    {
        $this->userUin = (string) Session::get('partaker_user_uin');
        $this->orgaUin = (string) Session::get('selected_orga_uin');

        if (! $this->userUin || ! $this->orgaUin) {
            $this->redirect(route('home'));
            return;
        }

        $this->hierParent = $this->svc()->leafUin((int) $this->orgaUin, (int) $this->userUin);
    }

    #[On('company-switched')]
    public function refreshOrganisation(): void
    {
        $this->orgaUin = (string) Session::get('selected_orga_uin');

        $this->reset([
            'hierName', 'labelHier', 'labelName', 'labelType', 'labelSource',
            'nameLabel', 'nameText', 'nameParent', 'nameSourceUin',
        ]);

        $this->hierParent = $this->svc()->leafUin((int) $this->orgaUin, (int) $this->userUin);
    }

    private function svc(): GeographicalHierarchyService
    {
        return app(GeographicalHierarchyService::class);
    }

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

    public function updatedLabelType(): void  { $this->labelSource = null; }
    public function updatedNameLabel(): void  { $this->nameText = ''; $this->nameParent = null; $this->nameSourceUin = null; }

    // ---- Step 1
    public function saveHierarchy(): void
    {
        $this->run(function () {
            $newUin = $this->svc()->createHierarchy((int) $this->orgaUin, (int) $this->userUin, (int) $this->hierParent, $this->hierName);
            $this->hierName   = '';
            $this->hierParent = $newUin;   // the new hierarchy is now the end of the chain
        }, 'Geographical hierarchy created');
    }

    public function deleteHierarchy(int $uin): void
    {
        $this->run(function () use ($uin) {
            $this->svc()->deleteHierarchy((int) $this->orgaUin, $uin);
            $this->hierParent = $this->svc()->leafUin((int) $this->orgaUin, (int) $this->userUin);
        }, 'Geographical hierarchy deleted');
    }

    // ---- Step 2
    public function saveLabel(): void
    {
        $this->run(function () {
            $this->svc()->createLabel(
                (int) $this->orgaUin, (int) $this->userUin,
                (int) $this->labelHier, $this->labelName, $this->labelType, $this->labelSource,
            );
            $this->labelHier = null;
            $this->labelName = '';
            $this->labelSource = null;
        }, 'Geographical head created');
    }

    public function deleteLabel(int $uin): void
    {
        $this->run(fn () => $this->svc()->deleteLabel((int) $this->orgaUin, $uin), 'Geographical head deleted');
    }

    // ---- Step 3
    public function saveName(): void
    {
        $this->run(function () {
            $this->svc()->createName(
                (int) $this->orgaUin, (int) $this->userUin,
                (int) $this->nameLabel, $this->nameText, $this->nameParent, $this->nameSourceUin,
            );
            $this->nameText = '';
            $this->nameSourceUin = null;   // keep head + parent so several names can be added in a row
        }, 'Geographical name added');
    }

    public function deleteName(int $uin): void
    {
        $this->run(fn () => $this->svc()->deleteName((int) $this->orgaUin, $uin), 'Geographical name deleted');
    }

    protected function getViewData(): array
    {
        $svc  = $this->svc();
        $orga = (int) $this->orgaUin;

        $heads    = $svc->hierarchies($orga);
        $labels   = $svc->labels($orga);
        $allNames = $svc->names($orga);

        $selectedLabel = $labels->firstWhere('Gelb_UIN', $this->nameLabel);
        $labelledHeads = $labels->pluck('Gehy_UIN')->all();

        return [
            'heads'          => $heads,
            'headCount'      => $heads->where('Gehy_Syst', 0)->count(),
            // one parent -> one child: only the end of the chain can take a new hierarchy
            'parentChoices'  => $heads->filter(fn ($h) => ! $heads->contains('Parn_Gehy_UIN', $h->Gehy_UIN))->values(),
            'availableHeads' => $heads->filter(fn ($h) => ! $h->Gehy_Syst && ! in_array($h->Gehy_UIN, $labelledHeads)),
            'labels'         => $labels,
            'sources'        => $svc->systemSources(),
            'selectedLabel'  => $selectedLabel,
            'scope'          => $selectedLabel
                ? $svc->parentScope($orga, (int) $selectedLabel->Gelb_UIN)
                : ['needed' => false, 'parent_head' => null, 'parent_label' => null, 'options' => collect()],
            'sourceOptions'  => $selectedLabel && $selectedLabel->Gelb_Type === 'System'
                ? $svc->sourceOptions($selectedLabel->Gelb_Srce)
                : [],
            'names'          => $this->nameLabel ? $allNames->where('Gelb_UIN', $this->nameLabel)->values() : $allNames,
            'nameCount'      => $allNames->count(),
            'tree'           => $svc->tree($orga),
        ];
    }
}