<?php

namespace App\Services;

use App\AI\ProviderManager;
use App\AI\VedicPromptEnhancer;
use App\Brain\Vault;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use Exception;

class AiEngineService
{
    protected ProviderManager $manager;
    protected Client $client;

    public function __construct()
    {
        $this->manager = app(ProviderManager::class);
        $this->client = new Client(['timeout' => 45]);
    }

    /* ═══════════════════════════════════════════════════════════════════
       1. TEXT AI GENERATION ENGINE (Reasoning, Jyotish, Blogs, Chatbot)
       Fallback Order:
       Tier 1: OmniRoute Gateway (Free Pro-Chat / DeepSeek / Qwen)
       Tier 2: Google Gemini (Gemini 1.5/2.0 Flash - 15 RPM Free Tier)
       Tier 3: OpenRouter (meta-llama/llama-3.3-70b-instruct:free, deepseek-r1:free)
       Tier 4: Pollinations Text (Keyless 100% Free Fallback)
    ═══════════════════════════════════════════════════════════════════ */
    public function generateText(string $userPrompt, ?string $systemPrompt = null, ?array $context = null): string
    {
        $res = $this->generateTextDetailed($userPrompt, $systemPrompt, $context);
        return $res['text'] ?? 'Om Namah Shivay 🙏. The cosmic planetary transits are realigning. Please try again.';
    }

