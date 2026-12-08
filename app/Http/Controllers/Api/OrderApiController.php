<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Http\Requests\StoreOrderRequest;
use App\Services\OrderImporter;
use App\Data\OrderData;

final class OrderApiController
{
    public function index(Request $request)
    {
        $client = $request->attributes->get('api_client');

        return Order::where('shop_id', $client->shop_id)
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(50);                          // Laravel sam napravi JSON sa podacima o stranama
    }

    public function store(StoreOrderRequest $request, OrderImporter $importer)
    {
        $client = $request->attributes->get('api_client');
        $order  = $importer->import($client->shop, OrderData::fromApi($request->validated()));

        return response()->json($order->load('items'), $order->wasRecentlyCreated ? 201 : 200);
    }
}