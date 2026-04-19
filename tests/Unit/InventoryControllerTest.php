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
    public function it_can_search_inventory_by_product_name()
    {
        InventoryItem::factory()->create([
            'product_name' => 'Fresh Milk',
            'category'     => 'Raw Materials',
            'unit'         => 'L',
            'is_archived'  => false,
        ]);

        $response = $this->actingAs($this->admin)
            ->get('/inventory?search=milk');

        $response->assertStatus(200);
        $response->assertSee('Fresh Milk');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_can_search_inventory_by_category()
    {
        InventoryItem::factory()->create([
            'product_name' => 'Fresh Milk',
            'category'     => 'Raw Materials',
            'unit'         => 'L',
            'is_archived'  => false,
        ]);

        $response = $this->actingAs($this->admin)
            ->get('/inventory?search=Raw Materials');

        $response->assertStatus(200);
        $response->assertSee('Fresh Milk');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_can_search_inventory_by_unit()
    {
        InventoryItem::factory()->create([
            'product_name' => 'Sugar',
            'category'     => 'Raw Materials',
            'unit'         => 'kg',
            'is_archived'  => false,
        ]);

        $response = $this->actingAs($this->admin)
            ->get('/inventory?search=kg');

        $response->assertStatus(200);
        $response->assertSee('Sugar');
    }

}