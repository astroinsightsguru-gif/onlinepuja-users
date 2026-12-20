<?php

namespace App\Social\Publishers;

use App\Brain\Vault;
use App\Social\Contracts\SocialPublisher;
use App\Social\SocialPostPayload;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * Google Business Profile (formerly Google My Business / GMB) publisher.
 * Connects via Google OAuth 2.0 (`business.manage` scope) and publishes
 * Local Posts (Updates / Puja Booking CTAs) directly to verified locations.
 */
class GoogleBusinessPublisher implements SocialPublisher
{
    protected const SCOPES = 'https://www.googleapis.com/auth/business.manage';

    public function platform(): string
    {
        return 'gmb';
    }

    public function label(): string
    {
        return 'Google Business Profile';
    }

    protected function oauthCredentials(): array
    {
        $c = Vault::socialCredentials();
        $clientId = Vault::get('google_business_client_id') ?: ($c['youtube_client_id'] ?? '');
        $clientSecret = Vault::get('google_business_client_secret') ?: ($c['youtube_client_secret'] ?? '');

        return [$clientId, $clientSecret];
    }

    public function isAppConfigured(): bool
    {
        [$clientId, $clientSecret] = $this->oauthCredentials();

        return $clientId !== '' && $clientSecret !== '';
    }

    public function authorizeUrl(string $state, string $redirectUri): string
    {
        [$clientId] = $this->oauthCredentials();

        $q = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => self::SCOPES,
            'access_type' => 'offline',
            'prompt' => 'select_account consent',
            'state' => $state,
        ]);

        return "https://accounts.google.com/o/oauth2/v2/auth?{$q}";
    }

    public function handleCallback(string $code, string $redirectUri, string $state): array
    {
        $fail = fn (string $e) => ['ok' => false, 'accounts' => [], 'error' => $e];
        [$clientId, $clientSecret] = $this->oauthCredentials();

        try {
            $res = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'code' => $code,
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'redirect_uri' => $redirectUri,
                'grant_type' => 'authorization_code',
            ]);
        } catch (\Throwable $e) {
            return $fail('Token exchange failed: ' . $e->getMessage());
        }

        if ($res->failed() || ! $res->json('access_token')) {
            return $fail('Token exchange rejected: ' . substr($res->body(), 0, 300));
        }

        $token = $res->json('access_token');
        $refresh = $res->json('refresh_token');

        if (! $refresh) {
            return $fail('Google did not return a refresh token. Revoke this app at myaccount.google.com/permissions and reconnect.');
        }

        try {
            $acctRes = Http::withToken($token)->timeout(15)
                ->get('https://mybusinessaccountmanagement.googleapis.com/v1/accounts');
        } catch (\Throwable $e) {
            return $fail('Connected to Google, but failed to fetch Business Profile accounts: ' . $e->getMessage());
        }

        if ($acctRes->failed()) {
            return $fail('Google Business Profile API error (ensure My Business Account Management & Business Information APIs are enabled in Google Cloud): ' . substr($acctRes->body(), 0, 300));
        }

        $gbpAccounts = $acctRes->json('accounts') ?? [];
        if (empty($gbpAccounts)) {
            return $fail('No Google Business Profile accounts found for this Google login.');
        }

        $expiresAt = $res->json('expires_in') ? Carbon::now()->addSeconds((int) $res->json('expires_in')) : null;
        $discovered = [];

        foreach ($gbpAccounts as $acct) {
            $acctName = $acct['name'] ?? ''; // e.g. accounts/123456
            if ($acctName === '') {
                continue;
            }

            try {
                $locRes = Http::withToken($token)->timeout(15)->get(
                    "https://mybusinessbusinessinformation.googleapis.com/v1/{$acctName}/locations",
                    ['readMask' => 'name,title,storefrontAddress,websiteUri,metadata', 'pageSize' => 50]
                );
            } catch (\Throwable $e) {
                continue;
            }

            if ($locRes->failed()) {
                continue;
            }

            foreach (($locRes->json('locations') ?? []) as $loc) {
                $locName = $loc['name'] ?? ''; // e.g. locations/987654
                if ($locName === '') {
                    continue;
                }
                $fullLocationId = str_starts_with($locName, 'accounts/') ? $locName : "{$acctName}/{$locName}";
                $title = $loc['title'] ?? ($acct['accountName'] ?? $fullLocationId);

                $discovered[] = [
                    'external_id' => $fullLocationId,
                    'label' => $title,
                    'access_token' => $token,
                    'refresh_token' => $refresh,
                    'expires_at' => $expiresAt,
                    'scopes' => [self::SCOPES],
                    'meta' => [
                        'account_name' => $acct['accountName'] ?? $acctName,
                        'website_uri' => $loc['websiteUri'] ?? null,
                        'maps_uri' => $loc['metadata']['mapsUri'] ?? null,
                    ],
                ];
            }
        }

        if (empty($discovered)) {
            return $fail('Google Business account found, but no Business Locations are listed/accessible under it.');
        }

        return [
            'ok' => true,
            'accounts' => $discovered,
            'error' => '',
        ];
    }

    public function refresh(object $account): ?array
    {
        if (empty($account->refresh_token)) {
            return null;
        }

        [$clientId, $clientSecret] = $this->oauthCredentials();

        try {
            $res = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'refresh_token' => $account->refresh_token,
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'grant_type' => 'refresh_token',
            ]);
        } catch (\Throwable $e) {
            return null;
        }

        if ($res->failed() || ! $res->json('access_token')) {
            return null;
        }

        return [
            'access_token' => $res->json('access_token'),
            'refresh_token' => $account->refresh_token,
            'expires_at' => $res->json('expires_in') ? Carbon::now()->addSeconds((int) $res->json('expires_in')) : null,
        ];
    }

    public function publish(object $account, SocialPostPayload $payload): array
    {
        $fail = fn (string $e) => ['ok' => false, 'remote_id' => null, 'permalink' => null, 'error' => $e];

        $summary = trim($payload->fullText(1450));
        if ($summary === '') {
            return $fail('Google Business Profile post requires non-empty text.');
        }

        $body = [
            'languageCode' => 'en',
            'summary' => $summary,
            'topicType' => 'STANDARD',
            'callToAction' => [
                'actionType' => 'BOOK',
                'url' => $payload->linkUrl ?: 'https://onlinepuja.live',
            ],
        ];

        if (! $payload->isVideo && ! empty($payload->mediaUrl) && str_starts_with($payload->mediaUrl, 'http')) {
            $body['media'] = [[
                'mediaFormat' => 'PHOTO',
                'sourceUrl' => $payload->mediaUrl,
            ]];
        }

        try {
            $res = Http::withToken($account->access_token)
                ->timeout(20)
                ->asJson()
                ->post("https://mybusiness.googleapis.com/v4/{$account->external_id}/localPosts", $body);
        } catch (\Throwable $e) {
            return $fail('GMB publish request failed: ' . $e->getMessage());
        }

        if ($res->failed()) {
            return $fail('GMB API HTTP ' . $res->status() . ': ' . substr($res->body(), 0, 300));
        }

        return [
            'ok' => true,
            'remote_id' => $res->json('name'),
            'permalink' => $res->json('searchUrl') ?? ($account->meta['maps_uri'] ?? 'https://business.google.com'),
            'error' => '',
        ];
    }

    public function metrics(object $account, string $remoteId): array
    {
        return ['ok' => true, 'reach' => null, 'likes' => null, 'comments' => null, 'shares' => null, 'error' => ''];
    }
}
