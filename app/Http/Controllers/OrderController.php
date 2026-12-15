<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(): View
    {
        $orders = Order::query()
            ->where('user_id', auth()->id())
            ->latest()
            ->paginate(10);

        return view('orders.index', [
            'orders' => $orders,
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $order = Order::query()
            ->whereKey($order->getKey())
            ->where('user_id', $request->user()->id)
            ->with('items')
            ->firstOrFail();

        return view('orders.show', [
            'order' => $order,
            'customer' => $request->user(),
            'trackingStages' => $order->trackingStages(),
            'paymentDueAtCashier' => $order->isPayAtCashier(),
        ]);
    }

    public function notification(Request $request, ?Order $order = null): View
    {
        $order = $order
            ? Order::query()
                ->whereKey($order->getKey())
                ->where('user_id', $request->user()->id)
                ->firstOrFail()
            : Order::query()
                ->where('user_id', $request->user()->id)
                ->latest('id')
                ->firstOrFail();

        return view('orders.notification', [
            'order' => $order,
            'customer' => $request->user(),
        ]);
    }

    public function receipt(Request $request, Order $order): View
    {
        $order = Order::query()
            ->whereKey($order->getKey())
            ->where('user_id', $request->user()->id)
            ->with('items')
            ->firstOrFail();

        return view('orders.receipt', [
            'order' => $order,
            'customer' => $request->user(),
        ]);
    }
}
