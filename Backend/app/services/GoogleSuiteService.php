<?php

namespace App\Services;

use App\Brain\Vault;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/** Server-side Google OAuth tokens and reporting clients for Growth OS. */
class GoogleSuiteService
{
    public const PROVIDERS = [
        'tag_manager' => ['label' => 'Google Tag Manager', 'scope' => 'https://www.googleapis.com/auth/tagmanager.readonly'],
        'google_ads' => ['label' => 'Google Ads', 'scope' => 'https://www.googleapis.com/auth/adwords'],
        'ga4' => ['label' => 'Google Analytics 4', 'scope' => 'https://www.googleapis.com/auth/analytics.readonly'],
        'search_console' => ['label' => 'Search Console', 'scope' => 'https://www.googleapis.com/auth/webmasters.readonly'],
        'drive' => ['label' => 'Google Drive', 'scope' => 'https://www.googleapis.com/auth/drive.file'],
        'gmail' => ['label' => 'Gmail', 'scope' => 'https://www.googleapis.com/auth/gmail.metadata'],
    ];

    public function configured(): bool
    {
        return Vault::get('google_oauth_client_id') !== '' && Vault::get('google_oauth_client_secret') !== '';
    }

    public function connections(): array
    {
        return collect(self::PROVIDERS)->map(function ($definition, $provider) {
            $row = DB::table('google_suite_connections')->where('provider', $provider)->first();
            return [
                'provider' => $provider,
                'label' => $definition['label'],
                'connected' => (bool) ($row && $row->status === 'connected' && $row->refresh_token_enc),
                'email' => $row?->google_email,
                'status' => $row?->status ?? 'not_connected',
                'updated_at' => $row?->updated_at,
            ];
        })->values()->all();
    }

