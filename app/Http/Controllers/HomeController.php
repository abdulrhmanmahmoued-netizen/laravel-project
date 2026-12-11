<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index(){
        return view('user.home');
    }

    public function searchWithProductsName(Request $request) {
        $search = trim((string) $request->input('search', ''));

        $query = Product::with('category');

        if ($search !== '') {
            // Escape LIKE wildcards so "%" and "_" are searched literally ("!" is a portable ESCAPE char).
            $like = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
            $query->whereRaw("product_name LIKE ? ESCAPE '!'", ["%{$like}%"]);
        }

        $products = $query->paginate($search !== '' ? 5 : 3)->withQueryString();

        if (Auth::check() && Auth::user()->role === 'admin') {
            return view('admin.products.index', compact('products'));
        }

        return view('user.shops.index', compact('products'));
    }
}
