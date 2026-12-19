import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../providers/growth_ai_provider.dart';
import '../../../providers/paperclip_provider.dart';
import '../../../theme/manager_theme.dart';
import '../agents/paperclip_squad_screen.dart';

class GrowthAiCockpitScreen extends StatelessWidget {
  const GrowthAiCockpitScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final aiProvider = Provider.of<GrowthAiProvider>(context);

    return DefaultTabController(
      length: 6,
      child: Scaffold(
        backgroundColor: ManagerTheme.backgroundDark,
        appBar: AppBar(
          backgroundColor: ManagerTheme.surfaceDark,
          elevation: 0,
          title: const Row(
            children: [
              Text('⚡', style: TextStyle(fontSize: 18)),
              SizedBox(width: 8),
              Text(
                'Growth AI OS Cockpit',
                style: TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.bold),
              ),
            ],
          ),
          actions: [
            IconButton(
              icon: const Icon(Icons.refresh_rounded, color: ManagerTheme.brandGold),
              tooltip: 'Refresh Growth Pipeline',
              onPressed: () => aiProvider.refreshAll(),
            ),
          ],
          bottom: const TabBar(
            isScrollable: true,
            tabAlignment: TabAlignment.start,
            indicatorColor: ManagerTheme.brandGold,
            labelColor: ManagerTheme.brandGold,
            unselectedLabelColor: Colors.white60,
            labelStyle: TextStyle(fontWeight: FontWeight.bold, fontSize: 11),
            tabs: [
              Tab(text: 'Traffic & Goals'),
              Tab(text: 'AI Blogs'),
              Tab(text: 'Reels Studio'),
              Tab(text: 'Festivals'),
              Tab(text: 'Ad Pixels'),
              Tab(text: 'Google Suite'),
            ],
          ),
        ),
        body: TabBarView(
          children: [
            _buildGrowthIntelligenceTab(context, aiProvider),
            _buildBlogsTab(context, aiProvider),
            _buildReelsTab(context, aiProvider),
            _buildFestivalsTab(context, aiProvider),
            _buildTelemetryTab(aiProvider),
            _buildGoogleSuiteTab(context, aiProvider),
          ],
        ),
      ),
    );
  }

  Widget _buildBlogsTab(BuildContext context, GrowthAiProvider provider) {
    if (provider.isLoading && provider.blogs.isEmpty) {
      return const Center(child: CircularProgressIndicator(color: ManagerTheme.brandGold));
    }

    return ListView(
      padding: const EdgeInsets.all(14),
      children: [
        Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: ManagerTheme.surfaceDark,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: Colors.white10),
          ),
          child: Row(
            children: [
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: ManagerTheme.brandGold.withValues(alpha: 0.15),
                  shape: BoxShape.circle,
                ),
                child: const Icon(Icons.auto_stories_rounded, color: ManagerTheme.brandGold, size: 20),
              ),
              const SizedBox(width: 12),
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Autonomous AI Devotional Blogging',
                      style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 13),
                    ),
                    Text(
                      'Auto-drafted 3-6 articles daily via DeepSeek & OmniRoute',
                      style: TextStyle(color: Colors.white60, fontSize: 11),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        if (provider.blogs.isEmpty)
          _buildEmptyCard(provider.sourceErrors['blogs'] ?? 'No blogs available.')
        else
          ...provider.blogs.map((b) {
            final isPublished = b['is_active'] == true || b['status'] == 'published';
            final slug = (b['slug'] ?? b['keyword'] ?? 'vedic-article').toString();
            final title = (b['title'] ?? 'Sacred Vedic Puja Guide').toString();
            final author = (b['author'] ?? 'Online Puja Editorial').toString();
            final views = b['views']?.toString() ?? '0';
            final createdAt = (b['created_at'] ?? 'Recent').toString();

            return Container(
              margin: const EdgeInsets.only(bottom: 12),
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: ManagerTheme.surfaceDark,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(
                  color: isPublished
                      ? const Color(0xFF25D366).withValues(alpha: 0.3)
                      : Colors.white10,
                ),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Flexible(
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                          decoration: BoxDecoration(color: Colors.white10, borderRadius: BorderRadius.circular(4)),
                          child: Text(
                            '/$slug',
                            style: const TextStyle(
                              color: ManagerTheme.brandGold,
                              fontSize: 10,
                              fontWeight: FontWeight.bold,
                            ),
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Text(
                        isPublished ? 'LIVE ON WEB' : 'DRAFT READY',
                        style: TextStyle(
                          color: isPublished ? const Color(0xFF25D366) : Colors.amber,
                          fontSize: 9,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Text(
                    title,
                    style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 13),
                  ),
                  const SizedBox(height: 4),
                  Text('By $author · Published: $createdAt', style: const TextStyle(color: Colors.white60, fontSize: 11)),
                  const SizedBox(height: 10),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text('👁️ $views Devotee Reads', style: const TextStyle(color: Colors.white38, fontSize: 10)),
                      if (!isPublished)
                        ElevatedButton(
                          style: ElevatedButton.styleFrom(
                            backgroundColor: ManagerTheme.brandGold,
                            foregroundColor: Colors.black,
                            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                          ),
                          child: const Text('Set Live', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 11)),
                          onPressed: () async {
                            final ok = await provider.publishBlog(b['id']);
                            if (context.mounted) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(content: Text(ok ? 'Blog visibility updated.' : 'Could not update blog visibility.')),
                              );
                            }
                          },
                        ),
                    ],
                  ),
                ],
              ),
            );
          }),
      ],
    );
  }

  Widget _buildReelsTab(BuildContext context, GrowthAiProvider provider) {
    if (provider.isLoading && provider.reels.isEmpty) {
      return const Center(child: CircularProgressIndicator(color: ManagerTheme.brandGold));
    }

    return ListView(
      padding: const EdgeInsets.all(14),
      children: [
        Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: ManagerTheme.surfaceDark,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: Colors.white10),
          ),
          child: const Row(
            children: [
              Icon(Icons.video_library_rounded, color: Color(0xFFE11D48), size: 24),
              SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      '9:16 Video Reels & Social Hub',
                      style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 13),
                    ),
                    Text('Synced from Growth AI OS Social Pipeline', style: TextStyle(color: Colors.white60, fontSize: 11)),
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        if (provider.reels.isEmpty)
          _buildEmptyCard(provider.sourceErrors['reels'] ?? 'No social posts queued yet.')
        else
          ...provider.reels.map((r) {
            final isPublished = r['status'] == 'published';
            final platform = (r['platform'] ?? 'Instagram').toString().toUpperCase();
            final caption = (r['caption'] ?? r['title'] ?? 'Devotional Social Post').toString();

            return Container(
              margin: const EdgeInsets.only(bottom: 12),
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: ManagerTheme.surfaceDark,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(
                  color: isPublished
                      ? const Color(0xFF25D366).withValues(alpha: 0.3)
                      : Colors.white10,
                ),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        platform,
                        style: TextStyle(
                          color: platform.contains('INSTA') ? const Color(0xFFE11D48) : const Color(0xFF1877F2),
                          fontWeight: FontWeight.bold,
                          fontSize: 11,
                          fontFamily: 'monospace',
                        ),
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                        decoration: BoxDecoration(
                          color: isPublished
                              ? const Color(0xFF25D366).withValues(alpha: 0.15)
                              : Colors.amber.withValues(alpha: 0.15),
                          borderRadius: BorderRadius.circular(6),
                        ),
                        child: Text(
                          isPublished ? 'PUBLISHED' : 'QUEUED',
                          style: TextStyle(
                            color: isPublished ? const Color(0xFF25D366) : Colors.amber,
                            fontSize: 10,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Text(
                    caption,
                    style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 13),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 6),
                  Container(
                    height: 100,
                    width: double.infinity,
                    decoration: BoxDecoration(
                      color: const Color(0xFF0B141A),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: Colors.white10),
                    ),
                    child: Center(
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(
                            platform.contains('INSTA') ? Icons.camera_alt_rounded : Icons.facebook_rounded,
                            color: ManagerTheme.brandGold,
                            size: 28,
                          ),
                          const SizedBox(height: 6),
                          Text(
                            'Scheduled: ${r['scheduled_at'] ?? "Auto-Publish"}',
                            style: const TextStyle(color: Colors.white60, fontSize: 11),
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 10),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        '${r['likes'] ?? 0} Likes · ${r['views'] ?? 0} Views',
                        style: const TextStyle(color: Colors.white38, fontSize: 10),
                      ),
                      if (!isPublished)
                        ElevatedButton.icon(
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFFE11D48),
                            foregroundColor: Colors.white,
                            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                          ),
                          icon: const Icon(Icons.share, size: 14),
                          label: const Text('Publish Now', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 11)),
                          onPressed: () async {
                            final ok = await provider.publishReelToSocial(r['id']);
                            if (context.mounted) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(content: Text(ok ? 'Post published to social network.' : 'Post could not be published.')),
                              );
                            }
                          },
                        ),
                    ],
                  ),
                ],
              ),
            );
          }),
      ],
    );
  }

  Widget _buildFestivalsTab(BuildContext context, GrowthAiProvider provider) {
    if (provider.isLoading && provider.festivals.isEmpty) {
      return const Center(child: CircularProgressIndicator(color: ManagerTheme.brandGold));
    }

    return ListView(
      padding: const EdgeInsets.all(14),
      children: [
        if (provider.festivals.isEmpty)
          _buildEmptyCard(provider.sourceErrors['festivals'] ?? 'No upcoming festivals scheduled.')
        else
          ...provider.festivals.map((f) => Container(
                margin: const EdgeInsets.only(bottom: 14),
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  gradient: const LinearGradient(colors: [Color(0xFF1E293B), Color(0xFF0F172A)]),
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: ManagerTheme.brandGold.withValues(alpha: 0.3)),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                          decoration: BoxDecoration(
                            color: ManagerTheme.brandGold.withValues(alpha: 0.2),
                            borderRadius: BorderRadius.circular(6),
                          ),
                          child: Text(
                            '⏳ ${f['days_left'] ?? "UPCOMING"} DAYS TO GO',
                            style: const TextStyle(
                              color: ManagerTheme.brandGold,
                              fontWeight: FontWeight.bold,
                              fontSize: 10,
                            ),
                          ),
                        ),
                        Text(
                          'Date: ${f['formatted_date'] ?? f['date'] ?? ""}',
                          style: const TextStyle(color: Colors.white70, fontSize: 11),
                        ),
                      ],
                    ),
                    const SizedBox(height: 10),
                    Text(
                      f['name']?.toString() ?? 'Sacred Vedic Festival',
                      style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 16),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      'Deity: ${f['deity'] ?? "Vedic Devata"}',
                      style: const TextStyle(color: Colors.white70, fontSize: 12),
                    ),
                    const SizedBox(height: 4),
                    const Text(
                      'Preview copy before planning a broadcast. No delivery or audience count is shown here.',
                      style: TextStyle(color: Colors.white54, fontSize: 10),
                    ),
                    const SizedBox(height: 14),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton.icon(
                        style: ElevatedButton.styleFrom(
                          backgroundColor: ManagerTheme.brandGold,
                          foregroundColor: Colors.black,
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                        ),
                        icon: const Icon(Icons.rocket_launch_rounded, size: 16),
                        label: const Text(
                          'Preview Campaign Copy',
                          style: TextStyle(fontWeight: FontWeight.bold, fontSize: 12),
                        ),
                        onPressed: () async {
                          final res = await provider.previewFestivalCampaign(f['id']);
                          if (!context.mounted) return;
                          if (res['success'] != true) {
                            ScaffoldMessenger.of(context).showSnackBar(
                              SnackBar(
                                content: Text((res['message'] ?? 'Campaign preview could not be loaded.').toString()),
                                backgroundColor: const Color(0xFFB91C1C),
                              ),
                            );
                            return;
                          }
                          final data = res['data'] is Map ? res['data'] as Map : const {};
                          final preview = data['preview'] is Map ? data['preview'] as Map : const {};
                          final push = preview['push_notification'] is Map ? preview['push_notification'] as Map : const {};
                          final pushBody = push['body'] is Map
                              ? ((push['body'] as Map)['description'] ?? '').toString()
                              : (push['body'] ?? '').toString();
                          await showDialog<void>(
                            context: context,
                            builder: (dialogContext) => AlertDialog(
                              title: Text((data['festival'] is Map ? (data['festival'] as Map)['name'] : f['name']).toString()),
                              content: SingleChildScrollView(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    const Text('Preview only. Nothing has been sent.', style: TextStyle(fontWeight: FontWeight.bold)),
                                    const SizedBox(height: 12),
                                    Text('WhatsApp\n${preview['whatsapp_copy'] ?? 'No WhatsApp copy returned.'}'),
                                    const SizedBox(height: 12),
                                    Text('Email subject\n${preview['email_subject'] ?? 'No email subject returned.'}'),
                                    const SizedBox(height: 12),
                                    Text('Push notification\n${push['title'] ?? 'No push title returned.'}\n$pushBody'),
                                  ],
                                ),
                              ),
                              actions: [TextButton(onPressed: () => Navigator.pop(dialogContext), child: const Text('Close'))],
                            ),
                          );
                        },
                      ),
                    ),
                  ],
                ),
              )),
      ],
    );
  }

  Widget _buildTelemetryTab(GrowthAiProvider provider) {
    final t = provider.trackingTelemetry;
    final metaPixel = (t['meta_pixel'] is Map) ? t['meta_pixel'] as Map : {};
    final metaCapi = (t['meta_capi'] is Map) ? t['meta_capi'] as Map : {};
    final ga4 = (t['ga4'] is Map) ? t['ga4'] as Map : {};
    final googleAds = (t['google_ads'] is Map) ? t['google_ads'] as Map : {};
    final brevo = (t['brevo'] is Map) ? t['brevo'] as Map : {};
    final whatsapp = (t['whatsapp'] is Map) ? t['whatsapp'] as Map : {};

    return ListView(
      padding: const EdgeInsets.all(14),
      children: [
        _telemetryCard(
          'Meta Pixel (Facebook)',
          'Live event verification is not connected.',
          'Status: ${(metaPixel['status'] ?? "not_checked").toString().replaceAll('_', ' ').toUpperCase()}',
          const Color(0xFF1877F2),
        ),
        _telemetryCard(
          'Meta Conversions API (CAPI)',
          'Live event verification is not connected.',
          'Status: ${(metaCapi['status'] ?? "not_checked").toString().replaceAll('_', ' ').toUpperCase()}',
          const Color(0xFF065F46),
        ),
        _telemetryCard(
          'Google Analytics 4',
          'Live Analytics reporting is not connected to this screen.',
          'Status: ${(ga4['status'] ?? "not_checked").toString().replaceAll('_', ' ').toUpperCase()}',
          const Color(0xFFF59E0B),
        ),
        _telemetryCard(
          'Google Ads conversions',
          'Conversion diagnostics are not connected to this screen.',
          'Status: ${(googleAds['status'] ?? "not_checked").toString().replaceAll('_', ' ').toUpperCase()}',
          const Color(0xFF4285F4),
        ),
        _telemetryCard(
          'Brevo Email Engine (v3)',
          'Sender identity is not loaded by this screen.',
          'Status: ${(brevo['status'] ?? "not_checked").toString().replaceAll('_', ' ').toUpperCase()}',
          const Color(0xFF2563EB),
        ),
        _telemetryCard(
          'Evolution WhatsApp Gateway',
          'Instance: ${whatsapp['instance'] ?? "onlinepuja"} (wa.vmstudio.digital)',
          'Status: ${(whatsapp['status'] ?? "checking").toString().replaceAll('_', ' ').toUpperCase()}',
          const Color(0xFF25D366),
        ),
      ],
    );
  }

  Widget _buildGoogleSuiteTab(BuildContext context, GrowthAiProvider provider) {
    final paperclip = context.watch<PaperclipProvider>();
    final paperclipLastSync = paperclip.lastSyncedAt == null
        ? null
        : TimeOfDay.fromDateTime(paperclip.lastSyncedAt!.toLocal()).format(context);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (context.mounted) context.read<PaperclipProvider>().ensureLoaded();
    });
    final status = provider.googleSuiteStatus;
    final connections = (status?['connections'] is List)
        ? (status!['connections'] as List).whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList()
        : <Map<String, dynamic>>[];
    final labels = <String, String>{
      'google_ads': 'Google Ads', 'ga4': 'Google Analytics 4', 'search_console': 'Search Console',
      'drive': 'Google Drive', 'gmail': 'Gmail',
    };
    final scopes = <String, String>{
      'google_ads': 'Campaign performance reporting', 'ga4': 'Sessions, users and key events',
      'search_console': 'Queries, clicks and impressions', 'drive': 'App-created or user-selected files',
      'gmail': 'Read-only email metadata; no message bodies',
    };
    return RefreshIndicator(
      color: ManagerTheme.brandGold,
      onRefresh: () async {
        await Future.wait([provider.fetchGoogleSuite(), paperclip.refreshAll()]);
      },
      child: ListView(
        padding: const EdgeInsets.all(14),
        children: [
          Container(
            margin: const EdgeInsets.only(bottom: 12), padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(color: ManagerTheme.surfaceDark, borderRadius: BorderRadius.circular(14), border: Border.all(color: const Color(0xFF8B5CF6).withValues(alpha: .4))),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    const Icon(Icons.hub_rounded, color: Color(0xFFA78BFA), size: 18),
                    const SizedBox(width: 8),
                    const Expanded(
                      child: Text('Paperclip Growth Agents', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 13)),
                    ),
                    IconButton(
                      onPressed: paperclip.refreshAll,
                      icon: const Icon(Icons.refresh_rounded, size: 18, color: Colors.white70),
                      tooltip: 'Refresh Paperclip data',
                    ),
                  ],
                ),
                if (paperclip.overview == null)
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          paperclip.errorMessage ?? 'Connecting to the OnlinePuja Paperclip workspace…',
                          style: TextStyle(color: paperclip.errorMessage == null ? Colors.white60 : Colors.orangeAccent, fontSize: 11),
                        ),
                      ),
                      if (paperclip.errorMessage != null)
                        TextButton(onPressed: paperclip.refreshAll, child: const Text('Retry')),
                    ],
                  )
                else ...[
                  Wrap(spacing: 18, runSpacing: 10, children: [
                    _googleMetric('Agents', '${paperclip.overview!.metrics.totalAgents}'),
                    _googleMetric('Active missions', '${paperclip.overview!.metrics.activeMissions}'),
                    _googleMetric('Blocked missions', '${paperclip.overview!.metrics.blockedMissions}'),
                    _googleMetric('Completed missions', '${paperclip.overview!.metrics.completedMissions}'),
                  ]),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      Icon(
                        paperclip.errorMessage == null ? Icons.check_circle_rounded : Icons.warning_rounded,
                        size: 14,
                        color: paperclip.errorMessage == null ? const Color(0xFF47D7A2) : Colors.orangeAccent,
                      ),
                      const SizedBox(width: 6),
                      Expanded(
                        child: Text(
                          paperclip.errorMessage ?? (paperclipLastSync == null ? 'Connected to Paperclip' : 'Synced at $paperclipLastSync'),
                          style: const TextStyle(color: Colors.white60, fontSize: 10),
                        ),
                      ),
                      TextButton.icon(
                        onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const PaperclipSquadScreen())),
                        icon: const Icon(Icons.open_in_new_rounded, size: 14),
                        label: const Text('Agent operations'),
                        style: TextButton.styleFrom(foregroundColor: const Color(0xFFA78BFA)),
                      ),
                    ],
                  ),
                ],
              ],
            ),
          ),
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(color: ManagerTheme.surfaceDark, borderRadius: BorderRadius.circular(16), border: Border.all(color: ManagerTheme.brandGold.withValues(alpha: .35))),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              const Text('Google Growth Suite', style: TextStyle(color: Colors.white, fontSize: 17, fontWeight: FontWeight.bold)),
              const SizedBox(height: 6),
              Text('Connect ${status?['required_account'] ?? 'astroinsights.guru@gmail.com'}. Tokens stay server-side and encrypted. Google Ads campaign changes are not enabled from this reporting screen.', style: const TextStyle(color: Colors.white70, fontSize: 12, height: 1.45)),
              const SizedBox(height: 10),
              Text(status?['configured'] == true ? 'OAuth client configured' : 'Setup required: add OAuth client ID and secret in the encrypted server vault.', style: TextStyle(color: status?['configured'] == true ? const Color(0xFF47D7A2) : Colors.orangeAccent, fontSize: 11, fontWeight: FontWeight.w600)),
            ]),
          ),
          const SizedBox(height: 12),
          if (provider.googleLoading && status == null) const LinearProgressIndicator(color: ManagerTheme.brandGold),
          ...labels.entries.map((entry) {
            final matches = connections.where((c) => c['provider'] == entry.key);
            final connection = matches.isEmpty ? null : matches.first;
            final isConnected = connection?['connected'] == true;
            return Container(
              margin: const EdgeInsets.only(bottom: 9), padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 12),
              decoration: BoxDecoration(color: ManagerTheme.surfaceDark, borderRadius: BorderRadius.circular(13), border: Border.all(color: isConnected ? const Color(0xFF16886C) : Colors.white10)),
              child: Row(children: [
                Icon(isConnected ? Icons.check_circle_rounded : Icons.link_rounded, color: isConnected ? const Color(0xFF47D7A2) : ManagerTheme.brandGold, size: 21),
                const SizedBox(width: 10),
                Expanded(child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text(entry.value, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 13)),
                  Text(isConnected ? '${connection?['email'] ?? ''} · ${scopes[entry.key]}' : scopes[entry.key]!, style: const TextStyle(color: Colors.white60, fontSize: 10)),
                ])),
                TextButton(onPressed: status?['configured'] == true ? () async {
                  final result = await provider.connectGoogleProvider(entry.key);
                  final link = Uri.tryParse(result['authorization_url']?.toString() ?? '');
                  if (result['success'] == true && link != null && await canLaunchUrl(link)) {
                    await launchUrl(link, mode: LaunchMode.externalApplication);
                  } else if (context.mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(result['message']?.toString() ?? 'Could not open Google authorization.')));
                  }
                } : null, child: Text(isConnected ? 'Reconnect' : 'Connect', style: const TextStyle(color: ManagerTheme.brandGold, fontSize: 11))),
              ]),
            );
          }),
          const SizedBox(height: 6),
          _buildGoogleAdsReport(provider),
          _buildGoogleReadReport('GA4 traffic channels', provider.ga4Report, 'report'),
          _buildGoogleReadReport('Search Console query report', provider.gscReport, 'rows'),
          const Padding(padding: EdgeInsets.fromLTRB(4, 0, 4, 12), child: Text('Drive and Gmail are connection-only at this stage; no Drive files or mailbox messages are read here. Gmail may require Google OAuth verification.', style: TextStyle(color: Colors.white54, fontSize: 10, height: 1.4))),
        ],
      ),
    );
  }

  Widget _buildGoogleAdsReport(GrowthAiProvider provider) {
    final report = provider.googleAdsReport;
    final totals = report?['totals'] is Map ? Map<String, dynamic>.from(report!['totals']) : <String, dynamic>{};
    final campaigns = report?['campaigns'] is List ? (report!['campaigns'] as List).whereType<Map>().toList() : <Map>[];
    String money(dynamic value) => '${report?['currency'] ?? 'INR'} ${((value is num) ? value : num.tryParse(value?.toString() ?? '') ?? 0).toStringAsFixed(0)}';
    final spend = (totals['cost'] is num) ? totals['cost'] as num : 0;
    final conversions = (totals['conversions'] is num) ? totals['conversions'] as num : 0;
    final impressions = (totals['impressions'] is num) ? totals['impressions'] as num : 0;
    final ctr = (totals['ctr'] is num) ? totals['ctr'] as num : 0;
    final reviewFlags = <String>[];
    if (spend > 0 && conversions <= 0) reviewFlags.add('Spend is recorded but no conversions are attributed. Check the Ads conversion action and lead tracking before changing budgets.');
    if (impressions >= 1000 && ctr < .01) reviewFlags.add('CTR is below 1% after 1,000+ impressions. Review search terms, ad relevance, and landing-page alignment.');
    return Container(
      margin: const EdgeInsets.only(bottom: 12), padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(color: ManagerTheme.surfaceDark, borderRadius: BorderRadius.circular(14), border: Border.all(color: const Color(0xFF4285F4).withValues(alpha: .4))),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        const Text('Google Ads · Last 30 days', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 14)),
        const SizedBox(height: 10),
        if (report == null) const Text('Connect Google Ads and configure the Ads customer ID plus developer token to load live campaign data.', style: TextStyle(color: Colors.white60, fontSize: 11))
        else if (report['success'] != true) Text(report['message']?.toString() ?? 'Google Ads report is unavailable.', style: const TextStyle(color: Colors.orangeAccent, fontSize: 11))
        else ...[
          Wrap(spacing: 14, runSpacing: 8, children: [
            _googleMetric('Spend', money(totals['cost'])), _googleMetric('Clicks', '${totals['clicks'] ?? 0}'),
            _googleMetric('Conversions', '${totals['conversions'] ?? 0}'), _googleMetric('Impressions', '${totals['impressions'] ?? 0}'),
          ]),
          const Divider(color: Colors.white12, height: 22),
          if (campaigns.isEmpty) const Text('No campaign rows for this period.', style: TextStyle(color: Colors.white60, fontSize: 11)),
          ...campaigns.take(5).map((item) => Padding(padding: const EdgeInsets.symmetric(vertical: 4), child: Row(children: [Expanded(child: Text(item['name']?.toString() ?? 'Campaign', style: const TextStyle(color: Colors.white70, fontSize: 11))), Text(money(item['cost']), style: const TextStyle(color: ManagerTheme.brandGold, fontWeight: FontWeight.w600, fontSize: 11))]))),
          if (reviewFlags.isNotEmpty) ...[
            const Divider(color: Colors.white12, height: 22),
            const Text('Review flags · rules-based', style: TextStyle(color: Colors.orangeAccent, fontWeight: FontWeight.bold, fontSize: 11)),
            ...reviewFlags.map((flag) => Padding(padding: const EdgeInsets.only(top: 6), child: Text('• $flag', style: const TextStyle(color: Colors.white70, fontSize: 10, height: 1.4)))),
          ],
          const SizedBox(height: 8),
          OutlinedButton.icon(
            onPressed: provider.isGeneratingAdsReview ? null : () => provider.generateGoogleAdsReview(),
            icon: provider.isGeneratingAdsReview ? const SizedBox(width: 14, height: 14, child: CircularProgressIndicator(strokeWidth: 2, color: ManagerTheme.brandGold)) : const Icon(Icons.auto_awesome_rounded, size: 16),
            label: Text(provider.isGeneratingAdsReview ? 'Preparing evidence-based review…' : 'Generate AI optimization review'),
            style: OutlinedButton.styleFrom(foregroundColor: ManagerTheme.brandGold, side: BorderSide(color: ManagerTheme.brandGold.withValues(alpha: .5))),
          ),
          if (provider.googleAdsReview != null) ...[
            const SizedBox(height: 10),
            Container(width: double.infinity, padding: const EdgeInsets.all(11), decoration: BoxDecoration(color: const Color(0xFF111C30), borderRadius: BorderRadius.circular(10)),
              child: provider.googleAdsReview!['success'] == true
                  ? SelectableText(provider.googleAdsReview!['recommendations']?.toString() ?? '', style: const TextStyle(color: Colors.white70, fontSize: 11, height: 1.5))
                  : Text(provider.googleAdsReview!['message']?.toString() ?? 'AI review unavailable.', style: const TextStyle(color: Colors.orangeAccent, fontSize: 11)),
            ),
            const Padding(padding: EdgeInsets.only(top: 6), child: Text('Advisory only · this did not change your Google Ads account.', style: TextStyle(color: Colors.white38, fontSize: 9))),
          ],
        ],
      ]),
    );
  }

  Widget _googleMetric(String label, String value) => SizedBox(width: 135, child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [Text(value, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 15)), Text(label, style: const TextStyle(color: Colors.white54, fontSize: 10))]));

  Widget _buildGoogleReadReport(String title, Map<String, dynamic>? report, String dataKey) {
    final data = report?[dataKey];
    final rows = dataKey == 'report' && data is Map
        ? ((data['rows'] is List) ? (data['rows'] as List).whereType<Map>().toList() : <Map>[])
        : (data is List ? data.whereType<Map>().toList() : <Map>[]);
    final metricColumns = dataKey == 'report' && data is Map && data['metricHeaders'] is List
        ? (data['metricHeaders'] as List).map((e) => (e as Map)['name']?.toString() ?? '').toList()
        : <String>[];
    String number(dynamic value) => (double.tryParse(value?.toString() ?? '') ?? 0).toStringAsFixed(0);
    return Container(margin: const EdgeInsets.only(bottom: 12), padding: const EdgeInsets.all(14), decoration: BoxDecoration(color: ManagerTheme.surfaceDark, borderRadius: BorderRadius.circular(14), border: Border.all(color: Colors.white10)), child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Text(title, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 13)), const SizedBox(height: 6),
      if (report == null) const Text('Connect this Google product to see its report.', style: TextStyle(color: Colors.white54, fontSize: 11))
      else if (report['success'] != true) Text(report['message']?.toString() ?? 'Report unavailable.', style: const TextStyle(color: Colors.orangeAccent, fontSize: 11))
      else if (rows.isEmpty) const Text('Connected; the Google API returned no rows for this period.', style: TextStyle(color: Colors.white54, fontSize: 11))
      else if (dataKey == 'rows') ...[
        Text('${rows.length} queries · ${report['start_date'] ?? ''} to ${report['end_date'] ?? ''}', style: const TextStyle(color: Colors.white54, fontSize: 10)),
        const SizedBox(height: 6),
        ...rows.take(5).map((row) => Padding(padding: const EdgeInsets.symmetric(vertical: 4), child: Row(children: [Expanded(child: Text((row['keys'] is List && (row['keys'] as List).isNotEmpty) ? (row['keys'] as List).first.toString() : '(query unavailable)', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(color: Colors.white70, fontSize: 10))), Text('${number(row['clicks'])} clicks · ${number(row['impressions'])} imp.', style: const TextStyle(color: Colors.white54, fontSize: 9))]))),
      ] else ...[
        Text('${rows.length} channel rows · last 30 days', style: const TextStyle(color: Colors.white54, fontSize: 10)),
        const SizedBox(height: 6),
        ...rows.take(5).map((row) {
          final dims = row['dimensionValues'] is List ? row['dimensionValues'] as List : [];
          final vals = row['metricValues'] is List ? row['metricValues'] as List : [];
          final channel = dims.isNotEmpty ? (dims.first as Map)['value']?.toString() ?? 'Channel' : 'Channel';
          final metrics = <String>[];
          for (var i = 0; i < vals.length && i < metricColumns.length; i++) {
            final value = (vals[i] as Map)['value'];
            metrics.add('${metricColumns[i]} ${number(value)}');
          }
          return Padding(
            padding: const EdgeInsets.symmetric(vertical: 4),
            child: Row(children: [
              Expanded(child: Text(channel, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(color: Colors.white70, fontSize: 10))),
              Flexible(child: Text(metrics.take(3).join(' · '), textAlign: TextAlign.right, style: const TextStyle(color: Colors.white54, fontSize: 9))),
            ]),
          );
        }),
      ],
    ]));
  }

  Widget _buildEmptyCard(String message) {
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 30, horizontal: 16),
      decoration: BoxDecoration(
        color: ManagerTheme.surfaceDark,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.white10),
      ),
      child: Center(
        child: Text(message, style: const TextStyle(color: Colors.white54, fontSize: 12)),
      ),
    );
  }

  Widget _telemetryCard(String title, String subtitle, String status, Color accent) {
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: ManagerTheme.surfaceDark,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: accent.withValues(alpha: 0.3)),
      ),
      child: Row(
        children: [
          Container(
            width: 10,
            height: 10,
            decoration: BoxDecoration(color: accent, shape: BoxShape.circle),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 13)),
                Text(subtitle, style: const TextStyle(color: Colors.white60, fontSize: 11)),
                Text(status, style: TextStyle(color: accent, fontSize: 10, fontWeight: FontWeight.bold)),
              ],
            ),
          ),
          Icon(
            status.toLowerCase().contains('connected') ? Icons.check_circle_rounded : Icons.info_outline_rounded,
            color: status.toLowerCase().contains('connected') ? const Color(0xFF25D366) : Colors.white38,
            size: 18,
          ),
        ],
      ),
    );
  }

  Widget _buildGrowthIntelligenceTab(BuildContext context, GrowthAiProvider provider) {
    final forecast = provider.trafficForecast;
    final goals = provider.goalStatus;
    final kw = provider.keywordIntel;

    if (provider.isLoading && forecast == null && goals == null) {
      return const Center(child: CircularProgressIndicator(color: ManagerTheme.brandGold));
    }

    final baselineSessions = forecast?['baseline_daily_sessions'] ?? 0;
    final baselineViews = forecast?['baseline_daily_pageviews'] ?? 0;
    final strikingKw = forecast?['striking_distance_keywords_count'] ??
        (kw?['summary']?['striking_distance_count'] ?? 0);
    final totalKw = kw?['summary']?['total_keywords'] ?? 0;
    final horizonDays = forecast?['horizon_days'] ?? 60;

    final audits = (goals?['audits'] is List) ? goals!['audits'] as List : const [];
    final projections = (forecast?['projections'] is Map)
        ? forecast!['projections'] as Map
        : const {};
    final levers = (forecast?['levers_to_hit_aggressive'] is List)
        ? forecast!['levers_to_hit_aggressive'] as List
        : const [];
    final clusters = (kw?['summary']?['clusters'] is List)
        ? kw!['summary']!['clusters'] as List
        : const [];

    return RefreshIndicator(
      color: ManagerTheme.brandGold,
      onRefresh: provider.fetchGrowthIntelligence,
      child: ListView(
        padding: const EdgeInsets.all(14),
        children: [
          // First-party traffic forecast baseline (not GA4)
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              gradient: LinearGradient(
                colors: [
                  ManagerTheme.surfaceDark,
                  ManagerTheme.brandGold.withValues(alpha: 0.08),
                ],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: ManagerTheme.brandGold.withValues(alpha: 0.35)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    const Icon(Icons.trending_up_rounded, color: ManagerTheme.brandGold, size: 18),
                    const SizedBox(width: 8),
                    const Expanded(
                      child: Text(
                        'Traffic projections from the site tracker',
                        style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 14),
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                      decoration: BoxDecoration(
                        color: const Color(0xFF25D366).withValues(alpha: 0.16),
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: const Text(
                        'MODELED',
                        style: TextStyle(color: ManagerTheme.brandGold, fontSize: 10, fontWeight: FontWeight.bold),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    _metricPill('Baseline sessions/day', _fmtCompact(baselineSessions), const Color(0xFF38BDF8)),
                    const SizedBox(width: 8),
                    _metricPill('Baseline pageviews/day', _fmtCompact(baselineViews), ManagerTheme.brandGold),
                    const SizedBox(width: 8),
                    _metricPill('Keyword candidates', '${_fmtCompact(strikingKw)} / ${_fmtCompact(totalKw)}', const Color(0xFF34D399)),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          const Text(
            'Forecasts are modeled estimates based on first-party traffic and keyword heuristics; they are not live GA4 reports or guaranteed outcomes.',
            style: TextStyle(color: Colors.white38, fontSize: 10, height: 1.35),
          ),
          const SizedBox(height: 14),

          // Goal Reporting & Remediation
          if (audits.isNotEmpty) ...[
            const Text(
              '60-DAY GOAL REPORTING',
              style: TextStyle(color: Colors.white60, fontSize: 11, fontWeight: FontWeight.bold, letterSpacing: 0.8),
            ),
            const SizedBox(height: 8),
            ...audits.whereType<Map>().map((a) => _buildGoalAuditCard(context, provider, a)),
            const SizedBox(height: 14),
          ],

          // Traffic Projection Scenarios
          if (projections.isNotEmpty) ...[
            Text(
              '$horizonDays-DAY TRAFFIC PROJECTIONS',
              style: const TextStyle(color: Colors.white60, fontSize: 11, fontWeight: FontWeight.bold, letterSpacing: 0.8),
            ),
            const SizedBox(height: 8),
            if (projections['conservative'] is Map)
              _buildProjectionCard('Conservative Pace', projections['conservative'] as Map, const Color(0xFF60A5FA)),
            if (projections['expected'] is Map)
              _buildProjectionCard('Expected Growth', projections['expected'] as Map, ManagerTheme.brandGold),
            if (projections['aggressive'] is Map)
              _buildProjectionCard('Aggressive Scale', projections['aggressive'] as Map, const Color(0xFF25D366)),
            const SizedBox(height: 14),
          ],

          // Keyword Clusters
          if (clusters.isNotEmpty) ...[
            const Text(
              'TOP VEDIC SEO CLUSTERS',
              style: TextStyle(color: Colors.white60, fontSize: 11, fontWeight: FontWeight.bold, letterSpacing: 0.8),
            ),
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: clusters.take(8).whereType<Map>().map((c) {
                return Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                  decoration: BoxDecoration(
                    color: ManagerTheme.surfaceDark,
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(color: Colors.white12),
                  ),
                  child: Text(
                    '${c['cluster']} (${c['count']})',
                    style: const TextStyle(color: Colors.white70, fontSize: 11, fontWeight: FontWeight.w600),
                  ),
                );
              }).toList(),
            ),
            const SizedBox(height: 14),
          ],

          // Actionable Growth Levers
          if (levers.isNotEmpty) ...[
            const Text(
              'HIGH-LEVERAGE GROWTH ACTIONS',
              style: TextStyle(color: Colors.white60, fontSize: 11, fontWeight: FontWeight.bold, letterSpacing: 0.8),
            ),
            const SizedBox(height: 8),
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: ManagerTheme.surfaceDark,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: Colors.white10),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: levers.map((l) => Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Icon(Icons.bolt_rounded, color: ManagerTheme.brandGold, size: 15),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(l.toString(), style: const TextStyle(color: Colors.white70, fontSize: 12, height: 1.35)),
                      ),
                    ],
                  ),
                )).toList(),
              ),
            ),
          ],

          if (forecast == null && goals == null)
            _buildEmptyCard(provider.sourceErrors['growth'] ?? 'Pull down to load traffic projections and goal reports.'),
        ],
      ),
    );
  }

  Widget _metricPill(String label, String value, Color accent) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 8),
        decoration: BoxDecoration(
          color: ManagerTheme.backgroundDark,
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: accent.withValues(alpha: 0.25)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(value, style: TextStyle(color: accent, fontWeight: FontWeight.bold, fontSize: 15)),
            const SizedBox(height: 2),
            Text(label, style: const TextStyle(color: Colors.white60, fontSize: 10)),
          ],
        ),
      ),
    );
  }

  Widget _buildGoalAuditCard(BuildContext context, GrowthAiProvider provider, Map audit) {
    final title = (audit['title'] ?? 'Growth Goal').toString();
    final target = (audit['target'] is num) ? (audit['target'] as num).toDouble() : 1.0;
    final actual = (audit['actual_cumulative'] is num) ? (audit['actual_cumulative'] as num).toDouble() : 0.0;
    final pace = audit['pace_percentage'] ?? 0;
    final health = (audit['health_status'] ?? 'tracking').toString().toUpperCase();
    final elapsed = audit['days_elapsed'] ?? 0;
    final remaining = audit['days_remaining'] ?? 0;
    final progress = (actual / (target <= 0 ? 1 : target)).clamp(0.0, 1.0);
    final isAhead = health == 'AHEAD' || health == 'ON_TRACK';
    final badgeColor = isAhead ? const Color(0xFF25D366) : const Color(0xFFF59E0B);

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: ManagerTheme.surfaceDark,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: badgeColor.withValues(alpha: 0.35)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(title, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 13)),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: badgeColor.withValues(alpha: 0.16),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Text(
                  '$health · $pace%',
                  style: TextStyle(color: badgeColor, fontSize: 10, fontWeight: FontWeight.bold),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          ClipRRect(
            borderRadius: BorderRadius.circular(6),
            child: LinearProgressIndicator(
              value: progress,
              minHeight: 7,
              backgroundColor: Colors.white10,
              valueColor: AlwaysStoppedAnimation<Color>(badgeColor),
            ),
          ),
          const SizedBox(height: 8),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                '${_fmtCompact(actual)} / ${_fmtCompact(target)} views',
                style: const TextStyle(color: Colors.white70, fontSize: 11, fontWeight: FontWeight.w600),
              ),
              Text(
                'Day $elapsed · $remaining days left',
                style: const TextStyle(color: Colors.white54, fontSize: 11),
              ),
            ],
          ),
          const SizedBox(height: 10),
          SizedBox(
            width: double.infinity,
            child: OutlinedButton.icon(
              style: OutlinedButton.styleFrom(
                side: BorderSide(color: ManagerTheme.brandGold.withValues(alpha: 0.5)),
                foregroundColor: ManagerTheme.brandGold,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              ),
              onPressed: provider.isTriggeringCatchup
                  ? null
                  : () async {
                      final messenger = ScaffoldMessenger.of(context);
                      final res = await provider.runCatchupRemediation();
                      messenger.showSnackBar(
                        SnackBar(
                          content: Text(
                            res != null
                                ? 'Autonomous growth catchup triggered & goals refreshed.'
                                : 'Could not trigger catchup right now.',
                          ),
                        ),
                      );
                    },
              icon: provider.isTriggeringCatchup
                  ? const SizedBox(
                      width: 14,
                      height: 14,
                      child: CircularProgressIndicator(strokeWidth: 2, color: ManagerTheme.brandGold),
                    )
                  : const Icon(Icons.auto_fix_high_rounded, size: 16),
              label: Text(provider.isTriggeringCatchup ? 'Running Catchup...' : 'Run Autonomous Catchup'),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildProjectionCard(String title, Map data, Color accent) {
    final sessions = _fmtCompact(data['cumulative_visitors'] ?? 0);
    final endingDaily = _fmtCompact(data['ending_daily_traffic'] ?? 0);
    final orders = _fmtCompact(data['projected_puja_orders'] ?? 0);
    final revenue = _fmtCompact(data['projected_gross_revenue'] ?? 0);
    final curve = (data['curve_sample'] is Map) ? data['curve_sample'] as Map : const {};
    final values = curve.values.whereType<num>().map((e) => e.toDouble()).toList();
    final maxVal = values.isEmpty ? 1.0 : values.reduce((a, b) => a > b ? a : b);

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: ManagerTheme.surfaceDark,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: accent.withValues(alpha: 0.28)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(title, style: TextStyle(color: accent, fontWeight: FontWeight.bold, fontSize: 13)),
              Text('$endingDaily/day by D60', style: const TextStyle(color: Colors.white60, fontSize: 11)),
            ],
          ),
          const SizedBox(height: 8),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text('Sessions (modeled): $sessions', style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w600)),
              Text('Orders: $orders', style: const TextStyle(color: Colors.white70, fontSize: 12)),
              Text('Rev: ₹$revenue', style: const TextStyle(color: Color(0xFF34D399), fontSize: 12, fontWeight: FontWeight.bold)),
            ],
          ),
          if (values.isNotEmpty) ...[
            const SizedBox(height: 10),
            SizedBox(
              height: 28,
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: values.map((v) {
                  final h = ((v / (maxVal <= 0 ? 1 : maxVal)) * 24).clamp(4.0, 24.0);
                  return Expanded(
                    child: Container(
                      margin: const EdgeInsets.symmetric(horizontal: 2),
                      height: h,
                      decoration: BoxDecoration(
                        color: accent.withValues(alpha: 0.75),
                        borderRadius: BorderRadius.circular(3),
                      ),
                    ),
                  );
                }).toList(),
              ),
            ),
          ],
        ],
      ),
    );
  }

  String _fmtCompact(dynamic raw) {
    final n = (raw is num) ? raw.toDouble() : double.tryParse(raw?.toString() ?? '0') ?? 0;
    if (n >= 1000000000) return '${(n / 1000000000).toStringAsFixed(1)}B';
    if (n >= 1000000) return '${(n / 1000000).toStringAsFixed(1)}M';
    if (n >= 1000) return '${(n / 1000).toStringAsFixed(1)}K';
    return n.toStringAsFixed(0);
  }
}
