<?php

namespace App\Http\Controllers;

use App\Http\Requests\General\StoreFeedbackRequest;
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

        // abort_unless(! empty($u['id']) && ! empty($u['orga']), 422, 'User or organisation missing');

        $url = URL::temporarySignedRoute('feedback.enter', now()->addMinutes(20), [
            'uin'    => $u['id'],
            'pageId' => (string) $request->query('pageId', ''),
        ]);

        return response()->json(['url' => $url]);
    }
}
