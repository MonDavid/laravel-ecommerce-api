<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Laravel\Cashier\Cashier;

class StripeController extends Controller
{
    public function checkoutSuccess(Request $request)
    {
        $sessionId = $request->query('session_id');
        if (!$sessionId) abort(422, 'session_id is required.');

        $session = Cashier::stripe()->checkout->sessions->retrieve($sessionId);

        if (($session->payment_status ?? null) !== 'paid') {
            return response()->json(['message' => 'Payment not completed.'], 422);
        }

        $orderId = $session->metadata->order_id ?? null;
        if (!$orderId) abort(422, 'Missing order_id metadata.');

        $order = Order::findOrFail((int) $orderId);

        // Update payment + order
        Payment::where('order_id', $order->id)
            ->where('payment_method', 'stripe')
            ->update([
                'status' => 'paid',
                'transaction_id' => $session->payment_intent ?? $session->id,
            ]);

        $order->update([
            'status' => 'paid',
            'payment_status' => 'paid',
        ]);

        $order->load(['items', 'payment']);

        return response()->json([
            'message' => 'Payment confirmed.',
            'order' => $order,
        ]);
    }
}