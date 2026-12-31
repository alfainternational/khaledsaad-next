<?php

namespace App\Http\Controllers\Site;

use App\Domain\Growth\Services\GrowthMap;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GrowthMapController extends Controller
{
    public function mark(Request $request, GrowthMap $map): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'max:'.count(GrowthMap::references())],
            'items.*' => ['string', Rule::in(GrowthMap::references())],
            'done' => ['required', 'boolean'],
        ]);
        $map->mark($request->user(), $data['items'], (bool) $data['done']);

        return response()->json(['marks' => $map->marks($request->user())]);
    }
}
