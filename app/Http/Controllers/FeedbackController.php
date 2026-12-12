<?php

namespace App\Http\Controllers;

use App\Http\Requests\General\StoreFeedbackRequest;
use App\Models\UserOrgaRela;
use App\Services\Common\FeedbackService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\URL;

class FeedbackController extends Controller
{
    public function __construct(protected FeedbackService $feedbackService) {}

    public function store(StoreFeedbackRequest $request)
    {
        $userUin = Session::get('partaker_user_uin');

        $this->feedbackService->store([
            ...$request->validated(),
            'created_by' => $userUin,
        ]);

        return back()->with('success', 'Thank you for sharing your valuable feedback. Your input is greatly appreciated.');
    }

    public function embedUrl(Request $request)
    {
        $u = $request->attributes->get('feedback_user');

        abort_unless(! empty($u['id']), 422, 'User or organisation missing');

        $url = URL::temporarySignedRoute('feedback.enter', now()->addMinutes(20), [
            'uin'    => $u['id'],
            'pageId' => (string) $request->query('pageId', ''),
        ]);

        return response()->json(['url' => $url]);
    }

    public function redirectUri(Request $request)
    {
        $uin = (string) $request->query('uin');
        abort_if($uin === '', 422, 'Missing uin');

        $orgaUin = UserOrgaRela::with('user')->where('User_UIN', $uin)->first();
        abort_if($orgaUin === null, 403, 'Unknown user');

        $request->session()->regenerate();
        Session::put('partaker_user_uin', $uin);
        Session::put('selected_orga_uin', (string) $orgaUin->Orga_UIN);
        Session::put('partaker_user_data', $orgaUin->user->toArray());

        return redirect('/feedback?' . http_build_query(array_filter([
            'embed'  => 1,
            'pageId' => $request->query('pageId'),
        ])));
    }
}
