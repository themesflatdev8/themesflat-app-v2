<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\AuthController;
use Shopify\Clients\OAuth;
use Shopify\Utils;
use Illuminate\Support\Facades\Redirect;
use App\Http\Controllers\ShopifyAuthController;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;


Route::group(['prefix' => 'webhook'], function () {
    Route::get('', [WebhookController::class, 'listWebhooks'])->name('api.list.webhooks');
    Route::get('/register', [WebhookController::class, 'handleRegisterWebhook'])->name('api.register.webhook');
    Route::get('/remove', [WebhookController::class, 'handleRemoveWebhook'])->name('api.remove.webhook');

    Route::post('/uninstall', [WebhookController::class, 'handleUninstall'])->name('webhook.uninstall');
    Route::post('/store/update', [WebhookController::class, 'handleStoreUpdate'])->name('webhook.store.update');
    Route::post('/theme/publish', [WebhookController::class, 'handleThemePublish'])->name('webhook.theme.publish');
    Route::post('/theme/update', [WebhookController::class, 'handleThemeUpdate'])->name('webhook.theme.update');
});
