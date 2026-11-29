<?php

namespace App\Filament\Candidatemanagement\Pages;

use App\Filament\Candidatemanagement\Pages\Common\HasCompanyHeader;
use App\Models\HrMastJobAply;
use App\Models\MastJoinQstn;
use App\Models\TranJoinAnsw;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

class EditJoiningQuestions extends Page implements HasSchemas
{
    use HasCompanyHeader;
    use InteractsWithSchemas;

    private const STATUS_ACTIVE = 101;

    /** Section layout from the Edit sheet: title => [first UIN, last UIN]. */
    private const SECTIONS = [
        '1st Day of Employment'         => [100001, 100014],
        'Employee Tools & Vehicles'     => [100015, 100020],
        'Separation'                    => [100021, 100025],
        'Employee Documents'            => [100026, 100031],
        'Employee Identity Instruments' => [100032, 100040],
    ];

    /** Fixed-choice answers (instead of parsing the master hint). */
    private const OPTIONS = [
        100005 => ['Part Time' => 'Part Time', 'Full Time' => 'Full Time'],
        100006 => ['Physically' => 'Physically', 'Virtually' => 'Virtually'],
        100021 => ['Verbal' => 'Verbal', 'Email' => 'Email', 'Written Letter' => 'Written Letter'],
    ];

    /** Master hint says Yes / No, but the Edit sheet wants a number. */
    private const TEXT_ONLY = [100033];

    protected string $view = 'filament.candidatemanagement.pages.edit-joining-questions';
    protected static string $layout = 'filament.candidatemanagement.layouts.header-only';
    protected static ?string $slug = 'joining-questions/{record}/edit';
    protected static bool $shouldRegisterNavigation = false; // reached from the list's Edit button

    #[Locked]
    public ?string $userUin = null;

    #[Locked]
    public ?string $orgaUin = null;

    #[Locked]
    public int $applicationId = 0;

    #[Locked]
    public ?string $updatedOn = null;

    public ?array $data = [];

    public function mount(string|int $record): void
    {
        $this->userUin = Session::get('partaker_user_uin');
        $this->orgaUin = Session::get('selected_orga_uin');

        if (! $this->userUin || ! $this->orgaUin) {
            $this->redirect(route('home'));

            return;
        }

        $this->applicationId = (int) $this->findApplication($record)->Aply_UIN;

        $this->form->fill($this->formData());
        $this->updatedOn = $this->lastUpdated();
    }

    public function getTitle(): string|Htmlable
    {
        return 'Joining Questions: ' . $this->application->full_name;
    }

