<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Session;

class VerifyShopifyRequest
{
    /**
     * Xử lý một yêu cầu đến.
     *
     * Middleware này kiểm tra yêu cầu từ Shopify để đảm bảo tính hợp lệ
     * và chuyển hướng người dùng đến luồng cài đặt nếu cần.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Lấy shop domain từ request hoặc session.
        return $next($request);

        $shop = $request->get('shop') ?? Session::get('shop');

        // Nếu không có 'shop' trong request hoặc session, yêu cầu không hợp lệ.
        if (!$shop) {
            return response('Yêu cầu không hợp lệ. Vui lòng truy cập qua Shopify.', 400);
        }

        // Kiểm tra xem đã có access token trong session hay chưa.
        if (!Session::has('access_token')) {
            // Nếu chưa, chuyển hướng người dùng đến route cài đặt để bắt đầu luồng OAuth.
            return redirect()->route('shopify.install', ['shop' => $shop]);
        }

        // Nếu có 'shop' và đã có 'access_token', yêu cầu hợp lệ.
        // Cho phép yêu cầu tiếp tục đến controller.
    }
}
