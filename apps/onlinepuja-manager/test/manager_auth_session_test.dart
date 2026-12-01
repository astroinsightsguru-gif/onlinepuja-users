import 'package:flutter_test/flutter_test.dart';
import 'package:onlinepuja_manager/services/manager_auth_session.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('ManagerAuthSession restores authenticated state even if unrelated pref has wrong type', () async {
    SharedPreferences.setMockInitialValues({
      'op_manager_token': 'valid_session_token_123',
      'op_manager_email': 'admin@onlinepuja.live',
      'op_manager_is_locked': 'not_a_bool_corrupted',
      'op_manager_permissions': '["*"]',
    });

    final session = ManagerAuthSession();
    await session.initialize();

    expect(session.isInitialized, isTrue);
    expect(session.isAuthenticated, isTrue);
    expect(session.isLocked, isFalse);
    expect(session.token, 'valid_session_token_123');
    expect(session.email, 'admin@onlinepuja.live');
  });

  test('ManagerAuthSession logout clears token and marks explicit logout', () async {
    SharedPreferences.setMockInitialValues({
      'op_manager_token': 'valid_session_token_123',
      'op_manager_email': 'admin@onlinepuja.live',
    });

    final session = ManagerAuthSession();
    await session.initialize();
    expect(session.isAuthenticated, isTrue);

    await session.logout();

    expect(session.isAuthenticated, isFalse);
    expect(session.token, isNull);
    expect(session.wasExplicitLogout, isTrue);

    final prefs = await SharedPreferences.getInstance();
    expect(prefs.getString('op_manager_token'), isNull);
    expect(prefs.getBool('op_manager_explicit_logout'), isTrue);
  });
}
