<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\ImageStorage;

class ProductController extends Controller
{
    private const IMAGE_FOLDER = 'product_images';

    public function __construct(private ImageStorage $images)
    {
    }

    public function index()
    {
        $products = Product::with('category')->paginate(3);

        return view('admin.products.index', compact('products'));
    }

    public function create()
    {
        $categories = Category::all();

        return view('admin.products.create', compact('categories'));
    }

    public function store(ProductRequest $request)
    {
        Product::create([
            'product_name' => $request->product_name,
            'description' => $request->description,
            'price' => $request->product_price,
            'product_image' => $this->images->store($request->file('product_image'), self::IMAGE_FOLDER),
            'category_id' => $request->category_id,
        ]);

        return redirect()->route('products.index');
    }

    public function show(Product $product)
    {
        return redirect()->route('shops.show', $product);
    }

    public function edit(Product $product)
    {
        $categories = Category::all();

        return view('admin.products.edit', compact('categories', 'product'));
    }

    public function update(ProductRequest $request, Product $product)
    {
        $image = $product->product_image;

        if ($request->hasFile('product_image')) {
            $this->images->delete($product->product_image, self::IMAGE_FOLDER);
            $image = $this->images->store($request->file('product_image'), self::IMAGE_FOLDER);
        }

        $product->update([
            'product_name' => $request->product_name,
            'description' => $request->description,
            'price' => $request->product_price,
            'product_image' => $image,
            'category_id' => $request->category_id,
        ]);

        return redirect()->route('products.index');
    }

    public function destroy(Product $product)
    {
        $this->images->delete($product->product_image, self::IMAGE_FOLDER);
        $product->delete();

        return redirect()->route('products.index');
    }
}
