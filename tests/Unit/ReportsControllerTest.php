<?php
namespace Tests\Unit;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\InventoryItem;

class ReportsControllerTest extends TestCase
{
    use RefreshDatabase;
    protected $admin;
    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
    }
    #[\PHPUnit\Framework\Attributes\Test]
    public function it_filters_report_by_inventory_type()
    {
        InventoryItem::factory()->create([
            'category'    => 'Raw Materials',
            'is_archived' => false,
        ]);
        $response = $this->actingAs($this->admin)
            ->get('/reports?report_type=inventory');
        $response->assertStatus(200);
        $response->assertViewHas('reportData');
        $response->assertViewHas('type', 'inventory');
    }
}