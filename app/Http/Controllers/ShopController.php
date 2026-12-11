<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;

/** Public, read-only storefront (the create/update/delete stubs of the resource were empty and are no longer routed). */
class ShopController extends Controller
{
    public function index()
    {
        $products = Product::with('category')->paginate(3);

        return view('user.shops.index', compact('products'));
    }

    public function show(Product $shop)
    {
        $product = $shop->load('category');

        return view('user.shops.show', compact('product'));
    }

    public function viewCategories()
    {
        $categories = Category::allCached();

        return view('user.categories.index', compact('categories'));
    }

    public function viewProductsByCategory(Category $category)
    {
        $products = $category->products()->paginate(5);
        // The category is already loaded: reuse it instead of one query per product.
        $products->getCollection()->each->setRelation('category', $category);

        return view('user.shops.index', compact('products'));
    }
}
