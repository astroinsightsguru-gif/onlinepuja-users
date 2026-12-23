<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\EvolutionWaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class PanditBookingLandingController extends Controller
{
    private static function normalizeAds(array $query): array
    {
        // The campaign template and ad suffix may supply duplicate UTMs in either order.
        $numeric = static fn ($v) => is_string($v) && preg_match('/^[1-9][0-9]{0,19}$/D', $v);
        $content = $query['utm_content'] ?? null;
        if ($numeric($query['utm_id'] ?? null)) {
            $query['utm_campaign'] = $query['utm_id'];
        }
        if ($numeric($query['adgroup_id'] ?? null) && $numeric($content)) {
            $query['utm_content'] = $query['adgroup_id'].'-'.$content;
        }
        return $query;
    }

    private static function paidMeta(array $input): bool
    {
        $source = $input['utm_source'] ?? null;
        $medium = $input['utm_medium'] ?? null;
        return is_string($source) && is_string($medium)
            && in_array(strtolower(trim($source)), ['meta','meta_ads','facebook','instagram','fb','ig'], true)
            && in_array(strtolower(trim($medium)), ['paid_social','paidsocial','cpc','ppc'], true);
    }

    public function index(Request $request)
    {
        $query = self::normalizeAds($request->query());
        $pilot = ($query['utm_campaign'] ?? null) === '24629020006';
        $packagesById = DB::table('puja_package')
            ->where('package_status', 1)
            ->pluck('package_price', 'id')
            ->toArray();

        $pujas = DB::table('pujas')
            ->where('puja_status', 1)
            ->when($pilot, fn($q) => $q->whereIn('id', [27,28,29,30,31,32])->where('isPujaEnded', 0))
            ->orderByRaw('CASE WHEN puja_price IS NOT NULL AND puja_price > 0 THEN 0 ELSE 1 END')
            ->orderByDesc('id')
            ->limit(12)
            ->get(['id', 'puja_title', 'puja_price', 'puja_place', 'slug', 'puja_images', 'package_id'])
            ->map(function ($p) use ($packagesById) {
                $imgs = json_decode((string) ($p->puja_images ?? '[]'), true);
                $firstImg = (is_array($imgs) && !empty($imgs[0])) ? $imgs[0] : '';
                if ($firstImg !== '' && !str_starts_with($firstImg, 'http')) {
                    $firstImg = 'https://onlinepuja.live/' . ltrim($firstImg, '/');
                }
                $p->image_url = $firstImg ?: 'https://onlinepuja.live/public/storage/brain_media/opt_rudrabhishek_abhishek.webp';

                $pr = (float) ($p->puja_price ?? 0);
                if ($pr <= 0 && !empty($p->package_id)) {
                    foreach ((array) json_decode((string) $p->package_id, true) as $pid) {
                        if (isset($packagesById[$pid]) && (float) $packagesById[$pid] > 0) {
                            $pr = ($pr <= 0) ? (float) $packagesById[$pid] : min($pr, (float) $packagesById[$pid]);
                        }
                    }
                }
                $p->puja_price = $pr;
                return $p;
            });

        $pandits = DB::table('astrologers')
            ->where('isDelete', 0)
            ->orderByDesc('isVerified')
            ->orderByRaw("CASE WHEN profileImage IS NOT NULL AND profileImage != '' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->limit(6)
            ->get(['id', 'name', 'profileImage', 'experienceInYears', 'languageKnown', 'primarySkill', 'charge', 'isVerified'])
            ->map(function ($a) {
                $img = trim((string) ($a->profileImage ?? ''));
                if ($img !== '' && !str_starts_with($img, 'http')) {
                    $img = 'https://onlinepuja.live/' . ltrim($img, '/');
                }
                $a->image_url = $img;
                $words = preg_split('/\s+/', trim((string) $a->name)) ?: [];
                $initials = '';
                foreach (array_slice($words, 0, 2) as $w) {
                    $initials .= mb_strtoupper(mb_substr($w, 0, 1));
                }
                $a->initials = $initials ?: 'ॐ';
                $lang = trim((string) ($a->languageKnown ?? ''));
                if ($lang === '' || preg_match('/^[0-9,\s]+$/', $lang)) {
                    $lang = '';
                }
                $a->languages_label = $lang;
                $skill = trim((string) ($a->primarySkill ?? ''));
                if ($skill === '' || is_numeric($skill)) {
                    $skill = '';
                }
                $a->skill_label = $skill;
                $a->exp_years = max(0, (int) ($a->experienceInYears ?? 0));
                return $a;
            });

        $tracking = [];
        foreach (['gclid'=>180,'gbraid'=>180,'wbraid'=>180,'utm_source'=>100,'utm_medium'=>100,'utm_campaign'=>120,'utm_content'=>120] as $key => $limit) {
            $rawValue = $query[$key] ?? null;
            $tracking[$key] = is_string($rawValue) ? mb_substr(trim($rawValue), 0, $limit) : '';
        }
        $paidBooking = self::paidMeta($tracking) || $tracking['gclid'] !== '' || $tracking['gbraid'] !== '' || $tracking['wbraid'] !== ''
            || in_array(strtolower($tracking['utm_medium']), ['cpc', 'ppc', 'paidsearch'], true)
            || strtolower($tracking['utm_source']) === 'google_ads';

        return view('landing.panditji-booking', [
            'pujas' => $pujas,
            'pandits' => $pandits,
            'tracking' => $tracking,
            'paidBooking' => $paidBooking || $pilot,
            'videoPilot' => $pilot,
            'physicalLocation' => $paidBooking && is_string($query['loc_physical_ms'] ?? null)
                && preg_match('/^[1-9][0-9]{0,14}$/D', $query['loc_physical_ms']) ? $query['loc_physical_ms'] : '',
        ]);
    }

    public function submit(Request $request)
    {
        $raw = $request->json()->all() ?: $request->all();
        if (empty($raw)) {
            $raw = json_decode((string) $request->getContent(), true) ?: [];
        }
        $v = \Illuminate\Support\Facades\Validator::make($raw, [
            'request_id' => 'nullable|uuid',
            'marketing_opt_in' => 'nullable|boolean',
            'name' => 'required|string|max:120',
            'phone' => ['bail','required','string','max:25','regex:/^\\+?[0-9 ()-]+$/', function ($attribute, $value, $fail) {
                $digits = preg_replace('/\\D+/', '', (string) $value);
                if (!preg_match('/^(?:[6-9]\\d{9}|91[6-9]\\d{9})$/', $digits) && !preg_match('/^\\+[1-9]\\d{7,14}$/', preg_replace('/[ ()-]/', '', $value))) {
                    $fail('Enter a valid mobile number, including the country code for international numbers.');
                }
            }],
            'puja_name' => 'required|string|max:200',
            'mode' => 'nullable|string|max:80',
            'city' => 'required_if:mode,Home Visit|nullable|string|max:100',
            'gotra' => 'nullable|string|max:80',
            'preferred_date' => 'nullable|string|max:40',
            'callback_language' => 'nullable|string|in:en,hi,gu,te,kn,ta',
            'loc_physical_ms' => 'nullable|regex:/^[1-9][0-9]{0,14}$/D',
            'assigned_pandit_id' => 'nullable|integer',
            'assigned_pandit_name' => 'nullable|string|max:120',
            'deal_value' => 'nullable|numeric|min:1',
            'offer_type' => 'nullable|string|max:40',
            'gclid' => 'nullable|string|max:180',
            'gbraid' => 'nullable|string|max:180',
            'wbraid' => 'nullable|string|max:180',
            'utm_medium' => 'nullable|string|max:100',
            'utm_content' => 'nullable|string|max:120',
            'utm_source' => 'nullable|string|max:100',
            'utm_campaign' => 'nullable|string|max:120',
        ]);
        if ($v->fails()) {
            return response()->json(['success' => false, 'message' => $v->errors()->first()], 422);
        }
        $data = $v->validated();

        $requestId = trim((string) ($data['request_id'] ?? ''));
        $fallbackKey = implode('|', [preg_replace('/\D+/', '', $data['phone']), mb_strtolower(trim($data['name'])), mb_strtolower(trim($data['puja_name'])), trim((string) ($data['preferred_date'] ?? ''))]);
        $idempotencyKey = 'pandit_booking_capture:' . hash('sha256', $requestId !== '' ? $requestId : $fallbackKey);
        $idempotencyTtl = $requestId !== '' ? 86400 : 600;
        $cached = Cache::get($idempotencyKey);
        if (is_array($cached)) {
            if (($cached['state'] ?? '') === 'complete' && is_array($cached['response'] ?? null)) return response()->json(array_merge($cached['response'], ['idempotent_replay' => true]));
            return response()->json(['success' => false, 'duplicate' => true, 'message' => 'Your request is already being processed. Please wait a moment.'], 409);
        }
        if (!Cache::add($idempotencyKey, ['state' => 'processing'], $idempotencyTtl)) {
            $cached = Cache::get($idempotencyKey);
            if (is_array($cached) && ($cached['state'] ?? '') === 'complete' && is_array($cached['response'] ?? null)) return response()->json(array_merge($cached['response'], ['idempotent_replay' => true]));
            return response()->json(['success' => false, 'duplicate' => true, 'message' => 'Your request is already being processed. Please wait a moment.'], 409);
        }
        $cleanPhone = preg_replace('/[^0-9]/', '', $data['phone']);
        if (strlen($cleanPhone) === 10 && !str_starts_with(trim($data['phone']), '+')) {
            $cleanPhone = '91' . $cleanPhone;
        }
        if (!empty($data['marketing_opt_in'])) {
            DB::table('whatsapp_marketing_preferences')->updateOrInsert(
                ['phone' => $cleanPhone],
                ['opted_in' => true, 'source' => 'panditji_booking_form', 'opted_in_at' => now(), 'updated_at' => now(), 'created_at' => now()]
            );
        }

        $isDeepdan = ($data['offer_type'] ?? '') === 'deepdan';
        $pujaPrice = $isDeepdan
            ? (in_array((int) ($data['deal_value'] ?? 11), [11,21,51,101], true) ? (int) ($data['deal_value'] ?? 11) : 11)
            : max(0, (float) DB::table('pujas')->where('puja_title', $data['puja_name'])->value('puja_price'));

        $mode = $data['mode'] ?? ($isDeepdan ? 'Kashi Ganga Deepdan Sankalp' : 'Online Live Video Sankalp');
        $date = $data['preferred_date'] ?? 'Earliest Shubh Muhurat';
        $isAds = !empty($data['gclid']) || !empty($data['gbraid']) || !empty($data['wbraid'])
            || strtolower($data['utm_source'] ?? '') === 'google_ads'
            || (strtolower($data['utm_source'] ?? '') === 'google' && in_array(strtolower($data['utm_medium'] ?? ''), ['cpc','ppc','paidsearch'], true));
        $isMeta = !$isAds && self::paidMeta($data);
        $notes = "Booking page (/panditji-booking) | Mode: {$mode} | Date: {$date}";
        if (!empty($data['callback_language'])) {
            $languages = ['en'=>'English','hi'=>'Hindi','gu'=>'Gujarati','te'=>'Telugu','kn'=>'Kannada','ta'=>'Tamil'];
            $notes .= ' | Callback requested in ' . $languages[$data['callback_language']];
        }
        if ($isAds && !empty($data['loc_physical_ms'])) {
            $notes .= ' | loc_physical_ms: ' . $data['loc_physical_ms'];
        }
        foreach (['utm_source','utm_medium','utm_content','gbraid','wbraid'] as $key) {
            if (!empty($data[$key])) $notes .= " | {$key}: " . $data[$key];
        }
        if (!empty($data['assigned_pandit_name'])) {
            $notes .= " | Selected Pandit: {$data['assigned_pandit_name']}";
        }
        if (!empty($data['gclid'])) {
            $notes .= " | gclid: {$data['gclid']}";
        }
        if (!empty($data['utm_campaign'])) {
            $notes .= " | campaign: {$data['utm_campaign']}";
        }

        $now = now();
        $leadId = DB::table('leads')->insertGetId([
            'name' => trim($data['name']),
            'phone' => $cleanPhone,
            'city' => trim((string) ($data['city'] ?? 'India')),
            'gotra' => trim((string) ($data['gotra'] ?? '')),
            'source' => ($isAds ? 'google_ads_' : ($isMeta ? 'meta_ads_' : 'website_')) . ($isDeepdan ? 'deepdan_11' : 'panditji_booking'),
            'stage' => 'new',
            'deal_value' => $pujaPrice,
            'priority' => 'hot',
            'interested_puja' => $data['puja_name'],
            'assigned_pandit_id' => !empty($data['assigned_pandit_id']) ? (int) $data['assigned_pandit_id'] : null,
            'assigned_pandit_name' => !empty($data['assigned_pandit_name']) ? trim($data['assigned_pandit_name']) : null,
            'notes' => $notes,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if (($isAds || $isMeta) && !$isDeepdan) \App\Services\GrowthTracking::capture($leadId,$data);
        try {
            if (strlen($cleanPhone) >= 10 && strlen($cleanPhone) <= 13) {
                $wa = new EvolutionWaService();
                $panditLine = !empty($data['assigned_pandit_name'])
                    ? "• *चयनित आचार्य:* {$data['assigned_pandit_name']}\n"
                    : "";
                $waMsg = $isDeepdan
                    ? "🪔 *ॐ नमः शिवाय · काशी गंगा दीपदान संकल्प* 🙏\n\nआदरणीय *{$data['name']}* जी (गोत्र: " . ($data['gotra'] ?: 'Kashyap') . "),\n\n"
                        . "माँ गंगा दशाश्वमेध घाट / काशी विश्वनाथ आरती हेतु आपका *₹{$pujaPrice} पावन दीपदान संकल्प* (#OP-{$leadId}) दर्ज हो गया है।\n"
                        . "लाइव आरती दर्शन व तुरंत दीपदान हेतु OnlinePuja ऐप देखें: https://onlinepuja.live 🌸"
                    : "🕉️ *ॐ नमः शिवाय* 🙏\n\nआदरणीय *{$data['name']}* जी,\n\n"
                        . "OnlinePuja.live (काशी) पर आपके *{$data['puja_name']}* ({$mode}) का अनुरोध प्राप्त हो गया है।\n"
                        . "• *संदर्भ क्रमांक:* #OP-{$leadId}\n"
                        . $panditLine
                        . "• *तिथि:* {$date}\n\n"
                        . "हमारे प्रमुख आचार्य जी शीघ्र ही आपसे शुभ मुहूर्त एवं गोत्र संकल्प की पुष्टि हेतु संपर्क करेंगे। 🌸";
                $wa->sendText($cleanPhone, $waMsg);
            }
        } catch (\Throwable $e) {
        }

        $response = [
            'success' => true,
            'lead_id' => $leadId,
            'event_id' => hash_hmac('sha256', 'booking:' . $leadId, config('app.key')),
            'puja_name' => $data['puja_name'],
            'value' => $pujaPrice,
            'message' => $isDeepdan
                ? "Deepdan request received (#{$leadId}) for ₹{$pujaPrice}."
                : 'Request received. Our Kashi desk will contact you to confirm availability and fees.',
        ];
        Cache::put($idempotencyKey, ['state' => 'complete', 'response' => $response], $idempotencyTtl);
        return response()->json($response);
    }

    public function chat(Request $request)
    {
        try {
        $raw = $request->json()->all() ?: $request->all();
        if (empty($raw)) {
            $raw = json_decode((string) $request->getContent(), true) ?: [];
        }
        $v = \Illuminate\Support\Facades\Validator::make($raw, [
            'message' => 'required|string|max:600',
            'request_id' => 'nullable|uuid',
            'marketing_opt_in' => 'nullable|boolean',
            'history' => 'nullable|array',
            'lang' => 'nullable|string|max:10',
            'name' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:25',
            'birth_date' => 'nullable|string|max:30',
            'birth_time' => 'nullable|string|max:20',
            'birth_place' => 'nullable|string|max:120',
            'page_url' => 'nullable|string|max:500',
            'page_title' => 'nullable|string|max:250',
        ]);
        if ($v->fails()) {
            return response()->json(['success' => false, 'message' => $v->errors()->first()], 422);
        }
        $data = $v->validated();

        $msg = trim($data['message']);
        $history = is_array($data['history'] ?? null) ? array_slice($data['history'], -6) : [];
        $capturedLeadId = null;
        $leadCreated = false;

        // Auto-capture 10-digit Indian mobile / WhatsApp number if shared in chat
        $phoneInput = trim((string) ($data['phone'] ?? ''));
        if ($phoneInput === '' && preg_match('/(?:\+?91[\s\-]?)?([6-9]\d{9})/', $msg, $m)) {
            $phoneInput = '91' . $m[1];
        } else {
            $digits = preg_replace('/[^0-9]/', '', $phoneInput);
            $phoneInput = strlen($digits) === 10 ? ('91' . $digits) : $digits;
        }

        if (strlen($phoneInput) >= 10 && strlen($phoneInput) <= 13) {
            $requestId = trim((string) ($data['request_id'] ?? ''));
            $idempotencyKey = 'kashi_chat_capture:' . hash('sha256', $requestId !== '' ? $requestId : ($phoneInput . '|' . mb_strtolower($msg)));
            $idempotencyTtl = $requestId !== '' ? 86400 : 600;
            $cached = Cache::get($idempotencyKey);
            if (is_array($cached)) {
                if (($cached['state'] ?? '') === 'complete' && is_array($cached['response'] ?? null)) return response()->json(array_merge($cached['response'], ['idempotent_replay' => true]));
                return response()->json(['success' => false, 'duplicate' => true, 'message' => 'Your request is already being processed. Please wait a moment.'], 409);
            }
            if (!Cache::add($idempotencyKey, ['state' => 'processing'], $idempotencyTtl)) {
                $cached = Cache::get($idempotencyKey);
                if (is_array($cached) && ($cached['state'] ?? '') === 'complete' && is_array($cached['response'] ?? null)) return response()->json(array_merge($cached['response'], ['idempotent_replay' => true]));
                return response()->json(['success' => false, 'duplicate' => true, 'message' => 'Your request is already being processed. Please wait a moment.'], 409);
            }
            if (!empty($data['marketing_opt_in'])) {
                DB::table('whatsapp_marketing_preferences')->updateOrInsert(
                    ['phone' => $phoneInput],
                    ['opted_in' => true, 'source' => 'kashi_seva_front_chat', 'opted_in_at' => now(), 'updated_at' => now(), 'created_at' => now()]
                );
            }
            $now = now();
            $leadName = trim((string) ($data['name'] ?? '')) ?: 'WhatsApp Chat Devotee';
            $existing = DB::table('leads')->where('phone', 'like', '%' . substr($phoneInput, -10))->first();
            if ($existing) {
                $capturedLeadId = $existing->id;
                DB::table('leads')->where('id', $existing->id)->update([
                    'notes' => trim(($existing->notes ?? '') . "\nChatbot: " . $msg),
                    'updated_at' => $now,
                ]);
            } else {
                parse_str((string) parse_url($data['page_url'] ?? '', PHP_URL_QUERY), $chatQuery);
                $chatQuery = self::normalizeAds($chatQuery);
                $fromGoogleAds = !empty($chatQuery['gclid']) || !empty($chatQuery['gbraid']) || !empty($chatQuery['wbraid'])
                    || ($chatQuery['utm_source'] ?? '') === 'google_ads'
                    || (($chatQuery['utm_source'] ?? '') === 'google' && ($chatQuery['utm_medium'] ?? '') === 'cpc');
                $leadCreated = true;
                $capturedLeadId = DB::table('leads')->insertGetId([
                    'name' => $leadName,
                    'phone' => $phoneInput,
                    'source' => $fromGoogleAds ? 'google_ads_chatbot' : (self::paidMeta($chatQuery) ? 'meta_ads_chatbot' : 'website_chatbot'),
                    'stage' => 'new',
                    'priority' => 'hot',
                    'interested_puja' => 'Online Panditji / Puja Enquiry',
                    'notes' => 'Captured via /panditji-booking AI Chat: ' . $msg,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                if ($fromGoogleAds || self::paidMeta($chatQuery)) \App\Services\GrowthTracking::capture($capturedLeadId,$chatQuery);
            }

            try {
                $wa = new EvolutionWaService();
                $wa->sendText(
                    $phoneInput,
                    "🕉️ *ॐ नमः शिवाय* 🙏\n\nOnlinePuja.live (काशी) से जुड़ने के लिए धन्यवाद! हमारे आचार्य डेस्क ने आपका संदेश (#OP-{$capturedLeadId}) प्राप्त कर लिया है। शुभ मुहूर्त व दक्षिणा विवरण हेतु आप यहीं उत्तर दे सकते हैं। 🌸"
                );
            } catch (\Throwable $e) {
            }
        }

        $topPujasRows = \Illuminate\Support\Facades\Cache::remember('kashi_seva_top_pujas_v1', 900, function () {
            return DB::table('pujas')
                ->where('puja_status', 1)
                ->orderByDesc('id')
                ->limit(12)
                ->get(['id', 'puja_title', 'puja_price', 'puja_place', 'slug']);
        });

        $topPujas = $topPujasRows->pluck('puja_title')->implode(', ');

        $reqLang = strtolower(trim((string) ($data['lang'] ?? '')));
        $isDevanagari = (bool) preg_match('/\p{Devanagari}/u', $msg);
        $isHindi = ($reqLang === 'hi') || $isDevanagari;

        // Page & Current Puja Awareness
        $pageUrl = trim((string) ($data['page_url'] ?? ''));
        $pageTitle = trim((string) ($data['page_title'] ?? ''));
        $pagePuja = null;
        if ($pageUrl !== '' && preg_match('#/puja/([^/?\#]+)#i', $pageUrl, $pm)) {
            $slug = urldecode($pm[1]);
            $pagePuja = DB::table('pujas')
                ->where('puja_status', 1)
                ->where(function ($q) use ($slug) {
                    $q->where('slug', $slug)->orWhere('puja_title', 'like', '%' . str_replace('-', ' ', $slug) . '%');
                })
                ->first(['id', 'puja_title', 'puja_price', 'puja_place', 'slug']);
        }

        // User & Birth-Chart Awareness
        $userName = trim((string) ($data['name'] ?? ''));
        $birthDate = trim((string) ($data['birth_date'] ?? ''));
        if ($birthDate === '' && preg_match('/\b(\d{4}-\d{2}-\d{2}|\d{1,2}[\/\-]\d{1,2}[\/\-]\d{4})\b/', $msg, $dm)) {
            try {
                $birthDate = \Carbon\Carbon::parse(str_replace('/', '-', $dm[1]))->format('Y-m-d');
            } catch (\Throwable $e) {
            }
        }
        $birthTime = trim((string) ($data['birth_time'] ?? '')) ?: '12:00';
        $birthPlace = trim((string) ($data['birth_place'] ?? '')) ?: 'Varanasi, India';

        $userKundliSummary = '';
        if ($birthDate !== '') {
            try {
                $chartCacheKey = 'kashi_seva_chart_' . hash('sha256', implode('|', [$birthDate, $birthTime, $birthPlace]));
                $uChart = \Illuminate\Support\Facades\Cache::remember($chartCacheKey, 604800, function () use ($birthDate, $birthTime, $birthPlace) {
                    return \App\Services\FreeKundaliEngine::calculateKundali(
                        'Devotee', $birthDate, $birthTime, $birthPlace, 'Male', 25.3176, 82.9739
                    );
                });
                $uLagna = $uChart['lagna'] ?? '';
                $uMoon = $uChart['moonSign'] ?? ($uChart['rashi'] ?? '');
                $uNak = $uChart['nakshatra'] ?? '';
                if ($uLagna || $uMoon || $uNak) {
                    $userKundliSummary = "Devotee's Calculated Kundli (DOB {$birthDate} {$birthTime}, {$birthPlace}): Lagna={$uLagna}, Moon Rashi={$uMoon}, Nakshatra={$uNak}. Use these exact chart facts in your analysis! ";
                }
            } catch (\Throwable $e) {
            }
        }

        // Today's Kashi Panchang & Gochar context for authentic Vedic Jyotish replies
        $gocharContext = '';
        try {
            $nowIst = \Carbon\Carbon::now('Asia/Kolkata');
            $gocharContext = \Illuminate\Support\Facades\Cache::remember('kashi_seva_gochar_' . $nowIst->format('YmdH'), 3600, function () use ($nowIst) {
                $kashiChart = \App\Services\FreeKundaliEngine::calculateKundali(
                    'Kashi Gochar', $nowIst->format('Y-m-d'), $nowIst->format('H:i'),
                    'Varanasi, India', 'Male', 25.3176, 82.9739
                );
                $moonSign = $kashiChart['moonSign'] ?? ($kashiChart['rashi'] ?? '');
                $nakshatra = $kashiChart['nakshatra'] ?? '';
                $lagna = $kashiChart['lagna'] ?? '';
                return ($moonSign || $nakshatra || $lagna)
                    ? "Today's Kashi Gochar ({$nowIst->format('d M Y')}): Lagna={$lagna}, Moon Rashi={$moonSign}, Nakshatra={$nakshatra}. "
                    : '';
            });
        } catch (\Throwable $e) {
        }

        // Fire Meta CAPI Lead event when WhatsApp number is captured
        if ($capturedLeadId) {
            try {
                app(\App\Services\MetaCapiService::class)->sendEvent(
                    'Lead',
                    ['phone' => $phoneInput, 'external_id' => 'lead_' . $capturedLeadId],
                    ['content_name' => 'Kashi Seva Desk AI Chat', 'lead_id' => $capturedLeadId],
                    'lead_' . $capturedLeadId,
                    'website',
                    $request->fullUrl()
                );
            } catch (\Throwable $e) {
            }
        }

        $contextAwareness = ($userName ? "Devotee Name: {$userName}. " : '')
            . ($pagePuja ? "Devotee is currently viewing Puja page: {$pagePuja->puja_title} (Place: {$pagePuja->puja_place}, Dakshina: ₹{$pagePuja->puja_price}). " : ($pageTitle ? "Current Page: {$pageTitle}. " : ''))
            . $userKundliSummary
            . $gocharContext;

        $langInstruction = $isHindi
            ? "CRITICAL LANGUAGE RULE: Reply strictly in pure, respectful, natural Devanagari Hindi (हिंदी) using authentic Vedic Jyotish terms (जैसे लग्न, चंद्र राशि, नक्षत्र, दशा, शुभ मुहूर्त, उपाय, मंत्र). Do NOT reply in English."
            : "Match the devotee's language (English, Hindi, or Hinglish).";

        $systemPrompt = "You are Kashi Seva Desk — a deeply knowledgeable, warm Vedic Jyotish Acharya & Panditji concierge on OnlinePuja.live (Varanasi). "
            . $contextAwareness
            . "Provide high-quality Vedic Astrology guidance (Graha/Dasha/Dosha analysis like Manglik, Kaal Sarp, Pitru Dosh, Shani Sade Sati, Vivah/Career/Health yogas, exact Vedic Mantra & simple Upay) AND temple Puja assistance: "
            . "Rudrabhishek, Pind Daan, Tripindi Shradh, Pitru Dosh, Mahamrityunjay Jaap, Narayan Nagbali (Varanasi puja packages from ₹1501), Griha Pravesh, and ₹11 Kashi Ganga Deepdan. "
            . "Available live pujas: {$topPujas}. "
            . "Keep replies crisp, structured, and helpful (3-5 lines, readable, bold key terms with **...**). {$langInstruction} "
            . ($capturedLeadId
                ? "Confirm that we received their WhatsApp number (#OP-{$capturedLeadId}) and messaged them on WhatsApp."
                : "Invite them to share their 10-digit WhatsApp number or tap Chat on WhatsApp for their personalized Kundli & Shubh Muhurat.");

        $histLines = [];
        foreach ($history as $h) {
            if (!empty($h['role']) && !empty($h['text'])) {
                $who = $h['role'] === 'user' ? 'Devotee' : 'Kashi Acharya';
                $histLines[] = "{$who}: " . trim((string) $h['text']);
            }
        }
        $prompt = empty($histLines) ? $msg : (implode("\n", $histLines) . "\nDevotee: " . $msg);

        $reply = '';
        try {
            $aiStartedAt = microtime(true);
            $ai = app(\App\Services\AiEngineService::class);
            $res = $ai->generateTextDetailed($prompt, $systemPrompt, null, true);
            \Illuminate\Support\Facades\Log::info('Kashi Seva Desk reply generated', [
                'provider' => $res['provider'] ?? 'unknown',
                'tier' => $res['tier'] ?? null,
                'duration_ms' => round((microtime(true) - $aiStartedAt) * 1000),
            ]);
            if (!empty($res['success']) && !empty($res['text'])) {
                $reply = trim($res['text']);
            }
        } catch (\Throwable $e) {
        }

        if ($reply === '') {
            $reply = $capturedLeadId
                ? "Om Namah Shivay 🙏 We've noted your WhatsApp number (#OP-{$capturedLeadId}) and sent you a message from our Kashi Acharya desk."
                : "Om Namah Shivay 🙏 Our Kashi Acharyas provide Vedic Kundli analysis, Shubh Muhurat, Rudrabhishek (₹1501), Dosha Nivaran, and ₹11 Ganga Deepdan. Share your 10-digit WhatsApp number or tap Chat on WhatsApp below for instant guidance!";
        }

        // Match a recommended puja card from DB (prefer current page's puja if relevant, else keyword match)
        $recommendedPuja = null;
        if ($pagePuja) {
            $recommendedPuja = [
                'id' => $pagePuja->id,
                'title' => $pagePuja->puja_title,
                'price' => $pagePuja->puja_price ?: null,
                'place' => $pagePuja->puja_place ?: 'Kashi / Varanasi',
                'url' => !empty($pagePuja->slug) ? url('/puja/' . $pagePuja->slug) : url('/panditji-booking'),
            ];
        } else {
            $haystack = strtolower($msg . ' ' . $reply);
            $keywordGroups = ['rudrabhishek', 'pitru', 'kaal sarp', 'mahamrityunjay', 'griha pravesh', 'deepdan', 'manglik', 'vivah', 'shani', 'navgraha', 'narayan'];
            foreach ($topPujasRows as $p) {
                $titleLower = strtolower((string) $p->puja_title);
                foreach ($keywordGroups as $kw) {
                    if (str_contains($haystack, $kw) && str_contains($titleLower, $kw)) {
                        $recommendedPuja = [
                            'id' => $p->id,
                            'title' => $p->puja_title,
                            'price' => $p->puja_price ?: null,
                            'place' => $p->puja_place ?: 'Kashi / Varanasi',
                            'url' => !empty($p->slug) ? url('/puja/' . $p->slug) : url('/panditji-booking'),
                        ];
                        break 2;
                    }
                }
            }
        }

        $founderWa = preg_replace('/\D+/', '', (string) \App\Brain\Vault::get('founder_whatsapp', '917007158014'));
        if (strlen($founderWa) === 10) {
            $founderWa = '91' . $founderWa;
        }
        $waText = 'Om Namah Shivay! I chatted on OnlinePuja.live Kashi Seva Desk regarding: ' . \Illuminate\Support\Str::limit($msg, 120);
        $whatsappUrl = 'https://wa.me/' . ($founderWa ?: '917007158014') . '?text=' . rawurlencode($waText);

        try {
            if (DB::getSchemaBuilder()->hasTable('kashi_desk_chats')) {
                DB::table('kashi_desk_chats')->insert([
                    'visitor_ip' => $request->ip(),
                    'phone' => $phoneInput ?: null,
                    'lead_id' => $capturedLeadId,
                    'message' => $msg,
                    'reply' => $reply,
                    'created_at' => now(),
                ]);
            }
            if ($capturedLeadId) {
                if ($founderWa && $founderWa !== $phoneInput) {
                    (new EvolutionWaService())->sendText($founderWa, "💬 *Kashi Seva Desk Lead (#OP-{$capturedLeadId})*\n📱 +{$phoneInput}\n❓ {$msg}");
                }
            }
        } catch (\Throwable $e) {
        }

        $response = [
            'success' => true,
            'reply' => $reply,
            'lead_id' => $capturedLeadId,
            'lead_captured' => (bool) $capturedLeadId,
            'lead_created' => $leadCreated,
            'whatsapp_url' => $whatsappUrl,
            'recommended_puja' => $recommendedPuja,
        ];
        if (!empty($idempotencyKey)) Cache::put($idempotencyKey, ['state' => 'complete', 'response' => $response], $idempotencyTtl);
        return response()->json($response);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Kashi Seva Desk chat failed', [
                'type' => get_class($e),
                'file' => basename($e->getFile()),
                'line' => $e->getLine(),
            ]);
            return response()->json(['success' => false, 'message' => 'Chat is temporarily unavailable. Please try again or contact us on WhatsApp.'], 500);
        }
    }
}
