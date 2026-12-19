import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:onlinepuja_manager/providers/language_provider.dart';
import 'package:onlinepuja_manager/services/manager_api_service.dart';
import 'package:onlinepuja_manager/theme/manager_theme.dart';

class CampaignAutomationScreen extends StatefulWidget {
  const CampaignAutomationScreen({super.key});

  @override
  State<CampaignAutomationScreen> createState() => _CampaignAutomationScreenState();
}

class _CampaignAutomationScreenState extends State<CampaignAutomationScreen> {
  final ManagerApiService _api = ManagerApiService();

  bool _isExecuting = false;
  bool _isLoading = true;

  List<Map<String, dynamic>> _channels = [];
  List<Map<String, dynamic>> _campaigns = [];

  static String _fixMojibake(String input) {
    if (input.isEmpty) return input;
    if (!input.contains('ðŸ') && !input.contains('â‚¹') && !input.contains('â˜€') && !input.contains('Ã')) {
      return input;
    }
    try {
      final repaired = utf8.decode(latin1.encode(input), allowMalformed: true);
      if (!repaired.contains('\uFFFD')) return repaired;
    } catch (_) {}
    return input;
  }

  @override
  void initState() {
    super.initState();
    _loadTelemetry();
  }

  Future<void> _loadTelemetry() async {
    setState(() => _isLoading = true);
    final data = await _api.fetchCampaignAutomations();
    if (mounted) {
      setState(() {
        _channels = data['channels'] is List
            ? List<Map<String, dynamic>>.from(data['channels'])
            : [];
        _campaigns = data['campaigns'] is List
            ? List<Map<String, dynamic>>.from(data['campaigns'])
            : [];
        _isLoading = false;
      });
    }
  }

