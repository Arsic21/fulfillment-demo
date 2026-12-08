<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use App\Models\WebhookCall;

final class DashboardController extends Controller
{
    public function __invoke()
    {
        return view('dashboard', [
            'byStatus' => Order::query()
                ->select('status', DB::raw('COUNT(*) as broj'))
                ->groupBy('status')
                ->pluck('broj', 'status'),
            'webhooks' => WebhookCall::latest()->take(10)->get(),
        ]);
    }
}