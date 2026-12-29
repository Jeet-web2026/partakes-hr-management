<?php

namespace App\Filament\Settings\Pages;

use App\Filament\Candidatemanagement\Pages\Common\HasCompanyHeader;
use App\Models\MastOfic;
use App\Services\OfficeManagement\MastOficService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use Throwable;

class BranchOffices extends Page
{
    use HasCompanyHeader, WithPagination;

    protected static ?string $navigationLabel = 'Branch Information';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;
    protected static ?int $navigationSort = 10;
    protected static ?string $slug = 'branch-offices';
    public const PER_PAGE_OPTIONS = [50, 100, 250];
    public const PRIMARY_OFFICE_UIN = 10001;

    // Change these to match your pincode master table
    protected const PIN_TABLE = 'tbl_mast_pin_code';
    protected const PIN_ID = 'Pin_code_UIN';   // primary key
    protected const PIN_CODE = 'pin_code_No';     // the pincode itself
    // the table must also have Stat_UIN and Dist_UIN (Cutr_UIN optional)

    public int $perPage = 50;

    protected string $view = 'filament.settings.pages.branch-offices';

    #[Locked]
    public string $userUin = '';

    #[Locked]
    public string $orgaUin = '';

    #[Locked]
    public ?string $editingUin = null;

    #[Locked]
    public ?string $deletingUin = null;

    // Close date the office already has in the database (used to lock the field for non-administrators)
    #[Locked]
    public ?string $originalCloseDate = null;

    public bool $showForm = false;
    public string $search = '';
    public string $typeFilter = '';
    public string $stateName = '';
    public string $districtName = '';

    public array $form = [];

    public function mount(): void
    {
        $this->userUin = (string) Session::get('partaker_user_uin');
        $this->orgaUin = (string) Session::get('selected_orga_uin');

        if (! $this->userUin || ! $this->orgaUin) {
            $this->redirect(route('home'));

            return;
        }

        $this->form = $this->blankForm();
    }

