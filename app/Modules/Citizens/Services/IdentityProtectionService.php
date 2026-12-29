<?php

namespace App\Modules\Citizens\Services;

use Illuminate\Support\Facades\Crypt;

class IdentityProtectionService
{
    public function mask(?string $value, int $visibleTail = 4): ?string
    {
        if ($value === null) {
            return null;
        }
        $clean = trim($value);
        if ($clean === '') {
            return null;
        }
        $len = mb_strlen($clean);
        if ($len <= $visibleTail) {
            return str_repeat('*', $len);
        }

        return str_repeat('*', min(8, $len - $visibleTail)).mb_substr($clean, -$visibleTail);
    }

    public function encrypt(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return Crypt::encryptString(trim($value));
    }

    public function decrypt(?string $encrypted): ?string
    {
        if ($encrypted === null || $encrypted === '') {
            return null;
        }

        return Crypt::decryptString($encrypted);
    }

    public function hmac(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        $normalized = preg_replace('/\s+/', '', strtoupper(trim($value)));
        $key = (string) (env('BI_HMAC_KEY') ?: config('app.key'));

        return hash_hmac('sha256', (string) $normalized, $key);
    }
}
