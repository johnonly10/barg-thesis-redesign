<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\Admin\CategoryService;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(private CategoryService $categories) {}

    public function index(Request $request)
    {
        $categories = $this->categories->paginate($request->input('search'));

        if ($request->ajax()) {
            return response()->json([
                'categories' => view('admin.categories.partials.table', compact('categories'))->render(),
                'pagination' => view('admin.categories.partials.pagination', compact('categories'))->render(),
            ]);
        }

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.create', ['parentCategories' => $this->categories->parents()]);
    }

    public function store(StoreCategoryRequest $request)
    {
        $this->categories->save(new Category(), $request->validated(), $request->file('image'));

        return redirect()->route('admin.categories')->with('status', 'Category has been added successfully!');
    }

    public function edit($id)
    {
        return view('admin.categories.edit', [
            'category' => Category::find($id),
            'parentCategories' => $this->categories->parents((int) $id),
        ]);
    }

    public function update(UpdateCategoryRequest $request)
    {
        $this->categories->save(Category::findOrFail($request->id), $request->validated(), $request->file('image'));

        return redirect()->route('admin.categories')->with('status', 'Category has been updated successfully!');
    }

    public function archive($id)
    {
        $this->categories->archive(Category::findOrFail($id));

        return redirect()->route('admin.categories')->with('status', 'Category has been archived successfully!');
    }

    public function archived()
    {
        return view('admin.categories.archive', [
            'archivedCategories' => $this->categories->paginateArchived(),
            'orphanedChildren' => $this->categories->archivedChildrenOfActiveParents(),
        ]);
    }

    public function restore($id)
    {
        $this->categories->restore(Category::onlyTrashed()->findOrFail($id));

        return redirect()->route('admin.archived-categories')->with('status', 'Category restored successfully!');
    }
}
