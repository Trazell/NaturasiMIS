<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_can_add_a_new_inventory_item()
    {
        // 👉 create user manually
        $userId = DB::table('users')->insertGetId([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->actingAs(User::find($userId));

        $response = $this->post('/inventory', [
            'product_name'   => 'Fresh Milk',
            'category'       => 'Raw Materials',
            'unit'           => 'L',
            'reorder_level'  => 10,
            'cost_per_unit'  => 120,
        ]);

        $response->assertStatus(302);

        $this->assertDatabaseHas('inventory_items', [
            'product_name'  => 'Fresh Milk',
            'category'      => 'Raw Materials',
            'quantity'      => 0,
            'unit'          => 'L',
            'reorder_level' => 10,
        ]);
    }
}