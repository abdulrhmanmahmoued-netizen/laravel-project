<?php

namespace Tests\Feature\Security;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Proof tests: only administrators may manage products (OWASP A01 Broken Access Control). */
class ProductAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(Category $category): array
    {
        return [
            'product_name' => 'Gaming Mouse',
            'description' => 'A very precise optical gaming mouse.',
            'product_price' => 49.90,
            'category_id' => $category->id,
        ];
    }

    public function test_guest_cannot_create_a_product(): void
    {
        $category = Category::factory()->create();

        $this->post('/products', $this->validPayload($category))->assertRedirect('/login');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_guest_cannot_update_a_product(): void
    {
        $product = Product::factory()->create(['price' => 100]);

        $this->put("/products/{$product->id}", [
            'product_name' => 'Hacked name', 'description' => 'Hacked description text here',
            'product_price' => 1, 'category_id' => $product->category_id,
        ])->assertRedirect('/login');

        $this->assertEquals(100, $product->fresh()->price);
    }

    public function test_guest_cannot_delete_a_product(): void
    {
        $product = Product::factory()->create();

        $this->delete("/products/{$product->id}")->assertRedirect('/login');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_guest_is_redirected_away_from_the_admin_product_list(): void
    {
        Product::factory()->create();

        $this->get('/products')->assertRedirect('/login');
        $this->get('/products/create')->assertRedirect('/login');
    }

    public function test_regular_user_gets_403_when_deleting_a_product(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->create())->delete("/products/{$product->id}")->assertForbidden();

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_regular_user_gets_403_on_admin_dashboard(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_from_admin_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_admin_can_create_update_and_delete_a_product(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();

        $this->actingAs($admin)->post('/products', $this->validPayload($category))->assertRedirect('/products');
        $product = Product::firstOrFail();

        $this->actingAs($admin)->put("/products/{$product->id}", [
            'product_name' => 'Updated mouse', 'description' => 'Updated description for the mouse.',
            'product_price' => 20, 'category_id' => $category->id,
        ])->assertRedirect('/products');
        $this->assertEquals('Updated mouse', $product->fresh()->product_name);

        $this->actingAs($admin)->delete("/products/{$product->id}")->assertRedirect('/products');
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }
}
