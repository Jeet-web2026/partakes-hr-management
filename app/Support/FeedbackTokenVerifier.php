<?php

namespace App\Support;

class FeedbackTokenVerifier
{
    public static function verify(?string $token): ?array
    {
        $secret = config('services.contact_app.feedback_secret');

        if (! $secret || ! $token || substr_count($token, '.') !== 1) {
            return null;
        }

        [$payload, $sig] = explode('.', $token);

        if (! hash_equals(hash_hmac('sha256', $payload, $secret), $sig)) {
            return null;
        }

        $data = json_decode(base64_decode(strtr($payload, '-_', '+/')), true);

        if (! is_array($data) || ($data['exp'] ?? 0) < time()) {
            return null;
        }

        return $data;
    }
}
