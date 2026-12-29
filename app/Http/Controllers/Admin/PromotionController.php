<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePromotionRequest;
use App\Models\Product;
use App\Models\Promotion;

class PromotionController extends Controller
{
    public function index()
    {
        return view('admin.promotions.index', [
            'promotions' => Promotion::withCount('products')
                ->withCount(['redemptions as uses' => fn ($query) => $query->counted()])
                ->withSum(['redemptions as given' => fn ($query) => $query->counted()], 'amount')
                ->orderByDesc('is_active')->latest()->paginate(15),
        ]);
    }

    public function create()
    {
        return view('admin.promotions.form', ['promotion' => new Promotion(['kind' => 'sale', 'discount_type' => 'percent', 'is_active' => true])] + $this->options());
    }

    public function store(StorePromotionRequest $request)
    {
        $this->save(new Promotion(), $request);

        return redirect()->route('admin.promotions.index')->with('status', 'Promotion created');
    }

    public function edit(Promotion $promotion)
    {
        return view('admin.promotions.form', compact('promotion') + $this->options());
    }

    public function update(StorePromotionRequest $request, Promotion $promotion)
    {
        $this->save($promotion, $request);

        return redirect()->route('admin.promotions.index')->with('status', 'Promotion updated');
    }

    /** Switch a promotion on or off. It stays in the list, because orders refer to it. */
    public function toggle(Promotion $promotion)
    {
        $promotion->update(['is_active' => ! $promotion->is_active]);

        return back()->with('status', $promotion->is_active ? 'Promotion switched on' : 'Promotion switched off');
    }

    private function save(Promotion $promotion, StorePromotionRequest $request): void
    {
        $promotion->fill($request->promotionData())->save();
        $promotion->products()->sync($request->productIds());
    }

    private function options(): array
    {
        return ['products' => Product::notArchived()->with('category')->orderBy('name')->get(['id', 'name', 'price', 'category_id'])];
    }
}
