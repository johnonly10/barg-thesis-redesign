<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ActionNotAllowedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangeStockRequest;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\Admin\StockManagementService;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function __construct(private StockManagementService $stock) {}

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'type', 'product', 'from', 'to']);
        $movements = $this->stock->paginate($filters);

        if ($request->ajax()) {
            return response()->json([
                'movements' => view('admin.stock.partials.table', compact('movements'))->render(),
                'pagination' => $movements->links('pagination::bootstrap-5')->toHtml(),
                'count' => $movements->total(),
            ]);
        }

        return view('admin.stock.index', [
            'movements' => $movements,
            'types' => StockMovement::TYPES,
            'products' => Product::where('archived', 0)->with('attributeValues')->orderBy('name')->get(),
        ]);
    }

    public function store(ChangeStockRequest $request, Product $product)
    {
        try {
            $quantity = $this->stock->change(
                $product,
                $request->integer('variant_id') ?: null,
                $request->validated('type'),
                $request->integer('quantity'),
                $request->validated('reason'),
                $request->validated('reference')
            );
        } catch (ActionNotAllowedException $e) {
            return back()->withErrors(['quantity' => $e->getMessage()], 'stock')->withInput();
        }

        return back()->with('success', "The stock of {$product->name} is now {$quantity}. The change is in the stock history.");
    }
}
