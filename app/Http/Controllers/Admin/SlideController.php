<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSlideRequest;
use App\Http\Requests\Admin\UpdateSlideRequest;
use App\Models\Slide;
use App\Services\Admin\SlideService;

class SlideController extends Controller
{
    public function __construct(private SlideService $slides) {}

    public function index()
    {
        return view('admin.slides.index', ['slides' => Slide::orderBy('id', 'DESC')->paginate(12)]);
    }

    public function create()
    {
        return view('admin.slides.create');
    }

    public function store(StoreSlideRequest $request)
    {
        $this->slides->save(new Slide(), $request->validated(), $request->file('image'));

        return redirect()->route('admin.slides')->with('status', 'Slide added successfully!');
    }

    public function edit($id)
    {
        return view('admin.slides.edit', ['slide' => Slide::findOrFail($id)]);
    }

    public function update(UpdateSlideRequest $request)
    {
        $this->slides->save(Slide::findOrFail($request->id), $request->validated(), $request->file('image'));

        return redirect()->route('admin.slides')->with('status', 'Slide updated successfully!');
    }

    public function destroy($id)
    {
        $this->slides->delete(Slide::findOrFail($id));

        return redirect()->route('admin.slides')->with('status', 'Slide has been deleted successfully!');
    }
}
