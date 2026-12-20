import 'dart:async';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_contacts/flutter_contacts.dart';
import 'package:onlinepuja_manager/services/manager_api_service.dart';
import 'package:onlinepuja_manager/theme/manager_theme.dart';
import '../b2b/b2b_partner_hub_screen.dart';

class GrowthBroadcastScreen extends StatefulWidget {
  const GrowthBroadcastScreen({super.key});

  @override
  State<GrowthBroadcastScreen> createState() => _GrowthBroadcastScreenState();
}

class _GrowthBroadcastScreenState extends State<GrowthBroadcastScreen> with SingleTickerProviderStateMixin {
  final ManagerApiService _apiService = ManagerApiService();
  late TabController _tabController;

  // Push Controllers
  final TextEditingController _notifTitleCtrl = TextEditingController(
    text: '🪔 Offer ₹11 Kashi Ganga Deepdan & Book Verified Panditji',
  );
  final TextEditingController _notifBodyCtrl = TextEditingController(
    text: 'Watch Live Kashi Aarti, check Free Kundli & Rashifal, or book Rudrabhishek with Kashi Acharyas.',
  );

  // WhatsApp Devotee Blitz Controllers
  final TextEditingController _waMessageCtrl = TextEditingController(
    text: '🕉️ *ॐ नमः शिवाय* 🙏\n\n{name} जी, काशी विश्वनाथ धाम व माँ गंगा आरती से जुड़ें:\n\n• *₹11 पावन गंगा दीपदान:* https://onlinepuja.live/panditji-booking#deepdan-11\n• *ऑनलाइन पंडितजी व पूजा बुकिंग:* https://onlinepuja.live/panditji-booking\n• *निःशुल्क कुंडली व राशिफल:* https://onlinepuja.live/kundali\n\n📱 *OnlinePuja ऐप डाउनलोड करें:* https://play.google.com/store/apps/details?id=live.onlinepuja.customer\n\nOnlinePuja.live - श्री काशी विश्वनाथ सेवा',
  );
  final TextEditingController _waMediaUrlCtrl = TextEditingController(
    text: 'https://onlinepuja.live/storage/reels/master_reel_20261111_AEn9lT.mp4',
  );
  bool _isWaSending = false;

  // Imported Contacts Safe Broadcast Studio
  final TextEditingController _importRawCtrl = TextEditingController();
  List<Map<String, String>> _parsedContacts = [];
  int _duplicateCount = 0;
  int _delaySeconds = 8;
  int _batchLimit = 50;
  bool _saveImportedToCrm = true;
  bool _isImportBroadcasting = false;
  bool _isSyncingCsvToCrm = false;
  bool _isReadingPhoneContacts = false;
  bool _stopRequested = false;
  int _importSentCount = 0;
  int _importFailedCount = 0;
  int _importProcessedCount = 0;

