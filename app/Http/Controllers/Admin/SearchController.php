<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminSearchService;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request, AdminSearchService $search)
    {
        $term = trim((string) $request->string('q'));

        return response()->json(['groups' => mb_strlen($term) < 2 && ! ctype_digit($term) ? [] : $search->find(mb_substr($term, 0, 80), $request->user())]);
    }
}
