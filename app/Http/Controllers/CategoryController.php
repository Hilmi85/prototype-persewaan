<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\AdminTable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $search = AdminTable::search($request);

        $categories = Category::withCount('items')
            ->when(
                $search,
                function ($query, string $search): void {
                    $query->where(
                        function ($query) use ($search): void {
                            $query
                                ->where('cat_name', 'like', "%{$search}%")
                                ->orWhere(
                                    'description',
                                    'like',
                                    "%{$search}%"
                                );
                        }
                    );
                }
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(
                AdminTable::perPage($request)
            )
            ->withQueryString();

        return view('admin.category.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.category.create');
    }

    public function store(Request $request)
    {
        $this->normalizeInput($request);

        $validated = $request->validate([
            'cat_name' => 'required|string|max:255|unique:categories,cat_name',
            'description' => 'nullable|string|max:255',
        ]);

        Category::create($validated);

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category)
    {
        return view('admin.category.edit', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $this->normalizeInput($request);

        $validated = $request->validate([
            'cat_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'cat_name')->ignore($category->id),
            ],
            'description' => 'nullable|string|max:255',
        ]);

        $category->update($validated);

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category)
    {
        if ($category->items()->withTrashed()->exists()) {
            return redirect()
                ->route('categories.index')
                ->with(
                    'error',
                    'Kategori tidak dapat dihapus karena masih terhubung '
                    .'dengan item aktif atau riwayat item.'
                );
        }

        $category->delete();

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil dihapus.');
    }

    private function normalizeInput(Request $request): void
    {
        $request->merge([
            'cat_name' => $this->cleanText($request->input('cat_name')),
            'description' => $this->cleanText($request->input('description')),
        ]);
    }

    private function cleanText(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = preg_replace('/\s+/u', ' ', trim((string) $value));

        return $value === '' ? null : $value;
    }
}
