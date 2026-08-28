<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Concerns\RecordsAudit;
use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    use RecordsAudit;

    public function index(): JsonResponse
    {
        $categories = Category::withCount('apps')->orderBy('name')->get();

        return response()->json([
            'categories' => $categories->map(fn (Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'description' => $c->description,
                'apps_count' => $c->apps_count,
            ])->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('categories', 'name')],
            'description' => ['nullable', 'string'],
        ]);

        $category = Category::create($data);

        $this->audit('category.created', $category);

        return response()->json([
            'message' => 'Kategori berhasil ditambahkan.',
            'category' => $category,
        ], 201);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('categories', 'name')->ignore($category->id)],
            'description' => ['nullable', 'string'],
        ]);

        $category->update($data);

        $this->audit('category.updated', $category);

        return response()->json(['message' => 'Kategori berhasil diperbarui.']);
    }

    public function destroy(Category $category): JsonResponse
    {
        if ($category->apps()->exists()) {
            return response()->json([
                'message' => 'Kategori masih memiliki aplikasi dan tidak dapat dihapus.',
            ], 422);
        }

        $category->delete();

        $this->audit('category.deleted', $category);

        return response()->json(['message' => 'Kategori dihapus.']);
    }
}
