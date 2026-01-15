<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $user;
    private string $token;
    private Product $product;
    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Test Store']);
        $this->user = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
            'role' => 'owner',
        ]);

        $this->token = $this->user->createToken('test')->plainTextToken;

        app()->instance(Tenant::class, $this->tenant);

        $this->product = Product::create([
            'name' => 'Test Product',
            'sku' => 'TEST-001',
            'price' => 100.00,
            'stock_qty' => 50,
            'low_stock_threshold' => 10,
        ]);

        $this->customer = Customer::create([
            'name' => 'Test Customer',
            'phone' => '555-0001',
            'email' => 'customer@test.com',
        ]);
    }

    public function test_create_order_with_stock_deduction(): void
    {
        $initialStock = $this->product->stock_qty;

        $response = $this->postJson('/api/orders', [
            'customer_id' => $this->customer->id,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'qty' => 5,
                ],
            ],
        ], [
            'X-Tenant-ID' => $this->tenant->id,
            'Authorization' => "Bearer $this->token",
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'id',
                'customer_id',
                'status',
                'total_amount',
                'items',
            ]);

        $this->product->refresh();
        $this->assertEquals($initialStock - 5, $this->product->stock_qty);
    }

    public function test_cannot_create_order_with_insufficient_stock(): void
    {
        $response = $this->postJson('/api/orders', [
            'customer_id' => $this->customer->id,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'qty' => 100,
                ],
            ],
        ], [
            'X-Tenant-ID' => $this->tenant->id,
            'Authorization' => "Bearer $this->token",
        ]);

        $response->assertStatus(422);
    }

    public function test_cancel_order_restores_stock(): void
    {
        // Create order
        $response = $this->postJson('/api/orders', [
            'customer_id' => $this->customer->id,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'qty' => 5,
                ],
            ],
        ], [
            'X-Tenant-ID' => $this->tenant->id,
            'Authorization' => "Bearer $this->token",
        ]);

        $orderId = $response->json('id');
        $this->product->refresh();
        $stockAfterOrder = $this->product->stock_qty;

        // Cancel order
        $response = $this->postJson("/api/orders/$orderId/cancel", [], [
            'X-Tenant-ID' => $this->tenant->id,
            'Authorization' => "Bearer $this->token",
        ]);

        $response->assertStatus(200);

        $this->product->refresh();
        $this->assertEquals($stockAfterOrder + 5, $this->product->stock_qty);
    }

    public function test_tenant_isolation_for_orders(): void
    {
        $tenant2 = Tenant::create(['name' => 'Another Store']);
        $user2 = User::create([
            'tenant_id' => $tenant2->id,
            'name' => 'Another User',
            'email' => 'another@example.com',
            'password' => Hash::make('password'),
            'role' => 'owner',
        ]);

        $token2 = $user2->createToken('test')->plainTextToken;

        // Create order in tenant 1
        $response = $this->postJson('/api/orders', [
            'customer_id' => $this->customer->id,
            'items' => [
                ['product_id' => $this->product->id, 'qty' => 1],
            ],
        ], [
            'X-Tenant-ID' => $this->tenant->id,
            'Authorization' => "Bearer $this->token",
        ]);

        $orderId = $response->json('id');

        // Try to access from tenant 2 - should return 403 because user's tenant doesn't match
        $response = $this->getJson("/api/orders/$orderId", [
            'X-Tenant-ID' => $tenant2->id,
            'Authorization' => "Bearer $token2",
        ]);

        $response->assertStatus(403);
    }
}
