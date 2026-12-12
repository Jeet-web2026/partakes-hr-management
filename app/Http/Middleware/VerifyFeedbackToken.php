<?php

namespace App\Http\Middleware;

use App\Support\FeedbackTokenVerifier;
use Closure;
use Illuminate\Http\Request;

class VerifyFeedbackToken
{
    public function handle(Request $request, Closure $next)
    {
        $user = FeedbackTokenVerifier::verify($request->bearerToken());

        if (! $user) {
            return response()->json(['message' => 'Invalid or expired token'], 401);
        }

        $request->attributes->set('feedback_user', $user);

        return $next($request);
    }
}
