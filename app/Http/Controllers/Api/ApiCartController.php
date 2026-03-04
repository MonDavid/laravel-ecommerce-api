<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApiCartController extends Controller
{
    public function show(Request $request)
    {
        $cart = $this->getOrCreateUserCart($request);

        $cart->load(['items.product']); // if relation exists
        // If you don't have items.product relation, remove product load.

        return response()->json($cart);
    }

    public function addItem(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $user = $request->user();

        $cart = $this->getOrCreateUserCart($request);

        $product = Product::findOrFail($data['product_id']);

        if (isset($product->is_active) && (int) $product->is_active === 0) {
            abort(422, 'Product is inactive.');
        }

        $item = DB::transaction(function () use ($cart, $product, $data) {
            // Upsert-like behavior
            $item = CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();

            if ($item) {
                $item->quantity += (int) $data['quantity'];
                $item->price = (float) $product->price; // keep current price
                $item->save();
            } else {
                $item = CartItem::create([
                    'cart_id' => $cart->id,
                    'product_id' => $product->id,
                    'quantity' => (int) $data['quantity'],
                    'price' => (float) $product->price,
                ]);
            }

            return $item;
        });

        return response()->json([
            'message' => 'Added to cart.',
            'item' => $item,
        ], 201);
    }

    public function updateItem(Request $request, CartItem $cartItem)
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $cart = $this->getOrCreateUserCart($request);

        if ((int) $cartItem->cart_id !== (int) $cart->id) {
            abort(403, 'Forbidden.');
        }

        $cartItem->quantity = (int) $data['quantity'];
        $cartItem->save();

        return response()->json([
            'message' => 'Cart item updated.',
            'item' => $cartItem,
        ]);
    }

    public function removeItem(Request $request, CartItem $cartItem)
    {
        $cart = $this->getOrCreateUserCart($request);

        if ((int) $cartItem->cart_id !== (int) $cart->id) {
            abort(403, 'Forbidden.');
        }

        $cartItem->delete();

        return response()->json(['message' => 'Removed from cart.']);
    }

    public function clear(Request $request)
    {
        $cart = $this->getOrCreateUserCart($request);

        CartItem::where('cart_id', $cart->id)->delete();

        return response()->json(['message' => 'Cart cleared.']);
    }

    private function getOrCreateUserCart(Request $request): Cart
    {
        return Cart::firstOrCreate(
            ['user_id' => $request->user()->id],
            ['session_id' => null]
        );
    }
}