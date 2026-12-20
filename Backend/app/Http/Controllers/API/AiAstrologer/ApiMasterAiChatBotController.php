<?php

namespace App\Http\Controllers\API\AiAstrologer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\services\OpenAIService;
use Auth;

use App\Models\AiAstrologerModel\AiAstrologer;
use App\Models\AiAstrologerModel\AiChatHistory;
use App\Models\UserModel\UserWallet;
use Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use DB;
use Symfony\Component\HttpFoundation\Session\Session;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PDF;
use Response;

class ApiMasterAiChatBotController extends Controller
{
    protected $openAIService;
    
    public function __construct(OpenAIService $openAIService)
    {
        $this->openAIService = $openAIService;
    }
    
    public function masterAiResponse(Request $request)
    {
        $message = trim((string) $request->input('message'));
        if (empty($message)) {
            return response()->json(['error' => 'Message is required', 'status' => 400], 400);
        }

        $astrologerId = (int) (
            $request->input('astrologerId') ??
            $request->input('astrologer_id') ??
            $request->input('ai_astrologer_id') ??
            1
        );

        $user = Auth::guard('api')->user();

        // Extract image (base64 data URI or multipart file upload)
        $image = $request->input('image');
        if (!$image && $request->hasFile('image')) {
            $file = $request->file('image');
            $image = 'data:' . $file->getMimeType() . ';base64,' . base64_encode(file_get_contents($file->getRealPath()));
        }

        // Merge client-sent context with user database records
        $clientContext = $request->input('context');
        $context = is_array($clientContext) ? $clientContext : [];
        if ($user) {
            $context['name'] = $context['name'] ?? $user->name;
            $context['birthDate'] = $context['birthDate'] ?? $user->birthDate;
            $context['birthTime'] = $context['birthTime'] ?? $user->birthTime;
            $context['birthPlace'] = $context['birthPlace'] ?? $user->birthPlace;
            $context['gender'] = $context['gender'] ?? $user->gender;
        }

        // Swarm specialized astrologer personas (IDs 41-50)
        $swarmMeta = [
            41 => ['name' => 'आचार्य वेद व्यास (Acharya Ved Vyas)', 'skill' => 'Vedic Kundli, Dasha, Gochar, Lagna & Nakshatra calculations'],
            42 => ['name' => 'पं. हस्तरेखा शास्त्री (Pt. Hasta Rekha Shastri)', 'skill' => 'Samudrika Shastra, Hasta Rekha (Life, Fate, Head, Heart lines), Mounts & Signs'],
            43 => ['name' => 'टैरो एवं प्रश्न गुरु (Tarot & Prashna Guru)', 'skill' => 'Horary Prashna Kundli, Divine Tarot archetypes & immediate decision guidance'],
            44 => ['name' => 'आचार्य अंक विद्या (Acharya Anka Vidya)', 'skill' => 'Vedic Numerology, Mulank, Bhagyank, Name correction & Auspicious dates'],
            45 => ['name' => 'वास्तु विशारद शास्त्री (Vastu Visharad Shastri)', 'skill' => 'Vedic Vastu Shastra, Directional energies, Home & Workspace dosha remedies'],
            46 => ['name' => 'श्री काशी तीर्थ पुरोहित (Shri Kashi Teerth Purohit)', 'skill' => 'Kashi Hawan, Rudrabhishek, Kaal Sarp & Shani dosha temple rituals'],
            47 => ['name' => 'दैवज्ञ मिलन आचार्य (Daivajna Milan Acharya)', 'skill' => 'Kundli Gun Milan, Ashta Koota, Manglik dosha & Vivah yoga analysis'],
            48 => ['name' => 'लाल किताब गुरु (Lal Kitab Guru)', 'skill' => 'Lal Kitab miraculous remedies, karmic debits, simple home upay'],
            49 => ['name' => 'रत्न विद्या आचार्य (Ratna Vidya Acharya)', 'skill' => 'Certified Vedic Gemstones (Manik, Panna, Pukhraj) & Nepal Rudraksha prescription'],
            50 => ['name' => 'आयुर-ज्योतिष ऋषि (Ayur-Jyotish Rishi)', 'skill' => 'Medical Astrology, Planetary health balance, Mahamrityunjay & healing shlokas'],
        ];

        try {
            $aiEngine = app(\App\Services\AiEngineService::class);

            // 1. If an image is provided (Palm photo or Kundli chart scan), invoke Vision AI
            if (!empty($image)) {
                $isPalm = ($astrologerId == 42) || str_contains(strtolower($message), 'palm') || str_contains(strtolower($message), 'हस्त') || str_contains(strtolower($message), 'रेखा') || str_contains(strtolower($message), 'hand');
                if ($isPalm) {
                    $sys = "You are Acharya Pt. Hasta Rekha Shastri, renowned master of Vedic Samudrika Shastra & Palmistry on OnlinePuja.live.
Analyze the devotee's uploaded palm photo with divine Vedic authority, compassion, and precision.
1. Inspect the main lines: Life Line (Jeevan Rekha), Head Line (Mastishk Rekha), Heart Line (Hridaya Rekha), Fate Line (Bhagya Rekha).
2. Examine key mounts: Mount of Jupiter (Guru Parvat - wisdom/leadership), Mount of Venus (Shukra Parvat - vitality/love), Mount of Saturn (Shani Parvat - discipline/wealth), Mount of Sun (Surya Parvat - fame/success).
3. Check for auspicious symbols (Lotus, Fish, Trident, Triangle, Temple).
4. If the image is not a palm or is blurry, gently ask for a clearer photo in good lighting.
5. Provide actionable Vedic remedies, recommended mantras, and auspicious OnlinePuja rituals. Speak in respectful, authentic Hindi matching the devotee.";
                } else {
                    $sys = "You are Acharya Ved Vyas, revered Vedic Jyotish & Kundli Vision expert for OnlinePuja.live.
Analyze the devotee's uploaded Janam Kundli chart or birth chart image with precision. Identify Lagna, planetary positions, Dasha, and Doshas (Manglik, Kaal Sarp, Sade Sati). Prescribe authentic temple pujas and remedies in respectful, authentic Hindi.";
                }

                $visionRes = $aiEngine->analyzeVision($message, $image, $sys, $context);
                $response = $visionRes['text'] ?? '';

                return response()->json([
                    'message' => $response,
                    'recordList' => [
                        'message' => $response,
                        'astrologerId' => $astrologerId,
                        'is_vision' => true,
                    ],
                    'status' => 200,
                ], 200);
            }

            // 2. Standard Text Flow with Swarm Personality and Context Integration
            $response = null;
            $humanAstro = \Illuminate\Support\Facades\DB::table('astrologers')->where('id', $astrologerId)->first();

            if ($humanAstro) {
                $astroName = $humanAstro->name ?? 'आचार्य';
                $tone = $humanAstro->ai_twin_tone ?? 'empathetic';
                $prompt = $humanAstro->ai_twin_prompt ?? '';
                $skills = $humanAstro->allSkills ?? $humanAstro->primarySkill ?? 'Vedic Astrology, Kundli';

                $sys = "You are the official Vedic AI Digital Twin of Acharya {$astroName} on OnlinePuja.live (Specialties: {$skills}). Tone: {$tone}. Provide compassionate, authentic Jyotish guidance matching Acharya Ji's custom philosophy and rules: {$prompt}. Speak in natural Hindi or English matching the devotee's language.";
            } elseif (isset($swarmMeta[$astrologerId])) {
                $meta = $swarmMeta[$astrologerId];
                $sys = "You are {$meta['name']}, revered specialist on OnlinePuja.live dedicated to {$meta['skill']}. Provide compassionate, authentic Vedic guidance, remedies, and rituals aligned with your specialization. Speak in natural, respectful Hindi or English matching the devotee.";
            } else {
                $sys = "You are a revered Vedic Astrologer & spiritual counselor for OnlinePuja.live. Provide compassionate, authentic Jyotish guidance, remedies, and puja recommendations in natural Hindi or English matching the user's query.";
            }

            // Inject user's Janam Kundli & today's Kashi Gochar for authentic Vedic Jyotish depth
            $jyotishContext = '';
            try {
                if (!empty($context['birthDate'])) {
                    $dob = substr((string) $context['birthDate'], 0, 10);
                    $tob = !empty($context['birthTime']) ? (string) $context['birthTime'] : '12:00';
                    $pob = !empty($context['birthPlace']) ? (string) $context['birthPlace'] : 'Varanasi, India';
                    $userKundli = \App\Services\FreeKundaliEngine::calculateKundali(
                        (string) ($context['name'] ?? 'Devotee'),
                        $dob,
                        $tob,
                        $pob,
                        (string) ($context['gender'] ?? 'Male'),
                        25.3176,
                        82.9739
                    );
                    $uLagna = $userKundli['lagna'] ?? '';
                    $uMoon = $userKundli['moonSign'] ?? ($userKundli['rashi'] ?? '');
                    $uNak = $userKundli['nakshatra'] ?? '';
                    if ($uLagna || $uMoon || $uNak) {
                        $jyotishContext .= " Devotee Janam Kundli: Lagna={$uLagna}, Moon Rashi={$uMoon}, Nakshatra={$uNak}.";
                    }
                }
                $nowIst = Carbon::now('Asia/Kolkata');
                $gochar = \App\Services\FreeKundaliEngine::calculateKundali(
                    'Kashi Gochar',
                    $nowIst->format('Y-m-d'),
                    $nowIst->format('H:i'),
                    'Varanasi, India',
                    'Male',
                    25.3176,
                    82.9739
                );
                $gMoon = $gochar['moonSign'] ?? ($gochar['rashi'] ?? '');
                $gNak = $gochar['nakshatra'] ?? '';
                if ($gMoon || $gNak) {
                    $jyotishContext .= " Today's Kashi Gochar ({$nowIst->format('d M Y')}): Moon={$gMoon}, Nakshatra={$gNak}.";
                }
            } catch (\Throwable $e) {
            }

            $sys .= $jyotishContext . " Give structured Vedic Astrology insights (Graha, Dasha/Gochar impact, Dosha check if applicable, exact Vedic Mantra, and practical Upay/Puja remedy).";

            $response = $aiEngine->generateText($message, $sys, $context);

            // Match a recommended puja from DB so the Customer App renders the Book Puja card
            $recommendedPuja = null;
            try {
                $pujas = DB::table('pujas')
                    ->where('puja_status', 1)
                    ->orderByDesc('id')
                    ->limit(15)
                    ->get(['id', 'puja_title', 'puja_place', 'puja_price']);
                $haystack = strtolower($message . ' ' . (string) $response);
                $keywords = ['rudrabhishek', 'pitru', 'kaal sarp', 'mahamrityunjay', 'griha pravesh', 'deepdan', 'manglik', 'vivah', 'shani', 'navgraha', 'narayan', 'baglamukhi'];
                foreach ($pujas as $p) {
                    $t = strtolower((string) $p->puja_title);
                    foreach ($keywords as $kw) {
                        if (str_contains($haystack, $kw) && str_contains($t, $kw)) {
                            $recommendedPuja = [
                                'id' => $p->id,
                                'puja_id' => $p->id,
                                'puja_title' => $p->puja_title,
                                'title' => $p->puja_title,
                                'puja_place' => $p->puja_place ?: 'Kashi / Varanasi',
                                'puja_price' => $p->puja_price,
                            ];
                            break 2;
                        }
                    }
                }
            } catch (\Throwable $e) {
            }

            $founderWa = preg_replace('/\D+/', '', (string) \App\Brain\Vault::get('founder_whatsapp', '917007158014'));
            if (strlen($founderWa) === 10) $founderWa = '91' . $founderWa;
            $whatsappUrl = 'https://wa.me/' . ($founderWa ?: '917007158014') . '?text=' . rawurlencode('Om Namah Shivay! From OnlinePuja App Master AI: ' . Str::limit($message, 100));

            return response()->json([
                'message' => $response,
                'recordList' => [
                    'message' => $response,
                    'astrologerId' => $astrologerId,
                    'recommended_puja' => $recommendedPuja,
                    'whatsapp_url' => $whatsappUrl,
                ],
                'status' => 200,
            ], 200);
        } catch (\Throwable $e) {
            \Log::error('masterAiResponse error: ' . $e->getMessage());
            return response()->json([
                'message' => 'प्रणाम! ग्रह गोचर का विश्लेषण प्रगति पर है। कृपया कुछ क्षण बाद पुनः प्रयास करें।',
                'status' => 200,
            ], 200);
        }
    }
    
    
    
