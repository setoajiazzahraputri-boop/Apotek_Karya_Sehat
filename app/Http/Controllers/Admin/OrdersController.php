<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrdersController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $data = require resource_path('data/admin/orders.php');
        $orders = collect($data['orders']);
        $orderId = $request->query('order');

        $selectedOrder = $orderId
            ? $orders->firstWhere('id', $orderId)
            : $orders->firstWhere('hasPrescription', true);

        abort_unless($selectedOrder, 404);

        return view('admin.orders.index', [
            ...$data,
            'selectedOrder' => $selectedOrder,
            'activeAdminNav' => 'orders',
        ]);
    }
}
