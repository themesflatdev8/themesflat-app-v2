<?php

use App\Http\Controllers\AuthController;
use Shopify\Clients\OAuth;
use Shopify\Utils;
use Illuminate\Support\Facades\Redirect;
use App\Http\Controllers\ShopifyAuthController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

// Route::group(['namespace' => 'App\Http\Controllers\API', 'prefix' => 'api'], function () {

foreach (glob(__DIR__ . "/api/*.php") as $filename) {
    require $filename;
}
