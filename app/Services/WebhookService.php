<?php

namespace App\Services;

use App\Models\Shop;
use App\Repositories\ShopRepository;
use Illuminate\Support\Facades\Http;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Session;


class WebhookService
{
    protected $shopRepo;
    protected $apiKey;
    protected $apiSecret;
    protected $apiVersion;
    protected $scopes;
    protected $redirectUri;
    protected $shopifyDomain;
    protected $accessToken;

    public function __construct()
    {
        $this->shopRepo = app(ShopRepository::class);
        $this->apiKey = config('shopify.api_key');
        $this->apiSecret = config('shopify.api_secret');
        $this->apiVersion = config('shopify.api_version', '2023-01');
        $this->scopes = config('shopify.scope');
        $this->redirectUri = config('app.url') . '/auth/callback';
    }

    public function listWebhooks($shop, $accessToken)
    {
        $shopInfo = $this->shopRepo->findByShopDomain($shop);
        $accessToken = $shopInfo->access_token;
        $shopifyService = app(ShopifyService::class);
        $shopifyService->setShopifyHeader($shop, $accessToken);
        $shopifyService = app(ShopifyService::class);
        $shopifyService->setShopifyHeader($shop, $accessToken);

        // 1. Query để lấy danh sách webhook ID
        $listQuery = <<<GQL
    {
      webhookSubscriptions(first: 100) {
        edges {
          node {
            id
            topic
            endpoint {
              __typename
              ... on WebhookHttpEndpoint {
                callbackUrl
              }
            }
          }
        }
      }
    }
    GQL;

        $listResponse = $shopifyService->post('graphql.json', [
            'query' => $listQuery
        ], $shop, $accessToken);
        $listWebhooks = data_get($listResponse, 'data.webhookSubscriptions.edges', []);
        return $listWebhooks;
    }


    public function handleRemoveWebhook($shop, $accessToken)
    {
        $shopInfo = $this->shopRepo->findByShopDomain($shop);
        $accessToken = $shopInfo->access_token;
        $shopifyService = app(ShopifyService::class);
        $shopifyService->setShopifyHeader($shop, $accessToken);
        $webhooks = $this->listWebhooks($shop, $accessToken);

        // 2. Mutation xóa webhook
        $deleteQuery = <<<GQL
    mutation webhookSubscriptionDelete(\$id: ID!) {
      webhookSubscriptionDelete(id: \$id) {
        deletedWebhookSubscriptionId
        userErrors {
          field
          message
        }
      }
    }
    GQL;

        $deletedCount = 0;

        foreach ($webhooks as $edge) {
            $webhookId = $edge->node->id;

            $deleteResponse = $shopifyService->post('graphql.json', [
                'query' => $deleteQuery,
                'variables' => [
                    'id' => $webhookId
                ]
            ], $shop, $accessToken);

            if (empty(data_get($deleteResponse, 'body.data.webhookSubscriptionDelete.userErrors'))) {
                $deletedCount++;
            }
        }

        return [
            'message' => "Đã xóa {$deletedCount} webhook",
            'total' => count($webhooks)
        ];
    }

    public function handleRegisterWebhook($shop, $accessToken)
    {
        // Lấy thông tin shop và access token.
        // LƯU Ý: Nếu $accessToken đã được truyền vào, có thể bạn không cần dòng này.
        $shopInfo = $this->shopRepo->findByShopDomain($shop);
        $accessToken = $shopInfo->access_token;
        $shopifyService = app(ShopifyService::class);
        $shopifyService->setShopifyHeader($shop, $accessToken);
        // Danh sách webhooks cần đăng ký.
        $webhooks = config('webhooks', []);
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
            $response = $shopifyService->post('graphql.json', [
                'query' => $query,
                'variables' => [
                    'topic' => $webhook['topic'],
                    'callbackUrl' => route($webhook['route_name'])
                ]
            ], $shop, $accessToken); // Truyền $shop và $accessToken vào service nếu cần thiết
        };
    }
}
