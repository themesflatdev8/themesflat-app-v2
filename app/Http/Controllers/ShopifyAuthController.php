<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Services\AuthService;
use App\Services\ShopifyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class ShopifyAuthController extends Controller
{
    /**
     * Bắt đầu luồng cài đặt ứng dụng.
     * Chuyển hướng người dùng đến trang ủy quyền của Shopify.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\Response|string
     */
    public function install(Request $request)
    {
        $apiKey = env('SHOPIFY_API_KEY');
        $scopes = config('shopify.scope');
        $redirectUri = env('SHOPIFY_API_REDIRECT_URI', env('APP_URL') . '/auth/callback');
        $shop = $request->input('shop');

        if (!$shop) {
            return "Thiếu tham số 'shop'. Vui lòng truy cập qua URL Shopify.";
        }

        // Tạo một state ngẫu nhiên để chống tấn công CSRF.
        $state = Str::random(32);
        Session::put('shopify_oauth_state', $state);
        Session::put('shop', $shop);

        // Xây dựng URL ủy quyền của Shopify để lấy offline token.
        $query = http_build_query([
            'client_id'    => $apiKey,
            'scope'        => $scopes,
            'redirect_uri' => $redirectUri,
            'state'        => $state,
        ]);

        $installUrl = "https://{$shop}/admin/oauth/authorize?" . $query;
        return Redirect::to($installUrl);
    }

    /**
     * Xử lý callback từ Shopify sau khi người dùng ủy quyền.
     * Xác thực HMAC, state và đổi code lấy access token.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\Response|string
     */
    public function callback(Request $request)
    {
        $data = $request->all();
        $apiSecret = config('shopify.api_secret');
        if (!$this->verifyHmac($request, $apiSecret)) {
            return "Lỗi bảo mật: HMAC không hợp lệ.";
        }
        // Gửi yêu cầu POST đến Shopify để đổi code lấy access token.
        $authService = app(AuthService::class);
        $authService->callBack($data);




        // Chuyển hướng người dùng đến dashboard của ứng dụng sau khi cài đặt thành công.
        return redirect(env('FRONTEND_URL', 'localhost:3001'));
    }

    /**
     * Hàm kiểm tra HMAC.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $apiSecret
     * @return bool
     */
    protected function verifyHmac($data, $apiSecret)
    {
        $hmac = $data->get('hmac');
        $data = $data->except('hmac');
        ksort($data);

        $queryString = http_build_query($data);

        $calculatedHmac = hash_hmac('sha256', $queryString, $apiSecret);

        return hash_equals($hmac, $calculatedHmac);
    }
}
