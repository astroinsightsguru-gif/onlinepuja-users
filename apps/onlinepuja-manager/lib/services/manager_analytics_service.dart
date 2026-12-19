import 'dart:async';
import 'dart:convert';
import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'manager_http_client.dart' as http;

/// Lightweight analytics & Meta CAPI telemetry bridge for OnlinePuja Manager.
/// Sends lifecycle & executive action events to `POST /api/tracking/event`
/// while Web PWA builds also load GTM (`GTM-PV6MCLL6`), GA4 (`G-7T63JY1D93`),
/// and Meta Pixel (`1152520234328969`) in `web/index.html`.
class ManagerAnalyticsService {
  ManagerAnalyticsService._();
  static final ManagerAnalyticsService instance = ManagerAnalyticsService._();

  static const String _trackEndpoint = 'https://onlinepuja.live/api/tracking/event';

  Future<void> init() async {
    unawaited(logEvent('app_open'));
  }

  NavigatorObserver navigatorObserver() => ManagerAnalyticsObserver(this);

  String _platformName() {
    if (kIsWeb) return 'web';
    switch (defaultTargetPlatform) {
      case TargetPlatform.iOS:
        return 'ios';
      case TargetPlatform.android:
        return 'android';
      default:
        return 'other';
    }
  }

  Future<void> logScreen(String screenName) async {
    if (screenName.trim().isEmpty) return;
    unawaited(logEvent('screen_view', screenName: screenName));
  }

  Future<void> logEvent(
    String eventName, {
    String? screenName,
    String? contentName,
    double? value,
  }) async {
    try {
      await http.post(
        Uri.parse(_trackEndpoint),
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
        body: jsonEncode({
          'app': 'manager',
          'platform': _platformName(),
          'event_name': eventName,
          if (screenName != null) 'screen_name': screenName,
          if (contentName != null) 'content_name': contentName,
          if (value != null) 'value': value,
          'currency': 'INR',
        }),
      ).timeout(const Duration(seconds: 5));
    } catch (e) {
      debugPrint('[ManagerAnalytics] track skipped non-fatally: $e');
    }
  }
}

class ManagerAnalyticsObserver extends RouteObserver<ModalRoute<dynamic>> {
  ManagerAnalyticsObserver(this._service);
  final ManagerAnalyticsService _service;

  void _send(Route<dynamic>? route) {
    final name = route?.settings.name;
    if (name != null && name.isNotEmpty) {
      _service.logScreen(name);
    }
  }

  @override
  void didPush(Route<dynamic> route, Route<dynamic>? previousRoute) {
    super.didPush(route, previousRoute);
    _send(route);
  }

  @override
  void didReplace({Route<dynamic>? newRoute, Route<dynamic>? oldRoute}) {
    super.didReplace(newRoute: newRoute, oldRoute: oldRoute);
    _send(newRoute);
  }
}
