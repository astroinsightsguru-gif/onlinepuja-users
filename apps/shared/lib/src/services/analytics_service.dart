import 'dart:async';
import 'package:firebase_analytics/firebase_analytics.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import '../api/api_client.dart';

/// Firebase options mapped directly from `google-services.json` (`onlinepuja-b8734`)
/// so Android, iOS, and Web never bind to a stale template plist.
class OpFirebaseOptions {
  static const String _projectId = 'onlinepuja-b8734';
  static const String _messagingSenderId = '943854607420';
  static const String _apiKey = 'AIzaSyAT8SO495DQjDE1u2n8Q0xQJrwsFBSeOWs';

  static FirebaseOptions? customer() {
    if (kIsWeb) return null;
    if (defaultTargetPlatform == TargetPlatform.android) {
      return const FirebaseOptions(
        apiKey: _apiKey,
        appId: '1:943854607420:android:7c414cb14edc37b4923739',
        messagingSenderId: _messagingSenderId,
        projectId: _projectId,
      );
    }
    return null;
  }

  static FirebaseOptions? astrologer() {
    if (kIsWeb) return null;
    if (defaultTargetPlatform == TargetPlatform.android) {
      return const FirebaseOptions(
        apiKey: _apiKey,
        appId: '1:943854607420:android:73c10ab63641ff5e923739',
        messagingSenderId: _messagingSenderId,
        projectId: _projectId,
      );
    }
    return null;
  }
}

/// Unified Analytics & Ad Attribution Service across OnlinePuja apps.
///
/// Dispatches events to:
/// 1. Firebase Analytics (feeds GA4 + Google Ads + YouTube App Conversions)
/// 2. Backend `/api/tracking/event` -> Meta Conversions API (`action_source: app`)
class AnalyticsService {
  AnalyticsService._();
  static final AnalyticsService instance = AnalyticsService._();

  FirebaseAnalytics? _analytics;
  bool _initialized = false;
  String _appName = 'customer';
  int? _userId;
  String? _email;
  String? _phone;

  bool get isInitialized => _initialized;

  /// Initialize Firebase + Analytics safely. Never throws or blocks app startup.
  Future<void> init({
    required String appName,
    FirebaseOptions? firebaseOptions,
  }) async {
    _appName = appName;
    if (_initialized) return;

    try {
      if (Firebase.apps.isEmpty) {
        if (firebaseOptions != null) {
          await Firebase.initializeApp(options: firebaseOptions);
        } else if (!kIsWeb && defaultTargetPlatform == TargetPlatform.android) {
          await Firebase.initializeApp();
        }
      }
      if (Firebase.apps.isNotEmpty) {
        _analytics = FirebaseAnalytics.instance;
        await _analytics!.setAnalyticsCollectionEnabled(true);
        await _analytics!.setUserProperty(name: 'op_app', value: appName);
        _initialized = true;
        debugPrint('[AnalyticsService] Firebase Analytics initialized for $appName');
      }
    } catch (e) {
      debugPrint('[AnalyticsService] Firebase init skipped/failed gracefully: $e');
    }

    unawaited(logEvent('app_open', sendToBackendCapi: true));
  }

  /// Navigator observer for automatic screen tracking in MaterialApp.
  NavigatorObserver navigatorObserver() => OpAnalyticsObserver(this);

  /// Associate authenticated user across GA4 and Meta CAPI.
  Future<void> setUser({
    int? userId,
    String? email,
    String? phone,
    String? role,
  }) async {
    _userId = userId;
    _email = email;
    _phone = phone;
    try {
      if (_analytics != null) {
        await _analytics!.setUserId(id: userId?.toString());
        if (role != null && role.isNotEmpty) {
          await _analytics!.setUserProperty(name: 'app_role', value: role);
        }
      }
    } catch (e) {
      debugPrint('[AnalyticsService] setUser error: $e');
    }
  }

  Future<void> clearUser() async {
    _userId = null;
    _email = null;
    _phone = null;
    try {
      await _analytics?.setUserId(id: null);
    } catch (_) {}
  }

  Future<void> logScreen(String screenName) async {
    if (screenName.trim().isEmpty) return;
    try {
      await _analytics?.logScreenView(
        screenName: screenName,
        screenClass: screenName,
      );
    } catch (e) {
      debugPrint('[AnalyticsService] logScreen error: $e');
    }
  }

