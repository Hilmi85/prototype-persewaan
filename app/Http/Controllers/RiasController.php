<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\Request;

class RiasController extends Controller
{
    public function index(Request $request)
    {
        $query = Item::with(['category', 'itemVariants'])
            ->where('is_active', true)
            ->where('item_type', 'jasa_rias')
            ->when($request->filled('keyword'), function ($query) use ($request) {
                $keyword = trim($request->keyword);

                $query->where(function ($subQuery) use ($keyword) {
                    $subQuery->where('name', 'like', "%{$keyword}%")
                        ->orWhere('description', 'like', "%{$keyword}%");
                });
            });

        match ($request->input('sort')) {
            'price_low' => $query->orderBy('price'),
            'price_high' => $query->orderByDesc('price'),
            'name_asc' => $query->orderBy('name'),
            default => $query->orderBy('name'),
        };

        $items = $query
            ->paginate(12)
            ->withQueryString();

        return view('customer.rias', compact('items'));
    }
}
