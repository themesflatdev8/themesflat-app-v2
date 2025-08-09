<?php

namespace App\Services;

use App\Models\Shop;
use App\Repositories\ShopRepository;
use Illuminate\Support\Facades\Http;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Session;


class AuthService
{
    protected $shopRepo;
    protected $apiKey;
    protected $apiSecret;
    protected $apiVersion;
    protected $scopes;
    protected $redirectUri;
    protected $shopifyDomain;
    protected $accessToken;
    protected $shopifyService;

    public function __construct()
    {
        $this->shopRepo = app(ShopRepository::class);
        $this->apiKey = config('shopify.api_key');
        $this->apiSecret = config('shopify.api_secret');
        $this->apiVersion = config('shopify.api_version', '2023-01');
        $this->scopes = config('shopify.scope');
        $this->redirectUri = config('app.url') . '/auth/callback';
        $this->shopifyService = app(ShopifyService::class);
    }


    public function callBack($data)
    {
        $shop = $data['shop'] ?? null;
        $code = $data['code'] ?? null;
        $state = $data['state'] ?? null;


        $sessionState = Session::get('shopify_oauth_state');

        // Kiểm tra state để chống tấn công CSRF.
        if ($state !== $sessionState) {
            return "Lỗi bảo mật: State không hợp lệ.";
        }

        if (!$shop || !$code) {
            return "Thiếu tham số 'shop' hoặc 'code'.";
        }


        $response = Http::post("https://{$shop}/admin/oauth/access_token", [
            'client_id'     => $this->apiKey,
            'client_secret' => $this->apiSecret,
            'code'          => $code,
        ]);

        if ($response->failed()) {
            return "Lỗi: Không thể lấy access token.";
        }

        $data = $response->json();
        $accessToken = $data['access_token'] ?? null;

        if (!$accessToken) {
            return "Lỗi: Access token không tìm thấy trong phản hồi.";
        }
        // get shopinfo
        $this->shopifyService->setShopifyHeader($shop, $accessToken);
        $shopInfo = $this->shopifyService->get('shop.json')->shop;
        $dataSave = [
            'id' => $shopInfo->id,
            'name' => $shopInfo->name,
            'email' => $shopInfo->email,
            'shopify_domain' => $shop,
            'access_token' => $accessToken,
            'shopify_plan' => $shopInfo->plan_name ?? null,
            'app_status' => true,
            'app_version' => config('app_config.version'),

        ];
        info(json_encode($dataSave));
        $store = $this->shopRepo->findByShopDomain($shop);
        if ($store) {
            $this->shopRepo->updateById($store->id, $dataSave);
        } else {
            $this->shopRepo->create($dataSave);
        }

        //register webhook
        $this->afterInstall($shop, $accessToken);

        // Lưu access_token vào Session.
        Session::put('access_token', $accessToken);
        Session::put('shop', $shop);
        return true;
    }

    private function afterInstall($shop, $accessToken)
    {
        // Register webhook
        $webhookService = app(WebhookService::class);
        $webhookService->handleRegisterWebhook($shop, $accessToken);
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

    private function registerWebhook($shop, $accessToken)
    {
        $shop = config('services.shopify.shop');
        $token = config('services.shopify.access_token');

        $webhooks = config('shopify.webhooks', []);

        $query = <<<GQL
        mutation webhookSubscriptionCreate(\$topic: WebhookSubscriptionTopic!, \$callbackUrl: URL!) {
            webhookSubscriptionCreate(
                topic: \$topic,
                webhookSubscription: { callbackUrl: \$callbackUrl, format: JSON }
            ) {
                userErrors { field message }
                webhookSubscription {
                    id topic
                    endpoint { __typename ... on WebhookHttpEndpoint { callbackUrl } }
                }
            }
        }
        GQL;

        $results = [];

        foreach ($webhooks as $webhook) {
            $res = Http::withHeaders([
                'X-Shopify-Access-Token' => $token,
                'Content-Type' => 'application/json',
            ])->post("https://{$shop}/admin/api/2025-01/graphql.json", [
                'query' => $query,
                'variables' => [
                    'topic' => $webhook['topic'],
                    'callbackUrl' => $webhook['address']
                ]
            ])->json();

            $results[$webhook['topic']] = $res;
        }

        return $results;
    }

    public function handleUninstall($data)
    {
        try {
            $shopRepo = app(ShopRepository::class);
            $storeInfo = $shopRepo->findById($data['id']);
            $dataUpdate = [
                'app_status' => false,
            ];
            info('uninstall appppppppppppppppppppppppppppppp');
            $shopRepo->updateById($storeInfo->id, $dataUpdate);
        } catch (\Exception $e) {
            info('Error finding shop: ' . $e->getMessage());
            return;
        }
        return true;
    }
}
