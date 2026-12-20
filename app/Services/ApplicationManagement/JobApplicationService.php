<?php

namespace App\Services\ApplicationManagement;

use App\Models\HrMastJobAply;
use App\Models\InterviewStep;
use App\Models\MastDist;
use App\Models\MastHrFlag;
use App\Models\MastIntvQstn;
use App\Models\MastIntvStep;
use App\Models\MastStat;
use App\Models\PinCode;
use App\Models\ShareLink;
use App\Services\Agreement\AgreementService;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class JobApplicationService
{
    private const MASTER_CACHE_TTL_MINUTES = 60;
    private const MASTER_CACHE_KEYS = ['stages', 'steps', 'flags', 'questions'];

    public function __construct(protected AgreementService $agreementService) {}

    private const UPLOAD_DIRECTORY = 'job-applications/bio-data';

    public function create(array $data, UploadedFile $bioData, string $token, string $orguin): HrMastJobAply
    {
        $disk = $this->disk();
        $path = $bioData->store(self::UPLOAD_DIRECTORY, $disk);

        if ($path === false) {
            throw new RuntimeException('The résumé could not be stored.');
        }

        try {
            // both writes succeed together or neither is saved
            return DB::transaction(function () use ($data, $path, $token, $orguin) {
                $application = HrMastJobAply::create($this->prepare($data) + [
                    'Bio_Data_Path' => $path,
                    'Link_UIN'      => $token,
                    'Orga_UIN'      => $orguin,
                    'App_Stus'      => 'new',
                ]);

                ShareLink::where('Link_UIN', $token)->update([
                    'Link_Expy_On' => now(),
                ]);

                return $application;
            });
        } catch (UniqueConstraintViolationException $e) {
            $this->deleteFileQuietly($disk, $path);

            throw ValidationException::withMessages([
                'Link_UIN' => 'This link was already used.',
            ]);
        } catch (Throwable $e) {
            $this->deleteFileQuietly($disk, $path);

            throw $e;
        }
    }

    /** A failed cleanup must never hide the original error. */
    private function deleteFileQuietly(string $disk, string $path): void
    {
        try {
            Storage::disk($disk)->delete($path);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function prepare(array $data): array
    {
        $ownMobile = (bool) (int) ($data['Own_Mo'] ?? 0);
        $ownLaptop = (bool) (int) ($data['Own_Lptp'] ?? 0);
        $hasLicence = (bool) (int) ($data['Drvi_Lisc'] ?? 0);
        $relocate  = (bool) (int) ($data['Rlca'] ?? 0);

        if (! $ownMobile) {
            $data['Mo_Type'] = null;
            $data['MO_OS']   = null;
        } elseif (($data['Mo_Type'] ?? null) !== 'Smart Phone') {
            $data['MO_OS'] = null;
        }

        if (! $ownLaptop) {
            $data['Lptp_OS'] = null;
        }

        if (! $hasLicence) {
            $data['Vcle_Type_Lisc'] = null;
        }

        if (! $relocate) {
            $data['Rlca_Area'] = null;
        }

        return [
            'FaNm'           => $data['FaNm'],
            'MiNm'           => $data['MiNm'] ?? null,
            'SuNm'           => $data['SuNm'],
            'Gend'           => $data['Gend'],
            'DOB'            => $data['DOB'],
            'MoTu'           => $data['MoTu'],
            'Cutr_UIN'       => $data['Cutr_UIN'],
            'PinCod_UIN'     => $data['PinCod_UIN'],
            'Mo_No'          => $data['Mo_No'],
            'Emai'           => $data['Emai'],
            'Own_Mo'         => $ownMobile,
            'Mo_Type'        => $data['Mo_Type'],
            'MO_OS'          => $data['MO_OS'],
            'Own_Lptp'       => $ownLaptop,
            'Lptp_OS'        => $data['Lptp_OS'],
            'Drvi_Lisc'      => $hasLicence,
            'Vcle_Type_Lisc' => $data['Vcle_Type_Lisc'],
            'Rlca'           => $relocate,
            'Rlca_Area'      => $data['Rlca_Area'],
            'Job_Intr'       => $data['Job_Intr'],
            'Job_Type'       => $data['Job_Type'],
            'Distr' => $this->getDistrict($data['PinCod_UIN']),
            'State' => $this->getState($data['PinCod_UIN'])
        ];
    }

    private function disk(): string
    {
        return config('filesystems.job_application_disk', config('filesystems.default'));
    }

    public function paginateApplications(array $filters = []): LengthAwarePaginator
    {
        $search = $filters['search'] ?? null;

        $query = HrMastJobAply::query()
            ->with('country', 'interestedpositionDetails', 'stage', 'step', 'isVerified')
            ->when($filters['company_id'] ?? null, fn($q, $companyId) => $q->where('Orga_UIN', $companyId))
            ->when($search, function ($q, $term) {
                $q->where(function ($q) use ($term) {
                    $like = "%{$term}%";
                    $q->where('FaNm', 'like', $like)
                        ->orWhere('MiNm', 'like', $like)
                        ->orWhere('SuNm', 'like', $like)
                        ->orWhere('Emai', 'like', $like)
                        ->orWhere('Mo_No', 'like', $like)
                        ->orWhere('Job_Intr', 'like', $like);
                });
            })
            ->when($filters['job_type'] ?? null, fn($q, $jobType) => $q->where('Job_Type', $jobType))
            ->when($filters['date_from'] ?? null, fn($q, $from) => $q->whereDate('CrBy', '>=', $from))
            ->when($filters['date_to'] ?? null, fn($q, $to) => $q->whereDate('CrBy', '<=', $to))
            ->when(
                $filters['statuses'] ?? null,
                fn($q, $statuses) => $q->whereIn('App_Stus', (array) $statuses)
            )
            ->latest('Aply_UIN');

        $perPage = min((int) ($filters['per_page'] ?? 100), 250);

        return $query->paginate($perPage)->through(function (HrMastJobAply $application) {
            $canManageEmployeeProfile = $this->isEmployeeDocumentUpdate($application);
            $routeParams = [
                'orguin' => $application->Orga_UIN,
                'uin'    => $application->Aply_UIN,
            ];
            return [
                'id'          => (string) $application->Aply_UIN,
                'fullName'    => trim(implode(' ', array_filter([
                    $application->FaNm,
                    $application->MiNm,
                    $application->SuNm,
                ]))),
                'firstName'   => $application->FaNm,
                'middleName'  => $application->MiNm,
                'surname'     => $application->SuNm,
                'gender'      => $application->Gend,
                'dateOfBirth' => $application->DOB?->format('Y-m-d'),
                'motherTongue' => $application->MoTu,
                'country'     => $application->country->Name,
                'pincode'     => $application->PinCod_UIN,
                'mobile'      => $application->Mo_No,
                'email'       => $application->Emai,

                'ownMobile'   => $application->Own_Mo,
                'mobileType'  => $application->Mo_Type,
                'mobileOs'    => $application->MO_OS,

                'ownLaptop'   => $application->Own_Lptp,
                'laptopOs'    => $application->Lptp_OS,

                'drivingLicence' => $application->Drvi_Lisc,
                'licenceType'    => $application->Vcle_Type_Lisc,

                'relocate'        => $application->Rlca,
                'relocationArea'  => $application->Rlca_Area,

                'jobInterest' => $application->interestedpositionDetails?->Dsig_Name,
                'jobType'     => $application->Job_Type,

                'bioDataUrl' => $application->Bio_Data_Path
                    ? URL::temporarySignedRoute(
                        'job-applications.bio-data',
                        now()->addMinutes(15),
                        ['application' => $application->Aply_UIN]
                    )
                    : null,


                'viewDataUrl' => route('applications.view', [
                    'orguin' => $application->Orga_UIN,
                    'uin' => $application->Aply_UIN
                ]),

                'companyId'  => $application->Orga_UIN,
                'linkId'     => $application->Link_UIN,
                'appliedOn'  => $application->CrBy?->format('Y-m-d H:i'),
                'canManageEmployeeProfile' => $canManageEmployeeProfile,
                'addEmployeeProfileUrl'    => $canManageEmployeeProfile
                    ? route('employees.profile.create', $routeParams)
                    : null,
                'verifyEmployeeProfileUrl' => $canManageEmployeeProfile
                    ? null
                    : null,
                'isVerified' => $application->isVerified?->Stau_Name,
            ];
        });
    }

    public function bioDataDisk(): string
    {
        return config('filesystems.job_application_disk', config('filesystems.default'));
    }

    private function isEmployeeDocumentUpdate(HrMastJobAply $application): bool
    {
        return $this->sameName($application->stage?->Stage_Name, config('services.stage_for_documentupdate'))
            && $this->sameName($this->stepName($application->step), 'Employee document update');
    }

    private function stepName(?MastIntvStep $step): ?string
    {
        $raw = $step?->Intv_Step_Name;
        if ($raw === null) {
            return null;
        }

        $decoded = json_decode($raw, true);

        return is_string($decoded) ? $decoded : $raw;
    }

    private function sameName(?string $actual, string $expected): bool
    {
        return $actual !== null
            && mb_strtolower(trim($actual)) === mb_strtolower($expected);
    }

    public function findForOrganisation(string $orguin, int $uin): HrMastJobAply
    {
        return HrMastJobAply::query()
            ->where('Orga_UIN', $orguin)
            ->where('Aply_UIN', $uin)
            ->firstOrFail();
    }

    public function getForView(string $orguin, int $uin): array
    {
        $application = HrMastJobAply::query()
            ->with(['country', 'interestedpositionDetails', 'sharedLinkDetails', 'company'])
            ->where('Aply_UIN', $uin)
            ->firstOrFail();

        $stages = InterviewStep::query()
            ->forOrganisation($orguin)
            ->active()
            ->orderBy('Stage_Sort');

        $steps = $this->remembered('steps', $orguin, fn() => MastIntvStep::query()
            ->forOrganisation($orguin)
            ->active()
            ->orderBy('Intv_Step_Name')
            ->get());

        $flags = $this->remembered('flags', $orguin, fn() => MastHrFlag::query()
            ->forOrganisation($orguin)
            ->active()
            ->orderBy('hr_flag_name')
            ->get());

        $questions = $this->remembered(
            'questions',
            $orguin,
            fn() => $this->getActiveQuestionsByOrganisation($orguin)
        );

        $stageNames    = $stages->pluck('Stage_Name', 'Stage_UIN');
        $stepNames     = $steps->pluck('Intv_Step_Name', 'Intv_Step_UIN');
        $questionTexts = collect($questions)->pluck('Question_Text', 'intv_qstn_UIN');

        $history = $application->queryHistory()
            ->latest('CrOn')
            ->get()
            ->each(function ($h) use ($stageNames, $stepNames, $questionTexts) {
                $h->setAttribute('stage_name', $stageNames[$h->Stage_UIN] ?? '—');
                $h->setAttribute('step_name', $stepNames[$h->Intv_Step_UIN] ?? '—');
                $h->setAttribute('question_text', $questionTexts[$h->Ques_UIN] ?? '—');
            });

        return [
            'orguin'             => $orguin,
            'application'        => $application,
            'stages'             => (clone $stages)->withoutEntryFor($orguin, $uin)
                ->get(),
            'steps'              => $steps,
            'flags'              => $flags,
            'questions'          => $questions,
            'history'            => $history,
            'userData'           => $this->agreementService->fetchUserData(Session::get('partaker_access_token')),
            'companyInformation' => $application->company,
            'bioDataUrl'         => $application->Bio_Data_Path
                ? URL::temporarySignedRoute(
                    'job-applications.bio-data',
                    now()->addMinutes(15),
                    ['application' => $application->Aply_UIN]
                )
                : null,
        ];
    }

    private function remembered(string $name, string $orguin, \Closure $query): mixed
    {
        return Cache::remember(
            "hr:master:{$name}:{$orguin}",
            now()->addMinutes(self::MASTER_CACHE_TTL_MINUTES),
            $query
        );
    }

    public function forgetMasterCache(string $orguin, ?array $names = null): void
    {
        foreach ($names ?? self::MASTER_CACHE_KEYS as $name) {
            Cache::forget("hr:master:{$name}:{$orguin}");
        }
    }

    public function updateQuery(string $orguin, int $uin, array $data, string $userId): void
    {
        DB::transaction(function () use ($orguin, $uin, $data, $userId) {
            $application = $this->findForOrganisation($orguin, $uin);

            $application->update([
                'Stage_UIN'     => $data['stage'],
                'Intv_Step_UIN' => $data['step'],
            ]);

            $application->flags()->sync($data['flags'] ?? []);

            $application->queryHistory()->create([
                'Org_UIN'       => $application->Orga_UIN,
                'Stage_UIN'     => $data['stage'],
                'Intv_Step_UIN' => $data['step'],
                'Ques_UIN'      => $data['question'],
                'Qury_Answer'   => $data['answer'],
                'Qury_Marks'    => $data['marks'],
                'CrBy'          => $userId,
            ]);
        });
    }

    public function getActiveQuestionsByOrganisation(string $orgId)
    {
        return MastIntvQstn::query()
            ->forOrganisation($orgId)
            ->active()
            ->orderBy('Question_Text')
            ->get();
    }

    private function getDistrict(string $pincode)
    {
        $disTrictUin = PinCode::query()->where('pin_code_No', $pincode)->value('Dist_UIN');

        return MastDist::query()->where('Dist_UIN', $disTrictUin)->value('Dist_Comp_Name');
    }

    private function getState(string $pincode)
    {
        $stateUin = PinCode::query()->where('pin_code_No', $pincode)->value('Stat_UIN');

        return MastStat::query()->where('Stat_UIN', $stateUin)->value('Stat_Comp_Name');
    }

    public function makeFormUrl(string $orguin, string $uin): array
    {
        $application = HrMastJobAply::query()
            ->with(['stage', 'step'])
            ->where('Orga_UIN', $orguin)
            ->where('Aply_UIN', $uin)
            ->firstOrFail();

        abort_unless(
            $this->isEmployeeDocumentUpdate($application),
            403,
            'Employee profile link is not available at this stage.'
        );

        $response = Http::baseUrl(rtrim((string) config('services.contact_app.settings_url'), '/'))
            ->withHeaders(['X-Api-Key' => (string) config('services.contact_app.api_key')])
            ->acceptJson()
            ->timeout(10)
            ->post("/api/generate-invite-link", [
                'orga_uin' => $application->Orga_UIN,
                'user_uin' => session('partaker_user_uin'),
                'uin' => $uin
            ])
            ->throw();

        $link = $response->json('data.link');

        if (! $link) {
            throw new RuntimeException('Contact app returned no invite link.');
        }

        return [
            'link'       => $link,
            'expires_at' => Carbon::parse($response->json('expires_at')),
        ];
    }
}