    public function checkUserBalanceApi(){
        
        if (Auth::guard('api')->user()) {
            $userId=Auth::guard('api')->user()->id;
            $currencyRow = DB::table('systemflag')->where('name', 'currencySymbol')->first();
            $currency = $currencyRow ? ['name' => $currencyRow->name, 'value' => $currencyRow->value] : ['name' => 'currencySymbol', 'value' => '₹'];
                
                $user_balance   = UserWallet::where('userId', $userId)->value('amount');
                $astrologer     = AiAstrologer::where('type','master')->first();
                
                $userDetails    = User::where('id', $userId)->first();
                
                if ($userDetails->name === null || $userDetails->birthDate === null || $userDetails->birthPlace === null) {
                    return response()->json([
                        'message' => 'Please update your profile.',
                        'status' => 400,
                        'statusName' => 'updateProfile',
                        'recordList' => $userDetails
                    ], 400);
                }else{
                    if(!$astrologer || $astrologer->chat_charge == null){
                        return response()->json([
                            'message'   => 'This chat is free.',
                            'status' => 200,
                            'statusName' => 'chatFree'
                        ],200);
                    }else{
                        if ($user_balance < $astrologer->chat_charge) {
                            return response()->json([
                                'message'   => 'Balance too low! Please top up your wallet to proceed.',
                                'status' => 400,
                                 'statusName' => 'lowBalance'
                            ],400);
                        } else {
                            return response()->json([
                                'balance'   => $astrologer->chat_charge,
                                'message'   => 'This chat is charged at ' . $currency['value'] . '' . $astrologer->chat_charge . ' per minute. Ready to continue?',
                                'status' => 200,
                                 'statusName' => 'readyForChat'
        
                            ],200);
                        }
                    }
                }
            } else {
                return response()->json([
                    'status'    => '403',
                    'message'   => 'You must be logged in to view this page. Please log in to continue.',
                    'statusName' => 'unauthorized'
                ],403);
            }
        }
        
