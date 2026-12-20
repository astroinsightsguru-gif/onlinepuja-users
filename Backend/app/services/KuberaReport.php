<?php
declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Request;

final class KuberaReport
{
    public const COMPANY = 'fcb854e2-4cff-4d8f-a0e3-587e5f1cfc8d';
    public const AGENT = 'db239c4c-bd5b-4530-9a6c-7ce803c9e49b';
    public const CUSTOMER = '5344335491';
    public const CAMPAIGN = '24629020006';
    public const TTL = 9000;
    public static function path(): string
    {
        return storage_path('app/private/kubera-onl.json');
    }

    public static function load(): ?array
    {
        $r = json_decode((string) @file_get_contents(self::path()), true);
        if (($r['company'] ?? '') !== self::COMPANY || ($r['customer'] ?? '') !== self::CUSTOMER ||
            ($r['campaign'] ?? '') !== self::CAMPAIGN || ($r['currency'] ?? '') !== 'INR' ||
            !is_int($r['at'] ?? null) || $r['at'] > time()+60 || empty($r['detail'])) return null;
        $r['stale'] = time()-$r['at'] > self::TTL;
        return $r;
    }

    public static function allowed(Request $request): bool
    {
        $session = $request->attributes->get('manager_session');
        $user = $request->attributes->get('manager_user') ?? auth('web')->user();
        $role = strtoupper(trim((string) ($session['role'] ?? $user->userRoleName ?? $user->role ?? '')));
        return in_array($role, ['SUPERADMIN','SUPER ADMIN','ADMIN'], true);
    }

    public static function vault(Request $request): array
    {
        if (!self::allowed($request) || !($r = self::load())) return [];
        $out = [];
        foreach (array_merge([$r],$r['history'] ?? []) as $i=>$row) {
            $warn = !$i && $r['stale'];
            $out[] = [
                'id'=>'kubera-'.$row['at'], 'identifier'=>'ONL · ADS',
                'title'=>($warn ? 'Overdue · ' : '').'Kubera · '.$row['label'].' · '.$row['date'],
                'description'=>($warn ? "Refresh overdue. Last successful figures only.\n" : '').$row['detail'],
                'status'=>($warn || !empty($row['alerts'])) ? 'review' : 'done',
                'completedAt'=>gmdate('c',$row['at']), 'assigneeAgentId'=>self::AGENT,
            ];
        }
        return $out;
    }

    public static function forPilot(string $account, string $period): ?array
    {
        if ($period !== 'LAST_30_DAYS' || preg_replace('/\D/','',$account)!==self::CUSTOMER) return null;
        $r = self::load();
        if (!$r || $r['stale'] || empty($r['last30']) || $r['day'] !== now('Asia/Kolkata')->toDateString()) return null;
        return $r;
    }

    public static function dashboard(array $r, bool $review): array
    {
        $base = ['success'=>true,'period'=>'LAST_30_DAYS','source'=>'Paperclip / Composio · pilot only',
            'mode'=>'advisory_only','as_of'=>$r['date'],'currency'=>'INR','campaign_count'=>1];
        if ($review) return $base + ['recommendations'=>$r['detail']];
        $t = $r['last30'];
        $t['ctr'] = $t['impressions'] ? $t['clicks']/$t['impressions'] : 0;
        $t['average_cpc'] = $t['clicks'] ? $t['cost']/$t['clicks'] : 0;
        $t['conversion_value'] = null;
        $row = ['id'=>self::CAMPAIGN,'status'=>$r['status'],'name'=>'Pandit Booking only · 30 days through '.$r['through'].' · Kubera'] + $t;
        return $base + ['totals'=>$t,'campaigns'=>[$row]];
    }
}

