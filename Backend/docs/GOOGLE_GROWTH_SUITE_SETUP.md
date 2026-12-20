# OnlinePuja Google Growth Suite setup

This adds server-side Google OAuth connections and Google Ads, GA4, and Search Console read reports to Growth OS and OnlinePuja Manager. Connections are restricted to `astroinsights.guru@gmail.com`; Google refresh tokens are encrypted with Laravel `APP_KEY`. Google Ads has an AI advisory review over live campaign metrics, but campaign mutations are intentionally disabled; all generated guidance is review-only.

## Required server configuration

Set these values in the encrypted Growth OS vault (never in Flutter or frontend JavaScript):

| Vault key | Purpose |
| --- | --- |
| `google_oauth_client_id` | Google OAuth web client ID |
| `google_oauth_client_secret` | Google OAuth web client secret |
| `google_ads_developer_token` | Token from Google Ads API Center |
| `google_ads_customer_id` | 10 digit customer ID, no dashes |
| `google_ads_currency` | Account currency, normally `INR` |
| `ga4_property_id` | Numeric GA4 property ID |
| `gsc_site_url` | Exact Search Console property, e.g. `https://onlinepuja.live/` or `sc-domain:onlinepuja.live` |

Register this exact redirect URI on the Google OAuth web client:

`https://onlinepuja.live/api/manager/google-suite/callback`

Enable Google Ads API, Google Analytics Data API, Search Console API, Drive API, and Gmail API in the linked Google Cloud project. For the Ads report, the Google account also needs access to the Ads customer and the Google Ads API developer token must be approved for that account's usage level. Select the Ads account's **Read-only** role to keep the reporting connection read-only at the Google account level.

## Deployment steps

1. Configure the server vault keys above and add the redirect URI in Google Cloud Console.
2. Deploy the backend and run the new Laravel migration.
3. Deploy the Manager app update.
4. Open Growth OS → Marketing or Manager → Growth AI Cockpit → Google Suite; connect each product with the requested Google account.
5. Refresh the page after OAuth returns. Ads reporting also requires the customer ID and developer token. GA4 needs the numeric property ID and access granted to the account. Search Console needs that account to have permission on the exact configured property.

Drive and Gmail currently have secure connection cards only. Gmail requests the narrower read-only metadata scope (headers and labels, not message bodies); this is a restricted scope and may require OAuth app verification. No mailbox metadata or content is currently read or displayed. Drive uses `drive.file`, limited to files the app creates or the user explicitly selects; file browsing is not implemented in this slice.

Campaign changes, budget edits, pausing, and publishing are not enabled. The follow-on write workflow needs immutable previews, explicit per-change approval, manager authorization, spend limits, and audit records before it can call mutation methods. Paperclip stays in its existing integration; the Growth Suite links to its live board and the Manager cockpit reads its existing live agent/mission overview.