  Future<void> logEvent(
    String name, {
    Map<String, Object>? parameters,
    bool sendToBackendCapi = false,
    double? value,
    String currency = 'INR',
    String? contentName,
    String? screenName,
    String? eventId,
  }) async {
    final safeName = name.replaceAll(RegExp(r'[^a-zA-Z0-9_]'), '_');
    try {
      if (_analytics != null) {
        final merged = <String, Object>{
          'op_app': _appName,
          ...?parameters,
          'value': ?value,
          if (value != null) 'currency': currency,
          'content_name': ?contentName,
        };
        await _analytics!.logEvent(name: safeName, parameters: merged);
      }
    } catch (e) {
      debugPrint('[AnalyticsService] Firebase logEvent($safeName) error: $e');
    }

    if (sendToBackendCapi) {
      unawaited(_sendBackendEvent(
        eventName: safeName,
        value: value,
        currency: currency,
        contentName: contentName,
        screenName: screenName,
        eventId: eventId,
      ));
    }
  }

  Future<void> logLogin({String method = 'otp'}) async {
    try {
      await _analytics?.logLogin(loginMethod: method);
    } catch (_) {}
    unawaited(_sendBackendEvent(eventName: 'login', contentName: method));
  }

  Future<void> logSignUp({String method = 'otp'}) async {
    try {
      await _analytics?.logSignUp(signUpMethod: method);
    } catch (_) {}
    unawaited(_sendBackendEvent(eventName: 'sign_up', contentName: method));
  }

  Future<void> logViewItem({
    required String itemName,
    String? category,
    double? value,
    String currency = 'INR',
  }) async {
    try {
      await _analytics?.logViewItem(
        currency: currency,
        value: value,
        items: [
          AnalyticsEventItem(
            itemName: itemName,
            itemCategory: category ?? _appName,
            price: value,
          ),
        ],
      );
    } catch (_) {}
    unawaited(_sendBackendEvent(
      eventName: 'view_content',
      contentName: itemName,
      contentCategory: category,
      value: value,
      currency: currency,
    ));
  }

  Future<void> logBeginCheckout({
    required String itemName,
    required double value,
    String currency = 'INR',
    String? category,
  }) async {
    try {
      await _analytics?.logBeginCheckout(
        value: value,
        currency: currency,
        items: [
          AnalyticsEventItem(
            itemName: itemName,
            itemCategory: category ?? _appName,
            price: value,
          ),
        ],
      );
    } catch (_) {}
    unawaited(_sendBackendEvent(
      eventName: 'begin_checkout',
      contentName: itemName,
      contentCategory: category,
      value: value,
      currency: currency,
    ));
  }

  Future<void> logPurchase({
    required String transactionId,
    required double value,
    String currency = 'INR',
    String? itemName,
    String? category,
  }) async {
    try {
      await _analytics?.logPurchase(
        transactionId: transactionId,
        value: value,
        currency: currency,
        items: [
          AnalyticsEventItem(
            itemId: transactionId,
            itemName: itemName ?? 'OnlinePuja Service',
            itemCategory: category ?? _appName,
            price: value,
            quantity: 1,
          ),
        ],
      );
    } catch (_) {}
    unawaited(_sendBackendEvent(
      eventName: 'purchase',
      eventId: transactionId,
      contentName: itemName ?? 'OnlinePuja Service',
      contentCategory: category,
      value: value,
      currency: currency,
    ));
  }

  Future<void> logLead({
    required String leadType,
    double? value,
    String currency = 'INR',
  }) async {
    try {
      await _analytics?.logGenerateLead(
        value: value,
        currency: currency,
        parameters: {'lead_type': leadType},
      );
    } catch (_) {}
    unawaited(_sendBackendEvent(
      eventName: 'generate_lead',
      contentName: leadType,
      value: value,
      currency: currency,
    ));
  }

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

  Future<void> _sendBackendEvent({
    required String eventName,
    double? value,
    String currency = 'INR',
    String? contentName,
    String? contentCategory,
    String? screenName,
    String? eventId,
  }) async {
    try {
      await ApiClient.instance.post(
        '/tracking/event',
        auth: true,
        body: {
          'app': _appName,
          'platform': _platformName(),
          'event_name': eventName,
          'event_id': ?eventId,
          'value': ?value,
          'currency': currency,
          'content_name': ?contentName,
          'content_category': ?contentCategory,
          'screen_name': ?screenName,
          'user_id': ?_userId,
          if (_email != null && _email!.isNotEmpty) 'email': _email,
          if (_phone != null && _phone!.isNotEmpty) 'phone': _phone,
        },
      );
    } catch (e) {
      debugPrint('[AnalyticsService] Backend CAPI dispatch failed non-fatally: $e');
    }
  }
}

/// Automatic RouteObserver that logs screen views to AnalyticsService.
class OpAnalyticsObserver extends RouteObserver<ModalRoute<dynamic>> {
  OpAnalyticsObserver(this._service);
  final AnalyticsService _service;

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

  @override
  void didPop(Route<dynamic> route, Route<dynamic>? previousRoute) {
    super.didPop(route, previousRoute);
    _send(previousRoute);
  }
}
