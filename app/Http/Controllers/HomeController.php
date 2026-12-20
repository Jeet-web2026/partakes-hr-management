<?php

namespace App\Http\Controllers;

use App\Filament\Candidatemanagement\Pages\CandidateManagement;
use App\Filament\Dashboard;
use App\Jobs\CreateDefaultHrFlagsJob;
use App\Jobs\CreateDefaultInterviewStepsJob;
use App\Jobs\SeedDefaultInterviewStepsJob;
use App\Models\OrganisationDetails;
use App\Models\UserOrgaRela;
use App\Services\Agreement\AgreementService;
use App\Services\ApplicationManagement\MastHrFlagService;
use App\Services\ApplicationManagement\MastIntvStepService;
use App\Services\Common\TinyUrlService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;

class HomeController extends Controller
{
    public function __construct(
        protected AgreementService $agreementService,
        private TinyUrlService $tinyUrlService,
        protected MastIntvStepService $intvStepService,
        protected MastHrFlagService $hrFlagService,
    ) {}

    public function index(Request $request)
    {
        $token = $request->query('token');

        if ($token) {
            $userData = $this->agreementService->fetchUserData($token);

            if (! $userData || empty($userData['data'][0]['User_UIN'])) {
                abort(Response::HTTP_UNAUTHORIZED, 'Unable to verify user with Partakers API.');
            }

            $user = $userData['data'][0];

            Session::put('partaker_user_uin', $user['User_UIN']);
            Session::put('partaker_access_token', $token);
            Session::put('partaker_user_data', $user);

            Session::forget('selected_orga_uin');
        }

        $userUin = Session::get('partaker_user_uin');

        if (! $userUin) {
            abort(Response::HTTP_UNAUTHORIZED, 'No session token found. Please re-open the link with a valid token.');
        }

        $companyInformation = $this->agreementService->getCompanyInformation($userUin);

        if ($companyInformation->isEmpty()) {
            abort(Response::HTTP_FORBIDDEN, 'No organisations found for this user.');
        }

        if ($companyInformation->count() === 1) {
            Session::put('selected_orga_uin', $companyInformation->first()->Orga_UIN);

            return redirect()->to(CandidateManagement::getUrl());
        }

        return view('organisation-select', compact('companyInformation'));
    }

    public function selectOrganisation(Request $request)
    {
        $request->validate([
            'Orga_UIN' => 'required',
        ]);

        $userUin = Session::get('partaker_user_uin');

        if (! $userUin) {
            abort(Response::HTTP_UNAUTHORIZED, 'Session expired. Please re-open the link with a valid token.');
        }

        $isValidOrg = $this->agreementService->getCompanyInformation($userUin)
            ->contains('Orga_UIN', $request->input('Orga_UIN'));

        if (! $isValidOrg) {
            abort(Response::HTTP_FORBIDDEN, 'You do not have access to that organisation.');
        }

        Session::put('selected_orga_uin', $request->input('Orga_UIN'));

        $orgaUin = $request->input('Orga_UIN');

        Bus::chain([
            new SeedDefaultInterviewStepsJob($orgaUin, $userUin),
            new CreateDefaultInterviewStepsJob($orgaUin, $userUin),
            new CreateDefaultHrFlagsJob($orgaUin, $userUin),
        ])->dispatch();

        return redirect()->to(Dashboard::getUrl());
    }

    public function allAgreements()
    {
        $userUin = Session::get('partaker_user_uin');
        $orgaUin = Session::get('selected_orga_uin');
        $userData = Session::get('partaker_user_data');

        if (! $userUin || ! $orgaUin || ! $userData) {
            return redirect()->route('home');
        }

        $companyInformation = UserOrgaRela::where('User_UIN', $userUin)
            ->with(['organisation' => function ($query) {
                $query->select('Orga_UIN', 'Orga_Name');
            }])
            ->get();

        if (! $companyInformation) {
            abort(Response::HTTP_FORBIDDEN, 'Organisation data not found.');
        }

        Session::put('company_information', $companyInformation);
        Session::put('user_data', $userData);

        return redirect()->to(CandidateManagement::getUrl());
    }

