<?php

namespace App\Http\Controllers\API\Manager;

use App\Brain\GoalAchievingEngine;
use App\Brain\KeywordIntelligenceEngine;
use App\Brain\TrafficForecaster;
use App\Brain\Vault;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GrowthIntelligenceController extends Controller
{
    public function __construct(
        protected KeywordIntelligenceEngine $intel,
        protected \App\Service\GoogleAdsService $ads
    ) {}

    /**
     * Get real keyword intelligence and striking-distance opportunities
     */
    public function getKeywordIntel(Request $request): JsonResponse
    {
        $limit = max(10, min(100, (int) $request->query('limit', 25)));
        $cluster = $request->query('cluster');

        $query = DB::table('keywords')
            ->select('id', 'phrase', 'language', 'source', 'est_volume', 'difficulty', 'intent', 'cluster', 'status', 'updated_at')
            ->orderByDesc('est_volume');

        if ($cluster) {
            $query->where('cluster', $cluster);
        }

        $keywords = $query->limit($limit)->get();

        $strikingDistance = $this->intel->getStrikingDistanceKeywords(10);

        $summary = [
            'total_keywords' => DB::table('keywords')->count(),
            'striking_distance_count' => DB::table('keywords')->where('status', 'striking_distance')->count(),
            'total_monthly_volume' => (int) DB::table('keywords')->sum('est_volume'),
            'clusters' => DB::table('keywords')->select('cluster', DB::raw('count(*) as count'))->groupBy('cluster')->get(),
        ];

        return response()->json([
            'status' => 200,
            'summary' => $summary,
            'striking_distance' => $strikingDistance,
            'keywords' => $keywords,
        ]);
    }

    /**
     * Get multi-horizon predictive traffic forecast
     */
    public function getForecast(Request $request): JsonResponse
    {
        $days = (int) $request->query('days', 60);
        $forecast = TrafficForecaster::forecast($days);

        return response()->json([
            'status' => 200,
            'data' => $forecast,
        ]);
    }

    /**
     * Get live health status of all active growth goals
     */
    public function getGoalStatus(Request $request): JsonResponse
    {
        $audit = GoalAchievingEngine::auditAndAchieve(false);

        return response()->json([
            'status' => 200,
            'data' => $audit,
        ]);
    }

    /**
     * Manually trigger closed-loop remediation sprint for lagging goals
     */
    public function triggerCatchup(Request $request): JsonResponse
    {
        $audit = GoalAchievingEngine::auditAndAchieve(true);

        return response()->json([
            'status' => 200,
            'message' => 'Autonomous remediation sprint executed successfully.',
            'data' => $audit,
        ]);
    }

    /** Get Google Ads connector status for agents */
    public function getAdsConnectorStatus(Request $request): JsonResponse
    {
        $customerId = Vault::get('google_ads_customer_id', env('GOOGLE_ADS_LOGIN_CUSTOMER_ID', '5344335491'));
        $result = $this->ads->getCampaigns($customerId);
        
        return response()->json([
            'status' => is_array($result) && !isset($result['error']) ? 200 : 503,
            'connected' => is_array($result) && !isset($result['error']),
            'message' => is_array($result) && !isset($result['error']) ? 'Google Ads Connector Active' : 'Connector Offline: Check API Permissions'
        ]);
    }

    /** Upload conversion data to Google Ads */
    public function reportAdsConversion(Request $request): JsonResponse
    {
        $request->validate([
            'conversion_action' => 'required|string',
            'gclid' => 'required|string',
            'conversion_date_time' => 'required|string',
            'conversion_value' => 'sometimes|numeric',
        ]);

        $customerId = Vault::get('google_ads_customer_id', env('GOOGLE_ADS_LOGIN_CUSTOMER_ID', '5344335491'));

        $result = $this->ads->reportConversion($customerId, [
            'conversion_action' => $request->conversion_action,
            'gclid' => $request->gclid,
            'conversion_date_time' => $request->conversion_date_time,
            'conversion_value' => $request->conversion_value ?? 0,
            'currency_code' => 'INR',
        ]);

        return response()->json([
            'status' => $result ? 200 : 400,
            'data' => $result,
        ]);
    }

    /** Return a no-send campaign copy preview for a real upcoming festival. */
    public function previewFestivalCampaign(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'festival_id' => 'required|integer|min:1',
        ]);

        $festival = DB::table('hindu_festivals')
            ->where('id', $validated['festival_id'])
            ->whereDate('date', '>=', now()->toDateString())
            ->first(['id', 'name', 'date', 'deity']);

        if (! $festival) {
            return response()->json([
                'success' => false,
                'message' => 'Upcoming festival not found. Refresh the festival list and try again.',
            ], 404);
        }

        // Use neutral copy because the campaign engine contains year-specific promotions.
        $festivalDate = \Illuminate\Support\Carbon::parse($festival->date)->format('j F Y');
        $bookingUrl = rtrim(config('app.url', 'https://onlinepuja.live'), '/') . '/pujas';
        $whatsappCopy = "Hari Om! {$festival->name} is on {$festivalDate}.\n\n"
            . "Explore puja options with verified pandits from Kashi and other sacred cities. "
            . "Check availability and details before booking: {$bookingUrl}\n\n"
            . 'For assistance, call +91 70071 58014.';
        $pushTitle = "{$festival->name} - Puja options";
        $pushBody = "Explore puja options for {$festival->name} on {$festivalDate}.";

        return response()->json([
            'success' => true,
            'data' => [
                'festival' => [
                    'id' => $festival->id,
                    'name' => $festival->name,
                    'date' => $festival->date,
                    'deity' => $festival->deity,
                ],
                'preview' => [
                    'whatsapp_copy' => $whatsappCopy,
                    'email_subject' => "{$festival->name} puja options - {$festivalDate}",
                    'push_notification' => [
                        'title' => $pushTitle,
                        'body' => ['description' => $pushBody, 'action_url' => $bookingUrl],
                    ],
                    'booking_url' => $bookingUrl,
                ],
                'sent' => false,
            ],
        ]);
    }

}
