<section id="google-ads-panel" class="ai-box" style="scroll-margin-top:90px;">
    <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap;">
        <div>
            <h3 style="margin:0;color:#0f172a;font-size:19px;font-weight:800;">Google Ads connection</h3>
            <p style="margin:5px 0;color:#475569;font-size:13px;">Connect your Google account to Growth OS for live campaign reporting and AI reviews.</p>
        </div>
        <span id="ads-connection-badge" style="background:#fef3c7;color:#92400e;padding:6px 12px;border-radius:20px;font-size:12px;font-weight:700;">Loading</span>
    </div>
    <div style="margin:12px 0;padding:12px;background:#f1f5f9;border-radius:10px;font-size:12px;color:#334155;">
        <strong>Google Cloud setup</strong>
        <ol style="margin:6px 0 0;padding-left:19px;">
            <li>Enable the Google Ads API in your Google Cloud project and apply for production access on its API overview page.</li>
            <li>Create a Web application OAuth client in that project. Add this authorized redirect URI.</li>
        </ol>
        <code id="ads-redirect-uri" style="display:block;overflow-wrap:anywhere;margin:7px 0;">{{ route('api.manager.google.callback') }}</code>
        <button type="button" id="ads-copy-uri" style="border:1px solid #cbd5e1;background:white;border-radius:6px;padding:5px 9px;cursor:pointer;">Copy redirect URI</button>
    </div>
    <form novalidate id="ads-settings-form" style="display:grid;gap:10px;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));">
        <label style="font-size:12px;font-weight:700;">OAuth client ID
            <input class="ai-input" name="client_id" required value="{{ $googleSuiteSettings['client_id'] ?? '' }}" placeholder="...apps.googleusercontent.com" autocomplete="off">
        </label>
        <label style="font-size:12px;font-weight:700;">OAuth client secret
            <input class="ai-input" name="client_secret" type="password" autocomplete="new-password" placeholder="{{ !empty($googleSuiteSettings['client_secret_configured']) ? 'Stored securely, leave blank to keep' : 'Enter client secret' }}">
        </label>
        <label style="font-size:12px;font-weight:700;">Ads customer ID
            <input class="ai-input" name="customer_id" required inputmode="numeric" pattern="[0-9]{10}" maxlength="10" value="{{ $googleSuiteSettings['ads_customer_id'] ?? '' }}" placeholder="5344335491">
        </label>
        <div style="grid-column:1/-1;"><button type="submit" class="ai-btn-dark">Save Google settings</button></div>
    </form>
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:14px;">
        <button type="button" id="ads-connect" class="ai-btn-gold">Connect with Google</button>
        <button type="button" id="ads-discover" class="ai-btn-dark">Check accessible accounts</button>
        <button type="button" id="ads-report" class="ai-btn-dark">Load campaign report</button>
        <button type="button" id="ads-review" class="ai-btn-dark">AI optimization review</button>
    </div>
    <p id="ads-feedback" role="status" style="font-size:13px;color:#334155;white-space:pre-wrap;"></p>
    <div id="ads-results" style="font-size:13px;color:#334155;white-space:pre-wrap;overflow-wrap:anywhere;"></div>
    <p style="font-size:11px;color:#64748b;">Sign in as astroinsights.guru@gmail.com. AI reviews use live metrics. Campaign status changes require confirmation.</p>