    protected function blankForm(): array
    {
        return [
            'Hiky_UIN' => '',
            'Parn_Ofic_UIN' => '',
            'Ofic_Code' => '',
            'Ofic_Name' => '',
            'Ofic_Strt_Dt' => '',
            'Ofic_Clos_Dt' => '',
            'Cutr_UIN' => '',
            'Stat_UIN' => '',
            'Dist_UIN' => '',
            'PinCod_UIN' => '',
            'PinCode' => '',
            'Loca_UIN' => '',
            'Stet_UIN' => '',
            'Bild_No_Name' => '',
            'Ofic_LdLi' => '',
            'Ofic_Emai' => '',
            'Lon' => '',
            'Lat' => '',
            'Stau_UIN' => '100201',
        ];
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

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    // Type -> parent, country/pincode -> state and district
    public function updatedForm(mixed $value, string $key): void
    {
        match ($key) {
            'Hiky_UIN' => $this->form['Parn_Ofic_UIN'] = (string) self::PRIMARY_OFFICE_UIN,
            'Cutr_UIN', 'PinCode' => $this->fillFromPincode(),
            default => null,
        };
    }

    protected function fillFromPincode(): bool
    {
        $this->resetErrorBag('form.PinCode');
        $this->form['PinCod_UIN'] = $this->form['Stat_UIN'] = $this->form['Dist_UIN'] = '';
        $this->setLocationNames();

        $pin = trim((string) $this->form['PinCode']);

        if ($pin === '') {
            return true;
        }

        $row = DB::table(self::PIN_TABLE)->where(self::PIN_CODE, $pin)->first();
        $country = (string) ($row->Cutr_UIN ?? $this->form['Cutr_UIN']);

        if (! $row || ($this->form['Cutr_UIN'] && $country !== (string) $this->form['Cutr_UIN'])) {
            $this->addError('form.PinCode', 'This pincode does not match any record for the selected country.');

            return false;
        }

        $this->form['Cutr_UIN'] = $country;
        $this->form['PinCod_UIN'] = (string) $row->{self::PIN_ID};
        $this->form['Stat_UIN'] = (string) $row->Stat_UIN;
        $this->form['Dist_UIN'] = (string) $row->Dist_UIN;
        $this->setLocationNames();

        return true;
    }

    protected function setLocationNames(): void
    {
        unset($this->states, $this->districts);

        $this->stateName = (string) ($this->states[$this->form['Stat_UIN']] ?? '');
        $this->districtName = (string) ($this->districts[$this->form['Dist_UIN']] ?? '');
    }

    #[On('company-switched')]
    public function refreshOrganisation(): void
    {
        $this->orgaUin = (string) Session::get('selected_orga_uin');
        unset($this->offices, $this->officeTypes);
    }

    /**
     * System administrator = the logged-in user's primary email matches one of the
     * organisation's Admin1..Admin4 emails (session 'partaker_user_data').
     */
    #[Computed]
    public function isSystemAdmin(): bool
    {
        $user = Session::get('partaker_user_data');
        $email = strtolower(trim((string) data_get($user, 'Prmy_Emai')));

        if ($email === '') {
            return false;
        }

        foreach (['Admin1_Email', 'Admin2_Email', 'Admin3_Email', 'Admin4_Email'] as $key) {
            if ($email === strtolower(trim((string) data_get($user, $key)))) {
                return true;
            }
        }

        return false;
    }

    #[Computed]
    public function offices(): LengthAwarePaginator
    {
        return app(MastOficService::class)->paginate($this->orgaUin, $this->search, $this->typeFilter, $this->perPage);
    }

    #[Computed]
    public function officeTypes(): Collection
    {
        return app(MastOficService::class)->officeTypes($this->orgaUin);
    }

    #[Computed]
    public function parentOffices(): Collection
    {
        // the system Primary Office is always the first choice
        $primary = DB::table('tbl_mast_ofic')
            ->where('Ofic_UIN', self::PRIMARY_OFFICE_UIN)
            ->whereNull('DeOn')
            ->first(['Ofic_UIN', 'Ofic_Name', 'Ofic_Code']);

        // while editing: not the office itself and not anything under it
        $exclude = $this->editingUin
            ? array_merge([(int) $this->editingUin], $this->descendantOfficeIds((int) $this->editingUin))
            : [];

        $others = DB::table('tbl_mast_ofic')
            ->where('Orga_UIN', (int) $this->orgaUin)
            ->whereNull('DeOn')
            ->when($exclude, fn($q) => $q->whereNotIn('Ofic_UIN', $exclude))
            ->orderBy('Ofic_Name')
            ->get(['Ofic_UIN', 'Ofic_Name', 'Ofic_Code']);

        return collect($primary ? [$primary] : [])
            ->merge($others)
            ->values();
    }

    protected function descendantOfficeIds(int $oficUin): array
    {
        $all = [];
        $frontier = [$oficUin];

        while ($frontier) {
            $next = DB::table('tbl_mast_ofic')
                ->whereIn('Parn_Ofic_UIN', $frontier)
                ->whereNull('DeOn')
                ->pluck('Ofic_UIN')
                ->map(fn($v) => (int) $v)
                ->all();

            $frontier = array_values(array_diff($next, $all, [$oficUin]));
            $all = array_merge($all, $frontier);
        }

        return $all;
    }

    #[Computed]
    public function countries(): Collection
    {
        return app(MastOficService::class)->countries();
    }

    #[Computed]
    public function states(): Collection
    {
        return app(MastOficService::class)->states($this->form['Cutr_UIN'] ?: null);
    }

    #[Computed]
    public function districts(): Collection
    {
        return app(MastOficService::class)->districts($this->form['Stat_UIN'] ?: null);
    }

    public function openCreate(): void
    {
        $this->resetForm();

        if ($this->officeTypes->isEmpty()) {
            session()->now('error', 'Create an Office Type first (Settings → Office Type).');

            return;
        }

        $this->form['Hiky_UIN'] = (string) $this->officeTypes->first()->Hiky_UIN;
        $this->form['Parn_Ofic_UIN'] = (string) self::PRIMARY_OFFICE_UIN;
        $this->showForm = true;
    }

    public function openEdit(string $uin): void
    {
        $o = $this->findOffice($uin);

        $this->resetErrorBag();
        $this->editingUin = (string) $o->getKey();
        $this->originalCloseDate = $o->Ofic_Clos_Dt?->format('Y-m-d');
        $this->form = [
            'Hiky_UIN' => (string) $o->Hiky_UIN,
            'Parn_Ofic_UIN' => (string) $o->Parn_Ofic_UIN,
            'Ofic_Code' => (string) $o->Ofic_Code,
            'Ofic_Name' => (string) $o->Ofic_Name,
            'Ofic_Strt_Dt' => $o->Ofic_Strt_Dt?->format('Y-m-d') ?? '',
            'Ofic_Clos_Dt' => $o->Ofic_Clos_Dt?->format('Y-m-d') ?? '',
            'Cutr_UIN' => (string) ($o->Cutr_UIN ?? ''),
            'Stat_UIN' => (string) ($o->Stat_UIN ?? ''),
            'Dist_UIN' => (string) ($o->Dist_UIN ?? ''),
            'PinCod_UIN' => (string) ($o->PinCod_UIN ?? ''),
            'PinCode' => '',
            'Loca_UIN' => (string) ($o->Loca_UIN ?? ''),
            'Stet_UIN' => (string) ($o->Stet_UIN ?? ''),
            'Bild_No_Name' => (string) ($o->Bild_No_Name ?? ''),
            'Ofic_LdLi' => (string) ($o->Ofic_LdLi ?? ''),
            'Ofic_Emai' => (string) ($o->Ofic_Emai ?? ''),
            'Lon' => (string) ($o->Lon ?? ''),
            'Lat' => (string) ($o->Lat ?? ''),
            'Stau_UIN' => (string) ($o->Stau_UIN ?? '100201'),
        ];

        if ($this->form['PinCod_UIN'] !== '') {
            $this->form['PinCode'] = (string) (DB::table(self::PIN_TABLE)
                ->where(self::PIN_ID, $this->form['PinCod_UIN'])
                ->value(self::PIN_CODE) ?? $this->form['PinCod_UIN']);

            $this->fillFromPincode();
        } else {
            $this->setLocationNames();
        }

        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->resetForm();
    }

    /** "Closed" button: saves the branch with its close date and marks it Inactive */
    public function closeOffice(): void
    {
        if (blank($this->form['Ofic_Clos_Dt'] ?? null)) {
            $this->addError('form.Ofic_Clos_Dt', 'Please enter the closing date.');

            return;
        }

        $this->form['Stau_UIN'] = '100202';

        $this->save();
    }

    public function save(): void
    {
        $this->validate([
            'form.Hiky_UIN' => ['required', Rule::in($this->officeTypes->pluck('Hiky_UIN')->all())],
            'form.Parn_Ofic_UIN' => ['required', Rule::in(array_merge([0], $this->parentOffices->pluck('Ofic_UIN')->all()))],
            'form.Ofic_Code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('tbl_mast_ofic', 'Ofic_Code')
                    ->where('Orga_UIN', $this->orgaUin)
                    ->whereNull('DeOn')
                    ->ignore($this->editingUin, 'Ofic_UIN'),
            ],
            'form.Ofic_Name' => ['required', 'string', 'max:255'],
            'form.Ofic_Strt_Dt' => ['nullable', 'date'],
            'form.Ofic_Clos_Dt' => ['nullable', 'date', 'after_or_equal:form.Ofic_Strt_Dt'],
            'form.Cutr_UIN' => ['nullable', 'integer'],
            'form.PinCode' => ['nullable', 'string', 'max:20'],
            'form.Loca_UIN' => ['nullable', 'string', 'max:255'],
            'form.Stet_UIN' => ['nullable', 'string', 'max:255'],
            'form.Bild_No_Name' => ['nullable', 'string', 'max:255'],
            'form.Ofic_LdLi' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            // when entered: valid address with a domain ending such as .com / .in / .co.uk
            'form.Ofic_Emai' => ['nullable', 'email', 'max:255', 'regex:/^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/'],
            'form.Lon' => ['nullable', 'numeric', 'between:-180,180'],
            'form.Lat' => ['nullable', 'numeric', 'between:-90,90'],
            'form.Stau_UIN' => ['required', Rule::in(['100201', '100202'])],
        ], [
            // Office type
            'form.Hiky_UIN.required' => 'Please select an office type.',
            'form.Hiky_UIN.in' => 'The selected office type is not valid.',

            // Parent office
            'form.Parn_Ofic_UIN.required' => 'Please select a parent office.',
            'form.Parn_Ofic_UIN.in' => 'The selected parent office is not valid.',

            // Office code / name
            'form.Ofic_Code.required' => 'Please enter the office code.',
            'form.Ofic_Code.max' => 'The office code may not be longer than 20 characters.',
            'form.Ofic_Code.unique' => 'This office code is already used by another office.',
            'form.Ofic_Name.required' => 'Please enter the office name.',
            'form.Ofic_Name.max' => 'The office name may not be longer than 255 characters.',

            // Dates
            'form.Ofic_Strt_Dt.date' => 'Please enter a valid start date.',
            'form.Ofic_Clos_Dt.date' => 'Please enter a valid close date.',
            'form.Ofic_Clos_Dt.after_or_equal' => 'The close date cannot be before the start date.',

            // Address
            'form.Cutr_UIN.integer' => 'Please select a valid country.',
            'form.PinCode.max' => 'The pincode may not be longer than 20 characters.',
            'form.Loca_UIN.max' => 'The locality name may not be longer than 255 characters.',
            'form.Stet_UIN.max' => 'The street name may not be longer than 255 characters.',
            'form.Bild_No_Name.max' => 'The building no & name may not be longer than 255 characters.',

            // Contact
            'form.Ofic_LdLi.max' => 'The branch landline no may not be longer than 30 characters.',
            'form.Ofic_LdLi.regex' => 'The branch landline no may contain only digits, spaces and + - ( ).',
            'form.Ofic_Emai.email' => 'Please enter a valid branch email address.',
            'form.Ofic_Emai.regex' => 'Please enter a valid branch email address with a domain, for example name@company.com.',
            'form.Ofic_Emai.max' => 'The branch email address may not be longer than 255 characters.',

            // Location
            'form.Lon.numeric' => 'The longitude must be a number.',
            'form.Lon.between' => 'The longitude must be between -180 and 180.',
            'form.Lat.numeric' => 'The latitude must be a number.',
            'form.Lat.between' => 'The latitude must be between -90 and 90.',

            // Status
            'form.Stau_UIN.required' => 'Please select a status.',
            'form.Stau_UIN.in' => 'The selected status is not valid.',
        ]);

        // Stop if an entered pincode does not match the master
        if (filled($this->form['PinCode']) && ! $this->fillFromPincode()) {
            return;
        }

        // Only a system administrator can remove the close date or reopen a closed office
        if ($this->editingUin && ! $this->isSystemAdmin) {
            $office = $this->findOffice($this->editingUin);

            if (filled($office->Ofic_Clos_Dt)) {
                $removesCloseDate = blank($this->form['Ofic_Clos_Dt'] ?? null);
                $reopens = (int) $office->Stau_UIN === 100202 && (string) $this->form['Stau_UIN'] === '100201';

                if ($removesCloseDate || $reopens) {
                    $this->addError('form.Ofic_Clos_Dt', 'Only a system administrator can remove the close date or reopen this office.');

                    return;
                }
            }
        }

        $data = array_map(fn($v) => $v === '' ? null : $v, $this->form);
        $data['Parn_Ofic_UIN'] = (int) ($data['Parn_Ofic_UIN'] ?? 0);
        unset($data['PinCode']);

        $service = app(MastOficService::class);

        try {
            if ($this->editingUin) {
                $service->update($this->findOffice($this->editingUin), $data, $this->userUin);
                $message = 'Branch office updated successfully.';
            } else {
                $service->create($this->orgaUin, $data, $this->userUin);
                $message = 'Branch office added successfully.';
            }
        } catch (Throwable $e) {
            report($e);
            session()->now('error', 'Could not save the branch office. Please try again.');

            return;
        }

        $this->resetForm();
        unset($this->offices);

        session()->now('success', $message);
    }

