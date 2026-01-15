<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create two tenants
        $tenant1 = Tenant::create(['name' => 'Store ABC']);
        $tenant2 = Tenant::create(['name' => 'Store XYZ']);

        // Create users for tenant 1
        User::create([
            'tenant_id' => $tenant1->id,
            'name' => 'John Owner',
            'email' => 'owner@abc.com',
            'password' => Hash::make('password'),
            'role' => 'owner',
        ]);

        User::create([
            'tenant_id' => $tenant1->id,
            'name' => 'Jane Staff',
            'email' => 'staff@abc.com',
            'password' => Hash::make('password'),
            'role' => 'staff',
        ]);

        // Create users for tenant 2
        User::create([
            'tenant_id' => $tenant2->id,
            'name' => 'Bob Owner',
            'email' => 'owner@xyz.com',
            'password' => Hash::make('password'),
            'role' => 'owner',
        ]);

        // Set tenant context for tenant 1
        app()->instance(Tenant::class, $tenant1);

        // Create products for tenant 1
        Product::create([
            'name' => 'Laptop',
            'sku' => 'LAP-001',
            'price' => 999.99,
            'stock_qty' => 50,
            'low_stock_threshold' => 10,
        ]);

        Product::create([
            'name' => 'Mouse',
            'sku' => 'MOU-001',
            'price' => 29.99,
            'stock_qty' => 5,
            'low_stock_threshold' => 10,
        ]);

        Product::create([
            'name' => 'Keyboard',
            'sku' => 'KEY-001',
            'price' => 79.99,
            'stock_qty' => 100,
            'low_stock_threshold' => 20,
        ]);

        // Create customers for tenant 1
        Customer::create([
            'name' => 'Alice Johnson',
            'phone' => '555-0101',
            'email' => 'alice@example.com',
        ]);

        Customer::create([
            'name' => 'Charlie Brown',
            'phone' => '555-0102',
            'email' => 'charlie@example.com',
        ]);

        // Set tenant context for tenant 2
        app()->instance(Tenant::class, $tenant2);

        // Create products for tenant 2
        Product::create([
            'name' => 'Phone',
            'sku' => 'PHO-001',
            'price' => 699.99,
            'stock_qty' => 30,
            'low_stock_threshold' => 5,
        ]);

        Product::create([
            'name' => 'Tablet',
            'sku' => 'TAB-001',
            'price' => 499.99,
            'stock_qty' => 20,
            'low_stock_threshold' => 8,
        ]);
    }
}