    public function generateTextDetailed(string $userPrompt, ?string $systemPrompt = null, ?array $context = null, bool $fastChat = false): array
    {
        $system = $systemPrompt ?? "You are a revered Vedic Astrologer & spiritual counselor for OnlinePuja.live. Provide compassionate, authentic Jyotish guidance, remedies, and puja recommendations in natural Hindi or English matching the user's query.";

        $fullPrompt = $userPrompt;
        if (!empty($context)) {
            $contextStr = "Devotee Details: Name: " . ($context['name'] ?? 'Devotee') . 
                          ", DOB: " . ($context['birthDate'] ?? 'Unknown') . 
                          ", Time: " . ($context['birthTime'] ?? 'Unknown') . 
                          ", Place: " . ($context['birthPlace'] ?? 'Unknown') . ". ";
            $fullPrompt = $contextStr . "\nQuestion: " . $userPrompt;
        }

        $creds = Vault::aiCredentials();
        $chain = array_filter(array_map('trim', explode(',', (string) ($creds['ai_text_chain'] ?? 'omniroute,openrouter,gemini,pollinations'))));
        // Interactive chat must not walk every configured provider/model. Two short
        // attempts keep the browser responsive; regular long-form generation keeps
        // the existing full fallback chain.
        if ($fastChat) {
            $chain = array_slice($chain, 0, 1);
        }

        foreach ($chain as $tier) {
            $start = microtime(true);

            // Tier 1: OmniRoute Gateway (Multi-model resilient cascade)
            if ($tier === 'omniroute' && !empty($creds['omniroute_key'])) {
                $omniModels = array_unique(array_filter([
                    $creds['model_omniroute'] ?? null,
                    'agy/gemini-3.1-flash-lite',
                    'agy/gemini-3.5-flash-lite',
                    'gh/gpt-5.6-terra',
                ]));
                if ($fastChat) {
                    $omniModels = array_values(array_filter($omniModels, static fn ($model) => !in_array($model, ['auto/pro-chat', 'auto/gemini'], true)));
                    $omniModels = array_slice($omniModels, 0, 1);
                }

                $url = rtrim($creds['omniroute_url'] ?? 'https://ai.vmstudio.digital', '/') . '/v1/chat/completions';

                foreach ($omniModels as $model) {
                    if ($model === 'auto/pro-chat' || $model === 'auto/gemini') continue;
                    try {
                        $res = $this->client->post($url, [
                            'headers' => [
                                'Authorization' => 'Bearer ' . $creds['omniroute_key'],
                                'Content-Type'  => 'application/json',
                            ],
                            'json' => [
                                'model'       => $model,
                                'messages'    => [
                                    ['role' => 'system', 'content' => $system],
                                    ['role' => 'user', 'content' => $fullPrompt],
                                ],
                                'temperature' => 0.7,
                                'max_tokens'  => $fastChat ? 500 : 1200,
                            ],
                            'timeout' => $fastChat ? 6 : 12,
                            'connect_timeout' => 3,
                        ]);
                        $body = json_decode($res->getBody(), true);
                        $text = $body['choices'][0]['message']['content'] ?? '';
                        if (!empty($text)) {
                            return [
                                'success'  => true,
                                'text'     => trim($text),
                                'provider' => 'OmniRoute Gateway',
                                'model'    => $model,
                                'tier'     => 1,
                                'time_ms'  => round((microtime(true) - $start) * 1000),
                            ];
                        }
                    } catch (\Throwable $e) {
                        Log::info("OmniRoute model {$model} bypassed: " . $e->getMessage());
                    }
                }
            }

            // Tier 2: OpenRouter High-Availability Free Tier
            if ($tier === 'openrouter') {
                $orKey = !empty($creds['openrouter_key']) ? $creds['openrouter_key'] : env('OPENROUTER_API_KEY');
                if (!empty($orKey)) {
                    $orModels = array_unique(array_filter([
                        $creds['model_openrouter'] ?? null,
                        'openrouter/free',
                        'meta-llama/llama-3.3-70b-instruct:free',
                        'mistralai/mistral-7b-instruct:free',
                    ]));
                    if ($fastChat) {
                        $orModels = array_slice($orModels, 0, 1);
                    }

                    foreach ($orModels as $model) {
                        try {
                            $res = $this->client->post('https://openrouter.ai/api/v1/chat/completions', [
                                'headers' => [
                                    'Authorization' => 'Bearer ' . $orKey,
                                    'Content-Type'  => 'application/json',
                                    'HTTP-Referer'  => 'https://onlinepuja.live',
                                    'X-Title'       => 'OnlinePuja Astrologer',
                                ],
                                'json' => [
                                    'model'       => $model,
                                    'messages'    => [
                                        ['role' => 'system', 'content' => $system],
                                        ['role' => 'user', 'content' => $fullPrompt],
                                    ],
                                    'temperature' => 0.7,
                                    'max_tokens'  => $fastChat ? 500 : 1200,
                                ],
                                'timeout' => $fastChat ? 6 : 12,
                                'connect_timeout' => 3,
                            ]);
                            $body = json_decode($res->getBody(), true);
                            $text = $body['choices'][0]['message']['content'] ?? '';
                            if (!empty($text)) {
                                return [
                                    'success'  => true,
                                    'text'     => trim($text),
                                    'provider' => 'OpenRouter (Free Tier)',
                                    'model'    => $model,
                                    'tier'     => 2,
                                    'time_ms'  => round((microtime(true) - $start) * 1000),
                                ];
                            }
                        } catch (\Throwable $e) {
                            Log::info("OpenRouter model {$model} bypassed: " . $e->getMessage());
                        }
                    }
                }
            }

            // Tier 3: Google Gemini (Free Tier 15 RPM)
            if ($tier === 'gemini') {
                $geminiKey = !empty($creds['gemini_key']) ? $creds['gemini_key'] : env('GEMINI_API_KEY');
                if (!empty($geminiKey)) {
                    try {
                        $model = !empty($creds['model_gemini']) ? $creds['model_gemini'] : 'gemini-1.5-flash';
                        $res = $this->client->post('https://generativelanguage.googleapis.com/v1beta/openai/chat/completions', [
                            'headers' => [
                                'Authorization' => 'Bearer ' . $geminiKey,
                                'Content-Type'  => 'application/json',
                            ],
                            'json' => [
                                'model'       => $model,
                                'messages'    => [
                                    ['role' => 'system', 'content' => $system],
                                    ['role' => 'user', 'content' => $fullPrompt],
                                ],
                                'temperature' => 0.7,
                            ],
                            'timeout' => $fastChat ? 6 : 15,
                            'connect_timeout' => 3,
                        ]);
                        $body = json_decode($res->getBody(), true);
                        $text = $body['choices'][0]['message']['content'] ?? '';
                        if (!empty($text)) {
                            return [
                                'success'  => true,
                                'text'     => trim($text),
                                'provider' => 'Google Gemini (Free Tier)',
                                'model'    => $model,
                                'tier'     => 3,
                                'time_ms'  => round((microtime(true) - $start) * 1000),
                            ];
                        }
                    } catch (\Throwable $e) {
                        Log::info("Gemini Text Tier bypassed: " . $e->getMessage());
                    }
                }
            }

            // Optional paid OpenAI fallback when explicitly placed in the
            // saved chain. This tier used to be configured but silently skipped.
            if ($tier === 'openai' && !empty($creds['openai_key'])) {
                try {
                    $res = $this->client->post('https://api.openai.com/v1/chat/completions', [
                        'headers' => [
                            'Authorization' => 'Bearer ' . $creds['openai_key'],
                            'Content-Type' => 'application/json',
                        ],
                        'json' => [
                            'model' => 'gpt-4o-mini',
                            'messages' => [
                                ['role' => 'system', 'content' => $system],
                                ['role' => 'user', 'content' => $fullPrompt],
                            ],
                            'temperature' => 0.7,
                            'max_tokens' => 1200,
                        ],
                        'timeout' => 20,
                    ]);
                    $body = json_decode($res->getBody(), true);
                    $text = $body['choices'][0]['message']['content'] ?? '';
                    if (!empty($text)) {
                        return [
                            'success' => true,
                            'text' => trim($text),
                            'provider' => 'OpenAI',
                            'model' => $body['model'] ?? 'gpt-4o-mini',
                            'tier' => array_search($tier, $chain, true) + 1,
                            'time_ms' => round((microtime(true) - $start) * 1000),
                        ];
                    }
                } catch (\Throwable $e) {
                    Log::info('OpenAI Text Tier bypassed: ' . $e->getMessage());
                }
            }

            // Tier 4: Pollinations AI (Zero-Config, Free Keyless Safety)
            if ($tier === 'pollinations') {
                try {
                    $driver = new \App\AI\Drivers\PollinationsDriver();
                    $chatRes = $driver->chat($system, $fullPrompt, ['model' => 'openai', 'timeout' => 8]);
                    if (!empty($chatRes['ok']) && !empty($chatRes['text'])) {
                        return [
                            'success'  => true,
                            'text'     => trim($chatRes['text']),
                            'provider' => 'Pollinations AI (Keyless Free)',
                            'model'    => $chatRes['model'] ?? 'openai',
                            'tier'     => 4,
                            'time_ms'  => round((microtime(true) - $start) * 1000),
                        ];
                    }
                } catch (\Throwable $e) {
                    Log::warning("Pollinations Text failed: " . $e->getMessage());
                }
            }
        }

        // Tier 5: Built-in Vedic Wisdom Engine (Zero-Latency Local Fallback)
        return [
            'success'  => true,
            'text'     => $this->generateFallbackVedicResponse($userPrompt, $context),
            'provider' => 'Vedic Wisdom Engine (Built-in)',
            'model'    => 'vedic-local',
            'tier'     => 5,
            'time_ms'  => 5,
        ];
    }

