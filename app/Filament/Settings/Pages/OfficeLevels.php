<?php

namespace App\Filament\Settings\Pages;

use App\Enums\OfficeLevel;
use App\Filament\Candidatemanagement\Pages\Common\HasCompanyHeader;
use App\Models\HierKey;
use App\Services\OfficeManagement\MastHierKeyService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use Throwable;

class OfficeLevels extends Page
{
    use HasCompanyHeader, WithPagination;

    protected static ?string $navigationLabel = 'Office Hierarchy';
    protected static ?string $title = 'Office Hierarchy';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;
    protected static ?int $navigationSort = 9;
    protected static ?string $slug = 'office-types';
    public const PER_PAGE_OPTIONS = [50, 100, 250];

    public int $perPage = 50;

    protected string $view = 'filament.settings.pages.office-types';

    #[Locked]
    public string $userUin = '';

    #[Locked]
    public string $orgaUin = '';

    #[Locked]
    public ?string $editingUin = null;

    #[Locked]
    public ?string $deletingUin = null;

    public bool $showForm = false;
    public string $search = '';
    public string $levelFilter = '';
    public string $formLevel = '';   // Parent Office: '0' = Primary, otherwise the parent's Hiky_UIN
    public string $formName = '';
    public string $formStatus = '100201';

    public function mount(): void
    {
        $this->userUin = (string) Session::get('partaker_user_uin');
        $this->orgaUin = (string) Session::get('selected_orga_uin');

        if (! $this->userUin || ! $this->orgaUin) {
            $this->redirect(route('home'));
        }
    }

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, self::PER_PAGE_OPTIONS, true)) {
            $this->perPage = self::PER_PAGE_OPTIONS[0];
        }

        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedLevelFilter(): void
    {
        $this->resetPage();
    }

    #[On('company-switched')]
    public function refreshOrganisation(): void
    {
        $this->orgaUin = (string) Session::get('selected_orga_uin');
        unset($this->levels, $this->availableLevels);
    }

    #[Computed]
    public function levels(): LengthAwarePaginator
    {
        $all = app(MastHierKeyService::class)->listForOrganisation(
            $this->orgaUin,
            $this->search,
            $this->levelFilter !== '' ? OfficeLevel::tryFrom((int) $this->levelFilter) : null,
        );

        $page = LengthAwarePaginator::resolveCurrentPage('page');

        return new LengthAwarePaginator(
            $all->forPage($page, $this->perPage)->values(),
            $all->count(),
            $this->perPage,
            $page,
        );
    }

    // Parent Office dropdown: Primary first, then the organisation's own hierarchies below it
    // (the row being edited is left out, it cannot be its own parent)
    #[Computed]
    public function availableLevels(): array
    {
        return app(MastHierKeyService::class)->parentOptions($this->orgaUin, $this->editingUin);
    }

    public function openCreate(): void
    {
        $this->resetForm();

        // default to the first parent that can still take a child (a new company gets "Primary")
        $first = collect($this->availableLevels)->first(fn($o) => ! $o['disabled']);

        if (! $first) {
            session()->now('error', 'All office hierarchy levels have already been created.');

            return;
        }

        $this->formLevel = (string) $first['uin'];
        $this->showForm = true;
    }

    public function openEdit(string $uin): void
    {
        $level = $this->findLevel($uin);

        $this->resetErrorBag();
        $this->editingUin = (string) $level->getKey();
        $this->formLevel = (string) (int) $level->Parn_Hiky_UIN;
        $this->formName = $level->Hiky_Levl_Name ?? '';
        $this->formStatus = (string) $level->Stau_UIN;
        $this->showForm = true;

        unset($this->availableLevels);
    }

    public function closeForm(): void
    {
        $this->resetForm();
    }

    public function save(): void
    {
        $this->validate([
            'formLevel' => ['required'],
            'formName' => ['required', 'string', 'max:100'],
            'formStatus' => ['required', Rule::in(['100201', '100202'])],
        ]);

        $service = app(MastHierKeyService::class);

        try {
            if ($this->editingUin) {
                $service->update($this->findLevel($this->editingUin), [
                    'Parn_Hiky_UIN' => (int) $this->formLevel,
                    'Hiky_Levl_Name' => $this->formName,
                    'Stau_UIN' => (int) $this->formStatus,
                ], $this->userUin);

                $message = 'Office type updated successfully.';
            } else {
                $service->create(
                    $this->orgaUin,
                    (int) $this->formLevel,
                    $this->formName,
                    (int) $this->formStatus,
                    $this->userUin,
                );

                $message = 'Office type added successfully.';
            }
        } catch (ValidationException $e) {
            // Invalid / already used parent: show it under the field
            $this->addError('formLevel', $e->validator->errors()->first());
            return;
        } catch (Throwable $e) {
            report($e);
            session()->now('error', 'Could not save the office type. Please try again.');
            return;
        }

        $this->resetForm();
        unset($this->levels, $this->availableLevels);

        session()->now('success', $message);
    }

    public function confirmDelete(string $uin): void
    {
        $this->deletingUin = (string) $this->findLevel($uin)->getKey();
    }

    public function cancelDelete(): void
    {
        $this->deletingUin = null;
    }

    public function delete(string $uin): void
    {
        $level = $this->findLevel($uin);

        try {
            app(MastHierKeyService::class)->delete($level, $this->userUin);
        } catch (ValidationException $e) {
            $this->deletingUin = null;
            session()->now('error', $e->validator->errors()->first());

            return;
        } catch (Throwable $e) {
            report($e);
            $this->deletingUin = null;
            session()->now('error', 'Could not delete the Office Type. Please try again.');

            return;
        }

        $this->deletingUin = null;
        unset($this->levels, $this->availableLevels);

        if ($this->levels->isEmpty() && $this->getPage() > 1) {
            $this->previousPage();
            unset($this->levels);
        }

        session()->now('success', 'Office type deleted successfully.');
    }

    protected function resetForm(): void
    {
        $this->reset(['showForm', 'editingUin', 'formLevel', 'formName']);
        $this->formStatus = '100201';
        $this->resetErrorBag();

        unset($this->availableLevels);
    }

    // Always look the record up inside the current organisation, never trust a posted ID alone.
    protected function findLevel(string $uin): HierKey
    {
        $level = app(MastHierKeyService::class)->find($this->orgaUin, $uin);

        abort_unless($level, 404);

        return $level;
    }
}