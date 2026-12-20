@php
  $opWaRaw = preg_replace('/\D+/', '', (string) \App\Brain\Vault::get('founder_whatsapp', '917007158014'));
  if (strlen($opWaRaw) === 10) {
      $opWaRaw = '91' . $opWaRaw;
  }
  $opWaNumber = $opWaRaw ?: '917007158014';
  $opWaDefaultUrl = 'https://wa.me/' . $opWaNumber . '?text=' . rawurlencode('Om Namah Shivay! I need Vedic Jyotish / Panditji Puja guidance from OnlinePuja.live.');

  $opUser = function_exists('authcheck') ? authcheck() : null;
  $opUserData = [
      'name' => $opUser['name'] ?? ($opUser->name ?? ''),
      'phone' => $opUser['contactNo'] ?? ($opUser->contactNo ?? ''),
      'birth_date' => !empty($opUser['birthDate'] ?? ($opUser->birthDate ?? '')) ? substr((string) ($opUser['birthDate'] ?? $opUser->birthDate), 0, 10) : '',
      'birth_time' => $opUser['birthTime'] ?? ($opUser->birthTime ?? ''),
      'birth_place' => $opUser['birthPlace'] ?? ($opUser->birthPlace ?? ''),
  ];
@endphp

<style>
  .op-kashi-fab {
    position: fixed; right: 18px; bottom: 18px; z-index: 9998;
    display: inline-flex; align-items: center; gap: 9px;
    background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
    color: #0B0F19; border: 1.5px solid rgba(253, 230, 138, 0.75);
    border-radius: 999px; padding: 11px 18px;
    font-weight: 800; font-size: 13.5px; cursor: pointer;
    box-shadow: 0 10px 30px rgba(245, 158, 11, 0.38), 0 0 18px rgba(245, 158, 11, 0.22);
    font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
  }
  .op-kashi-fab:hover {
    transform: translateY(-2px);
    box-shadow: 0 14px 34px rgba(245, 158, 11, 0.5);
  }
  .op-kashi-fab:focus-visible,
  .op-kashi-panel button:focus-visible,
  .op-kashi-panel a:focus-visible,
  .op-kashi-panel input:focus-visible { outline: 2px solid #FDE68A; outline-offset: 2px; }
  .op-kashi-fab-dot {
    width: 9px; height: 9px; border-radius: 50%;
    background: #10B981; box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
    animation: opKashiPulse 1.8s infinite;
  }
  @keyframes opKashiPulse {
    0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.75); }
    70% { box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
    100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
  }

  .op-kashi-panel {
    position: fixed; right: 18px; bottom: 74px; z-index: 999999;
    width: min(430px, calc(100vw - 24px));
    height: min(670px, calc(100dvh - 96px));
    background: #070B14; color: #F8FAFC;
    border: 1px solid rgba(245, 158, 11, 0.42); border-radius: 20px;
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.78), 0 0 28px rgba(245, 158, 11, 0.14);
    display: none; flex-direction: column; overflow: hidden;
    font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  }
  .op-kashi-panel.open { display: flex; }

  .op-kashi-panel, .op-kashi-panel * { box-sizing: border-box; }
  .op-kashi-panel.fullscreen {
    inset: 0 !important; right: 0 !important; bottom: 0 !important;
    width: 100vw !important; height: 100dvh !important; max-height: 100dvh !important;
    border-radius: 0 !important; border: none !important;
  }
  .op-kashi-panel.fullscreen .op-kashi-msgs,
  .op-kashi-panel.fullscreen .op-kashi-chips,
  .op-kashi-panel.fullscreen .op-kashi-form,
  .op-kashi-panel.fullscreen .op-kashi-leadbar,
  .op-kashi-panel.fullscreen .op-kashi-birthdrawer {
    padding-left: max(14px, calc((100vw - 760px) / 2));
    padding-right: max(14px, calc((100vw - 760px) / 2));
  }
  body.op-kashi-open .op-kashi-fab { display: none !important; }
  @media (max-width: 768px) {
    body.op-kashi-open { overflow: hidden !important; }
    .op-kashi-panel {
      inset: 0 !important; right: 0 !important; bottom: 0 !important;
      width: 100vw !important; height: 100dvh !important; max-height: 100dvh !important;
      border-radius: 0 !important; border: none !important;
    }
    .op-kashi-head {
      padding-top: max(12px, env(safe-area-inset-top)) !important;
    }
    .op-kashi-form {
      padding-bottom: max(10px, env(safe-area-inset-bottom)) !important;
    }
    .op-kashi-expand-btn { display: none !important; }
  }

  .op-kashi-head {
    flex-shrink: 0; padding: 11px 13px;
    background: linear-gradient(135deg, #162033 0%, #0F172A 100%);
    border-bottom: 1px solid rgba(245, 158, 11, 0.22);
    display: flex; justify-content: space-between; align-items: center; gap: 8px;
  }
  .op-kashi-brand { display: flex; align-items: center; gap: 9px; min-width: 0; }
  .op-kashi-avatar {
    width: 33px; height: 33px; border-radius: 50%; flex-shrink: 0;
    background: linear-gradient(135deg, #F59E0B, #B45309);
    color: #0B0F19; font-weight: 900; font-size: 16px;
    display: flex; align-items: center; justify-content: center;
    border: 1px solid rgba(253, 230, 138, 0.7);
  }
  .op-kashi-title { font-weight: 800; font-size: 13.5px; color: #FBBF24; line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .op-kashi-sub { font-size: 10.5px; color: #34D399; font-weight: 600; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .op-kashi-head-actions { display: flex; align-items: center; gap: 6px; flex-shrink: 0; }
  .op-kashi-lang-btn {
    background: rgba(245, 158, 11, 0.16); color: #FDE68A;
    border: 1px solid rgba(245, 158, 11, 0.45); border-radius: 999px;
    padding: 4px 8px; font-size: 10.5px; font-weight: 800; cursor: pointer;
  }
  .op-kashi-lang-btn:hover { background: rgba(245, 158, 11, 0.28); }
  .op-kashi-lang-btn, .op-kashi-wa-pill, .op-kashi-close, .op-kashi-birth-toggle,
  .op-kashi-birthsave, .op-kashi-form button, .op-kashi-leadform button,
  .op-kashi-chip, .op-kashi-btn-puja, .op-kashi-btn-wa {
    transition: color .16s ease, background-color .16s ease, border-color .16s ease, transform .16s ease, box-shadow .16s ease;
  }
  .op-kashi-wa-pill {
    display: inline-flex; align-items: center; gap: 4px;
    background: #10B981; color: #052E16 !important;
    text-decoration: none; font-weight: 800; font-size: 10.5px;
    padding: 5px 9px; border-radius: 999px;
  }
  .op-kashi-wa-pill:hover { background: #34D399; }
  .op-kashi-birth-toggle:hover { background: rgba(245, 158, 11, .3); border-color: rgba(253, 230, 138, .75); }
  .op-kashi-close {
    background: rgba(255, 255, 255, 0.08); border: none; color: #94A3B8;
    width: 26px; height: 26px; border-radius: 50%; font-size: 14px;
    cursor: pointer; display: flex; align-items: center; justify-content: center;
  }
  .op-kashi-close:hover { background: rgba(255, 255, 255, 0.16); color: #F8FAFC; }

  /* Inline WhatsApp Lead Capture Bar */
  .op-kashi-leadbar {
    flex-shrink: 0;
    background: rgba(16, 185, 129, 0.1);
    border-bottom: 1px solid rgba(16, 185, 129, 0.25);
    padding: 7px 12px;
  }
  .op-kashi-leadbar-label {
    font-size: 11px; font-weight: 700; color: #A7F3D0; margin-bottom: 5px;
    display: flex; align-items: center; justify-content: space-between; gap: 8px;
  }
  .op-kashi-birth-toggle {
    background: rgba(245, 158, 11, 0.15); color: #FDE68A;
    border: 1px solid rgba(245, 158, 11, 0.38); border-radius: 999px;
    padding: 2px 8px; font-size: 10px; font-weight: 700; cursor: pointer; white-space: nowrap;
  }
  .op-kashi-leadform { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
  .op-kashi-leadform input {
    flex: 1; min-width: 0; background: #131C31; color: #F8FAFC;
    border: 1px solid rgba(16, 185, 129, 0.45); border-radius: 8px;
    padding: 6px 10px; font-size: 12px; outline: none;
  }
  .op-kashi-leadform input::placeholder { color: #64748B; }
  .op-kashi-marketing-consent { display:flex; align-items:flex-start; gap:6px; width:100%; color:#94A3B8; font-size:10px; line-height:1.35; }
  .op-kashi-leadform input.op-kashi-consent-check { flex:0 0 auto; width:14px; min-width:14px; height:14px; padding:0; margin:1px 0 0; accent-color:#10B981; }
  .op-kashi-leadform button {
    background: #10B981; color: #052E16; border: none; border-radius: 8px;
    padding: 6px 10px; font-weight: 800; font-size: 11px; cursor: pointer; white-space: nowrap;
  }

  /* Birth Details Drawer for Kundli Awareness */
  .op-kashi-birthdrawer {
    flex-shrink: 0; display: none; padding: 8px 12px;
    background: #131C31; border-bottom: 1px solid rgba(245, 158, 11, 0.25);
  }
  .op-kashi-birthdrawer.open { display: block; }
  .op-kashi-birthgrid { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
  .op-kashi-birthgrid input {
    width: 100%; background: #0B1120; color: #F8FAFC;
    border: 1px solid rgba(255, 255, 255, 0.14); border-radius: 7px;
    padding: 5px 8px; font-size: 11.5px; outline: none;
  }
  .op-kashi-birthactions { display: flex; justify-content: space-between; align-items: center; margin-top: 6px; gap: 8px; }
  .op-kashi-birthsave {
    background: #F59E0B; color: #0B0F19; border: none; border-radius: 7px;
    padding: 5px 12px; font-size: 11px; font-weight: 800; cursor: pointer;
  }
  .op-kashi-birthsave:hover:not(:disabled) { background: #FBBF24; color: #0B0F19 !important; transform: translateY(-1px); }

  .op-kashi-msgs {
    flex: 1 1 auto; min-height: 140px; overflow-y: auto; padding: 11px 12px;
    display: flex; flex-direction: column; gap: 9px; background: #0B1120;
    scrollbar-width: thin; scrollbar-color: rgba(245, 158, 11, 0.3) transparent;
  }
  .op-kashi-msg {
    max-width: 89%; padding: 9px 12px; border-radius: 14px;
    font-size: 12.5px; line-height: 1.5; word-break: break-word;
  }
  .op-kashi-bot {
    align-self: flex-start; background: #131C31; color: #E2E8F0;
    border: 1px solid rgba(255, 255, 255, 0.09); border-bottom-left-radius: 4px;
  }
  .op-kashi-bot, .op-kashi-bot * { color: #E2E8F0 !important; }
  .op-kashi-user {
    align-self: flex-end; background: linear-gradient(135deg, #F59E0B, #D97706);
    color: #0B0F19 !important; font-weight: 700; border-bottom-right-radius: 4px;
  }

  .op-kashi-card {
    margin-top: 8px; padding: 9px 10px; border-radius: 10px;
    background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.35);
  }
  .op-kashi-card-title { font-weight: 800; font-size: 12px; color: #FDE68A; }
  .op-kashi-card-meta { font-size: 11px; color: #CBD5E1; margin-top: 2px; }
  .op-kashi-card-actions { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 7px; }
  .op-kashi-btn-puja {
    display: inline-block; background: #F59E0B; color: #0B0F19 !important;
    text-decoration: none; font-weight: 800; font-size: 11px;
    padding: 5px 10px; border-radius: 7px;
  }
  .op-kashi-btn-puja:hover { background: #FBBF24; color: #0B0F19 !important; text-decoration: none; transform: translateY(-1px); }
  .op-kashi-btn-wa {
    display: inline-flex; align-items: center; gap: 4px;
    background: rgba(16, 185, 129, 0.18); color: #6EE7B7 !important;
    border: 1px solid rgba(16, 185, 129, 0.45);
    text-decoration: none; font-weight: 700; font-size: 11px;
    padding: 5px 10px; border-radius: 7px;
  }
  .op-kashi-btn-wa:hover { background: rgba(16, 185, 129, .3); border-color: #34D399; color: #A7F3D0 !important; text-decoration: none; transform: translateY(-1px); }

  /* Zero-scrollbar wrapped chips — flex-shrink: 0 ensures none are clipped */
  .op-kashi-chips {
    flex-shrink: 0;
    display: flex; flex-wrap: wrap; gap: 5px; padding: 7px 10px;
    background: #0F172A; border-top: 1px solid rgba(255, 255, 255, 0.06);
  }
  .op-kashi-chip {
    font-size: 10.5px; font-weight: 600; padding: 4px 9px;
    border-radius: 999px; border: 1px solid rgba(245, 158, 11, 0.4);
    background: rgba(245, 158, 11, 0.11); color: #FDE68A; cursor: pointer;
    transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease, transform 0.15s ease;
  }
  .op-kashi-chip:hover { background: rgba(245, 158, 11, 0.24); border-color: #FBBF24; color: #FFF7D6; transform: translateY(-1px); }

  .op-kashi-form {
    flex-shrink: 0;
    display: flex; gap: 8px; padding: 9px 10px; background: #0F172A;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
  }
  .op-kashi-form input {
    flex: 1; min-width: 0; background: #131C31; color: #F8FAFC;
    border: 1px solid rgba(255, 255, 255, 0.15); border-radius: 999px;
    padding: 8px 13px; font-size: 12.5px; outline: none;
  }
  .op-kashi-form input:focus { border-color: rgba(245, 158, 11, 0.65); }
  .op-kashi-form button {
    background: linear-gradient(135deg, #10B981, #059669);
    color: #052E16; border: none; border-radius: 999px;
    padding: 8px 15px; font-weight: 800; font-size: 12px; cursor: pointer; white-space: nowrap;
  }
  .op-kashi-form button:hover:not(:disabled),
  .op-kashi-leadform button:hover:not(:disabled) { background: #34D399; color: #052E16 !important; box-shadow: 0 4px 14px rgba(16, 185, 129, .24); transform: translateY(-1px); }
  .op-kashi-form button:disabled,
  .op-kashi-leadform button:disabled { cursor: wait; opacity: .72; }

  .op-kashi-typing { display: inline-flex; gap: 4px; align-items: center; padding: 2px 0; }
  .op-kashi-wait { color: #CBD5E1 !important; font-size: 11.5px; }
  .op-kashi-typing span {
    width: 6px; height: 6px; border-radius: 50%; background: #F59E0B;
    animation: opKashiDot 1.2s infinite ease-in-out;
  }
  .op-kashi-typing span:nth-child(2) { animation-delay: 0.2s; }
  .op-kashi-typing span:nth-child(3) { animation-delay: 0.4s; }
  @keyframes opKashiDot {
    0%, 80%, 100% { opacity: 0.3; transform: scale(0.8); }
    40% { opacity: 1; transform: scale(1.1); }
  }
</style>

<button type="button" class="op-kashi-fab notranslate" translate="no" onclick="opToggleKashiChat()" aria-label="Open Kashi Seva Desk">
  <span class="op-kashi-fab-dot"></span>
  <span id="opKashiFabLabel">ॐ Kashi Seva Desk</span>
</button>

<div id="opKashiPanel" class="op-kashi-panel notranslate" translate="no" role="dialog" aria-label="Kashi Seva Desk AI Chat">
  <div class="op-kashi-head">
    <div class="op-kashi-brand">
      <div class="op-kashi-avatar">ॐ</div>
      <div style="min-width:0;">
        <div id="opKashiTitle" class="op-kashi-title">Kashi Seva Desk</div>
        <div id="opKashiSub" class="op-kashi-sub">● Vedic Jyotish AI &amp; Pandit Assist</div>
      </div>
    </div>
    <div class="op-kashi-head-actions">
      <button type="button" id="opKashiLangBtn" class="op-kashi-lang-btn" onclick="opToggleKashiLang()">हिन्दी</button>
      <a href="{{ $opWaDefaultUrl }}" target="_blank" rel="noopener" class="op-kashi-wa-pill" onclick="opTrackWaClick('header')">WhatsApp ↗</a>
      <button type="button" id="opKashiExpandBtn" class="op-kashi-close op-kashi-expand-btn" onclick="opToggleKashiFullscreen()" title="Toggle Full Screen" aria-label="Toggle Full Screen">❐</button>
      <button type="button" class="op-kashi-close" onclick="opToggleKashiChat()" aria-label="Close">✕</button>
    </div>
  </div>

  <div id="opKashiLeadBar" class="op-kashi-leadbar">
    <div class="op-kashi-leadbar-label">
      <span id="opKashiLeadLabel">📲 Get Free Kundli &amp; Muhurat on WhatsApp</span>
      <button type="button" id="opKashiBirthToggle" class="op-kashi-birth-toggle" onclick="opToggleBirthDrawer()">🔮 Birth Details</button>
    </div>
    <form id="opKashiLeadForm" class="op-kashi-leadform">
      <input id="opKashiWaInput" type="tel" inputmode="numeric" maxlength="13" placeholder="10-digit WhatsApp no." required />
      <label class="op-kashi-marketing-consent"><input id="opKashiMarketingOptIn" class="op-kashi-consent-check" type="checkbox" value="1"><span data-en="Optional: Send daily Panchang and puja offers on WhatsApp. Reply STOP to unsubscribe." data-hi="&#2357;&#2376;&#2325;&#2354;&#2367;&#2325;&#58;&#32;&#87;&#104;&#97;&#116;&#115;&#65;&#112;&#112;&#32;&#2346;&#2352;&#32;&#2342;&#2376;&#2344;&#2367;&#2325;&#32;&#2346;&#2306;&#2330;&#2366;&#2306;&#2327;&#32;&#2324;&#2352;&#32;&#2346;&#2370;&#2332;&#2366;&#32;&#2325;&#2375;&#32;&#2321;&#2347;&#2364;&#2352;&#32;&#2346;&#2366;&#2319;&#2306;&#2404;&#32;&#2348;&#2306;&#2342;&#32;&#2325;&#2352;&#2344;&#2375;&#32;&#2325;&#2375;&#32;&#2354;&#2367;&#2319;&#32;&#83;&#84;&#79;&#80;&#32;&#2354;&#2367;&#2326;&#2375;&#2306;&#2404;">Optional: Send daily Panchang and puja offers on WhatsApp. Reply STOP to unsubscribe.</span></label>
      <button type="submit" id="opKashiLeadBtn">Get on WA</button>
    </form>
  </div>

  <div id="opKashiBirthDrawer" class="op-kashi-birthdrawer">
    <div class="op-kashi-birthgrid">
      <input id="opKashiDob" type="date" title="Date of Birth" />
      <input id="opKashiTob" type="time" title="Time of Birth" />
    </div>
    <div class="op-kashi-birthactions">
      <input id="opKashiPob" type="text" placeholder="Birth City (e.g. Varanasi)" style="flex:1;background:#0B1120;color:#F8FAFC;border:1px solid rgba(255,255,255,0.14);border-radius:7px;padding:5px 8px;font-size:11.5px;outline:none;" />
      <button type="button" id="opKashiBirthSaveBtn" class="op-kashi-birthsave" onclick="opSaveBirthDetails()">Analyze Kundli</button>
    </div>
  </div>

  <div id="opKashiMsgs" class="op-kashi-msgs"></div>

  <div id="opKashiChips" class="op-kashi-chips"></div>

  <form id="opKashiForm" class="op-kashi-form">
    <input id="opKashiInput" type="text" placeholder="Ask Jyotish, Puja, or share WhatsApp no..." autocomplete="off" required />
    <button type="submit" id="opKashiSendBtn">Send</button>
  </form>
</div>

<script>
(function() {
  const panel = document.getElementById('opKashiPanel');
  const msgs = document.getElementById('opKashiMsgs');
  const input = document.getElementById('opKashiInput');
  const form = document.getElementById('opKashiForm');
  const leadBar = document.getElementById('opKashiLeadBar');
  const leadForm = document.getElementById('opKashiLeadForm');
  const waInput = document.getElementById('opKashiWaInput');
  const marketingOptInEl = document.getElementById('opKashiMarketingOptIn');
  const leadBtn = document.getElementById('opKashiLeadBtn');
  const chipsEl = document.getElementById('opKashiChips');
  const birthDrawer = document.getElementById('opKashiBirthDrawer');
  const dobInput = document.getElementById('opKashiDob');
  const tobInput = document.getElementById('opKashiTob');
  const pobInput = document.getElementById('opKashiPob');
  const defaultWaUrl = @json($opWaDefaultUrl);
  const authUser = @json($opUserData);

  const pageUrl = window.location.href;
  const pageTitle = document.title || '';
  const isPujaPage = /\/puja\//i.test(window.location.pathname);

  let chatLang = (typeof window.getCurrentLanguage === 'function' && window.getCurrentLanguage() === 'hi') ? 'hi' : 'en';
  let userBirth = {
    date: authUser.birth_date || '',
    time: authUser.birth_time || '',
    place: authUser.birth_place || ''
  };
  if (authUser.phone) waInput.value = authUser.phone;
  if (userBirth.date) dobInput.value = userBirth.date;
  if (userBirth.time) tobInput.value = userBirth.time;
  if (userBirth.place) pobInput.value = userBirth.place;

  const history = [];
  let isSending = false;
  let leadCaptureRequestId = null;
  let welcomeRendered = false;

  const copy = {
    en: {
      fab: 'ॐ Kashi Seva Desk',
      title: 'Kashi Seva Desk',
      sub: '● Vedic Jyotish AI & Pandit Assist',
      langBtn: 'हिन्दी',
      leadLabel: '📲 Get Free Kundli & Muhurat on WhatsApp',
      birthToggle: '🔮 Birth Details',
      waPlaceholder: '10-digit WhatsApp no.',
      waBtn: 'Get on WA',
      birthSave: 'Analyze Kundli',
      inputPlaceholder: 'Ask Jyotish, Puja, or share WhatsApp no...',
      sendBtn: 'Send',
      bookPuja: 'Book Puja →',
      waCta: '💬 Chat on WhatsApp ↗',
      welcome: (name) => `Om Namah Shivay${name ? ' ' + name + ' ji' : ''} 🙏 I am your <strong>Kashi Vedic Acharya AI</strong>.${isPujaPage ? ' Ask me about this Puja\'s <strong>Vidhi, Dakshina &amp; Shubh Muhurat</strong>,' : ''} or ask about <strong>Kundli, Dosha &amp; Remedies</strong>.`,
      chips: [
        ...(isPujaPage ? [{ label: '🕉️ This Puja Vidhi & Muhurat', prompt: 'Explain the vidhi, benefits, dakshina and shubh muhurat for the puja on this page: ' + pageTitle }] : []),
        { label: '🔮 Free Kundli & Dasha', prompt: 'Analyze my career, marriage & dasha outlook in Vedic astrology' },
        { label: '🕉️ Rudrabhishek ₹1501', prompt: 'Rudrabhishek Puja Dakshina & Muhurat in Kashi?' },
        { label: '🪔 ₹11 Deepdan', prompt: 'How to book ₹11 Kashi Ganga Deepdan?' },
        { label: '💍 Manglik / Vivah', prompt: 'Manglik Dosha & Vivah Yog remedies in Vedic Jyotish' }
      ]
    },
    hi: {
      fab: 'ॐ काशी सेवा डेस्क',
      title: 'काशी सेवा डेस्क',
      sub: '● वैदिक ज्योतिष AI व पंडित सहायता',
      langBtn: 'EN',
      leadLabel: '📲 WhatsApp पर मुफ़्त कुंडली व शुभ मुहूर्त पाएँ',
      birthToggle: '🔮 जन्म विवरण',
      waPlaceholder: '10 अंकों का WhatsApp नंबर',
      waBtn: 'WA पर पाएँ',
      birthSave: 'कुंडली विश्लेषण करें',
      inputPlaceholder: 'ज्योतिष, पूजा पूछें या WhatsApp नं. लिखें...',
      sendBtn: 'भेजें',
      bookPuja: 'पूजा बुक करें →',
      waCta: '💬 WhatsApp पर बात करें ↗',
      welcome: (name) => `ॐ नमः शिवाय${name ? ' ' + name + ' जी' : ''} 🙏 मैं आपका <strong>काशी वैदिक आचार्य AI</strong> हूँ।${isPujaPage ? ' इस पूजा की <strong>विधि, दक्षिणा व शुभ मुहूर्त</strong> के बारे में पूछें,' : ''} या अपनी <strong>कुंडली, ग्रह दशा, दोष व उपाय</strong> की जानकारी लें।`,
      chips: [
        ...(isPujaPage ? [{ label: '🕉️ इस पूजा की विधि व मुहूर्त', prompt: 'इस पेज की पूजा (' + pageTitle + ') की संपूर्ण विधि, लाभ, दक्षिणा और शुभ मुहूर्त हिंदी में बताएं' }] : []),
        { label: '🔮 कुंडली व ग्रह दशा', prompt: 'मेरी कुंडली में करियर, विवाह योग और वर्तमान दशा का वैदिक ज्योतिष विश्लेषण हिंदी में बताएं' },
        { label: '🕉️ रुद्राभिषेक ₹1501', prompt: 'काशी में रुद्राभिषेक पूजा की दक्षिणा, विधि और शुभ मुहूर्त क्या है?' },
        { label: '🪔 ₹11 काशी दीपदान', prompt: '₹11 काशी गंगा दीपदान कैसे बुक करें?' },
        { label: '💍 मांगलिक व विवाह उपाय', prompt: 'मांगलिक दोष और शीघ्र विवाह के लिए वैदिक ज्योतिष उपाय हिंदी में बताएं' }
      ]
    }
  };

  function applyLangUI() {
    const t = copy[chatLang];
    document.getElementById('opKashiFabLabel').textContent = t.fab;
    document.getElementById('opKashiTitle').textContent = t.title;
    document.getElementById('opKashiSub').textContent = t.sub;
    document.getElementById('opKashiLangBtn').textContent = t.langBtn;
    const lbl = document.getElementById('opKashiLeadLabel');
    if (lbl) lbl.textContent = t.leadLabel;
    const bt = document.getElementById('opKashiBirthToggle');
    if (bt) bt.textContent = t.birthToggle;
    if (waInput) waInput.placeholder = t.waPlaceholder;
    if (leadBtn) leadBtn.textContent = t.waBtn;
    document.getElementById('opKashiBirthSaveBtn').textContent = t.birthSave;
    input.placeholder = t.inputPlaceholder;
    document.getElementById('opKashiSendBtn').textContent = t.sendBtn;

    chipsEl.innerHTML = '';
    t.chips.forEach(function(c) {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'op-kashi-chip';
      btn.textContent = c.label;
      btn.onclick = function() { opSendKashiPreset(c.prompt); };
      chipsEl.appendChild(btn);
    });

    if (!welcomeRendered || history.length === 0) {
      msgs.innerHTML = '<div class="op-kashi-msg op-kashi-bot">' + t.welcome(authUser.name || '') + '</div>';
      welcomeRendered = true;
    }
  }

  window.opToggleKashiLang = function() {
    chatLang = (chatLang === 'hi') ? 'en' : 'hi';
    applyLangUI();
  };

  window.opToggleBirthDrawer = function() {
    birthDrawer.classList.toggle('open');
  };

  window.opSaveBirthDetails = function() {
    userBirth = {
      date: dobInput.value.trim(),
      time: tobInput.value.trim(),
      place: pobInput.value.trim() || 'Varanasi'
    };
    if (!userBirth.date) { dobInput.focus(); return; }
    birthDrawer.classList.remove('open');
    const q = chatLang === 'hi'
      ? `मेरी जन्म तिथि ${userBirth.date}, समय ${userBirth.time || '12:00'}, स्थान ${userBirth.place} है। कृपया मेरी लग्न, राशि, नक्षत्र और मुख्य ज्योतिष मार्गदर्शन बताएं।`
      : `My birth details are DOB: ${userBirth.date}, Time: ${userBirth.time || '12:00'}, Place: ${userBirth.place}. Please calculate my Lagna, Moon Rashi, Nakshatra and key Vedic guidance.`;
    sendToKashiDesk(q);
  };

  window.opTrackWaClick = function(source) {
    try {
      window.dataLayer = window.dataLayer || [];
      window.dataLayer.push({ event: 'front_chat_whatsapp_click', event_source: source || 'kashi_seva_desk' });
      if (typeof fbq === 'function') fbq('track', 'Contact', { content_name: 'Kashi Seva Desk WhatsApp' });
    } catch (_) {}
  };

  function trackLeadCaptured(data) {
    try {
      const txId = data && data.lead_id ? ('lead_' + data.lead_id) : undefined;
      const payload = { event: 'chat_lead', event_source: 'kashi_seva_desk' };
      if (txId) payload.transaction_id = txId;
      window.dataLayer = window.dataLayer || [];
      if (window.google_tag_manager || typeof window.gtag !== 'function') {
        window.dataLayer.push(payload);
      } else {
        const gtagPayload = { event_source: 'kashi_seva_desk' };
        if (txId) gtagPayload.transaction_id = txId;
        window.gtag('event', 'chat_lead', gtagPayload);
      }
      if (typeof fbq === 'function') {
        if (txId) fbq('track', 'Lead', { content_name: 'Kashi Seva Desk WhatsApp Lead' }, { eventID: txId });
        else fbq('track', 'Lead', { content_name: 'Kashi Seva Desk WhatsApp Lead' });
      }
    } catch (_) {}
  }

  function trackKashiChatEvent(eventName) {
    try {
      window.dataLayer = window.dataLayer || [];
      window.dataLayer.push({ event: eventName, event_source: 'kashi_seva_desk' });
    } catch (_) {}
  }

  window.opToggleKashiFullscreen = function() {
    panel.classList.toggle('fullscreen');
    const btn = document.getElementById('opKashiExpandBtn');
    if (btn) btn.textContent = panel.classList.contains('fullscreen') ? '❐' : '⛶';
  };

  window.opToggleKashiChat = function() {
    if (typeof window.getCurrentLanguage === 'function') {
      const siteLang = window.getCurrentLanguage();
      if ((siteLang === 'hi' || siteLang === 'en') && history.length === 0) {
        chatLang = siteLang;
      }
    }
    applyLangUI();
    const willOpen = !panel.classList.contains('open');
    panel.classList.toggle('open', willOpen);
    document.body.classList.toggle('op-kashi-open', willOpen);
    if (willOpen) {
      trackKashiChatEvent('front_chat_open');
      setTimeout(function() { input.focus(); }, 120);
    }
  };

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function formatReplyHtml(text) {
    return escapeHtml(text).replace(/&lt;strong&gt;(.*?)&lt;\/strong&gt;/g, '<strong>$1</strong>').replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>').replace(/\n/g, '<br>');
  }

  function appendMsg(text, who, meta) {
    const t = copy[chatLang];
    const div = document.createElement('div');
    div.className = 'op-kashi-msg ' + (who === 'user' ? 'op-kashi-user' : 'op-kashi-bot');
    if (who === 'user') {
      div.textContent = text;
    } else {
      let html = '<div>' + formatReplyHtml(text) + '</div>';
      const puja = meta && meta.recommended_puja;
      const waUrl = (meta && meta.whatsapp_url) ? meta.whatsapp_url : defaultWaUrl;
      html += '<div class="op-kashi-card">';
      if (puja && puja.title) {
        html += '<div class="op-kashi-card-title">🕉️ ' + escapeHtml(puja.title) + '</div>';
        const bits = [];
        if (puja.place) bits.push(escapeHtml(puja.place));
        if (puja.price) bits.push('₹' + escapeHtml(puja.price));
        if (bits.length) html += '<div class="op-kashi-card-meta">' + bits.join(' • ') + '</div>';
      }
      html += '<div class="op-kashi-card-actions">';
      if (puja && puja.url) html += '<a class="op-kashi-btn-puja" href="' + escapeHtml(puja.url) + '">' + t.bookPuja + '</a>';
      html += '<a class="op-kashi-btn-wa" href="' + escapeHtml(waUrl) + '" target="_blank" rel="noopener" onclick="opTrackWaClick(\'reply_cta\')">' + t.waCta + '</a>';
      html += '</div></div>';
      div.innerHTML = html;
    }
    msgs.appendChild(div);
    msgs.scrollTop = msgs.scrollHeight;
    return div;
  }

  function appendTyping() {
    const div = document.createElement('div');
    div.className = 'op-kashi-msg op-kashi-bot';
    div.setAttribute('role', 'status');
    div.setAttribute('aria-live', 'polite');
    div.innerHTML = '<div class="op-kashi-typing"><span></span><span></span><span></span></div><span class="op-kashi-wait">' + (chatLang === 'hi' ? 'उत्तर तैयार हो रहा है…' : 'Preparing your reply…') + '</span>';
    msgs.appendChild(div);
    msgs.scrollTop = msgs.scrollHeight;
    return div;
  }

  async function sendToKashiDesk(text, extraPhone) {
    if (isSending) return;
    isSending = true;
    trackKashiChatEvent('front_chat_message');
    appendMsg(text, 'user');
    history.push({ role: 'user', text: text });
    if (history.length > 10) history.shift();

    const typingNode = appendTyping();
    const sendButton = document.getElementById('opKashiSendBtn');
    const abortController = new AbortController();
    if (sendButton) sendButton.disabled = true;
    const slowReplyTimer = setTimeout(function () {
      const wait = typingNode.querySelector('.op-kashi-wait');
      if (wait) wait.textContent = chatLang === 'hi' ? 'ज्योतिषीय गणना जारी है…' : 'Still working through your question…';
    }, 6000);
    const requestTimeout = setTimeout(function () { abortController.abort(); }, 18000);
    try {
      if (extraPhone && !leadCaptureRequestId) {
        leadCaptureRequestId = (window.crypto && typeof window.crypto.randomUUID === 'function')
          ? window.crypto.randomUUID()
          : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
              const r = Math.random() * 16 | 0;
              return (c === 'x' ? r : (r & 3 | 8)).toString(16);
            });
      }
      const payload = {
        message: text,
        history: history.slice(-8),
        lang: chatLang,
        name: authUser.name || undefined,
        // Only capture a number explicitly submitted or typed by the visitor.
        phone: extraPhone || undefined,
        request_id: extraPhone ? leadCaptureRequestId : undefined,
        marketing_opt_in: extraPhone && marketingOptInEl ? marketingOptInEl.checked : false,
        birth_date: userBirth.date || undefined,
        birth_time: userBirth.time || undefined,
        birth_place: userBirth.place || undefined,
        page_url: pageUrl,
        page_title: pageTitle
      };

      const res = await fetch('/panditji-booking/chat', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(payload),
        signal: abortController.signal
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.message || 'Chat request failed');
      typingNode.remove();

      const fallbackMsg = chatLang === 'hi'
        ? 'हर हर महादेव 🙏 हमारे काशी आचार्य से सीधे जुड़ने के लिए ऊपर WhatsApp बटन दबाएँ।'
        : 'Har Har Mahadev 🙏 Tap WhatsApp above to connect directly with our Kashi Acharya.';
      const reply = data.reply || fallbackMsg;
      history.push({ role: 'bot', text: reply });
      if (history.length > 10) history.shift();

      if (data.lead_created && data.lead_id && !data.idempotent_replay) trackLeadCaptured(data);
      if (data.lead_captured && extraPhone) {
        leadCaptureRequestId = null;

        if (leadBar) {
          leadBar.innerHTML = '<div class="op-kashi-leadbar-label" style="margin-bottom:0;"><span>✓ ' + (chatLang === 'hi' ? 'WhatsApp जुड़ गया!' : 'WhatsApp Connected!') + ' (#OP-' + escapeHtml(data.lead_id || '') + ')</span></div>';
        }
      }

      appendMsg(reply, 'bot', data);
    } catch (e) {
      typingNode.remove();
      appendMsg(chatLang === 'hi'
        ? 'हर हर महादेव 🙏 कृपया WhatsApp ↗ पर क्लिक करें या +91 7007158014 पर कॉल करें।'
        : 'Har Har Mahadev 🙏 Please tap WhatsApp ↗ above or call +91 7007158014.', 'bot', { whatsapp_url: defaultWaUrl });
    } finally {
      clearTimeout(slowReplyTimer);
      clearTimeout(requestTimeout);
      if (sendButton) sendButton.disabled = false;
      isSending = false;
    }
  }

  window.opSendKashiPreset = function(text) {
    if (!panel.classList.contains('open')) {
      applyLangUI();
      panel.classList.add('open');
      document.body.classList.add('op-kashi-open');
      trackKashiChatEvent('front_chat_open');
    }
    sendToKashiDesk(text);
  };

  if (leadForm) {
    leadForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const digits = waInput.value.replace(/\D/g, '');
      if (digits.length < 10) { waInput.focus(); return; }
      leadBtn.disabled = true;
      leadBtn.textContent = '...';
      const msgText = chatLang === 'hi'
        ? 'कृपया मेरी मुफ़्त कुंडली और शुभ मुहूर्त विवरण WhatsApp पर भेजें: ' + digits
        : 'Please send my Free Kundli & Shubh Muhurat details on WhatsApp: ' + digits;
      sendToKashiDesk(msgText, digits).finally(function() {
        leadBtn.disabled = false;
        leadBtn.textContent = copy[chatLang].waBtn;
      });
    });
  }

  form.addEventListener('submit', function(e) {
    e.preventDefault();
    const val = input.value.trim();
    if (!val) return;
    input.value = '';
    sendToKashiDesk(val);
  });

  window.addEventListener('op:languageChange', function(e) {
    if (e && e.detail && (e.detail.lang === 'hi' || e.detail.lang === 'en')) {
      chatLang = e.detail.lang;
      applyLangUI();
    }
  });

  applyLangUI();
})();
</script>