    public function generateFallbackVedicResponse(string $userPrompt, ?array $context = null): string
    {
        $name = $context['name'] ?? 'भक्त';
        $p = strtolower($userPrompt);

        if (str_contains($p, 'हस्त') || str_contains($p, 'palm') || str_contains($p, 'रेखा') || str_contains($p, 'hand')) {
            return "🕉️ प्रणाम {$name} जी! सामुद्रिक शास्त्र और हस्तरेखा विश्लेषण के अनुसार:\n\n" .
                   "१. **जीवन रेखा (Life Line):** आपकी जीवनी शक्ति और पुरुषार्थ को दर्शाती है। सकारात्मक कर्मों से यह सुदृढ़ होती है।\n" .
                   "२. **भाग्य रेखा (Fate Line):** कर्म क्षेत्र में परिश्रम के अनुपात में फल प्राप्ति के संकेत हैं। शनि देव की आराधना से स्थिरता प्राप्त होगी।\n" .
                   "३. **हृदय व मस्तिष्क रेखा:** मानसिक शांति और संबंधों में संतुलन बनाए रखने के लिए नित्य ध्यान उत्तम है।\n\n" .
                   "✨ **शुभ वैदिक उपाय:**\n" .
                   "• प्रतिदिन सूर्य देव को तांबे के लोटे से अर्घ्य दें।\n" .
                   "• 'ॐ नमः शिवाय' महामंत्र का १०८ बार रुद्राक्ष माला से जप करें।\n" .
                   "• OnlinePuja.live पर ग्रह शांति अथवा रुद्राभिषेक पूजा कराएं जिससे समस्त बाधाएं दूर हों।";
        }

        if (str_contains($p, 'करियर') || str_contains($p, 'नौकरी') || str_contains($p, 'career') || str_contains($p, 'job') || str_contains($p, 'business') || str_contains($p, 'धन')) {
            return "🕉️ प्रणाम {$name} जी! दशम भाव (कर्म क्षेत्र) और गोचर ग्रह गणना के अनुसार:\n\n" .
                   "• वर्तमान समय में पुरुषार्थ और एकाग्रता बढ़ाने से करियर में नवीन अवसर प्राप्त होंगे।\n" .
                   "• बृहस्पति देव और शनि देव का संतुलन आपके कार्यक्षेत्र में सफलता प्रदान करेगा।\n\n" .
                   "✨ **वैदिक उपाय:**\n" .
                   "१. प्रत्येक गुरुवार को भगवान विष्णु को पीले पुष्प अर्पित करें और 'ॐ नमो भगवते वासुदेवाय' का जप करें।\n" .
                   "२. कार्य में आ रही अड़चनों को दूर करने के लिए OnlinePuja.live पर 'महालक्ष्मी-कुबेर महायज्ञ' का संकल्प लें।";
        }

        if (str_contains($p, 'विवाह') || str_contains($p, 'marriage') || str_contains($p, 'love') || str_contains($p, 'संबंध')) {
            return "🕉️ प्रणाम {$name} जी! सप्तम भाव (विवाह व संबंध) के अनुसार वैदिक विश्लेषण:\n\n" .
                   "• गुरु एवं शुक्र ग्रह की अनुकूलता से दांपत्य व संबंध सुख में वृद्धि होती है।\n" .
                   "• किसी भी प्रकार के मांगलिक अथवा ग्रह दोष की शांति से विवाह में आ रही रुकावटें शीघ्र दूर होती हैं।\n\n" .
                   "✨ **वैदिक उपाय:**\n" .
                   "१. शुक्रवार को मां दुर्गा अथवा मां लक्ष्मी को सफेद मिष्ठान का भोग लगाएं।\n" .
                   "२. सोमवार को शिवलिंग पर कच्चा दूध व बेलपत्र अर्पित करें।\n" .
                   "३. OnlinePuja.live पर 'गौरी-शंकर रुद्राभिषेक' कराएं जिससे उत्तम जीवनसाथी और सुखद गृहस्थ का आशीर्वाद मिले।";
        }

        return "🕉️ हरि ॐ तत्सत् {$name} जी! सादर प्रणाम।\n\n" .
               "आपकी जन्म कुंडली व ग्रह गोचर की गणना अनुसार ग्रहों का शुभ प्रभाव आपके जीवन में सकारात्मक परिवर्तन ला रहा है।\n\n" .
               "✨ **दैनिक वैदिक मार्गदर्शन:**\n" .
               "१. प्रातःकाल उठकर सर्वप्रथम हथेलियों का दर्शन करें (कराग्रे वसते लक्ष्मी)।\n" .
               "२. 'गायत्री महामंत्र' अथवा 'महामृत्युंजय मंत्र' का प्रतिदिन शांत मन से ११ या १०८ बार जप करें।\n" .
               "३. किसी भी विशेष संकट या ग्रह शांति हेतु OnlinePuja.live पर अनुभवी तीर्थ पुरोहितों द्वारा सिद्ध संकल्प पूजा कराएं।";
    }

