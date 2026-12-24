import 'dart:convert';
import 'dart:async';
import 'package:flutter/foundation.dart';
import 'package:google_sign_in/google_sign_in.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';
import 'manager_http_client.dart';

/// Executive Authentication & Security Session for OnlinePuja Manager
class ManagerAuthSession extends ChangeNotifier {
  static const String _prefToken = 'op_manager_token';
  static const String _prefEmail = 'op_manager_email';
  static const String _prefName = 'op_manager_name';
  static const String _prefRole = 'op_manager_role';
  static const String _prefPermissions = 'op_manager_permissions';
  static const String _prefPhoto = 'op_manager_photo';
  static const String _prefAuthMethod = 'op_manager_auth_method';
  static const String _prefExplicitLogout = 'op_manager_explicit_logout';

  static const String googleLoginEndpoint = 'https://onlinepuja.live/api/manager/google-login';
  static const String sessionRefreshEndpoint = 'https://onlinepuja.live/api/manager/refresh';
  static const String googleClientId = '943854607420-9q5ro9tfc1ms9n3987ovb8vsidlcs04r.apps.googleusercontent.com';

  bool _initialized = false;
  bool _isAuthenticated = false;
  String? _token;
  String _email = 'admin@onlinepuja.live';
  String _name = 'Online Puja Admin';
  String _role = 'SUPERADMIN';
  List<String> _permissions = ['*'];
  String? _photoUrl;
  String _authMethod = 'google';
  bool _explicitLogout = false;
  Future<void>? _initFuture;
  Timer? _sessionRefreshTimer;
  bool _refreshInProgress = false;

  bool get isInitialized => _initialized;
  bool get isAuthenticated => _isAuthenticated;
  bool get isLocked => false;
  String? get token => _token;
  String get email => _email;
  String get name => _name;
  String get role => _role;
  List<String> get permissions => _permissions;
  String? get photoUrl => _photoUrl;
  bool get hasPin => false;
  String get authMethod => _authMethod;
  bool get wasExplicitLogout => _explicitLogout;

  bool get isSuperAdmin {
    final normalizedRole =
        _role.toUpperCase().replaceAll(RegExp(r'[\s_]'), '');
    return normalizedRole == 'SUPERADMIN' ||
        normalizedRole == 'ADMIN' ||
        _email.toLowerCase() == 'admin@onlinepuja.live' ||
        _permissions.contains('*');
  }

  /// Check granular permission for a specific module
  bool hasPermission(String module) {
    if (isSuperAdmin || _permissions.contains('*')) return true;
    return _permissions.contains(module);
  }

  ManagerAuthSession() {
    initialize();
  }

  /// Ensures storage state is loaded once; safe to await in main() before runApp.
  Future<void> initialize() {
    return _initFuture ??= _loadFromStorage();
  }

  String? _safeGetString(SharedPreferences prefs, String key) {
    try {
      final v = prefs.get(key);
      return v is String ? v : null;
    } catch (_) {
      return null;
    }
  }

  bool _safeGetBool(SharedPreferences prefs, String key, {bool fallback = false}) {
    try {
      final v = prefs.get(key);
      return v is bool ? v : fallback;
    } catch (_) {
      return fallback;
    }
  }

  Future<void> _loadFromStorage() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      _token = _safeGetString(prefs, _prefToken);
      _email = _safeGetString(prefs, _prefEmail) ?? 'admin@onlinepuja.live';
      _name = _safeGetString(prefs, _prefName) ?? 'Online Puja Admin';
      _role = _safeGetString(prefs, _prefRole) ?? 'SUPERADMIN';
      _photoUrl = _safeGetString(prefs, _prefPhoto);
      _authMethod = _safeGetString(prefs, _prefAuthMethod) ?? 'google';
      _explicitLogout = _safeGetBool(prefs, _prefExplicitLogout, fallback: false);
      // Clean up legacy PIN/password credentials
      await prefs.remove('op_manager_pin');
      await prefs.remove('op_manager_is_locked');
      await prefs.remove('op_saved_email');
      await prefs.remove('op_saved_pass');
      await prefs.remove('op_remember_pass');

      final permsJson = _safeGetString(prefs, _prefPermissions);
      if (permsJson != null) {
        try {
          final decoded = jsonDecode(permsJson);
          if (decoded is List) {
            _permissions = decoded.map((e) => e.toString()).toList();
          }
        } catch (_) {}
      }

