<?php

namespace App\Http\Controllers;

use App\Jobs\ImportProductsCsv;
use App\Models\Product;
use App\Models\Shop;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    // KRAJNJA verzija
    public function index(Request $request)
    {
        $products = Product::query()
            ->select(['id', 'shop_id', 'category_id', 'sku', 'name', 'stock'])   // bez description
            ->with(['category:id,name', 'shop:id,name'])                         // i iz relacija samo potrebne kolone
            ->withSum('orderItems', 'quantity')                                  // podupit u istom SELECT-u
            ->when($request->q, fn ($query, $term) => $query->where('name', 'like', "{$term}%"))
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();                                                 // ?q= ostaje u linkovima za strane

        $shops = Shop::orderBy('name')->get(['id', 'name']);                    // za izbor shopa u formama

        return view('products.index', compact('products', 'shops'));
    }

    // A) POGREŠNO: ceo import u web zahtevu
    public function importSlow(Request $request)
    {
        $data = $request->validate([
            'csv'     => ['required', 'file'],
            'shop_id' => ['required', 'exists:shops,id'],
        ]);

        set_time_limit(5);                                 // namerno mali limit

        $f = fopen($request->file('csv')->getRealPath(), 'r');
        fgetcsv($f, escape: '');                           // preskoči zaglavlje

        while (($row = fgetcsv($f, escape: '')) !== false) {
            Product::updateOrCreate(                       // 2 upita po redu
                ['shop_id' => $data['shop_id'], 'sku' => $row[0]],
                ['name' => $row[1], 'stock' => (int) $row[2]]
            );
        }

        return back()->with('ok', 'Gotovo');
    }

    // B) ISPRAVNO: snimi fajl, pokreni job, odmah odgovori
    public function import(Request $request)
    {
        $data = $request->validate([
            'csv'     => ['required', 'file', 'mimes:csv,txt', 'max:20480'],
            'shop_id' => ['required', 'exists:shops,id'],
        ]);

        $path = $request->file('csv')->store('imports');   // storage/app/private/imports/...
        ImportProductsCsv::dispatch($path, (int) $data['shop_id']);

        return back()->with('ok', 'Import je pokrenut. Proizvodi stižu za nekoliko sekundi.');
    }
}