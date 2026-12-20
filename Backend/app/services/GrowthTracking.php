<?php
namespace App\Services;

use App\Brain\Vault;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

final class GrowthTracking
{
    public const CONTAINER = 'GTM-PV6MCLL6';
    public const PILOT = '24629020006';
    private const EVENTS = ['pandit_booking_lead','chat_lead','deepdan_request','front_chat_open','front_chat_message','front_chat_whatsapp_click'];
    private const ADS = [
        'GkV8CNLxnMkdEIuOg7BF'=>'Booking',
        'NytUCNPZ0MgdEIuOg7BF'=>'WhatsApp',
        'LlVXCPHhwNAdEIuOg7BF'=>'Purchase',
        'APHVCKLDzMgdEIuOg7BF'=>'Phone',
    ];
    private const IDS = [
        'gtm_container_id'=>'/^GTM-[A-Z0-9]{4,20}$/D',
        'ga4_measurement_id'=>'/^G-[A-Z0-9]{5,20}$/D',
        'google_ads_id'=>'/^AW-[0-9]{6,15}$/D',
        'google_ads_label'=>'/^(?!PASTE_)[a-zA-Z0-9_-]{8,80}$/D',
        'meta_pixel_id'=>'/^[0-9]{6,24}$/D',
    ];
    private const SECRETS = ['brevo_api_key','meta_capi_token','social_webhook_url'];

    public static function admin(): bool
    {
        $u = auth('web')->user();
        return $u && in_array(strtoupper((string)($u->userRoleName ?? $u->role ?? '')),['SUPERADMIN','ADMIN'],true);
    }

    public static function settings(): array
    {
        $out=[];
        foreach (self::IDS as $k=>$pattern) $out[$k]=Vault::get($k);
        foreach (self::SECRETS as $k) $out[$k.'_configured']=Vault::get($k)!=='';
        return $out;
    }

    public static function save(array $values): int
    {
        $changes=[];
        foreach (array_merge(array_keys(self::IDS),self::SECRETS) as $k) {
            if (!isset($values[$k])) continue;
            if (!is_string($values[$k])) throw new \InvalidArgumentException('Use a text value for '.$k);
            $v=trim($values[$k]);
            if ($v==='') continue;
            if (strlen($v)>4096 || (isset(self::IDS[$k]) && !preg_match(self::IDS[$k],$v))
                || ($k==='social_webhook_url' && (!filter_var($v,FILTER_VALIDATE_URL) || parse_url($v,PHP_URL_SCHEME)!=='https'))) {
                throw new \InvalidArgumentException('Invalid value for '.$k);
            }
            if (Vault::get($k)!==$v) $changes[$k]=$v;
        }
        if (!$changes) return 0;
        try {
            DB::transaction(function () use ($changes) {
                foreach ($changes as $k=>$v) Vault::set($k,$v,true);
                self::audit('tracking_updated',['fields'=>array_keys($changes)]);
            });
        } finally { Vault::flushMemoryCache(); }
        return count($changes);
    }

    private static function audit(string $event,array $details): void
    {
        DB::table('google_suite_audit_logs')->insert(['event'=>$event,'provider'=>'tag_manager',
            'actor_id'=>auth('web')->id(),'actor_email'=>auth('web')->user()?->email,
            'details'=>json_encode($details),'created_at'=>now()]);
    }

    public static function capture(int $lead,array $data): void
    {
        try {
            $id=$data['utm_campaign']??'';
            $content=$data['utm_content']??'';
            $hasId=is_string($id) && preg_match('/^[0-9]{1,20}$/D',$id);
            $match=is_string($content) && preg_match('/^([0-9]{1,20})-([0-9]{1,20})$/D',$content,$m);
            DB::table('growth_lead_attribution')->insert([
                'lead_id'=>$lead,'campaign_id'=>$hasId?$id:null,'ad_group_id'=>$match?$m[1]:null,'creative_id'=>$match?$m[2]:null,
                'has_click_id'=>!empty($data['gclid'])||!empty($data['gbraid'])||!empty($data['wbraid']),'created_at'=>now()
            ]);
        } catch (\Throwable $e) {
            \Log::warning('Campaign attribution failed',['lead_id'=>$lead,'type'=>get_class($e)]);
        }
    }