  Future<void> _triggerCampaign(Map<String, dynamic> c) async {
    HapticFeedback.mediumImpact();
    final title = c['title']?.toString() ?? 'Campaign';
    final campaignId = c['id']?.toString() ?? 'festival_radar';

    setState(() {
      _isExecuting = true;
    });

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text('Requesting a run for $title...'),
        backgroundColor: ManagerTheme.brandAmber,
      ),
    );

    final ok = await _api.triggerCampaignAutomation(campaignId);

    if (mounted) {
      setState(() {
        _isExecuting = false;
      });

      showDialog(
        context: context,
        builder: (ctx) => AlertDialog(
          backgroundColor: ManagerTheme.surfaceDark,
          title: Row(
            children: [
              Icon(ok ? Icons.check_circle_rounded : Icons.error_outline_rounded,
                  color: ok ? ManagerTheme.brandEmerald : Colors.redAccent, size: 22),
              const SizedBox(width: 8),
              Text(ok ? 'Run accepted' : 'Run not confirmed', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
            ],
          ),
          content: Text(
            ok
                ? 'The backend accepted a run request for $title. An accepted request does not prove message delivery.'
                : 'The backend did not confirm this campaign run. No success or delivery is assumed.',
            style: const TextStyle(fontSize: 12, color: Colors.white70),
          ),
          actions: [
            ElevatedButton(
              style: ElevatedButton.styleFrom(backgroundColor: ManagerTheme.brandGold, foregroundColor: Colors.black),
              onPressed: () {
                Navigator.pop(ctx);
                _loadTelemetry();
              },
              child: const Text('Awesome'),
            ),
          ],
        ),
      );
    }
  }

  void _showComposeBroadcastModal() {
    final lang = context.read<LanguageProvider>();
    final titleCtrl = TextEditingController(
      text: lang.bi(
        '🙏 Book Verified Kashi Panditji or ₹11 Ganga Deepdan',
        '🙏 काशी के प्रमाणित पंडितजी बुक करें या ₹11 गंगा दीपदान करें',
      ),
    );
    final bodyCtrl = TextEditingController(
      text: lang.bi(
        'Perform authentic Vedic Puja at home or Kashi Vishwanath Dham, or offer ₹11 Ganga Deepdan with live Sankalp proof: https://onlinepuja.live/panditji-booking',
        'घर या काशी विश्वनाथ धाम में वैदिक पूजा करवाएं, या ₹11 काशी गंगा दीपदान संकल्प लें (लाइव वीडियो प्रमाण सहित): https://onlinepuja.live/panditji-booking',
      ),
    );
    String selectedChannel = 'both';

    final presets = [
      {
        'label': lang.bi('🙏 Panditji & ₹11 Deepdan', '🙏 पंडितजी व ₹11 दीपदान'),
        'title': '🙏 Book Verified Kashi Panditji or ₹11 Ganga Deepdan',
        'body': 'Perform authentic Vedic Puja at home or Kashi Vishwanath Dham, or offer ₹11 Ganga Deepdan: https://onlinepuja.live/panditji-booking',
      },
      {
        'label': lang.bi('🔱 Rudrabhishek ₹1,501', '🔱 रुद्राभिषेक ₹1,501'),
        'title': '🔱 Sacred Kashi Vishwanath Rudrabhishek Sankalp (₹1,501)',
        'body': 'Book personal Gotra Sankalp Rudrabhishek in Kashi with live video & Prasad delivery: https://onlinepuja.live/puja/rudrabhishek-puja-in-varanasi',
      },
      {
        'label': lang.bi('✨ Free Kundli & Rashifal', '✨ निःशुल्क कुंडली व राशिफल'),
        'title': '📜 Free Janam Kundli, Matching & Daily Horoscope',
        'body': 'Check your free Janam Kundli & Daily Rashifal on OnlinePuja.live: https://onlinepuja.live/kundali | https://onlinepuja.live/horoscope',
      },
    ];

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: ManagerTheme.surfaceDark,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => SingleChildScrollView(
          padding: EdgeInsets.fromLTRB(20, 20, 20, MediaQuery.of(ctx).viewInsets.bottom + 20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  const Icon(Icons.cell_tower_rounded, color: ManagerTheme.brandGold, size: 22),
                  const SizedBox(width: 8),
                  Text(
                    lang.bi('Compose Omnichannel Blast', 'नया मल्टी-चैनल ब्लास्ट'),
                    style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Colors.white),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children: presets.map((p) {
                    return Padding(
                      padding: const EdgeInsets.only(right: 8),
                      child: ActionChip(
                        label: Text(p['label']!, style: const TextStyle(fontSize: 11, color: Colors.white)),
                        backgroundColor: ManagerTheme.brandGold.withValues(alpha: 0.14),
                        side: BorderSide(color: ManagerTheme.brandGold.withValues(alpha: 0.45)),
                        onPressed: () {
                          titleCtrl.text = p['title']!;
                          bodyCtrl.text = p['body']!;
                        },
                      ),
                    );
                  }).toList(),
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: titleCtrl,
                decoration: InputDecoration(
                  labelText: 'Campaign Headline',
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: bodyCtrl,
                maxLines: 3,
                decoration: InputDecoration(
                  labelText: 'Body Copy (WhatsApp / Email HTML Hook)',
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
              const SizedBox(height: 14),
              Row(
                children: [
                  const Text('Channel: ', style: TextStyle(color: Colors.white70, fontSize: 12, fontWeight: FontWeight.bold)),
                  const SizedBox(width: 8),
                  ChoiceChip(
                    label: const Text('💬 WhatsApp'),
                    selected: selectedChannel == 'whatsapp',
                    selectedColor: ManagerTheme.brandGold,
                    labelStyle: TextStyle(fontSize: 11, color: selectedChannel == 'whatsapp' ? Colors.black : Colors.white70),
                    onSelected: (val) => setModalState(() => selectedChannel = 'whatsapp'),
                  ),
                  const SizedBox(width: 6),
                  ChoiceChip(
                    label: const Text('✉️ Brevo'),
                    selected: selectedChannel == 'email',
                    selectedColor: ManagerTheme.brandGold,
                    labelStyle: TextStyle(fontSize: 11, color: selectedChannel == 'email' ? Colors.black : Colors.white70),
                    onSelected: (val) => setModalState(() => selectedChannel = 'email'),
                  ),
                  const SizedBox(width: 6),
                  ChoiceChip(
                    label: const Text('⚡ Both'),
                    selected: selectedChannel == 'both',
                    selectedColor: ManagerTheme.brandGold,
                    labelStyle: TextStyle(fontSize: 11, color: selectedChannel == 'both' ? Colors.black : Colors.white70),
                    onSelected: (val) => setModalState(() => selectedChannel = 'both'),
                  ),
                ],
              ),
              const SizedBox(height: 18),
              SizedBox(
                width: double.infinity,
                height: 48,
                child: ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: ManagerTheme.brandGold,
                    foregroundColor: Colors.black,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  icon: const Icon(Icons.send_rounded),
                  label: const Text('Broadcast Campaign to Devotees', style: TextStyle(fontWeight: FontWeight.bold)),
                  onPressed: () async {
                    Navigator.pop(ctx);
                    ScaffoldMessenger.of(context).showSnackBar(
                      const SnackBar(content: Text('Broadcasting omnichannel campaign...')),
                    );
                    final res = await _api.sendOmnichannelBroadcast(
                      headline: titleCtrl.text,
                      body: bodyCtrl.text,
                      channel: selectedChannel,
                    );
                    if (mounted) {
                      final ok = res['success'] == true;
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(
                          content: Text(res['message']?.toString() ?? (ok ? 'Campaign dispatched successfully!' : 'Broadcast failed.')),
                          backgroundColor: ok ? ManagerTheme.brandEmerald : Colors.redAccent,
                        ),
                      );
                      if (ok) _loadTelemetry();
                    }
                  },
                ),
              ),
            ],
          ),
        ),
      ),
    ).whenComplete(() {
      titleCtrl.dispose();
      bodyCtrl.dispose();
    });
  }

  @override
  Widget build(BuildContext context) {
    final lang = context.watch<LanguageProvider>();
    return Scaffold(
      appBar: AppBar(
        title: Text(lang.bi('Campaign Automation Control', 'अभियान ऑटोमेशन नियंत्रण')),
        actions: [
          IconButton(
            tooltip: lang.bi('Refresh', 'रीफ़्रेश करें'),
            icon: const Icon(Icons.refresh_rounded, color: Colors.white70),
            onPressed: _loadTelemetry,
          ),
          IconButton(
            tooltip: lang.bi('Compose Blast', 'नया अभियान भेजें'),
            icon: const Icon(Icons.add_circle_outline_rounded, color: ManagerTheme.brandGold),
            onPressed: _showComposeBroadcastModal,
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        backgroundColor: ManagerTheme.brandGold,
        foregroundColor: Colors.black,
        icon: const Icon(Icons.campaign_rounded),
        label: Text(lang.bi('New Omnichannel Blast', 'नया मल्टी-चैनल ब्लास्ट'), style: const TextStyle(fontWeight: FontWeight.bold)),
        onPressed: _showComposeBroadcastModal,
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: ManagerTheme.brandGold))
          : (_channels.isEmpty && _campaigns.isEmpty)
              ? Center(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Icon(Icons.campaign_outlined, size: 42, color: Colors.white24),
                      const SizedBox(height: 10),
                      Text(lang.bi('Could not load campaign telemetry.', 'अभियान डेटा लोड नहीं हो सका।'), style: const TextStyle(color: Colors.white54)),
                      const SizedBox(height: 12),
                      OutlinedButton.icon(
                        onPressed: _loadTelemetry,
                        icon: const Icon(Icons.refresh_rounded, size: 16, color: ManagerTheme.brandGold),
                        label: Text(lang.bi('Retry', 'पुनः प्रयास करें'), style: const TextStyle(color: ManagerTheme.brandGold)),
                      ),
                    ],
                  ),
                )
              : RefreshIndicator(
                  onRefresh: _loadTelemetry,
                  color: ManagerTheme.brandGold,
                  child: SingleChildScrollView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // 1. Channel Connectivity Health Cards
            Text(lang.bi('Connected Marketing Engines', 'जुड़े मार्केटिंग इंजन'), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Colors.white)),
            const SizedBox(height: 12),
            ListView.separated(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              itemCount: _channels.length,
              separatorBuilder: (_, __) => const SizedBox(height: 10),
              itemBuilder: (context, i) {
                final ch = _channels[i];
                final dynamic rawColor = ch['color'];
                final Color color = rawColor is Color
                    ? rawColor
                    : (rawColor is int ? Color(rawColor) : const Color(0xFF25D366));

                final dynamic rawIcon = ch['icon'];
                final IconData icon = rawIcon is IconData
                    ? rawIcon
                    : (rawIcon?.toString().contains('mail') == true
                        ? Icons.mail_rounded
                        : (rawIcon?.toString().contains('notification') == true
                            ? Icons.notifications_active_rounded
                            : Icons.chat_bubble_rounded));

                final name = ch['name']?.toString() ?? 'Engine';
                final status = ch['status']?.toString() ?? 'Active';
                final sentRaw = ch['sent_today'];
                final sent = sentRaw == null ? '—' : sentRaw.toString();
                final rate = ch['delivery_rate']?.toString();
                final telemetry = rate == null || rate == 'null'
                    ? 'Delivery telemetry unavailable'
                    : '$rate delivery rate';

                return Container(
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                    color: ManagerTheme.surfaceDark,
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: color.withValues(alpha: 0.3)),
                  ),
                  child: Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(10),
                        decoration: BoxDecoration(
                          color: color.withValues(alpha: 0.15),
                          shape: BoxShape.circle,
                        ),
                        child: Icon(icon, color: color, size: 20),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(name, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: Colors.white)),
                            const SizedBox(height: 2),
                            Text('$status · $telemetry', style: const TextStyle(fontSize: 11, color: Colors.white60)),
                          ],
                        ),
                      ),
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.end,
                        children: [
                          Text(sent, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w900, color: Colors.white)),
                          Text(sentRaw == null ? 'Not tracked' : lang.bi('Attempts Today', 'आज के प्रयास'),
                              style: const TextStyle(fontSize: 10, color: Colors.white54)),
                        ],
                      ),
                    ],
                  ),
                );
              },
            ),
            const SizedBox(height: 24),

            // 2. Active Campaign Automations
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                  child: Text(
                    lang.bi('Active Automation Sequences', 'सक्रिय ऑटोमेशन सीक्वेंस'),
                    style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Colors.white),
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: ManagerTheme.brandEmerald.withValues(alpha: 0.15),
                    borderRadius: BorderRadius.circular(6),
                  ),
                  child: Text(
                    lang.bi('AUTO-PILOT ACTIVE', 'ऑटो-पायलट सक्रिय'),
                    style: const TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: ManagerTheme.brandEmerald),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),

            ListView.separated(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              itemCount: _campaigns.length,
              separatorBuilder: (_, __) => const SizedBox(height: 12),
              itemBuilder: (context, i) {
                final c = _campaigns[i];
                final title = _fixMojibake(c['title']?.toString() ?? 'Campaign');
                final subtitle = _fixMojibake(c['subtitle']?.toString() ?? '');
                final channels = _fixMojibake(c['channels']?.toString() ?? '');
                final cadence = _fixMojibake(c['cadence']?.toString() ?? '');
                final converted = _fixMojibake(c['converted']?.toString() ?? '0');
                final actionAvailable = c['action_available'] == true;
                final automationState = c['automation_state']?.toString() ?? 'Schedule status unavailable';

                return Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: ManagerTheme.surfaceDark,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: Colors.white12),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Expanded(
                            child: Text(title, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Colors.white)),
                          ),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
                            decoration: BoxDecoration(
                              color: (actionAvailable ? ManagerTheme.brandEmerald : Colors.white30).withValues(alpha: 0.14),
                              borderRadius: BorderRadius.circular(20),
                            ),
                            child: Text(actionAvailable ? 'Manual run' : 'Not connected',
                                style: TextStyle(fontSize: 10, color: actionAvailable ? ManagerTheme.brandEmerald : Colors.white60)),
                          ),
                        ],
                      ),
                      const SizedBox(height: 6),
                      Text(subtitle, style: const TextStyle(fontSize: 12, color: Colors.white70, height: 1.3)),
                      const SizedBox(height: 10),
                      Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(
                              color: Colors.indigoAccent.withValues(alpha: 0.15),
                              borderRadius: BorderRadius.circular(6),
                            ),
                            child: Text(channels, style: const TextStyle(fontSize: 10, color: Colors.indigoAccent, fontWeight: FontWeight.bold)),
                          ),
                          const SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              'Cadence: $cadence',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(fontSize: 11, color: Colors.white54),
                            ),
                          ),
                        ],
                      ),
                      const Divider(color: Colors.white10, height: 20),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text('Status · $automationState', maxLines: 2, overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(fontSize: 10, color: Colors.white54)),
                              Text(converted, maxLines: 1, overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: ManagerTheme.brandGold)),
                            ],
                          ),
                          ElevatedButton.icon(
                            style: ElevatedButton.styleFrom(
                              backgroundColor: ManagerTheme.brandGold,
                              foregroundColor: Colors.black,
                              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                              visualDensity: VisualDensity.compact,
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                            ),
                            icon: const Icon(Icons.bolt_rounded, size: 16),
                            label: Text(actionAvailable ? lang.bi('Run Now', 'अभी चलाएं') : 'Unavailable', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold)),
                            onPressed: (_isExecuting || !actionAvailable) ? null : () => _triggerCampaign(c),
                          ),
                        ],
                      ),
                    ],
                  ),
                );
              },
            ),
            const SizedBox(height: 92),
          ],
        ),
      ),
      ),
    );
  }
}
