<?php

use App\Http\Controllers\ShopifyAuthController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

// API version Shopify
const SHOPIFY_API_VERSION = '2025-07';
Route::get('/', function () {
    $state = Str::random(32);
    Session::put('shopify_oauth_state', $state);
    $sessionState = Session::get('shopify_oauth_state');
    dd($sessionState);
});


Route::get('/auth', [ShopifyAuthController::class, 'install']);
Route::get('/auth/callback', [ShopifyAuthController::class, 'callback']);
// Route::group(['prefix' => 'webhook'], function () {
//     Route::get('', [WebhookController::class, 'listWebhooks'])->name('api.list.webhooks');
//     Route::get('/register', [WebhookController::class, 'handleRegisterWebhook'])->name('api.register.webhook');
//     Route::get('/remove', [WebhookController::class, 'handleRemoveWebhook'])->name('api.remove.webhook');
//     Route::post('/uninstall', function (Request $request) {
//         // Log toàn bộ nội dung của request ngay lập tức
//         Log::info('Webhook uninstall request received.');
//         Log::info('Headers: ' . json_encode($request->headers->all()));
//         Log::info('Body: ' . $request->getContent());

//         // Trả về một phản hồi để Shopify biết request đã được xử lý
//         return response()->json(['status' => 'ok']);
//     })->name('webhook.uninstall');


//     // Route::post('/uninstall', [WebhookController::class, 'handleUninstall'])->name('webhook.uninstall');
//     Route::post('/store/update', [WebhookController::class, 'handleStoreUpdate'])->name('webhook.store.update');
//     Route::post('/theme/publish', [WebhookController::class, 'handleThemePublish'])->name('webhook.theme.publish');
//     Route::post('/theme/update', [WebhookController::class, 'handleThemeUpdate'])->name('webhook.theme.update');
// });




// /**
//  * Route chính của ứng dụng.
//  * Kiểm tra xem session Shopify có tồn tại không.
//  * Nếu không, chuyển hướng đến luồng xác thực.
//  * Nếu có, hiển thị view chính cho React.
//  */
// Route::get('/', function (Request $request) {
//     if (!Session::has('shopify_session_token')) {
//         return redirect()->to('/auth?shop=' . $request->get('shop'));
//     }
//     $shop = Session::get('shopify_shop');
//     $host = base64_encode($shop . '/admin');

//     return view('app', [
//         'shop' => $shop,
//         'host' => $host,
//         'apiKey' => env('SHOPIFY_API_KEY'),
//     ]);
// });

// /**
//  * Route xác thực OAuth.
//  * Tạo URL ủy quyền và chuyển hướng người dùng.
//  */
// Route::get('/auth', function (Request $request) {
//     $shop = $request->get('shop');
//     if (!$shop) {
//         return response('Vui lòng cung cấp tên cửa hàng.', 400);
//     }

//     // Tạo một state token để ngăn chặn tấn công CSRF
//     $state = bin2hex(random_bytes(20));
//     Session::put('shopify_oauth_state', $state);

//     $scopes = env('SHOPIFY_SCOPES');
//     $redirectUri = env('SHOPIFY_APP_URL') . '/auth/callback';

//     $authUrl = "https://$shop/admin/oauth/authorize?" . http_build_query([
//         'client_id' => env('SHOPIFY_API_KEY'),
//         'scope' => $scopes,
//         'redirect_uri' => $redirectUri,
//         'state' => $state,
//         'grant_options[]' => 'per-user'
//     ]);

//     return redirect()->to($authUrl);
// });

// /**
//  * Route callback sau khi người dùng đã ủy quyền.
//  * Trao đổi mã code để lấy access token.
//  */
// Route::get('/auth/callback', function (Request $request) {
//     // 1. Xác thực state token
//     $sessionState = Session::get('shopify_oauth_state');
//     if (!$sessionState || $sessionState !== $request->get('state')) {
//         return response('Xác thực thất bại: State token không hợp lệ.', 403);
//     }

//     $shop = $request->get('shop');
//     $code = $request->get('code');

//     // 2. Trao đổi mã code để lấy access token
//     try {
//         $response = Http::post("https://$shop/admin/oauth/access_token", [
//             'client_id' => env('SHOPIFY_API_KEY'),
//             'client_secret' => env('SHOPIFY_API_SECRET'),
//             'code' => $code,
//         ]);

//         if ($response->failed()) {
//             return response('Lỗi khi lấy access token từ Shopify.', 500);
//         }

//         $body = $response->json();
//         $accessToken = $body['access_token'];
//         info('Shopify access token retrieved successfullyyyyyyyyyy: ' . $accessToken);

//         // 3. Lưu token và tên cửa hàng vào session
//         Session::put('shopify_shop', $shop);
//         Session::put('shopify_session_token', $accessToken);
//     } catch (\Exception $e) {
//         return response('Lỗi: ' . $e->getMessage(), 500);
//     }

//     // Chuyển hướng về trang chính của ứng dụng
//     return redirect()->to(env('SHOPIFY_APP_URL') . '/?shop=' . $shop);
// });

// /**
//  * API Endpoint để frontend React gọi lấy dữ liệu.
//  * Sử dụng access token đã lưu để gọi Shopify Admin API.
//  */
// Route::get('/api/products', function (Request $request) {
//     // 1. Kiểm tra session
//     $shop = Session::get('shopify_shop');
//     $accessToken = Session::get('shopify_session_token');

//     if (!$shop || !$accessToken) {
//         return response()->json(['error' => 'Unauthorized: Không có phiên Shopify hợp lệ.'], 401);
//     }

//     // 2. Gọi Shopify Admin API bằng Laravel Http client
//     try {
//         $response = Http::withHeaders([
//             'X-Shopify-Access-Token' => $accessToken,
//             'Content-Type' => 'application/json',
//         ])->get("https://$shop/admin/api/" . SHOPIFY_API_VERSION . '/products.json');

//         if ($response->failed()) {
//             return response()->json(['error' => 'Lỗi từ Shopify API.'], 500);
//         }

//         return response()->json($response->json());
//     } catch (\Exception $e) {
//         return response()->json(['error' => 'Lỗi server: ' . $e->getMessage()], 500);
//     }
// });
