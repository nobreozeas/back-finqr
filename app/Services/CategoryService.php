<?php

namespace App\Services;

use App\Models\Category;

class CategoryService
{
    public function getAll(array $filters = [])
    {
        $query = Category::query();

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        return $query->orderBy('name')->get();
    }

    public function create(array $data)
    {
        return Category::create($data);
    }

    public function update(Category $category, array $data)
    {
        $category->update($data);
        return $category->fresh();
    }
}