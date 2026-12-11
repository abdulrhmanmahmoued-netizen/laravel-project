<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchAndPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_finds_matching_products_only(): void
    {
        Product::factory()->create(['product_name' => 'Blue Mug']);
        Product::factory()->create(['product_name' => 'Red Chair']);

        $this->get('/Search?search=Mug')->assertOk()->assertSee('Blue Mug')->assertDontSee('Red Chair');
    }

    public function test_search_pagination_links_keep_the_search_term(): void
    {
        Product::factory(7)->sequence(fn ($s) => ['product_name' => "Mug number {$s->index}"])->create();

        $this->get('/Search?search=Mug')->assertOk()->assertSee('search=Mug', false);
    }

    public function test_search_treats_sql_wildcards_literally(): void
    {
        Product::factory()->create(['product_name' => 'Blue Mug']);
        Product::factory()->create(['product_name' => '100% Cotton']);

        $this->get('/Search?search=' . urlencode('%'))->assertOk()
            ->assertSee('100% Cotton')->assertDontSee('Blue Mug');
    }

    public function test_search_is_not_sql_injectable(): void
    {
        Product::factory()->create(['product_name' => 'Blue Mug']);

        $this->get('/Search?search=' . urlencode("zzz' OR 1=1 --"))->assertOk()->assertDontSee('Blue Mug');
    }

    public function test_product_names_are_html_escaped(): void
    {
        $product = Product::factory()->create(['product_name' => '<script>alert(1)</script>']);

        $this->get("/shops/{$product->id}")->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }
}
