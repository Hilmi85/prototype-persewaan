<?php

namespace App\Http\Controllers;

use App\Models\Bundle;
use App\Models\Category;
use App\Models\ContactSetting;
use App\Models\Item;
use App\Support\ItemOptions;
use Illuminate\Http\Request;

class IndexController extends Controller
{
    public function index()
    {
        $featuredItems = Item::with(['category', 'itemVariants'])
            ->where('is_active', true)
            ->whereIn('item_type', ItemOptions::clothingDatabaseValues())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(8)
            ->get();

        $featuredBundles = Bundle::with(['bundleItems.item.category', 'bundleItems.item.itemVariants'])
            ->where('is_active', true)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(3)
            ->get();

        $contact = ContactSetting::where('is_active', true)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();

        return view('customer.index', compact('featuredItems', 'featuredBundles', 'contact'));
    }

    public function catalog(Request $request)
    {
        $categories = Category::whereHas('items', function ($query) {
            $query->where('is_active', true)
                ->whereIn('item_type', ItemOptions::clothingDatabaseValues());
        })
            ->orderBy('cat_name')
            ->get();

        $query = Item::with(['category', 'itemVariants'])
            ->where('is_active', true)
            ->whereIn('item_type', ItemOptions::clothingDatabaseValues())
            ->when($request->filled('keyword'), function ($query) use ($request) {
                $keyword = trim($request->keyword);

                $query->where(function ($subQuery) use ($keyword) {
                    $subQuery->where('name', 'like', "%{$keyword}%")
                        ->orWhere('description', 'like', "%{$keyword}%")
                        ->orWhere('adat_category', 'like', "%{$keyword}%");
                });
            })
            ->when($request->filled('category_id'), function ($query) use ($request) {
                $query->where('category_id', $request->category_id);
            })
            ->when($request->filled('adat_category'), function ($query) use ($request) {
                $query->where('adat_category', $request->adat_category);
            })
            ->when($request->filled('gender'), function ($query) use ($request) {
                $query->where(function ($subQuery) use ($request) {
                    $subQuery->where('gender', $request->gender)
                        ->orWhereIn('gender', ['Tidak Ditentukan', 'Unisex'])
                        ->orWhereNull('gender');
                });
            });

        match ($request->input('sort')) {
            'price_low' => $query->orderBy('price'),
            'price_high' => $query->orderByDesc('price'),
            'name_asc' => $query->orderBy('name'),
            default => $query
                ->orderByDesc('created_at')
                ->orderByDesc('id'),
        };

        $items = $query
            ->paginate(12)
            ->withQueryString();

        $rawItems = collect($items->items());

        $catalogGroups = $rawItems
            ->groupBy(function ($item) {
                return $item->category->cat_name
                    ?? ($item->adat_category ? 'Pakaian '.$item->adat_category : 'Pakaian Lainnya');
            })
            ->map(function ($groupItems, $groupName) {
                return [
                    'label' => $groupName,
                    'description' => 'Pilihan koleksi '.strtolower($groupName).' yang tersedia di Quin Salon.',
                    'items' => $groupItems->values(),
                ];
            })
            ->values();

        $totalItems = $items->total();

        return view('customer.catalog', compact('items', 'categories', 'catalogGroups', 'totalItems'));
    }

    public function accessories(Request $request)
    {
        $categories = Category::whereHas('items', function ($query) {
            $query->where('is_active', true)
                ->whereIn('item_type', ItemOptions::accessoryDatabaseValues());
        })
            ->orderBy('cat_name')
            ->get();

        $query = Item::with(['category', 'itemVariants'])
            ->where('is_active', true)
            ->whereIn('item_type', ItemOptions::accessoryDatabaseValues())
            ->when($request->filled('keyword'), function ($query) use ($request) {
                $keyword = trim($request->keyword);

                $query->where(function ($subQuery) use ($keyword) {
                    $subQuery->where('name', 'like', "%{$keyword}%")
                        ->orWhere('description', 'like', "%{$keyword}%")
                        ->orWhere('adat_category', 'like', "%{$keyword}%");
                });
            })
            ->when($request->filled('category_id'), function ($query) use ($request) {
                $query->where('category_id', $request->category_id);
            });

        match ($request->input('sort')) {
            'price_low' => $query->orderBy('price'),
            'price_high' => $query->orderByDesc('price'),
            'name_asc' => $query->orderBy('name'),
            default => $query
                ->orderByDesc('created_at')
                ->orderByDesc('id'),
        };

        $items = $query
            ->paginate(12)
            ->withQueryString();

        return view('customer.aksesoris', compact('items', 'categories'));
    }

    public function showItem(Item $item)
    {
        abort_if(! $item->is_active, 404);

        $item->load([
            'category',
            'itemVariants' => fn ($query) => $query->orderBy('size')->orderBy('color'),
        ]);

        return view('customer.item-detail', compact('item'));
    }

    public function showBundle(Bundle $bundle)
    {
        abort_if(! $bundle->is_active, 404);

        $bundle->load([
            'bundleItems.item.category',
            'bundleItems.item.itemVariants',
            'recommendationRules',
        ]);

        return view('customer.bundle-detail', compact('bundle'));
    }
}
