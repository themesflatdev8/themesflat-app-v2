<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;

class DashboardController extends Controller
{
    /**
     * Trả về view cho ứng dụng React.
     */
    public function index()
    {
        $shop = Session::get('shop');
        $apiKey = env('SHOPIFY_API_KEY');
        $host = request('host');

        return view('dashboard.app', [
            'shopDomain' => $shop,
            'apiKey'     => $apiKey,
            'host'       => $host,
        ]);
    }

    /**
     * Một ví dụ về API endpoint được bảo vệ.
     * Chú ý: Backend sẽ sử dụng access_token từ session để gọi API Shopify.
     */
    public function getProducts(Request $request)
    {
        $shop = Session::get('shop');
        $accessToken = Session::get('access_token');
        $version = env('SHOPIFY_API_VERSION', '2023-07');

        try {
            $response = Http::withHeaders([
                'X-Shopify-Access-Token' => $accessToken,
            ])->get("https://{$shop}/admin/api/{$version}/products.json");

            if ($response->failed()) {
                throw new \Exception('Lỗi khi gọi API Shopify: ' . $response->body());
            }

            $products = $response->json()['products'] ?? [];

            return response()->json([
                'success' => true,
                'data'    => $products
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