    public static function link(int $lead,int $order): void
    {
        DB::transaction(function () use ($lead,$order) {
            $a=DB::table('growth_lead_attribution')->where('lead_id',$lead)->lockForUpdate()->first();
            $l=DB::table('leads')->where('id',$lead)->first();
            $o=DB::table('puja_orders')->where('id',$order)->lockForUpdate()->first();
            if (!$l || !$a || $a->order_id || !$o || !$o->user_id || !$o->payment_id ||
                $o->created_at < $l->created_at || $o->puja_refund_status != 0 ||
                in_array(strtolower($o->puja_order_status??''),['cancelled','canceled','failed','refunded'],true))
                throw new \InvalidArgumentException('Check that this is an unlinked lead and a later, valid paid order.');
            $phone=static fn($v)=>preg_replace('/^(?:91|0)(?=\d{10}$)/','',preg_replace('/\D/','',(string)$v));
            $match=$l->user_id ? (int)$l->user_id===(int)$o->user_id :
                (strlen($phone($l->phone))===10 && $phone($l->phone)===$phone(DB::table('users')->where('id',$o->user_id)->value('contactNo')));
            if (!$match || !DB::table('payment')->where('id',$o->payment_id)->where('userId',$o->user_id)->where('paymentStatus','success')->exists())
                throw new \InvalidArgumentException('The customer and successful payment must match this order.');
            DB::table('growth_lead_attribution')->where('lead_id',$lead)->update(['order_id'=>$order,'linked_at'=>now()]);
            self::audit('booking_linked',['lead_id'=>$lead,'order_id'=>$order]);
        });
    }

