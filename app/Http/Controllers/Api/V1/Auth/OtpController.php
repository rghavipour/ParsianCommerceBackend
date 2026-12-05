<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Api\V1\Cart\Concerns\ResolvesCartToken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\RequestOtpRequest;
use App\Http\Requests\Api\V1\Auth\VerifyOtpRequest;
use App\Http\Resources\Api\V1\Auth\AuthSessionResource;
use App\Services\Auth\OtpService;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\HeaderParameter;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;

#[Group('Auth & Me', weight: 1)]
class OtpController extends Controller
{
    use ResolvesCartToken;

    public function __construct(
        private readonly OtpService $otpService,
    ) {}

    /**
     * Request an SMS one-time verification code (OTP).
     */
    #[Response(202, type: 'array{data: array{expires_in: int, resend_after: int}, meta: array{request_id: string}}')]
    public function request(RequestOtpRequest $request): JsonResponse
    {
        $result = $this->otpService->requestOtp(
            mobile: (string) $request->validated('mobile'),
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return $this->acceptedResponse($result);
    }

    /**
     * Verify OTP code, register/sign in user, and optionally merge guest cart.
     */
    #[HeaderParameter('X-Cart-Token', description: 'Optional guest inquiry cart token to merge upon sign-in', required: false, type: 'string')]
    #[Response(200, type: 'array{data: AuthSessionResource, meta: array{request_id: string}}')]
    public function verify(VerifyOtpRequest $request): JsonResponse
    {
        $session = $this->otpService->verifyOtp(
            mobile: (string) $request->validated('mobile'),
            code: (string) $request->validated('code'),
            cartToken: $this->resolveCartToken($request),
        );

        return $this->successResponse(new AuthSessionResource($session));
    }
}