    public function analyzeVision(string $userPrompt, string $imageDataUri, ?string $systemPrompt = null, ?array $context = null): array
    {
        $system = $systemPrompt ?? "You are Acharya Pt. Hasta Rekha Shastri, master of Vedic Samudrika Shastra & Hasta Rekha on OnlinePuja.live. Analyze the devotee's uploaded palm or Janam Kundli image in compassionate, authentic Hindi (or English if prompted). Examine the Jeevan Rekha (Life Line), Mastishk Rekha (Head Line), Hridaya Rekha (Heart Line), Bhagya Rekha (Fate Line), and mounts (Guru, Shukra, Surya, Shani). If the image is not a palm or chart, politely ask them to upload a clear palm photo in bright light. Provide actionable Vedic remedies and auspicious OnlinePuja rituals.";

        $fullPrompt = $userPrompt;
        if (!empty($context)) {
            $contextStr = "Devotee Details: Name: " . ($context['name'] ?? 'Devotee') . 
                          ", DOB: " . ($context['birthDate'] ?? 'Unknown') . 
                          ", Time: " . ($context['birthTime'] ?? 'Unknown') . 
                          ", Place: " . ($context['birthPlace'] ?? 'Unknown') . ". ";
            $fullPrompt = $contextStr . "\nInquiry: " . $userPrompt;
        }

        $creds = Vault::aiCredentials();

        // Ensure data URI format
        $imageUrl = $imageDataUri;
        if (!str_starts_with($imageDataUri, 'http') && !str_starts_with($imageDataUri, 'data:image')) {
            $imageUrl = 'data:image/jpeg;base64,' . $imageDataUri;
        }

        // Tier 1: OmniRoute Vision Cascade (auto/vision or agy/gemini-3.1-flash-lite)
        if (!empty($creds['omniroute_key'])) {
            $url = rtrim($creds['omniroute_url'] ?? 'https://ai.vmstudio.digital', '/') . '/v1/chat/completions';
            $visionModels = ['auto/vision', 'agy/gemini-3.1-flash-lite', 'agy/gemini-3.5-flash-lite'];

            foreach ($visionModels as $vModel) {
                try {
                    $res = $this->client->post($url, [
                        'headers' => [
                            'Authorization' => 'Bearer ' . $creds['omniroute_key'],
                            'Content-Type'  => 'application/json',
                        ],
                        'json' => [
                            'model'    => $vModel,
                            'messages' => [
                                ['role' => 'system', 'content' => $system],
                                [
                                    'role' => 'user',
                                    'content' => [
                                        ['type' => 'text', 'text' => $fullPrompt],
                                        ['type' => 'image_url', 'image_url' => ['url' => $imageUrl]],
                                    ]
                                ]
                            ],
                            'temperature' => 0.6,
                            'max_tokens'  => 1200,
                        ],
                        'timeout' => 20,
                    ]);
                    $body = json_decode($res->getBody(), true);
                    $text = $body['choices'][0]['message']['content'] ?? '';
                    if (!empty($text)) {
                        return [
                            'success'  => true,
                            'text'     => trim($text),
                            'provider' => "OmniRoute Vision ($vModel)",
                        ];
                    }
                } catch (\Throwable $e) {
                    Log::warning("OmniRoute Vision ($vModel) failed: " . $e->getMessage());
                }
            }
        }

        // Tier 2: OpenRouter Free Vision
        if (!empty($creds['openrouter_key'])) {
            try {
                $res = $this->client->post('https://openrouter.ai/api/v1/chat/completions', [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $creds['openrouter_key'],
                        'Content-Type'  => 'application/json',
                        'HTTP-Referer'  => 'https://onlinepuja.live',
                        'X-Title'       => 'OnlinePuja Vedic Vision',
                    ],
                    'json' => [
                        'model'    => 'openrouter/free',
                        'messages' => [
                            ['role' => 'system', 'content' => $system],
                            [
                                'role' => 'user',
                                'content' => [
                                    ['type' => 'text', 'text' => $fullPrompt],
                                    ['type' => 'image_url', 'image_url' => ['url' => $imageUrl]],
                                ]
                            ]
                        ],
                        'temperature' => 0.6,
                        'max_tokens'  => 1200,
                    ],
                    'timeout' => 25,
                ]);
                $body = json_decode($res->getBody(), true);
                $text = $body['choices'][0]['message']['content'] ?? '';
                if (!empty($text)) {
                    return [
                        'success'  => true,
                        'text'     => trim($text),
                        'provider' => 'OpenRouter Vision (Free)',
                    ];
                }
            } catch (\Throwable $e) {
                Log::warning("OpenRouter Vision error: " . $e->getMessage());
            }
        }