    public function authorizationUrl(string $provider, string $redirectUri, string $state, string $codeChallenge): string
    {
        $scopes = ['openid', 'email', 'profile', self::PROVIDERS[$provider]['scope']];
        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => Vault::get('google_oauth_client_id'),
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => implode(' ', $scopes),
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => $provider === 'tag_manager' ? 'false' : 'true',
            'login_hint' => 'astroinsights.guru@gmail.com',
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
            'state' => $state,
        ]);
    }

    public function exchangeCode(string $code, string $redirectUri, string $codeVerifier): array
    {
        $response = Http::asForm()->timeout(20)->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => Vault::get('google_oauth_client_id'),
            'client_secret' => Vault::get('google_oauth_client_secret'),
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
            'code_verifier' => $codeVerifier,
        ]);
        if ($response->failed()) {
            throw new \RuntimeException('Google token exchange failed (HTTP '.$response->status().').');
        }
        $tokens = (array) $response->json();
        $identity = Http::withToken($tokens['access_token'] ?? '')->timeout(15)->get('https://openidconnect.googleapis.com/v1/userinfo');
        if ($identity->failed() || empty($identity->json('email')) || $identity->json('email_verified') !== true) {
            throw new \RuntimeException('Google did not return a verified account identity.');
        }
        return [$tokens, (array) $identity->json()];
    }

    public function save(string $provider, array $tokens, array $identity): void
    {
        $existing = DB::table('google_suite_connections')->where('provider', $provider)->first();
        $refresh = $tokens['refresh_token'] ?? ($existing && $existing->refresh_token_enc && $existing->google_email === strtolower((string) $identity['email']) ? Crypt::decryptString($existing->refresh_token_enc) : null);
        if (!$refresh) throw new \RuntimeException('Google did not issue a refresh token. Reconnect and grant offline access.');
        DB::table('google_suite_connections')->updateOrInsert(['provider' => $provider], [
            'google_email' => strtolower((string) $identity['email']),
            'access_token_enc' => isset($tokens['access_token']) ? Crypt::encryptString($tokens['access_token']) : null,
            'refresh_token_enc' => Crypt::encryptString($refresh),
            'expires_at' => now()->addSeconds(max(60, (int) ($tokens['expires_in'] ?? 3600)) - 60),
            'scopes' => $tokens['scope'] ?? null,
            'status' => 'connected', 'updated_at' => now(), 'created_at' => $existing?->created_at ?? now(),
        ]);
    }

    public function disconnect(string $provider): void
    {
        DB::table('google_suite_connections')->where('provider', $provider)->delete();
    }

    public function accessToken(string $provider): string
    {
        $row = DB::table('google_suite_connections')->where('provider', $provider)->where('status', 'connected')->first();
        if (!$row) throw new \RuntimeException('Connect '.$provider.' to view live data.');
        if ($row->access_token_enc && $row->expires_at && now()->lt($row->expires_at)) return Crypt::decryptString($row->access_token_enc);
        $response = Http::asForm()->timeout(20)->post('https://oauth2.googleapis.com/token', [
            'client_id' => Vault::get('google_oauth_client_id'),
            'client_secret' => Vault::get('google_oauth_client_secret'),
            'refresh_token' => Crypt::decryptString($row->refresh_token_enc),
            'grant_type' => 'refresh_token',
        ]);
        if ($response->failed() || !$response->json('access_token')) {
            DB::table('google_suite_connections')->where('provider', $provider)->update(['status' => 'reauthorization_required', 'updated_at' => now()]);
            throw new \RuntimeException('Google connection expired or was revoked. Reconnect the account.');
        }
        $tokens = (array) $response->json();
        DB::table('google_suite_connections')->where('provider', $provider)->update([
            'access_token_enc' => Crypt::encryptString($tokens['access_token']),
            'expires_at' => now()->addSeconds(max(60, (int) ($tokens['expires_in'] ?? 3600)) - 60),
            'updated_at' => now(),
        ]);
        return $tokens['access_token'];
    }

    private function checkAdsAccess(\Illuminate\Http\Client\Response $response): void
    {
        if ($response->status() !== 403) return;
        $error = $response->json('error') ?? $response->json('0.error');
        foreach ($error['details'] ?? [] as $detail) {
            foreach ($detail['errors'] ?? [] as $item) {
                if (($item['errorCode']['authorizationError'] ?? '') === 'CLOUD_PROJECT_NOT_APPROVED_FOR_PRODUCTION') {
                    throw new \RuntimeException('Google Ads HTTP 403 · Cloud project has test access only. Request production access in Google Cloud → Google Ads API → Overview. Reconnecting Google cannot change the access level. Use Google Ads directly for live reports and changes.');
                }
            }
        }
    }

    public function adsCampaigns(string $customerId, string $dateRange = 'LAST_30_DAYS'): array
    {
        $customerId = preg_replace('/\D/', '', $customerId);
        if (strlen($customerId) !== 10) throw new \InvalidArgumentException('Enter the 10-digit Google Ads customer ID.');
        $allowed = ['LAST_7_DAYS', 'LAST_30_DAYS', 'LAST_90_DAYS', 'THIS_MONTH', 'LAST_MONTH'];
        if (!in_array($dateRange, $allowed, true)) $dateRange = 'LAST_30_DAYS';
        $query = "SELECT campaign.id, campaign.name, campaign.status, metrics.impressions, metrics.clicks, metrics.cost_micros, metrics.conversions, metrics.conversions_value, metrics.ctr, metrics.average_cpc FROM campaign WHERE segments.date DURING {$dateRange} ORDER BY metrics.cost_micros DESC";
        $headers = ['Content-Type' => 'application/json'];
        $response = Http::withToken($this->accessToken('google_ads'))
            ->withHeaders($headers)
            ->timeout(35)->post("https://googleads.googleapis.com/v26/customers/{$customerId}/googleAds:searchStream", ['query' => $query]);
        $this->checkAdsAccess($response);
        if ($response->failed()) throw new \RuntimeException('Google Ads API returned HTTP '.$response->status().'. Check Google Cloud API access and the selected Ads account.');
        $items = [];
        foreach ((array) $response->json() as $batch) foreach ((array) ($batch['results'] ?? []) as $item) {
            $campaign = $item['campaign'] ?? []; $metrics = $item['metrics'] ?? [];
            $items[] = [
                'id' => $campaign['id'] ?? '', 'name' => $campaign['name'] ?? 'Campaign', 'status' => $campaign['status'] ?? 'UNKNOWN',
                'impressions' => (int) ($metrics['impressions'] ?? 0), 'clicks' => (int) ($metrics['clicks'] ?? 0),
                'cost' => ((int) ($metrics['costMicros'] ?? 0)) / 1000000,
                'conversions' => (float) ($metrics['conversions'] ?? 0), 'conversion_value' => (float) ($metrics['conversionsValue'] ?? 0),
                'ctr' => (float) ($metrics['ctr'] ?? 0), 'average_cpc' => ((int) ($metrics['averageCpc'] ?? 0)) / 1000000,
            ];
        }
        return $items;
    }

    public function accessibleAdsCustomers(): array
    {
        $headers = [];
        $response = Http::withToken($this->accessToken('google_ads'))
            ->withHeaders($headers)->timeout(20)
            ->get('https://googleads.googleapis.com/v26/customers:listAccessibleCustomers');
        $this->checkAdsAccess($response);
        if ($response->failed()) {
            throw new \RuntimeException('Google Ads account discovery returned HTTP '.$response->status().'. Check API access for the OAuth client’s Google Cloud project.');
        }
        return array_map(static fn ($name) => str_replace('customers/', '', $name), (array) $response->json('resourceNames', []));
    }

    public function changeCampaignStatus(string $customerId, string $campaignId, string $status, bool $validateOnly): array
    {
        if (!preg_match('/^\d{10}$/', $customerId) || !preg_match('/^\d{1,20}$/', $campaignId) || !in_array($status, ['PAUSED', 'ENABLED'], true)) {
            throw new \InvalidArgumentException('Invalid Google Ads campaign change.');
        }
        $response = Http::withToken($this->accessToken('google_ads'))
            ->timeout(30)->post("https://googleads.googleapis.com/v26/customers/{$customerId}/campaigns:mutate", [
                'operations' => [[
                    'update' => ['resourceName' => "customers/{$customerId}/campaigns/{$campaignId}", 'status' => $status],
                    'updateMask' => 'status',
                ]],
                'validateOnly' => $validateOnly,
            ]);
        $this->checkAdsAccess($response);
        if ($response->failed()) {
            throw new \RuntimeException('Google Ads rejected the campaign change (HTTP '.$response->status().'). Check account permissions and campaign status.');
        }
        return (array) $response->json();
    }
}
