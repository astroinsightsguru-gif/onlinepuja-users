<?php

namespace App\AI\Drivers;

use App\AI\Contracts\VideoProvider;
use App\Brain\Vault;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Native FFmpeg 9:16 Broadcast-Ready Reel Synthesizer — High Definition (4-6 Mbps H.264).
 * Uses native FFmpeg on the VPS with Lanczos antialiasing, official OnlinePuja branding,
 * bilingual HarfBuzz Devanagari typography, and neural Vedic voiceover + sacred temple chimes.
 */
class FfmpegReelVideoDriver implements VideoProvider
{
    public function slug(): string
    {
        return 'ffmpeg_reel';
    }

    public function label(): string
    {
        return 'Native FFmpeg 9:16 Sacred Reel Synthesizer (HQ Free)';
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function create(string $prompt, array $args = []): array
    {
        $fail = fn (string $e) => [
            'ok'          => false,
            'binary'      => '',
            'url'         => '',
            'mime'        => '',
            'model'       => 'ffmpeg-reel',
            'duration_ms' => 0,
            'credit'      => '',
            'error'       => $e,
        ];

        $duration = (int) ($args['seconds'] ?? 10);
        if ($duration < 5) $duration = 5;
        if ($duration > 30) $duration = 30;

        $width = (int) ($args['width'] ?? 1080);
        $height = (int) ($args['height'] ?? 1920);

        $outDir = public_path('storage/reels');
        if (!is_dir($outDir)) {
            @mkdir($outDir, 0775, true);
        }

        $id = 'reel_' . Str::random(12);
        $tmpImg = sys_get_temp_dir() . '/' . $id . '.jpg';
        $outMp4 = $outDir . '/' . $id . '.mp4';
        $titleFile = sys_get_temp_dir() . '/' . $id . '_title.txt';
        $subFile = sys_get_temp_dir() . '/' . $id . '_sub.txt';
        $ctaFile = sys_get_temp_dir() . '/' . $id . '_cta.txt';
        $voiceFile = sys_get_temp_dir() . '/' . $id . '_voice.mp3';

        try {
            // 1. Resolve or Generate High-Definition Visual Frame
            $imageUrl = $args['image_url'] ?? null;

            if ($imageUrl && str_starts_with($imageUrl, 'data:image')) {
                $b64 = substr($imageUrl, strpos($imageUrl, ',') + 1);
                file_put_contents($tmpImg, base64_decode($b64));
            } elseif ($imageUrl && (str_contains($imageUrl, 'storage/') || str_contains($imageUrl, 'onlinepuja.live'))) {
                $pos = strpos($imageUrl, 'storage/');
                $rel = ($pos !== false) ? substr($imageUrl, $pos) : '';
                if ($rel && file_exists(public_path($rel))) {
                    copy(public_path($rel), $tmpImg);
                }
            } elseif ($imageUrl && filter_var($imageUrl, FILTER_VALIDATE_URL)) {
                try {
                    $dl = Http::withoutVerifying()->timeout(30)->get($imageUrl);
                    if ($dl->ok() && strlen($dl->body()) > 500) {
                        file_put_contents($tmpImg, $dl->body());
                    }
                } catch (\Throwable $e) {}
            } elseif ($imageUrl && file_exists($imageUrl)) {
                copy($imageUrl, $tmpImg);
            }

            // If no valid image frame, generate one via OmniRoute Gemini (crystal clear 1024x1024)
            if (($args['allow_paid_image'] ?? false) && (!file_exists($tmpImg) || filesize($tmpImg) < 500)) {
                try {
                    $omniKey = Vault::get('omniroute_key');
                    $omniUrl = Vault::get('omniroute_url', 'https://ai.vmstudio.digital');
                    
                    if (!empty($omniKey)) {
                        $cleanPrompt = preg_replace('/—.*/', '', $prompt);
                        $res = Http::timeout(40)->withToken($omniKey)->post(rtrim($omniUrl, '/') . '/v1/images/generations', [
                            'model'  => 'gemini-3.1-flash-image',
                            'prompt' => $cleanPrompt . ' — Cinematic devotional Indian sacred Vedic scene, golden diya lighting, 8k photographic depth',
                            'n'      => 1,
                            'size'   => '1024x1024',
                        ]);

                        if ($res->ok()) {
                            $b64 = $res->json('data.0.b64_json');
                            if ($b64) {
                                file_put_contents($tmpImg, base64_decode($b64));
                            }
                        }
                    }
                } catch (\Throwable $e) {}
            }

            if (!file_exists($tmpImg) || filesize($tmpImg) < 500) {
                return $fail('Could not acquire valid source visual frame for reel synthesis.');
            }

            // 2. Bilingual Text Resolution & Font Selection
            $brandCfg = Vault::videoBranding();
            $title = trim($args['title'] ?? 'काशी से ऑनलाइन पूजा');
            $subtitle = trim($args['subtitle'] ?? 'घर से लाइव वीडियो द्वारा जुड़ें');
            $cta = trim($args['cta'] ?? 'OnlinePuja.live/panditji-booking');

            // Strip broken emojis or quotes for clean rendering
            $cleanTitle = preg_replace('/[\x{1F600}-\x{1F64F}\x{1F300}-\x{1F5FF}\x{1F680}-\x{1F6FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]/u', '', $title);
            $cleanSub = preg_replace('/[\x{1F600}-\x{1F64F}\x{1F300}-\x{1F5FF}\x{1F680}-\x{1F6FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]/u', '', $subtitle);
            $cleanCta = preg_replace('/[\x{1F600}-\x{1F64F}\x{1F300}-\x{1F5FF}\x{1F680}-\x{1F6FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]/u', '', $cta);

            // Check if Master Python Broadcast Synthesizer (Pillow RAQM + Edge-TTS + Sacred BGM) is available
            $pythonScript = base_path('scripts/render_broadcast_reel.py');
            if (file_exists($pythonScript)) {
                $cfgPath = sys_get_temp_dir() . '/' . $id . '_cfg.json';
                $cfg = [
                    'bg_image_path'   => $tmpImg,
                    'output_mp4_path' => $outMp4,
                    'voice_script'    => $args['voice_script'] ?? null,
                    'badge_text'      => $args['badge_text'] ?? 'OnlinePuja.live | काशी से',
                    'headline_text'   => $cleanTitle,
                    'feature_text'    => $cleanSub,
                    'sub_text'        => $args['sub_text'] ?? 'पूजा, तारीख और उपलब्धता की पुष्टि हमारी टीम से करें',
                    'cta_text'        => $cleanCta,
                    'logo_path'       => public_path('storage/images/onlinepuja-logo-web.png'),
                    'bgm_path'        => public_path('storage/audio/sacred_devotional_bgm.mp3'),
                ];
                file_put_contents($cfgPath, json_encode($cfg, JSON_UNESCAPED_UNICODE));
                $pyCmd = sprintf('python3 %s %s 2>&1', escapeshellarg($pythonScript), escapeshellarg($cfgPath));
                $pyOut = [];
                $pyRet = 0;
                exec($pyCmd, $pyOut, $pyRet);
                @unlink($cfgPath);
                if ($pyRet === 0 && file_exists($outMp4) && filesize($outMp4) > 100000) {
                    $videoUrl = asset('storage/reels/' . basename($outMp4));
                    return [
                        'ok'          => true,
                        'binary'      => '',
                        'url'         => $videoUrl,
                        'mime'        => 'video/mp4',
                        'model'       => 'ffmpeg-reel-hd-master',
                        'duration_ms' => $duration * 1000,
                        'credit'      => 'OnlinePuja.live Native Master HD Synthesizer',
                        'error'       => null,
                    ];
                }
            }

            file_put_contents($titleFile, trim($cleanTitle));
            file_put_contents($subFile, trim($cleanSub));
            file_put_contents($ctaFile, trim($cleanCta));

            $isDevanagari = fn(string $s) => (bool) preg_match('/[\x{0900}-\x{097F}]/u', $s);
            $resolveFont = function(string $s) use ($isDevanagari) {
                if ($isDevanagari($s)) {
                    if (file_exists('/usr/share/fonts/truetype/noto/NotoSansDevanagari-Bold.ttf')) {
                        return '/usr/share/fonts/truetype/noto/NotoSansDevanagari-Bold.ttf';
                    }
                    if (file_exists('/usr/share/fonts/truetype/lohit-devanagari/Lohit-Devanagari.ttf')) {
                        return '/usr/share/fonts/truetype/lohit-devanagari/Lohit-Devanagari.ttf';
                    }
                }
                if (file_exists('/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf')) {
                    return '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';
                }
                return '/usr/share/fonts/truetype/noto/NotoSans-Regular.ttf';
            };

            $fontTitle = $resolveFont($cleanTitle);
            $fontSub = $resolveFont($cleanSub);
            $fontCta = $resolveFont($cleanCta);

            // 3. Audio Track: Neural Pandit Voiceover + Temple Chimes
            $bellAudio = public_path('storage/audio/vedic_bell_chime.aac');
            $hasBell = file_exists($bellAudio);

            // Generate devotional Hindi voiceover via edge-tts if installed
            $voiceText = $cleanSub . "। " . $cleanTitle . "। ऑनलाइन पूजा डॉट लाइव पर अभी अपना पावन संकल्प बुक करें।";
            $voiceGenerated = false;
            if (file_exists('/usr/local/bin/edge-tts')) {
                $ttsCmd = sprintf(
                    'edge-tts --voice hi-IN-MadhurNeural --text %s --write-media %s 2>/dev/null',
                    escapeshellarg($voiceText),
                    escapeshellarg($voiceFile)
                );
                @exec($ttsCmd);
                if (file_exists($voiceFile) && filesize($voiceFile) > 1000) {
                    $voiceGenerated = true;
                    // Detect voice duration and match video
                    $voiceDur = (float) @exec('ffprobe -i ' . escapeshellarg($voiceFile) . ' -show_entries format=duration -v quiet -of csv="p=0"');
                    if ($voiceDur > 4) {
                        $duration = min(20, (int) ceil($voiceDur) + 1);
                    }
                }
            }

            // 4. Logo safe-zone overlay resolution (Official OnlinePuja.live Logo)
            $logoPath = public_path('storage/images/onlinepuja-logo-web.png');
            if (!file_exists($logoPath)) {
                $customLogo = $brandCfg['video_logo_path'] ?? '';
                if (!empty($customLogo) && file_exists(public_path($customLogo))) {
                    $logoPath = public_path($customLogo);
                }
            }
            $logoEnabled = file_exists($logoPath);

            // Compute dynamic stream indices
            $audioBaseIdx = $logoEnabled ? 2 : 1;

            // Audio Filter Composition
            if ($voiceGenerated && $hasBell) {
                $vIdx = $audioBaseIdx;
                $bIdx = $audioBaseIdx + 1;
                $audioInput = sprintf('-i %s -stream_loop -1 -i %s', escapeshellarg($voiceFile), escapeshellarg($bellAudio));
                $audioFilter = "[{$bIdx}:a]volume=0.35[bell];[{$vIdx}:a]volume=1.4[voice];[bell][voice]amix=inputs=2:duration=first:dropout_transition=2[aout]";
            } elseif ($voiceGenerated) {
                $vIdx = $audioBaseIdx;
                $audioInput = sprintf('-i %s', escapeshellarg($voiceFile));
                $audioFilter = "[{$vIdx}:a]volume=1.3[aout]";
            } elseif ($hasBell) {
                $bIdx = $audioBaseIdx;
                $audioInput = sprintf('-stream_loop -1 -i %s', escapeshellarg($bellAudio));
                $audioFilter = "[{$bIdx}:a]volume=1.0[aout]";
            } else {
                $audioInput = '-f lavfi -i anullsrc=channel_layout=stereo:sample_rate=44100';
                $bIdx = $audioBaseIdx;
                $audioFilter = "[{$bIdx}:a]volume=1.0[aout]";
            }

            $fps = 30;
            $totalFrames = $duration * $fps;

            // 5. Broadcast Video Filter Graph with Gold Accents & Clean Safe Zones
            $videoFilters = [
                // Layer 0: Ken-Burns smooth zoom and pan
                "[0:v]scale=2160:3840:force_original_aspect_ratio=increase:flags=lanczos,crop=2160:3840,zoompan=z='min(zoom+0.0006,1.12)':d={$totalFrames}:x='iw/2-(iw/zoom/2)':y='ih/2-(ih/zoom/2)':s={$width}x{$height}:fps={$fps}[bg]"
            ];

            $currentV = '[bg]';

            // Overlay Official Logo in Top Safe Zone with subtle backdrop badge
            if ($logoEnabled) {
                $videoFilters[] = "[1:v]scale=340:-1[logo]";
                $videoFilters[] = "{$currentV}[logo]overlay=50:70[vlog]";
                $currentV = '[vlog]';
            }

            // Lower-Third Dark Glass Banner with Gold Trim
            $videoFilters[] = "{$currentV}drawbox=y=ih-430:color=black@0.72:width=iw:height=430:t=fill," .
                              "drawbox=y=ih-432:color=0xFFD700@0.9:width=iw:height=4:t=fill," .
                              "drawtext=fontfile='{$fontTitle}':textfile='{$titleFile}':text_shaping=1:fontcolor=0xFFD700:fontsize=46:x=(w-text_w)/2:y=h-350:shadowcolor=black@0.85:shadowx=3:shadowy=3," .
                              "drawtext=fontfile='{$fontSub}':textfile='{$subFile}':text_shaping=1:fontcolor=0xFFFFFF:fontsize=28:x=(w-text_w)/2:y=h-245," .
                              "drawtext=fontfile='{$fontCta}':textfile='{$ctaFile}':text_shaping=1:fontcolor=0x34D399:fontsize=26:x=(w-text_w)/2:y=h-145[vout]";

            $filterComplex = implode(';', $videoFilters) . ';' . $audioFilter;

            // Map inputs based on logo presence
            $inputArgs = escapeshellarg($tmpImg);
            $inputCount = 1;

            if ($logoEnabled) {
                $inputArgs .= ' -i ' . escapeshellarg($logoPath);
                $inputCount++;
            }

            $inputArgs .= ' ' . $audioInput;

            $cmd = sprintf(
                'ffmpeg -y -loop 1 -i %s -filter_complex %s -map "[vout]" -map "[aout]" -c:v libx264 -preset fast -crf 18 -b:v 6000k -maxrate 8000k -bufsize 12000k -c:a aac -b:a 192k -shortest -t %d -pix_fmt yuv420p -movflags +faststart %s 2>&1',
                $inputArgs,
                escapeshellarg($filterComplex),
                $duration,
                escapeshellarg($outMp4)
            );

            // Re-format clean invocation
            $cmdClean = "ffmpeg -y -loop 1 -i " . escapeshellarg($tmpImg);
            if ($logoEnabled) {
                $cmdClean .= " -i " . escapeshellarg($logoPath);
            }
            $cmdClean .= " " . $audioInput . " -filter_complex " . escapeshellarg($filterComplex) . " -map \"[vout]\" -map \"[aout]\" -c:v libx264 -preset fast -crf 18 -b:v 6000k -maxrate 8000k -bufsize 12000k -c:a aac -b:a 192k -shortest -t {$duration} -pix_fmt yuv420p -movflags +faststart " . escapeshellarg($outMp4) . " 2>&1";

            exec($cmdClean, $output, $ret);

            // Cleanup temp files
            @unlink($tmpImg);
            @unlink($titleFile);
            @unlink($subFile);
            @unlink($ctaFile);
            @unlink($voiceFile);

            if ($ret === 0 && file_exists($outMp4) && filesize($outMp4) > 1000) {
                return [
                    'ok'          => true,
                    'binary'      => '',
                    'url'         => 'storage/reels/' . $id . '.mp4',
                    'mime'        => 'video/mp4',
                    'model'       => 'ffmpeg-h264-1080x1920-hq',
                    'duration_ms' => $duration * 1000,
                    'credit'      => 'Synthesized via Native FFmpeg 9:16 Sacred Video Engine (HQ with Neural Voiceover)',
                    'error'       => '',
                ];
            }

            Log::error('FFmpeg reel synthesis failed (' . $ret . '): ' . implode("\n", array_slice($output, -10)));
            return $fail('FFmpeg execution failed with exit code ' . $ret);
        } catch (\Throwable $e) {
            @unlink($tmpImg);
            @unlink($titleFile);
            @unlink($subFile);
            @unlink($ctaFile);
            @unlink($voiceFile);
            return $fail('FFmpeg reel error: ' . $e->getMessage());
        }
    }
}