</section>
<script>
(() => {
    const urls = {
        status: @json(route('growth-os.google-ads.status')),
        settings: @json(route('growth-os.google-ads.settings')),
        connect: @json(route('growth-os.google-ads.connect')),
        accounts: @json(route('growth-os.google-ads.accounts')),
        campaigns: @json(route('growth-os.google-ads.campaigns')),
        review: @json(route('growth-os.google-ads.review')),
        propose: @json(route('growth-os.google-ads.propose')),
        apply: @json(route('growth-os.google-ads.apply'))
    };
    const form = document.getElementById('ads-settings-form');
    const feedback = document.getElementById('ads-feedback');
    const results = document.getElementById('ads-results');
    const badge = document.getElementById('ads-connection-badge');
    const csrf = @json(csrf_token());
    async function call(url, method = 'GET', body) {
        const response = await fetch(url, {
            method, credentials:'same-origin',
            headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},
            ...(body ? {body:JSON.stringify(body)} : {})
        });
        const data = await response.json().catch(() => ({}));
        if (response.status === 419) throw new Error('Your admin session expired. Sign in again and reload this page.');
        if (response.status === 401 || response.status === 403) throw new Error('Administrator access is required. Sign in with an authorized admin account.');
        if (data.errors) throw new Error(Object.values(data.errors).flat().join(' '));
        if (!response.ok || data.success !== true) throw new Error(data.message || 'Request failed (HTTP '+response.status+').');
        return data;
    }
    let connectionState = null;
    async function status() {
        try {
            const data = await call(urls.status);
            connectionState = data;
            const ads = (data.connections || []).find(item => item.provider === 'google_ads');
            badge.textContent = ads?.connected ? 'Google authorized' : data.configured ? 'Ready to authorize' : 'Setup required';
            badge.style.background = ads?.connected ? '#dcfce7' : '#fef3c7';
            badge.style.color = ads?.connected ? '#166534' : '#92400e';
            if (!data.configured) feedback.textContent = 'Enter the Google OAuth client ID and secret, then save settings.';
            else if (!ads?.connected) feedback.textContent = 'Settings saved. Connect with Google to enable reporting.';
        } catch (error) { badge.textContent = 'Status unavailable'; feedback.textContent = error.message; }
    }
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const id = form.elements.client_id.value.trim();
        const secret = form.elements.client_secret.value.trim();
        const customer = form.elements.customer_id.value.trim().replace(/-/g, '');
        if (!id.endsWith('.apps.googleusercontent.com')) { feedback.textContent = 'Enter your Google Cloud OAuth client ID ending in .apps.googleusercontent.com.'; form.elements.client_id.focus(); return; }
        if (!secret && !@json(!empty($googleSuiteSettings['client_secret_configured']))) { feedback.textContent = 'Enter the OAuth client secret.'; form.elements.client_secret.focus(); return; }
        if (!/^\d{10}$/.test(customer)) { feedback.textContent = 'Enter the 10 digit Google Ads customer ID.'; form.elements.customer_id.focus(); return; }
        form.elements.customer_id.value = customer;
        feedback.textContent = 'Saving settings&';
        try {
            const fields = Object.fromEntries(new FormData(form));
            await call(urls.settings, 'POST', fields);
            form.elements.client_secret.value = '';
            feedback.textContent = 'Settings saved.';
            await status();
        } catch (error) { feedback.textContent = error.message; }
    });
    document.getElementById('ads-copy-uri').onclick = async () => {
        try { await navigator.clipboard.writeText(document.getElementById('ads-redirect-uri').textContent.trim()); feedback.textContent = 'Redirect URI copied.'; }
        catch { feedback.textContent = 'Select and copy the redirect URI shown above.'; }
    };
    document.getElementById('ads-connect').onclick = async () => {
        if (!connectionState?.configured) { feedback.textContent = 'Enter the OAuth client ID and secret, then save settings first.'; document.querySelector('[name=client_id]').focus(); return; }
        const popup = window.open('about:blank','onlinePujaGoogleAds','popup,width=560,height=720');
        try {
            const data = await call(urls.connect, 'POST', {});
            if (popup) popup.location.href = data.authorization_url; else window.location.href = data.authorization_url;
            feedback.textContent = 'Finish Google authorization, then return here.';
        } catch (error) { if (popup) popup.close(); feedback.textContent = error.message; }
    };
    window.addEventListener('message', event => {
        if (event.origin === window.location.origin && event.data?.type === 'onlinepuja-google-oauth') {
            feedback.textContent = event.data.message || 'Authorization finished.';
            status();
        }
    });
    window.addEventListener('focus', status);
    document.getElementById('ads-discover').onclick = async () => {
        if (!connectionState?.connections?.some(row => row.provider === 'google_ads' && row.connected)) { feedback.textContent = 'Save OAuth settings and connect with Google first.'; return; }
        feedback.textContent = 'Checking Google Ads access…';
        try { const data = await call(urls.accounts); results.textContent = 'Directly accessible customer IDs: '+(data.customer_ids.join(', ') || 'none'); feedback.textContent = 'Account discovery complete.'; }
        catch (error) { feedback.textContent = error.message; }
    };
    document.getElementById('ads-report').onclick = async () => {
        if (!connectionState?.connections?.some(row => row.provider === 'google_ads' && row.connected)) { feedback.textContent = 'Save OAuth settings and connect with Google first.'; return; }
        feedback.textContent = 'Loading live campaigns…';
        try {
            const data = await call(urls.campaigns);
            const t = data.totals;
            results.textContent = 'Last 30 days · '+data.currency+' '+Number(t.cost).toFixed(2)+' spend · '+t.clicks+' clicks · '+t.conversions+' conversions\n\n'+data.campaigns.map(c => c.name+' · '+c.status+' · '+c.clicks+' clicks · '+c.conversions+' conversions · '+data.currency+' '+c.cost.toFixed(2)).join('\n');
            feedback.textContent = 'Live report loaded.';
            for (const campaign of data.campaigns) {
                if (!['ENABLED','PAUSED'].includes(campaign.status)) continue;
                const row = document.createElement('div');
                row.style.cssText = 'padding:8px 0;border-top:1px solid #cbd5e1;display:flex;gap:10px;align-items:center;flex-wrap:wrap;';
                const label = document.createElement('span');
                label.textContent = campaign.name+' · '+campaign.status;
                const action = document.createElement('button');
                action.type = 'button';
                action.textContent = campaign.status === 'ENABLED' ? 'Review pause' : 'Review enable';
                action.style.cssText = 'border:1px solid #94a3b8;border-radius:7px;background:white;color:#0f172a;padding:6px 10px;cursor:pointer;';
                action.onclick = async () => {
                    action.disabled = true;
                    try {
                        const next = campaign.status === 'ENABLED' ? 'PAUSED' : 'ENABLED';
                        const proposal = await call(urls.propose, 'POST', {campaign_id:campaign.id,status:next});
                        if (!window.confirm('Change '+proposal.campaign_name+' from '+proposal.previous+' to '+proposal.status+'? Enabling may start spending.')) return;
                        await call(urls.apply, 'POST', {proposal_id:proposal.proposal_id,confirm:true});
                        feedback.textContent = 'Campaign status updated. Reload the report for current data.';
                        action.textContent = 'Updated';
                    } catch (error) { feedback.textContent = error.message; }
                    finally { if (action.textContent !== 'Updated') action.disabled = false; }
                };
                row.append(label, action);
                results.append(row);
            }
        } catch (error) { feedback.textContent = error.message; }
    };
    document.getElementById('ads-review').onclick = async () => {
        if (!connectionState?.connections?.some(row => row.provider === 'google_ads' && row.connected)) { feedback.textContent = 'Save OAuth settings and connect with Google first.'; return; }
        feedback.textContent = 'Preparing AI review…';
        try { const data = await call(urls.review, 'POST', {period:'LAST_30_DAYS'}); results.textContent = data.recommendations; feedback.textContent = 'AI review ready.'; }
        catch (error) { feedback.textContent = error.message; }
    };
    status();
})();
</script>
