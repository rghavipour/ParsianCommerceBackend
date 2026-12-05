<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\UpdateMeRequest;
use App\Http\Resources\Api\V1\Auth\UserResource;
use App\Models\User;
use App\Services\Auth\MeService;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Auth & Me', weight: 1)]
class MeController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly MeService $meService,
    ) {}

    /**
     * Get the authenticated user's profile.
     */
    #[Response(200, type: 'array{data: UserResource, meta: array{request_id: string}}')]
    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorize('viewSelf', $user);

        return $this->successResponse(new UserResource($user));
    }

    /**
     * Update the authenticated user's name.
     */
    #[Response(200, type: 'array{data: UserResource, meta: array{request_id: string}}')]
    public function update(UpdateMeRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $updated = $this->meService->updateName($user, (string) $request->validated('name'));

        return $this->successResponse(new UserResource($updated));
    }
}
