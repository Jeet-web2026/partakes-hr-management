<?php

namespace App\Filament\Settings\Pages;

use App\Filament\Candidatemanagement\Pages\Common\HasCompanyHeader;
use App\Services\OfficeManagement\GeographicalHierarchyService;
use DomainException;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use Throwable;

class GeographicalHierarchy extends Page
{
    use HasCompanyHeader;
    use WithPagination;
    protected static ?string $navigationLabel = 'Geographical Hierarchy';
    protected static ?string $slug            = 'geographical-hierarchy';
    protected string $view                    = 'filament.settings.pages.geographical-hierarchy';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-globe-alt';

    // public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    // {
    //     return new HtmlString(
    //         '<svg viewBox="0 0 24 24" class="h-6 w-6" aria-hidden="true">'
    //             . '<rect width="24" height="24" rx="5" fill="#3c83f6"/>'
    //             . '<path d="M9.5 17.5V6.5h3a3 3 0 0 1 0 6h-3" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>'
    //             . '</svg>'
    //     );
    // }

    #[Locked]
    public string $userUin = '';

    #[Locked]
    public string $orgaUin = '';

    public int $previewPage = 1;
    private const PREVIEW_PER_PAGE = 15;

    public string $tab = 'hierarchy';   // hierarchy | label (shown as "Hierarchy Type") | name

    // Step 1 - geographical hierarchy
    public ?int $hierParent = null;     // selected "Under" value, Primary by default
    public string $hierName = '';

    // Step 2 - geographical head (one per hierarchy)
    public ?int $labelHier = null;
    public string $labelName = '';
    public string $labelType = 'Self';   // Self (shown as "Administrator will define") | System (shown as "System Define Data")

    // Step 3 - geographical name (many per head, each under a parent)
    public ?int $nameLabel = null;
    public ?int $nameParent = null;
    public string $nameText = '';
    public ?string $nameSource = null;
    public array $nameSourceUins = [];
    public string $sourceSearch = '';

    // Names table: search + pagination
    public string $nameSearch = '';
    public int $perPage = 10;

