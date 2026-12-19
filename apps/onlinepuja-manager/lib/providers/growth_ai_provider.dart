import 'dart:convert';
import 'package:flutter/material.dart';
import '../services/manager_http_client.dart' as http;
import '../services/manager_api_service.dart';

class GrowthAiProvider extends ChangeNotifier {
  final ManagerApiService apiService;

  bool _isLoading = false;
  bool get isLoading => _isLoading;

  List<Map<String, dynamic>> _blogs = [];
  List<Map<String, dynamic>> get blogs => _blogs;

  List<Map<String, dynamic>> _reels = [];
  List<Map<String, dynamic>> get reels => _reels;

  List<Map<String, dynamic>> _festivals = [];
  List<Map<String, dynamic>> get festivals => _festivals;

  Map<String, dynamic>? _trafficForecast;
  Map<String, dynamic>? get trafficForecast => _trafficForecast;

  Map<String, dynamic>? _goalStatus;
  Map<String, dynamic>? get goalStatus => _goalStatus;

  Map<String, dynamic>? _keywordIntel;
  Map<String, dynamic>? get keywordIntel => _keywordIntel;

  bool _isTriggeringCatchup = false;
  bool get isTriggeringCatchup => _isTriggeringCatchup;

  final Map<String, String?> _sourceErrors = {
    'blogs': null,
    'reels': null,
    'festivals': null,
    'growth': null,
  };
  Map<String, String?> get sourceErrors => Map.unmodifiable(_sourceErrors);

  final Map<String, dynamic> _trackingTelemetry = {
    'meta_pixel': {'status': 'not_checked'},
    'meta_capi': {'status': 'not_checked'},
    'ga4': {'status': 'not_checked'},
    'google_ads': {'status': 'not_checked'},
    'brevo': {'status': 'not_checked'},
    'whatsapp': {'status': 'checking', 'instance': 'onlinepuja'},
  };
  Map<String, dynamic> get trackingTelemetry => _trackingTelemetry;

  Map<String, dynamic>? _googleSuiteStatus;
  Map<String, dynamic>? get googleSuiteStatus => _googleSuiteStatus;
  Map<String, dynamic>? _googleAdsReport;
  Map<String, dynamic>? get googleAdsReport => _googleAdsReport;
  Map<String, dynamic>? _googleAdsReview;
  Map<String, dynamic>? get googleAdsReview => _googleAdsReview;
  bool _isGeneratingAdsReview = false;
  bool get isGeneratingAdsReview => _isGeneratingAdsReview;
  Map<String, dynamic>? _ga4Report;
  Map<String, dynamic>? get ga4Report => _ga4Report;
  Map<String, dynamic>? _gscReport;
  Map<String, dynamic>? get gscReport => _gscReport;
  bool _googleLoading = false;
  bool get googleLoading => _googleLoading;

  GrowthAiProvider({required this.apiService}) {
    refreshAll();
  }

  Future<void> refreshAll() async {
    _isLoading = true;
    notifyListeners();

    await Future.wait([
      fetchBlogs(),
      fetchReels(),
      fetchFestivals(),
      fetchGrowthIntelligence(),
      fetchGoogleSuite(),
      _syncLiveTelemetry(),
    ]);

    _isLoading = false;
    notifyListeners();
  }

  Future<void> fetchGoogleSuite() async {
    _googleLoading = true;
    _googleAdsReview = null;
    notifyListeners();
    _googleSuiteStatus = await apiService.fetchGoogleSuiteStatus();
    final connections = (_googleSuiteStatus?['connections'] is List)
        ? (_googleSuiteStatus!['connections'] as List).whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList()
        : <Map<String, dynamic>>[];
    bool connected(String key) => connections.any((c) => c['provider'] == key && c['connected'] == true);
    final jobs = <Future<void>>[];
    if (connected('google_ads')) jobs.add(() async { _googleAdsReport = await apiService.fetchGoogleAdsCampaigns(); }());
    if (connected('ga4')) jobs.add(() async { _ga4Report = await apiService.fetchGoogleAnalyticsReport(); }());
    if (connected('search_console')) jobs.add(() async { _gscReport = await apiService.fetchSearchConsoleReport(); }());
    await Future.wait(jobs);
    _googleLoading = false;
    notifyListeners();
  }

  Future<Map<String, dynamic>> connectGoogleProvider(String provider) => apiService.startGoogleSuiteConnect(provider);

  Future<Map<String, dynamic>> generateGoogleAdsReview() async {
    _isGeneratingAdsReview = true;
    _googleAdsReview = null;
    notifyListeners();
    try {
      _googleAdsReview = await apiService.requestGoogleAdsReview();
      return _googleAdsReview!;
    } finally {
      _isGeneratingAdsReview = false;
      notifyListeners();
    }
  }

