<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;

class StripeWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');

        try {
            $event = Webhook::constructEvent(
                $payload,
                $sigHeader,
                config('services.stripe.webhook.secret')
            );
        } catch (SignatureVerificationException $e) {
            return response()->json(['error' => 'Invalid signature'], 400);
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Invalid payload'], 400);
        }

        if ($event->type === 'checkout.session.completed') {
            $session = $event->data->object;

            $orderId = $session->metadata->order_id ?? null;
            if ($orderId) {
                $order = Order::find((int) $orderId);
                if ($order) {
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
                }
            }
        }

        return response()->json(['received' => true]);
    }
}