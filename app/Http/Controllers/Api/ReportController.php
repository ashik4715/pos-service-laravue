<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Policies\ReportPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function dailySales(Request $request): JsonResponse
    {
        $this->authorize('view', ReportPolicy::class);

        $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $query = Order::query()
            ->where('status', 'paid')
            ->select(
                DB::raw('DATE(created_at) as day'),
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('SUM(total_amount) as total_sales')
            )
            ->groupBy('day')
            ->orderBy('day', 'desc');

        if ($request->start_date) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->end_date) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        $results = $query->get();

        return response()->json([
            'data' => $results,
        ]);
    }

    public function topSellingProducts(Request $request): JsonResponse
    {
        $this->authorize('view', ReportPolicy::class);

        $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $limit = $request->get('limit', 5);

        $query = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->where('orders.status', 'paid')
            ->select(
                'products.id',
                'products.name',
                'products.sku',
                DB::raw('SUM(order_items.qty) as total_qty_sold'),
                DB::raw('SUM(order_items.line_total) as total_revenue')
            )
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->orderBy('total_qty_sold', 'desc')
            ->limit($limit);

        if ($request->start_date) {
            $query->whereDate('orders.created_at', '>=', $request->start_date);
        }

        if ($request->end_date) {
            $query->whereDate('orders.created_at', '<=', $request->end_date);
        }

        $results = $query->get();

        return response()->json([
            'data' => $results,
        ]);
    }

    public function lowStockProducts(Request $request): JsonResponse
    {
        $this->authorize('view', ReportPolicy::class);

        $products = Product::query()
            ->whereColumn('stock_qty', '<=', 'low_stock_threshold')
            ->orderBy('stock_qty', 'asc')
            ->get(['id', 'name', 'sku', 'stock_qty', 'low_stock_threshold']);

        return response()->json([
            'data' => $products,
        ]);
    }
}
