<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\CategoryWebEcommerceService;

class CategoryWebEcommerceController extends Controller
{
    public function index(CategoryWebEcommerceService $categoryService)
    {
        return response()->json($categoryService->getCategoryTree());
    }
}
