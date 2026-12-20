@if(\App\Services\GrowthTracking::admin())
@php
    $metaId = \App\Brain\Vault::get('meta_ad_account_id');
    $sameMeta = $metaId === '1393440129025509' && \App\Brain\Vault::get('meta_business_id') === '1025907302815569'
        && \App\Brain\Vault::get('fb_page_id') === '1252263081299388'
        && ($trackingSettings['meta_pixel_id'] ?? '') === '1152520234328969';
    $metaPath = storage_path('app/private/onlinepuja-meta-audit.json');
    $metaAudit = $sameMeta && is_readable($metaPath) ? json_decode((string) @file_get_contents($metaPath),true) : null;
    $metaCrm = null;
    if ($sameMeta) {
        try {
            $metaCrm = \Illuminate\Support\Facades\DB::table('leads as l')
                ->leftJoin('growth_lead_attribution as attr','attr.lead_id','=','l.id')
                ->whereIn('l.source',['meta_ads_panditji_booking','meta_ads_chatbot'])
                ->where('l.created_at','>=',now()->startOfDay()->subDays(29))
                ->groupBy('attr.campaign_id','attr.ad_group_id')
                ->selectRaw("attr.campaign_id,attr.ad_group_id,
                    SUM(l.source='meta_ads_panditji_booking') AS forms,
                    SUM(l.source='meta_ads_chatbot') AS chats,
                    SUM(l.source='meta_ads_panditji_booking' AND l.stage='qualified') AS qualified,
                    SUM(l.source='meta_ads_panditji_booking' AND l.stage='won') AS won")
                ->orderByDesc('forms')->limit(50)->get();
        } catch (\Throwable $e) {}
    }
@endphp
<section class="op-block" aria-label="Meta Ads audit" style="margin:16px 0 24px;background:#f3f7ff;border:1px solid #cbdcf6">
    <h3>Meta Ads · OnlinePuja</h3>
    @if(!$sameMeta)
        <p role="alert">Check the business, Page, pixel and ad account mapping. Reports are hidden until they match OnlinePuja.</p>
    @else
        <p>Account {{ $metaId }} · INR · Asia/Kolkata · Facebook Page 1252263081299388 · Instagram {{ '@onlinepujalive' }}</p>
        @if(($metaAudit['account'] ?? '') === $metaId && ($metaAudit['pixel'] ?? '') === '1152520234328969'
            && ($metaAudit['business'] ?? '') === '1025907302815569' && ($metaAudit['currency'] ?? '') === 'INR'
            && isset($metaAudit['totals']['spend'],$metaAudit['totals']['conversations'],$metaAudit['campaigns']))
        @php $mt = $metaAudit['totals']; @endphp
        <p><strong>Windsor.ai snapshot</strong> · {{ $metaAudit['from'] }} to {{ $metaAudit['to'] }} · {{ $metaAudit['asOf'] }}. Last day partial. Check Ads Manager for current delivery.</p>
        <div class="op-grid">
            <div><b>₹{{ number_format($mt['spend'],2) }} spent</b>{{ number_format($mt['impressions']) }} impressions · {{ $mt['actions_link_click'] }} link clicks</div>
            <div><b>{{ $mt['conversations'] }} conversations started</b>@if($mt['conversations']) ₹{{ number_format($mt['spend']/$mt['conversations'],2) }} per start @endif · WhatsApp campaigns</div>
            <div><b>{{ $mt['actions_offsite_conversion_fb_pixel_lead'] }} website leads reported</b>{{ $mt['actions_offsite_conversion_fb_pixel_purchase'] }} website purchases · Booking quality unverified</div>
        </div>
        <details><summary>Campaigns and delivery at export</summary>
            <div style="overflow-x:auto"><table><thead><tr><th>Campaign</th><th>Delivery</th><th>Spend</th><th>Link clicks</th><th>Starts</th></tr></thead><tbody>
            @foreach($metaAudit['campaigns'] as $mc)
            <tr><td>{{ $mc['campaign'] }}</td><td>{{ $mc['campaign_effective_status'] }}</td><td>₹{{ number_format($mc['spend'],2) }}</td><td>{{ $mc['actions_link_click'] }}</td><td>{{ $mc['conversations'] }}</td></tr>
            @endforeach
            </tbody></table></div>
            <p>Destination was WhatsApp. Conversation starts alone cannot establish qualified leads or revenue. The backend token lacked Ads read permission at audit.</p>
        </details>
        @else
        <p>Meta Ads snapshot unavailable. Open Ads Manager to check delivery.</p>
        @endif
        <details><summary>Live CRM · Meta-tagged enquiries over the last 30 days</summary>
        <p>Source tagging began 19 Dec 2026. Counts use URL tags and current CRM stage. A tagged request does not prove a paid click. Up to 50 groups.</p>
        @if($metaCrm === null)
        <p>CRM data unavailable.</p>
        @else
        <div style="overflow-x:auto"><table><thead><tr><th>Campaign / Ad set</th><th>Forms</th><th>New chats</th><th>Qualified forms</th><th>Won forms</th></tr></thead>
        <tbody>
        @forelse($metaCrm as $mr)
        <tr><td>{{ $mr->campaign_id ?: 'Unknown' }} / {{ $mr->ad_group_id ?: '—' }}</td><td>{{ $mr->forms }}</td><td>{{ $mr->chats }}</td><td>{{ $mr->qualified }}</td><td>{{ $mr->won }}</td></tr>
        @empty
        <tr><td colspan="5">No Meta-tagged forms or new chats recorded.</td></tr>
        @endforelse
        </tbody></table></div>
        @endif
        <p>Website ad URL parameters</p>
        <code style="white-space:normal;overflow-wrap:anywhere">@verbatim
utm_source=meta&amp;utm_medium=paid_social&amp;utm_campaign={{campaign.id}}&amp;utm_content={{adset.id}}-{{ad.id}}
@endverbatim</code>
        </details>
        <details><summary>Pixel 1152520234328969 · Two diagnostics on 19 Dec 2026</summary>
            <p>Meta confirmed this pixel is linked to OnlinePuja Ad account. From 21 Nov to 18 Dec it received 470 PageViews and 9 Lead events across the site. Chat can also trigger Lead. These totals cannot establish paid bookings.</p>
            <p>Core setup can restrict URL details and custom parameters. Verify one saved form in Test Events and reconcile it with the CRM before optimizing for leads. Keep chat and repeat submissions out of the booking goal.</p>
            <p>Meta restricts some events from European visitors because of religious or spiritual content. The portfolio has verified onlinepuja.live, but Events Manager separately requests a traffic allowlist. Check all legitimate sending domains before restricting traffic.</p>
        </details>
        <a href="https://adsmanager.facebook.com/adsmanager/manage/campaigns?act=1393440129025509" target="_blank" rel="noopener noreferrer">Open Ads Manager ↗</a>
        <a href="https://business.facebook.com/events_manager2/list/dataset/1152520234328969/overview?business_id=1025907302815569" target="_blank" rel="noopener noreferrer">Check events ↗</a>
    @endif
</section>
@endif
