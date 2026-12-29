<?php

namespace App\Providers\Filament;

use App\Filament\Dashboard;
use App\Filament\Feedback;
use Illuminate\Support\Str;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class CandidatemanagementPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('candidatemanagement')
            ->path('')
            ->default()
            ->sidebarCollapsibleOnDesktop()
            ->viteTheme('resources/css/filament/dashboard/theme.css')
            ->defaultThemeMode(ThemeMode::Dark)
            ->brandName('')
            ->colors([
                'primary' => Color::hex('#ffffff'),
            ])
            ->discoverResources(in: app_path('Filament/Candidatemanagement/Resources'), for: 'App\Filament\Candidatemanagement\Resources')
            ->discoverPages(in: app_path('Filament/Candidatemanagement/Pages'), for: 'App\Filament\Candidatemanagement\Pages')
            ->discoverWidgets(in: app_path('Filament/Candidatemanagement/Widgets'), for: 'App\Filament\Candidatemanagement\Widgets')
            ->pages([
                Feedback::class,
                Dashboard::class,
            ])
            ->renderHook(
                PanelsRenderHook::SIDEBAR_FOOTER,
                function () {
                    $orgaUin = session('selected_orga_uin');

                    $plan = $orgaUin
                        ? DB::table('tbl_tran_sbcr_plan_vldt')
                        ->where('Indv_Orga_UIN', $orgaUin)
                        ->where('Vtcl_UIN', 112)
                        ->where('Stau_UIN', 100201)
                        ->orderByDesc('Sbcr_Plan_Vldt_UIN')
                        ->first()
                        : null;

                    return view('filament.candidatemanagement.plan-card', [
                        'plan' => $plan,
                        'subscriptionUrl' => route('go.settings'),
                    ]);
                },
            )
            ->favicon(asset('favicon.svg'))
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ]);
    }

    public function boot(): void
    {
        View::composer('filament-panels::livewire.topbar', function ($view) {
            $view->with([
                'userData' => Session::get('partaker_user_data', []),
                'companyInformation' => Session::get('company_information'),
                'backurlforSettings' => 'https://partakers.in/dashboard',
                'title' => Str::headline(collect(explode('/', request()->path()))->last()),
            ]);
        });
    }
}