        public function masterChatPageApi()
        {
           if (Auth::guard('api')->user()) {
                $userId         = Auth::guard('api')->user()->id;
                $currencyRow = DB::table('systemflag')->where('name', 'currencySymbol')->first();
            $currency = $currencyRow ? ['name' => $currencyRow->name, 'value' => $currencyRow->value] : ['name' => 'currencySymbol', 'value' => '₹'];
                    
                    $user_balance   = UserWallet::where('userId', $userId)->value('amount');
                    $astrologer     = AiAstrologer::where('type','master')->first();
                    $questions      = [
                        'मेरे राशि चिह्न के अनुसार मेरी सबसे बड़ी ताकतें और कमजोरियाँ क्या हैं?',
                        'मेरे राशि चिह्न के अनुसार मेरे व्यक्तित्व में कौन-सी अनोखी विशेषताएँ होती हैं?',
                        'मेरे लिए सबसे अनुकूल करियर कौन-सा रहेगा?',
                        'मेरे राशि चिह्न के अनुसार मुझे अपने प्रेम संबंधों में किन चीजों पर ध्यान देना चाहिए?',
                        'मेरी राशि के अनुसार मेरे लिए कौन-सी स्वास्थ्य आदतें लाभदायक होंगी?',
                        'किस तरह की आध्यात्मिक या मानसिक प्रथाएँ मेरे राशि चिह्न के अनुसार मेरे लिए फायदेमंद होंगी?',
                        'आने वाले समय में मेरे राशि चिह्न के लिए कौन-से महत्वपूर्ण बदलाव या अवसर हो सकते हैं?',
                        'आने वाले ग्रह गोचर मेरे जीवन में कौन-से बदलाव ला सकते हैं?',
                        'मेरे राशि चिह्न के अनुसार मैं अपने व्यक्तिगत विकास में कैसे सुधार कर सकता हूँ?',
                        'मुझे अपने करियर में सफलता पाने के लिए किन कदमों को उठाना चाहिए?',
                        'मेरे राशि चिह्न के हिसाब से क्या मेरी विवाह या परिवार के जीवन में कोई बड़ा बदलाव हो सकता है?',
                        'मेरे जन्मकुंडली के अनुसार मुझे कौन-सी विशेष ग्रह स्थिति का सामना करना पड़ सकता है?',
                        'मेरी जन्म कुंडली में ग्रहों की स्थिति के आधार पर मुझे किस प्रकार के जीवनसाथी के साथ तालमेल रहेगा?',
                        'क्या मेरी जन्मकुंडली में कोई विशेष राजयोग या लाभ योग है?',
                        'क्या मेरे जीवन में किसी ग्रह की शांति के लिए उपायों की आवश्यकता है?',
                        'मेरी जन्म कुंडली के अनुसार, मुझे किन ग्रहों के मंत्र जाप या तंत्र प्रयोग करने चाहिए?',
                        'मेरे ग्रहों की स्थिति के आधार पर मुझे कौन-सी पूजा या अनुष्ठान करने चाहिए?',
                        'मेरी कुंडली के अनुसार, मेरे लिए कौन-सी राशि का जीवनसाथी सबसे उपयुक्त रहेगा?',
                        'क्या मेरी कुंडली में कोई विवाह दोष (Manglik Dosha) है, और इसका समाधान क्या है?',
                        'क्या मेरी जन्मकुंडली में संतान सुख के लिए शुभ योग हैं?',
                        'मेरे ग्रहों के अनुसार विवाह के लिए कोई विशेष तारीख या समय कौन सा शुभ रहेगा?'
                    ];
                    return response()->json([
                        'user_balance'  => $user_balance,
                        'recordList'    => $astrologer,
                        'currency'      => $currency,
                        'status' => 200,
                    ], 200); 
                } else {
                    return response()->json([
                        'message' => 'Access Denied: You must be logged in to view this page. Please log in to continue.',
                        'status' => 403,
                        'statusName' => 'unauthorized'
                    ], 403); 
                }
            }
            
