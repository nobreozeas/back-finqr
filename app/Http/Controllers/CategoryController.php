<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\CategoryService;
use App\Http\Resources\CategoryResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    protected CategoryService $categoryService;

    public function __construct(CategoryService $categoryService)
    {
        $this->categoryService = $categoryService;
    }

    public function index(Request $request)
    {
        $filters = $request->only(['type']);
        $categories = $this->categoryService->getAll($filters);

        return CategoryResource::collection($categories);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:255',
            'color' => 'nullable|string|max:7',
            'type' => 'required|in:expense,income',
        ]);

        $category = $this->categoryService->create($validated);

        return response()->json([
            'data' => new CategoryResource($category),
            'message' => 'Categoria criada com sucesso',
        ], 201);
    }

    public function show(Category $category): JsonResponse
    {
        return response()->json([
            'data' => new CategoryResource($category),
        ]);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'icon' => 'nullable|string|max:255',
            'color' => 'nullable|string|max:7',
            'type' => 'sometimes|in:expense,income',
        ]);

        $category = $this->categoryService->update($category, $validated);

        return response()->json([
            'data' => new CategoryResource($category),
            'message' => 'Categoria atualizada com sucesso',
        ]);
    }
}