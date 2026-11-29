<?php

namespace App\Filament\Candidatemanagement\Pages;

use App\Filament\Candidatemanagement\Pages\Common\HasCompanyHeader;
use App\Models\HrMastJobAply;
use App\Models\MastJoinQstn;
use App\Models\TranJoinAnsw;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;

class JoiningQuestions extends Page
{
    use HasCompanyHeader;
    use WithPagination;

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
        return MastJoinQstn::where('Stau_UIN', 101)->count();
    }
}
