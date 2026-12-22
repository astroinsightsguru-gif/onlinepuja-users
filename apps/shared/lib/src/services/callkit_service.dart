/// CallKit full-screen incoming call overlay for locked-screen support.
///
/// Works on iOS (CallKit) and Android (foreground service + full-screen intent).
/// Call `showIncomingCall` when a push notification / socket event signals
/// an incoming audio/video consultation.
library;

import 'package:flutter_callkit_incoming/flutter_callkit_incoming.dart';
import 'package:flutter_callkit_incoming/entities/entities.dart';

/// Data required to display an incoming call screen.
class IncomingCallData {
  IncomingCallData({
    required this.id,
    required this.callerName,
    required this.callerImage,
    required this.handle,
    required this.type, // 'audio' or 'video'
    required this.callKitHandleType, // 'number' or 'generic'
    this.duration = 0,
    this.extra = const {},
  });

  /// Unique call identifier (used by CallKit to dismiss the screen).
  final String id;

  /// Name shown on the incoming call screen.
  final String callerName;

  /// Optional avatar URL.
  final String callerImage;

  /// Phone number / handle shown to the OS.
  final String handle;

  /// 'audio' or 'video'.
  final String type;

  /// CallKit handle type: 'number' (shows as phone number) or 'generic' (shows as name).
  final String callKitHandleType;

  /// Duration in seconds (optional).
  final int duration;

  /// Extra payload forwarded to the app when the call is answered / ended.
  final Map<String, dynamic> extra;
}

/// Result returned after the user interacts with the incoming call screen.
class CallKitResult {
  const CallKitResult({required this.action, this.callId, this.extra});

  /// 'accept', 'decline', 'end', or 'timeout'.
  final String action;

  /// CallKit call ID (if applicable).
  final String? callId;

  /// Extra payload from the call data.
  final Map<String, dynamic>? extra;
}

/// Thin wrapper around `flutter_callkit_incoming`.
class CallKitService {
  CallKitService._();
  static final CallKitService instance = CallKitService._();

  /// Kept for caller compatibility. flutter_callkit_incoming 3.x has no
  /// global setup — app name, ringtone and colors are per-call params
  /// passed in [showIncomingCall].
  Future<void> setup() async {}

  /// Show a full-screen incoming call overlay (works even when phone is locked).
  ///
  /// Returns a [CallKitResult] stream via the `onEvent` callback on
  /// `FlutterCallkitIncoming`. Callers should listen to `onEvent` separately.
  Future<void> showIncomingCall(IncomingCallData data) async {
    final params = CallKitParams(
      id: data.id,
      nameCaller: data.callerName,
      appName: 'OnlinePuja',
      avatar: data.callerImage.isNotEmpty ? data.callerImage : null,
      handle: data.handle,
      type: 0, // 0 = incoming call in flutter_callkit_incoming 3.x
      duration: data.duration < 1 ? 30000 : data.duration,
      missedCallNotification: const NotificationParams(
        showNotification: true,
        isShowCallback: true,
        subtitle: 'Missed call',
        callbackText: 'Call back',
      ),
      extra: data.extra,
      headers: const <String, dynamic>{},
      android: const AndroidParams(
        isCustomNotification: true,
        isCustomSmallExNotification: true,
        ringtonePath: 'system_ringtone',
        backgroundColor: '#FF6B35',
        incomingCallNotificationChannelName: 'INCOMING_CALL',
        missedCallNotificationChannelName: 'MISSED_CALL',
        isShowFullLockedScreen: true,
        isFullScreen: true,
        textAccept: 'Accept',
        textDecline: 'Decline',
      ),
      ios: IOSParams(
        handleType: data.callKitHandleType == 'number' ? 'number' : 'generic',
        supportsVideo: data.type == 'video',
        maximumCallGroups: 2,
        maximumCallsPerCallGroup: 1,
        ringtonePath: 'system_ringtone.caf',
      ),
    );

    await FlutterCallkitIncoming.showCallkitIncoming(params);
  }

  /// End / dismiss the active incoming call screen.
  Future<void> endCall({String? callId}) async {
    await FlutterCallkitIncoming.endCall(callId ?? '');
  }

  /// Report that the call was answered (dismisses incoming screen, call continues).
  Future<void> reportConnected({String? callId}) async {
    await FlutterCallkitIncoming.setCallConnected(callId ?? '');
  }

  /// Report that the call ended.
  Future<void> reportEnded({String? callId}) async {
    await FlutterCallkitIncoming.endCall(callId ?? '');
  }
}