      _isAuthenticated = _token != null && _token!.isNotEmpty;
      ManagerHttpAuth.setToken(_token);

      if (_isAuthenticated) {
        final sessionValid = await _refreshSession();
        if (sessionValid == false) {
          // Definitive server rejection (401/403): try silent Google recovery
          // BEFORE discarding the stored token.
          final recovered =
              _explicitLogout ? false : await trySilentGoogleSignIn();
          if (!recovered) {
            _token = null;
            _isAuthenticated = false;
            ManagerHttpAuth.setToken(null);
            await prefs.remove(_prefToken);
          }
        } else {
          // true = extended; null = transient failure — keep local session.
          _scheduleSessionRefresh();
        }
      }

      // Seamless recovery if token was missing and user wasn't explicitly logged out
      if (!_isAuthenticated && !_explicitLogout) {
        await trySilentGoogleSignIn();
      }
    } catch (e) {
      debugPrint('Manager session load deferred: $e');
      // Preserve any stored token session instead of forcing re-login on
      // unexpected local errors.
      _isAuthenticated = _token != null && _token!.isNotEmpty;
    } finally {
      _initialized = true;
      notifyListeners();
    }
  }

  /// Refresh the server's rolling session expiry. Transient failures preserve
  /// the local session; only an explicit 401/403 marks it invalid.
  Future<bool?> _refreshSession() async {
    if (_refreshInProgress || _token == null || _token!.isEmpty) return null;
    _refreshInProgress = true;
    final client = http.Client();
    try {
      final response = await client.post(
        Uri.parse(sessionRefreshEndpoint),
        headers: {
          'Authorization': 'Bearer $_token',
          'X-Manager-Token': _token!,
          'Accept': 'application/json',
        },
        body: '{}',
      ).timeout(const Duration(seconds: 12));
      if (response.statusCode == 200) {
        Map<dynamic, dynamic> decoded = {};
        try {
          final parsed = jsonDecode(response.body);
          if (parsed is Map) decoded = parsed;
        } catch (_) {
          return null; // Unparseable body = transient, preserve session.
        }
        if (decoded['success'] == true) {
          final issued = decoded['token']?.toString().trim() ?? '';
          if (issued.isNotEmpty && issued != _token) {
            _token = issued;
            ManagerHttpAuth.setToken(_token);
            await _persistSession();
          }
          return true;
        }
        final bodyStatus = decoded['status'];
        if (bodyStatus == 401 ||
            bodyStatus == 403 ||
            bodyStatus == '401' ||
            bodyStatus == '403') {
          return false;
        }
        return null; // Unknown shape: transient — never destroy the session.
      }
      if (response.statusCode == 401 || response.statusCode == 403) return false;
      return null;
    } catch (e) {
      debugPrint('Manager session refresh deferred: $e');
      return null;
    } finally {
      client.close();
      _refreshInProgress = false;
    }
  }

  void _scheduleSessionRefresh() {
    _sessionRefreshTimer?.cancel();
    _sessionRefreshTimer = Timer.periodic(const Duration(days: 30), (_) async {
      final valid = await _refreshSession();
      if (valid == false) {
        final recovered =
            _explicitLogout ? false : await trySilentGoogleSignIn();
        if (!recovered) {
          _token = null;
          _isAuthenticated = false;
          ManagerHttpAuth.setToken(null);
          final prefs = await SharedPreferences.getInstance();
          await prefs.remove(_prefToken);
          notifyListeners();
        }
      }
    });
  }

  Future<void> _persistSession() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      if (_token != null && _token!.isNotEmpty) {
        await prefs.setString(_prefToken, _token!);
      }
      await prefs.setString(_prefEmail, _email);
      await prefs.setString(_prefName, _name);
      await prefs.setString(_prefRole, _role);
      await prefs.setString(_prefPermissions, jsonEncode(_permissions));
      if (_photoUrl != null) {
        await prefs.setString(_prefPhoto, _photoUrl!);
      }
      await prefs.setString(_prefAuthMethod, 'google');
      await prefs.setBool(_prefExplicitLogout, false);
    } catch (storageErr) {
      debugPrint('SharedPreferences save warning: $storageErr');
    }
  }

  GoogleSignIn _createGoogleSignIn() {
    return GoogleSignIn(
      scopes: ['email', 'profile'],
      clientId: kIsWeb ? googleClientId : null,
      serverClientId: googleClientId,
    );
  }

  /// Silent Google session restoration if token was lost but user did not log out
  Future<bool> trySilentGoogleSignIn() async {
    try {
      final account = await _createGoogleSignIn().signInSilently();
      if (account == null) return false;
      final res = await _exchangeGoogleAccount(account);
      return res.success;
    } catch (_) {
      return false;
    }
  }

  Future<({bool success, String message})> _exchangeGoogleAccount(GoogleSignInAccount account) async {
    final GoogleSignInAuthentication auth = await account.authentication;
    final idToken = auth.idToken;
    if (idToken == null || idToken.isEmpty) {
      return (
        success: false,
        message: 'Google ID token could not be verified. Please try signing in again.',
      );
    }

    final client = http.Client();
    http.Response res;
    try {
      res = await client.post(
        Uri.parse(googleLoginEndpoint),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: jsonEncode({
          'idToken': idToken,
          'email': account.email,
          'name': account.displayName ?? '',
          'googleId': account.id,
          'photoUrl': account.photoUrl ?? '',
        }),
      ).timeout(const Duration(seconds: 25));
    } finally {
      client.close();
    }

    dynamic decoded;
    try {
      decoded = jsonDecode(res.body);
    } catch (e) {
      return (
        success: false,
        message: 'Server returned non-JSON response (HTTP ${res.statusCode}).',
      );
    }

    final Map<dynamic, dynamic> data = (decoded is Map) ? decoded : {};

    if (res.statusCode == 200 && data['success'] == true) {
      final issuedToken = data['token']?.toString().trim() ?? '';
      if (issuedToken.isEmpty) {
        return (
          success: false,
          message: 'The server verified Google sign-in but did not issue a manager session. Please retry or contact support.',
        );
      }
      _token = issuedToken;
      final userRaw = data['user'];
      if (userRaw is Map) {
        _email = userRaw['email']?.toString() ?? account.email;
        _name = userRaw['name']?.toString() ?? account.displayName ?? 'Team Member';
        _photoUrl = userRaw['profile']?.toString() ?? account.photoUrl;
        _role = userRaw['role']?.toString() ?? 'SUPERADMIN';
      }

      final permsRaw = data['permissions'];
      if (permsRaw is List) {
        _permissions = permsRaw.map((e) => e.toString()).toList();
      } else {
        _permissions = ['*'];
      }

      _authMethod = 'google';
      _explicitLogout = false;
      _isAuthenticated = true;
      ManagerHttpAuth.setToken(_token);

      await _persistSession();
      _scheduleSessionRefresh();
      notifyListeners();
      return (
        success: true,
        message: data['message']?.toString() ?? '1-Click Google Login Verified 🙏',
      );
    } else {
      final msg = data['message']?.toString() ??
          data['error']?.toString() ??
          'Access denied. Email is not an authorized team member in OnlinePuja Manager.';
      return (success: false, message: msg);
    }
  }

  /// 1-Click Google Sign-In for Superadmin & Authorized Team Members
  Future<({bool success, String message})> loginWithGoogle() async {
    try {
      final GoogleSignInAccount? account = await _createGoogleSignIn().signIn();
      if (account == null) {
        return (success: false, message: 'Google Sign-In was cancelled.');
      }
      return await _exchangeGoogleAccount(account);
    } catch (e) {
      debugPrint('Google login exception: $e');
      return (
        success: false,
        message: 'Google Sign-In failed: $e',
      );
    }
  }

  /// Full executive logout
  Future<void> logout() async {
    _sessionRefreshTimer?.cancel();
    _token = null;
    ManagerHttpAuth.setToken(null);
    _isAuthenticated = false;
    _explicitLogout = true;
    _role = 'SUPERADMIN';
    _permissions = ['*'];
    _photoUrl = null;
    try {
      await _createGoogleSignIn().signOut();
    } catch (_) {}
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_prefToken);
    await prefs.remove(_prefRole);
    await prefs.remove(_prefPermissions);
    await prefs.remove(_prefPhoto);
    await prefs.setBool(_prefExplicitLogout, true);
    notifyListeners();
  }

  @override
  void dispose() {
    _sessionRefreshTimer?.cancel();
    super.dispose();
  }
}