    // Inline edit: which row is being edited
    public ?string $editKind = null;     // hier | label | name
    public ?int $editUin = null;
    public string $editName = '';
    public ?int $editParent = null;      // kind = name (parent name) or hier (parent hierarchy)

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
            'nameParent',
            'nameText',
            'nameSource',
            'nameSourceUins',
            'sourceSearch',
            'nameSearch',
            'previewPage',
            'editKind',
            'editUin',
            'editName',
            'editParent',
        ]);

        $this->resetPage();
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

    public function updatedTab(): void
    {
        $this->cancelEdit();   // never carry an open edit box to another step
    }

    public function updatedNameLabel(): void
    {
        $this->nameParent     = null;
        $this->nameText       = '';
        $this->nameSource     = null;
        $this->nameSourceUins = [];
        $this->sourceSearch   = '';
    }

    public function updatedNameSource(): void
    {
        $this->nameSourceUins = [];
        $this->sourceSearch   = '';
    }

    public function updatedNameSearch(): void
    {
        $this->cancelEdit();
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->cancelEdit();
        $this->resetPage();
    }

    public function previewPrev(): void
    {
        $this->previewPage = max(1, $this->previewPage - 1);
    }

    public function previewNext(): void
    {
        $this->previewPage++;   // clamped to the last page in getViewData()
    }

    // ---- Inline edit

    public function startEdit(string $kind, int $uin): void
    {
        $svc  = $this->svc();
        $orga = (int) $this->orgaUin;

        $current = match ($kind) {
            'hier'  => $svc->hierarchies($orga)
                ->first(fn($r) => (int) $r->Gehy_UIN === $uin && ! $r->Gehy_Syst)?->Gehy_Name,
            'label' => $svc->labels($orga)
                ->first(fn($r) => (int) $r->Gelb_UIN === $uin)?->Gelb_Name,
            'name'  => $svc->findName($orga, $uin)?->Genm_Name,
            default => null,
        };

        if ($current === null) {
            return;
        }

        $this->editKind = $kind;
        $this->editUin  = $uin;
        $this->editName = (string) $current;
        $this->editParent = match ($kind) {
            'name'  => ((int) $svc->findName($orga, $uin)?->Parn_Genm_UIN ?: null),
            'hier'  => ((int) $svc->hierarchies($orga)
                ->first(fn($r) => (int) $r->Gehy_UIN === $uin)?->Parn_Gehy_UIN ?: null),
            default => null,
        };
    }

    public function cancelEdit(): void
    {
        $this->reset(['editKind', 'editUin', 'editName', 'editParent']);
    }

    public function saveEdit(): void
    {
        $this->run(function () {
            $orga = (int) $this->orgaUin;
            $uin  = (int) $this->editUin;

            // save a changed parent first, so the duplicate-name check runs under the new parent
            if (
                $this->editKind === 'name' && $this->editParent
                && $this->editParent !== (int) $this->svc()->findName($orga, $uin)?->Parn_Genm_UIN
            ) {
                $this->svc()->setNameParent($orga, $uin, $this->editParent);
            }

            // geographical hierarchy: move it under another parent
            if (
                $this->editKind === 'hier' && $this->editParent
                && $this->editParent !== (int) $this->svc()->hierarchies($orga)
                    ->first(fn($r) => (int) $r->Gehy_UIN === $uin)?->Parn_Gehy_UIN
            ) {
                $this->svc()->setHierarchyParent($orga, $uin, $this->editParent);
            }

            match ($this->editKind) {
                'hier'  => $this->svc()->renameHierarchy($orga, $uin, $this->editName),
                'label' => $this->svc()->renameLabel($orga, $uin, $this->editName),
                'name'  => $this->svc()->renameName($orga, $uin, $this->editName),
                default => throw new DomainException('Nothing to update.'),
            };

            $this->cancelEdit();   // only close the edit box when the save worked
        }, 'Updated');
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
            $this->cancelEdit();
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
            $this->labelType = 'Self';
        }, 'Geographical head created');
    }

    public function deleteLabel(int $uin): void
    {
        $this->run(function () use ($uin) {
            $this->svc()->deleteLabel((int) $this->orgaUin, $uin);
            $this->cancelEdit();
        }, 'Geographical head deleted');
    }

    // ---- Step 3

    /** Tick every value currently listed (after the search filter) */
    public function pickAllShown(): void
    {
        $shown = array_keys($this->svc()->sourceOptions($this->nameSource, $this->sourceSearch));

        $this->nameSourceUins = array_values(array_unique(array_merge(
            array_map('intval', $this->nameSourceUins),
            array_map('intval', $shown),
        )));
    }

    /** Clear every ticked value */
    public function clearSelection(): void
    {
        $this->nameSourceUins = [];
    }

    /** Remove one value from the right-side "selected" list */
    public function unpick(int $uin): void
    {
        $this->nameSourceUins = array_values(array_filter(
            $this->nameSourceUins,
            fn($u) => (int) $u !== $uin
        ));
    }

    public function saveName(): void
    {
        $this->run(function () {
            $orga  = (int) $this->orgaUin;
            $user  = (int) $this->userUin;
            $label = $this->svc()->labels($orga)->firstWhere('Gelb_UIN', $this->nameLabel);

            if ($label && $label->Gelb_Type === 'System') {
                $this->svc()->createSystemNames($orga, $user, (int) $this->nameLabel, $this->nameSource, $this->nameSourceUins, (int) $this->nameParent);
                $this->nameSourceUins = [];   // keep head + master so another batch can be added
            } else {
                $this->svc()->createName($orga, $user, (int) $this->nameLabel, $this->nameText, (int) $this->nameParent);
                $this->nameText = '';
            }
        }, 'Geographical name(s) added');
    }

    public function deleteName(int $uin): void
    {
        $this->run(function () use ($uin) {
            $this->svc()->deleteName((int) $this->orgaUin, $uin);
            $this->cancelEdit();
        }, 'Geographical name deleted');
    }

    protected function getViewData(): array
    {
        $svc  = $this->svc();
        $orga = (int) $this->orgaUin;

        // Primary is the single system row (id 10001); this only checks that it exists
        $svc->ensurePrimary($orga, (int) $this->userUin);

        $tree      = $svc->tree($orga);
        $primary   = array_shift($tree);
        $treeTotal = count($tree);
        $treeLast  = max(1, (int) ceil($treeTotal / self::PREVIEW_PER_PAGE));
        $this->previewPage = min(max(1, $this->previewPage), $treeLast);   // e.g. after deleting rows
        $treePageRows = array_slice($tree, ($this->previewPage - 1) * self::PREVIEW_PER_PAGE, self::PREVIEW_PER_PAGE);

        $parentPath = [];

        $heads  = $svc->hierarchies($orga);
        $labels = $svc->labels($orga);

        $perPage = in_array($this->perPage, [10, 25, 50], true) ? $this->perPage : 10;
        $names   = $svc->namesPage($orga, $this->nameSearch, $perPage);

        // deleted the last row of the last page => step back to the last page that still has rows
        if ($names->isEmpty() && $names->currentPage() > 1) {
            $this->setPage($names->lastPage());
            $names = $svc->namesPage($orga, $this->nameSearch, $perPage);
        }

        $selectedLabel = $labels->firstWhere('Gelb_UIN', $this->nameLabel);
        $labelledHeads = $labels->pluck('Gehy_UIN')->all();
        $isSystemHead  = $selectedLabel && $selectedLabel->Gelb_Type === 'System';

        if ($selectedLabel) {
            $byUin = $heads->keyBy('Gehy_UIN');
            $cur   = $byUin->get($selectedLabel->Gehy_UIN);
            $guard = 0;

            while ($cur && $guard++ < 50) {
                array_unshift($parentPath, $cur->Gehy_Name);
                $cur = $cur->Parn_Gehy_UIN ? $byUin->get($cur->Parn_Gehy_UIN) : null;
            }
        }

        // head of the row being edited, to list its possible parents
        $editLabel = $this->editKind === 'name'
            ? (int) $svc->findName($orga, (int) $this->editUin)?->Gelb_UIN
            : 0;

        // hierarchy being edited: every hierarchy is listed and selectable
        // (the service decides on save whether the move is allowed)
        $editHierParentOptions = $this->editKind === 'hier'
            ? $heads->values()
            : collect();

        // parent names a new value can sit under (empty for the top level)
        $parentOptions = $selectedLabel ? $svc->parentNameOptions($orga, (int) $this->nameLabel) : [];

        // plain name of the chosen parent, for the "UP < India" display of picked values
        $parentNameText = $this->nameParent
            ? $svc->findName($orga, (int) $this->nameParent)?->Genm_Name
            : null;

        // Add button is active only when every mandatory field is filled
        $canAddName = false;

        if ($selectedLabel) {
            $parentOk = empty($parentOptions) || (int) $this->nameParent > 0;
            $valueOk  = $isSystemHead
                ? ($this->nameSource && count($this->nameSourceUins) > 0)
                : trim($this->nameText) !== '';

            $canAddName = $parentOk && $valueOk;
        }

        return [
            'parentOptions'         => $parentOptions,
            'editParentOptions'     => $editLabel ? $svc->parentNameOptions($orga, $editLabel) : [],
            'editHierParentOptions' => $editHierParentOptions,
            'heads'          => $heads,
            'headCount'      => $heads->where('Gehy_Syst', 0)->count(),
            'parentChoices'  => $heads->values(),
            'availableHeads' => $heads->filter(fn($h) => ! $h->Gehy_Syst && ! in_array($h->Gehy_UIN, $labelledHeads)),
            'labels'         => $labels,
            'sources'        => $svc->systemSources(),
            'selectedLabel'  => $selectedLabel,
            'sourceOptions'  => $isSystemHead && $this->nameSource
                ? $svc->sourceOptions($this->nameSource, $this->sourceSearch)
                : [],
            'pickedNames'    => $isSystemHead && $this->nameSource
                ? $svc->sourceNames($this->nameSource, array_map('intval', $this->nameSourceUins))
                : [],
            'parentNameText' => $parentNameText,
            'canAddName'     => $canAddName,
            'names'          => $names,
            'nameCount'      => $svc->nameCount($orga),
            'tree'           => array_merge([$primary], $treePageRows),
            'treeTotal'      => $treeTotal,
            'treePage'       => $this->previewPage,
            'treeLast'       => $treeLast,
            'treeFrom'       => $treeTotal ? (($this->previewPage - 1) * self::PREVIEW_PER_PAGE) + 1 : 0,
            'treeTo'         => min($this->previewPage * self::PREVIEW_PER_PAGE, $treeTotal),
            'parentPath'     => $parentPath,
        ];
    }
}
