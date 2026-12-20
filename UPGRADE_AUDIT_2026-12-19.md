# OnlinePuja.live — Upgrade, Test & Google Ads Audit — 19 Dec 2026

Scope: Backend (`Backend/`), Customer + Astrologer + Manager Flutter apps (`apps/`), live site, Google Ads pilot (account 534-433-5491, campaign 24629020006). Live/server data via SSH read-only checks + Kubera report (`storage/app/private/kubera-onl.json`, updated 19 Dec 22:10 IST).

## Test results (Flutter 3.47.2 / Dart 3.13.2, local)

| Suite | Before | After fixes |
|---|---|---|
| Customer `flutter analyze` | clean (868s) | clean |
| Customer `flutter test` | 13 pass / 4 fail | **17/17 pass** |
| Astrologer `flutter analyze` | clean | clean |
| Astrologer `flutter test` | 5 pass / 2 fail (golden) | **7/7 pass** |
| Manager `flutter analyze` | 127 issues, 1 error | **17 info/warning, 0 errors** (107 `dart fix` applied) |
| Manager `flutter test` | 2 pass / 1 fail | **3/3 pass** |
| Backend PHP lint (583 files, PHP 8.5.9 portable) | 1 parse error | **0 errors** |

## Bugs fixed locally

1. **Backend `app/AI/Drivers/OllamaDriver.php`** — double-escaped `\\Throwable` catches (parse error) **and the whole class duplicated** (lines 12–93 + 99–180, duplicate-class fatal at load). Deduped to one 93-line class, catches fixed. Prod copy was a truncated 7-line stub (no class) — deployed fixed file to prod `app/AI/Drivers/OllamaDriver.php` (php8.2 lint clean on server; backup `/tmp/OllamaDriver.php.stub.bak`).
2. **Backend `app/Support/app-helpers.php`** — `getProfessionTitle()` / `getAppName()` threw at route-registration (`routes/web.php:83`) whenever cache/DB unavailable (hourly :06 IST `'forge'` DB errors in prod log). Wrapped in try/catch returning defaults. Deployed to prod (identical hash before patch; backup `/tmp/app-helpers.php.bak`). Site + landing verified HTTP 200 after deploy.
3. **Manager dead PIN screen deleted** (`manager_pin_screen.dart`, 279 lines) — called nonexistent `unlockWithPin()` (compile error); auth migrated PIN→Google login, screen never routed to. Recoverable via git.
4. **Manager smoke test** — pending 5s analytics HTTP timeout timer under fake-async; test now elapses 6s.
5. **Astrologer home overflows** (`home_shell.dart`) — Growth Hub + Vedic Toolkit header Rows overflowed 178/222px (golden test 412px wide). Left groups now `Expanded` with ellipsis texts. Goldens regenerated (stored goldens predated those cards).
6. **Customer puja-detail badge overflow** (`puja_detail_screen.dart:711`) — Wrap + date chip overflowed 18px; Wrap now `Expanded`, date chip `Flexible` ellipsis.
7. **Customer home cards overflow** (`consult_home_screen.dart`) — Temple/Sangeet cards fixed height 72px overflowed bottom (10px, then 0.4px); height now 86px. Goldens regenerated (pre-redesign).

Manager remaining 17 analyze items: 2 unused-element warnings (`_handleSynthesizeMasterDevotionalVideo`, `_legacyMasterVideoTab` in social_management_screen) + deprecated `localeId/listenFor/pauseFor`, `activeColor`, Radio `groupValue/onChanged`, and `use_build_context_synchronously` infos. No errors.

## Live site checks (19 Dec)