    public function agreementsData(Request $request): JsonResponse
    {
        $userUin = Session::get('partaker_user_uin');
        $orgaUin = $request->company_id;

        if (! $userUin || ! $orgaUin) {
            return response()->json(['message' => 'No organisation selected.'], Response::HTTP_UNAUTHORIZED);
        }

        $validated = $request->validate([
            'search'           => 'nullable|string|max:255',
            'date_from'        => 'nullable|date',
            'date_to'          => 'nullable|date|after_or_equal:date_from',
            'date_filter_type' => 'nullable|string|in:agreement_date,expiry_date',
            'per_page'         => 'nullable|integer|min:1|max:100',
            'page'             => 'nullable|integer|min:1',
            'statuses'         => 'nullable|array',
            'statuses.*'       => 'string|in:new,renew,expired,sign_pending,received',
        ]);

        $agreements = $this->agreementService->getAgreements(
            search: $validated['search'] ?? null,
            dateFrom: $validated['date_from'] ?? null,
            dateTo: $validated['date_to'] ?? null,
            dateFilterType: $validated['date_filter_type'] ?? 'agreement_date',
            perPage: $validated['per_page'] ?? 100,
            companyId: $orgaUin,
            statuses: $validated['statuses'] ?? []
        );

        return response()->json($agreements);
    }

    public function draftAgreementsData(Request $request): JsonResponse
    {
        $userUin = Session::get('partaker_user_uin');
        $orgaUin = $request->company_id;

        if (! $userUin || ! $orgaUin) {
            return response()->json(['message' => 'No organisation selected.'], Response::HTTP_UNAUTHORIZED);
        }

        $validated = $request->validate([
            'search'    => 'nullable|string|max:255',
            'date_from' => 'nullable|date',
            'date_to'   => 'nullable|date|after_or_equal:date_from',
            'per_page'  => 'nullable|integer|min:1|max:100',
            'page'      => 'nullable|integer|min:1',
        ]);

        $draftAgreements = $this->agreementService->getDraftAgreements(
            search: $validated['search'] ?? null,
            dateFrom: $validated['date_from'] ?? null,
            dateTo: $validated['date_to'] ?? null,
            perPage: $validated['per_page'] ?? 100,
            companyId: $orgaUin,
        );

        return response()->json($draftAgreements);
    }

    public function agreementNamesData(Request $request): JsonResponse
    {
        $userUin = Session::get('partaker_user_uin');
        $orgaUin = $request->company_id;

        if (! $userUin || ! $orgaUin) {
            return response()->json(['message' => 'No organisation selected.'], Response::HTTP_UNAUTHORIZED);
        }

        $validated = $request->validate([
            'search'    => 'nullable|string|max:255',
            'date_from' => 'nullable|date',
            'date_to'   => 'nullable|date|after_or_equal:date_from',
            'per_page'  => 'nullable|integer|min:1|max:100',
            'page'      => 'nullable|integer|min:1',
        ]);

        $draftAgreements = $this->agreementService->getAgreementNames(
            search: $validated['search'] ?? null,
            dateFrom: $validated['date_from'] ?? null,
            dateTo: $validated['date_to'] ?? null,
            perPage: $validated['per_page'] ?? 100,
            companyId: $orgaUin,
        );

        return response()->json($draftAgreements);
    }

    public function generateLink(Request $request): JsonResponse
    {
        $orgaUin = $request->query('company');
        abort_if(! $orgaUin, 403);

        $organisation = OrganisationDetails::where('Orga_UIN', $orgaUin)->firstOrFail();

        $link = $this->tinyUrlService->createFor(
            $organisation,
            $orgaUin,
            Session::get('partaker_user_uin'),
        );

        return response()->json([
            'short_url'  => $this->tinyUrlService->shortUrlFor($link),
            'expires_at' => $link->Link_Expy_On->toIso8601String(),
        ], 201);
    }

    public function contactAppRedirection(string $pageName)
    {
        $userUIN = session('partaker_user_uin');
        $orgaUIN = session('selected_orga_uin');

        abort_unless($userUIN && $orgaUIN, 403);

        $response = Http::withHeaders([
            'X-API-KEY' => config('services.contact_app.api_key'),
            'Accept'    => 'application/json',
        ])
            ->timeout(10000)
            ->post(config('services.contact_app.settings_url') . '/api/session-link', [
                'user_uin' => $userUIN,
                'orga_uin' => $orgaUIN,
                'page'     => $pageName,
            ]);

        $link = $response->json('data.link');

        if ($response->failed() || ! $response->json('success') || ! $link) {
            logger()->error('Contact app session-link failed', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
            return back()->with('error', 'Could not open Contact App settings.');
        }

        return redirect()->away($link);
    }
}
