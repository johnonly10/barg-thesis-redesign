<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;

class AboutController extends Controller
{
    public function index()
    {
        return view('shared.about');
    }
}
