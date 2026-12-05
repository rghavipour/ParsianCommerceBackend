<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Auth & Me', weight: 1)]
class AuthController extends Controller
{
    /**
     * Log out and revoke the current Sanctum access token.
     */
    #[Response(200, type: 'array{data: array{logged_out: bool}, meta: array{request_id: string}}')]
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return $this->successResponse(['logged_out' => true]);
    }
}
