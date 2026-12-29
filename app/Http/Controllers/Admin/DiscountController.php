<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RestoreDiscountsRequest;
use App\Http\Requests\Admin\StoreDiscountRequest;
use App\Http\Requests\Admin\UpdateDiscountRequest;
use App\Models\Discount;
use Illuminate\Support\Facades\DB;

class DiscountController extends Controller
{
    public function index()
    {
        return view('admin.discounts.index', [
            'discounts' => Discount::orderByDesc('active')->orderBy('id')->paginate(15),
        ]);
    }

    public function create()
    {
        return view('admin.discounts.create');
    }

    public function store(StoreDiscountRequest $request)
    {
        Discount::create($request->discountData());

        return redirect()->route('discounts.index')->with('status', 'Discount created');
    }

    public function edit(Discount $discount)
    {
        return view('admin.discounts.edit', compact('discount'));
    }

    public function update(UpdateDiscountRequest $request, Discount $discount)
    {
        $discount->update($request->discountData());

        return redirect()->route('discounts.index')->with('status', 'Discount updated');
    }

    public function archive(Discount $discount)
    {
        $discount->update(['active' => false]);

        return redirect()->route('discounts.index')->with('status', 'Discount archived');
    }

    public function archived()
    {
        return view('admin.discounts.archive', [
            'discounts' => Discount::where('active', false)->orderBy('name')->paginate(15),
        ]);
    }

    public function restore(Discount $discount)
    {
        $discount->update(['active' => true]);

        return redirect()->route('discounts.archived')->with('status', 'Discount restored');
    }

    public function restoreBulk(RestoreDiscountsRequest $request)
    {
        $discounts = Discount::whereIn('id', $request->ids)->where('active', false)->get();
        DB::transaction(fn () => $discounts->each->update(['active' => true]));
        $count = $discounts->count();

        return response()->json([
            'status' => "{$count} discount" . ($count > 1 ? 's' : '') . ' restored successfully',
            'restoredIds' => $discounts->pluck('id'),
        ]);
    }
}
