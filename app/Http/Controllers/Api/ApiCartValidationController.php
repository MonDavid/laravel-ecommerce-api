<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Product;
use App\Models\Stock;
use Illuminate\Http\Request;

class ApiCartValidationController extends Controller
{
    public function validateCart(Request $request)
    {
        $user = $request->user();

        $cart = Cart::query()
            ->where('user_id', $user->id)
            ->with('items') // Cart->items()
            ->first();

        if (!$cart || $cart->items->isEmpty()) {
            return response()->json([
                'valid' => false,
                'errors' => ['Cart is empty.'],
                'items' => [],
            ], 422);
        }

        $items = $cart->items;

        $productIds = $items->pluck('product_id')->unique()->values();

        $products = Product::query()
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $stocks = Stock::query()
            ->whereIn('product_id', $productIds)
            ->get()
            ->keyBy('product_id');

        $issues = [];
        $itemResults = [];

        foreach ($items as $item) {
            $pid = (int) $item->product_id;
            $qty = (int) $item->quantity;

            $product = $products->get($pid);
            if (!$product) {
                $issues[] = "Product {$pid} not found.";
                $itemResults[] = ['cart_item_id' => $item->id, 'product_id' => $pid, 'valid' => false, 'reason' => 'not_found'];
                continue;
            }

            if (isset($product->is_active) && (int) $product->is_active === 0) {
                $issues[] = "Product {$product->name} is inactive.";
                $itemResults[] = ['cart_item_id' => $item->id, 'product_id' => $pid, 'valid' => false, 'reason' => 'inactive'];
                continue;
            }

            $stock = $stocks->get($pid);
            if (!$stock) {
                $issues[] = "Stock not found for {$product->name}.";
                $itemResults[] = ['cart_item_id' => $item->id, 'product_id' => $pid, 'valid' => false, 'reason' => 'no_stock'];
                continue;
            }

            if ((int) $stock->quantity < $qty) {
                $issues[] = "Insufficient stock for {$product->name}. Available: {$stock->quantity}.";
                $itemResults[] = [
                    'cart_item_id' => $item->id,
                    'product_id' => $pid,
                    'valid' => false,
                    'reason' => 'insufficient_stock',
                    'available' => (int) $stock->quantity,
                ];
                continue;
            }

            // Optional: detect price change (cart item price vs current product price)
            $currentPrice = (float) $product->price;
            $cartPrice = isset($item->price) ? (float) $item->price : $currentPrice;

            $priceChanged = abs($currentPrice - $cartPrice) > 0.00001;

            $itemResults[] = [
                'cart_item_id' => $item->id,
                'product_id' => $pid,
                'valid' => true,
                'price_changed' => $priceChanged,
                'current_price' => $currentPrice,
            ];
        }

        $valid = count($issues) === 0;

        return response()->json([
            'valid' => $valid,
            'errors' => $issues,
            'items' => $itemResults,
        ], $valid ? 200 : 422);
    }
}