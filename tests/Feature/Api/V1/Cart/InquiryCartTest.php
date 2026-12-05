<?php

namespace Tests\Feature\Api\V1\Cart;

use App\Enums\ErrorCode;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InquiryCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cart_lifecycle_uses_x_cart_token_decimal_strings_and_clears(): void
    {
        $product = Product::factory()->create();
        $allowedUnit = Unit::factory()->create(['title' => 'کیلوگرم']);
        $disallowedUnit = Unit::factory()->create(['title' => 'کارتن']);
        $product->units()->attach($allowedUnit->id, ['is_default' => true, 'conversion_rate' => 1]);

        $this->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.items_count', 0)
            ->assertJsonPath('data.items', []);

        // Disallowed unit
        $this->postJson('/api/v1/cart/items', [
            'product_id' => $product->id,
            'unit_id' => $disallowedUnit->id,
            'quantity' => 5,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', ErrorCode::ValidationError->value)
            ->assertJsonStructure(['error' => ['fields' => ['unit_id']]]);

        // Add item as guest
        $addResponse = $this->postJson('/api/v1/cart/items', [
            'product_id' => $product->id,
            'unit_id' => $allowedUnit->id,
            'quantity' => 12.5,
            'note' => 'گرید 8.8',
        ]);

        $addResponse
            ->assertCreated()
            ->assertHeader('X-Cart-Token')
            ->assertJsonPath('data.items_count', 1)
            ->assertJsonPath('data.items.0.quantity', '12.50')
            ->assertJsonMissingPath('data.total_price');

        $cartToken = (string) $addResponse->headers->get('X-Cart-Token');
        $itemId = (int) $addResponse->json('data.items.0.id');

        // Duplicate pair sums quantity
        $this->withHeader('X-Cart-Token', $cartToken)
            ->postJson('/api/v1/cart/items', [
                'product_id' => $product->id,
                'unit_id' => $allowedUnit->id,
                'quantity' => 2.5,
            ])
            ->assertCreated()
            ->assertJsonPath('data.items.0.quantity', '15.00');

        // PATCH quantity & note
        $this->withHeader('X-Cart-Token', $cartToken)
            ->patchJson('/api/v1/cart/items/'.$itemId, [
                'quantity' => 20,
                'note' => 'بسته مقاوم',
            ])
            ->assertOk()
            ->assertJsonPath('data.items.0.quantity', '20.00')
            ->assertJsonPath('data.items.0.note', 'بسته مقاوم');

        // Other guest gets 404
        $this->withHeader('X-Cart-Token', 'other-token')
            ->patchJson('/api/v1/cart/items/'.$itemId, ['quantity' => 1])
            ->assertNotFound()
            ->assertJsonPath('error.code', ErrorCode::NotFound->value);

        // Inactive product warning shown in GET /cart
        $product->update(['is_active' => false]);
        $this->withHeader('X-Cart-Token', $cartToken)
            ->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.items.0.is_product_active', false)
            ->assertJsonPath('data.items.0.warning', 'این کالا در حال حاضر غیرفعال است.');

        // DELETE item
        $this->withHeader('X-Cart-Token', $cartToken)
            ->deleteJson('/api/v1/cart/items/'.$itemId)
            ->assertOk()
            ->assertJsonPath('data.items_count', 0);

        // Re-add and DELETE entire cart
        $product->update(['is_active' => true]);
        $this->withHeader('X-Cart-Token', $cartToken)
            ->postJson('/api/v1/cart/items', [
                'product_id' => $product->id,
                'unit_id' => $allowedUnit->id,
                'quantity' => 1,
            ])
            ->assertCreated();

        $this->withHeader('X-Cart-Token', $cartToken)
            ->deleteJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.items_count', 0);
    }

    public function test_staff_roles_are_forbidden_from_cart_and_customer_can_merge_guest_cart(): void
    {
        $vendor = User::factory()->vendor()->create();
        Sanctum::actingAs($vendor);

        $this->getJson('/api/v1/cart')
            ->assertForbidden()
            ->assertJsonPath('error.code', ErrorCode::Forbidden->value);

        $product = Product::factory()->create();
        $unit = Unit::factory()->create();
        $product->units()->attach($unit->id, ['is_default' => true]);

        $customer = User::factory()->create();
        $customerCart = Cart::factory()->create(['user_id' => $customer->id]);
        CartItem::factory()->create([
            'cart_id' => $customerCart->id,
            'product_id' => $product->id,
            'unit_id' => $unit->id,
            'quantity' => 3,
        ]);

        $guestCart = Cart::factory()->create(['session_token' => 'merge-token-xyz']);
        CartItem::factory()->create([
            'cart_id' => $guestCart->id,
            'product_id' => $product->id,
            'unit_id' => $unit->id,
            'quantity' => 7.25,
        ]);

        Sanctum::actingAs($customer);

        $this->withHeader('X-Cart-Token', 'merge-token-xyz')
            ->postJson('/api/v1/cart/merge')
            ->assertOk()
            ->assertJsonPath('data.merged_items', 1)
            ->assertJsonPath('data.cart.items.0.quantity', '10.25');

        $this->assertDatabaseMissing('carts', ['id' => $guestCart->id]);
    }
}
