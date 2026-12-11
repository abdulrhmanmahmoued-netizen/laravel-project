<?php

namespace Tests\Feature\Performance;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Query budgets: the number of queries must not grow with the number of rows on the page. */
class QueryBudgetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        // 12 products, each in its own category: lazy loading would run one extra query per product.
        Product::factory(12)->create();
    }

    private function countQueries(string $uri, ?User $user = null): int
    {
        $count = 0;
        DB::listen(function () use (&$count) { $count++; });
        ($user ? $this->actingAs($user) : $this)->get($uri)->assertOk();

        return $count;
    }

    public function test_shop_listing_does_not_run_one_query_per_product(): void
    {
        $this->assertLessThanOrEqual(3, $this->countQueries('/shops'));
    }

    public function test_search_does_not_run_one_query_per_product(): void
    {
        $this->assertLessThanOrEqual(3, $this->countQueries('/Search?search=a'));
        $this->assertLessThanOrEqual(3, $this->countQueries('/Search'));
    }

    public function test_category_page_does_not_run_one_query_per_product(): void
    {
        $category = Category::factory()->create();
        Product::factory(5)->create(['category_id' => $category->id]);

        $this->assertLessThanOrEqual(3, $this->countQueries("/Categories/{$category->id}/products"));
    }

    public function test_admin_product_list_does_not_run_one_query_per_product(): void
    {
        $this->assertLessThanOrEqual(4, $this->countQueries('/products', User::factory()->admin()->create()));
    }

    public function test_category_list_is_cached(): void
    {
        Category::factory(3)->create();
        $this->get('/Categories')->assertOk();

        $this->assertSame(0, $this->countQueries('/Categories'));
    }

    public function test_category_cache_is_invalidated_when_categories_change(): void
    {
        $admin = User::factory()->admin()->create();
        $this->get('/Categories')->assertOk();

        $this->actingAs($admin)->post('/dashboard/categories', ['category_name' => 'Brand New Cat'])->assertRedirect();

        $this->get('/Categories')->assertSee('Brand New Cat');
    }
}