    public function confirmDelete(string $uin): void
    {
        $this->deletingUin = (string) $this->findOffice($uin)->getKey();
    }

    public function cancelDelete(): void
    {
        $this->deletingUin = null;
    }

    public function delete(string $uin): void
    {
        $office = $this->findOffice($uin);

        try {
            app(MastOficService::class)->delete($office, $this->userUin);
        } catch (ValidationException $e) {
            $this->deletingUin = null;
            session()->now('error', $e->validator->errors()->first());

            return;
        } catch (Throwable $e) {
            report($e);
            $this->deletingUin = null;
            session()->now('error', 'Could not delete the branch office. Please try again.');

            return;
        }

        $this->deletingUin = null;
        unset($this->offices);

        if ($this->offices->isEmpty() && $this->getPage() > 1) {
            $this->previousPage();
            unset($this->offices);
        }

        session()->now('success', 'Branch office deleted successfully.');
    }

    protected function resetForm(): void
    {
        $this->reset(['showForm', 'editingUin', 'originalCloseDate', 'stateName', 'districtName']);
        $this->form = $this->blankForm();
        $this->resetErrorBag();
    }

    // Always look the record up inside the current organisation, never trust a posted ID alone.
    protected function findOffice(string $uin): MastOfic
    {
        $office = app(MastOficService::class)->find($this->orgaUin, $uin);

        abort_unless($office, 404);

        return $office;
    }
}