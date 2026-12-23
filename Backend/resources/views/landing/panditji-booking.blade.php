<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Book a Kashi Pandit Online | Puja in Varanasi | OnlinePuja.live</title>
  <meta name="description" content="Request a puja with a Kashi pandit. Join by live video across India or check availability in Varanasi and at home. Ask about dates, samagri and fees.">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <link rel="canonical" href="https://onlinepuja.live/panditji-booking">

  @php $gtmId = \App\Brain\Vault::get('gtm_container_id'); $ga4Id = \App\Brain\Vault::get('ga4_measurement_id', 'G-7T63JY1D93'); @endphp
  @if(!empty($gtmId))
  <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ $gtmId }}');</script>
  @else
  <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4Id }}"></script>
  <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{{ $ga4Id }}');</script>
  @endif
  <script>window.OP_GTM_ENABLED=@json(!empty($gtmId));</script>
  @php
    $opMetaPixel = \App\Brain\Vault::get('meta_pixel_id');
    $opMetaEnabled = $opMetaPixel === '1152520234328969' && (!$gtmId || $gtmId === 'GTM-PV6MCLL6');
  @endphp
  {{-- The published container initializes this pixel and owns PageView. --}}
  @if($opMetaEnabled && empty($gtmId))
  <script>
    !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
    n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
    n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
    t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
    document,'script','https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', @json($opMetaPixel));
    fbq('trackSingle', @json($opMetaPixel), 'PageView');
  </script>
  @endif

  <style>
    :root {
      --bg: #0b0f19; --surface: #131c31; --surface-2: #19243e;
      --gold: #f5b942; --saffron: #ff7a18; --emerald: #25d366;
      --text: #f8fafc; --muted: #94a3b8; --border: rgba(245, 185, 66, 0.24);
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }
    body {
      font-family: system-ui, -apple-system, 'Segoe UI', Roboto, 'Noto Sans Devanagari', sans-serif;
      background: radial-gradient(circle at top right, #1e162e 0%, var(--bg) 52%);
      color: var(--text); line-height: 1.55; padding-bottom: 78px;
    }
    a { color: inherit; text-decoration: none; }
    .container { max-width: 1140px; margin: 0 auto; padding: 0 18px; }
    .topbar {
      position: sticky; top: 0; z-index: 40;
      background: rgba(11, 15, 25, 0.92); backdrop-filter: blur(12px);
      border-bottom: 1px solid rgba(255,255,255,0.08);
    }
    .topbar-inner { display: flex; align-items: center; justify-content: space-between; height: 62px; gap: 10px; }
    .brand { display: flex; align-items: center; gap: 9px; font-weight: 800; font-size: 17px; }
    .brand-badge {
      width: 34px; height: 34px; border-radius: 50%;
      background: linear-gradient(135deg, var(--saffron), var(--gold));
      display: grid; place-items: center; color: #111; font-size: 18px;
    }
    .top-actions { display: flex; align-items: center; gap: 8px; }
    .lang-btn {
      background: rgba(245,185,66,0.14); border: 1px solid var(--border);
      color: var(--gold); font-weight: 800; font-size: 12px;
      padding: 7px 11px; border-radius: 999px; cursor: pointer;
    }
    .top-cta {
      background: linear-gradient(135deg, var(--saffron), var(--gold));
      color: #111; font-weight: 800; font-size: 12.5px;
      padding: 8px 14px; border-radius: 999px; white-space: nowrap;
    }
    .hero { padding: 34px 0 38px; }
    .hero-grid { display: grid; grid-template-columns: 1.15fr 0.95fr; gap: 30px; align-items: start; }
    @media (max-width: 880px) { .hero-grid { grid-template-columns: 1fr; } }
    .kashi-pill {
      display: inline-flex; align-items: center; gap: 8px;
      background: rgba(245, 185, 66, 0.14); border: 1px solid var(--border);
      color: var(--gold); font-size: 12px; font-weight: 700;
      padding: 6px 13px; border-radius: 999px; margin-bottom: 16px;
    }
    h1 { font-size: clamp(27px, 4vw, 43px); line-height: 1.18; font-weight: 900; margin-bottom: 14px; letter-spacing: -0.02em; }
    h1 span { background: linear-gradient(90deg, var(--gold), var(--saffron)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
    .hero-sub { font-size: 15.5px; color: #cbd5e1; margin-bottom: 20px; max-width: 560px; }
    .hero-visual {
      position: relative; border-radius: 16px; overflow: hidden;
      border: 1px solid rgba(245, 185, 66, 0.28); margin: 14px 0 14px;
      background: #0f172a; box-shadow: 0 14px 32px rgba(0, 0, 0, 0.35);
    }
    .hero-visual img { width: 100%; height: auto; aspect-ratio: 12 / 7; object-fit: cover; display: block; }
    .hero-visual-cap {
      position: absolute; inset: auto 0 0 0; padding: 28px 14px 10px;
      background: linear-gradient(180deg, transparent 0%, rgba(11, 15, 25, 0.92) 95%);
      font-size: 12.5px; font-weight: 700; color: var(--gold);
      display: flex; align-items: center; justify-content: space-between; gap: 8px;
    }
    .trust-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin-bottom: 20px; }
    .trust-item {
      background: var(--surface); border: 1px solid rgba(255,255,255,0.08);
      border-radius: 12px; padding: 11px 13px; font-size: 13px; font-weight: 600;
      display: flex; align-items: center; gap: 9px;
    }
    .trust-icon { color: var(--gold); font-size: 16px; }
    .stats-bar { display: flex; flex-wrap: wrap; gap: 18px; padding-top: 6px; color: var(--muted); font-size: 13px; }
    .stats-bar strong { color: #fff; font-size: 15px; }

    .booking-card {
      background: linear-gradient(180deg, var(--surface-2) 0%, var(--surface) 100%);
      border: 1px solid rgba(245, 185, 66, 0.35); border-radius: 20px; padding: 22px;
      box-shadow: 0 22px 50px rgba(0, 0, 0, 0.45);
    }
    .booking-title { font-size: 19px; font-weight: 800; margin-bottom: 4px; }
    .booking-sub { font-size: 12.5px; color: var(--muted); margin-bottom: 14px; }
    .selected-pandit-pill {
      display: none; align-items: center; justify-content: space-between;
      background: rgba(37, 211, 102, 0.14); border: 1px solid rgba(37, 211, 102, 0.4);
      color: var(--emerald); padding: 8px 12px; border-radius: 10px; font-size: 12px; font-weight: 700;
      margin-bottom: 12px;
    }
    .mode-switch { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 14px; }
    .mode-btn {
      border: 1px solid rgba(255,255,255,0.14); background: rgba(11,15,25,0.6);
      color: #cbd5e1; padding: 9px 8px; border-radius: 10px; font-size: 12px; font-weight: 700;
      cursor: pointer; text-align: center;
    }
    .mode-btn.active { border-color: var(--gold); background: rgba(245, 185, 66, 0.18); color: var(--gold); }
    .field { margin-bottom: 11px; }
    .field label { display: block; font-size: 12px; color: #cbd5e1; font-weight: 600; margin-bottom: 5px; }
    .field input, .field select {
      width: 100%; background: #0b0f19; border: 1px solid rgba(255,255,255,0.14);
      color: #fff; border-radius: 10px; padding: 11px 12px; font-size: 14px;
    }
    .field input:focus, .field select:focus { outline: none; border-color: var(--gold); }
    .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .submit-btn {
      width: 100%; margin-top: 6px; padding: 14px; border: none; border-radius: 12px;
      background: linear-gradient(135deg, var(--saffron), var(--gold));
      color: #111; font-size: 15px; font-weight: 900; cursor: pointer;
    }
    .submit-btn:disabled { opacity: 0.65; cursor: wait; }
    .form-note { text-align: center; font-size: 11.5px; color: var(--muted); margin-top: 9px; }
    .success-box {
      display: none; background: rgba(37, 211, 102, 0.14);
      border: 1px solid rgba(37, 211, 102, 0.45);
      border-radius: 12px; padding: 14px; margin-top: 12px; font-size: 13.5px;
    }

    .section { padding: 34px 0; }
    .sec-head { margin-bottom: 18px; }
    .sec-head h2 { font-size: 24px; font-weight: 800; margin-bottom: 5px; }
    .sec-head p { font-size: 14px; color: var(--muted); }

    .deepdan-box {
      background: linear-gradient(135deg, rgba(255,122,24,0.16), rgba(245,185,66,0.10) 55%, #131c31);
      border: 1px solid rgba(255,122,24,0.45);
      border-radius: 20px; padding: 24px;
      display: grid; grid-template-columns: 1.1fr 0.9fr; gap: 22px; align-items: center;
    }
    @media (max-width: 820px) { .deepdan-box { grid-template-columns: 1fr; } }
    .amt-pills { display: flex; flex-wrap: wrap; gap: 8px; margin: 12px 0; }
    .amt-pill {
      padding: 8px 14px; border-radius: 999px; border: 1px solid var(--border);
      background: #0b0f19; color: #fff; font-weight: 800; font-size: 13px; cursor: pointer;
    }
    .amt-pill.active { background: var(--gold); color: #111; border-color: var(--gold); }

    .pandit-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
    @media (max-width: 900px) { .pandit-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 580px) { .pandit-grid { grid-template-columns: 1fr; } }
    .pandit-card {
      background: var(--surface); border: 1px solid rgba(255,255,255,0.08);
      border-radius: 16px; padding: 14px; display: flex; flex-direction: column; gap: 10px;
    }
    .pandit-top { display: flex; gap: 12px; align-items: center; }
    .pandit-avatar { width: 58px; height: 58px; border-radius: 50%; object-fit: cover; object-position: top center; border: 2px solid var(--gold); flex-shrink: 0; }
    .pandit-avatar-badge {
      width: 58px; height: 58px; border-radius: 50%; flex-shrink: 0;
      border: 2px solid var(--gold);
      background: linear-gradient(135deg, #2b1d3d, #1e293b);
      color: var(--gold); font-weight: 800; font-size: 18px;
      display: grid; place-items: center; letter-spacing: 0.03em;
    }
    .pandit-badge {
      display: inline-block; font-size: 10.5px; font-weight: 800; color: var(--emerald);
      background: rgba(37,211,102,0.14); padding: 2px 8px; border-radius: 999px; margin-bottom: 3px;
    }
    .pandit-meta { font-size: 12px; color: var(--muted); }
    .pandit-btn {
      width: 100%; background: rgba(245,185,66,0.14); border: 1px solid var(--border);
      color: var(--gold); padding: 8px; border-radius: 9px; font-weight: 800; font-size: 12.5px; cursor: pointer;
    }

    .puja-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
    @media (max-width: 900px) { .puja-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 580px) { .puja-grid { grid-template-columns: 1fr; } }
    .puja-card { background: var(--surface); border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; overflow: hidden; display: flex; flex-direction: column; }
    .puja-img { width: 100%; height: 155px; object-fit: cover; background: #0f172a; }
    .puja-body { padding: 14px; flex: 1; display: flex; flex-direction: column; }
    .puja-place { font-size: 11px; color: var(--gold); font-weight: 700; margin-bottom: 4px; }
    .puja-title { font-size: 14.5px; font-weight: 700; margin-bottom: 10px; flex: 1; }
    .puja-foot { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .puja-price { font-size: 17px; font-weight: 900; color: var(--emerald); }
    .puja-btn {
      background: rgba(245, 185, 66, 0.16); color: var(--gold);
      border: 1px solid var(--border); padding: 7px 12px; border-radius: 9px;
      font-size: 12px; font-weight: 800; cursor: pointer;
    }

    .steps-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
    @media (max-width: 720px) { .steps-grid { grid-template-columns: 1fr; } }
    .step-card { background: var(--surface); border: 1px solid rgba(255,255,255,0.08); border-radius: 14px; padding: 18px; }
    .faq-item { background: var(--surface); border: 1px solid rgba(255,255,255,0.08); border-radius: 12px; padding: 14px 16px; margin-bottom: 10px; }
    .faq-item summary { font-weight: 700; cursor: pointer; font-size: 14px; }
    .faq-item p { margin-top: 8px; font-size: 13px; color: #cbd5e1; }

    .sticky-bar {
      position: fixed; bottom: 0; left: 0; right: 0; z-index: 50;
      background: rgba(11, 15, 25, 0.96); border-top: 1px solid rgba(245, 185, 66, 0.3);
      padding: 10px 16px; display: none; gap: 10px;
    }
    @media (max-width: 880px) { .sticky-bar { display: flex; } }
    .sticky-wa { flex: 1; background: var(--emerald); color: #052e16; font-weight: 800; border-radius: 10px; padding: 11px; text-align: center; font-size: 13px; }
    .sticky-book { flex: 1.2; background: linear-gradient(135deg, var(--saffron), var(--gold)); color: #111; font-weight: 900; border-radius: 10px; padding: 11px; text-align: center; font-size: 13px; }

    /* Floating Kashi Concierge Chatbot */
    .chat-fab {
      position: fixed; right: 18px; bottom: 76px; z-index: 60;
      background: linear-gradient(135deg, var(--emerald), #128c7e);
      color: #fff; border: none; border-radius: 999px;
      padding: 12px 18px; font-weight: 800; font-size: 13.5px; cursor: pointer;
      box-shadow: 0 10px 28px rgba(0, 0, 0, 0.45); display: flex; align-items: center; gap: 8px;
    }
    @media (min-width: 881px) { .chat-fab { bottom: 22px; } }
    .chat-panel {
      position: fixed; right: 18px; bottom: 82px; z-index: 70;
      width: min(370px, calc(100vw - 24px)); max-height: 520px;
      background: #0f172a; border: 1px solid rgba(245,185,66,0.4);
      border-radius: 18px; box-shadow: 0 24px 60px rgba(0,0,0,0.65);
      display: none; flex-direction: column; overflow: hidden;
    }
    .chat-head {
      background: linear-gradient(135deg, #131c31, #1e293b);
      padding: 12px 14px; display: flex; align-items: center; justify-content: space-between;
      border-bottom: 1px solid rgba(255,255,255,0.08);
    }
    .chat-msgs { flex: 1; padding: 12px; overflow-y: auto; display: flex; flex-direction: column; gap: 8px; min-height: 220px; max-height: 290px; }
    .c-msg { max-width: 85%; padding: 9px 12px; border-radius: 12px; font-size: 13px; line-height: 1.45; }
    .c-bot { align-self: flex-start; background: #1e293b; color: #f8fafc; border-bottom-left-radius: 4px; }
    .c-user { align-self: flex-end; background: linear-gradient(135deg, var(--saffron), var(--gold)); color: #111; font-weight: 600; border-bottom-right-radius: 4px; }
    .chat-chips { display: flex; gap: 6px; padding: 0 12px 8px; overflow-x: auto; }
    .chat-chip {
      white-space: nowrap; font-size: 11px; padding: 5px 10px; border-radius: 999px;
      background: rgba(245,185,66,0.14); border: 1px solid var(--border); color: var(--gold); cursor: pointer;
    }
    .chat-input-row { display: flex; gap: 6px; padding: 10px; border-top: 1px solid rgba(255,255,255,0.08); background: #0b0f19; }
    .chat-input-row input { flex: 1; background: #131c31; border: 1px solid rgba(255,255,255,0.14); color: #fff; border-radius: 999px; padding: 8px 12px; font-size: 13px; }
    .chat-input-row button { background: var(--emerald); color: #052e16; border: none; border-radius: 999px; padding: 8px 14px; font-weight: 800; font-size: 13px; cursor: pointer; }
    .required-city::after{content:" *";color:var(--gold)}
    #book-pandit{scroll-margin-top:78px}
    .hero-grid>* , .row-2>*, .field{min-width:0}
    .desk-links{display:flex;gap:10px;flex-wrap:wrap;margin:20px 0 14px}
    .desk-links a{padding:12px 16px;font-size:15px;font-weight:750;border:1px solid var(--gold);border-radius:12px;color:var(--gold)}
    .desk-links .wa{background:#92f4ca;color:#083428;border-color:#92f4ca}
    .desk-links a:hover,.desk-links a:focus-visible{background:#fff;color:#132033}
    .mode-switch{grid-template-columns:repeat(3,minmax(0,1fr))}
    .mode-btn{padding:10px 4px;min-height:44px}
    .booking-card label,.booking-card .form-note{color:#cbd5e1!important}
    .field input,.field select{font-size:16px;min-width:0;max-width:100%}
    html[lang=hi] h1{letter-spacing:normal;line-height:1.35}
    @media(max-width:880px){
      .hero{padding:20px 0}.hero-grid{gap:12px;grid-template-columns:minmax(0,1fr)}
      .desk-links a{flex:1;text-align:center;padding:12px 5px;font-size:14px}
      .desk-links{margin:12px 0}.hero-sub{margin-bottom:12px}
      body .op-kashi-fab{display:none!important}
      body .sticky-chat{display:block}
      .sticky-bar{padding-bottom:calc(10px + env(safe-area-inset-bottom))}
      body{padding-bottom:calc(90px + env(safe-area-inset-bottom))}
    }
    @media(max-width:540px){.row-2{grid-template-columns:minmax(0,1fr);gap:0}.brand{font-size:15px}.top-cta{display:none}.booking-card{padding:16px}.desk-links a{white-space:nowrap}}
    .sticky-chat{display:none;padding:6px;background:#1d2941;color:white;border:1px solid #667084;border-radius:10px;cursor:pointer}
    .sticky-bar{align-items:stretch}
    .sticky-bar a{display:grid;place-items:center;padding:10px 4px}
    .lang-btn{background:#30263a;font-size:15px;min-height:42px;max-width:38vw}
    h1{text-wrap:balance}
    .hero-grid .booking-card .field label{font-size:14px}
    @media(min-width:881px){body .op-kashi-fab{right:auto;left:14px}}
    .lang-btn option{background:#131c31;color:white}
    .kashi-fees{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
    .kashi-fees button{cursor:pointer;border:1px solid var(--border);border-radius:14px;background:#201e2b;color:#fff;display:flex;flex-direction:column;justify-content:space-between;gap:4px;padding:12px;text-align:left;font:600 14px/1.5 system-ui}
    .kashi-fees strong,.amount strong{font-size:20px;color:var(--gold);font-weight:800}
    .kashi-fees button:hover{border-color:var(--gold);background:#332534}
    .more-fees,.ritual-notes a{display:inline-block;padding:8px 0;color:var(--gold);font-weight:700;font-size:14px}
    .ritual-notes details{padding:14px 0;border-top:1px solid #364052}
    .ritual-notes summary{font-size:17px;cursor:pointer;font-weight:700}
    .ritual-notes ol{padding-left:24px}.ritual-notes li::marker{color:var(--gold);font-weight:800}
    .ritual-notes li,.ritual-notes p{font-size:15px;color:#d0d7e4;margin-top:10px;padding-left:4px}
    .ritual-notes a,.ritual-notes small,.cost-note{display:block}
    .ritual-notes small,.cost-note{color:#bccade;font-size:13px;line-height:1.55;margin-top:5px}
    .amount{color:#e1e6ee;margin-top:6px;font-size:14px}
    .amount strong{margin-left:6px}
    #fees{scroll-margin-top:76px}
    .booking-card .form-note{font-size:13px}
    body{overflow-wrap:anywhere}
    :focus-visible{outline:3px solid #fff;outline-offset:3px}
    html:not([lang=en]) h1{line-height:1.4;letter-spacing:normal}
    @media(max-width:880px){.ritual-notes summary{font-size:15px}.ritual-notes details{padding:10px 0}.kashi-fees button{padding:9px;font-size:13px}.kashi-fees strong{font-size:17px}.desk-links a{white-space:normal}.desk-links{margin:2px 0 12px}.brand{gap:4px}.topbar-inner{gap:4px}}
    @media(max-width:375px){.container{padding:0 11px}.brand-badge{display:none}.lang-btn{padding:6px 4px}.kashi-fees button{padding:6px}}
  </style>
</head>
<body>
  @if(!empty($gtmId))
  <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $gtmId }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
  @endif

<header class="topbar">
  <div class="container topbar-inner">
    <a href="https://onlinepuja.live" class="brand">
      <span class="brand-badge">ॐ</span>
      <span>OnlinePuja<span style="color:var(--gold)">.live</span></span>
    </a>
    <div class="top-actions">
      <select id="langBtn" class="lang-btn" aria-label="Language / भाषा" onchange="applyLandingLang(this.value)">
        @foreach(['en'=>'English','hi'=>'हिन्दी','gu'=>'ગુજરાતી','te'=>'తెలుగు','kn'=>'ಕನ್ನಡ','ta'=>'தமிழ்'] as $code=>$language)
          <option lang="{{ $code }}" value="{{ $code }}">{{ $language }}</option>
        @endforeach
      </select>
      <a href="#book-pandit" class="top-cta" data-copy="book" data-en="Book Panditji →" data-hi="पंडितजी बुक करें →">Book Panditji →</a>
    </div>
  </div>
</header>

<section class="hero">
  <div class="container hero-grid">
    <div>
      <div class="kashi-pill" data-copy="desk" data-en="Kashi Seva Desk · Varanasi" data-hi="काशी सेवा डेस्क · वाराणसी">Kashi Seva Desk · Varanasi</div>
      <h1 data-copy="title">Live Puja from Kashi — Join from Your Home</h1>
      <p class="hero-sub" data-copy="intro">A Kashi pandit performs your puja in Varanasi. Join the sankalp with your family by video call.</p>
      <div class="kashi-fees" aria-label="Kashi">
        @foreach([30=>'Rudrabhishek',27=>'Pind Daan',28=>'Tripindi Shradh'] as $ritualId=>$label)
          @php $featured = $pujas->firstWhere('id', $ritualId); @endphp
          @if($featured && $featured->puja_price > 0)
            <button type="button" data-title="{{ $featured->puja_title }}" onclick="selectPuja(this.dataset.title)">
              <span data-copy="p{{ $ritualId }}">{{ $label }}</span><strong>from ₹{{ number_format((float) $featured->puja_price, 0) }}</strong>
            </button>
          @endif
        @endforeach
      </div>
      <a class="more-fees" href="#fees"><span data-copy="more">See all fees</span> ↓</a>
      @php
        $deskPhone = preg_replace('/[^0-9]/', '', (string) \App\Brain\Vault::get('founder_whatsapp', '917007158014')) ?: '917007158014';
        if (strlen($deskPhone) === 10) $deskPhone = '91' . $deskPhone;
      @endphp
      <div class="desk-links">
        <a href="tel:+{{ $deskPhone }}" data-copy="call" data-en="Call the Kashi desk" data-hi="फ़ोन करें">Call the Kashi desk</a>
        <a class="wa" href="https://wa.me/{{ $deskPhone }}?text=Please%20help%20me%20book%20a%20Kashi%20pandit." target="_blank" rel="noopener">WhatsApp ↗</a>
      </div>
      <div class="hero-visual">
        <img src="https://onlinepuja.live/public/storage/brain_media/hero_kashi_ghat_aarti.webp"
             alt="Vedic Pandits performing sacred Ganga Aarti and Sankalp on Dashashwamedh Ghat, Kashi Varanasi"
             width="960" height="560" fetchpriority="high" decoding="async">
        <div class="hero-visual-cap">
          <span data-copy="herocap" data-en="Dashashwamedh Ghat · Live Kashi Sankalp" data-hi="दशाश्वमेध घाट · लाइव काशी संकल्प">Dashashwamedh Ghat · Live Kashi Sankalp</span>
          <span style="color:#cbd5e1;font-weight:600;font-size:11.5px;">Varanasi</span>
        </div>
      </div>
      <div class="ritual-notes">
        <details open class="join-steps"><summary data-copy="steps">How to join from home</summary>
          <ol>
            <li data-copy="first">Choose a puja and date in Indian time. Share your name for the sankalp.</li>
            <li data-copy="second" data-en="See packages from ₹1,501 with samagri, sankalp video and prasad included. The desk confirms the final quote before payment." data-hi="₹1,501 से पैकेज देखें — सामग्री, संकल्प वीडियो और प्रसाद शामिल; भुगतान से पहले काशी टीम अंतिम शुल्क की पुष्टि करेगी।">See packages from ₹1,501 with samagri, sankalp video and prasad included. The desk confirms the final quote before payment.</li>
            <li data-copy="third">Agree on WhatsApp video, Zoom or Google Meet. Join at the confirmed time with your family.</li>
          </ol>
        </details>
        <details><summary data-copy="examples">Watch rituals in Kashi</summary>
          <p data-copy="external">Independent recordings on YouTube. These are examples only. Your ceremony and venue may differ.</p>
          <a href="https://www.youtube.com/watch?v=wTmQzYeC35I" rel="noopener noreferrer" target="_blank">▷ <span data-copy="p30">Rudrabhishek</span> ↗<small>International Chandramauli Charitable Trust</small></a>
          <a href="https://www.youtube.com/watch?v=SB_TSyiQVaQ" rel="noopener noreferrer" target="_blank">▷ <span data-copy="darshan">Kashi Vishwanath darshan</span> ↗<small>Shree Kashi Vishwanath Mandir Trust</small></a>
        </details>
      </div>
    </div>

    <div class="booking-card" id="book-pandit">
      <div class="booking-title" data-copy="plan" data-en="Plan your puja" data-hi="अपनी पूजा की जानकारी दें">Plan your puja</div>
      @if($videoPilot ?? false)
      <div class="booking-sub" data-copy="pilot" data-en="Choose a puja and preferred date. Our Kashi desk will call to discuss timing, materials and the total fee before you confirm." data-hi="पूजा और तारीख चुनें। बुकिंग से पहले हमारी काशी टीम फ़ोन पर समय, सामग्री और कुल शुल्क की जानकारी देगी।">Choose a puja and preferred date. Our Kashi desk will call to discuss timing, materials and the total fee before you confirm.</div>
      @else
      <div class="booking-sub" data-copy="mode" data-en="Choose how you would like to join." data-hi="पूजा में शामिल होने का तरीका चुनें।">Choose how you would like to join.</div>
      @endif

      <div id="selectedPanditPill" class="selected-pandit-pill">
        <span id="selectedPanditLabel">Selected Acharya</span>
        <button type="button" onclick="clearPandit()" style="background:none;border:none;color:#fff;cursor:pointer;font-weight:900;">✕</button>
      </div>

      @unless($videoPilot ?? false)
      <div class="mode-switch">
        <button type="button" aria-pressed="true" class="mode-btn active" onclick="setMode(this, 'Online Live Video Sankalp')" data-copy="video" data-en="Live video" data-hi="वीडियो कॉल">Live video</button>
        <button type="button" aria-pressed="false" class="mode-btn" onclick="setMode(this, 'In Kashi')" data-copy="kashi" data-en="In Kashi" data-hi="काशी में">In Kashi</button>
        <button type="button" aria-pressed="false" class="mode-btn" onclick="setMode(this, 'Home Visit')" data-copy="home" data-en="Home visit" data-hi="घर पर">Home visit</button>
      </div>

      @endunless
      <form id="bookingForm">
        <input type="hidden" name="loc_physical_ms" value="{{ $physicalLocation ?? '' }}">
        <input type="hidden" id="modeInput" name="mode" value="Online Live Video Sankalp">
        <input type="hidden" id="panditIdInput" name="assigned_pandit_id" value="">
        <input type="hidden" id="panditNameInput" name="assigned_pandit_name" value="">
        @foreach($tracking as $key => $trackingValue)
          <input type="hidden" name="{{ $key }}" value="{{ $trackingValue }}">
        @endforeach
        <div class="field">
          <label for="pujaSelect" data-copy="puja" data-en="Select Puja / Anushthan" data-hi="पूजा / अनुष्ठान चुनें">Select Puja / Anushthan</label>
          <select id="pujaSelect" name="puja_name" required>
            <option value="" disabled selected data-copy="choose" data-en="Choose a puja" data-hi="पूजा चुनें">Choose a puja</option>
            @foreach($pujas as $p)
              @continue($paidBooking && preg_match('/deepdaa?n/i', $p->puja_title))
              <option value="{{ $p->puja_title }}" data-ritual="p{{ $p->id }}" data-fee="{{ $p->puja_price > 0 ? '₹'.number_format($p->puja_price) : '' }}">{{ explode(' - ', $p->puja_title)[0] }} @if($p->puja_price > 0) (₹{{ number_format($p->puja_price) }}) @endif</option>
            @endforeach
            @unless($videoPilot ?? false)
            <option value="Griha Pravesh &amp; Vastu Shanti Puja" data-copy="house" data-en="Griha Pravesh &amp; Vastu Shanti" data-hi="गृह प्रवेश और वास्तु शांति">Griha Pravesh &amp; Vastu Shanti</option>
            <option value="Satyanarayan Katha &amp; Havan" data-copy="satya" data-en="Satyanarayan Katha &amp; Havan" data-hi="सत्यनारायण कथा और हवन">Satyanarayan Katha &amp; Havan</option>
            @endunless
            <option value="Help me choose" data-copy="help" data-en="Help me choose" data-hi="पूजा चुनने में मदद चाहिए">Help me choose</option>
          </select>
          <p class="amount" id="quote" aria-live="polite" hidden><span data-copy="fee">Listed fee</span> <strong></strong></p>
          <small class="cost-note" data-copy="materials">Samagri varies by ritual. Confirm any extra charges for materials or prasad delivery before paying.</small>
        </div>
        <div class="row-2">
          <div class="field">
            <label for="nameInput" data-copy="name" data-en="Full Name *" data-hi="पूरा नाम *">Full Name *</label>
            <input id="nameInput" name="name" type="text" required>
          </div>
          <div class="field">
            <label for="phoneInput" data-copy="phone" data-en="WhatsApp / Mobile *" data-hi="व्हाट्सएप / मोबाइल *">WhatsApp / Mobile *</label>
          <input id="phoneInput" name="phone" type="tel" autocomplete="tel" maxlength="25" required>
          </div>
        </div>
        <div class="row-2">
          <div class="field">
            <label for="gotraInput" data-copy="gotra" data-en="Gotra (Optional)" data-hi="गोत्र (वैकल्पिक)">Gotra (Optional)</label>
            <input id="gotraInput" name="gotra" type="text">
          </div>
          <div class="field">
            <label for="cityInput" data-copy="city" data-en="City / Country" data-hi="शहर / देश">City / Country</label>
            <input id="cityInput" name="city" type="text">
          </div>
        </div>
        <div class="field">
          <label for="dateInput" data-copy="date" data-en="Preferred Puja Date" data-hi="पूजा की संभावित तिथि">Preferred Puja Date</label>
          <input id="dateInput" name="preferred_date" type="date" min="{{ now('Asia/Kolkata')->toDateString() }}">
          @if($videoPilot ?? false)
            <small data-copy="ist" data-en="Choose the date in Varanasi (IST), or leave it blank for help." data-hi="वाराणसी के समय के अनुसार तारीख चुनें। सलाह के लिए इसे खाली छोड़ दें।">Choose the date in Varanasi (IST), or leave it blank for help.</small>
          @endif
        </div>
        <div class="field">
          <label for="callbackLanguage" data-copy="support">Preferred callback language</label>
          <select id="callbackLanguage" name="callback_language">
            <option value="" data-copy="any">No preference</option>
            @foreach(['en'=>'English','hi'=>'हिन्दी','gu'=>'ગુજરાતી','te'=>'తెలుగు','kn'=>'ಕನ್ನಡ','ta'=>'தமிழ்'] as $code=>$language)
          <option lang="{{ $code }}" value="{{ $code }}">{{ $language }}</option>
        @endforeach
          </select>
          <small class="cost-note" data-copy="availability">Subject to team availability. We’ll confirm before booking.</small>
        </div>
        <label style="display:flex;align-items:flex-start;gap:7px;margin:10px 0 12px;font-size:12px;line-height:1.45;color:#cbd5e1;cursor:pointer;">
          <input type="checkbox" name="marketing_opt_in" value="1" style="width:auto;min-height:auto;margin:2px 0 0;accent-color:#10b981;">
          <span data-copy="opt" data-en="Optional: Send me daily Panchang and occasional puja offers on WhatsApp. Reply STOP to unsubscribe." data-hi="&#2357;&#2376;&#2325;&#2354;&#2367;&#2325;&#58;&#32;&#87;&#104;&#97;&#116;&#115;&#65;&#112;&#112;&#32;&#2346;&#2352;&#32;&#2342;&#2376;&#2344;&#2367;&#2325;&#32;&#2346;&#2306;&#2330;&#2366;&#2306;&#2327;&#32;&#2324;&#2352;&#32;&#2346;&#2370;&#2332;&#2366;&#32;&#2325;&#2375;&#32;&#2321;&#2347;&#2364;&#2352;&#32;&#2346;&#2366;&#2319;&#2306;&#2404;&#32;&#2348;&#2306;&#2342;&#32;&#2325;&#2352;&#2344;&#2375;&#32;&#2325;&#2375;&#32;&#2354;&#2367;&#2319;&#32;&#83;&#84;&#79;&#80;&#32;&#2354;&#2367;&#2326;&#2375;&#2306;&#2404;">Optional: Send me daily Panchang and occasional puja offers on WhatsApp. Reply STOP to unsubscribe.</span>
        </label>
        <button type="submit" id="submitBtn" class="submit-btn" data-copy="send" data-en="Check availability &amp; fees →" data-hi="उपलब्धता और शुल्क पूछें →">Check availability &amp; fees →</button>
        <div class="form-note" data-copy="note" data-en="Our team will contact you before confirming. No payment here." data-hi="बुकिंग की पुष्टि से पहले हम संपर्क करेंगे। यहाँ भुगतान नहीं करना है।">Our team will contact you before confirming. No payment here.</div>
        <div id="successBox" role="status" class="success-box"></div>
      </form>
    </div>
  </div>
</section>
@unless($paidBooking)
<section class="section" id="deepdan-11">
  <div class="container">
    <div class="deepdan-box">
      <div>
        <div class="kashi-pill" style="margin-bottom:10px;" data-copy="deep" data-en="🪔 Kashi Ganga Aarti &amp; Vishwanath Sankalp" data-hi="🪔 काशी गंगा आरती व विश्वनाथ संकल्प">🪔 Kashi Ganga Aarti &amp; Vishwanath Sankalp</div>
        <h2 style="font-size:26px;font-weight:900;margin-bottom:8px;" data-copy="light" data-en="Light a Sacred Diya in Kashi Starting at ₹11" data-hi="मात्र ₹11 में काशी गंगा घाट पर पावन दीपदान करें">Light a Sacred Diya in Kashi Starting at ₹11</h2>
        <p style="font-size:14px;color:#cbd5e1;" data-copy="offer" data-en="Offer a blessed Deepdan in your family name &amp; Gotra at Dashashwamedh Ghat Maha Ganga Aarti or Kashi Vishwanath Mangala Aarti, just like in the OnlinePuja App." data-hi="ऑनलाइनपूजा ऐप की तरह दशाश्वमेध घाट महागंगा आरती एवं काशी विश्वनाथ मंगला आरती में अपने नाम व गोत्र से पावन दीपदान समर्पित करें।">
          Offer a blessed Deepdan in your family name &amp; Gotra at Dashashwamedh Ghat Maha Ganga Aarti or Kashi Vishwanath Mangala Aarti, just like in the OnlinePuja App.
        </p>
        <div class="amt-pills">
          <button type="button" class="amt-pill active" onclick="setDeepdanAmt(this, 11)">🪔 ₹11 Diya</button>
          <button type="button" class="amt-pill" onclick="setDeepdanAmt(this, 21)">🌸 ₹21 Aarti</button>
          <button type="button" class="amt-pill" onclick="setDeepdanAmt(this, 51)">🔱 ₹51 Bilva</button>
          <button type="button" class="amt-pill" onclick="setDeepdanAmt(this, 101)">🛕 ₹101 Maha Seva</button>
        </div>
      </div>

      <form id="deepdanForm" class="booking-card" style="padding:18px;">
        <input type="hidden" name="offer_type" value="deepdan">
        <input type="hidden" id="deepdanAmtInput" name="deal_value" value="11">
        <input type="hidden" name="puja_name" value="Kashi Ganga Aarti Pawan Deepdan Sankalp">
        @foreach($tracking as $key => $trackingValue)
          <input type="hidden" name="{{ $key }}" value="{{ $trackingValue }}">
        @endforeach
        <div class="field">
          <label data-copy="yaj" data-en="Yajman Name *" data-hi="यजमान का नाम *">Yajman Name *</label>
          <input name="name" type="text" required>
        </div>
        <div class="row-2">
          <div class="field">
            <label data-copy="g" data-en="Gotra" data-hi="गोत्र">Gotra</label>
            <input name="gotra" type="text">
          </div>
          <div class="field">
            <label data-copy="wa" data-en="WhatsApp Number *" data-hi="व्हाट्सएप नंबर *">WhatsApp Number *</label>
            <input name="phone" type="tel" required>
          </div>
        </div>
        <label style="display:flex;align-items:flex-start;gap:7px;margin:10px 0 12px;font-size:12px;line-height:1.45;color:#cbd5e1;cursor:pointer;">
          <input type="checkbox" name="marketing_opt_in" value="1" style="width:auto;min-height:auto;margin:2px 0 0;accent-color:#10b981;">
          <span data-copy="opt" data-en="Optional: Send me daily Panchang and occasional puja offers on WhatsApp. Reply STOP to unsubscribe." data-hi="&#2357;&#2376;&#2325;&#2354;&#2367;&#2325;&#58;&#32;&#87;&#104;&#97;&#116;&#115;&#65;&#112;&#112;&#32;&#2346;&#2352;&#32;&#2342;&#2376;&#2344;&#2367;&#2325;&#32;&#2346;&#2306;&#2330;&#2366;&#2306;&#2327;&#32;&#2324;&#2352;&#32;&#2346;&#2370;&#2332;&#2366;&#32;&#2325;&#2375;&#32;&#2321;&#2347;&#2364;&#2352;&#32;&#2346;&#2366;&#2319;&#2306;&#2404;&#32;&#2348;&#2306;&#2342;&#32;&#2325;&#2352;&#2344;&#2375;&#32;&#2325;&#2375;&#32;&#2354;&#2367;&#2319;&#32;&#83;&#84;&#79;&#80;&#32;&#2354;&#2367;&#2326;&#2375;&#2306;&#2404;">Optional: Send me daily Panchang and occasional puja offers on WhatsApp. Reply STOP to unsubscribe.</span>
        </label>
        <button type="submit" id="deepdanBtn" class="submit-btn" data-copy="deepbtn" data-en="Offer ₹11 Deepdan Sankalp →" data-hi="₹11 दीपदान संकल्प अर्पित करें →">Offer ₹11 Deepdan Sankalp →</button>
        <div id="deepdanSuccess" class="success-box"></div>
      </form>
    </div>
  </div>
</section>
@endunless
<section class="section" id="verified-pandits">
  <div class="container">
    <div class="sec-head">
      <h2 data-copy="team" data-en="Meet the Kashi team" data-hi="काशी की टीम से मिलें">Meet the Kashi team</h2>
    </div>
    <div class="pandit-grid">
      @foreach($pandits as $a)
        <div class="pandit-card">
          <div class="pandit-top">
            @if(!empty($a->image_url))
              <img class="pandit-avatar" src="{{ $a->image_url }}" alt="{{ $a->name }}" width="58" height="58" loading="lazy" decoding="async">
            @else
              <div class="pandit-avatar-badge" aria-hidden="true">{{ $a->initials ?? 'ॐ' }}</div>
            @endif
            <div>
              @if((int)$a->isVerified === 1)<span class="pandit-badge" data-copy="verified" data-en="Verified" data-hi="सत्यापित">Verified</span>@endif
              <div style="font-weight:800;font-size:15px;">{{ $a->name }}</div>
              <div class="pandit-meta">@if($a->exp_years > 0) {{ $a->exp_years }} yrs @endif {{ $a->skill_label }}</div>
            </div>
          </div>
          @if($a->languages_label)<div class="pandit-meta">{{ $a->languages_label }}</div>@endif
          <button type="button" class="pandit-btn" data-id="{{ (int)$a->id }}" data-name="{{ $a->name }}" onclick="selectPandit(this.dataset.id, this.dataset.name)" data-copy="pick" data-en="Select This Panditji →" data-hi="इन आचार्य को चुनें →">Select This Panditji →</button>
        </div>
      @endforeach
    </div>
  </div>
</section>

<section class="section" id="fees">
  <div class="container">
    <div class="sec-head">
      <h2 data-copy="prices" data-en="Popular Sacred Pujas &amp; Transparent Dakshina" data-hi="प्रमुख वैदिक पूजाएं एवं पारदर्शी दक्षिणा">Popular Sacred Pujas &amp; Transparent Dakshina</h2>
      <p data-copy="pickhelp" data-en="Select any ritual below to pre-fill your Sankalp booking instantly." data-hi="तुरंत संकल्प बुकिंग के लिए नीचे किसी भी पूजा को चुनें।">Select any ritual below to pre-fill your Sankalp booking instantly.</p>
    </div>
    <div class="puja-grid">
      @foreach($pujas->take(6) as $p)
        @continue($paidBooking && preg_match('/deepdaa?n/i', $p->puja_title))
        <div class="puja-card">
          <img class="puja-img" src="{{ $p->image_url }}" alt="{{ $p->puja_title }}" width="360" height="240" loading="lazy" decoding="async">
          <div class="puja-body">
            <div class="puja-place">{{ $p->puja_place ?: 'Kashi Dham, Varanasi' }}</div>
            <div class="puja-title" data-ritual="p{{ $p->id }}">{{ explode(' - ', $p->puja_title)[0] }}</div>
            <div style="font-size:11.5px;color:#78716c;margin-top:2px;">Sankalp in your name/gotra · Video on WhatsApp · Prasad at home</div>
            <div class="puja-foot">
              <div class="puja-price">
                @if($p->puja_price > 0) from ₹{{ number_format((float)$p->puja_price, 0) }} @else Custom Sankalp @endif
              </div>
              <button type="button" class="puja-btn" data-title="{{ $p->puja_title }}" onclick="selectPuja(this.dataset.title)" data-copy="pickpuja" data-en="Select puja →" data-hi="पूजा चुनें →">Select puja →</button>
            </div>
          </div>
        </div>
      @endforeach
    </div>
  </div>
</section>



<section class="section">
  <div class="container">
    <div class="sec-head"><h2 data-copy="faq" data-en="Frequently Asked Questions" data-hi="सामान्य प्रश्न (FAQ)">Frequently Asked Questions</h2></div>
    <details class="faq-item" open>
      <summary data-copy="q1" data-en="What does the price include?" data-hi="शुल्क में क्या शामिल है?">What does the price include?</summary>
      <p data-copy="sam">Rudrabhishek · Ask about milk and bilva leaves. Pitru Dosh Nivaran · Confirm ghee, herbs and black sesame.</p>
      <p data-copy="a1" data-en="Ask the desk to confirm the pandit fee, materials, prasad delivery, travel charges and cancellation terms for your selected service before paying." data-hi="भुगतान से पहले पंडित जी की दक्षिणा, सामग्री, प्रसाद, यात्रा खर्च और रद्द करने की शर्तें पूछें।">Ask the desk to confirm the pandit fee, materials, prasad delivery, travel charges and cancellation terms for your selected service before paying.</p>
    </details>
    <details class="faq-item">
      <summary data-copy="q2" data-en="Can NRIs or devotees outside Varanasi join Online Puja?" data-hi="क्या बाहर रहने वाले भक्त या NRI ऑनलाइन पूजा में जुड़ सकते हैं?">Can NRIs or devotees outside Varanasi join Online Puja?</summary>
      <p data-copy="a2" data-en="Yes, you can join live via WhatsApp Video / Zoom / Google Meet from any country, and we perform Sankalp in your name &amp; Gotra." data-hi="हाँ, आप किसी भी देश से व्हाट्सएप वीडियो / ज़ूम / मीट द्वारा लाइव जुड़कर अपने नाम व गोत्र से संकल्प कर सकते हैं।">Yes, you can join live via WhatsApp Video / Zoom / Google Meet from any country, and we perform Sankalp in your name &amp; Gotra.</p>
    </details>
    @unless($paidBooking)
    <details class="faq-item">
      <summary data-copy="q3" data-en="How does the ₹11 Kashi Deepdan work?" data-hi="₹11 काशी दीपदान कैसे होता है?">How does the ₹11 Kashi Deepdan work?</summary>
      <p data-copy="a3" data-en="Submit your Name &amp; Gotra above or use the OnlinePuja Customer App during Live Aarti. Our Ghat purohit lights a diya in your family Gotra and sends confirmation on WhatsApp." data-hi="ऊपर अपना नाम व गोत्र भरें या लाइव आरती के समय OnlinePuja ऐप से दीप प्रज्वलित करें। हमारे घाट पुरोहित आपके गोत्र से दीपदान करते हैं।">Submit your Name &amp; Gotra above or use the OnlinePuja Customer App during Live Aarti. Our Ghat purohit lights a diya in your family Gotra and sends confirmation on WhatsApp.</p>
    </details>
    @endunless
  </div>
</section>

<div class="sticky-bar">
  <button type="button" class="sticky-chat" onclick="opToggleKashiChat()" aria-label="Chat in English or Hindi">Chat<br><small>EN / हिन्दी</small></button>
  <a href="tel:+{{ $deskPhone }}" class="sticky-wa" data-copy="now" data-en="Call now" data-hi="फ़ोन करें">Call now</a>
  <a href="#book-pandit" class="sticky-book" data-copy="cta" data-en="Book Panditji Now →" data-hi="पंडितजी बुक करें →">Book Panditji Now →</a>
</div>


@include('partials.voice_assistant_widget')
@include('landing.kashi-copy')

<script>
  const kashiCopy = JSON.parse(document.getElementById('kashiCopy').textContent);
  const supportedLanguages = ['en','hi','gu','te','kn','ta'];
  const languageMenu = document.getElementById('langBtn');
  let currentLang = 'en';
  let deepdanAmt = 11;
  const phrase = key => kashiCopy[key]?.[currentLang] || kashiCopy[key]?.en;
  window.getCurrentLanguage = () => currentLang;

  function applyLandingLang(lang) {
    currentLang = supportedLanguages.includes(lang) ? lang : 'en';
    languageMenu.value = currentLang;
    document.documentElement.lang = currentLang;
    if (!window.kashiInitialTitle) window.kashiInitialTitle = document.title;
    document.title = currentLang === 'en' ? window.kashiInitialTitle : phrase('title') + ' | OnlinePuja.live';
    document.querySelectorAll('[data-copy]').forEach(el => {
      const text = kashiCopy[el.dataset.copy]?.[currentLang] || el.dataset[currentLang] || phrase(el.dataset.copy) || el.dataset.en;
      if (text && !(el.disabled && el.type === 'submit')) el.textContent = text;
    });
    document.querySelectorAll('[data-ritual]').forEach(el => {
      const title = phrase(el.dataset.ritual);
      if (title) el.textContent = title + (el.dataset.fee ? ' (' + el.dataset.fee + ')' : '');
    });
    const chosen = document.getElementById('panditNameInput').value;
    if (chosen) document.getElementById('selectedPanditLabel').textContent = '✓ ' + phrase('selected') + ' · ' + chosen;
    updateDeepdanBtnText();
    try {localStorage.setItem('op_booking_language',currentLang)} catch (_) {}
    window.dispatchEvent(new CustomEvent('op:languageChange', {detail:{lang:currentLang === 'hi' ? 'hi' : 'en'}}));
  }

  const langParam = new URLSearchParams(location.search).get('lang');
  let storedLang;
  try {storedLang = localStorage.getItem('op_booking_language') || localStorage.getItem('onlinepuja_language')} catch (_) {}
  applyLandingLang([langParam,storedLang,navigator.language.toLowerCase().split('-')[0]].find(code=>supportedLanguages.includes(code)));
  if (matchMedia('(max-width:880px)').matches) document.querySelector('.join-steps').open = false;
  function refreshFee(){
    const selected = document.getElementById('pujaSelect').selectedOptions[0];
    const fee = selected?.dataset.fee || '';
    const quote = document.getElementById('quote');
    quote.hidden = !fee;
    quote.querySelector('strong').textContent = fee;
  }
  document.getElementById('pujaSelect').addEventListener('change',refreshFee);
  window.addEventListener('pageshow',refreshFee);

  function setMode(btn, val) {
    document.querySelectorAll('.mode-btn').forEach(b => {
      b.classList.remove('active');
      b.setAttribute('aria-pressed', String(b === btn));
    });
    document.getElementById('cityInput').required = val === 'Home Visit';
    document.querySelector('label[for="cityInput"]').classList.toggle('required-city', val === 'Home Visit');
    btn?.classList.add('active');
    document.getElementById('modeInput').value = val;
  }

  function selectPandit(id, name) {
    document.getElementById('panditIdInput').value = id;
    document.getElementById('panditNameInput').value = name;
    document.getElementById('selectedPanditLabel').textContent = '✓ ' + phrase('selected') + ' · ' + name;
    document.getElementById('selectedPanditPill').style.display = 'flex';
    document.getElementById('book-pandit').scrollIntoView({ behavior: 'smooth' });
  }

  function clearPandit() {
    document.getElementById('panditIdInput').value = '';
    document.getElementById('panditNameInput').value = '';
    document.getElementById('selectedPanditPill').style.display = 'none';
  }

  function selectPuja(title) {
    const sel = document.getElementById('pujaSelect');
    for (let i = 0; i < sel.options.length; i++) {
      if (sel.options[i].value === title) { sel.selectedIndex = i; break; }
    }
    document.getElementById('book-pandit').scrollIntoView({ behavior: 'smooth' });
    refreshFee();
    document.getElementById('nameInput').focus({preventScroll:true});
  }

  function setDeepdanAmt(btn, amt) {
    deepdanAmt = amt;
    document.querySelectorAll('.amt-pill').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('deepdanAmtInput').value = amt;
    updateDeepdanBtnText();
  }

  function updateDeepdanBtnText() {
    const btn = document.getElementById('deepdanBtn');
    if (!btn) return;
    if (!btn.disabled) btn.textContent = deepdanLabel();
  }
  function deepdanLabel(){
    return currentLang === 'hi' ? ('₹' + deepdanAmt + ' दीपदान संकल्प अर्पित करें →')
      : currentLang === 'en' ? ('Offer ₹' + deepdanAmt + ' Deepdan Sankalp →') : ('₹' + deepdanAmt + ' ' + phrase('deepbtn') + ' →');
  }

  function createLeadRequestId() {
    return (window.crypto && typeof window.crypto.randomUUID === 'function')
      ? window.crypto.randomUUID()
      : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
          const r = Math.random() * 16 | 0;
          return (c === 'x' ? r : (r & 3 | 8)).toString(16);
        });
  }

  async function submitLeadForm(formEl, btnEl, boxEl, defaultLabel) {
    if (btnEl.disabled) return;
    btnEl.disabled = true;
    btnEl.textContent = phrase('sending');
    boxEl.style.display = 'none';
    const payload = Object.fromEntries(new FormData(formEl).entries());
    formEl.dataset.requestId = formEl.dataset.requestId || createLeadRequestId();
    payload.request_id = formEl.dataset.requestId;
    try {
      const res = await fetch('/panditji-booking', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify(payload)
      });
      if (res.status === 419) {
        boxEl.textContent = phrase('expired');
        boxEl.style.display = 'block';
        return;
      }
      const data = await res.json();
      if (res.ok && data.success) {
        const booking = formEl.id === 'bookingForm';
        if (!data.idempotent_replay && data.lead_id) {
          const event = booking ? 'pandit_booking_lead' : 'deepdan_request';
          const details = {event_source: booking ? 'panditji_booking' : 'deepdan', transaction_id: data.event_id || payload.request_id};
          try {
            if (window.OP_GTM_ENABLED) {
              window.dataLayer = window.dataLayer || [];
              window.dataLayer.push({event, ...details});
            } else if (typeof gtag === 'function') gtag('event', event, details);
            @if($opMetaEnabled)
            if (typeof window.fbq === 'function' && details.transaction_id) {
              if (booking) window.fbq('trackSingle', @json($opMetaPixel), 'Lead', {form_id: 'booking_request'}, {eventID: details.transaction_id});
              else window.fbq('trackSingleCustom', @json($opMetaPixel), 'DeepdanRequest', {}, {eventID: details.transaction_id});
            }
            @endif
          } catch (_) {}
        }
        boxEl.textContent = phrase('success') + ' #OP-' + data.lead_id;
        boxEl.style.display = 'block';
        formEl.reset();
        if (booking) {
          clearPandit();
          refreshFee();
          setMode(document.querySelector('.mode-btn'), 'Online Live Video Sankalp');
        } else {
          setDeepdanAmt(document.querySelector('.amt-pill'), 11);
        }
        formEl.dataset.requestId = createLeadRequestId();
      } else if (data.duplicate) {
        boxEl.textContent = phrase('busy');
        boxEl.style.display = 'block';
      } else {
        boxEl.textContent = currentLang === 'en' && res.status === 422 && data.message ? data.message : phrase('failed');
        boxEl.style.display = 'block';
      }
    } catch (err) {
      boxEl.textContent = phrase('failed');
      boxEl.style.display = 'block';
    } finally {
      btnEl.disabled = false;
      btnEl.textContent = defaultLabel();
      if (boxEl.style.display === 'block' && boxEl.getBoundingClientRect().bottom > window.innerHeight - 90) {
        boxEl.scrollIntoView({block: 'center'});
      }
    }
  }

  document.getElementById('bookingForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = document.getElementById('submitBtn');
    submitLeadForm(this, btn, document.getElementById('successBox'), () => phrase('send') || btn.dataset[currentLang]);
  });

  document.getElementById('deepdanForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = document.getElementById('deepdanBtn');
    submitLeadForm(this, btn, document.getElementById('deepdanSuccess'), deepdanLabel);
  });
</script>
</body>
</html>
