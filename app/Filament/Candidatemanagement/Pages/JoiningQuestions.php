<?php

namespace App\Filament\Candidatemanagement\Pages;

use App\Filament\Candidatemanagement\Pages\Common\HasCompanyHeader;
use App\Models\EmplPosting;
use App\Models\HrMastJobAply;
use App\Models\MastJoinQstn;
use App\Models\TranJoinAnsw;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;

class JoiningQuestions extends Page
{
    use HasCompanyHeader;
    use WithPagination;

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

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;
    protected static ?string $navigationLabel = 'Joining Questions';
    protected static ?int $navigationSort = 5;
    protected string $view = 'filament.candidatemanagement.pages.joining-questions';
    protected static ?string $slug = 'joining-questions';

    #[Locked]
    public ?string $userUin = null;

    #[Locked]
    public ?string $orgaUin = null;

    public string $search = '';
    public int $perPage = 100;

    public function mount(): void
    {
        $this->userUin = Session::get('partaker_user_uin');
        $this->orgaUin = Session::get('selected_orga_uin');

        if (! $this->userUin || ! $this->orgaUin) {
            $this->redirect(route('home'));
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    #[Computed]
    public function applications(): LengthAwarePaginator
    {
        $perPage = in_array($this->perPage, [50, 100, 250], true) ? $this->perPage : 100;

        $relations = ['posting' => fn($q) => $q->where('Orga_UIN', $this->orgaUin)];
        foreach (['branchOffice', 'designation', 'department'] as $relation) {
            $relations[] = "posting.{$relation}";
        }

        return HrMastJobAply::query()
            ->with($relations)
            ->where('Orga_UIN', $this->orgaUin)
            ->whereNotNull('IS_Vf') // verified employees only
            ->when(trim($this->search) !== '', function ($query) {
                $term = '%' . trim($this->search) . '%';

                $query->where(fn($q) => $q
                    ->where('FaNm', 'like', $term)
                    ->orWhere('MiNm', 'like', $term)
                    ->orWhere('SuNm', 'like', $term));
            })
            ->orderByDesc('Aply_UIN')
            ->paginate($perPage);
    }

    /** [Aply_UIN => number of answered questions] for the rows on this page. */
    #[Computed]
    public function answerCounts(): array
    {
        return TranJoinAnsw::query()
            ->where('Orga_UIN', $this->orgaUin)
            ->whereIn('Empl_UIN', $this->applications->pluck('Aply_UIN'))
            ->where(fn($q) => $q->whereNotNull('Join_Qstn_Answ')->orWhereNotNull('Join_Isue_Dt'))
            ->selectRaw('Empl_UIN, COUNT(*) as total')
            ->groupBy('Empl_UIN')
            ->pluck('total', 'Empl_UIN')
            ->all();
    }

    #[Computed]
    public function totalQuestions(): int
    {
        return MastJoinQstn::where('Stau_UIN', self::STATUS_ACTIVE)->count();
    }

    public function editJoiningAction(): Action
    {
        return Action::make('editJoining')
            ->modalHeading(fn(array $arguments) => 'Joining Questions: ' . $this->findApplication($arguments)->full_name)
            ->modalSubmitActionLabel('Save')
            ->modalWidth(Width::FiveExtraLarge)
            ->fillForm(function (array $arguments): array {
                $application = $this->findApplication($arguments);

                $answers = TranJoinAnsw::query()
                    ->where('Orga_UIN', $this->orgaUin)
                    ->where('Empl_UIN', $application->Aply_UIN)
                    ->get()
                    ->mapWithKeys(fn(TranJoinAnsw $a) => [
                        $a->Join_Qstn_UIN => [
                            'answer' => $a->Join_Qstn_Answ,
                            'date'   => $a->Join_Isue_Dt?->format('Y-m-d'),
                        ],
                    ])
                    ->all();

                return ['answers' => $answers];
            })
            ->schema(fn(): array => $this->questionSchema())
            ->action(function (array $data, array $arguments): void {
                $application = $this->findApplication($arguments);

                DB::transaction(function () use ($data, $application) {
                    foreach ($data['answers'] ?? [] as $uin => $row) {
                        $answer = $row['answer'] ?? null;
                        if (is_array($answer)) {            // FileUpload state
                            $answer = reset($answer) ?: null;
                        }
                        $answer = filled($answer) ? $answer : null;
                        $date   = filled($row['date'] ?? null) ? $row['date'] : null;

                        $keys = [
                            'Orga_UIN'      => $this->orgaUin,
                            'Empl_UIN'      => $application->Aply_UIN,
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

                unset($this->answerCounts);

                Notification::make()->title('Joining details saved.')->success()->send();
            });
    }

    /** Sections of question fieldsets, built from the master table. */
    protected function questionSchema(): array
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
            ->columns(2)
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

    protected function findApplication(array $arguments): HrMastJobAply
    {
        return HrMastJobAply::query()
            ->where('Orga_UIN', $this->orgaUin)
            ->whereNotNull('IS_Vf')
            ->findOrFail($arguments['application'] ?? 0);
    }
}