  Future<void> _syncLiveTelemetry() async {
    try {
      final wa = await apiService.fetchWhatsappStatus();
      _trackingTelemetry['whatsapp'] = {
        'status': wa['success'] == true
            ? ((wa['is_connected'] == true) ? 'connected' : (wa['connection_state']?.toString() ?? 'offline'))
            : 'unavailable',
        'instance': wa['instance']?.toString() ?? 'onlinepuja',
      };
    } catch (_) {}
    notifyListeners();
  }

  Future<void> fetchBlogs() async {
    try {
      final res = await http.get(Uri.parse('${apiService.baseUrl}/blogs')).timeout(const Duration(seconds: 8));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded is Map && decoded['success'] == true && decoded['blogs'] is List) {
          _blogs = (decoded['blogs'] as List)
              .whereType<Map>()
              .map((e) => Map<String, dynamic>.from(e))
              .toList();
          _sourceErrors['blogs'] = null;
        } else {
          _sourceErrors['blogs'] = 'The server returned an unexpected blog response.';
        }
      } else {
        _sourceErrors['blogs'] = 'Blog service returned HTTP ${res.statusCode}.';
      }
    } catch (_) {
      _sourceErrors['blogs'] = 'Could not load blogs. Check your connection and try again.';
    }
    notifyListeners();
  }

  Future<bool> publishBlog(dynamic blogId) async {
    final id = int.tryParse(blogId?.toString() ?? '');
    if (id == null) return false;
    final ok = await apiService.toggleBlog(id);
    if (ok) await fetchBlogs();
    return ok;
  }

  Future<void> fetchReels() async {
    try {
      final res = await http.get(Uri.parse('${apiService.baseUrl}/social/posts')).timeout(const Duration(seconds: 8));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded is Map && decoded['success'] == true && decoded['posts'] is List) {
          _reels = (decoded['posts'] as List)
              .whereType<Map>()
              .map((e) => Map<String, dynamic>.from(e))
              .toList();
          _sourceErrors['reels'] = null;
        } else {
          _sourceErrors['reels'] = 'The server returned an unexpected social-post response.';
        }
      } else {
        _sourceErrors['reels'] = 'Social posts returned HTTP ${res.statusCode}.';
      }
    } catch (_) {
      _sourceErrors['reels'] = 'Could not load social posts. Check your connection and try again.';
    }
    notifyListeners();
  }

  Future<bool> publishReelToSocial(dynamic reelId) async {
    try {
      final res = await http.post(
        Uri.parse('${apiService.baseUrl}/social/posts/$reelId/publish'),
        headers: {'Content-Type': 'application/json'},
      ).timeout(const Duration(seconds: 15));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded is! Map || decoded['success'] != true) return false;
        await fetchReels();
        return true;
      }
      return false;
    } catch (_) {
      return false;
    }
  }

  Future<void> fetchFestivals() async {
    try {
      final res = await http.get(Uri.parse('${apiService.baseUrl}/festivals')).timeout(const Duration(seconds: 8));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded is Map && decoded['success'] == true && decoded['festivals'] is List) {
          _festivals = (decoded['festivals'] as List)
              .whereType<Map>()
              .map((e) => Map<String, dynamic>.from(e))
              .toList();
          _sourceErrors['festivals'] = null;
        } else {
          _sourceErrors['festivals'] = 'The server returned an unexpected festival response.';
        }
      } else {
        _sourceErrors['festivals'] = 'Festival service returned HTTP ${res.statusCode}.';
      }
    } catch (_) {
      _sourceErrors['festivals'] = 'Could not load festivals. Check your connection and try again.';
    }
    notifyListeners();
  }

  Future<Map<String, dynamic>> previewFestivalCampaign(dynamic festivalId) async {
    final id = int.tryParse(festivalId?.toString() ?? '');
    if (id == null) return {'success': false, 'message': 'Festival record is invalid. Refresh the list.'};
    return apiService.previewFestivalCampaign(id);
  }

  Future<void> fetchGrowthIntelligence() async {
    try {
      final results = await Future.wait([
        apiService.fetchTrafficForecast(days: 60),
        apiService.fetchGoalStatus(),
        apiService.fetchKeywordIntel(limit: 40),
      ]);
      _trafficForecast = results[0];
      _goalStatus = results[1];
      _keywordIntel = results[2];
      _sourceErrors['growth'] = (_trafficForecast == null && _goalStatus == null && _keywordIntel == null)
          ? 'Could not load growth data. Check your manager access and connection.'
          : null;
      notifyListeners();
    } catch (_) {
      _sourceErrors['growth'] = 'Could not load growth data. Check your manager access and connection.';
      notifyListeners();
    }
  }

  Future<Map<String, dynamic>?> runCatchupRemediation() async {
    _isTriggeringCatchup = true;
    notifyListeners();
    try {
      final res = await apiService.triggerCatchup();
      await fetchGrowthIntelligence();
      return res;
    } finally {
      _isTriggeringCatchup = false;
      notifyListeners();
    }
  }
}
