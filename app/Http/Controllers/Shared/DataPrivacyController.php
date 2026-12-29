<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;

class DataPrivacyController extends Controller
{
    public function show()
    {
        return view('auth.data-privacy-notice');
    }

    public function accept()
    {
        return redirect()->route('home.index');
    }
}