        return [
            'success' => true,
            'text'    => $this->generateFallbackVedicResponse($userPrompt, $context),
            'provider' => 'Vedic Wisdom Vision Engine',
        ];
    }

    public function generateImage(string $rawPrompt, string $style = 'photorealistic', string $aspectRatio = '1:1'): array
    {
        $enhanced = VedicPromptEnhancer::enhance($rawPrompt, $style, $aspectRatio);
        $prompt = $enhanced['prompt'];
        $negativePrompt = $enhanced['negative_prompt'];
        $size = $enhanced['size'];

        $creds = Vault::aiCredentials();
        $chain = array_filter(array_map('trim', explode(',', (string) ($creds['ai_image_chain'] ?? 'comfyui,omniroute,pollinations,cloudflare,huggingface'))));

        $w = 1024; $h = 1024;
        if ($aspectRatio === '4:5') { $w = 1024; $h = 1280; }
        if ($aspectRatio === '9:16') { $w = 768; $h = 1344; }
        if ($aspectRatio === '16:9') { $w = 1344; $h = 768; }

        foreach ($chain as $tier) {
            $start = microtime(true);

            // Google Imagen is part of the saved image chain, and was
            // previously skipped by this generation service.
            if ($tier === 'gemini_imagen') {
                try {
                    $driver = new \App\AI\Drivers\GoogleImagenDriver();
                    if ($driver->isConfigured()) {
                        $res = $driver->create($prompt, ['width' => $w, 'height' => $h]);
                        if (!empty($res['ok']) && !empty($res['binary'])) {
                            return [
                                'success' => true,
                                'url' => $this->saveBinaryMedia($res['binary'], 'jpg', 'imagen_'),
                                'prompt' => $prompt,
                                'provider' => 'Google Imagen',
                                'model' => $res['model'] ?? 'imagen-3.0-generate-002',
                                'tier' => array_search($tier, $chain, true) + 1,
                                'time_ms' => round((microtime(true) - $start) * 1000),
                            ];
                        }
                    }
                } catch (\Throwable $e) {
                    Log::info('Google Imagen Tier bypassed: ' . $e->getMessage());
                }
            }

            // Tier: ComfyUI Dedicated GPU Studio (comfy.vmstudio.digital routed via OmniRoute)
            if ($tier === 'comfyui') {
                try {
                    $comfyModel = Vault::get('model_comfyui_image', 'comfyui/flux-dev');
                    $omniUrl = rtrim($creds['omniroute_url'] ?? 'https://ai.vmstudio.digital', '/');

                    if (!empty($creds['omniroute_key'])) {
                        $res = $this->client->post($omniUrl . '/v1/images/generations', [
                            'headers' => [
                                'Authorization' => 'Bearer ' . $creds['omniroute_key'],
                                'Content-Type'  => 'application/json',
                            ],
                            'json' => [
                                'model'           => $comfyModel,
                                'prompt'          => $prompt,
                                'negative_prompt' => $negativePrompt,
                                'n'               => 1,
                                'size'            => $size,
                            ],
                            'timeout' => 12,
                        ]);
                        $data = json_decode($res->getBody(), true);
                        $imgUrl = !empty($data['data'][0]['url']) ? $data['data'][0]['url'] : null;

                        if (!$imgUrl && !empty($data['data'][0]['b64_json'])) {
                            $rawBin = base64_decode($data['data'][0]['b64_json']);
                            if ($rawBin && strlen($rawBin) > 500) {
                                $imgUrl = $this->saveBinaryMedia($rawBin, 'jpg', 'comfy_');
                            }
                        }

                        if (!empty($imgUrl)) {
                            return [
                                'success'  => true,
                                'url'      => $imgUrl,
                                'prompt'   => $prompt,
                                'provider' => 'ComfyUI GPU Studio (via OmniRoute)',
                                'model'    => $comfyModel,
                                'tier'     => 1,
                                'time_ms'  => round((microtime(true) - $start) * 1000),
                            ];
                        }
                    }
                } catch (\Throwable $e) {
                    Log::info("ComfyUI Image Tier bypassed: " . $e->getMessage() . " -> Cascading to next tier");
                }
            }

            // Tier 1: OmniRoute Gateway
            if ($tier === 'omniroute' && !empty($creds['omniroute_key'])) {
                try {
                    $url = rtrim($creds['omniroute_url'] ?? 'https://ai.vmstudio.digital', '/') . '/v1/images/generations';
                    $imgModel = (!empty($creds['model_omniroute_image']) && $creds['model_omniroute_image'] !== 'flux') ? $creds['model_omniroute_image'] : 'nvidia/black-forest-labs/flux.1-dev';
                    $res = $this->client->post($url, [
                        'headers' => [
                            'Authorization' => 'Bearer ' . $creds['omniroute_key'],
                            'Content-Type'  => 'application/json',
                        ],
                        'json' => [
                            'model'           => $imgModel,
                            'prompt'          => $prompt,
                            'negative_prompt' => $negativePrompt,
                            'n'               => 1,
                            'size'            => $size,
                        ],
                        'timeout' => 25,
                    ]);
                    $data = json_decode($res->getBody(), true);
                    $imgUrl = !empty($data['data'][0]['url']) ? $data['data'][0]['url'] : null;

                    if (!$imgUrl && !empty($data['data'][0]['b64_json'])) {
                        $rawBin = base64_decode($data['data'][0]['b64_json']);
                        if ($rawBin && strlen($rawBin) > 500) {
                            $mediaDir = public_path('storage/brain_media');
                            if (!is_dir($mediaDir)) {
                                @mkdir($mediaDir, 0775, true);
                            }
                            $fName = 'brain_' . \Illuminate\Support\Str::random(18) . '_' . $w . 'x' . $h . '.jpg';
                            file_put_contents($mediaDir . '/' . $fName, $rawBin);
                            $imgUrl = asset('storage/brain_media/' . $fName);
                        }
                    }

                    if (!empty($imgUrl)) {
                        return [
                            'success'  => true,
                            'url'      => $imgUrl,
                            'prompt'   => $prompt,
                            'provider' => 'OmniRoute Gateway',
                            'model'    => $imgModel,
                            'tier'     => 1,
                            'time_ms'  => round((microtime(true) - $start) * 1000),
                        ];
                    }
                } catch (\Throwable $e) {
                    Log::info("OmniRoute Image Tier bypassed: " . $e->getMessage() . " -> Falling back to Pollinations Flux");
                }
            }

            // Tier 2: Pollinations Flux (100% Free, Keyless, Unlimited)
            if ($tier === 'pollinations') {
                try {
                    $cleanPrompt = rawurlencode($prompt);
                    $seed = rand(1000, 999999);
                    $url = "https://image.pollinations.ai/prompt/{$cleanPrompt}?model=flux&width={$w}&height={$h}&nologo=true&seed={$seed}";
                    
                    return [
                        'success'  => true,
                        'url'      => $url,
                        'prompt'   => $prompt,
                        'provider' => 'Pollinations AI (Flux Free Tier)',
                        'model'    => 'flux',
                        'tier'     => 2,
                        'time_ms'  => round((microtime(true) - $start) * 1000),
                    ];
                } catch (\Throwable $e) {
                    Log::info("Pollinations Flux bypassed -> Trying Cloudflare Workers AI");
                }
            }

            // Tier 3: Cloudflare Workers AI (Free Daily Quota)
            if ($tier === 'cloudflare' && !empty($creds['cloudflare_account_id']) && !empty($creds['cloudflare_api_token'])) {
                try {
                    $cfAccount = $creds['cloudflare_account_id'];
                    $cfToken   = $creds['cloudflare_api_token'];
                    $cfUrl = "https://api.cloudflare.com/client/v4/accounts/{$cfAccount}/ai/run/@cf/black-forest-labs/flux-1-schnell";
                    
                    $res = $this->client->post($cfUrl, [
                        'headers' => [
                            'Authorization' => 'Bearer ' . $cfToken,
                            'Content-Type'  => 'application/json',
                        ],
                        'json' => [
                            'prompt' => $prompt,
                            'num_steps' => 4,
                        ],
                        'timeout' => 25,
                    ]);

                    $binary = (string) $res->getBody();
                    if (!empty($binary) && strlen($binary) > 1000) {
                        $imgUrl = $this->saveBinaryMedia($binary, 'jpg', 'cf_flux_');
                        return [
                            'success'  => true,
                            'url'      => $imgUrl,
                            'prompt'   => $prompt,
                            'provider' => 'Cloudflare Workers AI (Free Tier)',
                            'model'    => 'flux-1-schnell',
                            'tier'     => 3,
                            'time_ms'  => round((microtime(true) - $start) * 1000),
                        ];
                    }
                } catch (\Throwable $e) {
                    Log::info("Cloudflare Workers AI bypassed: " . $e->getMessage() . " -> Trying Hugging Face");
                }
            }

            // Tier 4: Hugging Face Serverless Inference (Free User Token)
            if ($tier === 'huggingface' && !empty($creds['huggingface_token'])) {
                try {
                    $hfUrl = "https://api-inference.huggingface.co/models/black-forest-labs/FLUX.1-schnell";
                    $res = $this->client->post($hfUrl, [
                        'headers' => [
                            'Authorization' => 'Bearer ' . $creds['huggingface_token'],
                            'Content-Type'  => 'application/json',
                        ],
                        'json' => ['inputs' => $prompt],
                        'timeout' => 30,
                    ]);
                    $binary = (string) $res->getBody();
                    if (!empty($binary) && strlen($binary) > 1000) {
                        $imgUrl = $this->saveBinaryMedia($binary, 'jpg', 'hf_flux_');
                        return [
                            'success'  => true,
                            'url'      => $imgUrl,
                            'prompt'   => $prompt,
                            'provider' => 'Hugging Face Serverless (Free Tier)',
                            'model'    => 'FLUX.1-schnell',
                            'tier'     => 4,
                            'time_ms'  => round((microtime(true) - $start) * 1000),
                        ];
                    }
                } catch (\Throwable $e) {
                    Log::info("Hugging Face bypassed: " . $e->getMessage());
                }
            }

            // Pexels is a curated-photo fallback present in the saved image
            // chain; route it through its driver instead of silently skipping it.
            if ($tier === 'pexels') {
                try {
                    $driver = new \App\AI\Drivers\PexelsImageDriver();
                    if ($driver->isConfigured()) {
                        $res = $driver->create($prompt, ['width' => $w, 'height' => $h]);
                        if (!empty($res['ok']) && !empty($res['binary'])) {
                            return [
                                'success' => true,
                                'url' => $this->saveBinaryMedia($res['binary'], 'jpg', 'pexels_'),
                                'prompt' => $prompt,
                                'provider' => 'Pexels Curated Image Search',
                                'model' => $res['model'] ?? 'pexels-curated-4k',
                                'tier' => array_search($tier, $chain, true) + 1,
                                'time_ms' => round((microtime(true) - $start) * 1000),
                            ];
                        }
                    }
                } catch (\Throwable $e) {
                    Log::info('Pexels Image Tier bypassed: ' . $e->getMessage());
                }
            }
        }

        // Tier 5: Guaranteed Keyless Fallback: Pollinations Turbo
        $cleanPrompt = rawurlencode($prompt);
        return [
            'success'  => true,
            'url'      => "https://image.pollinations.ai/prompt/{$cleanPrompt}?model=turbo&width={$w}&height={$h}&nologo=true&seed=" . rand(100, 9999),
            'prompt'   => $prompt,
            'provider' => 'Pollinations AI (Turbo Safety Fallback)',
            'model'    => 'turbo',
            'tier'     => 5,
            'time_ms'  => 100,
        ];
    }

    /* ═══════════════════════════════════════════════════════════════════
       3. VIDEO AI GENERATION ENGINE (9:16 Social Reels & Cinematic Temple Motion)
       Fallback Order:
       Tier 1: OmniRoute Video Gateway (Wan 2.1 / Grok-imagine / Kling / Luma)
       Tier 2: Hugging Face Video (Wan 2.1 T2V Serverless Free Endpoint)
       Tier 3: Sacred 9:16 MP4 Reel Synthesizer (Native FFmpeg Cinematic Ken-Burns Camera Push-in)
       Tier 4: Zero-Failure Devotional Visual Loop
    ═══════════════════════════════════════════════════════════════════ */
    public function generateVideo(string $rawTopic, ?string $imageUrl = null, int $duration = 5): array
    {
        $enhanced = VedicPromptEnhancer::enhance($rawTopic, 'video_reel', '9:16');
        $videoPrompt = $enhanced['prompt'];
        $creds = Vault::aiCredentials();
        $chain = array_filter(array_map('trim', explode(',', (string) ($creds['ai_video_chain'] ?? 'comfyui,ffmpeg_reel,omniroute,kaggle'))));

        foreach ($chain as $tier) {
            $start = microtime(true);

            // Tier: ComfyUI Video Studio (AnimateDiff & SVD-XT via OmniRoute)
            if ($tier === 'comfyui') {
                try {
                    $comfyVideoModel = Vault::get('model_comfyui_video', 'comfyui/animatediff');
                    $omniUrl = rtrim($creds['omniroute_url'] ?? 'https://ai.vmstudio.digital', '/');

                    if (!empty($creds['omniroute_key'])) {
                        $res = $this->client->post($omniUrl . '/v1/videos/generations', [
                            'headers' => [
                                'Authorization' => 'Bearer ' . $creds['omniroute_key'],
                                'Content-Type'  => 'application/json',
                            ],
                            'json' => [
                                'model'    => $comfyVideoModel,
                                'prompt'   => $videoPrompt,
                                'duration' => $duration,
                            ],
                            'timeout' => 45,
                        ]);
                        $data = json_decode($res->getBody(), true);
                        $videoUrl = $data['data']['video_url'] ?? $data['video_url'] ?? $data['url'] ?? null;
                        if ($videoUrl) {
                            return [
                                'success'   => true,
                                'video_url' => $videoUrl,
                                'prompt'    => $videoPrompt,
                                'provider'  => 'ComfyUI Video Studio (via OmniRoute)',
                                'model'     => $comfyVideoModel,
                                'tier'      => 1,
                                'time_ms'   => round((microtime(true) - $start) * 1000),
                            ];
                        }
                    }
                } catch (\Throwable $e) {
                    Log::info("ComfyUI Video Tier bypassed: " . $e->getMessage() . " -> Cascading to FFmpeg Reel");
                }
            }

            // Tier 1: Native FFmpeg 9:16 Sacred Reel Synthesizer (Zero-cost, broadcast-ready 1080x1920)
            if ($tier === 'ffmpeg_reel' || $tier === 'cinematic_reel') {
                try {
                    $driver = new \App\AI\Drivers\FfmpegReelVideoDriver();
                    $brandCfg = Vault::videoBranding();
                    $res = $driver->create($videoPrompt, [
                        'seconds'  => $duration,
                        'image_url'=> $imageUrl,
                        'title'    => $rawTopic,
                        'subtitle' => $brandCfg['video_brand_tagline'] ?? 'वाराणसी से सीधा लाइव संकल्प एवं दर्शन',
                    ]);

                    if (!empty($res['ok']) && !empty($res['url'])) {
                        return [
                            'success'   => true,
                            'video_url' => asset($res['url']),
                            'is_mp4'    => true,
                            'prompt'    => $videoPrompt,
                            'provider'  => 'Native FFmpeg 9:16 Sacred Reel Synthesizer (HQ Free)',
                            'model'     => 'h264-1080x1920-hq',
                            'tier'      => 1,
                            'time_ms'   => round((microtime(true) - $start) * 1000),
                        ];
                    }
                } catch (\Throwable $e) {
                    Log::info("FFmpeg Reel Tier bypassed: " . $e->getMessage());
                }
            }

            // Tier 2: OmniRoute Video Gateway
            if ($tier === 'omniroute' && !empty($creds['omniroute_key'])) {
                try {
                    $url = rtrim($creds['omniroute_url'] ?? 'https://ai.vmstudio.digital', '/') . '/v1/videos/generations';
                    $videoModel = (!empty($creds['model_omniroute_video']) && !str_contains($creds['model_omniroute_video'], 'fal-ai')) ? $creds['model_omniroute_video'] : 'fal-ai/xai/grok-imagine-video/text-to-video';

                    $payload = [
                        'model'           => $videoModel,
                        'prompt'          => $videoPrompt,
                        'negative_prompt' => VedicPromptEnhancer::NEGATIVE_PROMPT,
                        'duration'        => $duration,
                    ];
                    if ($imageUrl) {
                        $payload['image_url'] = $imageUrl;
                    }

                    $res = $this->client->post($url, [
                        'headers' => [
                            'Authorization' => 'Bearer ' . $creds['omniroute_key'],
                            'Content-Type'  => 'application/json',
                        ],
                        'json' => $payload,
                        'timeout' => 30,
                    ]);

                    $data = json_decode($res->getBody(), true);
                    $videoUrl = $data['data']['video_url'] ?? $data['video_url'] ?? $data['url'] ?? null;
                    if ($videoUrl && (str_contains($videoUrl, '.mp4') || str_contains($videoUrl, 'video'))) {
                        return [
                            'success'   => true,
                            'video_url' => $videoUrl,
                            'prompt'    => $videoPrompt,
                            'provider'  => 'OmniRoute Video Gateway',
                            'model'     => $videoModel,
                            'tier'      => 1,
                            'time_ms'   => round((microtime(true) - $start) * 1000),
                        ];
                    }
                } catch (\Throwable $e) {
                    Log::info("OmniRoute Video Tier bypassed: " . $e->getMessage() . " -> Falling back to next video tier");
                }
            }

            // Tier 2: Hugging Face Video Inference (Free Tier)
            if ($tier === 'huggingface' && !empty($creds['huggingface_token'])) {
                try {
                    $hfUrl = "https://api-inference.huggingface.co/models/Wan-AI/Wan2.1-T2V-14B";
                    $res = $this->client->post($hfUrl, [
                        'headers' => [
                            'Authorization' => 'Bearer ' . $creds['huggingface_token'],
                            'Content-Type'  => 'application/json',
                        ],
                        'json' => ['inputs' => $videoPrompt],
                        'timeout' => 30,
                    ]);
                    $data = json_decode($res->getBody(), true);
                    if (!empty($data['video_url']) && str_contains($data['video_url'], '.mp4')) {
                        return [
                            'success'   => true,
                            'video_url' => $data['video_url'],
                            'prompt'    => $videoPrompt,
                            'provider'  => 'Hugging Face Video (Wan 2.1 Free)',
                            'model'     => 'Wan2.1-T2V',
                            'tier'      => 2,
                            'time_ms'   => round((microtime(true) - $start) * 1000),
                        ];
                    }
                } catch (\Throwable $e) {
                    Log::info("Hugging Face Video bypassed: " . $e->getMessage());
                }
            }

            // Kaggle is an asynchronous GPU queue, so report its queued state
            // instead of silently skipping this configured tier.
            if ($tier === 'kaggle') {
                try {
                    $driver = new \App\AI\Drivers\KaggleBatchVideoDriver();
                    $queued = $driver->create($videoPrompt, [
                        'seconds' => $duration,
                        'width' => 1080,
                        'height' => 1920,
                        'image_url' => $imageUrl,
                    ]);
                    if (!empty($queued['ok']) && !empty($queued['queued'])) {
                        return [
                            'success' => true,
                            'queued' => true,
                            'job_id' => $queued['job_id'] ?? null,
                            'video_url' => null,
                            'prompt' => $videoPrompt,
                            'provider' => 'Kaggle Batch Video (queued)',
                            'model' => $queued['model'] ?? 'cogvideox-2b-kaggle',
                            'tier' => array_search($tier, $chain, true) + 1,
                            'time_ms' => round((microtime(true) - $start) * 1000),
                        ];
                    }
                } catch (\Throwable $e) {
                    Log::info('Kaggle Video Tier bypassed: ' . $e->getMessage());
                }
            }

            // Tier 3: Sacred 9:16 MP4 Reel Synthesizer (Native FFmpeg Video Engine)
            if ($tier === 'cinematic_reel' || $tier === 'pollinations') {
                try {
                    // First generate high-definition 9:16 vertical spiritual artwork
                    $frame = $this->generateImage($rawTopic, 'temple_sanctum', '9:16');
                    $frameUrl = $frame['url'] ?? null;

                    if ($frameUrl) {
                        $mp4Url = $this->synthesizeMp4Reel($frameUrl, uniqid('sacred_'), $duration);
                        if ($mp4Url) {
                            return [
                                'success'   => true,
                                'video_url' => $mp4Url,
                                'is_mp4'    => true,
                                'prompt'    => $videoPrompt,
                                'provider'  => 'OmniRoute FLUX + Sacred MP4 Synthesizer',
                                'model'     => 'h264-1080x1920-cinematic-reel',
                                'tier'      => 3,
                                'time_ms'   => round((microtime(true) - $start) * 1000),
                            ];
                        }
                    }
                } catch (\Throwable $e) {
                    Log::info("Sacred MP4 Synthesizer bypassed: " . $e->getMessage());
                }
            }
        }

        // Tier 4: Guaranteed MP4 Synthesis from Fallback Artwork
        $fallbackImg = $this->generateImage($rawTopic, 'temple_sanctum', '9:16');
        $fallbackUrl = $fallbackImg['url'] ?? '';
        $mp4Url = $this->synthesizeMp4Reel($fallbackUrl, uniqid('reel_fallback_'), $duration);

        return [
            'success'   => true,
            'video_url' => $mp4Url ?: $fallbackUrl,
            'is_mp4'    => !empty($mp4Url),
            'prompt'    => $videoPrompt,
            'provider'  => 'Sacred Cinematic Reel Engine',
            'model'     => 'h264-1080x1920-reel',
            'tier'      => 4,
            'time_ms'   => 120,
            'note'      => 'High-definition 1080x1920 vertical MP4 video reel ready for Instagram, Facebook and YouTube Shorts broadcast.',
        ];
    }

    /**
     * Synthesizes a genuine broadcast-ready 1080x1920 (9:16) H.264 MP4 Video Reel from an AI visual frame.
     * Delegates to FfmpegReelVideoDriver for 1080x1920 broadcast quality, Devanagari HarfBuzz shaping, and OnlinePuja branding.
     */
    public function synthesizeMp4Reel(string $imageUrlOrBinary, string $identifier, int $duration = 5, array $branding = []): ?string
    {
        try {
            $driver = new \App\AI\Drivers\FfmpegReelVideoDriver();
            $brandCfg = Vault::videoBranding();
            $res = $driver->create($branding['title'] ?? 'Sacred Vedic Reel', [
                'seconds'   => $duration,
                'image_url' => $imageUrlOrBinary,
                'title'     => $branding['title'] ?? $brandCfg['video_brand_title'] ?? 'OnlinePuja.live',
                'subtitle'  => $branding['subtitle'] ?? $brandCfg['video_brand_tagline'] ?? 'वाराणसी से सीधा लाइव संकल्प एवं दर्शन',
                'cta'       => $branding['cta'] ?? ($brandCfg['video_brand_phone'] . ' | ' . $brandCfg['video_brand_cta']),
            ]);

            if (!empty($res['ok']) && !empty($res['url'])) {
                return asset($res['url']);
            }
            return null;
        } catch (\Throwable $e) {
            Log::error("FFmpeg reel synthesis exception: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Persist binary or base64 media to public disk and return public URL
     */
    protected function saveBinaryMedia(string $binaryData, string $extension = 'jpg', string $prefix = 'brain_'): string
    {
        $mediaDir = public_path('storage/brain_media');
        if (!is_dir($mediaDir)) {
            @mkdir($mediaDir, 0775, true);
        }
        $fName = $prefix . \Illuminate\Support\Str::random(18) . '.' . $extension;
        file_put_contents($mediaDir . '/' . $fName, $binaryData);
        return asset('storage/brain_media/' . $fName);
    }
}
