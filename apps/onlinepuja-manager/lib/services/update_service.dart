import 'dart:convert';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';
import '../providers/language_provider.dart';
import '../theme/manager_theme.dart';

class ManagerUpdateInfo {
  final bool hasUpdate;
  final String version;
  final int buildNumber;
  final String apkUrl;

  const ManagerUpdateInfo({
    required this.hasUpdate,
    required this.version,
    required this.buildNumber,
    required this.apkUrl,
  });

  factory ManagerUpdateInfo.fromJson(Map<String, dynamic> json, int currentBuild) {
    final remoteBuild = int.tryParse(json['build_number']?.toString() ?? '0') ?? 0;
    return ManagerUpdateInfo(
      hasUpdate: remoteBuild > currentBuild,
      version: json['version']?.toString() ?? '1.0.15',
      buildNumber: remoteBuild,
      apkUrl: 'https://onlinepuja.live/manager/onlinepuja-manager.apk',
    );
  }
}

class UpdateService {
  static const int currentBuildNumber = 53;
  static const String currentVersion = '1.0.29';
  static const String versionManifestUrl = 'https://onlinepuja.live/manager/version.json';
  static bool _hasPromptedThisSession = false;

  static Future<ManagerUpdateInfo?> checkForUpdate() async {
    try {
      final cacheBuster = DateTime.now().millisecondsSinceEpoch;
      final res = await http
          .get(Uri.parse('$versionManifestUrl?t=$cacheBuster'))
          .timeout(const Duration(seconds: 8));

      if (res.statusCode == 200) {
        final data = json.decode(utf8.decode(res.bodyBytes));
        if (data is Map<String, dynamic>) {
          return ManagerUpdateInfo.fromJson(data, currentBuildNumber);
        }
      }
    } catch (e) {
      debugPrint('Update check error: $e');
    }
    return null;
  }

  static Future<void> checkOnStartup(BuildContext context) async {
    if (_hasPromptedThisSession || kIsWeb) return;
    _hasPromptedThisSession = true;

    final info = await checkForUpdate();
    if (info != null && info.hasUpdate && context.mounted) {
      showUpdateDialog(context, info);
    }
  }

  static void showUpdateDialog(BuildContext context, ManagerUpdateInfo info) {
    final lang = Provider.of<LanguageProvider>(context, listen: false);
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: const Color(0xFF0F172A),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(18),
          side: BorderSide(color: ManagerTheme.brandGold.withValues(alpha: 0.45)),
        ),
        title: Row(
          children: [
            const Icon(Icons.system_update_rounded, color: ManagerTheme.brandGold, size: 22),
            const SizedBox(width: 8),
            Expanded(
              child: Text(
                lang.bi('New Update Available', 'नया अपडेट उपलब्ध है'),
                style: const TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.bold),
              ),
            ),
          ],
        ),
        content: Text(
          lang.bi(
            'OnlinePuja Manager v${info.version} (Build ${info.buildNumber}) is ready. You are on Build $currentBuildNumber.',
            'ऑनलाइनपूजा प्रबंधक v${info.version} (बिल्ड ${info.buildNumber}) उपलब्ध है। आपका वर्तमान बिल्ड $currentBuildNumber है।',
          ),
          style: const TextStyle(color: Colors.white70, fontSize: 13, height: 1.4),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: Text(lang.bi('Later', 'बाद में'), style: const TextStyle(color: Colors.white54)),
          ),
          ElevatedButton.icon(
            style: ElevatedButton.styleFrom(
              backgroundColor: ManagerTheme.brandGold,
              foregroundColor: Colors.black,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            ),
            icon: const Icon(Icons.download_rounded, size: 17),
            label: Text(lang.bi('Download APK', 'APK डाउनलोड करें'), style: const TextStyle(fontWeight: FontWeight.bold)),
            onPressed: () async {
              Navigator.pop(ctx);
              final uri = Uri.parse(info.apkUrl);
              if (await canLaunchUrl(uri)) {
                await launchUrl(uri, mode: LaunchMode.externalApplication);
              }
            },
          ),
        ],
      ),
    );
  }
}
