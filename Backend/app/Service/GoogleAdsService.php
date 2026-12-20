<?php

namespace App\Service;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

/**
 * Lightweight Google Ads API Service using Guzzle.
 */
class GoogleAdsService
{
    protected $client;
    protected $baseUrl = 'https://googleads.googleapis.com/v17';

    public function __construct()
    {
        $this->client = new Client([
            'base_uri' => $this->baseUrl,
            'headers' => [
                'Authorization' => 'Bearer ' . $this->getAccessToken(),
                'Content-Type' => 'application/json',
            ],
            'http_errors' => false,
        ]);
    }

    protected function getAccessToken()
    {
        return Cache::remember('google_ads_access_token', 3300, function () {
            $vault = app(\App\Brain\Vault::class);
            $credsPath = $vault->get('google_ads_service_account_path');
            
            if (!$credsPath || !file_exists($credsPath)) {
                return env('GOOGLE_ADS_ACCESS_TOKEN');
            }

            $json = json_decode(file_get_contents($credsPath), true);
            // Ensure private key has actual newlines (not escaped \\n)
            $json['private_key'] = str_replace('\\n', "\n", $json['private_key']);
            
            $header = ['typ' => 'JWT', 'alg' => 'RS256'];
            $now = time();
            $payload = [
                'iss' => $json['client_email'],
                'scope' => 'https://www.googleapis.com/auth/adwords',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ];

            $base64UrlHeader = rtrim(strtr(base64_encode(json_encode($header)), '+/', '-_'), '=');
            $base64UrlPayload = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
            $signature = '';
            
            $privateKey = openssl_pkey_get_private($json['private_key']);
            if (!$privateKey) {
                Log::error('Google Ads: Could not load private key. Error: ' . openssl_error_string());
                return null;
            }
            openssl_sign($base64UrlHeader . '.' . $base64UrlPayload, $signature, $privateKey, 'SHA256');
            $base64UrlSignature = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

            $jwt = $base64UrlHeader . '.' . $base64UrlPayload . '.' . $base64UrlSignature;

            $tokenClient = new Client();
            $response = $tokenClient->post('https://oauth2.googleapis.com/token', [
                'form_params' => [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ],
            ]);

            $tokenData = json_decode($response->getBody(), true);
            return $tokenData['access_token'] ?? null;
        });
    }

    public function getCampaigns($customerId)
    {
        try {
            $query = "SELECT campaign.id, campaign.name, campaign.status, campaign.advertising_channel_type, metrics.impressions, metrics.clicks, metrics.cost_micros, metrics.conversions FROM campaign WHERE campaign.status != 'REMOVED'";
            
            $response = $this->client->post("/customers/{$customerId}/googleAds:search", [
                'json' => ['query' => $query]
            ]);

            $data = json_decode($response->getBody(), true);
            
            if ($response->getStatusCode() !== 200) {
                Log::error('Google Ads API Error Status: ' . $response->getStatusCode() . ' Body: ' . $response->getBody());
                return ['error' => 'API returned status ' . $response->getStatusCode(), 'body' => $data];
            }

            if (isset($data['error'])) {
                Log::error('Google Ads API Error: ' . $data['error']['message']);
                return ['error' => $data['error']['message']];
            }

            return $data['results'] ?? [];
        } catch (\Exception $e) {
            Log::error('Google Ads Fetch Error: ' . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    public function reportConversion($customerId, array $conversionData)
    {
        try {
            $response = $this->client->post("/customers/{$customerId}:uploadClickConversions", [
                'json' => $conversionData
            ]);
            return json_decode($response->getBody(), true);
        } catch (\Exception $e) {
            Log::error('Google Ads Conversion Error: ' . $e->getMessage());
            return null;
        }
    }
}