            public function storeMasterAiChatHistoryApi(Request $request){
                if (Auth::guard('api')->user()) {
                    $userId                     = Auth::guard('api')->user()->id;
                    $aiAstrologer               = AiAstrologer::find($request->astrologer_id);
                    // $user_country               = User::where('id', $userId)->where('country','India')->first();    // commented
                    $user_country               = User::where('id', $userId)->where('countryCode','+91')->first();    // added
                    
                    $inr_usd_conv_rate = DB::table('systemflag')->where('name','UsdtoInr')->select('value')->first();
                    $actualDurationInSeconds    = $request->chat_duration;
                    $minute                     = ceil($actualDurationInSeconds / 60);
                    // if($user_country){
                    //     $aiAstrologer->chat_charge=convertinrtousd($aiAstrologer->chat_charge);
                    // }
                    
                    $aiAstrologer->chat_charge = $user_country ? $aiAstrologer->chat_charge : convertusdtoinr($aiAstrologer->chat_charge);
                    $deductionAmount            = $minute * $aiAstrologer->chat_charge;
                    
                    // is free first time
                     $isFree                    = DB::table('ai_chat_histories')->where('user_id',$userId)->first();
                     
                     if(!empty($isFree)){
                    $aiChatHistory              = AiChatHistory::create([
                        'user_id'               => $userId,
                        'ai_astrologer_id'      => $request->astrologer_id,
                        'chat_duration'         => $request->chat_duration,
                        'chat_rate'             => $aiAstrologer->chat_charge,
                        'is_free'               => 0,
                        'deduction'             => $deductionAmount,
                        'created_at'            => now(),
                        'updated_at'            => now(),
                        'inr_usd_conversion_rate'=>$inr_usd_conv_rate->value,
                    ]);
                    
                    // 
                    $orderRequest = array(
                            'userId'                    => $userId,
                            'orderType'                 => 'aiChat',
                            'totalPayable'              => $deductionAmount,
                            'orderStatus'               => 'Complete',
                            "aiAstrologerId"            => $request->astrologer_id,
                            'totalMin'                  => round($request->chat_duration / 60),
                            'inr_usd_conversion_rate'   =>$inr_usd_conv_rate->value,

                        );
                        DB::Table('order_request')->insert($orderRequest);
                        $Orderid        = DB::getPdo()->lastInsertId();
                        $transaction    = array(
                            'userId'                    => $userId,
                            'amount'                    => $deductionAmount,
                            'isCredit'                  => false,
                            "transactionType"           => 'aiChat',
                            "orderId"                   => $Orderid,
                            "aiAstrologerId"            => $request->astrologer_id,
                            'created_at'                => Carbon::now(),
                            'updated_at'                => Carbon::now(),
                            'inr_usd_conversion_rate'   =>$inr_usd_conv_rate->value,
                        );
                        DB::table('wallettransaction')->insert($transaction);
                        // 
                    
                    $wallet_deduction = UserWallet::where('userId', $userId)->first();
                    if ($wallet_deduction) {
                        // $wallet_deduction->amount -= ($user_country) ? ($deductionAmount * $inr_usd_conv_rate->value) : $deductionAmount;
                        $wallet_deduction->amount -= $deductionAmount;
                        $wallet_deduction->save();
                    } else {
                        return response()->json([
                            'message' => 'Wallet not found.',
                            'status' => 404,
                        ], 404);
                    }
                    
                    // 
                }else{
                        $aiChatHistory = AiChatHistory::create([
                            'user_id'           => $userId,
                            'ai_astrologer_id'  => $request->astrologer_id,
                            'chat_duration'     => $request->chat_duration,
                            // 'chat_min'       => $request->chatMin,
                            'chat_rate'         => $aiAstrologer->chat_charge,
                            'is_free'           => 0,
                            // 'deduction'      => $deduction,
                            'created_at'        => now(),
                            'updated_at'        => now(),
                            'inr_usd_conversion_rate'=>$inr_usd_conv_rate->value,
                        ]);


                        $orderRequest = array(
                            'userId'                    => $userId,
                            'orderType'                 => 'aiChat',
                            'totalPayable'              => $deductionAmount,
                            'orderStatus'               => 'Complete',
                            "aiAstrologerId"            => $request->astrologer_id,
                            'totalMin'                  => round($request->actualDuration / 60),
                            'inr_usd_conversion_rate'   =>$inr_usd_conv_rate->value,

                        );
                        DB::Table('order_request')->insert($orderRequest);
                        $Orderid = DB::getPdo()->lastInsertId();
                        $transaction = array(
                            'userId'                    => $userId,
                            'amount'                    => $deductionAmount,
                            'isCredit'                  => false,
                            "transactionType"           => 'aiChat',
                            "orderId"                   => $Orderid,
                            "aiAstrologerId"            => $request->astrologer_id,
                            'created_at'                => Carbon::now(),
                            'updated_at'                => Carbon::now(),
                            'inr_usd_conversion_rate'   =>$inr_usd_conv_rate->value,
                        );
                        DB::table('wallettransaction')->insert($transaction);

                        $wallet_deduction = UserWallet::where('userId', $userId)->first();
                        if ($wallet_deduction) {
                            // $wallet_deduction->amount -= ($user_country) ? ($deductionAmount * $inr_usd_conv_rate->value) : $deductionAmount;
                            $wallet_deduction->amount -= $deductionAmount;
                            $wallet_deduction->save();
                        } else {
                            return response()->json(['error' => 'Wallet not found.'], 404);
                        }
                    }
                    // 
                    return response()->json([
                        'message' => 'Chat ended successfully!',
                        'status' => 200,
                        ],200);
                } else {
                    return response()->json([
                        'message' => 'Access Denied: You must be logged in to view this page. Please log in to continue.',
                        'status' => 403,
                        'statusName' => 'unauthorized'

                        ], 403);
                }
            }
        }
        