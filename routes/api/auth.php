<?php

use App\Http\Controllers\ShopifyAuthController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

// API version Shopify
Route::get('/', function () {
    $state = Str::random(32);
    Session::put('shopify_oauth_state', $state);
    $sessionState = Session::get('shopify_oauth_state');
    dd($sessionState);
});
Route::group(['prefix' => 'auth'], function () {
    Route::get('/', [ShopifyAuthController::class, 'install']);
    Route::get('/callback', [ShopifyAuthController::class, 'callback']);
});
