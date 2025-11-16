<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Shop\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * Listing categories
    */
    public function index() {
        $categories = Category::with(['children' => function($builder){
            $builder->select('id', 'parent_id', 'name', 'slug');
        }])->where('is_visible', true)->whereNull('parent_id')->get(['id', 'parent_id', 'name', 'slug']);

        return response()->json([
            'success' => true,
            'data' => CategoryResource::collection($categories)
        ]);
    }
}
