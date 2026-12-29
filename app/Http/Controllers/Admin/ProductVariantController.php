<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductAttributeValue;

class ProductVariantController extends Controller
{
    public function archived()
    {
        $archivedVariants = ProductAttributeValue::onlyTrashed()
            ->with(['product', 'productAttribute'])
            ->orderBy('deleted_at', 'DESC')
            ->paginate(10);

        return view('admin.product-variants.archive', compact('archivedVariants'));
    }

    public function restore($id)
    {
        try {
            ProductAttributeValue::onlyTrashed()->findOrFail($id)->restore();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to restore variant: ' . $e->getMessage());
        }

        return redirect()->route('admin.archived-variants')->with('success', 'Variant restored successfully.');
    }
}
