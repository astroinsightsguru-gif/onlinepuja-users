<?php
namespace App\Media;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Str;

class MarketingVideo
{
    public static function template(): array
    {
        return [
            'title' => 'काशी से पूजा — घर से जुड़ें',
            'caption' => "काशी में पूजा के लिए अपना अनुरोध भेजें। पूजा, तारीख, दक्षिणा और सामग्री की जानकारी हमारी टीम से पुष्टि करें। लाइव वीडियो से जुड़ने की जानकारी पाएं।\nhttps://onlinepuja.live/panditji-booking\n#OnlinePuja #Kashi #OnlinePujaBooking",
            'source_note' => '',
            'scenes' => [
                ['headline'=>'काशी में पूजा?', 'voice'=>'काशी में पूजा करवाना चाहते हैं? घर से लाइव जुड़िए।'],
                ['headline'=>'अपनी पूजा चुनें', 'voice'=>'ऑनलाइन पूजा डॉट लाइव पर पूजा और अपनी पसंद की तारीख बताइए।'],
                ['headline'=>'पहले जानकारी, फिर बुकिंग', 'voice'=>'हमारी टीम से उपलब्धता, दक्षिणा और सामग्री की जानकारी की पुष्टि कीजिए।'],
                ['headline'=>'घर से लाइव जुड़ें', 'voice'=>'तय समय पर लाइव वीडियो के माध्यम से पूजा में शामिल हों।'],
                ['headline'=>'अपना अनुरोध भेजें', 'voice'=>'जानकारी के लिए ऑनलाइन पूजा डॉट लाइव पर पंडित बुकिंग अनुरोध भेजें।'],
            ],
        ];
    }

    public static function directory(string $id): string
    {
        if (!Str::isUuid($id)) { throw new \InvalidArgumentException('Invalid draft ID.'); }
        return storage_path('app/video-studio/'.$id);
    }

    public static function create(array $brief, ?int $userId = null, array $uploads = []): string
    {
        if (disk_free_space(storage_path('app')) < 2 * 1024 ** 3) {
            throw new \RuntimeException('Video rendering needs at least 2 GB free disk space. No files were deleted.');
        }
        $id = (string) Str::uuid();
        $dir = self::directory($id);
        if (!mkdir($dir, 0750, true) && !is_dir($dir)) { throw new \RuntimeException('Cannot create draft storage.'); }
        foreach ($brief['scenes'] as $i => &$scene) {
            // Ignore client-supplied server paths. Only validated uploaded media may be used.
            unset($scene['source']);
            if (isset($uploads[$i])) {
                $file = $uploads[$i];
                $extension = ['video/mp4'=>'mp4','video/quicktime'=>'mov','image/jpeg'=>'jpg','image/png'=>'png'][$file->getMimeType()] ?? null;
                if (!$extension) { throw new \RuntimeException('Unsupported source media.'); }
                $name = 'source-'.$i.'.'.$extension;
                $file->move($dir, $name);
                $scene['source'] = $name;
            }
        }
        unset($scene);
        $brief['mode'] = count($uploads) >= 3 ? 'footage' : 'storyboard';
        $brief['renderer_version'] = '1.0';
        DB::table('marketing_video_drafts')->insert([
            'id'=>$id, 'title'=>$brief['title'], 'status'=>'pending',
            'brief'=>json_encode($brief, JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),
            'created_by'=>$userId, 'created_at'=>now(), 'updated_at'=>now(),
        ]);
        return $id;
    }

    public static function approvable(object $draft): bool
    {
        $brief = json_decode($draft->brief, true) ?: [];
        $quality = json_decode($draft->quality ?? '{}', true) ?: [];
        $sources = array_filter($brief['scenes'] ?? [], fn($scene) => !empty($scene['source']));
        return $draft->status === 'review' && ($quality['passed'] ?? false) && count($sources) >= 3
            && ($brief['mode'] ?? '') === 'footage'
            && mb_strlen(trim($brief['source_note'] ?? '')) >= 10;
    }

    public static function schedule(string $id, array $accountIds, string $at): int
    {
        if (count($accountIds) < 1 || count($accountIds) > 3 || count(array_unique($accountIds)) !== count($accountIds)) {
            throw new \InvalidArgumentException('Choose one to three distinct brand channels.');
        }
        $when = Carbon::parse($at, config('app.timezone'));
        if ($when->lt(now()->addMinutes(15)) || $when->gt(now()->addDays(30))) {
            throw new \InvalidArgumentException('Choose a time between 15 minutes and 30 days from now.');
        }
        return DB::transaction(function () use ($id, $accountIds, $when) {
            $draft=DB::table('marketing_video_drafts')->where('id',$id)->lockForUpdate()->first();
            if (!$draft || $draft->status !== 'approved') {
                throw new \InvalidArgumentException('This video is not approved or was already scheduled.');
            }
            $brief=json_decode($draft->brief,true) ?: [];
            if (($brief['mode'] ?? '') !== 'footage' || empty((json_decode($draft->quality ?? '{}',true) ?: [])['passed'])) {
                throw new \InvalidArgumentException('Approved footage and technical checks are required.');
            }
            $accounts=DB::table('social_accounts')->whereIn('id',$accountIds)
                ->whereNull('astrologer_id')->where('status','connected')
                ->whereIn('platform',['youtube','instagram','facebook'])->get();
            if ($accounts->count() !== count($accountIds) || $accounts->pluck('platform')->unique()->count() !== $accounts->count()) {
                throw new \InvalidArgumentException('Select connected OnlinePuja brand accounts, one per platform.');
            }
            $source=self::directory($id).'/preview.mp4';
            if (!is_file($source)) { throw new \RuntimeException('Approved video file is missing.'); }
            $publicDir=public_path('storage/reels');
            if (!is_dir($publicDir) && !mkdir($publicDir,0755,true)) { throw new \RuntimeException('Cannot create public video directory.'); }
            $public=$publicDir.'/approved-'.$id.'.mp4';
            if (!is_file($public) && !copy($source,$public)) { throw new \RuntimeException('Cannot prepare approved video for delivery.'); }
            $asset=DB::table('media_assets')->insertGetId([
                'kind'=>'video','provider'=>'video_studio','model'=>'human_approved','preset'=>'reel',
                'path'=>'public/storage/reels/approved-'.$id.'.mp4','mime'=>'video/mp4','width'=>1080,'height'=>1920,
                'duration_ms'=>(int) round((json_decode($draft->quality,true)['duration_seconds'] ?? 0)*1000),
                'bytes'=>filesize($public),'meta'=>json_encode(['marketing_video_draft_id'=>$id]),
                'created_at'=>now(),'updated_at'=>now(),
            ]);
            foreach ($accounts as $account) {
                DB::table('social_posts')->insert([
                    'social_account_id'=>$account->id,'platform'=>$account->platform,
                    'caption'=>$brief['caption'],'hashtags'=>null,
                    'link_url'=>'https://onlinepuja.live/panditji-booking',
                    'media_asset_id'=>$asset,'scheduled_at'=>$when,'status'=>'queued','attempts'=>0,
                    'meta'=>json_encode(['kind'=>'approved_marketing_video','draft_id'=>$id]),
                    'created_at'=>now(),'updated_at'=>now(),
                ]);
            }
            DB::table('marketing_video_drafts')->where('id',$id)->update(['status'=>'scheduled','updated_at'=>now()]);
            return $accounts->count();
        });
    }
}
