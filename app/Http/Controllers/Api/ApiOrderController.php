<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Http\Requests\StoreOrderFromCartRequest;
use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Support\Arr;

class ApiOrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->with('items')
            ->paginate(15);

        return response()->json($orders);
    }

    public function show(Request $request, Order $order)
    {
        $this->assertOwner($request, $order);
        $order->load(['items', 'payment']);
        return response()->json($order);
    }

    public function store(StoreOrderRequest $request)
    {
        $user = $request->user();
        $shipping = (float) $request->input('shipping', 0);
        $tax = (float) $request->input('tax', 0);
        $items = $request->input('items');
        $method = $request->input('payment_method'); // cash|stripe

        [$order, $priceMap] = DB::transaction(function () use ($user, $items, $shipping, $tax, $method) {
            $productIds = collect($items)->pluck('product_id')->unique()->values();

            $products = Product::query()
                ->whereIn('id', $productIds)
                ->get()
                ->keyBy('id');

            $stocks = Stock::query()
                ->whereIn('product_id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('product_id');

            $subtotal = 0.0;

            // Validate stock + compute totals
            foreach ($items as $line) {
                $pid = (int) $line['product_id'];
                $qty = (int) $line['quantity'];

                $product = $products->get($pid);
                if (!$product) abort(422, "Product {$pid} not found.");

                if (isset($product->is_active) && (int) $product->is_active === 0) {
                    abort(422, "Product {$product->name} is inactive.");
                }

                $stock = $stocks->get($pid);
                if (!$stock) abort(422, "Stock not found for {$product->name}.");

                if ((int) $stock->quantity < $qty) {
                    abort(422, "Insufficient stock for {$product->name}. Available: {$stock->quantity}.");
                }

                $subtotal += ((float) $product->price) * $qty;
            }

            $total = $subtotal + $tax + $shipping;

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $user->id,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'shipping' => $shipping,
                'total' => $total,
                'status' => 'pending',
                'payment_status' => 'unpaid',
            ]);

            // Create items + decrement stock
            foreach ($items as $line) {
                $pid = (int) $line['product_id'];
                $qty = (int) $line['quantity'];

                $product = $products[$pid];
                $price = (float) $product->price;

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $pid,
                    'product_name' => $product->name,
                    'price' => $price,
                    'quantity' => $qty,
                    'subtotal' => $price * $qty,
                ]);

                $stocks[$pid]->decrement('quantity', $qty);
            }

            $order->load('items');

            // Build Stripe price map for Cashier checkout if needed
            $priceMap = [];
            if ($method === 'stripe') {
                foreach ($order->items as $item) {
                    $product = $products[$item->product_id] ?? null;

                    if (!$product?->stripe_price_id) {
                        abort(422, "Product {$item->product_id} missing stripe_price_id.");
                    }

                    // Cashier expects: ['price_xxx' => qty]
                    $priceMap[$product->stripe_price_id] = (int) $item->quantity;
                }
            }

            return [$order, $priceMap];
        });

        // Create payment record (pending)
        Payment::create([
            'order_id' => $order->id,
            'payment_method' => $method,
            'transaction_id' => null,
            'amount' => $order->total,
            'status' => 'pending',
        ]);

        if ($method === 'cash') {
            $order->load(['items', 'payment']);
            return response()->json([
                'message' => 'Order placed (Cash on delivery).',
                'order' => $order,
            ], 201);
        }

        // Stripe via Cashier Checkout
        $frontend = rtrim(env('FRONTEND_URL', 'http://localhost:5173'), '/');

        $redirect = $user->checkout($priceMap, [
            'success_url' => $frontend . '/checkout/success?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url'  => $frontend . '/checkout/cancel?order_id=' . $order->id,
            'metadata' => [
                'order_id' => (string) $order->id,
                'order_number' => (string) $order->order_number,
            ],
        ]);

        return response()->json([
            'message' => 'Checkout created.',
            'order_id' => $order->id,
            'checkout_url' => $redirect->getTargetUrl(),
        ], 201);
    }

    private function assertOwner(Request $request, Order $order): void
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403, 'Forbidden.');
        }
    }

    private function generateOrderNumber(): string
    {
        return 'ORD-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
    }

    public function cancel(Request $request, Order $order)
    {
        $this->assertOwner($request, $order);

        if (!in_array($order->status, ['pending', 'processing'], true)) {
            return response()->json([
                'message' => 'Order cannot be cancelled in current status.',
            ], 422);
        }

        DB::transaction(function () use ($order) {
            $order->load('items');

            // restore stock
            $productIds = $order->items->pluck('product_id')->unique()->values();
            $stocks = Stock::query()
                ->whereIn('product_id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('product_id');

            foreach ($order->items as $item) {
                if ($stocks->has($item->product_id)) {
                    $stocks[$item->product_id]->increment('quantity', (int) $item->quantity);
                }
            }

            $order->update([
                'status' => 'cancelled',
                'payment_status' => $order->payment_status === 'paid' ? 'refund_pending' : $order->payment_status,
            ]);
        });

        return response()->json(['message' => 'Order cancelled.']);
    }

    public function storeFromCart(StoreOrderFromCartRequest $request)
    {
        $user = $request->user();

        $paymentMethod = $request->input('payment_method'); // cash|stripe
        $shipping = (float) $request->input('shipping', 0);
        $tax = (float) $request->input('tax', 0);

        // Load user's cart
        $cart = Cart::query()
            ->where('user_id', $user->id)
            ->with('items') // Cart->items()
            ->first();

        if (!$cart || $cart->items->isEmpty()) {
            return response()->json(['message' => 'Cart is empty.'], 422);
        }

        [$order, $priceMap] = DB::transaction(function () use ($cart, $user, $shipping, $tax, $paymentMethod) {

            $items = $cart->items;

            $productIds = $items->pluck('product_id')->unique()->values();

            $products = Product::query()
                ->whereIn('id', $productIds)
                ->get()
                ->keyBy('id');

            // Lock stock to avoid oversell
            $stocks = Stock::query()
                ->whereIn('product_id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('product_id');

            $subtotal = 0.0;

            // Validate products + stock
            foreach ($items as $cartItem) {
                $pid = (int) $cartItem->product_id;
                $qty = (int) $cartItem->quantity;

                $product = $products->get($pid);
                if (!$product) {
                    abort(422, "Product {$pid} not found.");
                }

                if (isset($product->is_active) && (int) $product->is_active === 0) {
                    abort(422, "Product {$product->name} is inactive.");
                }

                $stock = $stocks->get($pid);
                if (!$stock) {
                    abort(422, "Stock not found for {$product->name}.");
                }

                if ((int) $stock->quantity < $qty) {
                    abort(422, "Insufficient stock for {$product->name}. Available: {$stock->quantity}.");
                }

                // Use current product price (recommended) or cartItem price (depends on your business rule)
                $price = (float) $product->price;
                $subtotal += $price * $qty;
            }

            $total = $subtotal + $tax + $shipping;

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $user->id,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'shipping' => $shipping,
                'total' => $total,
                'status' => 'pending',
                'payment_status' => 'unpaid',
            ]);

            // Create order items + decrement stock
            foreach ($items as $cartItem) {
                $pid = (int) $cartItem->product_id;
                $qty = (int) $cartItem->quantity;

                $product = $products[$pid];
                $price = (float) $product->price;

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $pid,
                    'product_name' => $product->name, // snapshot
                    'price' => $price,
                    'quantity' => $qty,
                    'subtotal' => $price * $qty,
                ]);

                $stocks[$pid]->decrement('quantity', $qty);
            }

            // Clear cart items (inside same TX)
            CartItem::where('cart_id', $cart->id)->delete();

            $order->load('items');

            // Build Cashier price map if stripe
            $priceMap = [];
            if ($paymentMethod === 'stripe') {
                foreach ($order->items as $item) {
                    $product = $products[$item->product_id] ?? null;
                    if (!$product?->stripe_price_id) {
                        abort(422, "Product {$item->product_id} missing stripe_price_id.");
                    }
                    $priceMap[$product->stripe_price_id] = (int) $item->quantity;
                }
            }

            return [$order, $priceMap];
        });

        // Create payment record
        Payment::create([
            'order_id' => $order->id,
            'payment_method' => $paymentMethod,
            'transaction_id' => null,
            'amount' => $order->total,
            'status' => 'pending',
        ]);

        if ($paymentMethod === 'cash') {
            $order->load('payment');
            return response()->json([
                'message' => 'Order created from cart (cash).',
                'order' => $order,
            ], 201);
        }

        // Stripe via Cashier Checkout
        $frontend = rtrim(env('FRONTEND_URL', 'http://localhost:5173'), '/');

        $redirect = $user->checkout($priceMap, [
            'success_url' => $frontend . '/checkout/success?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url'  => $frontend . '/checkout/cancel?order_id=' . $order->id,
            'metadata' => [
                'order_id' => (string) $order->id,
                'order_number' => (string) $order->order_number,
            ],
        ]);

        return response()->json([
            'message' => 'Order created from cart (stripe).',
            'order_id' => $order->id,
            'checkout_url' => $redirect->getTargetUrl(),
        ], 201);
    }

}