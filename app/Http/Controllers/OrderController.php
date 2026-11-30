<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $orders = $user->role === 'admin'
            ? Order::with('items.product')->latest()->get()
            : Order::with('items.product')
                ->where('customer_id', $user->id)
                ->latest()
                ->get();

        return response()->json($orders);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|distinct|exists:products,product_id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $order = DB::transaction(function () use ($request, $validated) {
            $productIds = collect($validated['items'])->pluck('product_id');

            $products = Product::whereIn('product_id', $productIds)
                ->get()
                ->keyBy('product_id');

            $totalAmount = 0;

            foreach ($validated['items'] as $item) {
                $product = $products->get($item['product_id']);

                $totalAmount += (float) $product->product_price
                    * $item['quantity'];
            }

            $order = Order::create([
                'customer_id' => $request->user()->id,
                'total_amount' => $totalAmount,
                'order_status' => 'pending',
            ]);

            foreach ($validated['items'] as $item) {
                $product = $products->get($item['product_id']);

                $order->items()->create([
                    'product_id' => $product->product_id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $product->product_price,
                ]);
            }

            return $order;
        });

        return response()->json($order->load('items.product'), 201);
    }

    public function show(Request $request, string $id)
    {
        $order = Order::with('items.product')->findOrFail($id);

        $this->authorizeOrderAccess($request, $order);

        return response()->json($order);
    }

    public function update(Request $request, string $id)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json([
                'message' => 'Unauthorized. Admin access required.',
            ], 403);
        }

        $validated = $request->validate([
            'order_status' => [
                'required',
                'string',
                Rule::in([
                    'pending',
                    'processing',
                    'completed',
                    'cancelled',
                ]),
            ],
        ]);

        $order = Order::findOrFail($id);
        $order->update($validated);

        return response()->json($order->load('items.product'));
    }

    public function destroy(Request $request, string $id)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json([
                'message' => 'Unauthorized. Admin access required.',
            ], 403);
        }

        $order = Order::findOrFail($id);
        $order->delete();

        return response()->json([
            'message' => 'Order deleted successfully',
        ]);
    }

    private function authorizeOrderAccess(Request $request, Order $order)
    {
        $user = $request->user();

        if (
            $user->role !== 'admin' &&
            (int) $order->customer_id !== (int) $user->id
        ) {
            abort(403, 'You are not authorized to access this order.');
        }
    }
}
