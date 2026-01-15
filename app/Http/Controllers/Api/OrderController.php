<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Order::class);

        $orders = Order::query()
            ->with(['customer', 'items.product'])
            ->latest()
            ->paginate($request->get('per_page', 15));

        return response()->json($orders);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $this->authorize('create', Order::class);

        try {
            $order = DB::transaction(function () use ($request) {
                $totalAmount = 0;
                $orderItems = [];

                // Lock products and validate stock
                foreach ($request->items as $item) {
                    $product = Product::where('id', $item['product_id'])
                        ->lockForUpdate()
                        ->first();

                    if (!$product) {
                        throw ValidationException::withMessages([
                            'items' => ['Product not found'],
                        ]);
                    }

                    if ($product->stock_qty < $item['qty']) {
                        throw ValidationException::withMessages([
                            'items' => ["Insufficient stock for product: {$product->name}. Available: {$product->stock_qty}"],
                        ]);
                    }

                    // Deduct stock
                    $product->decrement('stock_qty', $item['qty']);

                    $lineTotal = $product->price * $item['qty'];
                    $totalAmount += $lineTotal;

                    $orderItems[] = [
                        'product_id' => $product->id,
                        'qty' => $item['qty'],
                        'unit_price' => $product->price,
                        'line_total' => $lineTotal,
                    ];
                }

                // Create order
                $order = Order::create([
                    'customer_id' => $request->customer_id,
                    'status' => 'pending',
                    'total_amount' => $totalAmount,
                ]);

                // Create order items
                foreach ($orderItems as $itemData) {
                    $order->items()->create($itemData);
                }

                return $order->load(['customer', 'items.product']);
            });

            return response()->json($order, 201);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create order',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function show(Order $order): JsonResponse
    {
        $this->authorize('view', $order);

        $order->load(['customer', 'items.product']);

        return response()->json($order);
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $this->authorize('update', $order);

        $request->validate([
            'status' => ['required', 'in:pending,paid,cancelled'],
        ]);

        $order->update(['status' => $request->status]);

        return response()->json($order);
    }

    public function cancel(Order $order): JsonResponse
    {
        $this->authorize('cancel', $order);

        if ($order->status === 'cancelled') {
            return response()->json([
                'message' => 'Order is already cancelled',
            ], 400);
        }

        try {
            DB::transaction(function () use ($order) {
                // Restore stock for each item
                foreach ($order->items as $item) {
                    $product = Product::where('id', $item->product_id)
                        ->lockForUpdate()
                        ->first();

                    if ($product) {
                        $product->increment('stock_qty', $item->qty);
                    }
                }

                $order->update(['status' => 'cancelled']);
            });

            return response()->json([
                'message' => 'Order cancelled successfully',
                'order' => $order->fresh(['customer', 'items.product']),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to cancel order',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
