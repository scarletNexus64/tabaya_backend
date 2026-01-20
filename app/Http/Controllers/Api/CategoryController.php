<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * Display a listing of active categories.
     */
    public function index()
    {
        $categories = Category::where('is_active', true)
            ->withCount('campaigns')
            ->orderBy('name')
            ->get();

        return response()->json($categories);
    }

    /**
     * Display the specified category with its campaigns.
     */
    public function show($slug)
    {
        $category = Category::where('slug', $slug)
            ->where('is_active', true)
            ->withCount('campaigns')
            ->firstOrFail();

        $campaigns = $category->campaigns()
            ->where('status', 'active')
            ->with(['user', 'category'])
            ->latest()
            ->paginate(12);

        return response()->json([
            'category' => $category,
            'campaigns' => $campaigns,
        ]);
    }
}
