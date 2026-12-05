<?php

namespace App\Http\Controllers\Api\V1\Cart;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Cart\MergeCartRequest;
use App\Http\Resources\Api\V1\Cart\CartResource;
use App\Models\User;
use App\Services\Cart\CartService;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\HeaderParameter;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;

#[Group('Inquiry Cart', weight: 4)]
class CartMergeController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
    ) {}

    /**
     * Explicitly merge a guest cart into the authenticated customer's cart.
     */
    #[HeaderParameter('X-Cart-Token', description: 'Guest inquiry cart session token', required: false, type: 'string')]
    #[Response(200, type: 'array{data: array{merged_items: int, cart: CartResource}, meta: array{request_id: string}}')]
    public function __invoke(MergeCartRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $mergedItems = $this->cartService->mergeGuestCart($user, (string) $request->validated('cart_token'));
        $cart = $this->cartService->resolveCart($user, null, createIfMissing: true);

        return $this->successResponse([
            'merged_items' => $mergedItems,
            'cart' => $cart !== null ? new CartResource($cart) : CartResource::emptyPayload(),
        ]);
    }
}
