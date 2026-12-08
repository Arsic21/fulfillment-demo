<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Shop;
use App\Jobs\CreateShipment;


final class OrderController extends Controller {
    public function index(Request $request) {
        $orders = Order::query()
            ->with('shop:id,name')                     // 1 upit za sve shopove, ne 50
            ->withCount('items')                       // broj stavki bez učitavanja stavki
            ->when($request->status, fn($q, $status) => $q->where('status', $status))
            ->when($request->shop, fn($q, $shopId) => $q->where('shop_id', $shopId))
            ->latest()
            ->paginate(50)
            ->withQueryString();                       // filteri ostaju u linkovima za strane

        return view('orders.index', [
            'orders' => $orders,
            'shops'  => Shop::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Order $order)                 // route model binding: 404 ako ne postoji
    {
        return view('orders.show', ['order' => $order->load('items', 'shop')]);
    }

    public function updateStatus(Request $request, Order $order) {
        $data = $request->validate(['status' => ['required', 'in:picking,packed,cancelled']]);

        if ($order->status === 'shipped') {            // inače bi mogao ponovo da se pošalje
            return back()->withErrors(['status' => 'Poslat order ne može da menja status.']);
        }

        $order->update($data);

        return back()->with('ok', "Order {$order->external_id} je sada {$order->status}.");
    }

    public function ship(Order $order) {
        CreateShipment::dispatch($order);

        return back()->with('ok', "Pošiljka za order {$order->external_id} je u pripremi.");
    }
}
