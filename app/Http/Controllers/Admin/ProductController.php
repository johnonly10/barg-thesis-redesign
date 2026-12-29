<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkProductRequest;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use App\Services\Admin\ProductInsightService;
use App\Services\Admin\ProductService;
use App\Services\Admin\Reports\ReportPrinter;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    private const FILTERS = ['search', 'category', 'stock_status', 'sort_by', 'price_min', 'price_max', 'featured'];

    public function __construct(private ProductService $products) {}

    public function index(Request $request)
    {
        $archived = $request->query('archived', 0);
        $products = $this->products->paginate(
            $request->only(self::FILTERS),
            $archived
        );

        if ($request->ajax()) {
            return response()->json([
                'products' => view('admin.products.partials.table', compact('products'))->render(),
                'pagination' => view('admin.products.partials.pagination', compact('products'))->render(),
                'count' => $products->total(),
            ]);
        }

        return view('admin.products.index', [
            'products' => $products,
            'archived' => $archived,
            'categories' => Category::whereNull('parent_id')->with('children')->orderBy('name')->get(),
            'productAttrValues' => ProductAttributeValue::onlyTrashed()->orderBy('id', 'DESC')->get(),
        ]);
    }

    public function show(Product $product, ProductInsightService $insights)
    {
        $product->load(['category.parent', 'attributeValues.productAttribute']);

        return view('admin.products.show', ['product' => $product] + $insights->data($product));
    }

    /** CSV file of the selected products, or of everything that matches the filters. */
    public function export(Request $request, ReportPrinter $printer)
    {
        return $printer->csv(
            $this->products->exportDocument($request->only(self::FILTERS), (array) $request->input('ids', [])),
            'products-' . now('Asia/Manila')->format('Y-m-d') . '.csv'
        );
    }

    public function bulk(BulkProductRequest $request)
    {
        $count = $this->products->bulk($request->validated('ids'), $request->validated('action'));
        $done = ['archive' => 'archived', 'feature' => 'marked as featured', 'unfeature' => 'no longer featured'][$request->validated('action')];

        return back()->with('success', $count . ' ' . ($count === 1 ? 'product is ' : 'products are ') . $done . '.');
    }

    public function create()
    {
        return view('admin.products.create', $this->formOptions());
    }

    public function store(StoreProductRequest $request)
    {
        $this->products->create($request);

        return redirect()->route('admin.products')->with('status', 'Product has been added successfully!');
    }

    public function edit($id)
    {
        $product = $this->products->find($id);

        return view('admin.products.edit', $this->formOptions() + [
            'product' => $product,
            'hasVariant' => $product->attributeValues->isNotEmpty(),
            'variantDetails' => $product->attributeValues->first(),
        ]);
    }

    public function update(UpdateProductRequest $request)
    {
        $this->products->update($request->product(), $request);

        $route = $request->input('redirect_to') === 'dashboard' ? 'admin.index' : 'admin.products';

        return redirect()->route($route)->with('status', 'Product has been updated successfully!');
    }

    public function archive($id)
    {
        $this->products->archive(Product::findOrFail($id));

        return redirect()->route('admin.products')->with('status', 'Product archived successfully!');
    }

    public function archived()
    {
        return view('admin.products.archive', ['archivedProducts' => $this->products->paginateArchived()]);
    }

    public function restore(Request $request)
    {
        $this->products->restore($request->input('ids'));

        return response()->json(['status' => 'Products restored successfully!']);
    }

    public function search(Request $request)
    {
        return response()->json($this->products->search($request->input('query')));
    }

    private function formOptions(): array
    {
        return [
            'categories' => Category::with('children')->whereNull('parent_id')->get(),
            'productAttributes' => ProductAttribute::select('id', 'name')->orderBy('name')->get(),
        ];
    }
}
