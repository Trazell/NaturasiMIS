<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddInventoryItemTest extends TestCase
{
    use RefreshDatabase;

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    /** Returns a valid payload for adding an inventory item. */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'product_name'  => 'Burrata',
            'category'      => 'Cheese Product',
            'quantity'      => 50.00,
            'unit'          => 'kg',
            'reorder_level' => 20.00,
        ], $overrides);
    }

    /** Creates a user with the given role and returns an authenticated test instance. */
    private function actingAsRole(string $role): static
    {
        $user = User::factory()->create(['role' => $role]);
        return $this->actingAs($user);
    }

    // -----------------------------------------------------------------------
    // TC-01  Happy path — all fields provided
    // -----------------------------------------------------------------------

    /** @test */
    public function test_authorized_user_can_add_inventory_item_with_all_fields(): void
    {
        $response = $this->actingAsRole('admin')
            ->postJson('/api/inventory/items', $this->validPayload());

        $response->assertStatus(201)
                 ->assertJsonFragment(['product_name' => 'Burrata']);

        $this->assertDatabaseHas('inventory_items', [
            'product_name' => 'Burrata',
            'category'     => 'Cheese Product',
        ]);
    }

    // -----------------------------------------------------------------------
    // TC-02  Unit defaults to 'kg' when omitted
    // -----------------------------------------------------------------------

    /** @test */
    public function test_unit_defaults_to_kg_when_not_provided(): void
    {
        $payload = $this->validPayload();
        unset($payload['unit']);

        $response = $this->actingAsRole('admin')
            ->postJson('/api/inventory/items', $payload);

        $response->assertStatus(201)
                 ->assertJsonFragment(['unit' => 'kg']);

        $this->assertDatabaseHas('inventory_items', ['unit' => 'kg']);
    }

    // -----------------------------------------------------------------------
    // TC-03  Response contains the new item's ID
    // -----------------------------------------------------------------------

    /** @test */
    public function test_response_contains_newly_created_item_id(): void
    {
        $response = $this->actingAsRole('admin')
            ->postJson('/api/inventory/items', $this->validPayload());

        $response->assertStatus(201)
                 ->assertJsonStructure(['data' => ['id']]);

        $this->assertGreaterThan(0, $response->json('data.id'));
    }

    // -----------------------------------------------------------------------
    // TC-04  Item is persisted in the database
    // -----------------------------------------------------------------------

    /** @test */
    public function test_item_is_saved_to_database(): void
    {
        $this->actingAsRole('admin')
            ->postJson('/api/inventory/items', $this->validPayload([
                'product_name' => 'Provola',
                'quantity'     => 25.00,
            ]));

        $this->assertDatabaseCount('inventory_items', 1);
        $this->assertDatabaseHas('inventory_items', ['product_name' => 'Provola']);
    }

    // -----------------------------------------------------------------------
    // TC-05  Status set to 'Out of Stock' when quantity is 0
    // -----------------------------------------------------------------------

    /** @test */
    public function test_status_is_out_of_stock_when_quantity_is_zero(): void
    {
        $response = $this->actingAsRole('admin')
            ->postJson('/api/inventory/items', $this->validPayload(['quantity' => 0]));

        $response->assertStatus(201)
                 ->assertJsonFragment(['status' => 'Out of Stock']);
    }

    // -----------------------------------------------------------------------
    // TC-06  Status set to 'Low Stock' when quantity <= reorder_level
    // -----------------------------------------------------------------------

    /** @test */
    public function test_status_is_low_stock_when_quantity_is_at_or_below_reorder_level(): void
    {
        $response = $this->actingAsRole('admin')
            ->postJson('/api/inventory/items', $this->validPayload([
                'quantity'      => 10.00,
                'reorder_level' => 10.00,
            ]));

        $response->assertStatus(201)
                 ->assertJsonFragment(['status' => 'Low Stock']);
    }

    // -----------------------------------------------------------------------
    // TC-07  Status set to 'In Stock' when quantity > reorder_level
    // -----------------------------------------------------------------------

    /** @test */
    public function test_status_is_in_stock_when_quantity_exceeds_reorder_level(): void
    {
        $response = $this->actingAsRole('admin')
            ->postJson('/api/inventory/items', $this->validPayload([
                'quantity'      => 50.00,
                'reorder_level' => 20.00,
            ]));

        $response->assertStatus(201)
                 ->assertJsonFragment(['status' => 'In Stock']);
    }

    // -----------------------------------------------------------------------
    // TC-08  updated_by is set to the authenticated user
    // -----------------------------------------------------------------------

    /** @test */
    public function test_updated_by_is_set_to_authenticated_user(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)
            ->postJson('/api/inventory/items', $this->validPayload());

        $this->assertDatabaseHas('inventory_items', ['updated_by' => $user->id]);
    }

    // -----------------------------------------------------------------------
    // TC-09  Custom unit is accepted and saved
    // -----------------------------------------------------------------------

    /** @test */
    public function test_custom_unit_is_saved(): void
    {
        $response = $this->actingAsRole('admin')
            ->postJson('/api/inventory/items', $this->validPayload(['unit' => 'liters']));

        $response->assertStatus(201)
                 ->assertJsonFragment(['unit' => 'liters']);
    }

    // -----------------------------------------------------------------------
    // Authorization tests
    // -----------------------------------------------------------------------

    /** @test */
    public function test_inventory_role_can_add_item(): void
    {
        $response = $this->actingAsRole('inventory')
            ->postJson('/api/inventory/items', $this->validPayload());

        $response->assertStatus(201);
    }

    /** @test */
    public function test_manager_role_can_add_item(): void
    {
        $response = $this->actingAsRole('manager')
            ->postJson('/api/inventory/items', $this->validPayload());

        $response->assertStatus(201);
    }

    /** @test */
    public function test_production_role_cannot_add_item(): void
    {
        $response = $this->actingAsRole('production')
            ->postJson('/api/inventory/items', $this->validPayload());

        $response->assertStatus(403);
    }

    /** @test */
    public function test_unauthenticated_user_cannot_add_item(): void
    {
        $response = $this->postJson('/api/inventory/items', $this->validPayload());

        $response->assertStatus(401);
    }

    // -----------------------------------------------------------------------
    // Validation tests — required fields
    // -----------------------------------------------------------------------

    /** @test */
    public function test_product_name_is_required(): void
    {
        $response = $this->actingAsRole('admin')
            ->postJson('/api/inventory/items', $this->validPayload(['product_name' => '']));

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['product_name']);
    }

    /** @test */
    public function test_category_is_required(): void
    {
        $response = $this->actingAsRole('admin')
            ->postJson('/api/inventory/items', $this->validPayload(['category' => '']));

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['category']);
    }

    /** @test */
    public function test_quantity_is_required(): void
    {
        $payload = $this->validPayload();
        unset($payload['quantity']);

        $response = $this->actingAsRole('admin')
            ->postJson('/api/inventory/items', $payload);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['quantity']);
    }

    /** @test */
    public function test_reorder_level_is_required(): void
    {
        $payload = $this->validPayload();
        unset($payload['reorder_level']);

        $response = $this->actingAsRole('admin')
            ->postJson('/api/inventory/items', $payload);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['reorder_level']);
    }

    /** @test */
    public function test_quantity_must_be_numeric(): void
    {
        $response = $this->actingAsRole('admin')
            ->postJson('/api/inventory/items', $this->validPayload(['quantity' => 'lots']));

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['quantity']);
    }

    /** @test */
    public function test_quantity_cannot_be_negative(): void
    {
        $response = $this->actingAsRole('admin')
            ->postJson('/api/inventory/items', $this->validPayload(['quantity' => -5]));

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['quantity']);
    }

    /** @test */
    public function test_reorder_level_must_be_numeric(): void
    {
        $response = $this->actingAsRole('admin')
            ->postJson('/api/inventory/items', $this->validPayload(['reorder_level' => 'high']));

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['reorder_level']);
    }

    /** @test */
    public function test_reorder_level_cannot_be_negative(): void
    {
        $response = $this->actingAsRole('admin')
            ->postJson('/api/inventory/items', $this->validPayload(['reorder_level' => -1]));

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['reorder_level']);
    }
}
