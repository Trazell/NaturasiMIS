<?php
namespace Tests\Unit;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\InventoryItem;
class InventoryControllerTest extends TestCase
{
    use RefreshDatabase;
    protected $admin;
    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
    }
    #[\PHPUnit\Framework\Attributes\Test]
    public function it_can_add_a_new_inventory_item()
    {
        $response = $this->actingAs($this->admin)->post('/inventory', [
            'product_name'  => 'Fresh Milk',
            'category'      => 'Raw Materials',
            'unit'          => 'L',
            'reorder_level' => 50,
            'cost_per_unit' => 100.00,
        ]);
        $response->assertStatus(302);
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('inventory_items', [
            'product_name'  => 'Fresh Milk',
            'category'      => 'Raw Materials',
            'unit'          => 'L',
            'reorder_level' => 50,
            'quantity'      => 0,
        ]);
    }
}