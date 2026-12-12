<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AllowFeedbackEmbed
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $embedded = $request->boolean('embed')
            || $request->is('feedback', 'feedback/*')
            || $request->session()->get('feedback_embed') === true;

        if ($embedded) {
            $parents = config('services.contact_app.feedback_allowed_parents', []);

            $response->headers->remove('X-Frame-Options');
            $response->headers->set(
                'Content-Security-Policy',
                "frame-ancestors 'self' " . implode(' ', $parents)
            );
        }

        return $response;
    }
}
