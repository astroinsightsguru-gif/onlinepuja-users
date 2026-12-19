import 'dart:convert';
import 'package:http/http.dart' as raw_http;
import 'package:shared_preferences/shared_preferences.dart';

/// Authenticated HTTP helpers for OnlinePuja Manager API calls.
/// Automatically injects the active `Authorization: Bearer <token>` and
/// `X-Manager-Token` headers required by `VerifyManagerToken` middleware.
class ManagerHttpAuth {
  static const String _prefToken = 'op_manager_token';
  static String? _cachedToken;

  static void setToken(String? token) {
    _cachedToken = (token != null && token.isNotEmpty) ? token : null;
  }

  static Future<String?> getToken() async {
    if (_cachedToken != null && _cachedToken!.isNotEmpty) {
      return _cachedToken;
    }
    try {
      final prefs = await SharedPreferences.getInstance();
      final t = prefs.getString(_prefToken);
      if (t != null && t.isNotEmpty) {
        _cachedToken = t;
      }
    } catch (_) {}
    return _cachedToken;
  }

  static Future<Map<String, String>> buildHeaders([Map<String, String>? headers]) async {
    final merged = <String, String>{...?headers};
    final token = await getToken();
    if (token != null && token.isNotEmpty) {
      merged.putIfAbsent('Authorization', () => 'Bearer $token');
      merged.putIfAbsent('X-Manager-Token', () => token);
    }
    return merged;
  }
}

Future<raw_http.Response> get(Uri url, {Map<String, String>? headers}) async {
  final authHeaders = await ManagerHttpAuth.buildHeaders(headers);
  return raw_http.get(url, headers: authHeaders);
}

Future<raw_http.Response> post(
  Uri url, {
  Map<String, String>? headers,
  Object? body,
  Encoding? encoding,
}) async {
  final authHeaders = await ManagerHttpAuth.buildHeaders(headers);
  return raw_http.post(url, headers: authHeaders, body: body, encoding: encoding);
}

Future<raw_http.Response> delete(Uri url, {Map<String, String>? headers, Object? body}) async {
  final authHeaders = await ManagerHttpAuth.buildHeaders(headers);
  return raw_http.delete(url, headers: authHeaders, body: body);
}
