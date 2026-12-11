<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Services\ImageStorage;

class CategoryController extends Controller
{
    private const IMAGE_FOLDER = 'category_images';

    public function __construct(private ImageStorage $images)
    {
    }

    public function index()
    {
        $categories = Category::all();

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.create');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.edit', compact('category'));
    }

    public function store(CategoryRequest $request)
    {
        Category::create([
            'category_name' => $request->category_name,
            'category_image' => $this->images->store($request->file('category_image'), self::IMAGE_FOLDER),
        ]);

        return redirect()->route('admin.categories.index');
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $image = $category->category_image;

        if ($request->hasFile('category_image')) {
            $this->images->delete($category->category_image, self::IMAGE_FOLDER);
            $image = $this->images->store($request->file('category_image'), self::IMAGE_FOLDER);
        }

        $category->update([
            'category_name' => $request->category_name,
            'category_image' => $image,
        ]);

        return redirect()->route('admin.categories.index');
    }

    public function destroy(Category $category)
    {
        $this->images->delete($category->category_image, self::IMAGE_FOLDER);
        $category->delete();

        return redirect()->route('admin.categories.index');
    }
}
