<?php

use App\Http\Controllers\AgreementNameController;
use App\Http\Controllers\CompanySwitchController;
use App\Http\Controllers\DashboardManagementController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\JobApplicationManagementController;
use App\Http\Controllers\Optimization\OptimizationController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::controller(HomeController::class)->group(function () {
    Route::get('/', 'index')->name('home');
    Route::post('/select-organisation', 'selectOrganisation')->name('select-organisation');
});

Route::middleware('partaker.session')->group(function () {
    Route::controller(HomeController::class)->group(function () {
        Route::get('agreements-name/data', 'agreementNamesData')->name('agreements-name.data');
        Route::get('/generate-link', 'generateLink')
            ->name('tiny-url.store');
        Route::get('contact-app/redirection/{pageName}', 'contactAppRedirection')
            ->name('contact-app.redirection');
    });

    Route::controller(AgreementNameController::class)->group(function () {
        Route::get('add-agreement-name', 'index')->name('add-agreement-name');
        Route::post('agreement-names', 'store')
            ->name('agreement-names.store');
        Route::delete('/agreement-names/{id}', 'destroy')
            ->name('agreement-names.destroy');
        Route::get('fetchNameByCategoryandType', 'fetchAgreementName')->name('fetchagreements.name');
    });

    Route::controller(FeedbackController::class)->group(function () {
        Route::post('feedback-store', 'store')->name('feedback-store');
    });

    Route::controller(DashboardManagementController::class)->group(function () {
        Route::post('dashboard/data', 'index')->name('dashboard-data');
    });

    Route::prefix('optimize')->controller(OptimizationController::class)->group(function () {
        Route::get('cache', 'cache')->name('optimize.cache');
        Route::get('clear', 'clear')->name('optimize.clear');
    });


    Route::prefix('applications')->controller(JobApplicationManagementController::class)
        ->name('applications.')->group(function () {
            Route::get('{orguin}/{uin}', 'view')->name('view');
            Route::get('{orguin}/{uin}/resume', 'resume')->name('resume');
            Route::post('{orguin}/{uin}/query', 'updateQuery')->name('query.update');
            Route::get('/stages/{stage}/{organisation}/steps', 'stageBysteps')
                ->name('stages.steps');
        });
});

Route::controller(JobApplicationManagementController::class)->group(function () {
    Route::get('/t/{token}', 'redirect')
        ->where('token', '[a-z0-9]{6,12}')
        ->name('tiny-url.redirect');

    Route::get('job-apply/{token}/{orguin}', 'show')
        ->name('job-apply.show');

    Route::post('submit-application/{token}/{orguin}', 'store')
        ->name('application-management.store');

    Route::get('/job-applications', 'index')
        ->name('job-applications.index')
        ->middleware('partaker.session');

    Route::get('/job-applications/{application}/bio-data', 'bioData')
        ->middleware('signed', 'partaker.session')
        ->name('job-applications.bio-data');

    Route::get('/apply/{submitTime}/success', 'success')
        ->name('job-application.success');

    Route::get(
        '/organisations/{orguin}/applications/{uin}/employee-profile/create',
        'createDocumentfillingapplicationLink'
    )->middleware('partaker.session')->name('employees.profile.create');


    Route::get('/employee-profile/form/{uin}', 'documentVerificationForm')
        ->middleware('signed', 'partaker.session')
        ->name('employee-profile.form');
});

Route::get('/feedback/redirect', [FeedbackController::class, 'redirectUri'])
    ->middleware('signed')
    ->name('feedback.enter');

Route::get('/go/settings', function () {
    $payload = base64_encode(json_encode([
        'user_uin' => session('partaker_user_uin'), // adjust: your user id key
        'orga_uin' => session('selected_orga_uin'),
        'exp'      => now()->addSeconds(60000)->timestamp,
        'nonce'    => Str::random(32),
    ]));

    $sig = hash_hmac('sha256', $payload, env('SSO_SECRET', 1234));

    return redirect(config('services.contact_app.settings_url') . '/sso?' . http_build_query([
        'data' => $payload,
        'sig'  => $sig,
        'tab'  => 'subscription',
    ]));
})->middleware('web')->name('go.settings');

Route::post('/company/switch', CompanySwitchController::class)->name('company.switch');

Route::fallback(function () {
    return redirect()->route('home');
});
