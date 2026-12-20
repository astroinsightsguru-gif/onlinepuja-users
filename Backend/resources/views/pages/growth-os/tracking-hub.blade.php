<section id="op-attribution" data-base="{{ route('growth-os.tracking.health') }}" data-connect="{{ route('growth-os.tracking.connect') }}" data-link="{{ route('growth-os.tracking.link') }}" data-review="{{ route('growth-os.tracking.review') }}">
<style>
#op-attribution{background:#fff;border:1px solid #d9e2ec;border-radius:18px;margin-bottom:18px;padding:clamp(14px,2vw,24px);color:#152239;min-width:0;overflow-wrap:anywhere;font:14px/1.55 system-ui,sans-serif}
#op-attribution h3{font-size:21px;font-weight:750;color:#101d35;margin:0 0 4px}
#op-attribution p{margin:4px 0 12px;color:#45556c}
#op-attribution .op-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:12px;margin:16px 0}
#op-attribution .op-block{background:#f5f8fc;border-radius:12px;padding:16px;min-width:0;border:1px solid #dfe7f1}
#op-attribution b{color:#101d35;display:block;font-size:16px;margin-bottom:5px}
#op-attribution button,#op-attribution a{display:inline-flex;align-items:center;justify-content:center;padding:10px 13px;margin:5px 5px 5px 0;border-radius:9px;background:#162744;color:white;cursor:pointer;font-weight:650;font-size:13px;border:none;text-decoration:none}
#op-attribution button:hover,#op-attribution a:hover{background:#284777}
#op-attribution button:disabled{cursor:wait;opacity:.65}
#op-attribution button:focus-visible,#op-attribution a:focus-visible{outline:3px solid #ef9b26}
#op-attribution .op-primary{background:#ffb53f;color:#261400}
#op-attribution .op-primary:hover{background:#ffd079}
#op-attribution table{width:100%;white-space:nowrap;font-size:13px;border-collapse:collapse;text-align:right;margin:8px 0}
#op-attribution th,#op-attribution td{padding:10px;border-bottom:1px solid #dce5f0;text-align:right;color:#28374e}
#op-attribution th:first-child,#op-attribution td:first-child{text-align:left}
#op-attribution ul{list-style:disc;padding-left:20px;color:#914613;font-size:13px}
#op-attribution input{background:#fff;border:1px solid #a6b8cd;color:#13213a;border-radius:7px;width:124px;padding:9px;margin:5px}
#op-attribution summary{cursor:pointer;font-weight:650;margin:12px 0}
#op-attribution [role=status]{white-space:pre-wrap;max-height:370px;overflow:auto}
</style>
<h3>Tracking &amp; booking attribution</h3>
@include('pages.growth-os.meta-report')
<p>OnlinePuja · Google Ads 534-433-5491 · India · Campaign 24629020006</p>
@php
    $kubera = \App\Services\GrowthTracking::admin() ? \App\Services\KuberaReport::load() : null;
    $snapshotPath = storage_path('app/private/onlinepuja-windsor-pilot.json');
    $snapshot = is_readable($snapshotPath) ? json_decode((string) @file_get_contents($snapshotPath), true) : null;
@endphp
@if($kubera)
<section class="op-block" aria-label="Kubera Google Ads report">
    <b>Kubera · Google Ads · {{ $kubera['date'] }}</b>
    @if($kubera['stale'])
        <p role="alert"><strong>Refresh overdue.</strong> Last successful report shown. Check Paperclip before using these figures.</p>
    @endif
    <p>{{ $kubera['status'] }} · {{ $kubera['primary'] }} · ends {{ $kubera['end'] }} · ₹{{ number_format($kubera['budget']) }} average daily budget</p>
    <p>Today so far · ₹{{ number_format($kubera['today']['cost'],2) }} spent · {{ $kubera['today']['impressions'] }} impressions · {{ $kubera['today']['clicks'] }} clicks · {{ $kubera['today']['conversions'] }} Ads conversions</p>
    @foreach($kubera['alerts'] as $alert)
        <p role="status"><strong>Review</strong> · {{ $alert }}</p>
    @endforeach
    @if($kubera['analysis'])
        <p><b>Recommendation · {{ $kubera['analysis']['at'] }}</b></p>
        <p>{{ $kubera['analysis']['text'] }}</p>
    @endif
    <details><summary>View CRM, ad, keyword and search reports</summary>
        <div style="white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.6">{{ $kubera['detail'] }}</div>
    </details>
    <p>Read only · refresh every two hours · owner approval required for changes</p>
    <a href="https://ads.google.com/aw/overview?campaignId=24629020006&amp;ocid=8717270378" target="_blank" rel="noopener">Open campaign in Google Ads ↗</a>
