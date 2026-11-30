<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\GlobalSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SearchController extends Controller
{
    public function __invoke(Request $request, GlobalSearch $search)
    {
        $rawQuery = $request->query('q');
        $validator = Validator::make([
            'q' => is_string($rawQuery) ? trim($rawQuery) : $rawQuery,
        ], [
            'q' => ['required', 'string', 'max:100'],
        ], __('validation.catalog.search'));

        if ($validator->fails()) {
            return view('user.search', [
                'query' => is_string($request->query('q')) ? $request->query('q') : '',
                'sections' => collect(),
                'searchErrors' => $validator->errors(),
            ]);
        }

        $query = $validator->validated()['q'];
        $sections = $search->sections($request->user(), $query);

        return view('user.search', [
            'query' => $query,
            'sections' => $sections,
            'searchErrors' => $validator->errors(),
        ]);
    }
}
