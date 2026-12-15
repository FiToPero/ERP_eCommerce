<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\CategoryWebVentaService;

class categoryWebVentaController extends Controller
{
        public function index(CategoryWebVentaService $categoryService)
    {
        return response()->json($categoryService->getCategoryTree());
    }
}