    public static function report(): array
    {
        $start=now()->startOfDay()->subDays(29);
        $q=DB::table('leads as l')->leftJoin('growth_lead_attribution as a','a.lead_id','=','l.id')
          ->leftJoin('puja_orders as o','o.id','=','a.order_id')
          ->leftJoin('payment as p',function($j){$j->on('p.id','=','o.payment_id')->on('p.userId','=','o.user_id');})
          ->where('l.created_at','>=',$start)->whereIn('l.source',['google_ads_panditji_booking','google_ads_chatbot']);
        $paid="p.paymentStatus='success' AND o.puja_refund_status=0 AND lower(o.puja_order_status) NOT IN ('cancelled','canceled','failed','refunded')";
        $rows=$q->groupBy('a.campaign_id','a.ad_group_id')->selectRaw("a.campaign_id,a.ad_group_id,count(*) leads,
            sum(l.source='google_ads_chatbot') chats,sum(l.stage='qualified') qualified,sum(l.stage='won') won,
            sum(case when a.has_click_id=1 then 1 else 0 end) click_ids,
            sum(case when $paid then 1 else 0 end) paid,
            round(sum(case when $paid then o.order_total_price else 0 end),2) booked_value")->orderByDesc('leads')->get();
        return ['from'=>$start->toDateString(),'pilot'=>self::PILOT,'rows'=>$rows];
    }

    public static function inspect(array $version): array
    {
        $events=[];$warnings=[];$ga=[];$ads=[];$clicks=[];$orderVars=[];
        // The API uses camelCase enums and GTM exports use UPPER_SNAKE_CASE.
        $enum=static fn($v)=>strtolower(str_replace('_','',(string)$v));
        foreach ($version['variable']??[] as $v) {
            $p=array_column($v['parameter']??[],'value','key');
            if (($v['type']??'')==='v' && in_array(($p['name']??''),['transaction_id','ecommerce.transaction_id'],true) && !empty($v['name']))
                $orderVars[]='{{'.$v['name'].'}}';
        }
        foreach ($version['trigger']??[] as $t) {
            $id=$t['triggerId']??'';
            if ($enum($t['type']??'')==='linkclick') {
                foreach ($t['filter']??[] as $rule) {
                    $p=array_column($rule['parameter']??[],'value','key');
                    if (($p['arg0']??'')==='{{Click URL}}' && empty($rule['negate']) &&
                        in_array($enum($rule['type']??''),['matchregex','startswith','contains'],true))
                        $clicks[$id]=str_replace('\.', '.', $p['arg1']??'');
                }
            }
            foreach ($t['customEventFilter']??[] as $rule) {
                $p=array_column($rule['parameter']??[],'value','key');
                if ($enum($t['type']??'')==='customevent' && $enum($rule['type']??'')==='equals' &&
                    empty($rule['negate']) && ($p['arg0']??'')==='{{_event}}') $events[$id]=$p['arg1']??'';
            }
        }
        foreach ($version['tag']??[] as $t) {
            if (!empty($t['paused'])) continue;
            $p=array_column($t['parameter']??[],'value','key');
            $type=$t['type']??'';
            $tr=$t['firingTriggerId']??[];
            $fired=array_intersect_key($events,array_flip($tr));
            $links=implode(' ',array_intersect_key($clicks,array_flip($tr)));
            if ($type==='googtag' && str_starts_with($p['tagId']??'','GTM-')) $warnings[]='Review the extra GTM ID in Google Tag.';
            if ($type==='gaawe' && ($p['measurementIdOverride']??'')==='G-7T63JY1D93') {
                $ev=$p['eventName']??'';
                if (in_array($ev,$fired,true) || ($ev==='phone_click' && str_contains($links,'tel:')) || ($ev==='wa_click' && str_contains($links,'wa.me'))) $ga[]=$ev;
            }
            if ($type!=='awct') continue;
            $label=$p['conversionLabel']??'';
            if (!$label || str_starts_with($label,'PASTE_')) {$warnings[]='Missing Ads label on tag '.($t['tagId']??'?');continue;}
            if (($p['conversionId']??'')!=='18622760715') continue;
            $action=self::ADS[$label]??null;
            if (!$action) continue;
            if (
                empty($tr) || !empty($t['blockingTriggerId']) ||
                ($action==='Booking' && (!in_array('pandit_booking_lead',$fired,true) || !in_array($p['orderId']??'', $orderVars,true))) ||
                ($action==='Purchase' && (count($tr)!==1 || !in_array('purchase',$fired,true) || !in_array($p['orderId']??'', $orderVars,true))) ||
                ($action==='WhatsApp' && (count($tr)!==1 || !str_contains($links,'wa.me'))) ||
                ($action==='Phone' && (count($tr)!==1 || !str_contains($links,'tel:')))
            ) $warnings[]='Check '.$action.' trigger or deduplication.';
            else $ads[]=$action;
        }
        foreach (array_merge(self::EVENTS,['phone_click','wa_click','purchase']) as $ev) if (!in_array($ev,$ga,true)) $warnings[]='Missing GA4 mapping for '.$ev;
        foreach (self::ADS as $name) if (!in_array($name,$ads,true)) $warnings[]='Check Ads mapping for '.$name;
        foreach (array_count_values(array_merge($ga,$ads)) as $name=>$count) if ($count>1) $warnings[]='Duplicate tag for '.$name;
        return ['version'=>$version['containerVersionId']??null,'warnings'=>array_values(array_unique($warnings)),
            'ads_mappings'=>array_values(array_unique($ads)), 'ga4_events'=>array_values(array_unique($ga))];
    }

    public static function health(): array
    {
        $id=Vault::get('gtm_container_id');
        $connected=DB::table('google_suite_connections')->where('provider','tag_manager')->where('status','connected')->whereNotNull('refresh_token_enc')->exists();
        $out=['id'=>$id,'authorized'=>$connected,'checked'=>now()->toIso8601String()];
        if ($id!==self::CONTAINER) return $out+['warnings'=>['Saved ID does not match the OnlinePuja container.']];
        if ($connected) {
            try {
                $response=Http::withToken(app(GoogleSuiteService::class)->accessToken('tag_manager'))->timeout(12)
                    ->get('https://tagmanager.googleapis.com/tagmanager/v2/accounts/6272575531/containers/208238910/versions:live');
                if ($response->successful() && $response->json('container.publicId')===$id)
                    return $out+['source'=>'Google Tag Manager API']+self::inspect($response->json());
                $out['notice']='GTM API returned HTTP '.$response->status().'. Check Tag Manager API activation and container access.';
            } catch (\Throwable $e) { $out['notice']='GTM API unavailable. Check OAuth access.'; }
        }
        $out['source']='Published script · partial check';
        try {
            $r=Http::timeout(9)->withoutRedirecting()->get('https://www.googletagmanager.com/gtm.js',['id'=>$id]);
            if (!$r->successful() || !preg_match('/"resource"\s*:\s*(\{.*?\})\s*,\s*"runtime"\s*:/s',$r->body(),$m)) throw new \RuntimeException();
            $resource=json_decode($m[1],true,512,JSON_THROW_ON_ERROR);
            $issues=[];$labels=[];$seen=[];
            foreach ($resource['tags']??[] as $tag) {
                if (($tag['function']??'')==='__awct') {
                    $label=$tag['vtp_conversionLabel']??'';
                    if (!is_string($label) || !$label || str_starts_with($label,'PASTE_')) $issues[]='Check Ads label on tag '.($tag['tag_id']??'?');
                    elseif ((string)($tag['vtp_conversionId']??'')==='18622760715') $labels[]=$label;
                }
                if (($tag['function']??'')==='__gaawe' && is_string($tag['vtp_eventName']??null)) $seen[]=$tag['vtp_eventName'];
                if (($tag['function']??'')==='__googtag' && str_starts_with((string)($tag['vtp_tagId']??''),'GTM-')) $issues[]='Review the extra GTM ID in Google Tag.';
            }
            foreach (self::EVENTS as $ev) if (!in_array($ev,$seen,true)) $issues[]='Missing GA4 event tag for '.$ev;
            foreach (self::ADS as $label=>$name) if (count(array_keys($labels,$label,true))!==1) $issues[]='Expected one Ads tag for '.$name;
            return $out+['version'=>$resource['version']??null,'warnings'=>$issues];
        } catch (\Throwable $e) { return $out+['warnings'=>['Unable to inspect the published script. Try the GTM API.']]; }
    }
}

