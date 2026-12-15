<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\CategoryWebEcommerceService;

class categoryWebEcommerceController extends Controller
{
    public function index(CategoryWebEcommerceService $categoryService)
    {
        return response()->json($categoryService->getCategoryTree());
    }
}
