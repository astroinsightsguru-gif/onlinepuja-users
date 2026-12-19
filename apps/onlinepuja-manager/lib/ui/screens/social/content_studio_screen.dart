import 'package:flutter/material.dart';
import 'package:onlinepuja_manager/services/manager_api_service.dart';
import 'package:url_launcher/url_launcher.dart';

class ContentStudioScreen extends StatefulWidget {
  const ContentStudioScreen({super.key});
  @override
  State<ContentStudioScreen> createState() => _ContentStudioScreenState();
}

class _ContentStudioScreenState extends State<ContentStudioScreen> {
  final api = ManagerApiService();
  bool loading = true;
  bool creating = false;
  String? error;
  List<Map<String, dynamic>> drafts = [];
  Map<String, dynamic>? template;

  @override
  void initState() { super.initState(); refresh(); }

  Future<void> refresh() async {
    setState(() { loading = true; error = null; });
    final result = await api.fetchContentStudio();
    if (!mounted) return;
    setState(() {
      loading = false;
      if (result == null || result['success'] != true) {
        error = result?['error']?.toString() ?? 'Content Studio is unavailable. Check your Manager connection.';
      } else {
        drafts = (result['drafts'] as List? ?? []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList();
        template = result['template'] is Map ? Map<String, dynamic>.from(result['template']) : null;
      }
    });
  }

  Future<void> create() async {
    final brief = template;
    if (brief == null || creating) return;
    setState(() => creating = true);
    final result = await api.createContentStudioDraft(brief);
    if (!mounted) return;
    setState(() => creating = false);
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(
      result?['success'] == true ? 'Private storyboard queued for review.' :
      (result?['error']?.toString() ?? 'Could not create draft.'))));
    if (result?['success'] == true) refresh();
  }

  Future<void> openUrl(String url) async {
    final uri = Uri.tryParse(url);
    if (uri == null || uri.scheme != 'https' || uri.host != 'onlinepuja.live') return;
    final ok = await launchUrl(uri, mode: LaunchMode.externalApplication);
    if (!ok && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Could not open the preview. Please retry.')));
    }
  }

  @override
  Widget build(BuildContext context) {
    const gold = Color(0xFFEABB61);
    return RefreshIndicator(
      onRefresh: refresh,
      child: ListView(padding: const EdgeInsets.all(16), children: [
        const Text('Content Studio', style: TextStyle(fontSize: 23, color: Colors.white, fontWeight: FontWeight.bold)),
        const SizedBox(height: 8),
        const Text('Weekly private Reel storyboards, scene previews and editorial review. Publishing requires a separate approved workflow.', style: TextStyle(color: Colors.white70)),
        const SizedBox(height: 14),
        Wrap(spacing: 8, runSpacing: 8, children: [
          FilledButton.icon(onPressed: creating || loading ? null : create,
            icon: const Icon(Icons.add), label: Text(creating ? 'Creating…' : 'Create booking storyboard')),
          OutlinedButton.icon(onPressed: () => openUrl('https://onlinepuja.live/admin/growth-os/video-studio'),
            icon: const Icon(Icons.open_in_browser), label: const Text('Edit with footage')),
          IconButton(onPressed: refresh, icon: const Icon(Icons.refresh, color: gold), tooltip: 'Refresh drafts'),
        ]),
        const SizedBox(height: 12),
        if (loading) const LinearProgressIndicator(color: gold),
        if (error != null) Card(color: const Color(0xFF42262B), child: Padding(padding: const EdgeInsets.all(14),
          child: Text(error!, style: const TextStyle(color: Colors.white)))),
        if (!loading && drafts.isEmpty && error == null) const Padding(padding: EdgeInsets.all(24),
          child: Text('No video drafts yet. Create a booking storyboard or wait for the weekly planner.', style: TextStyle(color: Colors.white70))),
        for (final draft in drafts) Card(color: const Color(0xFF1D2A3D), margin: const EdgeInsets.only(bottom: 12),
          child: Padding(padding: const EdgeInsets.all(16), child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(draft['title']?.toString() ?? 'Untitled', style: const TextStyle(color: Colors.white, fontSize: 17, fontWeight: FontWeight.bold)),
            const SizedBox(height: 6),
            Text('${draft['status']} · ${draft['mode']} · ${draft['duration_seconds'] ?? 'rendering'}s', style: const TextStyle(color: gold)),
            const SizedBox(height: 8),
            if (draft['mode'] == 'storyboard') const Text('Illustrative preview. Add approved ritual footage in Video Studio before final approval.', style: TextStyle(color: Colors.white70)),
            if (draft['status'] == 'approved') const Text('Approved for export. No social post has been scheduled.', style: TextStyle(color: Colors.white70)),
            if (draft['preview_url'] is String) TextButton.icon(onPressed: () => openUrl(draft['preview_url']),
              icon: const Icon(Icons.play_circle_outline), label: const Text('Watch private preview')),
          ]))),
        const SizedBox(height: 16),
        const Text('Long-form YouTube videos', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 18)),
        const SizedBox(height: 6),
        const Text('Use the 16:9 Video tab for sourced episode scripts and scene plans. Rendering and YouTube upload are still being built; drafts are not published.', style: TextStyle(color: Colors.white70)),
      ]),
    );
  }
}
