<?php

namespace App\Filament;

use App\Filament\Candidatemanagement\Pages\Common\HasCompanyHeader;
use App\Services\Dashboard\DashboardManagementService;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Session;
use BackedEnum;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class Dashboard extends Page
{
    use HasCompanyHeader;

    // Icon shown next to the nav label
    // protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return new HtmlString(
            '<svg viewBox="0 0 24 24" class="h-6 w-6" aria-hidden="true">'
                . '<rect width="24" height="24" rx="5" fill="#3c83f6"/>'
                . '<path d="M9.5 17.5V6.5h3a3 3 0 0 1 0 6h-3" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>'
                . '</svg>'
        );
    }

    // Label shown in the left menu
    protected static ?string $navigationLabel = 'Dashboard';

    // Negative sort pins it above every other nav item (default items are usually 0+)
    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.dashboard.pages.dashboard';

    // protected static ?string $slug = '';

    public string $userUin;
    public string $orgaUin;

    protected DashboardManagementService $dashboardService;

    /**
     * Livewire calls boot() on every request (including AJAX component updates),
     * so this is the right place to resolve the service via DI rather than mount().
     */
    public function boot(DashboardManagementService $dashboardService): void
    {
        $this->dashboardService = $dashboardService;
    }

    public function mount(): void
    {
        $this->userUin = Session::get('partaker_user_uin');
        $this->orgaUin = Session::get('selected_orga_uin');

        if (! $this->userUin && ! $this->orgaUin && ! $this->userData) {
            $this->redirect(route('home'));
        }
    }

    /**
     * Live tile counts for the logged-in organization, pulled from the service.
     */
    public function getTiles(): array
    {
        return $this->dashboardService->getTiles($this->orgaUin);
    }

    /**
     * Short review copy shown when a tile is clicked. Static text for now —
     * move into the service too if this ever needs to vary by org or month.
     */
    public function getTileDetails(): array
    {
        return $this->dashboardService->getTileDetails();
    }
}