  bool _isBrainExecuting = false;
  String _brainResponse = 'Autonomous Master Brain running in self-growth mode. Daily video reels at 06:45 AM; automated SEO blog drafts at 05:00 AM.';

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 2, vsync: this);
  }

  @override
  void dispose() {
    _stopRequested = true;
    _tabController.dispose();
    _notifTitleCtrl.dispose();
    _notifBodyCtrl.dispose();
    _waMessageCtrl.dispose();
    _waMediaUrlCtrl.dispose();
    _importRawCtrl.dispose();
    super.dispose();
  }

  Future<void> _runBrainCommand(String actionKey, String label) async {
    setState(() {
      _isBrainExecuting = true;
      _brainResponse = 'Executing command: $label across live infrastructure...';
    });

    final output = await _apiService.triggerGrowthAction(actionKey);

    if (mounted) {
      setState(() {
        _isBrainExecuting = false;
        _brainResponse = output.startsWith('Action failed:')
            ? '$label failed:\n$output'
            : '$label response:\n$output';
      });
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(output.startsWith('Action failed:')
              ? '$label was not confirmed. $output'
              : '$label response received.'),
          backgroundColor: output.startsWith('Action failed:')
              ? Colors.redAccent
              : ManagerTheme.brandEmerald,
        ),
      );
    }
  }

  Future<void> _sendPushBroadcast() async {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: ManagerTheme.surfaceDark,
        title: const Text('Confirm Push Broadcast', style: TextStyle(fontWeight: FontWeight.bold, color: Colors.white)),
        content: Text(
          'Submit this notification to OneSignal for all subscriptions? Delivery is not guaranteed.\n\n"${_notifTitleCtrl.text}"',
          style: const TextStyle(fontSize: 13, color: Colors.white70),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Cancel')),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: ManagerTheme.brandGold, foregroundColor: Colors.black),
            onPressed: () async {
              Navigator.pop(ctx);
              final success = await _apiService.broadcastPush(
                title: _notifTitleCtrl.text,
                body: _notifBodyCtrl.text,
              );
              if (mounted) {
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(
                    content: Text(success
                        ? 'OneSignal accepted the notification. Delivery is not confirmed.'
                        : 'Push was not accepted. No delivery is confirmed.'),
                    backgroundColor: success
                        ? ManagerTheme.brandEmerald
                        : Colors.redAccent,
                  ),
                );
              }
            },
            child: const Text('Send Broadcast'),
          ),
        ],
      ),
    );
  }

  Future<void> _sendWhatsAppBlitz() async {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: ManagerTheme.surfaceDark,
        title: const Row(
          children: [
            Icon(Icons.chat_rounded, color: ManagerTheme.brandEmerald, size: 22),
            SizedBox(width: 8),
            Text('Confirm WhatsApp Blitz', style: TextStyle(fontWeight: FontWeight.bold, color: Colors.white, fontSize: 16)),
          ],
        ),
        content: const Text(
          'Send this WhatsApp message to contacts with recorded marketing opt-in? The gateway response confirms dispatch acceptance only, not delivery.',
          style: TextStyle(fontSize: 13, color: Colors.white70),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Cancel')),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: ManagerTheme.brandEmerald, foregroundColor: Colors.white),
            onPressed: () async {
              Navigator.pop(ctx);
              setState(() => _isWaSending = true);

              ScaffoldMessenger.of(context).showSnackBar(
                const SnackBar(
                  content: Text('Sending WhatsApp messages to opted-in contacts...'),
                  backgroundColor: ManagerTheme.brandAmber,
                ),
              );

              final res = await _apiService.dispatchWhatsappDevoteeBlast(
                message: _waMessageCtrl.text,
                mediaUrl: _waMediaUrlCtrl.text.isNotEmpty ? _waMediaUrlCtrl.text : null,
                limit: 30,
              );

              if (mounted) {
                setState(() => _isWaSending = false);
                final sent = res['dispatched'] ?? 0;
                final failed = res['failed'] ?? 0;
                final accepted = res['success'] == true;

                showDialog(
                  context: context,
                  builder: (dCtx) => AlertDialog(
                    backgroundColor: ManagerTheme.surfaceDark,
                    title: Row(
                      children: [
                        Icon(accepted ? Icons.check_circle_rounded : Icons.error_outline_rounded,
                            color: accepted ? ManagerTheme.brandEmerald : Colors.redAccent, size: 22),
                        const SizedBox(width: 8),
                        const Text('WhatsApp Blitz Summary', style: TextStyle(fontWeight: FontWeight.bold, color: Colors.white)),
                      ],
                    ),
                    content: Text(
                      accepted
                          ? 'Gateway accepted $sent message(s); $failed failed. This is dispatch status, not a delivery receipt.'
                          : 'No successful dispatch was confirmed. ${res['error'] ?? res['message'] ?? 'Check the WhatsApp connection and consent list.'}',
                      style: const TextStyle(fontSize: 13, color: Colors.white70),
                    ),
                    actions: [
                      TextButton(onPressed: () => Navigator.pop(dCtx), child: const Text('Done')),
                    ],
                  ),
                );
              }
            },
            child: const Text('Start Blitz'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: ManagerTheme.backgroundDark,
      appBar: AppBar(
        backgroundColor: ManagerTheme.surfaceDark,
        elevation: 0,
        title: const Text('Omnichannel Growth Broadcast', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
        bottom: TabBar(
          controller: _tabController,
          indicatorColor: ManagerTheme.brandGold,
          labelColor: ManagerTheme.brandGold,
          unselectedLabelColor: Colors.white60,
          labelStyle: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12),
          tabs: const [
            Tab(icon: Icon(Icons.chat_rounded, size: 18), text: 'WhatsApp Blitz'),
            Tab(icon: Icon(Icons.notifications_active_rounded, size: 18), text: 'Push Blaster'),
          ],
        ),
      ),
      body: TabBarView(
        controller: _tabController,
        children: [
          _buildWhatsAppTab(),
          _buildPushTab(),
        ],
      ),
    );
  }

  // 1. WhatsApp Devotee Blitz Tab
  Widget _buildWhatsAppTab() {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: ManagerTheme.surfaceDark,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: ManagerTheme.brandEmerald.withValues(alpha: 0.3)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    const Expanded(
                      child: Row(
                        children: [
                          Icon(Icons.chat_rounded, color: ManagerTheme.brandEmerald, size: 20),
                          SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              'WhatsApp Devotee Blitz Engine',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Colors.white),
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 8),
                    Flexible(
                      flex: 0,
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                        decoration: BoxDecoration(
                          color: ManagerTheme.brandEmerald.withValues(alpha: 0.15),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: const Text(
                          'Evolution + Delay',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(fontSize: 10, color: ManagerTheme.brandEmerald, fontWeight: FontWeight.bold),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                const Text(
                  'Personalized message with {name} and {gotra} token replacement. Sends direct sanctum reel and booking link.',
                  style: TextStyle(fontSize: 11, color: Colors.white60),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: _waMessageCtrl,
                  maxLines: 5,
                  style: const TextStyle(color: Colors.white, fontSize: 13),
                  decoration: InputDecoration(
                    labelText: 'Devotee Message Template',
                    labelStyle: const TextStyle(color: Colors.white70),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                    filled: true,
                    fillColor: Colors.black26,
                  ),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _waMediaUrlCtrl,
                  style: const TextStyle(color: Colors.white, fontSize: 13),
                  decoration: InputDecoration(
                    labelText: 'Attached Reel / Sanctum Video MP4 URL',
                    labelStyle: const TextStyle(color: Colors.white70),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                    filled: true,
                    fillColor: Colors.black26,
                    prefixIcon: const Icon(Icons.video_library_rounded, color: ManagerTheme.brandGold, size: 20),
                  ),
                ),
                const SizedBox(height: 14),
                SizedBox(
                  width: double.infinity,
                  height: 46,
                  child: ElevatedButton.icon(
                    style: ElevatedButton.styleFrom(
                      backgroundColor: ManagerTheme.brandEmerald,
                      foregroundColor: Colors.white,
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    icon: _isWaSending
                        ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                        : const Icon(Icons.send_rounded),
                    label: Text(
                      _isWaSending ? 'Sending to opted-in contacts...' : 'Send to opted-in contacts',
                      style: const TextStyle(fontWeight: FontWeight.bold),
                    ),
                    onPressed: _isWaSending ? null : _sendWhatsAppBlitz,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 18),
          _buildImportedContactBroadcastCard(),
          const SizedBox(height: 18),
          _buildAutonomousTriggers(),
        ],
      ),
    );
  }

  void _parseImportedContacts(String raw) {
    final seen = <String>{};
    final parsed = <Map<String, String>>[];
    int dupes = 0;

    // Support both vCard (.vcf) blocks and CSV / line-by-line numbers
    if (raw.contains('BEGIN:VCARD')) {
      final blocks = raw.split('BEGIN:VCARD');
      for (final block in blocks) {
        String name = '';
        final fnMatch = RegExp(r'^FN(?:;[^:]*)?:(.+)$', multiLine: true).firstMatch(block);
        if (fnMatch != null) {
          name = fnMatch.group(1)?.trim() ?? '';
        }
        final telMatches = RegExp(r'^TEL(?:;[^:]*)?:(.+)$', multiLine: true).allMatches(block);
        for (final tm in telMatches) {
          final normalized = _normalizeIndianPhone(tm.group(1) ?? '');
          if (normalized == null) continue;
          if (seen.add(normalized)) {
            parsed.add({'name': name, 'phone': normalized});
          } else {
            dupes++;
          }
        }
      }
    } else {
      for (final line in raw.split(RegExp(r'[\r\n]+'))) {
        final trimmed = line.trim();
        if (trimmed.isEmpty) continue;
        final phoneMatch = RegExp(r'(\+?\d[\d\s\-()]{8,16}\d)').firstMatch(trimmed);
        if (phoneMatch == null) continue;
        final normalized = _normalizeIndianPhone(phoneMatch.group(1) ?? '');
        if (normalized == null) continue;
        String name = trimmed
            .replaceAll(phoneMatch.group(0) ?? '', '')
            .replaceAll(RegExp(r'[,;\t|]+'), ' ')
            .trim();
        if (name.length > 40) name = name.substring(0, 40).trim();
        if (seen.add(normalized)) {
          parsed.add({'name': name, 'phone': normalized});
        } else {
          dupes++;
        }
      }
    }

    setState(() {
      _parsedContacts = parsed;
      _duplicateCount = dupes;
    });
  }

  String? _normalizeIndianPhone(String raw) {
    var digits = raw.replaceAll(RegExp(r'[^0-9]'), '');
    if (digits.startsWith('0') && digits.length == 11) {
      digits = '91${digits.substring(1)}';
    } else if (digits.length == 10) {
      digits = '91$digits';
    }
    if (digits.length < 10 || digits.length > 15) return null;
    return digits;
  }

  Future<void> _startImportedBroadcast() async {
    if (_parsedContacts.isEmpty || _isImportBroadcasting) return;
    final msg = _waMessageCtrl.text.trim();
    final mediaUrl = _waMediaUrlCtrl.text.trim();
    if (msg.isEmpty && mediaUrl.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please enter a message template or media URL above.')),
      );
      return;
    }

    final targets = _parsedContacts.take(_batchLimit).toList();
    setState(() {
      _isImportBroadcasting = true;
      _stopRequested = false;
      _importSentCount = 0;
      _importFailedCount = 0;
      _importProcessedCount = 0;
    });

    for (var i = 0; i < targets.length; i++) {
      if (_stopRequested || !mounted) break;
      final c = targets[i];
      final res = await _apiService.sendImportedWhatsappContact(
        phone: c['phone'] ?? '',
        name: c['name'] ?? '',
        message: msg,
        mediaUrl: mediaUrl.isNotEmpty ? mediaUrl : null,
        saveToCrm: _saveImportedToCrm,
      );
      if (!mounted) break;
      setState(() {
        _importProcessedCount = i + 1;
        if (res['dispatched'] == true) {
          _importSentCount++;
        } else {
          _importFailedCount++;
        }
      });

      if (i < targets.length - 1 && !_stopRequested) {
        await Future.delayed(Duration(seconds: _delaySeconds));
      }
    }

    if (mounted) {
      setState(() => _isImportBroadcasting = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            _stopRequested
                ? 'Paused: gateway accepted $_importSentCount / $_importProcessedCount; delivery is unconfirmed'
                : 'Campaign complete: gateway accepted $_importSentCount; $_importFailedCount failed. Delivery is unconfirmed.',
          ),
          backgroundColor: _importFailedCount == 0 ? ManagerTheme.brandEmerald : Colors.amber.shade800,
        ),
      );
    }
  }

  Future<void> _syncAllParsedContactsToCrm() async {
    if (_parsedContacts.isEmpty || _isSyncingCsvToCrm) return;
    setState(() => _isSyncingCsvToCrm = true);
    final res = await _apiService.syncImportedContactsToCrm(_parsedContacts);
    if (!mounted) return;
    setState(() => _isSyncingCsvToCrm = false);
    final ok = res['success'] == true;
    final msg = res['message']?.toString() ??
        (ok ? 'Contacts synced to backend CRM.' : 'Failed to sync contacts to CRM.');
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(msg),
        backgroundColor: ok ? ManagerTheme.brandEmerald : Colors.redAccent,
      ),
    );
  }

  Future<void> _importFromPhoneContacts() async {
    if (_isReadingPhoneContacts) return;
    if (kIsWeb) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Phone contacts sync is available in the Android APK. On Web, paste CSV or .vcf.')),
      );
      return;
    }

    setState(() => _isReadingPhoneContacts = true);
    try {
      final granted = await FlutterContacts.requestPermission(readonly: true);
      if (!granted) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('Contacts permission denied. Please allow Contacts access in App Settings.'),
              backgroundColor: Colors.orangeAccent,
            ),
          );
        }
        return;
      }

      final contacts = await FlutterContacts.getContacts(withProperties: true, withPhoto: false);
      final seen = <String>{};
      final lines = <String>[];
      final parsed = <Map<String, String>>[];
      int dupes = 0;

      for (final c in contacts) {
        final name = c.displayName.trim();
        for (final p in c.phones) {
          final normalized = _normalizeIndianPhone(p.number);
          if (normalized == null) continue;
          if (seen.add(normalized)) {
            parsed.add({'name': name, 'phone': normalized});
            lines.add(name.isNotEmpty ? '$name, $normalized' : normalized);
          } else {
            dupes++;
          }
        }
      }

      if (mounted) {
        setState(() {
          _parsedContacts = parsed;
          _duplicateCount = dupes;
          _importRawCtrl.text = lines.take(200).join('\n');
        });
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Loaded ${parsed.length} Google/Phone contacts! Tap "Sync All to Backend CRM" to save.'),
            backgroundColor: ManagerTheme.brandEmerald,
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Could not read contacts: $e'), backgroundColor: Colors.redAccent),
        );
      }
    } finally {
      if (mounted) setState(() => _isReadingPhoneContacts = false);
    }
  }

  Widget _buildImportedContactBroadcastCard() {
    final presets = <Map<String, String>>[
      {
        'label': '🪔 ₹11 Deepdan + App',
        'text': '🪔 *ॐ नमः शिवाय · काशी गंगा दीपदान* 🙏\n\n{name} जी, मात्र *₹11* में अपने व परिवार के नाम-गोत्र से दशाश्वमेध घाट महागंगा आरती में पावन दीपदान समर्पित करें!\n\n🔥 दीपदान संकल्प: https://onlinepuja.live/panditji-booking#deepdan-11\n📱 *OnlinePuja ऐप (Live Aarti + Deepdan):* https://play.google.com/store/apps/details?id=live.onlinepuja.customer',
      },
      {
        'label': '🙏 Online Panditji',
        'text': '🕉️ *ॐ नमः शिवाय* 🙏\n\n{name} जी, अब घर बैठे काशी के प्रमाणित शास्त्री आचार्यों से *रुद्राभिषेक, गृह प्रवेश, कालसर्प व पितृ दोष* की लाइव वीडियो पूजा करवाएं।\n\n🛕 पंडितजी बुक करें: https://onlinepuja.live/panditji-booking\n📱 ऐप डाउनलोड: https://play.google.com/store/apps/details?id=live.onlinepuja.customer',
      },
      {
        'label': '🔱 Rudrabhishek',
        'text': '🕉️ *ॐ नमः शिवाय* 🙏\n\n{name} जी, श्री काशी विश्वनाथ धाम में विद्वान ब्राह्मणों द्वारा *विशेष रुद्राभिषेक एवं महाआरती संकल्प* (लाइव वीडियो + महाप्रसाद सहित ₹1501 से) बुक करें।\n\n🔗 विवरण देखें: https://onlinepuja.live/pujas/rudrabhishek-puja-in-varanasi\n📱 ऐप: https://play.google.com/store/apps/details?id=live.onlinepuja.customer',
      },
      {
        'label': '🆓 Free Kundli & Rashifal',
        'text': '🪐 *निःशुल्क वैदिक कुंडली व राशिफल* 🙏\n\n{name} जी, अपनी *Free जन्मपत्री, गुण मिलान व दैनिक राशिफल* अभी देखें और काशी ज्योतिषाचार्यों से परामर्श पाएं:\n\n• Free Kundli: https://onlinepuja.live/kundali\n• Daily Horoscope: https://onlinepuja.live/daily-horoscope\n📱 *OnlinePuja ऐप:* https://play.google.com/store/apps/details?id=live.onlinepuja.customer',
      },
      {
        'label': '📅 Free Panchang',
        'text': '🌅 *आज का शुभ पंचांग व चौघड़िया* 🙏\n\n{name} जी, आज के राहुकाल, अभिजीत मुहूर्त व दैनिक पंचांग के लिए देखें:\nhttps://onlinepuja.live/panchang\n\n📱 *Live Kashi Aarti ऐप:* https://play.google.com/store/apps/details?id=live.onlinepuja.customer',
      },
      {
        'label': '🚩 Pandit Partner App',
        'text': '🕉️ *ॐ नमः शिवाय* 🙏\n\nआदरणीय {name} जी, *OnlinePuja Partner App* से जुड़कर ऑनलाइन पूजा, कुंडली परामर्श और डिजिटल पहचान पाएं!\n\n📱 *Astrologer / Pandit App:* https://play.google.com/store/apps/details?id=live.onlinepuja.astro\n🌐 https://onlinepuja.live/astrologer/registration',
      },
    ];

    final targetCount = _parsedContacts.length > _batchLimit ? _batchLimit : _parsedContacts.length;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: ManagerTheme.surfaceDark,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: ManagerTheme.brandGold.withValues(alpha: 0.35)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.contact_phone_rounded, color: ManagerTheme.brandGold, size: 22),
              const SizedBox(width: 8),
              const Expanded(
                child: Text(
                  'Import Phone Contacts & Broadcast',
                  style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Colors.white),
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: ManagerTheme.brandGold.withValues(alpha: 0.14),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: const Text(
                  'CSV / VCF / Paste',
                  style: TextStyle(fontSize: 10, color: ManagerTheme.brandGold, fontWeight: FontWeight.bold),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          const Text(
            'Import contacts only when you have permission to message them. Campaign sends require recorded WhatsApp marketing consent.',
            style: TextStyle(fontSize: 11, color: Colors.white60, height: 1.35),
          ),
          const SizedBox(height: 10),

          // Promo Presets
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: presets.map((p) {
                return Padding(
                  padding: const EdgeInsets.only(right: 6),
                  child: ActionChip(
                    backgroundColor: const Color(0xFF1E293B),
                    side: BorderSide(color: ManagerTheme.brandGold.withValues(alpha: 0.35)),
                    label: Text(p['label']!, style: const TextStyle(color: Colors.white, fontSize: 11)),
                    onPressed: () {
                      _waMessageCtrl.text = p['text']!;
                      HapticFeedback.lightImpact();
                    },
                  ),
                );
              }).toList(),
            ),
          ),
          const SizedBox(height: 10),

          TextField(
            controller: _importRawCtrl,
            maxLines: 4,
            style: const TextStyle(color: Colors.white, fontSize: 12),
            onChanged: _parseImportedContacts,
            decoration: InputDecoration(
              hintText: 'Paste CSV (Name, 9876543210), raw numbers (1 per line), or vCard (.vcf) content...',
              hintStyle: const TextStyle(color: Colors.white38, fontSize: 11.5),
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
              filled: true,
              fillColor: Colors.black26,
            ),
          ),
          const SizedBox(height: 8),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            crossAxisAlignment: WrapCrossAlignment.center,
            children: [
              OutlinedButton.icon(
                style: OutlinedButton.styleFrom(
                  foregroundColor: ManagerTheme.brandGold,
                  side: BorderSide(color: ManagerTheme.brandGold.withValues(alpha: 0.5)),
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                ),
                icon: const Icon(Icons.content_paste_rounded, size: 15),
                label: const Text('Paste Clipboard', style: TextStyle(fontSize: 11.5)),
                onPressed: () async {
                  final data = await Clipboard.getData('text/plain');
                  final txt = data?.text ?? '';
                  if (txt.isNotEmpty) {
                    _importRawCtrl.text = txt;
                    _parseImportedContacts(txt);
                  }
                },
              ),
              OutlinedButton.icon(
                style: OutlinedButton.styleFrom(
                  foregroundColor: const Color(0xFF38BDF8),
                  side: BorderSide(color: const Color(0xFF38BDF8).withValues(alpha: 0.55)),
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                ),
                icon: _isReadingPhoneContacts
                    ? const SizedBox(
                        width: 14,
                        height: 14,
                        child: CircularProgressIndicator(strokeWidth: 2, color: Color(0xFF38BDF8)),
                      )
                    : const Icon(Icons.contacts_rounded, size: 15),
                label: Text(
                  _isReadingPhoneContacts ? 'Reading Contacts...' : 'Phone / Google Contacts',
                  style: const TextStyle(fontSize: 11.5),
                ),
                onPressed: (_isReadingPhoneContacts || _isImportBroadcasting) ? null : _importFromPhoneContacts,
              ),
              if (_parsedContacts.isNotEmpty)
                Text(
                  '✓ ${_parsedContacts.length} valid${_duplicateCount > 0 ? " ($_duplicateCount dupes skipped)" : ""}',
                  style: const TextStyle(color: ManagerTheme.brandEmerald, fontSize: 11.5, fontWeight: FontWeight.bold),
                ),
            ],
          ),
          const SizedBox(height: 10),

          // Safety Pacing & Batch Controls
          Row(
            children: [
              Expanded(
                child: DropdownButtonFormField<int>(
                  initialValue: _delaySeconds,
                  dropdownColor: const Color(0xFF1E293B),
                  style: const TextStyle(color: Colors.white, fontSize: 12),
                  decoration: InputDecoration(
                    labelText: 'Delay between messages',
                    labelStyle: const TextStyle(color: Colors.white60, fontSize: 11),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                    contentPadding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                    isDense: true,
                  ),
                  items: const [
                    DropdownMenuItem(value: 5, child: Text('5s (Warm List)')),
                    DropdownMenuItem(value: 8, child: Text('8s (Recommended)')),
                    DropdownMenuItem(value: 15, child: Text('15s (Cold Safe)')),
                  ],
                  onChanged: _isImportBroadcasting ? null : (v) => setState(() => _delaySeconds = v ?? 8),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: DropdownButtonFormField<int>(
                  initialValue: _batchLimit,
                  dropdownColor: const Color(0xFF1E293B),
                  style: const TextStyle(color: Colors.white, fontSize: 12),
                  decoration: InputDecoration(
                    labelText: 'Max Batch Wave',
                    labelStyle: const TextStyle(color: Colors.white60, fontSize: 11),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                    contentPadding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                    isDense: true,
                  ),
                  items: const [
                    DropdownMenuItem(value: 25, child: Text('25 Contacts')),
                    DropdownMenuItem(value: 50, child: Text('50 Contacts')),
                    DropdownMenuItem(value: 100, child: Text('100 Contacts')),
                  ],
                  onChanged: _isImportBroadcasting ? null : (v) => setState(() => _batchLimit = v ?? 50),
                ),
              ),
            ],
          ),
          SwitchListTile.adaptive(
            contentPadding: EdgeInsets.zero,
            dense: true,
            activeThumbColor: ManagerTheme.brandEmerald,
            title: const Text('Save imported contacts to CRM Leads & Inbox', style: TextStyle(color: Colors.white70, fontSize: 12)),
            value: _saveImportedToCrm,
            onChanged: _isImportBroadcasting ? null : (v) => setState(() => _saveImportedToCrm = v),
          ),

          if (_isImportBroadcasting || _importProcessedCount > 0) ...[
            const SizedBox(height: 6),
            LinearProgressIndicator(
              value: targetCount > 0 ? (_importProcessedCount / targetCount).clamp(0.0, 1.0) : 0,
              backgroundColor: Colors.white12,
              color: ManagerTheme.brandEmerald,
            ),
            const SizedBox(height: 6),
            Text(
              'Progress: $_importProcessedCount / $targetCount · Sent: $_importSentCount · Failed: $_importFailedCount',
              style: const TextStyle(color: Colors.white70, fontSize: 11, fontWeight: FontWeight.w600),
            ),
          ],
          const SizedBox(height: 10),
          SizedBox(
            width: double.infinity,
            height: 40,
            child: OutlinedButton.icon(
              style: OutlinedButton.styleFrom(
                side: BorderSide(color: ManagerTheme.brandEmerald.withValues(alpha: 0.65)),
                foregroundColor: ManagerTheme.brandEmerald,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
              ),
              icon: _isSyncingCsvToCrm
                  ? const SizedBox(
                      width: 15,
                      height: 15,
                      child: CircularProgressIndicator(strokeWidth: 2, color: ManagerTheme.brandEmerald),
                    )
                  : const Icon(Icons.cloud_upload_rounded, size: 17),
              label: Text(
                _isSyncingCsvToCrm
                    ? 'Syncing to Backend CRM...'
                    : 'Sync All to Backend CRM (${_parsedContacts.length})',
                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12),
              ),
              onPressed: (_parsedContacts.isEmpty || _isSyncingCsvToCrm || _isImportBroadcasting)
                  ? null
                  : _syncAllParsedContactsToCrm,
            ),
          ),
          const SizedBox(height: 8),
          SizedBox(
            width: double.infinity,
            height: 44,
            child: ElevatedButton.icon(
              style: ElevatedButton.styleFrom(
                backgroundColor: _isImportBroadcasting ? Colors.redAccent : ManagerTheme.brandGold,
                foregroundColor: _isImportBroadcasting ? Colors.white : Colors.black,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
              ),
              icon: Icon(_isImportBroadcasting ? Icons.stop_rounded : Icons.rocket_launch_rounded, size: 18),
              label: Text(
                _isImportBroadcasting
                    ? 'Stop Campaign ($_importProcessedCount / $targetCount)'
                    : 'Start Safe Broadcast ($targetCount Contacts)',
                style: const TextStyle(fontWeight: FontWeight.bold),
              ),
              onPressed: _isImportBroadcasting
                  ? () => setState(() => _stopRequested = true)
                  : (_parsedContacts.isEmpty ? null : _startImportedBroadcast),
            ),
          ),
        ],
      ),
    );
  }

  // 2. Push Tab
  Widget _buildPushTab() {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: ManagerTheme.surfaceDark,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: ManagerTheme.brandGold.withValues(alpha: 0.3)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Row(
                  children: [
                    Icon(Icons.campaign_rounded, color: ManagerTheme.brandGold, size: 22),
                    SizedBox(width: 8),
                    Text('Blast Push Notification', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Colors.white)),
                  ],
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: _notifTitleCtrl,
                  style: const TextStyle(color: Colors.white, fontSize: 13),
                  decoration: InputDecoration(
                    labelText: 'Notification Title',
                    labelStyle: const TextStyle(color: Colors.white70),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                    filled: true,
                    fillColor: Colors.black26,
                  ),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _notifBodyCtrl,
                  maxLines: 2,
                  style: const TextStyle(color: Colors.white, fontSize: 13),
                  decoration: InputDecoration(
                    labelText: 'Body Text / Festival Hook',
                    labelStyle: const TextStyle(color: Colors.white70),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                    filled: true,
                    fillColor: Colors.black26,
                  ),
                ),
                const SizedBox(height: 14),
                SizedBox(
                  width: double.infinity,
                  height: 46,
                  child: ElevatedButton.icon(
                    style: ElevatedButton.styleFrom(
                      backgroundColor: ManagerTheme.brandGold,
                      foregroundColor: Colors.black,
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    icon: const Icon(Icons.send_rounded),
                    label: const Text('Blast to All Devotees', style: TextStyle(fontWeight: FontWeight.bold)),
                    onPressed: _sendPushBroadcast,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 18),
          _buildImportedContactBroadcastCard(),
          const SizedBox(height: 18),
          _buildAutonomousTriggers(),
        ],
      ),
    );
  }

  Widget _buildAutonomousTriggers() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // B2B Banner
        Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            gradient: const LinearGradient(
              colors: [Color(0xFF1E1B4B), ManagerTheme.surfaceDark],
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
            ),
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: Colors.indigoAccent.withValues(alpha: 0.3)),
          ),
          child: Row(
            children: [
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: Colors.indigoAccent.withValues(alpha: 0.2),
                  shape: BoxShape.circle,
                ),
                child: const Icon(Icons.handshake_rounded, color: Colors.indigoAccent, size: 24),
              ),
              const SizedBox(width: 12),
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('B2B Distribution Hub', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Colors.white)),
                    SizedBox(height: 2),
                    Text('Engage 100+ Hotels & Tour Operators with 25% revenue-share puja packages.', style: TextStyle(fontSize: 11, color: Colors.white70)),
                  ],
                ),
              ),
              ElevatedButton(
                style: ElevatedButton.styleFrom(
                  backgroundColor: Colors.indigoAccent,
                  foregroundColor: Colors.white,
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                ),
                onPressed: () {
                  Navigator.push(context, MaterialPageRoute(builder: (_) => const B2bPartnerHubScreen()));
                },
                child: const Text('Open Hub', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold)),
              ),
            ],
          ),
        ),
        const SizedBox(height: 18),

        // Autonomous Master Brain Triggers
        const Text('Autonomous Master Brain Triggers', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Colors.white)),
        const SizedBox(height: 10),

        Wrap(
          spacing: 8,
          runSpacing: 10,
          children: [
            _buildActionChip('Auto-Publish 2 SEO Blogs', 'generate_content', Icons.auto_stories_rounded),
            _buildActionChip('Dispatch Festival Social Posts', 'publish_social', Icons.share_rounded),
            _buildActionChip('Refresh 60-Day Festivals', 'seed_festivals', Icons.event_available_rounded),
            _buildActionChip('Rebuild Live Sitemap.xml', 'rebuild_sitemap', Icons.map_rounded),
            _buildActionChip('Omnichannel Broadcast', 'omnichannel_blast', Icons.cell_tower_rounded),
          ],
        ),
        const SizedBox(height: 16),

        // Live Console
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: const Color(0xFF020617),
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: Colors.white12),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Row(
                    children: [
                      Icon(Icons.terminal_rounded, color: ManagerTheme.brandEmerald, size: 18),
                      SizedBox(width: 6),
                      Text('AI BRAIN LIVE CONSOLE', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Colors.white70)),
                    ],
                  ),
                  if (_isBrainExecuting)
                    const SizedBox(
                      width: 14,
                      height: 14,
                      child: CircularProgressIndicator(strokeWidth: 2, color: ManagerTheme.brandEmerald),
                    ),
                ],
              ),
              const Divider(color: Colors.white10, height: 16),
              Text(
                _brainResponse,
                style: const TextStyle(fontSize: 12, fontFamily: 'monospace', color: Colors.white70, height: 1.4),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildActionChip(String label, String actionKey, IconData icon) {
    return ActionChip(
      avatar: Icon(icon, size: 16, color: ManagerTheme.brandGold),
      label: Text(label, style: const TextStyle(fontSize: 12, color: Colors.white)),
      backgroundColor: ManagerTheme.surfaceDark,
      side: const BorderSide(color: Colors.white24),
      onPressed: _isBrainExecuting ? null : () => _runBrainCommand(actionKey, label),
    );
  }
}
