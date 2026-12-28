<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StyleCollectiveCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_preview_and_repeat_import_preserve_stock_and_galleries(): void
    {
        config(['shop.currency' => 'INR']);
        $this->artisan('catalog:style-collective')->assertSuccessful();
        $this->assertDatabaseCount('categories', 0);
        $vendor = User::factory()->create(['email' => 'vendor@stylecollective.test', 'role' => 'vendor', 'is_active' => true]);
        $vendor->vendorProfile()->create(['business_name' => 'The Style Collective', 'status' => 'approved']);
        $this->artisan('catalog:style-collective --apply')->assertSuccessful();
        $this->assertDatabaseHas('products', ['sku' => 'STYLE-1', 'stock' => 100, 'price' => 4890]);
        Product::where('sku', 'STYLE-1')->update(['stock' => 3]);
        $this->artisan('catalog:style-collective --apply')->assertSuccessful();
        $this->assertDatabaseHas('products', ['sku' => 'STYLE-1', 'stock' => 3]);
        $this->assertDatabaseCount('products', 8);
        $this->assertDatabaseHas('products', ['sku' => 'STYLE-9', 'name' => 'Sculpted acetate sunglasses', 'price' => 2490, 'stock' => 100]);
        $this->assertDatabaseCount('product_images', 8);
        $this->getJson('/api/v1/categories')->assertOk()->assertJsonCount(5, 'data');
        $this->assertDatabaseCount('categories', 13);
        $this->getJson('/api/v1/products?category=blazers')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/products?category=men')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/products?category=women')->assertOk()->assertJsonCount(4, 'data');
        $this->getJson('/api/v1/products?category=footwear')->assertOk()->assertJsonCount(0, 'data');
    }
}
