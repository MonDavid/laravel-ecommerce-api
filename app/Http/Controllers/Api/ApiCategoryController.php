<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class ApiCategoryController extends Controller
{
    public function index(Request $request)
    {
        $onlyActive = filter_var($request->input('active', true), FILTER_VALIDATE_BOOLEAN);

        $query = Category::query()
            ->select(['id','name','slug','parent_id','is_active'])
            ->orderBy('name');

        if ($onlyActive) {
            $query->where('is_active', true);
        }

        $categories = $query->get();

        // Build tree in memory
        $byParent = $categories->groupBy('parent_id');

        $build = function ($parentId) use (&$build, $byParent) {
            return ($byParent[$parentId] ?? collect())->map(function ($cat) use (&$build) {
                return [
                    'id' => $cat->id,
                    'name' => $cat->name,
                    'slug' => $cat->slug,
                    'parent_id' => $cat->parent_id,
                    'children' => $build($cat->id),
                ];
            })->values();
        };

        return response()->json([
            'data' => $build(null),
        ]);
    }
}