</section>
@elseif(($snapshot['account_id'] ?? '') === '534-433-5491' && ($snapshot['campaign_id'] ?? '') === '24629020006' && ($snapshot['currency_code'] ?? '') === 'INR')
<div class="op-block">
    <b>Google Ads · {{ $snapshot['campaign'] }} · {{ $snapshot['campaign_status'] }} at export</b>
    @if(!empty($snapshot['campaign_primary_status']))
        <p>Campaign eligibility · <strong>{{ ucfirst(strtolower(str_replace('_', ' ', $snapshot['campaign_primary_status']))) }}</strong>
            @if(!empty($snapshot['campaign_end_date']))
                · Ends {{ $snapshot['campaign_end_date'] }}
            @endif
        </p>
        @if($snapshot['campaign_status'] === 'ENABLED' && $snapshot['campaign_primary_status'] === 'NOT_ELIGIBLE')
            <p role="alert">Google reports a delivery blocker. Check campaign diagnostics before changing any settings.</p>
        @endif
        @if(is_array($snapshot['campaign_primary_status_reasons'] ?? null) && !empty($snapshot['campaign_primary_status_reasons']))
            <p>Google’s reported reasons · {{ strtolower(str_replace('_', ' ', implode(', ', $snapshot['campaign_primary_status_reasons']))) }}</p>
        @endif
    @endif
    <p>Windsor.ai · {{ $snapshot['from'] }} to {{ $snapshot['to'] }} · exported {{ $snapshot['exported'] }}. Last day partial.</p>
    @if(empty($snapshot['synced_at']))
        <p>Manual export. Automatic reporting is awaiting its first successful sync.</p>
    @elseif(time() - $snapshot['synced_at'] > 7 * 3600)
        <p role="alert"><strong>Report overdue.</strong> Check the Windsor connection before using these figures.</p>
    @else
        <p>Automatic report · refreshes every six hours. Check Google Ads for current delivery.</p>
    @endif
    <p>₹{{ number_format($snapshot['cost'], 2) }} spent · {{ $snapshot['impressions'] }} impressions · {{ $snapshot['clicks'] }} clicks · {{ $snapshot['conversions'] }} Ads conversions · ₹{{ $snapshot['budget_amount'] }} average daily budget</p>
    <a href="https://ads.google.com/aw/overview?campaignId=24629020006&amp;ocid=8717270378" target="_blank" rel="noopener">View live campaign in Google Ads ↗</a>
