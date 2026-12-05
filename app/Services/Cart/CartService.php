<?php

namespace App\Services\Cart;

use App\Enums\ErrorCode;
use App\Exceptions\DomainException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CartService
{
    public function resolveCart(?User $user, ?string $cartToken, bool $createIfMissing = false): ?Cart
    {
        if ($user !== null) {
            $cart = Cart::query()->where('user_id', $user->id)->first();

            if ($cart === null && $createIfMissing) {
                $cart = Cart::query()->create(['user_id' => $user->id]);
            }

            return $cart?->loadMissing(['items.product', 'items.unit']);
        }

        $token = $this->sanitizeCartToken($cartToken);

        if ($token !== null) {
            $cart = Cart::query()
                ->whereNull('user_id')
                ->where('session_token', $token)
                ->first();

            if ($cart !== null) {
                return $cart->loadMissing(['items.product', 'items.unit']);
            }
        }

        if (! $createIfMissing) {
            return null;
        }

        $cart = Cart::query()->create([
            'session_token' => $token ?? (string) Str::uuid(),
        ]);

        return $cart->loadMissing(['items.product', 'items.unit']);
    }

    public function addItem(
        ?User $user,
        ?string $cartToken,
        int $productId,
        int $unitId,
        float $quantity,
        ?string $note = null,
    ): Cart {
        $product = Product::query()->findOrFail($productId);
        $this->ensureProductAndUnitAreValid($product, $unitId);

        return DB::transaction(function () use ($user, $cartToken, $product, $unitId, $quantity, $note): Cart {
            $cart = $this->resolveCart($user, $cartToken, createIfMissing: true);
            assert($cart !== null);

            $existingItem = CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('product_id', $product->id)
                ->where('unit_id', $unitId)
                ->first();

            if ($existingItem !== null) {
                $existingItem->update([
                    'quantity' => round((float) $existingItem->quantity + $quantity, 2),
                    'note' => $note ?? $existingItem->note,
                ]);
            } else {
                CartItem::query()->create([
                    'cart_id' => $cart->id,
                    'product_id' => $product->id,
                    'unit_id' => $unitId,
                    'quantity' => round($quantity, 2),
                    'note' => $note,
                ]);
            }

            return $cart->fresh(['items.product', 'items.unit']) ?? $cart;
        });
    }

    /**
     * @param  array{quantity?: float|int|string, note?: string|null}  $data
     */
    public function updateItem(?User $user, ?string $cartToken, int $itemId, array $data): Cart
    {
        $cart = $this->resolveCart($user, $cartToken);

        if ($cart === null) {
            throw new DomainException(ErrorCode::NotFound, (string) __('messages.cart_item_not_found'));
        }

        /** @var CartItem|null $item */
        $item = $cart->items()->with('product')->find($itemId);

        if ($item === null) {
            throw new DomainException(ErrorCode::NotFound, (string) __('messages.cart_item_not_found'));
        }

        $item->update([
            'quantity' => array_key_exists('quantity', $data)
                ? round((float) $data['quantity'], 2)
                : (float) $item->quantity,
            'note' => array_key_exists('note', $data) ? $data['note'] : $item->note,
        ]);

        return $cart->fresh(['items.product', 'items.unit']) ?? $cart;
    }

    public function removeItem(?User $user, ?string $cartToken, int $itemId): Cart
    {
        $cart = $this->resolveCart($user, $cartToken);

        if ($cart === null) {
            throw new DomainException(ErrorCode::NotFound, (string) __('messages.cart_item_not_found'));
        }

        $deleted = $cart->items()->whereKey($itemId)->delete();

        if ($deleted === 0) {
            throw new DomainException(ErrorCode::NotFound, (string) __('messages.cart_item_not_found'));
        }

        return $cart->fresh(['items.product', 'items.unit']) ?? $cart;
    }

    public function clearCart(?User $user, ?string $cartToken): ?Cart
    {
        $cart = $this->resolveCart($user, $cartToken);

        if ($cart === null) {
            return null;
        }

        $cart->items()->delete();

        return $cart->fresh(['items.product', 'items.unit']) ?? $cart;
    }

    public function mergeGuestCart(User $user, ?string $cartToken): int
    {
        $token = $this->sanitizeCartToken($cartToken);

        if ($token === null) {
            return 0;
        }

        $guestCart = Cart::query()
            ->whereNull('user_id')
            ->where('session_token', $token)
            ->with('items')
            ->first();

        if ($guestCart === null) {
            return 0;
        }

        return DB::transaction(function () use ($user, $guestCart): int {
            $userCart = Cart::query()->firstOrCreate(['user_id' => $user->id]);
            $mergedCount = 0;

            foreach ($guestCart->items as $guestItem) {
                $existing = CartItem::query()
                    ->where('cart_id', $userCart->id)
                    ->where('product_id', $guestItem->product_id)
                    ->where('unit_id', $guestItem->unit_id)
                    ->first();

                if ($existing !== null) {
                    $existing->update([
                        'quantity' => round((float) $existing->quantity + (float) $guestItem->quantity, 2),
                        'note' => $existing->note ?? $guestItem->note,
                    ]);
                } else {
                    CartItem::query()->create([
                        'cart_id' => $userCart->id,
                        'product_id' => $guestItem->product_id,
                        'unit_id' => $guestItem->unit_id,
                        'quantity' => $guestItem->quantity,
                        'note' => $guestItem->note,
                    ]);
                }

                $mergedCount++;
            }

            $guestCart->delete();

            return $mergedCount;
        });
    }

    private function ensureProductAndUnitAreValid(Product $product, int $unitId): void
    {
        if (! $product->is_active) {
            $message = (string) __('messages.cart_product_inactive');

            throw new DomainException(
                ErrorCode::ValidationError,
                $message,
                fields: ['product_id' => [$message]],
            );
        }

        $unitAllowed = $product->units()
            ->where('units.id', $unitId)
            ->where('units.is_active', true)
            ->exists();

        if (! $unitAllowed) {
            $message = (string) __('messages.cart_invalid_product_unit');

            throw new DomainException(
                ErrorCode::ValidationError,
                $message,
                fields: ['unit_id' => [$message]],
            );
        }
    }

    private function sanitizeCartToken(?string $cartToken): ?string
    {
        if ($cartToken === null) {
            return null;
        }

        $trimmed = trim($cartToken);

        return $trimmed === '' ? null : substr($trimmed, 0, 100);
    }
}