    /** The secondary header in the view replaces the default panel heading. */
    public function getHeading(): string|Htmlable
    {
        return '';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    /** Latest save time for this employee's joining answers (for the "Last updated" line). */
    protected function lastUpdated(): ?string
    {
        return TranJoinAnsw::query()
            ->where('Orga_UIN', $this->orgaUin)
            ->where('Empl_UIN', $this->applicationId)
            ->max(DB::raw('COALESCE(MoOn, CrOn)'));
    }

    #[Computed]
    public function application(): HrMastJobAply
    {
        return $this->findApplication($this->applicationId);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([$this->employeeSection(), ...$this->questionSections()])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        DB::transaction(function () use ($data) {
            foreach ($data['answers'] ?? [] as $uin => $row) {
                $answer = $row['answer'] ?? null;
                if (is_array($answer)) {            // FileUpload state
                    $answer = reset($answer) ?: null;
                }
                $answer = filled($answer) ? $answer : null;
                $date   = filled($row['date'] ?? null) ? $row['date'] : null;

                $keys = [
                    'Orga_UIN'      => $this->orgaUin,
                    'Empl_UIN'      => $this->applicationId,
                    'Join_Qstn_UIN' => $uin,
                ];

                $existing = TranJoinAnsw::where($keys)->first();

                if (! $existing && $answer === null && $date === null) {
                    continue; // nothing entered, nothing stored
                }

                if ($existing) {
                    $existing->MoBy = $this->userUin;
                } else {
                    $existing = new TranJoinAnsw($keys + [
                        'Status' => self::STATUS_ACTIVE,
                        'CrBy'   => $this->userUin,
                    ]);
                }

                $existing->fill(['Join_Qstn_Answ' => $answer, 'Join_Isue_Dt' => $date])->save();
            }
        });

        $this->updatedOn = $this->lastUpdated();

        Notification::make()->title('Joining details saved.')->success()->send();
    }

    /** Employee summary + saved answers as answers.{questionUin}.{answer,date}. */
    protected function formData(): array
    {
        $posting = $this->application->posting()->where('Orga_UIN', $this->orgaUin)->first();

        $answers = TranJoinAnsw::query()
            ->where('Orga_UIN', $this->orgaUin)
            ->where('Empl_UIN', $this->applicationId)
            ->get()
            ->mapWithKeys(fn(TranJoinAnsw $a) => [
                $a->Join_Qstn_UIN => [
                    'answer' => $a->Join_Qstn_Answ,
                    'date'   => $a->Join_Isue_Dt?->format('Y-m-d'),
                ],
            ])
            ->all();

        return [
            'summary' => [
                'employee'     => $this->application->full_name,
                'branchOffice' => $posting?->branchOffice?->getAttribute(\App\Models\EmplPosting::LOOKUPS['branchOffice'][1]),
                'designation'  => $posting?->designation?->getAttribute(\App\Models\EmplPosting::LOOKUPS['designation'][1]),
                'department'   => $posting?->department?->getAttribute(\App\Models\EmplPosting::LOOKUPS['department'][1]),
                'effective'    => $posting?->Strt_Dt?->format('d M Y'),
            ],
            'answers' => $answers,
        ];
    }

    protected function employeeSection(): Section
    {
        $field = fn(string $key, string $label) => TextInput::make("summary.{$key}")
            ->label($label)
            ->disabled()
            ->dehydrated(false);

        return Section::make('Employee')
            ->schema([
                $field('employee', 'Employee'),
                $field('branchOffice', \App\Models\EmplPosting::LOOKUPS['branchOffice'][0]),
                $field('designation', \App\Models\EmplPosting::LOOKUPS['designation'][0]),
                $field('department', \App\Models\EmplPosting::LOOKUPS['department'][0]),
                $field('effective', 'Effective Date'),
            ])
            ->columns(3);
    }

    /** Sections of question fieldsets, built from the master table. */
    protected function questionSections(): array
    {
        $questions = MastJoinQstn::where('Stau_UIN', self::STATUS_ACTIVE)
            ->orderBy('Join_Qstn_UIN')
            ->get()
            ->keyBy('Join_Qstn_UIN');

        $sections = [];

        foreach (self::SECTIONS as $title => [$from, $to]) {
            $items = $questions->filter(fn($q, $uin) => $uin >= $from && $uin <= $to);
            if ($items->isNotEmpty()) {
                $sections[] = $this->section($title, $items->all());
            }
        }

        // questions added later that fall outside the known ranges
        $other = $questions->reject(fn($q, $uin) => collect(self::SECTIONS)
            ->contains(fn($r) => $uin >= $r[0] && $uin <= $r[1]));
        if ($other->isNotEmpty()) {
            $sections[] = $this->section('Other', $other->all());
        }

        return $sections;
    }

    protected function section(string $title, array $questions): Section
    {
        return Section::make($title)
            ->schema(array_map(fn(MastJoinQstn $q) => $this->questionFieldset($q), array_values($questions)))
            ->columns(1)
            ->collapsible();
    }

    protected function questionFieldset(MastJoinQstn $q): Fieldset
    {
        $uin   = (int) $q->Join_Qstn_UIN;
        $label = rtrim(trim($q->Join_Qstn), ' :');
        $hint  = trim((string) $q->Join_Answ);

        $fields = [];
        if ($hint !== 'Not Applicable') {               // date-only questions have no answer
            $fields[] = $this->answerField($uin, $hint);
        }
        if ($q->hasIssueDate()) {
            $fields[] = DatePicker::make("answers.{$uin}.date")->label('Date')->native(false)->displayFormat('d M Y');
        }

        return Fieldset::make($label)
            ->schema($fields)
            ->columns(max(1, count($fields)));
    }

    protected function answerField(int $uin, string $hint)
    {
        $name    = "answers.{$uin}.answer";
        $options = self::OPTIONS[$uin] ?? ($hint === 'Yes / No' ? ['Yes' => 'Yes', 'No' => 'No'] : null);

        if ($options && ! in_array($uin, self::TEXT_ONLY, true)) {
            return Select::make($name)->label('Answer')->options($options)->native(false);
        }

        if ($hint === 'Browse') {
            return FileUpload::make($name)
                ->label('Attachment')
                ->directory("joining-questions/{$uin}")
                ->downloadable()
                ->openable();
        }

        $input = TextInput::make($name)->label('Answer')->maxLength(65000);
        if ($hint !== '' && $hint !== 'Yes / No' && ! in_array($uin, self::TEXT_ONLY, true)) {
            $input->helperText($hint);
        }

        return $input;
    }

    protected function findApplication(string|int $id): HrMastJobAply
    {
        return HrMastJobAply::query()
            ->where('Orga_UIN', $this->orgaUin)
            ->whereNotNull('IS_Vf')
            ->findOrFail($id);
    }

    #[Computed]
    public function selectedCompany(): ?object
    {
        return $this->companyInformation
            ?->firstWhere('Orga_UIN', $this->orgaUin)
            ?->organisation;
    }
}
