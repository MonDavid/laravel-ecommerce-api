<?php

use App\Http\Controllers\Api\ApiCartController;
use App\Http\Controllers\Api\ApiCartValidationController;
use App\Http\Controllers\Api\ApiCategoryController;
use App\Http\Controllers\Api\ApiFavoriteController;
use App\Http\Controllers\Api\ApiMeController;
use App\Http\Controllers\Api\ApiOrderController;
use App\Http\Controllers\Api\ApiProductController;
use App\Http\Controllers\Api\StripeController;
use App\Http\Controllers\Api\StripeWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    return $request->user();
});


Route::middleware('auth:sanctum')->group(function () {

    // Cart
    Route::get('/cart', [ApiCartController::class, 'show']);
    Route::post('/cart/items', [ApiCartController::class, 'addItem']);
    Route::patch('/cart/items/{cartItem}', [ApiCartController::class, 'updateItem']);
    Route::delete('/cart/items/{cartItem}', [ApiCartController::class, 'removeItem']);
    Route::delete('/cart/clear', [ApiCartController::class, 'clear']);

    // Favorites
    Route::get('/favorites', [ApiFavoriteController::class, 'index']);
    Route::post('/favorites', [ApiFavoriteController::class, 'toggle']); // add/remove
    Route::delete('/favorites/{productId}', [ApiFavoriteController::class, 'remove']); // explicit

    // order
    Route::get('/orders', [ApiOrderController::class, 'index']);
    Route::post('/orders/from-cart', [ApiOrderController::class, 'storeFromCart']);
    Route::get('/orders/{order}', [ApiOrderController::class, 'show']);

    // Checkout (create order) cash | stripe
    Route::post('/orders', [ApiOrderController::class, 'store']);

    Route::get('/stripe/checkout-success', [StripeController::class, 'checkoutSuccess']);

    // Optional
    Route::post('/orders/{order}/cancel', [ApiOrderController::class, 'cancel']);

    // me
    Route::get('/me', [ApiMeController::class, 'show']);
    Route::patch('/me', [ApiMeController::class, 'update']);

    Route::post('/cart/validate', [ApiCartValidationController::class, 'validateCart']);
});

Route::get('/products', [ApiProductController::class, 'index']);
Route::get('/products/{product:slug}', [ApiProductController::class, 'show']); // by slug
Route::get('/products/trending', [ApiProductController::class, 'trending']);
Route::get('/products/best-sellers', [ApiProductController::class, 'bestSellers']);
Route::get('/products/{product:slug}', [ApiProductController::class, 'show']);
Route::get('/products/{product:slug}/related', [ApiProductController::class, 'related']);

// Public
Route::get('/categories', [ApiCategoryController::class, 'index']);

// Stripe webhook (no auth)
Route::post('/webhooks/stripe', [StripeWebhookController::class, 'handle']);