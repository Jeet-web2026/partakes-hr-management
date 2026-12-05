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

    // Step 1 - geographical hierarchy (Primary can have many children, every other hierarchy only one)
    public ?int $hierParent = null;     // selected "Under" value, Primary by default
    public string $hierName = '';

    // Step 2 - geographical head (one per hierarchy)
    public ?int $labelHier = null;
    public string $labelName = '';
    public string $labelType = 'Self';   // Self (shown as "Administrator") | System

    // Step 3 - geographical name (many per head)
    public ?int $nameLabel = null;
    public string $nameText = '';
    public ?int $nameParent = null;
    public ?string $nameSource = null;   // System heads: master chosen here (country | state | district | pincode)
    public ?int $nameSourceUin = null;   // System heads: row picked from that master

    public function mount(): void
    {
        $this->userUin = (string) Session::get('partaker_user_uin');
        $this->orgaUin = (string) Session::get('selected_orga_uin');

        if (! $this->userUin || ! $this->orgaUin) {
            $this->redirect(route('home'));
            return;
        }

        $this->hierParent = $this->svc()->primaryUin((int) $this->orgaUin, (int) $this->userUin);
    }

    #[On('company-switched')]
    public function refreshOrganisation(): void
    {
        $this->orgaUin = (string) Session::get('selected_orga_uin');

        $this->reset([
            'hierName',
            'labelHier',
            'labelName',
            'labelType',
            'nameLabel',
            'nameText',
            'nameParent',
            'nameSource',
            'nameSourceUin',
        ]);

        $this->hierParent = $this->svc()->primaryUin((int) $this->orgaUin, (int) $this->userUin);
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

    public function updatedNameLabel(): void
    {
        $this->nameText = '';
        $this->nameParent = null;
        $this->nameSource = null;
        $this->nameSourceUin = null;
    }

    public function updatedNameSource(): void
    {
        $this->nameSourceUin = null;   // new master => pick the value again
    }

    // ---- Step 1
    public function saveHierarchy(): void
    {
        $this->run(function () {
            $newUin = $this->svc()->createHierarchy((int) $this->orgaUin, (int) $this->userUin, (int) $this->hierParent, $this->hierName);
            $this->hierName   = '';
            $this->hierParent = $newUin;   // continue the chain under the hierarchy just created
        }, 'Geographical hierarchy created');
    }

    public function deleteHierarchy(int $uin): void
    {
        $this->run(function () use ($uin) {
            $this->svc()->deleteHierarchy((int) $this->orgaUin, $uin);
            $this->hierParent = $this->svc()->primaryUin((int) $this->orgaUin, (int) $this->userUin);
        }, 'Geographical hierarchy deleted');
    }

    // ---- Step 2
    public function saveLabel(): void
    {
        $this->run(function () {
            $this->svc()->createLabel(
                (int) $this->orgaUin,
                (int) $this->userUin,
                (int) $this->labelHier,
                $this->labelName,
                $this->labelType,
            );
            $this->labelHier = null;
            $this->labelName = '';
            $this->labelType = 'Self';   // next head starts as Administrator
        }, 'Geographical head created');
    }

    public function deleteLabel(int $uin): void
    {
        $this->run(fn() => $this->svc()->deleteLabel((int) $this->orgaUin, $uin), 'Geographical head deleted');
    }

    // ---- Step 3
    public function saveName(): void
    {
        $this->run(function () {
            $this->svc()->createName(
                (int) $this->orgaUin,
                (int) $this->userUin,
                (int) $this->nameLabel,
                $this->nameText,
                $this->nameParent,
                $this->nameSource,
                $this->nameSourceUin,
            );
            $this->nameText = '';
            $this->nameSourceUin = null;   // keep head + parent + master so several names can be added in a row
        }, 'Geographical name added');
    }

    public function deleteName(int $uin): void
    {
        $this->run(fn() => $this->svc()->deleteName((int) $this->orgaUin, $uin), 'Geographical name deleted');
    }

    protected function getViewData(): array
    {
        $svc  = $this->svc();
        $orga = (int) $this->orgaUin;

        // Primary is the single system row (id 10001); this only checks that it exists
        $svc->ensurePrimary($orga, (int) $this->userUin);

        $heads    = $svc->hierarchies($orga);
        $labels   = $svc->labels($orga);
        $allNames = $svc->names($orga);

        $selectedLabel = $labels->firstWhere('Gelb_UIN', $this->nameLabel);
        $labelledHeads = $labels->pluck('Gehy_UIN')->all();

        return [
            'heads'          => $heads,
            'headCount'      => $heads->where('Gehy_Syst', 0)->count(),
            // Primary is always listed (many children allowed);
            // every other hierarchy is listed only while it has no child (one to one)
            'parentChoices'  => $heads->filter(
                fn($h) => $h->Gehy_Syst || ! $heads->contains('Parn_Gehy_UIN', $h->Gehy_UIN)
            )->values(),
            'availableHeads' => $heads->filter(fn($h) => ! $h->Gehy_Syst && ! in_array($h->Gehy_UIN, $labelledHeads)),
            'labels'         => $labels,
            'sources'        => $svc->systemSources(),
            'selectedLabel'  => $selectedLabel,
            'scope'          => $selectedLabel
                ? $svc->parentScope($orga, (int) $selectedLabel->Gelb_UIN)
                : ['needed' => false, 'parent_head' => null, 'parent_label' => null, 'options' => collect()],
            // values of the master chosen in Step 3 (System heads only)
            'sourceOptions'  => $selectedLabel && $selectedLabel->Gelb_Type === 'System' && $this->nameSource
                ? $svc->sourceOptions($this->nameSource)
                : [],
            'names'          => $this->nameLabel ? $allNames->where('Gelb_UIN', $this->nameLabel)->values() : $allNames,
            'nameCount'      => $allNames->count(),
            'tree'           => $svc->tree($orga),
        ];
    }
}