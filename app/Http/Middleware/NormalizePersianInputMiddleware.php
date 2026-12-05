<?php

namespace App\Http\Middleware;

use App\Support\Text\PersianNormalizer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NormalizePersianInputMiddleware
{
    /**
     * Keys whose values should never be altered.
     *
     * @var list<string>
     */
    private const EXCLUDED_KEYS = [
        'password',
        'password_confirmation',
        'token',
    ];

    /**
     * Mobile keys normalized to 09xxxxxxxxx format.
     *
     * @var list<string>
     */
    private const MOBILE_KEYS = [
        'mobile',
        'receiver_mobile',
    ];

    /**
     * Keys where Persian/Arabic letters and digits should be normalized without altering prose fields unexpectedly.
     * Note: We normalize Persian/Arabic letters and digits across all string inputs except EXCLUDED_KEYS,
     * and apply mobile formatting on MOBILE_KEYS.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $input = $request->all();

        if ($input !== []) {
            $request->merge($this->normalizeArray($input));
        }

        return $next($request);
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function normalizeArray(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array($key, self::EXCLUDED_KEYS, true)) {
                continue;
            }

            if (is_array($value)) {
                $data[$key] = $this->normalizeArray($value);

                continue;
            }

            if (! is_string($value)) {
                continue;
            }

            if (is_string($key) && in_array($key, self::MOBILE_KEYS, true)) {
                $data[$key] = PersianNormalizer::normalizeMobile($value) ?? '';

                continue;
            }

            $data[$key] = PersianNormalizer::normalize($value) ?? '';
        }

        return $data;
    }
}