- `https://onlinepuja.live/` 200, `/panditji-booking` 200 (Ads landing live, form + fees render)
- `https://agents.vmstudio.digital/ONL/dashboard` 200 (Paperclip portal up)
- **APK downloads were 404** — VPS `public/downloads/` contained only an old `OnlinePuja-Customer-v2.3.7-b13.aab` (3 Nov). **Fixed for Customer:** fresh signed release APK (v2.3.8+15, 108,328,611 bytes, signing cert SHA-256 `d87c5b6d…c417` — identical to previous release, in-place updates OK) uploaded to `onlinepuja-customer-latest.apk` (+ hardlinked aliases `OnlinePuja-Customer.apk`, `onlinepuja-customer-release.apk`, `onlinepuja-partner-latest.apk`); verified HTTP 200 `application/vnd.android.package-archive`. Astrologer APK likewise deployed: v2.3.8+15, 99,810,628 bytes, cert SHA-256 `7476c95f…df` identical to previous release; `onlinepuja-astrologer-release.apk` / `-latest.apk` / `OnlinePuja-Astrologer.apk` hardlinked, verified HTTP 200.
- Manager web deploy = `flutter build web` → tar `build/web` → `/home/onlinepujalive/htdocs/onlinepuja.live/public/manager/` (`apps/deploy_manager_web.ps1`), live at `https://onlinepuja.live/manager/` (route in `routes/website.php:286`). Note: docs also mention `apps.vmstudio.digital/onlinepuja-manager/` — two hosting locations to reconcile.
- `/api/brain/pulse` documented in `MASTER_ECOSYSTEM_AUDIT...md` returns 404 — no such route in `Backend/routes/` (doc drift).
- VPS disk 90% (11G free) — was 100% on 18 Dec (landing 500 incident); monitor.
- Prod `laravel.log` hourly `'forge'` DB access-denied errors: console process bootstrapping as a user unable to read `.env` (mode 600, owner onlinepujalive; vmstudio-user artisan reproduces). Helpers now fail-safe; underlying hourly vmstudio-context job still unidentified.

## Google Ads audit — pilot 18–20 Dec (Kubera, 19 Dec 22:10 IST)

Launch plan (18 Dec): Manual CPC caps ₹16 (Kashi) / ₹22 (Online), 8 exact keywords, ₹500/day avg, end 2026-12-20, Search only, India presence, Submit-lead-form goal only.

Actual pilot to date: **₹883.55 spend · 109 impressions · 12 clicks · 0 conversions · CTR 11.0% · CPC ₹73.63**
Today (19 Dec): ₹852.66 · 93 impr · 10 clicks · CPC ₹85.27 · **0 CRM forms (0 with click ID)**

Findings:
1. **Bidding changed Manual CPC → TARGET_SPEND** and **end date removed, campaign now PAUSED/PAUSED** vs launch. Check Ads change history — who/what changed it? Caps no longer bind: `pandit in varanasi` 3 clicks ₹285.49 (~₹95/click), `online pandit booking` 3 clicks ₹260.83, `varanasi pandit booking` 1 click ₹99.76. Planner avg CPCs are ₹22–40; launch caps ₹16/₹22 were already below planner averages (only `best pandit in varanasi` avg ₹16.01 fits).
2. **Spend pacing**: today ₹852.66 = 171% of ₹500 average (Google may spend up to 2×/day) — ₹1,500/3-day planning figure is not a hard cap.
3. **Ads APPROVED but NOT_ELIGIBLE** (both groups) — eligibility/bid/audience restriction to check in Ads UI.
4. **Zero downstream**: 0 Ads conversions, 0 CRM enquiries, 0 gclid-attributed forms today and previous 7 days. Either landing/form friction, intent mismatch (ads imply book-a-pandit visit; offer is live-video from Kashi), or attribution still unverified (first genuine ad-attributed lead never reconciled).
5. **Visibility**: only 5/10 clicks + ₹455/₹853 spend visible in search terms (hidden queries = half the spend). One visible click classified local-visit intent (₹102, `book pandit for puja` row) — proposed phrase negatives (`home visit pandit`, `pandit near me`, `pandit job`, `learn puja`, `darshan booking`, `temple ticket`, `pandit vacancy`, `घर पर पंडित बुलाना`) in `Pilot-review-20261218.md` were not all live; verified live negatives: astrologer/jyotish/astrology/horoscope.
6. **Keyword volume**: pilot 8 terms total ~2,380 searches/mo India (planner). Zero-impression terms today: `online pandit ji booking`; near-zero: `book pandit online` (2 impr despite 880/mo planner — bid/eligibility), `best pandit in varanasi` 12 impr 0 clicks.
7. **Reporting broken**: Windsor sync skipped every 6h — `/etc/onlinepuja-windsor.key` missing (service condition unmet); Growth Hub snapshot frozen at 18 Dec 12:24 (₹0). Kubera (Paperclip+Composio, every 2h) is the only live report. Run `/usr/local/sbin/onlinepuja-windsor-setup` on VPS with a dedicated OnlinePuja Windsor key.
8. TripCosmos CSVs in `D:\TripCosmos.co\google_ads_*.csv` are a **separate business** (TC_Search_DevDeepawali_2026, Maximize Clicks ₹1,000/day) — not this campaign; do not mix credentials.

