import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../services/manager_auth_session.dart';
import '../../theme/manager_theme.dart';

/// Prompts for confirmation before ending the executive session so accidental
/// taps on toolbar logout icons do not silently log the user out.
Future<void> confirmAndLogoutManager(BuildContext context) async {
  final confirmed = await showDialog<bool>(
    context: context,
    builder: (ctx) => AlertDialog(
      backgroundColor: const Color(0xFF1E293B),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: const BorderSide(color: Color(0xFF334155)),
      ),
      title: const Row(
        children: [
          Icon(Icons.logout_rounded, color: Color(0xFFEF4444), size: 20),
          SizedBox(width: 8),
          Text(
            'Log Out?',
            style: TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.bold),
          ),
        ],
      ),
      content: const Text(
        'Do you want to end your OnlinePuja Manager session? You will stay signed in unless you confirm.',
        style: TextStyle(color: Color(0xFF94A3B8), fontSize: 13),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(ctx).pop(false),
          child: const Text('Stay Signed In', style: TextStyle(color: ManagerTheme.brandGold)),
        ),
        ElevatedButton(
          style: ElevatedButton.styleFrom(
            backgroundColor: const Color(0xFFEF4444),
            foregroundColor: Colors.white,
          ),
          onPressed: () => Navigator.of(ctx).pop(true),
          child: const Text('Log Out'),
        ),
      ],
    ),
  );

  if (confirmed == true && context.mounted) {
    final session = context.read<ManagerAuthSession>();
    Navigator.of(context, rootNavigator: true).popUntil((route) => route.isFirst);
    await session.logout();
  }
}
