<?php

namespace App\Http\Controllers\API;

use App\Brain\Vault;
use App\Http\Controllers\Controller;
use App\Services\MetaCapiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TrackingController extends Controller
{
    /**
     * Unified Mobile App & Web PWA Telemetry Endpoint (`POST /api/tracking/event`).
     * Receives events from onlinepuja-customer, onlinepuja-astrologer, and onlinepuja-manager,
     * normalizes them, and forwards to Meta Conversions API (and GA4 MP if configured).
     */
    public function track(Request $request, MetaCapiService $capi)
    {
        try {
            $rawEvent = trim((string) $request->input('event_name', 'app_event'));
            if ($rawEvent === '') {
                return response()->json(['ok' => false, 'error' => 'event_name required'], 422);
            }

            $app = (string) $request->input('app', 'customer');
            $platform = strtolower((string) $request->input('platform', 'android'));
            $actionSource = ($platform === 'web') ? 'website' : 'app';

            // Resolve authenticated or passed user metadata safely
            $user = Auth::guard('api')->user();
            $email = $request->input('email') ?: ($user->email ?? null);
            $phone = $request->input('phone') ?: ($user->contactNo ?? null);
            $userId = $request->input('user_id') ?: ($user->id ?? null);

            $eventId = (string) ($request->input('event_id') ?: ('op_' . $app . '_' . time() . '_' . rand(1000, 9999)));

            $metaMap = [
                'sign_up' => 'CompleteRegistration',
                'complete_registration' => 'CompleteRegistration',
                'login' => 'CompleteRegistration',
                'generate_lead' => 'Lead',
                'lead' => 'Lead',
                'begin_checkout' => 'InitiateCheckout',
                'add_payment_info' => 'InitiateCheckout',
                'initiate_checkout' => 'InitiateCheckout',
                'purchase' => 'Purchase',
                'in_app_purchase' => 'Purchase',
                'view_item' => 'ViewContent',
                'view_content' => 'ViewContent',
                'app_open' => 'PageView',
                'screen_view' => 'PageView',
            ];

            $normalizedKey = strtolower($rawEvent);
            $metaEventName = $metaMap[$normalizedKey] ?? null;

            $customData = [
                'content_name' => (string) ($request->input('content_name') ?: $request->input('screen_name') ?: $rawEvent),
                'content_category' => (string) ($request->input('content_category') ?: $app),
                'currency' => (string) ($request->input('currency') ?: 'INR'),
            ];
            if ($request->filled('value')) {
                $customData['value'] = (float) $request->input('value');
            }
            if ($request->filled('screen_name')) {
                $customData['screen_name'] = (string) $request->input('screen_name');
            }

            $capiResult = null;
            // Forward conversion & key lifecycle events to Meta CAPI (skip noisy generic screen views unless PageView)
            if ($metaEventName !== null && $normalizedKey !== 'screen_view') {
                $capiResult = $capi->sendEvent(
                    $metaEventName,
                    [
                        'email' => $email,
                        'phone' => $phone,
                        'external_id' => $userId ? "{$app}_{$userId}" : null,
                        'ip' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                    ],
                    $customData,
                    $eventId,
                    $actionSource,
                    $request->input('source_url') ?: 'https://onlinepuja.live/manager/'
                );
            }

            // Optional server-side GA4 Measurement Protocol (useful for PWA / fallback)
            $ga4Secret = Vault::get('ga4_api_secret');
            $ga4Id = Vault::get('ga4_measurement_id', 'G-7T63JY1D93');
            if (!empty($ga4Secret) && !empty($ga4Id)) {
                $clientId = (string) ($request->input('client_id') ?: ($userId ? "op_u_{$userId}" : 'op_anon_' . substr(md5((string) $request->ip()), 0, 12)));
                Http::timeout(3)->post("https://www.google-analytics.com/mp/collect?measurement_id={$ga4Id}&api_secret={$ga4Secret}", [
                    'client_id' => $clientId,
                    'user_id' => $userId ? (string) $userId : null,
                    'events' => [[
                        'name' => preg_replace('/[^a-zA-Z0-9_]/', '_', $normalizedKey),
                        'params' => array_filter([
                            'app_name' => $app,
                            'platform' => $platform,
                            'screen_name' => $request->input('screen_name'),
                            'content_name' => $request->input('content_name'),
                            'value' => $request->filled('value') ? (float) $request->input('value') : null,
                            'currency' => $request->filled('value') ? ($customData['currency']) : null,
                            'event_id' => $eventId,
                        ], fn ($v) => $v !== null && $v !== ''),
                    ]],
                ]);
            }

            return response()->json([
                'ok' => true,
                'event_id' => $eventId,
                'meta_dispatched' => $capiResult !== null ? ($capiResult['ok'] ?? false) : false,
            ]);
        } catch (\Throwable $e) {
            Log::warning('TrackingController::track failed non-fatally: ' . $e->getMessage());
            return response()->json(['ok' => false], 200);
        }
    }
}
