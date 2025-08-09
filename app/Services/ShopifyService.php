<?php

namespace App\Services;

use App\Models\Shop;
use App\Repositories\ShopRepository;
use Illuminate\Support\Facades\Http;
use GuzzleHttp\Client;

class ShopifyService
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

    public function setShopifyHeader($shopifyDomain, $accessToken)
    {
        $this->shopifyDomain = $shopifyDomain;
        $this->accessToken = $accessToken;
    }

    public function getInstallUrl(string $shop)
    {
        $state = bin2hex(random_bytes(12));
        session(['shopify_oauth_state' => $state]);

        $query = http_build_query([
            'client_id'     => $this->apiKey,
            'scope'         => $this->scopes,
            'redirect_uri'  => $this->redirectUri,
            'state'         => $state,
        ]);

        return "https://{$shop}/admin/oauth/authorize?" . $query;
    }

    public function getAccessToken(string $shop, string $code, string $state)
    {
        if ($state !== session('shopify_oauth_state')) {
            throw new \Exception('Invalid OAuth state');
        }

        $response = Http::post("https://{$shop}/admin/oauth/access_token", [
            'client_id'     => $this->apiKey,
            'client_secret' => $this->apiSecret,
            'code'          => $code,
        ]);

        if ($response->failed()) {
            throw new \Exception('Failed to get access token');
        }

        $data = $response->json();
        $accessToken = $data['access_token'] ?? null;

        if (!$accessToken) {
            throw new \Exception('Access token not found in response');
        }

        $this->shopRepo->updateOrCreate([
            'shopify_domain' => $shop,
            'access_token'   => $accessToken,
            'updated_at'     => now(),
            'created_at'     => now(),
        ]);

        return $accessToken;
    }

    /**
     * @param string $url
     * @param array $data
     * @return mixed
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function post(string $url, array $data = [])
    {
        $client = new Client();
        $uri = sprintf("https://%s/admin/api/%s/%s", $this->shopifyDomain, config('shopify.api_version'), $url);
        $response = $client->request(
            'POST',
            $uri,
            [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'X-Shopify-Access-Token' => $this->accessToken,
                ],
                'body' => json_encode($data),
            ]
        );

        return json_decode($response->getBody()->getContents());
    }


    public function get($url, array $data = [], $responseType = 'content')
    {
        $client = new Client();

        $response = $client->request(
            'GET',
            "https://$this->shopifyDomain/admin/api/" . config('shopify.api_version') . "/$url",
            [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'X-Shopify-Access-Token' => $this->accessToken,
                ],
                'query' => $data,
            ]
        );

        if ($responseType == 'content') {
            return json_decode($response->getBody()->getContents());
        } else {
            return $response;
        }
    }
}
