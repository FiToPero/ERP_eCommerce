<?php

namespace App\Http\Controllers;
use Illuminate\Validation\Rule;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $datos = $request->validate([
        'sitio' => ['required', Rule::in(['productWebEcommerce', 'productWebVenta'])],
    ]);

        $products = Product::with([
            'category',
            'images',
            'videos',
            'productDetail',
            $datos['sitio'],
        ])
        ->whereHas($datos['sitio'], fn ($query) => $query->where('is_active', true))
        ->get();

        return response()->json($products);
    }

    public function addCart(Request $request)
    {
        return $request->all();
    }

}
