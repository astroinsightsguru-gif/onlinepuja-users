import 'package:flutter/foundation.dart';
import 'package:flutter_tts/flutter_tts.dart';
import 'package:speech_to_text/speech_to_text.dart';

class ManagerVoiceHelper {
  static final SpeechToText _speech = SpeechToText();
  static final FlutterTts _tts = FlutterTts();

  static bool _speechReady = false;
  static bool _ttsReady = false;
  static Function(String text)? _onResult;
  static VoidCallback? _onEnd;
  static String _localeId = 'en_IN';

  static void init({
    required Function(String text) onResult,
    required VoidCallback onEnd,
    String localeId = 'en_IN',
  }) {
    _onResult = onResult;
    _onEnd = onEnd;
    _localeId = localeId;
    _ensureInitialized();
  }

  static Future<void> _ensureInitialized() async {
    if (!_speechReady) {
      try {
        _speechReady = await _speech.initialize(
          onStatus: (status) {
            if (status == 'done' || status == 'notListening') {
              _onEnd?.call();
            }
          },
          onError: (err) {
            debugPrint('SpeechToText error: ${err.errorMsg}');
            _onEnd?.call();
          },
        );
      } catch (e) {
        debugPrint('SpeechToText init error: $e');
      }
    }
    if (!_ttsReady) {
      try {
        await _tts.setLanguage(_localeId.replaceAll('_', '-'));
        await _tts.setSpeechRate(0.5);
        await _tts.setPitch(1.0);
        _ttsReady = true;
      } catch (e) {
        debugPrint('FlutterTts init error: $e');
      }
    }
  }

  static bool startListening() {
    _startListeningInternal();
    return true;
  }

  static Future<void> _startListeningInternal() async {
    await _ensureInitialized();
    if (!_speechReady) {
      _onEnd?.call();
      return;
    }
    try {
      await _tts.stop();
      await _speech.listen(
        listenOptions: SpeechListenOptions(
          localeId: _localeId,
          listenFor: const Duration(seconds: 25),
          pauseFor: const Duration(seconds: 4),
        ),
        onResult: (result) {
          if (result.finalResult && result.recognizedWords.trim().isNotEmpty) {
            _onResult?.call(result.recognizedWords.trim());
          }
        },
      );
    } catch (e) {
      debugPrint('SpeechToText listen error: $e');
      _onEnd?.call();
    }
  }

  static void stopListening() {
    try {
      _speech.stop();
    } catch (_) {}
  }

  static void speak(String text) {
    final clean = text
        .replaceAll(RegExp(r'[*_`#>]'), '')
        .replaceAll(RegExp(r'\s+'), ' ')
        .trim();
    if (clean.isEmpty) return;
    _speakInternal(clean);
  }

  static Future<void> _speakInternal(String text) async {
    await _ensureInitialized();
    try {
      await _tts.setLanguage(_localeId.replaceAll('_', '-'));
      await _tts.speak(text);
    } catch (e) {
      debugPrint('FlutterTts speak error: $e');
    }
  }

  static void stopSpeaking() {
    try {
      _tts.stop();
    } catch (_) {}
  }
}
