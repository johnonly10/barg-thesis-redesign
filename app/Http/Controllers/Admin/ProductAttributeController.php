<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductAttributeRequest;
use App\Http\Requests\Admin\UpdateProductAttributeRequest;
use App\Models\ProductAttribute;

class ProductAttributeController extends Controller
{
    public function index()
    {
        return view('admin.product-attributes.index', [
            'attributes' => ProductAttribute::orderBy('id', 'DESC')->paginate(10),
        ]);
    }

    public function create()
    {
        return view('admin.product-attributes.create');
    }

    public function store(StoreProductAttributeRequest $request)
    {
        $attribute = new ProductAttribute();
        $attribute->name = $request->name;
        $attribute->save();

        return redirect()->route('admin.product-attributes')->with('status', 'Product attribute added successfully!');
    }

    public function edit($id)
    {
        return view('admin.product-attributes.edit', ['attribute' => ProductAttribute::find($id)]);
    }

    public function update(UpdateProductAttributeRequest $request)
    {
        $attribute = ProductAttribute::findOrFail($request->id);
        $attribute->name = $request->name;
        $attribute->save();

        return redirect()->route('admin.product-attributes')->with('status', 'Product attribute updated successfully!');
    }

    public function archive($id)
    {
        ProductAttribute::findOrFail($id)->delete();

        return redirect()->route('admin.product-attributes')->with('status', 'Product Attribute has been archived successfully!');
    }

    public function archived()
    {
        return view('admin.product-attributes.archive', [
            'archivedAttributes' => ProductAttribute::onlyTrashed()->orderBy('id', 'DESC')->paginate(10),
        ]);
    }

    public function restore($id)
    {
        ProductAttribute::onlyTrashed()->findOrFail($id)->restore();

        return redirect()->route('admin.archived-attributes')->with('status', 'Product Attribute restored successfully!');
    }
}