</div>
@endif
<div class="op-grid">
<div class="op-block"><b>{{ $trackingSettings['gtm_container_id'] ?: 'No container ID saved' }}</b>
<p>Website configuration · {{ $trackingSettings['ga4_measurement_id'] ?: 'GA4 ID missing' }}</p>
<button type="button" class="op-primary" data-op="base">Check published tags</button>
<a href="https://tagmanager.google.com/#/container/accounts/6272575531/containers/208238910/workspaces" rel="noopener" target="_blank">Open GTM ↗</a></div>
<div class="op-block"><b>Google Tag Manager access</b>
<p id="op-api">{{ $gtmConnected ? 'Authorized · verify container access' : 'Read access needed for the full audit' }}</p>
<button type="button" data-op="connect">{{ $gtmConnected ? 'Reconnect Google' : 'Connect Google' }}</button>
<p>Use astroinsights.guru@gmail.com. Changes and publishing stay in Tag Manager.</p></div>
</div>
<div id="op-check" role="status" aria-live="polite"></div><ul id="op-warnings"></ul>
<p id="op-mappings"></p>
<p>These checks verify tag configuration. Use Tag Assistant to check delivery. Only a successful pandit booking request should fire the Ads lead tag. Retries, chat and Deepdan requests should never fire it.</p>
<b>CRM enquiries marked Google Ads · last 30 days</b>
<p>These are CRM records. Google Ads conversions and spend require a separate report. A campaign ID identifies the URL used, but does not prove a paid click.</p>
@if(collect($trackingReport['rows'])->contains(fn($row) => !$row->campaign_id || !$row->ad_group_id))
<p role="status">Some enquiries lack campaign or ad group IDs. Exclude those rows from ad group comparisons.</p>
@endif
<p>By CRM creation date from {{ $trackingReport['from'] }} IST. Chat is included in leads. Booking value includes only manually linked orders with successful payments and no refund flag.</p>
<div style="max-width:100%;overflow:auto">
<table><thead><tr><th>Campaign / Ad group</th><th>Leads</th><th>Chat</th><th>Click IDs</th><th>Qualified</th><th>Won</th><th>Paid</th><th>Booked value</th></tr></thead><tbody>
@forelse($trackingReport['rows'] as $row)
<tr><td>{{ $row->campaign_id ?: 'Unattributed' }} / {{ $row->ad_group_id ?: '—' }}</td><td>{{ $row->leads }}</td><td>{{ $row->chats }}</td><td>{{ $row->click_ids }}</td><td>{{ $row->qualified }}</td><td>{{ $row->won }}</td><td>{{ $row->paid }}</td><td>₹{{ number_format($row->booked_value,2) }}</td></tr>
@empty
<tr><td colspan="8">No booking or chat leads marked Google Ads for this period.</td></tr>
@endforelse
</tbody></table></div>
<p>Campaign IDs come from URL parameters. Unattributed leads remain separate. CRM stages show current status. Click IDs indicate presence only.</p>
<button type="button" data-op="review">Review CRM results with AI</button>
<a href="{{ route('growth-os.ai') }}">Ads spend &amp; approvals ↗</a>
<div role="status" id="op-review"></div>
<details><summary>Link an attributed lead to a paid puja order</summary>
<p>Confirm the lead and order belong together. A lead and order can each be linked once.</p>
<label>Lead ID <input inputmode="numeric" id="op-lead"></label>
<label>Order ID <input inputmode="numeric" id="op-order"></label>
<button type="button" data-op="link">Verify &amp; link</button><div role="status" id="op-link"></div></details>
</section>
<script>
(function(){
 const panel=document.getElementById('op-attribution'), get=id=>document.getElementById('op-'+id);
 const check=get('check'), warnings=get('warnings');
 async function run(btn){
  const mode=btn.dataset.op, out=mode==='review'||mode==='link'?get(mode):check;
  const data={};
  if(mode==='link'){
    data.lead_id=get('lead').value.trim(); data.order_id=get('order').value.trim();
    if(!/^[1-9]\d*$/.test(data.lead_id)||!/^[1-9]\d*$/.test(data.order_id)){out.textContent='Use numeric IDs.';return;}
    if(!confirm('Link lead '+data.lead_id+' to paid order '+data.order_id+'?'))return;
    data.confirm=true;
  }
  if(mode==='base'){
   warnings.replaceChildren();get('mappings').textContent='';
   get('api').textContent='Checking container access…';
  }
  btn.disabled=true;out.textContent=mode==='review'?'Reviewing aggregate CRM data…':'Checking…';
  try{
   const opt={method:mode==='base'?'GET':'POST',cache:'no-store',headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':@json(csrf_token())}};
   if(opt.method==='POST')opt.body=JSON.stringify(data);
   const r=await fetch(panel.dataset[mode],opt);
   if(!r.headers.get('Content-Type')?.includes('application/json'))throw Error('Sign in again and retry.');
   const result=await r.json();
   if(!r.ok||!result.success)throw Error(result.message||'Request failed. Check your permissions.');
   if(mode==='connect'){
     const url=new URL(result.authorization_url);
     if(url.origin!=='https://accounts.google.com')throw Error('Unexpected Google sign-in URL.');
     location.assign(url.href);return;
   }
   if(mode==='link'){location.reload();return;}
   if(mode==='review'){out.textContent=result.recommendations;return;}
   const h=result.health;
   const full=h.source==='Google Tag Manager API';
   get('api').textContent=full?'Read-only access verified · '+h.id:h.authorized?'Authorized · live API check failed':'Read access needed for the full audit';
   if(full && h.ads_mappings && h.ga4_events) get('mappings').textContent='Active Google Ads mappings · '+(h.ads_mappings.join(', ')||'None')+' | GA4 events · '+(h.ga4_events.join(', ')||'None');
   out.textContent=[h.source,h.version?'Version '+h.version:'',h.checked,h.notice,h.warnings.length?h.warnings.length+' items to check':'No known mapping gaps detected. Preview required.'].filter(Boolean).join(' · ');
   h.warnings.forEach(msg=>{const li=document.createElement('li');li.textContent=msg;warnings.appendChild(li);});
  }catch(e){if(mode==='base')get('api').textContent='Container access unverified';out.textContent=e.message;}finally{btn.disabled=false;}
 }
 panel.querySelectorAll('[data-op]').forEach(btn=>btn.addEventListener('click',()=>run(btn)));
 if(new URLSearchParams(location.search).get('tab')==='tracking')run(panel.querySelector('[data-op="base"]'));
})();
</script>