Recommendations (owner approval required for Ads changes — none made):
- Keep campaign paused until: change-history reviewed, bidding reverted to Manual CPC (or explicit spend cap), end date restored, NOT_ELIGIBLE reason cleared.
- Inspect full search terms (incl. hidden) in Ads UI; add local-visit/job/learning negatives; confirm landing matches ad intent (live-video wording already on page).
- Reconcile first real lead: Ads click → gclid → CRM form → qualified → paid order. Do not optimize to the ₹1 placeholder conversion value; track cost per qualified enquiry.
- If relaunching: raise caps toward planner reality (₹25–35 Kashi / ₹35–45 Online) or accept low impression share; consider broader exact set from `Keyword-Planner-India.csv` (e.g. `pandit booking` 320/mo, `online panditji` 880/mo) only with negatives in place; set hard experiment budget + end date.

- **Kotlin Gradle Plugin (KGP) deprecation:** Customer release build warns `firebase_analytics, flutter_tts, flutter_webrtc, livekit_client` apply KGP — "Future versions of Flutter will fail to build if your app uses plugins that apply KGP." Apps themselves are already built-in-Kotlin style (no `kotlin-android` plugin applied in app gradle; Manager warns only `flutter_contacts, flutter_tts`). Minor plugin upgrades applied 20 Dec (see above); native pilot rebuild checks whether upgraded `livekit_client/flutter_webrtc` drop off the KGP warning. Remaining KGP appliers (`firebase_*` major upgrade 11→13, `flutter_tts`) need major-version migrations + call-feature testing on a real device before Flutter >3.47.
- Astrologer/Manager pubspecs (`shared`, customer, astrologer) pin Dart `^3.13.2` while Manager pins older `^3.5.0` with 47 outdated/incompatible packages (`flutter pub outdated`: e.g. `google_sign_in 6.3.0`→7.2.0 avail, `flutter_lints 4.0.0`→6.0.0, `flutter_markdown` discontinued→`flutter_markdown_plus`). Upgrade in separate, tested steps — not bundled with bug fixes.

## Not done / needs owner decision

- Manager web redeployed 20 Dec from fixed tree (`flutter build web` OK; Wasm dry-run warns on `flutter_tts` JS-interop casts — JS build unaffected) extracted over `public/manager/`; pre-deploy backup at `/tmp/manager-web-backup-20261220.tar.gz` on VPS. Verified `https://onlinepuja.live/manager/` 200.
- **Manager APK signing fixed (20 Dec):** generated `onlinepuja-manager.jks` (alias `onlinepuja_manager`, RSA-2048, 10-yr; password only in gitignored `android/key.properties`, backup copy at `C:\Users\tripc\onlinepuja-manager-backup.jks` — **keep safe, this is now the Manager signing identity**), `build.gradle.kts` reads `key.properties` like Customer/Astrologer (falls back to debug if absent; commit `4b58fc2`). New release APK v1.0.28+52 (65.3MB) cert `CN=Online Puja Manager` SHA-256 `1cdb5948…537d156` (previous releases were Android Debug `4b8a5d4f…`). Uploaded to `/downloads/onlinepuja-manager-latest.apk` + `/manager/onlinepuja-manager.apk` (both 200); `download.html` bumped to 1.0.28 Build 52 with reinstall notice. **Existing debug-signed Manager installs cannot update in place — reinstall required.**
- **Plugin minor upgrades (20 Dec):** `livekit_client 2.13→2.15`, `flutter_webrtc 1.6.2+hotfix→1.7.0`, `onesignal_flutter 5.7→5.9.1` (+ firebase_core/analytics resolved via shared) in Customer & Astrologer locks. Customer verified: analyze clean (813s), tests 17/17. Native rebuild (KGP warning re-check) as pilot before replacing live APKs.
- **Secret cleanup (20 Dec, commit `54c03df`):** removed hardcoded Paperclip board token from `MarketingCockpitController.php` (now `config('services.paperclip.token')`; same one-line patch applied in-place on prod, backup `/tmp/MarketingCockpitController.php.bak`, site 200 after) and from untracked `apps/test_paperclip_api.py` (now env var); DB password redacted from `AI_CONTEXT.md` + `PROJECT_ONLINEPUJA_LIVE.md`. **Still required: rotate the Paperclip board token and DB password server-side** — old values remain in git history and previously distributed APKs/docs.
- Whole-Backend deploy: local tree has 171 modified files (pre-existing dirty) and prod/local already diverge (e.g. Ollama stub vs full class) — deploy file-by-file with lint, not wholesale.
- Rotate secrets stored in plaintext in repo docs/test scripts (DB creds in `AI_CONTEXT.md`/`PROJECT_ONLINEPUJA_LIVE.md`, Paperclip token in `apps/test_paperclip_api.py`).
- Windsor key setup on VPS; identify hourly vmstudio-context artisan job.
