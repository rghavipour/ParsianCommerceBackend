<?php

namespace App\Http\Controllers\Api\V1\Cart;

use App\Http\Controllers\Api\V1\Cart\Concerns\ResolvesCartToken;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Cart\CartResource;
use App\Models\Cart;
use App\Services\Cart\CartService;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\HeaderParameter;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Inquiry Cart', weight: 4)]
class CartController extends Controller
{
    use AuthorizesRequests, ResolvesCartToken;

    public function __construct(
        private readonly CartService $cartService,
    ) {}

    /**
     * Get the current inquiry cart (guest via X-Cart-Token or authenticated customer).
     */
    #[HeaderParameter('X-Cart-Token', description: 'Guest inquiry cart session token', required: false, type: 'string')]
    #[Response(200, type: 'array{data: CartResource, meta: array{request_id: string}}')]
    public function show(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $this->authorizeForUser($user, 'interact', Cart::class);

        $cartToken = $this->resolveCartToken($request);
        $cart = $this->cartService->resolveCart($user, $cartToken);

        return $this->successResponse(
            $cart !== null ? new CartResource($cart) : CartResource::emptyPayload($cartToken),
        );
    }

    /**
     * Remove all items from the current inquiry cart.
     */
    #[HeaderParameter('X-Cart-Token', description: 'Guest inquiry cart session token', required: false, type: 'string')]
    #[Response(200, type: 'array{data: CartResource, meta: array{request_id: string}}')]
    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $this->authorizeForUser($user, 'interact', Cart::class);

        $cartToken = $this->resolveCartToken($request);
        $cart = $this->cartService->clearCart($user, $cartToken);

        return $this->successResponse(
            $cart !== null ? new CartResource($cart) : CartResource::emptyPayload($cartToken),
        );
    }
}
