<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use App\Services\WebhookService;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    //
    /**
     * Construct
     */
    protected $webhookService;

    public function __construct()
    {
        $this->webhookService = app(WebhookService::class);
    }

    public function listWebhooks(Request $request)
    {
        // Xử lý danh sách webhook ở đây
        $shop = $request->get('shop');
        if (empty($shop)) {
            return response()->json(['message' => 'Shop parameter is required.'], 400);
        }
        $accessToken = $request->get('access_token');
        $result = $this->webhookService->listWebhooks($shop, $accessToken);
        return response()->json(['message' => 'Webhook list retrieved successfully.', 'data' => $result]);
    }

    public function handleRemoveWebhook(Request $request)
    {
        // Xử lý xóa webhook ở đây
        $shop = $request->get('shop');
        $accessToken = $request->get('access_token');
        $this->webhookService->handleRemoveWebhook($shop, $accessToken);
        return response()->json(['message' => 'Webhook removed successfully.']);
    }
    public function handleRegisterWebhook(Request $request)
    {
        // Xử lý đăng ký webhook ở đây
        $shop = $request->get('shop');
        $accessToken = $request->get('access_token');
        $this->webhookService->handleRegisterWebhook($shop, $accessToken);
        return response()->json(['message' => 'Webhook registered successfully.']);
    }

    public function handleUninstall(Request $request)
    {
        // Xử lý sự kiện gỡ cài đặt ở đây
        $authService = app(AuthService::class);
        $authService->handleUninstall($request->all());

        return response()->json(['message' => 'Uninstall event handled successfully.', 'status' => 'success']);
    }
}
