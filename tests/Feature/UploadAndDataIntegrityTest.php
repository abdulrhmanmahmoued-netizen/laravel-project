<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadAndDataIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function payload(Category $category, array $extra = []): array
    {
        return array_merge([
            'product_name' => 'Gaming Mouse',
            'description' => 'A very precise optical gaming mouse.',
            'product_price' => 49.90,
            'category_id' => $category->id,
        ], $extra);
    }

    public function test_admin_can_upload_png_jpeg_and_webp_images(): void
    {
        Storage::fake();
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();

        foreach (['a.png', 'b.jpg', 'c.jpeg', 'd.webp'] as $name) {
            $this->actingAs($admin)
                ->post('/products', $this->payload($category, ['product_image' => UploadedFile::fake()->image($name)]))
                ->assertSessionHasNoErrors();
        }

        $this->assertDatabaseCount('products', 4);
    }

    public function test_non_image_files_are_rejected(): void
    {
        Storage::fake();
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();

        $this->actingAs($admin)
            ->post('/products', $this->payload($category, ['product_image' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php')]))
            ->assertSessionHasErrors('product_image');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_oversized_images_are_rejected(): void
    {
        Storage::fake();
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();

        $this->actingAs($admin)
            ->post('/products', $this->payload($category, ['product_image' => UploadedFile::fake()->image('big.jpg')->size(9000)]))
            ->assertSessionHasErrors('product_image');
    }

    public function test_uploaded_files_get_unique_names(): void
    {
        Storage::fake();
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();

        foreach (range(1, 2) as $i) {
            $this->actingAs($admin)->post('/products', $this->payload($category, [
                'product_image' => UploadedFile::fake()->image("photo$i.jpg"),
            ]));
        }

        $this->assertCount(2, Product::pluck('product_image')->unique());
        $this->assertCount(2, Storage::allFiles('public/product_images'));
    }

    public function test_updating_a_product_image_does_not_delete_the_shared_default_image(): void
    {
        Storage::fake();
        Storage::put('public/product_images/Default_image.jpg', 'default');
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['product_image' => 'Default_image.jpg']);

        $this->actingAs($admin)->put("/products/{$product->id}", [
            'product_name' => 'Updated mouse', 'description' => 'Updated description for the mouse.',
            'product_price' => 20, 'category_id' => $product->category_id,
            'product_image' => UploadedFile::fake()->image('new.jpg'),
        ]);

        Storage::assertExists('public/product_images/Default_image.jpg');
    }

    public function test_deleting_a_product_removes_its_image_file(): void
    {
        Storage::fake();
        Storage::put('public/product_images/mine.png', 'img');
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['product_image' => 'mine.png']);

        $this->actingAs($admin)->delete("/products/{$product->id}")->assertRedirect('/products');

        Storage::assertMissing('public/product_images/mine.png');
    }

    public function test_deleting_a_product_keeps_the_shared_default_image(): void
    {
        Storage::fake();
        Storage::put('public/product_images/Default_image.jpg', 'default');
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['product_image' => 'Default_image.jpg']);

        $this->actingAs($admin)->delete("/products/{$product->id}");

        Storage::assertExists('public/product_images/Default_image.jpg');
    }

    public function test_product_with_unknown_category_is_a_validation_error_not_a_500(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/products', [
            'product_name' => 'Gaming Mouse', 'description' => 'A very precise optical gaming mouse.',
            'product_price' => 10, 'category_id' => 9999,
        ])->assertSessionHasErrors('category_id');
    }

    public function test_product_price_must_be_positive_and_fit_the_column(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();

        foreach ([-5, 1000000] as $price) {
            $this->actingAs($admin)->post('/products', $this->payload($category, ['product_price' => $price]))
                ->assertSessionHasErrors('product_price');
        }
    }

    public function test_editing_or_deleting_a_missing_product_returns_404(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/products/9999/edit')->assertNotFound();
        $this->actingAs($admin)->delete('/products/9999')->assertNotFound();
    }

    public function test_missing_shop_product_or_category_returns_404(): void
    {
        $this->get('/shops/9999')->assertNotFound();
        $this->get('/Categories/9999/products')->assertNotFound();
    }
}
