<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AllowFeedbackEmbed
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if ($request->boolean('embed')) {
            $response->headers->remove('X-Frame-Options');
            $response->headers->set(
                'Content-Security-Policy',
                "frame-ancestors 'self' " . implode(' ', config('services.feedback_allowed_parents', []))
            );
        }

        return $response;
    }
}
