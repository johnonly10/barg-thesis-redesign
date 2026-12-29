<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Shared\EventRecorder;
use App\Services\Shared\PromotionService;
use App\Services\User\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    public function __construct(private CartService $cart, private EventRecorder $events) {}

    public function index(PromotionService $promotions)
    {
        $summary = $this->cart->summary();
        $items = $this->cart->items();

        return view('user.cart.index', [
            'items' => $items,
            'products' => Product::with('attributeValues.productAttribute')->findMany($items->pluck('id'))->keyBy('id'),
            'summary' => $summary,
            'offers' => $items->isEmpty() ? collect() : $promotions->offersFor(Auth::user()),
        ]);
    }

    /** Content of the cart panel that slides in from the side. */
    public function drawer()
    {
        $summary = $this->cart->summary();

        return response()->json([
            'html' => view('user.cart.partials.drawer', ['items' => $this->cart->items(), 'summary' => $summary])->render(),
            'count' => $this->cart->count(),
        ]);
    }

    public function applyCoupon(Request $request)
    {
        $data = $request->validate(['code' => 'required|string|max:40'], ['code.required' => 'Please enter a code.']);
        $error = $this->cart->applyCoupon($data['code']);

        return $error
            ? back()->withErrors(['code' => $error])->withInput()
            : back()->with('success', 'Your code was applied.');
    }

    public function removeCoupon()
    {
        $this->cart->removeCoupon();

        return back();
    }

    public function store(Request $request)
    {
        if (! Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $request->validate(['quantity' => 'required|integer|min:1']);
        $product = Product::with('attributeValues')->notArchived()->find($request->id);

        if (! $product) {
            return redirect()->back()->with('error', 'Product not found.');
        }

        $variant = null;

        if ($product->attributeValues->isNotEmpty()) {
            if (empty($request->variant_id)) {
                return redirect()->back()->withErrors(['variant_id' => 'Please select a product variant.'])->withInput();
            }

            $variant = $product->attributeValues->firstWhere('id', $request->variant_id);

            if (! $variant) {
                return redirect()->back()->with('error', 'Invalid variant selected.');
            }

            if ($variant->quantity <= 0 || $variant->stock_status === 'outofstock') {
                return redirect()->back()->with('error', 'This variant is out of stock.');
            }
        }

        if ($request->quantity + $this->cart->quantityOf($product, $variant) > ($variant ?? $product)->quantity) {
            return redirect()->back()->with('error', $variant
                ? 'Cannot add more than available stock for this variant.'
                : 'Cannot add more than available stock.');
        }

        $this->cart->add($product, (int) $request->quantity, $variant);
        $this->events->record('add_to_cart', $product, ['quantity' => (int) $request->quantity]);

        return response()->json([
            'incomplete_profile' => true,
            'message' => 'Your password has been successfully updated. Please complete your profile to proceed.',
        ]);
    }

    public function increase($rowId)
    {
        $item = $this->cart->find($rowId);

        if (! $item) {
            return response()->json(['error' => 'The item does not exist in the cart.']);
        }

        if ($error = $this->cart->increaseError($item)) {
            return response()->json(['error' => $error]);
        }

        $quantity = $item->qty + 1;
        $this->cart->setQuantity($rowId, $quantity);

        return response()->json(['success' => true, 'newQty' => $quantity]
            + $this->totals()
            + ['itemTotal' => number_format($item->price * $quantity, 2)]);
    }

    public function decrease($rowId)
    {
        $item = $this->cart->find($rowId);

        if (! $item) {
            return response()->json(['success' => false, 'error' => 'The item does not exist in the cart.']);
        }

        if ($item->qty <= 1) {
            $this->cart->remove($rowId);
            $this->events->record('remove_from_cart', $item->model);

            return response()->json(['success' => true, 'newQty' => 0]
                + $this->totals()
                + ['itemTotal' => 0]);
        }

        $quantity = $item->qty - 1;
        $this->cart->setQuantity($rowId, $quantity);

        return response()->json([
            'success' => true,
            'removed' => false,
            'newQty' => $quantity,
            'itemTotal' => number_format($item->price * $quantity, 2),
        ] + $this->totals());
    }

    public function updateVariant(Request $request, $rowId)
    {
        $item = $this->cart->find($rowId);

        if (! $item) {
            return redirect()->back()->with('error', 'The cart does not contain the specified item.');
        }

        $product = Product::with('attributeValues.productAttribute')->find($item->options['product_id']);

        if (! $product) {
            return redirect()->back()->with('error', 'Product not found.');
        }

        return $this->cart->changeVariant($rowId, $product, $request->input('attribute', []))
            ? redirect()->back()->with('success', 'Variant updated successfully.')
            : redirect()->back()->with('error', 'Selected variant is not available.');
    }

    public function destroy($rowId)
    {
        if (! $item = $this->cart->find($rowId)) {
            return redirect()->back()->with('error', 'The item does not exist in the cart.');
        }

        $this->cart->remove($rowId);
        $this->events->record('remove_from_cart', $item->model);

        return redirect()->back();
    }

    public function clear()
    {
        $this->cart->clear();

        return redirect()->back();
    }

    /** Totals after a change of the quantity, also as the rendered price list. */
    private function totals(): array
    {
        return $this->cart->formattedTotals() + [
            'summary' => view('user.cart.partials.totals', ['summary' => $this->cart->summary()])->render(),
        ];
    }
}
