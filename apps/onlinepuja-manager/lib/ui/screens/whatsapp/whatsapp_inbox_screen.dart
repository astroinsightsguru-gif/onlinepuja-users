import 'dart:async';
import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../providers/call_provider.dart';
import '../../../providers/language_provider.dart';
import '../../../services/manager_api_service.dart';
import '../../../theme/manager_theme.dart';

class WhatsAppInboxScreen extends StatefulWidget {
  final ValueChanged<bool>? onChatFocusChanged;
  final String? initialPhone;
  final String? initialName;
  final String? initialDraft;

  const WhatsAppInboxScreen({
    super.key,
    this.onChatFocusChanged,
    this.initialPhone,
    this.initialName,
    this.initialDraft,
  });

  @override
  State<WhatsAppInboxScreen> createState() => _WhatsAppInboxScreenState();
}

class _WhatsAppInboxScreenState extends State<WhatsAppInboxScreen> {
  final ManagerApiService _api = ManagerApiService();

  bool _isLoadingThreads = true;
  List<Map<String, dynamic>> _threads = [];
  Map<String, dynamic>? _selectedThread;

  bool _isLoadingMessages = false;
  List<Map<String, dynamic>> _messages = [];
  final TextEditingController _messageController = TextEditingController();
  final ScrollController _scrollController = ScrollController();

  Map<String, dynamic> _gatewayStatus = {};
  String _searchQuery = '';
  String _activeFilter = 'all'; // 'all', 'unread', 'gotra', 'ai'
  bool _isSending = false;
  Timer? _pollingTimer;
  Timer? _threadSearchDebounce;
  final Map<String, List<Map<String, dynamic>>> _messageCache = {};
  Map<String, dynamic>? _replyingTo;
  bool _showInChatSearch = false;
  bool _showQuickTemplates = false;
  String _inChatSearchQuery = '';
  final TextEditingController _inChatSearchController = TextEditingController();
  bool _appliedInitialTarget = false;

  @override
  void initState() {
    super.initState();
    if (widget.initialDraft != null && widget.initialDraft!.isNotEmpty) {
      _messageController.text = widget.initialDraft!;
    }
    _loadGatewayStatus();
    _loadThreads();
    _startPolling();
  }

  @override
  void dispose() {
    _pollingTimer?.cancel();
    _threadSearchDebounce?.cancel();
    _messageController.dispose();
    _inChatSearchController.dispose();
    _scrollController.dispose();
    super.dispose();
  }

  void _startPolling() {
    _pollingTimer?.cancel();
    _pollingTimer = Timer.periodic(const Duration(seconds: 4), (_) {
      if (mounted && _selectedThread != null && !_isLoadingMessages && !_isSending) {
        _pollCurrentThreadMessages();
      }
    });
  }

  List<Map<String, dynamic>> _deduplicateMessages(List<Map<String, dynamic>> msgs) {
    final seen = <String>{};
    final cleanMsgs = <Map<String, dynamic>>[];
    for (final m in msgs) {
      final text = m['message']?.toString() ?? '';
      if (text == '[reaction]' || text.startsWith('[reaction') || text.startsWith('[album') || text.startsWith('[protocol')) {
        continue;
      }
      final key = m['whatsapp_msg_id']?.toString() ??
          m['id']?.toString() ??
          '${m['message']}_${m['created_at']}';
      if (!seen.contains(key)) {
        seen.add(key);
        cleanMsgs.add(m);
      }
    }
    return cleanMsgs;
  }

  Future<void> _pollCurrentThreadMessages() async {
    if (_selectedThread == null) return;
    final jid = _selectedThread!['remote_jid']?.toString() ?? '';
    if (jid.isEmpty) return;
    final msgs = await _api.fetchWhatsappMessages(jid, isPoll: true);
    if (!mounted || _selectedThread == null || _selectedThread!['remote_jid'] != jid) return;

    final cleanMsgs = _deduplicateMessages(msgs);
    final prevLast = _messages.isNotEmpty ? '${_messages.last['id']}_${_messages.last['status']}' : '';
    final nextLast = cleanMsgs.isNotEmpty ? '${cleanMsgs.last['id']}_${cleanMsgs.last['status']}' : '';

    if (cleanMsgs.length != _messages.length || prevLast != nextLast) {
      _messageCache[jid] = cleanMsgs;
      setState(() {
        _messages = cleanMsgs;
      });
      _scrollToBottom();
    }
  }

  Future<void> _loadGatewayStatus() async {
    final status = await _api.fetchWhatsappStatus();
    if (mounted) {
      setState(() {
        _gatewayStatus = status;
      });
    }
  }

  Future<void> _loadThreads({bool silent = false}) async {
    if (!silent) {
      setState(() => _isLoadingThreads = true);
    }
    final threads = await _api.fetchWhatsappThreads(search: _searchQuery);
    if (mounted) {
      setState(() {
        _threads = threads;
        _isLoadingThreads = false;
        if (_selectedThread != null) {
          final found = threads.firstWhere(
            (t) => t['remote_jid'] == _selectedThread!['remote_jid'],
            orElse: () => _selectedThread!,
          );
          _selectedThread = found;
        }
      });
      if (!_appliedInitialTarget &&
          widget.initialPhone != null &&
          widget.initialPhone!.trim().isNotEmpty) {
        _appliedInitialTarget = true;
        final rawDigits = widget.initialPhone!.replaceAll(RegExp(r'[^0-9]'), '');
        final last10 = rawDigits.length >= 10
            ? rawDigits.substring(rawDigits.length - 10)
            : rawDigits;
        final normalized = rawDigits.length == 10 ? '91$rawDigits' : rawDigits;
        Map<String, dynamic>? matched;
        for (final t in threads) {
          final tPhone = (t['phone'] ?? '').toString().replaceAll(RegExp(r'[^0-9]'), '');
          final tJid = (t['remote_jid'] ?? '').toString();
          if (last10.isNotEmpty && (tPhone.endsWith(last10) || tJid.contains(last10))) {
            matched = t;
            break;
          }
        }
        final target = matched ?? <String, dynamic>{
          'remote_jid': '$normalized@s.whatsapp.net',
          'phone': normalized,
          'contact_name': widget.initialName ?? normalized,
          'unread_count': 0,
          'is_ai_handling': false,
        };
        _selectThread(target);
      }
    }
  }

  Future<void> _selectThread(Map<String, dynamic> thread) async {
    final jid = thread['remote_jid']?.toString() ?? '';
    final cached = _messageCache[jid];

    setState(() {
      _selectedThread = thread;
      thread['unread_count'] = 0;
      _messages = cached != null ? List<Map<String, dynamic>>.from(cached) : [];
      _isLoadingMessages = cached == null;
      _replyingTo = null;
      _showInChatSearch = false;
      _inChatSearchQuery = '';
      _inChatSearchController.clear();
    });
    if (MediaQuery.of(context).size.width < 900) {
      widget.onChatFocusChanged?.call(true);
    }
    if (cached != null) {
      _scrollToBottom(animate: false);
    }

    final msgs = await _api.fetchWhatsappMessages(jid);
    if (!mounted || _selectedThread == null || _selectedThread!['remote_jid'] != jid) {
      return;
    }

    final cleanMsgs = _deduplicateMessages(msgs);
    _messageCache[jid] = cleanMsgs;

    setState(() {
      _messages = cleanMsgs;
      _isLoadingMessages = false;
    });
    _scrollToBottom(animate: false);
  }

  void _scrollToBottom({bool animate = true}) {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (_scrollController.hasClients) {
        final maxScroll = _scrollController.position.maxScrollExtent;
        if (animate) {
          _scrollController.animateTo(
            maxScroll,
            duration: const Duration(milliseconds: 220),
            curve: Curves.easeOut,
          );
        } else {
          _scrollController.jumpTo(maxScroll);
        }
      }
    });
  }

  Future<void> _sendMessage([String? presetText]) async {
    final rawText = (presetText ?? _messageController.text).trim();
    if (rawText.isEmpty || _selectedThread == null || _isSending) return;

    final replyQuote = _replyingTo?['message']?.toString().trim() ?? '';
    final text = (presetText == null && replyQuote.isNotEmpty)
        ? '> ${replyQuote.replaceAll('\n', ' ')}\n\n$rawText'
        : rawText;

    HapticFeedback.lightImpact();
    final jid = _selectedThread!['remote_jid']?.toString() ?? '';
    final phone = _selectedThread!['phone']?.toString() ?? '';
    final wasAiHandling = _selectedThread!['is_ai_handling'] == true;

    final optimisticMsg = <String, dynamic>{
      'direction': 'outbound',
      'message': text,
      'status': 'sending',
      'is_ai_generated': false,
      'created_at': DateTime.now().toIso8601String(),
    };

    setState(() {
      _isSending = true;
      _replyingTo = null;
      if (wasAiHandling) {
        // Automatically activate Human Takeover when manager manually speaks
        _selectedThread!['is_ai_handling'] = false;
      }
      _messages.add(optimisticMsg);
    });
    if (presetText == null) {
      _messageController.clear();
    }
    _scrollToBottom();

    if (wasAiHandling) {
      // Notify backend that human has taken over this thread
      _api.toggleWhatsappAi(jid: jid, enable: false);
    }

    final success = await _api.sendWhatsappMessage(
      jid: jid,
      phone: phone,
      message: text,
    );

    if (mounted) {
      setState(() {
        _isSending = false;
        optimisticMsg['status'] = success ? 'sent' : 'failed';
      });
      if (!success) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('WhatsApp dispatch failed — message not delivered.'),
            backgroundColor: Colors.redAccent,
            duration: Duration(seconds: 3),
          ),
        );
      }
      _loadThreads(silent: true);
    }
  }

  Future<void> _toggleAi(bool val) async {
    if (_selectedThread == null) return;
    HapticFeedback.selectionClick();
    final jid = _selectedThread!['remote_jid']?.toString() ?? '';

    setState(() {
      _selectedThread!['is_ai_handling'] = val;
    });

    final ok = await _api.toggleWhatsappAi(jid: jid, enable: val);
    if (!mounted) return;
    if (!ok) {
      setState(() {
        _selectedThread!['is_ai_handling'] = !val;
      });
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(val ? '🤖 AI Bot handling this devotee.' : '👤 Manual Ops: Human Manager took control.'),
          duration: const Duration(seconds: 2),
          backgroundColor: val ? const Color(0xFF0F766E) : const Color(0xFF1E293B),
        ),
      );
    }
  }

  void _polishMessage() {
    final currentText = _messageController.text.trim();
    if (currentText.isEmpty) return;

    String polished = currentText;

    if (!polished.contains('ॐ नमः शिवाय')) {
      polished = '🕉️ *ॐ नमः शिवाय* 🙏\n\n$polished';
    }
    if (!polished.toLowerCase().contains('har har mahadev') && !polished.contains('हर हर महादेव')) {
      polished = '$polished\n\nहर हर महादेव 🚩';
    }

    _messageController.text = polished;
    HapticFeedback.lightImpact();
  }

  List<Map<String, dynamic>> get _filteredThreads {
    return _threads.where((t) {
      final jid = t['remote_jid']?.toString() ?? '';
      final isGroup = jid.endsWith('@g.us');

      if (_activeFilter == 'direct') {
        if (isGroup) return false;
      } else if (_activeFilter == 'groups') {
        if (!isGroup) return false;
      } else if (_activeFilter == 'unread') {
        final unread = (t['unread_count'] is num) ? (t['unread_count'] as num).toInt() : 0;
        if (unread <= 0) return false;
      } else if (_activeFilter == 'gotra') {
        final gotra = t['gotra']?.toString() ?? '';
        if (gotra.isEmpty || gotra.toLowerCase() == 'unknown') return false;
      } else if (_activeFilter == 'ai') {
        if (t['is_ai_handling'] != true) return false;
      }
      return true;
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    final isDesktop = MediaQuery.of(context).size.width >= 900;

    return Scaffold(
      backgroundColor: const Color(0xFF0B141A),
      // Only render top AppBar on Desktop OR when on mobile thread list (never duplicate inside mobile chat)
      appBar: (isDesktop || _selectedThread == null) ? _buildMainAppBar() : null,
      body: isDesktop ? _buildDesktopLayout() : _buildMobileLayout(),
    );
  }

  PreferredSizeWidget _buildMainAppBar() {
    return AppBar(
      backgroundColor: const Color(0xFF111B21),
      elevation: 0,
      titleSpacing: 12,
      title: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(6),
            decoration: BoxDecoration(
              color: const Color(0xFF25D366).withValues(alpha: 0.15),
              borderRadius: BorderRadius.circular(8),
            ),
            child: const Icon(Icons.chat_bubble_rounded, color: Color(0xFF25D366), size: 17),
          ),
          const SizedBox(width: 8),
          const Flexible(
            child: Text(
              'WhatsApp CRM',
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15, color: Colors.white),
            ),
          ),
          const SizedBox(width: 8),
          _buildGatewayStatusBadge(),
        ],
      ),
      actions: [
        Consumer<LanguageProvider>(
          builder: (_, lang, __) => Center(
            child: InkWell(
              onTap: () => lang.toggleLanguage(),
              borderRadius: BorderRadius.circular(12),
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                decoration: BoxDecoration(
                  color: const Color(0xFF202C33),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: ManagerTheme.brandGold.withValues(alpha: 0.4), width: 0.8),
                ),
                child: Text(
                  lang.isHindi ? 'HI' : 'EN',
                  style: const TextStyle(color: ManagerTheme.brandGold, fontWeight: FontWeight.bold, fontSize: 11),
                ),
              ),
            ),
          ),
        ),
        IconButton(
          icon: const Icon(Icons.refresh_rounded, color: Colors.white70, size: 20),
          tooltip: 'Refresh Threads',
          onPressed: () {
            _loadGatewayStatus();
            _loadThreads(silent: true);
            if (_selectedThread != null) {
              _selectThread(_selectedThread!);
            }
          },
        ),
      ],
    );
  }

  Widget _buildGatewayStatusBadge() {
    final isConnected = _gatewayStatus['is_connected'] == true;
    final state = _gatewayStatus['connection_state']?.toString().toUpperCase() ?? 'OFFLINE';

    return InkWell(
      onTap: _showDeviceConnectionModal,
      borderRadius: BorderRadius.circular(20),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
        decoration: BoxDecoration(
          color: isConnected ? const Color(0xFF064E3B) : const Color(0xFF78350F),
          borderRadius: BorderRadius.circular(20),
          border: Border.all(
            color: isConnected ? const Color(0xFF10B981) : const Color(0xFFF59E0B),
            width: 0.8,
          ),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 6,
              height: 6,
              decoration: BoxDecoration(
                color: isConnected ? const Color(0xFF34D399) : const Color(0xFFFBBF24),
                shape: BoxShape.circle,
              ),
            ),
            const SizedBox(width: 6),
            Text(
              isConnected ? 'ONLINE' : state,
              style: TextStyle(
                fontSize: 10,
                fontWeight: FontWeight.w700,
                color: isConnected ? const Color(0xFF6EE7B7) : const Color(0xFFFDE68A),
                letterSpacing: 0.4,
              ),
            ),
            const SizedBox(width: 5),
            Icon(
              isConnected ? Icons.verified_rounded : Icons.qr_code_2_rounded,
              size: 13,
              color: isConnected ? const Color(0xFF6EE7B7) : const Color(0xFFFDE68A),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildMobileLayout() {
    if (_selectedThread != null) {
      return PopScope(
        canPop: false,
        onPopInvokedWithResult: (didPop, _) {
          if (didPop) return;
          setState(() => _selectedThread = null);
        },
        child: _buildChatPane(isMobile: true),
      );
    }
    return _buildThreadsPane();
  }

  Widget _buildDesktopLayout() {
    return Row(
      children: [
        SizedBox(
          width: 340,
          child: _buildThreadsPane(),
        ),
        const VerticalDivider(width: 1, color: Color(0xFF222D34)),
        Expanded(
          flex: 6,
          child: _selectedThread == null
              ? _buildEmptyState()
              : _buildChatPane(isMobile: false),
        ),
        if (_selectedThread != null) ...[
          const VerticalDivider(width: 1, color: Color(0xFF222D34)),
          SizedBox(
            width: 300,
            child: _buildDevoteeInspectorPane(),
          ),
        ],
      ],
    );
  }

  Widget _buildEmptyState() {
    return Container(
      color: const Color(0xFF0B141A),
      child: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                color: const Color(0xFF111B21),
                shape: BoxShape.circle,
                border: Border.all(color: const Color(0xFF222D34)),
              ),
              child: const Icon(Icons.chat_bubble_outline_rounded, color: Color(0xFF25D366), size: 40),
            ),
            const SizedBox(height: 16),
            const Text(
              'OnlinePuja Devotee Desk',
              style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18, color: Colors.white),
            ),
            const SizedBox(height: 6),
            const Text(
              'Select a conversation to view chat, sacred Gotra & live darshan.',
              style: TextStyle(color: Colors.white54, fontSize: 13),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildThreadsPane() {
    return Container(
      color: const Color(0xFF111B21),
      child: Column(
        children: [
          // Search Bar
          Padding(
            padding: const EdgeInsets.fromLTRB(12, 10, 12, 6),
            child: TextField(
              decoration: InputDecoration(
                hintText: 'Search Devotees or WhatsApp...',
                hintStyle: const TextStyle(color: Colors.white38, fontSize: 13),
                prefixIcon: const Icon(Icons.search, color: Colors.white38, size: 18),
                contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                filled: true,
                fillColor: const Color(0xFF202C33),
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(10), borderSide: BorderSide.none),
              ),
              style: const TextStyle(color: Colors.white, fontSize: 13),
              onChanged: (val) {
                _searchQuery = val;
                _threadSearchDebounce?.cancel();
                _threadSearchDebounce = Timer(const Duration(milliseconds: 350), () {
                  if (mounted) _loadThreads(silent: true);
                });
              },
            ),
          ),

          // Filter Chips
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
            child: Row(
              children: [
                _buildFilterChip('all', 'All'),
                const SizedBox(width: 6),
                _buildFilterChip('direct', 'Devotees 👤'),
                const SizedBox(width: 6),
                _buildFilterChip('unread', 'Unread'),
                const SizedBox(width: 6),
                _buildFilterChip('gotra', 'With Gotra 🕉️'),
                const SizedBox(width: 6),
                _buildFilterChip('groups', 'Groups 👥'),
                const SizedBox(width: 6),
                _buildFilterChip('ai', 'AI Bot 🤖'),
              ],
            ),
          ),
          const Divider(height: 1, color: Color(0xFF222D34)),

          // Thread List
          Expanded(
            child: _isLoadingThreads
                ? _buildThreadSkeletonList()
                : _filteredThreads.isEmpty
                    ? (_threads.isEmpty
                        ? Center(
                            child: Padding(
                              padding: const EdgeInsets.symmetric(horizontal: 32),
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Container(
                                    padding: const EdgeInsets.all(16),
                                    decoration: BoxDecoration(
                                      color: const Color(0xFF25D366).withValues(alpha: 0.1),
                                      shape: BoxShape.circle,
                                    ),
                                    child: const Icon(Icons.chat_bubble_outline_rounded, color: Color(0xFF25D366), size: 36),
                                  ),
                                  const SizedBox(height: 14),
                                  const Text(
                                    'No Devotee Chats Loaded',
                                    style: TextStyle(color: Colors.white, fontSize: 15, fontWeight: FontWeight.bold),
                                  ),
                                  const SizedBox(height: 6),
                                  const Text(
                                    'Tap below to sync live devotee chats from the WhatsApp gateway.',
                                    style: TextStyle(color: Colors.white54, fontSize: 12),
                                    textAlign: TextAlign.center,
                                  ),
                                  const SizedBox(height: 16),
                                  ElevatedButton.icon(
                                    onPressed: _loadThreads,
                                    icon: const Icon(Icons.refresh_rounded, size: 16),
                                    label: const Text('Sync Devotee Chats'),
                                    style: ElevatedButton.styleFrom(
                                      backgroundColor: const Color(0xFF005C4B),
                                      foregroundColor: Colors.white,
                                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
                                      padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 10),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          )
                        : Center(
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Icon(Icons.search_off_rounded, color: Colors.white.withValues(alpha: 0.35), size: 36),
                                const SizedBox(height: 10),
                                const Text('No conversations match this filter', style: TextStyle(color: Colors.white60, fontSize: 13, fontWeight: FontWeight.w600)),
                                const SizedBox(height: 6),
                                TextButton(
                                  onPressed: () => setState(() => _activeFilter = 'all'),
                                  child: const Text('Show All Conversations', style: TextStyle(color: Color(0xFF25D366), fontSize: 12)),
                                ),
                              ],
                            ),
                          ))
                    : ListView.separated(
                        itemCount: _filteredThreads.length,
                        separatorBuilder: (_, __) => const Divider(height: 1, color: Color(0xFF222D34)),
                        itemBuilder: (ctx, i) {
                          final th = _filteredThreads[i];
                          final isSelected = _selectedThread != null && _selectedThread!['remote_jid'] == th['remote_jid'];
                          final hasGotra = th['gotra'] != null && th['gotra'].toString().isNotEmpty && th['gotra'].toString().toLowerCase() != 'unknown';
                          final isAi = th['is_ai_handling'] == true;
                          final unread = (th['unread_count'] is num) ? (th['unread_count'] as num).toInt() : 0;
                          final jid = th['remote_jid']?.toString() ?? '';
                          final isGroup = jid.endsWith('@g.us');
                          String displayName = th['name']?.toString() ?? '';
                          final phone = th['phone']?.toString() ?? '';
                          if (displayName.isEmpty || displayName == 'Você' || displayName.toLowerCase() == 'voce') {
                            if (phone.isNotEmpty && phone != 'null') {
                              displayName = phone.startsWith('+') ? phone : '+$phone';
                            } else {
                              displayName = isGroup ? 'WhatsApp Community' : 'Devotee';
                            }
                          }
                          final lastMsg = th['last_message']?.toString() ?? '';
                          final timeStr = _formatRelativeTime(th['last_message_at']?.toString());

                          return ListTile(
                            selected: isSelected,
                            selectedTileColor: const Color(0xFF202C33),
                            dense: true,
                            contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 4),
                            leading: Stack(
                              children: [
                                CircleAvatar(
                                  radius: 20,
                                  backgroundColor: isGroup ? const Color(0xFF1E293B) : const Color(0xFF2A3942),
                                  child: isGroup
                                      ? const Icon(Icons.groups_rounded, color: Color(0xFF38BDF8), size: 19)
                                      : Text(
                                          displayName.isNotEmpty ? displayName[0].toUpperCase() : 'D',
                                          style: const TextStyle(color: ManagerTheme.brandGold, fontWeight: FontWeight.bold, fontSize: 14),
                                        ),
                                ),
                                if (isAi)
                                  Positioned(
                                    right: 0,
                                    bottom: 0,
                                    child: Container(
                                      padding: const EdgeInsets.all(2.5),
                                      decoration: const BoxDecoration(
                                        color: Color(0xFF0F766E),
                                        shape: BoxShape.circle,
                                      ),
                                      child: const Icon(Icons.smart_toy_rounded, size: 8, color: Colors.white),
                                    ),
                                  ),
                              ],
                            ),
                            title: Row(
                              children: [
                                Expanded(
                                  child: Text(
                                    displayName,
                                    style: TextStyle(
                                      fontWeight: unread > 0 ? FontWeight.w700 : FontWeight.w600,
                                      fontSize: 14,
                                      color: Colors.white,
                                    ),
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ),
                                if (hasGotra)
                                  Container(
                                    margin: const EdgeInsets.symmetric(horizontal: 4),
                                    padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1.5),
                                    decoration: BoxDecoration(
                                      color: ManagerTheme.brandGold.withValues(alpha: 0.15),
                                      borderRadius: BorderRadius.circular(4),
                                      border: Border.all(color: ManagerTheme.brandGold.withValues(alpha: 0.3), width: 0.6),
                                    ),
                                    child: Text(
                                      '🕉️ ${th['gotra']}',
                                      style: const TextStyle(fontSize: 9, color: ManagerTheme.brandGold, fontWeight: FontWeight.w600),
                                    ),
                                  ),
                                if (timeStr.isNotEmpty)
                                  Text(
                                    timeStr,
                                    style: TextStyle(
                                      fontSize: 10.5,
                                      color: unread > 0 ? const Color(0xFF25D366) : Colors.white38,
                                      fontWeight: unread > 0 ? FontWeight.bold : FontWeight.normal,
                                    ),
                                  ),
                              ],
                            ),
                            subtitle: Padding(
                              padding: const EdgeInsets.only(top: 2),
                              child: Row(
                                children: [
                                  Expanded(
                                    child: Text(
                                      lastMsg,
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: TextStyle(
                                        fontSize: 12.5,
                                        color: unread > 0 ? Colors.white70 : Colors.white54,
                                        fontWeight: unread > 0 ? FontWeight.w500 : FontWeight.normal,
                                      ),
                                    ),
                                  ),
                                  if (unread > 0)
                                    Container(
                                      margin: const EdgeInsets.only(left: 6),
                                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                      decoration: BoxDecoration(
                                        color: const Color(0xFF25D366),
                                        borderRadius: BorderRadius.circular(10),
                                      ),
                                      child: Text(
                                        '$unread',
                                        style: const TextStyle(color: Color(0xFF0B141A), fontSize: 10, fontWeight: FontWeight.bold),
                                      ),
                                    ),
                                ],
                              ),
                            ),
                            onTap: () => _selectThread(th),
                          );
                        },
                      ),
          ),
        ],
      ),
    );
  }

  Widget _buildFilterChip(String id, String label) {
    final isSelected = _activeFilter == id;
    return InkWell(
      onTap: () => setState(() => _activeFilter = id),
      borderRadius: BorderRadius.circular(16),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
        decoration: BoxDecoration(
          color: isSelected ? const Color(0xFF005C4B) : const Color(0xFF202C33),
          borderRadius: BorderRadius.circular(16),
          border: Border.all(
            color: isSelected ? const Color(0xFF25D366) : const Color(0xFF2A3942),
            width: 0.8,
          ),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 11,
            fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
            color: isSelected ? Colors.white : Colors.white70,
          ),
        ),
      ),
    );
  }

  String _formatRelativeTime(String? raw) {
    if (raw == null || raw.isEmpty) return '';
    try {
      final dt = DateTime.parse(raw);
      final now = DateTime.now();
      final diff = now.difference(dt);
      if (diff.inMinutes < 1) return 'Just now';
      if (diff.inMinutes < 60) return '${diff.inMinutes}m';
      if (diff.inHours < 24 && dt.day == now.day) {
        final hour = dt.hour % 12 == 0 ? 12 : dt.hour % 12;
        final minute = dt.minute.toString().padLeft(2, '0');
        final period = dt.hour >= 12 ? 'PM' : 'AM';
        return '$hour:$minute $period';
      }
      if (diff.inDays == 1 || (diff.inHours < 48 && dt.day == now.day - 1)) return 'Yesterday';
      return '${dt.day}/${dt.month}';
    } catch (_) {
      return '';
    }
  }

  Widget _buildThreadSkeletonList() {
    return ListView.separated(
      itemCount: 6,
      separatorBuilder: (_, __) => const Divider(height: 1, color: Color(0xFF222D34)),
      itemBuilder: (_, __) => Padding(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
        child: Row(
          children: [
            Container(
              width: 40,
              height: 40,
              decoration: const BoxDecoration(
                color: Color(0xFF202C33),
                shape: BoxShape.circle,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    width: 140,
                    height: 13,
                    decoration: BoxDecoration(
                      color: const Color(0xFF202C33),
                      borderRadius: BorderRadius.circular(4),
                    ),
                  ),
                  const SizedBox(height: 7),
                  Container(
                    width: double.infinity,
                    height: 11,
                    decoration: BoxDecoration(
                      color: const Color(0xFF182229),
                      borderRadius: BorderRadius.circular(4),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildChatPane({required bool isMobile}) {
    final t = _selectedThread!;

    return SafeArea(
      top: isMobile,
      bottom: false,
      child: Column(
        children: [
          // Premium Single Unified Chat Header
          _buildSingleChatHeader(isMobile: isMobile),
          _buildChatSubHeaderBar(t),
          if (_showInChatSearch) _buildInChatSearchBar(),
          const Divider(height: 1, color: Color(0xFF222D34)),

        // Message Canvas
        Expanded(
          child: _isLoadingMessages
              ? const Center(child: CircularProgressIndicator(color: ManagerTheme.brandGold, strokeWidth: 2))
              : _messages.isEmpty
                  ? Builder(
                      builder: (context) {
                        final lang = context.watch<LanguageProvider>();
                        return Center(
                      child: SingleChildScrollView(
                        padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 16),
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Container(
                              padding: const EdgeInsets.all(14),
                              decoration: BoxDecoration(
                                color: ManagerTheme.brandGold.withValues(alpha: 0.12),
                                shape: BoxShape.circle,
                              ),
                              child: const Icon(Icons.forum_outlined, color: ManagerTheme.brandGold, size: 32),
                            ),
                            const SizedBox(height: 12),
                            Text(
                              lang.bi('Start Sacred Conversation', 'आध्यात्मिक संवाद शुरू करें'),
                              style: const TextStyle(color: Colors.white, fontSize: 15, fontWeight: FontWeight.bold),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              lang.bi(
                                'Tap a quick starter below to pre-fill or send via Evolution WhatsApp.',
                                'नीचे दिए किसी भी त्वरित विकल्प पर टैप करके तुरंत संदेश भेजें।',
                              ),
                              textAlign: TextAlign.center,
                              style: const TextStyle(color: Colors.white54, fontSize: 11.5),
                            ),
                            const SizedBox(height: 16),
                            Wrap(
                              spacing: 8,
                              runSpacing: 8,
                              alignment: WrapAlignment.center,
                              children: [
                                ActionChip(
                                  backgroundColor: const Color(0xFF202C33),
                                  side: BorderSide(color: ManagerTheme.brandGold.withValues(alpha: 0.45)),
                                  label: Text(lang.bi('🙏 Panditji & ₹11 Deepdan', '🙏 पंडितजी व ₹11 दीपदान'), style: const TextStyle(color: Colors.white, fontSize: 11.5)),
                                  onPressed: () {
                                    final dName = _selectedThread?['name']?.toString() ?? 'Devotee';
                                    _messageController.text = '🕉️ *ॐ नमः शिवाय* 🙏\n\n${dName != "Devotee" ? "$dName जी, " : ""}काशी के प्रमाणित वेदपाठी पंडितजी बुकिंग या *₹11 काशी गंगा दीपदान* संकल्प के लिए यहाँ क्लिक करें:\nhttps://onlinepuja.live/panditji-booking';
                                  },
                                ),
                                ActionChip(
                                  backgroundColor: const Color(0xFF202C33),
                                  side: const BorderSide(color: Color(0xFF2A3942)),
                                  label: Text(lang.bi('📜 Free Kundli & Rashifal', '📜 निःशुल्क कुंडली व राशिफल'), style: const TextStyle(color: Colors.white, fontSize: 11.5)),
                                  onPressed: () {
                                    _messageController.text = '📜 *निःशुल्क वैदिक सेवाएं — OnlinePuja.live*\n\n• जन्म कुंडली: https://onlinepuja.live/kundali\n• कुंडली मिलान: https://onlinepuja.live/kundali-matching\n• दैनिक राशिफल: https://onlinepuja.live/horoscope';
                                  },
                                ),
                                ActionChip(
                                  backgroundColor: const Color(0xFF202C33),
                                  side: const BorderSide(color: Color(0xFF2A3942)),
                                  label: Text(lang.bi('🪔 Dakshina Proposal', '🪔 दक्षिणा प्रस्ताव'), style: const TextStyle(color: Colors.white, fontSize: 11.5)),
                                  onPressed: _showDakshinaProposalDialog,
                                ),
                                ActionChip(
                                  backgroundColor: ManagerTheme.brandGold.withValues(alpha: 0.18),
                                  side: BorderSide(color: ManagerTheme.brandGold.withValues(alpha: 0.6)),
                                  label: Text(lang.bi('✨ AI Smart Draft', '✨ AI स्मार्ट ड्राफ्ट'), style: const TextStyle(color: ManagerTheme.brandGold, fontSize: 11.5, fontWeight: FontWeight.bold)),
                                  onPressed: _handleAiCopilotTap,
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                    );
                  })
                  : Builder(
                      builder: (ctx) {
                        final q = _inChatSearchQuery.trim().toLowerCase();
                        final visibleMessages = q.isEmpty
                            ? _messages
                            : _messages.where((m) {
                                final body = m['message']?.toString().toLowerCase() ?? '';
                                return body.contains(q);
                              }).toList();

                        if (visibleMessages.isEmpty) {
                          return Center(
                            child: Text(
                              'No messages matching "$_inChatSearchQuery"',
                              style: const TextStyle(color: Colors.white54, fontSize: 13),
                            ),
                          );
                        }

                        return ListView.builder(
                          controller: _scrollController,
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                          itemCount: visibleMessages.length,
                          itemBuilder: (ctx, i) {
                            final msg = visibleMessages[i];
                            final isOutbound = msg['direction'] == 'outbound';
                            final isAi = msg['is_ai_generated'] == true;
                            final msgText = msg['message']?.toString() ?? '';
                            final hasMediaUrl = msg['media_url'] != null && msg['media_url'].toString().isNotEmpty;
                            final isMissingMediaPlaceholder = !hasMediaUrl && _isMediaPlaceholderText(msgText);

                            return Align(
                              alignment: isOutbound ? Alignment.centerRight : Alignment.centerLeft,
                              child: GestureDetector(
                                onLongPress: () => _showMessageActionsSheet(msg, isOutbound),
                                child: Container(
                                  margin: const EdgeInsets.only(bottom: 8),
                                  constraints: BoxConstraints(
                                    maxWidth: MediaQuery.of(context).size.width * (isMobile ? 0.78 : 0.65),
                                  ),
                                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                                  decoration: BoxDecoration(
                                    color: isOutbound ? const Color(0xFF005C4B) : const Color(0xFF202C33),
                                    borderRadius: BorderRadius.only(
                                      topLeft: const Radius.circular(10),
                                      topRight: const Radius.circular(10),
                                      bottomLeft: isOutbound ? const Radius.circular(10) : Radius.zero,
                                      bottomRight: isOutbound ? Radius.zero : const Radius.circular(10),
                                    ),
                                    border: Border.all(
                                      color: isOutbound ? const Color(0xFF0B6E59) : const Color(0xFF2A3942),
                                      width: 0.6,
                                    ),
                                  ),
                                  child: Column(
                                    crossAxisAlignment: isOutbound ? CrossAxisAlignment.end : CrossAxisAlignment.start,
                                    children: [
                                      if (isAi) ...[
                                        Row(
                                          mainAxisSize: MainAxisSize.min,
                                          children: [
                                            const Icon(Icons.smart_toy_rounded, size: 10, color: Color(0xFF5EEAD4)),
                                            const SizedBox(width: 4),
                                            Text(
                                              'AI Auto-Response',
                                              style: TextStyle(fontSize: 9.5, color: Colors.teal.shade200, fontWeight: FontWeight.bold),
                                            ),
                                          ],
                                        ),
                                        const SizedBox(height: 3),
                                      ],

                                      // Multi-Modal Media Rendering (Image / Video / Audio / Document)
                                      if (hasMediaUrl) ...[
                                        _buildMediaAttachmentCard(
                                          mediaUrl: msg['media_url'].toString(),
                                          mediaType: msg['media_type']?.toString() ?? 'image',
                                          isOutbound: isOutbound,
                                        ),
                                        const SizedBox(height: 6),
                                      ] else if (isMissingMediaPlaceholder) ...[
                                        _buildMissingMediaPlaceholderCard(msg, isOutbound),
                                        const SizedBox(height: 4),
                                      ],

                                      if (msgText.isNotEmpty && !isMissingMediaPlaceholder)
                                        Text(
                                          msgText,
                                          style: const TextStyle(color: Colors.white, fontSize: 13.5, height: 1.3),
                                        ),
                                const SizedBox(height: 3),
                                Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Text(
                                      _formatTime(msg['timestamp'] ?? msg['created_at']),
                                      style: const TextStyle(fontSize: 9.5, color: Colors.white54),
                                    ),
                                    if (isOutbound) ...[
                                      const SizedBox(width: 4),
                                      _buildOutboundStatusIcon(msg['status']?.toString() ?? 'sent'),
                                    ],
                                  ],
                                ),
                              ],
                            ),
                          ),
                          ),
                        );
                      },
                    );
                      },
                    ),
        ),

        // Intelligent Vedic Suggestion Pill Strip (Collapsible to maximize chat height)
        if (_showQuickTemplates) _buildIntelligentPillStrip(),

        // Clean Modern Message Input Bar
        _buildComposerBar(),
      ],
    ),
  );
}

  Widget _buildMediaAttachmentCard({
    required String mediaUrl,
    required String mediaType,
    required bool isOutbound,
  }) {
    final cleanType = mediaType.toLowerCase();

    if (cleanType == 'image') {
      return InkWell(
        onTap: () => _showImagePreviewDialog(mediaUrl),
        borderRadius: BorderRadius.circular(8),
        child: ClipRRect(
          borderRadius: BorderRadius.circular(8),
          child: Container(
            constraints: const BoxConstraints(maxWidth: 240, maxHeight: 200),
            color: Colors.black26,
            child: Image.network(
              mediaUrl,
              fit: BoxFit.cover,
              errorBuilder: (_, __, ___) => Container(
                padding: const EdgeInsets.all(12),
                color: Colors.black38,
                child: const Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(Icons.broken_image_rounded, color: Colors.white60, size: 20),
                    SizedBox(width: 8),
                    Text('View Image', style: TextStyle(color: Colors.white70, fontSize: 12)),
                  ],
                ),
              ),
            ),
          ),
        ),
      );
    }

    if (cleanType == 'video') {
      return InkWell(
        onTap: () async {
          final uri = Uri.parse(mediaUrl);
          if (await canLaunchUrl(uri)) launchUrl(uri);
        },
        borderRadius: BorderRadius.circular(8),
        child: Container(
          width: 240,
          padding: const EdgeInsets.all(10),
          decoration: BoxDecoration(
            color: Colors.black38,
            borderRadius: BorderRadius.circular(8),
            border: Border.all(color: ManagerTheme.brandGold.withValues(alpha: 0.4)),
          ),
          child: Row(
            children: [
              Container(
                width: 36,
                height: 36,
                decoration: const BoxDecoration(
                  shape: BoxShape.circle,
                  color: ManagerTheme.brandGold,
                ),
                child: const Icon(Icons.play_arrow_rounded, color: Colors.black, size: 22),
              ),
              const SizedBox(width: 10),
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Sacred Sankalp Video', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 12)),
                    SizedBox(height: 2),
                    Text('Tap to watch HD Reel', style: TextStyle(color: Colors.white54, fontSize: 10)),
                  ],
                ),
              ),
            ],
          ),
        ),
      );
    }

    if (cleanType == 'document') {
      return InkWell(
        onTap: () async {
          final uri = Uri.parse(mediaUrl);
          if (await canLaunchUrl(uri)) launchUrl(uri);
        },
        borderRadius: BorderRadius.circular(8),
        child: Container(
          width: 240,
          padding: const EdgeInsets.all(10),
          decoration: BoxDecoration(
            color: Colors.black38,
            borderRadius: BorderRadius.circular(8),
            border: Border.all(color: Colors.redAccent.withValues(alpha: 0.4)),
          ),
          child: const Row(
            children: [
              Icon(Icons.picture_as_pdf_rounded, color: Colors.redAccent, size: 28),
              SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Puja / Kundli Document', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 12)),
                    SizedBox(height: 2),
                    Text('Tap to open PDF', style: TextStyle(color: Colors.white54, fontSize: 10)),
                  ],
                ),
              ),
            ],
          ),
        ),
      );
    }

    // Audio Note Fallback
    return InkWell(
      onTap: () async {
        final uri = Uri.parse(mediaUrl);
        if (await canLaunchUrl(uri)) launchUrl(uri);
      },
      borderRadius: BorderRadius.circular(8),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
        decoration: BoxDecoration(
          color: Colors.black38,
          borderRadius: BorderRadius.circular(8),
        ),
        child: const Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.audiotrack_rounded, color: Color(0xFF25D366), size: 18),
            SizedBox(width: 8),
            Text('Audio Message (PTT)', style: TextStyle(color: Colors.white70, fontSize: 12)),
            SizedBox(width: 6),
            Icon(Icons.open_in_new_rounded, color: Colors.white38, size: 12),
          ],
        ),
      ),
    );
  }

  Widget _buildOutboundStatusIcon(String status) {
    switch (status.toLowerCase()) {
      case 'sending':
        return const Icon(Icons.access_time_rounded, size: 12, color: Colors.white54);
      case 'failed':
        return const Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.error_outline_rounded, size: 13, color: Colors.redAccent),
            SizedBox(width: 2),
            Text('Failed', style: TextStyle(fontSize: 9, color: Colors.redAccent, fontWeight: FontWeight.bold)),
          ],
        );
      case 'delivered':
        return const Icon(Icons.done_all, size: 13, color: Colors.white60);
      case 'read':
        return const Icon(Icons.done_all, size: 13, color: Color(0xFF53BDEB));
      case 'sent':
      default:
        return const Icon(Icons.done, size: 13, color: Colors.white60);
    }
  }

  bool _isMediaPlaceholderText(String text) {
    final clean = text.trim().toLowerCase();
    return clean == '📎 media message' ||
        clean == 'media message' ||
        clean == '[media]' ||
        clean == '[image]' ||
        clean == '[video]' ||
        clean == '[audio]' ||
        clean == '[document]';
  }

  Widget _buildMissingMediaPlaceholderCard(Map<String, dynamic> msg, bool isOutbound) {
    final rawType = (msg['media_type']?.toString() ?? '').toLowerCase();
    final IconData icon = rawType == 'video'
        ? Icons.videocam_rounded
        : rawType == 'audio'
            ? Icons.audiotrack_rounded
            : rawType == 'document'
                ? Icons.description_rounded
                : Icons.perm_media_rounded;
    final String label = rawType.isNotEmpty
        ? 'WhatsApp ${rawType[0].toUpperCase()}${rawType.substring(1)}'
        : 'WhatsApp Media Attachment';

    return Container(
      width: 220,
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
      decoration: BoxDecoration(
        color: Colors.black.withValues(alpha: 0.25),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: Colors.white.withValues(alpha: 0.14)),
      ),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(6),
            decoration: BoxDecoration(
              color: ManagerTheme.brandGold.withValues(alpha: 0.16),
              borderRadius: BorderRadius.circular(7),
            ),
            child: Icon(icon, color: ManagerTheme.brandGold, size: 16),
          ),
          const SizedBox(width: 8),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(color: Colors.white, fontSize: 11.5, fontWeight: FontWeight.w700),
                ),
                const Text(
                  'No cached preview',
                  style: TextStyle(color: Colors.white54, fontSize: 9.5),
                ),
              ],
            ),
          ),
          if (!isOutbound) ...[
            const SizedBox(width: 6),
            InkWell(
              onTap: () {
                _messageController.text =
                    '🕉️ *ॐ नमः शिवाय* 🙏\n\nकृपया यह फ़ोटो/मीडिया एक बार पुनः भेज दें ताकि हम तुरंत देख सकें। धन्यवाद! 🔱';
                HapticFeedback.lightImpact();
              },
              borderRadius: BorderRadius.circular(6),
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 4),
                decoration: BoxDecoration(
                  color: const Color(0xFF25D366).withValues(alpha: 0.15),
                  borderRadius: BorderRadius.circular(6),
                  border: Border.all(color: const Color(0xFF25D366).withValues(alpha: 0.4)),
                ),
                child: const Text(
                  'Resend',
                  style: TextStyle(color: Color(0xFF25D366), fontSize: 10, fontWeight: FontWeight.bold),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  void _showImagePreviewDialog(String mediaUrl) {
    showDialog(
      context: context,
      builder: (ctx) => Dialog(
        backgroundColor: Colors.black,
        insetPadding: const EdgeInsets.all(12),
        child: Stack(
          children: [
            InteractiveViewer(
              minScale: 0.5,
              maxScale: 4.0,
              child: Center(
                child: Image.network(
                  mediaUrl,
                  fit: BoxFit.contain,
                  errorBuilder: (_, __, ___) => const Padding(
                    padding: EdgeInsets.all(24),
                    child: Text('Unable to load image preview', style: TextStyle(color: Colors.white70)),
                  ),
                ),
              ),
            ),
            Positioned(
              top: 8,
              right: 8,
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  IconButton(
                    icon: const Icon(Icons.open_in_new_rounded, color: Colors.white),
                    tooltip: 'Open in Browser',
                    onPressed: () async {
                      final uri = Uri.parse(mediaUrl);
                      if (await canLaunchUrl(uri)) launchUrl(uri);
                    },
                  ),
                  IconButton(
                    icon: const Icon(Icons.close_rounded, color: Colors.white),
                    onPressed: () => Navigator.pop(ctx),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildInChatSearchBar() {
    final q = _inChatSearchQuery.trim().toLowerCase();
    final matches = q.isEmpty
        ? _messages.length
        : _messages.where((m) => (m['message']?.toString().toLowerCase() ?? '').contains(q)).length;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
      color: const Color(0xFF182229),
      child: Row(
        children: [
          const Icon(Icons.search_rounded, color: ManagerTheme.brandGold, size: 17),
          const SizedBox(width: 8),
          Expanded(
            child: TextField(
              controller: _inChatSearchController,
              autofocus: true,
              style: const TextStyle(color: Colors.white, fontSize: 13),
              decoration: const InputDecoration(
                hintText: 'Search messages in this conversation...',
                hintStyle: TextStyle(color: Colors.white38, fontSize: 12.5),
                border: InputBorder.none,
                isDense: true,
                contentPadding: EdgeInsets.symmetric(vertical: 6),
              ),
              onChanged: (val) => setState(() => _inChatSearchQuery = val),
            ),
          ),
          if (q.isNotEmpty)
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
              margin: const EdgeInsets.only(right: 6),
              decoration: BoxDecoration(
                color: ManagerTheme.brandGold.withValues(alpha: 0.16),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Text(
                '$matches',
                style: const TextStyle(color: ManagerTheme.brandGold, fontSize: 11, fontWeight: FontWeight.bold),
              ),
            ),
          IconButton(
            icon: const Icon(Icons.close_rounded, color: Colors.white54, size: 18),
            padding: EdgeInsets.zero,
            constraints: const BoxConstraints(),
            onPressed: () {
              setState(() {
                _showInChatSearch = false;
                _inChatSearchQuery = '';
                _inChatSearchController.clear();
              });
            },
          ),
        ],
      ),
    );
  }

  void _showMessageActionsSheet(Map<String, dynamic> msg, bool isOutbound) {
    final text = msg['message']?.toString().trim() ?? '';
    HapticFeedback.mediumImpact();
    showModalBottomSheet(
      context: context,
      backgroundColor: const Color(0xFF1E293B),
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(16))),
      builder: (ctx) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const SizedBox(height: 8),
            Container(width: 38, height: 4, decoration: BoxDecoration(color: Colors.white24, borderRadius: BorderRadius.circular(2))),
            const SizedBox(height: 8),
            ListTile(
              leading: const Icon(Icons.reply_rounded, color: ManagerTheme.brandGold),
              title: const Text('Reply / Quote Message', style: TextStyle(color: Colors.white, fontSize: 13.5, fontWeight: FontWeight.w600)),
              onTap: () {
                Navigator.pop(ctx);
                setState(() => _replyingTo = msg);
              },
            ),
            if (text.isNotEmpty)
              ListTile(
                leading: const Icon(Icons.copy_rounded, color: Colors.white70),
                title: const Text('Copy Text', style: TextStyle(color: Colors.white, fontSize: 13.5)),
                onTap: () {
                  Clipboard.setData(ClipboardData(text: text));
                  Navigator.pop(ctx);
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(content: Text('Message copied'), duration: Duration(seconds: 1)),
                  );
                },
              ),
            ListTile(
              leading: const Icon(Icons.auto_awesome, color: Color(0xFF25D366)),
              title: const Text('AI Draft Reply to This', style: TextStyle(color: Colors.white, fontSize: 13.5, fontWeight: FontWeight.w600)),
              onTap: () {
                Navigator.pop(ctx);
                _showAiSmartReplySheet(focusMessage: text);
              },
            ),
            if (!isOutbound)
              ListTile(
                leading: const Icon(Icons.person_add_alt_1_rounded, color: Color(0xFF38BDF8)),
                title: const Text('Save as Devotee Lead', style: TextStyle(color: Colors.white, fontSize: 13.5)),
                onTap: () async {
                  Navigator.pop(ctx);
                  final t = _selectedThread;
                  if (t == null) return;
                  final ok = await _api.createLead({
                    'name': t['name']?.toString() ?? 'WhatsApp Devotee',
                    'phone': t['phone']?.toString() ?? '',
                    'gotra': t['gotra']?.toString() ?? '',
                    'source': 'whatsapp',
                    'notes': text.isNotEmpty ? text : 'Saved from WhatsApp chat',
                  });
                  if (!mounted) return;
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(
                      content: Text(ok ? '✓ Saved to Devotee Leads' : 'Could not save lead'),
                      backgroundColor: ok ? const Color(0xFF0F766E) : Colors.redAccent,
                      duration: const Duration(seconds: 2),
                    ),
                  );
                },
              ),
            const SizedBox(height: 8),
          ],
        ),
      ),
    );
  }

  void _handleAiCopilotTap() {
    if (_messageController.text.trim().isNotEmpty) {
      _polishMessage();
      return;
    }
    _showAiSmartReplySheet();
  }

  void _showAiSmartReplySheet({String? focusMessage}) {
    final t = _selectedThread;
    if (t == null) return;
    final name = t['name']?.toString() ?? 'Devotee';
    final gotra = t['gotra']?.toString() ?? '';
    final stage = t['stage']?.toString() ?? 'Inquiry';

    final recentContext = _messages.length > 6 ? _messages.sublist(_messages.length - 6) : _messages;
    final transcript = recentContext
        .map((m) => '${m['direction'] == 'outbound' ? 'Manager' : 'Devotee'}: ${m['message'] ?? ''}')
        .join('\n');

    final List<String> fallbackSuggestions = [
      '🕉️ *ॐ नमः शिवाय* 🙏\n\n$name जी, कृपया बताएं आप किस विशेष पूजा या संकल्प (जैसे रुद्राभिषेक / महामृत्युंजय / दीपदान) के लिए जानकारी चाहते हैं? 🔱',
      '🕉️ *ॐ नमः शिवाय* 🙏\n\n$name जी, काशी विश्वनाथ धाम में आपके नाम व गोत्र से वैदिक संकल्प हेतु कृपया अपना गोत्र और परिवार के सदस्यों के नाम साझा करें। 🪔',
      '🕉️ *ॐ नमः शिवाय* 🙏\n\nधन्यवाद $name जी! हमारी वैदिक टीम शीघ्र ही आपसे संपर्क करेगी। आप सभी पूजा पैकेज यहाँ भी देख सकते हैं: https://onlinepuja.live/puja/category/list 🚩',
    ];

    showModalBottomSheet(
      context: context,
      backgroundColor: const Color(0xFF1E293B),
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(18))),
      builder: (ctx) {
        bool isLoading = true;
        List<String> suggestions = List.from(fallbackSuggestions);
        bool started = false;

        return StatefulBuilder(
          builder: (sheetCtx, setSheetState) {
            if (!started) {
              started = true;
              final prompt = 'Draft 3 short, warm WhatsApp replies for OnlinePuja.live manager.\n'
                  'Devotee: $name | Gotra: ${gotra.isEmpty ? "Unknown" : gotra} | Stage: $stage\n'
                  '${focusMessage != null && focusMessage.isNotEmpty ? "Focus message: $focusMessage\n" : ""}'
                  'Recent chat:\n$transcript\n\n'
                  'Return ONLY 3 numbered options separated by ---.';
              _api.chatWithMasterAi(prompt).then((res) {
                if (!sheetCtx.mounted) return;
                final raw = (res?['reply'] ?? res?['message'] ?? res?['response'] ?? '').toString().trim();
                final parsed = raw
                    .split('---')
                    .map((s) => s.replaceFirst(RegExp(r'^\s*\d+[\.\)]\s*'), '').trim())
                    .where((s) => s.length > 8)
                    .take(3)
                    .toList();
                setSheetState(() {
                  isLoading = false;
                  if (parsed.isNotEmpty) {
                    suggestions = parsed;
                  }
                });
              });
            }

            return SafeArea(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(16, 14, 16, 18),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        const Icon(Icons.auto_awesome, color: ManagerTheme.brandGold, size: 18),
                        const SizedBox(width: 8),
                        const Expanded(
                          child: Text(
                            'AI Smart Reply Copilot',
                            style: TextStyle(color: Colors.white, fontSize: 15, fontWeight: FontWeight.bold),
                          ),
                        ),
                        if (isLoading)
                          const SizedBox(
                            width: 16,
                            height: 16,
                            child: CircularProgressIndicator(strokeWidth: 2, color: ManagerTheme.brandGold),
                          ),
                      ],
                    ),
                    const SizedBox(height: 10),
                    ...suggestions.map((text) {
                      return Container(
                        margin: const EdgeInsets.only(bottom: 8),
                        child: InkWell(
                          onTap: () {
                            _messageController.text = text;
                            Navigator.pop(ctx);
                            HapticFeedback.lightImpact();
                          },
                          borderRadius: BorderRadius.circular(10),
                          child: Container(
                            width: double.infinity,
                            padding: const EdgeInsets.all(11),
                            decoration: BoxDecoration(
                              color: const Color(0xFF111B21),
                              borderRadius: BorderRadius.circular(10),
                              border: Border.all(color: const Color(0xFF2A3942)),
                            ),
                            child: Text(
                              text,
                              maxLines: 3,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(color: Colors.white70, fontSize: 12.5, height: 1.35),
                            ),
                          ),
                        ),
                      );
                    }),
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }

  Widget _buildSingleChatHeader({required bool isMobile}) {
    final t = _selectedThread!;
    final jid = t['remote_jid']?.toString() ?? '';
    final isGroup = jid.endsWith('@g.us');
    final name = (t['name'] != null && t['name'].toString().isNotEmpty && t['name'].toString() != 'Você')
        ? t['name'].toString()
        : (isGroup ? 'WhatsApp Group' : 'Devotee');
    final phone = t['phone']?.toString() ?? '';
    final gotra = t['gotra']?.toString() ?? '';

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
      color: const Color(0xFF111B21),
      child: SafeArea(
        top: false,
        bottom: false,
        child: Row(
          children: [
            if (isMobile)
              IconButton(
                icon: const Icon(Icons.arrow_back_rounded, color: Colors.white, size: 22),
                padding: EdgeInsets.zero,
                constraints: const BoxConstraints(),
                onPressed: () {
                  setState(() => _selectedThread = null);
                  widget.onChatFocusChanged?.call(false);
                },
              ),
            if (isMobile) const SizedBox(width: 8),

            // Devotee / Group Avatar
            InkWell(
              onTap: () => _showDevoteeDossierSheet(context),
              borderRadius: BorderRadius.circular(20),
              child: Stack(
                children: [
                  CircleAvatar(
                    radius: 19,
                    backgroundColor: isGroup ? const Color(0xFF1E293B) : const Color(0xFF2A3942),
                    child: isGroup
                        ? const Icon(Icons.groups_rounded, color: ManagerTheme.brandGold, size: 20)
                        : Text(
                            name.isNotEmpty ? name[0].toUpperCase() : 'D',
                            style: const TextStyle(color: ManagerTheme.brandGold, fontWeight: FontWeight.bold, fontSize: 14),
                          ),
                  ),
                  Positioned(
                    right: 0,
                    bottom: 0,
                    child: Container(
                      width: 9,
                      height: 9,
                      decoration: BoxDecoration(
                        color: const Color(0xFF25D366),
                        shape: BoxShape.circle,
                        border: Border.all(color: const Color(0xFF111B21), width: 1.5),
                      ),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 10),

            // Contact / Group Name & Subtitle
            Expanded(
              child: InkWell(
                onTap: () => _showDevoteeDossierSheet(context),
                borderRadius: BorderRadius.circular(6),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      name,
                      style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14.5, color: Colors.white),
                      overflow: TextOverflow.ellipsis,
                      maxLines: 1,
                      softWrap: false,
                    ),
                    const SizedBox(height: 2),
                    Text(
                      isGroup
                          ? '👥 WhatsApp Community Group'
                          : (phone.isNotEmpty ? (phone.startsWith('+') ? phone : '+$phone') : 'Direct Devotee'),
                      style: TextStyle(
                        fontSize: 11.5,
                        color: isGroup ? const Color(0xFF38BDF8) : Colors.white60,
                        fontWeight: isGroup ? FontWeight.w600 : FontWeight.normal,
                        letterSpacing: 0.3,
                      ),
                      overflow: TextOverflow.ellipsis,
                      maxLines: 1,
                      softWrap: false,
                    ),
                  ],
                ),
              ),
            ),

            // In-Chat Search Toggle
            IconButton(
              icon: Icon(
                _showInChatSearch ? Icons.search_off_rounded : Icons.search_rounded,
                color: _showInChatSearch ? ManagerTheme.brandGold : Colors.white70,
                size: 20,
              ),
              tooltip: 'Search in chat',
              onPressed: () {
                setState(() {
                  _showInChatSearch = !_showInChatSearch;
                  if (!_showInChatSearch) {
                    _inChatSearchQuery = '';
                    _inChatSearchController.clear();
                  }
                });
              },
            ),

            // Call Devotee Button (Only for direct individual devotee with valid phone number)
            if (!isGroup && phone.isNotEmpty && phone.length <= 15)
              IconButton(
                icon: const Icon(Icons.phone_rounded, color: Color(0xFF25D366), size: 20),
                tooltip: 'Call Devotee',
                onPressed: () {
                  final callProvider = Provider.of<CallProvider>(context, listen: false);
                  callProvider.startCall(
                    phoneNumber: phone,
                    customerName: name,
                    gotra: gotra,
                    pujaInterest: 'WhatsApp Inquiry',
                  );
                },
              ),

            // Devotee Dossier Info Button (Mobile only)
            if (isMobile)
              IconButton(
                icon: const Icon(Icons.info_outline_rounded, color: Colors.white70, size: 20),
                tooltip: 'Devotee Vedic Dossier',
                onPressed: () => _showDevoteeDossierSheet(context),
              ),
          ],
        ),
      ),
    );
  }

  Widget _buildChatSubHeaderBar(Map<String, dynamic> t) {
    final jid = t['remote_jid']?.toString() ?? '';
    final isGroup = jid.endsWith('@g.us');
    final gotra = t['gotra']?.toString() ?? '';
    final hasGotra = gotra.isNotEmpty && gotra.toLowerCase() != 'unknown';
    final pujaName = t['puja_name']?.toString() ?? '';
    final hasPuja = pujaName.isNotEmpty;
    final rawStage = t['stage']?.toString().trim() ?? '';
    final stage = rawStage.isNotEmpty
        ? rawStage
        : (isGroup ? 'Group Community' : (hasGotra ? 'Gotra Verified' : 'Inquiry / First Touch'));
    final isAi = t['is_ai_handling'] == true;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
      decoration: const BoxDecoration(
        color: Color(0xFF182229),
        border: Border(bottom: BorderSide(color: Color(0xFF222D34), width: 0.8)),
      ),
      child: Row(
        children: [
          if (isGroup)
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
              decoration: BoxDecoration(
                color: const Color(0xFF38BDF8).withValues(alpha: 0.15),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: const Color(0xFF38BDF8).withValues(alpha: 0.4), width: 0.8),
              ),
              child: const Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(Icons.forum_rounded, size: 11, color: Color(0xFF38BDF8)),
                  SizedBox(width: 4),
                  Text('Community Channel', style: TextStyle(fontSize: 10, color: Color(0xFF38BDF8), fontWeight: FontWeight.bold)),
                ],
              ),
            )
          else ...[
            _buildStageSelectorChip(stage),
            const SizedBox(width: 6),
            _buildMicroAiChip(isAi),
          ],
          const SizedBox(width: 8),
          if (!isGroup && hasGotra)
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2.5),
              decoration: BoxDecoration(
                color: ManagerTheme.brandGold.withValues(alpha: 0.15),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: ManagerTheme.brandGold.withValues(alpha: 0.35), width: 0.8),
              ),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Text('🕉️ ', style: TextStyle(fontSize: 9.5)),
                  Text(
                    'Gotra: $gotra',
                    style: const TextStyle(fontSize: 10, color: ManagerTheme.brandGold, fontWeight: FontWeight.bold),
                  ),
                ],
              ),
            ),
          if (hasPuja) ...[
            const SizedBox(width: 6),
            Expanded(
              child: Text(
                '🪔 $pujaName',
                style: const TextStyle(fontSize: 10, color: Colors.white70),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ),
          ] else
            const Spacer(),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2.5),
            decoration: BoxDecoration(
              color: const Color(0xFF25D366).withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(8),
            ),
            child: const Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(Icons.bolt_rounded, color: Color(0xFF25D366), size: 11),
                SizedBox(width: 3),
                Text(
                  'Evolution v2',
                  style: TextStyle(fontSize: 9.5, color: Color(0xFF25D366), fontWeight: FontWeight.w700),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildStageSelectorChip(String currentStage) {
    return InkWell(
      onTap: _showStagePickerSheet,
      borderRadius: BorderRadius.circular(16),
      child: Container(
        margin: const EdgeInsets.symmetric(horizontal: 4),
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
        decoration: BoxDecoration(
          color: const Color(0xFF0284C7).withValues(alpha: 0.2),
          borderRadius: BorderRadius.circular(16),
          border: Border.all(
            color: const Color(0xFF38BDF8),
            width: 0.8,
          ),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.stars_rounded, size: 12, color: Color(0xFF38BDF8)),
            const SizedBox(width: 4),
            Text(
              currentStage,
              style: const TextStyle(
                fontSize: 10.5,
                fontWeight: FontWeight.bold,
                color: Color(0xFF7DD3FC),
              ),
            ),
            const SizedBox(width: 2),
            const Icon(Icons.arrow_drop_down, size: 14, color: Color(0xFF38BDF8)),
          ],
        ),
      ),
    );
  }

  void _showStagePickerSheet() {
    if (_selectedThread == null) return;
    final stages = [
      {'key': 'inquiry', 'label': 'Inquiry / First Touch', 'color': Colors.blue},
      {'key': 'gotra_verified', 'label': 'Gotra Verified', 'color': Colors.amber},
      {'key': 'sankalp_booked', 'label': 'Sankalp Booked', 'color': const Color(0xFF10B981)},
      {'key': 'puja_live', 'label': 'Puja Live Streaming', 'color': Colors.purpleAccent},
      {'key': 'prasad_shipped', 'label': 'Prasad Shipped (AWB)', 'color': const Color(0xFF25D366)},
    ];

    showModalBottomSheet(
      context: context,
      backgroundColor: const Color(0xFF1E293B),
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(16))),
      builder: (ctx) {
        return SafeArea(
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 16, horizontal: 16),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Row(
                  children: [
                    Icon(Icons.alt_route_rounded, color: ManagerTheme.brandGold, size: 18),
                    SizedBox(width: 8),
                    Text('Update Devotee Pipeline Stage', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 15, color: Colors.white)),
                  ],
                ),
                const SizedBox(height: 12),
                ...stages.map((s) {
                  final color = s['color'] as Color;
                  return ListTile(
                    dense: true,
                    leading: Icon(Icons.check_circle_outline_rounded, color: color, size: 18),
                    title: Text(s['label'] as String, style: const TextStyle(color: Colors.white, fontSize: 13, fontWeight: FontWeight.bold)),
                    onTap: () async {
                      final chosen = s['label'] as String;
                      Navigator.pop(ctx);
                      setState(() {
                        _selectedThread!['stage'] = chosen;
                      });
                      final jid = _selectedThread!['remote_jid']?.toString() ?? '';
                      if (jid.isNotEmpty) {
                        _api.updateWhatsappStage(jid: jid, stage: chosen);
                      }
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(
                          content: Text('✓ Devotee transitioned to: $chosen (Saved)'),
                          backgroundColor: color,
                          duration: const Duration(seconds: 2),
                        ),
                      );
                    },
                  );
                }),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildMicroAiChip(bool isAi) {
    return InkWell(
      onTap: () => _toggleAi(!isAi),
      borderRadius: BorderRadius.circular(16),
      child: Container(
        margin: const EdgeInsets.symmetric(horizontal: 4),
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
        decoration: BoxDecoration(
          color: isAi ? const Color(0xFFDC2626).withValues(alpha: 0.2) : const Color(0xFFF59E0B).withValues(alpha: 0.2),
          borderRadius: BorderRadius.circular(16),
          border: Border.all(
            color: isAi ? const Color(0xFFEF4444) : const Color(0xFFFBBF24),
            width: 0.8,
          ),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(
              isAi ? Icons.power_settings_new_rounded : Icons.person_rounded,
              size: 13,
              color: isAi ? const Color(0xFFF87171) : const Color(0xFFFDE68A),
            ),
            const SizedBox(width: 4),
            Text(
              isAi ? 'Kill AI' : 'Human · Resume AI',
              style: TextStyle(
                fontSize: 10.5,
                fontWeight: FontWeight.bold,
                color: isAi ? const Color(0xFFF87171) : const Color(0xFFFDE68A),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildIntelligentPillStrip() {
    final t = _selectedThread!;
    final jid = t['remote_jid']?.toString() ?? '';
    final isGroup = jid.endsWith('@g.us');
    final name = t['name']?.toString() ?? (isGroup ? 'Group Members' : 'Devotee');
    final gotra = t['gotra']?.toString() ?? 'Kashyap';

    final List<Map<String, String>> templates = isGroup
        ? [
            {
              'label': '📢 Community Announcement',
              'text': '🕉️ *ॐ नमः शिवाय* 🙏\n\nसमस्त धर्मप्रेमी भक्तजनों को काशी विश्वनाथ धाम से पावन प्रातःकालीन मंगलकामनाएं। आज के विशेष वैदिक अनुष्ठान एवं दर्शन का विवरण प्रस्तुत है। 🔱\n\nहर हर महादेव 🚩',
            },
            {
              'label': '🪔 Daily Aarti Live',
              'text': '🕉️ *ॐ नमः शिवाय* 🙏\n\nकाशी विश्वनाथ धाम एवं दशाश्वमेध घाट संध्या महाआरती का सीधा दर्शन: https://onlinepuja.live 🪔\n\nहर हर महादेव 🚩',
            },
            {
              'label': '🔱 Vedic Wisdom & Upay',
              'text': '🕉️ *ॐ नमः शिवाय* 🙏\n\nआज का पावन विचार: धर्म की रक्षा से ही समाज और परिवार में शांति व समृद्धि का वास होता है। गौ सेवा एवं अन्नदान ही सबसे बड़ा पुण्य है। 🚩',
            },
            {
              'label': '📦 Kashi Mahaprasad',
              'text': '🕉️ *ॐ नमः शिवाय* 🙏\n\nकाशी विश्वनाथ धाम का सिद्ध महाप्रसाद (रुद्राक्ष, भस्म एवं गंगाजल) अपने घर मंगाने हेतु संपर्क करें: https://onlinepuja.live/puja/category/list 🔱',
            },
          ]
        : [
            {
              'label': '🙏 Panditji & ₹11 Deepdan',
              'text': '🕉️ *ॐ नमः शिवाय* 🙏\n\n$name जी, काशी के प्रमाणित वेदपाठी पंडितजी बुकिंग या *₹11 काशी गंगा दीपदान* संकल्प के लिए यहाँ क्लिक करें: https://onlinepuja.live/panditji-booking 🔱',
            },
            {
              'label': '📜 Free Kundli & Rashifal',
              'text': '📜 *निःशुल्क वैदिक सेवाएं — OnlinePuja.live* 🙏\n\n$name जी, अपनी निःशुल्क जन्म कुंडली एवं दैनिक राशिफल यहाँ देखें:\n• कुंडली: https://onlinepuja.live/kundali\n• राशिफल: https://onlinepuja.live/horoscope',
            },
            {
              'label': '🪔 Sankalp Darshan',
              'text': '🕉️ *ॐ नमः शिवाय* 🙏\n\n$name जी, काशी विश्वनाथ धाम एवं दशाश्वमेध घाट पर आपके ($gotra गोत्र) के नाम से वैदिक संकल्प संपन्न किया गया है। लाइव गर्भगृह दर्शन वीडियो संलग्न है। 🔱',
            },
            {
              'label': '💳 Rudrabhishek Proposal',
              'text': '🕉️ *ॐ नमः शिवाय* 🙏\n\n$name जी, काशी विश्वनाथ रुद्राभिषेक पूजा (₹1,501) एवं सभी वैदिक अनुष्ठान यहाँ बुक करें: https://onlinepuja.live/puja/rudrabhishek-puja-in-varanasi',
            },
            {
              'label': '📦 Prasad Consignment',
              'text': '🕉️ *ॐ नमः शिवाय* 🙏\n\n$name जी, आपका सिद्ध महाप्रसाद (काशी भस्म, रुद्राक्ष एवं गंगाजल) भारतीय डाक (Speed Post) द्वारा प्रेषित कर दिया गया है। काशी से सादर मंगलकामनाएं!',
            },
            {
              'label': '🕉️ Gotra Verification',
              'text': '🕉️ *ॐ नमः शिवाय* 🙏\n\n$name जी, कृपया अपने परिवार के सदस्यों के नाम एवं पावन गोत्र साझा करें ताकि विद्वान वेदपाठी ब्राह्मणों द्वारा संकल्प में उनका पाठ किया जा सके।',
            },
          ];

    return Container(
      color: const Color(0xFF111B21),
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      child: SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Row(
          children: templates.map((tmpl) {
            return Container(
              margin: const EdgeInsets.only(right: 6),
              child: ActionChip(
                backgroundColor: const Color(0xFF202C33),
                side: const BorderSide(color: Color(0xFF2A3942), width: 0.8),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                label: Text(
                  tmpl['label']!,
                  style: const TextStyle(color: Colors.white70, fontSize: 11, fontWeight: FontWeight.w500),
                ),
                onPressed: () {
                  _messageController.text = tmpl['text']!;
                  HapticFeedback.lightImpact();
                },
              ),
            );
          }).toList(),
        ),
      ),
    );
  }

  Widget _buildComposerBar() {
    final devoteeName = _selectedThread?['name']?.toString() ?? 'Devotee';
    final replyMsg = _replyingTo?['message']?.toString().trim() ?? '';

    return Container(
      padding: const EdgeInsets.fromLTRB(6, 4, 6, 6),
      color: const Color(0xFF111B21),
      child: SafeArea(
        top: false,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (_replyingTo != null)
              Container(
                margin: const EdgeInsets.only(bottom: 6, left: 6, right: 6),
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                decoration: BoxDecoration(
                  color: const Color(0xFF1F2C34),
                  borderRadius: BorderRadius.circular(10),
                  border: const Border(
                    left: BorderSide(color: ManagerTheme.brandGold, width: 3),
                  ),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            _replyingTo!['direction'] == 'outbound' ? 'Replying to You' : 'Replying to $devoteeName',
                            style: const TextStyle(color: ManagerTheme.brandGold, fontSize: 10.5, fontWeight: FontWeight.bold),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            replyMsg.isEmpty ? 'Media attachment' : replyMsg,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(color: Colors.white70, fontSize: 11.5),
                          ),
                        ],
                      ),
                    ),
                    IconButton(
                      icon: const Icon(Icons.close_rounded, color: Colors.white54, size: 16),
                      padding: EdgeInsets.zero,
                      constraints: const BoxConstraints(),
                      onPressed: () => setState(() => _replyingTo = null),
                    ),
                  ],
                ),
              ),
            Row(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
            // Quick Attachment / Actions Menu
            IconButton(
              icon: const Icon(Icons.add_circle_outline_rounded, color: Colors.white70, size: 21),
              tooltip: 'Attach Puja / Payment Link',
              padding: const EdgeInsets.all(6),
              constraints: const BoxConstraints(),
              onPressed: _showQuickAttachmentsSheet,
            ),
            IconButton(
              icon: Icon(
                Icons.bolt_rounded,
                color: _showQuickTemplates ? ManagerTheme.brandGold : Colors.white54,
                size: 20,
              ),
              tooltip: 'Quick Vedic Templates',
              padding: const EdgeInsets.all(6),
              constraints: const BoxConstraints(),
              onPressed: () => setState(() => _showQuickTemplates = !_showQuickTemplates),
            ),
            const SizedBox(width: 2),

            // Message TextField with Polish Icon
            Expanded(
              child: Container(
                decoration: BoxDecoration(
                  color: const Color(0xFF202C33),
                  borderRadius: BorderRadius.circular(22),
                  border: Border.all(color: const Color(0xFF2A3942), width: 0.8),
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    Expanded(
                      child: TextField(
                        controller: _messageController,
                        minLines: 1,
                        maxLines: 6,
                        decoration: InputDecoration(
                          hintText: 'Message $devoteeName...',
                          hintStyle: const TextStyle(color: Colors.white38, fontSize: 13.5),
                          contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                          border: InputBorder.none,
                          isDense: true,
                        ),
                        style: const TextStyle(color: Colors.white, fontSize: 13.5, height: 1.35),
                        onSubmitted: (_) => _sendMessage(),
                      ),
                    ),
                    if (_messageController.text.isNotEmpty)
                      IconButton(
                        icon: const Icon(Icons.close_rounded, color: Colors.white38, size: 15),
                        tooltip: 'Clear Draft',
                        padding: const EdgeInsets.all(6),
                        constraints: const BoxConstraints(),
                        onPressed: () => setState(() => _messageController.clear()),
                      ),
                    IconButton(
                      icon: const Icon(Icons.auto_awesome, color: ManagerTheme.brandGold, size: 16),
                      tooltip: 'AI Smart Reply & Vedic Polish',
                      padding: const EdgeInsets.all(8),
                      constraints: const BoxConstraints(),
                      onPressed: _handleAiCopilotTap,
                    ),
                    const SizedBox(width: 4),
                  ],
                ),
              ),
            ),
            const SizedBox(width: 8),

            // WhatsApp Send Button (Always unobstructed)
            CircleAvatar(
              radius: 20,
              backgroundColor: const Color(0xFF25D366),
              child: IconButton(
                icon: _isSending
                    ? const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.black))
                    : const Icon(Icons.send_rounded, color: Colors.black, size: 18),
                padding: EdgeInsets.zero,
                onPressed: _isSending ? null : () => _sendMessage(),
              ),
            ),
          ],
        ),
          ],
        ),
      ),
    );
  }

  void _showQuickAttachmentsSheet() {
    final t = _selectedThread!;
    final name = t['name']?.toString() ?? 'Devotee';

    showModalBottomSheet(
      context: context,
      backgroundColor: const Color(0xFF1E293B),
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(16))),
      builder: (ctx) {
        return SafeArea(
          child: SingleChildScrollView(
            padding: const EdgeInsets.symmetric(vertical: 12),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(width: 40, height: 4, decoration: BoxDecoration(color: Colors.white24, borderRadius: BorderRadius.circular(2))),
                const SizedBox(height: 12),
                const Text('Sacred Media & Real Service Inserts', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 15, color: Colors.white)),
                const SizedBox(height: 10),
                ListTile(
                  leading: const CircleAvatar(backgroundColor: Color(0xFFEA580C), child: Icon(Icons.temple_hindu_rounded, color: Colors.white, size: 20)),
                  title: const Text('🙏 Panditji Booking & ₹11 Deepdan', style: TextStyle(color: Colors.white, fontSize: 13.5, fontWeight: FontWeight.bold)),
                  subtitle: const Text('Send verified Panditji booking & ₹11 Kashi Ganga Deepdan link', style: TextStyle(color: Colors.white54, fontSize: 11)),
                  onTap: () {
                    Navigator.pop(ctx);
                    _messageController.text = '🕉️ *ॐ नमः शिवाय* 🙏\n\n${(name.isNotEmpty && name != "Devotee") ? "$name जी, " : ""}काशी के प्रमाणित वेदपाठी पंडितजी से घर/मंदिर/ऑनलाइन पूजा करवाने या *₹11 काशी गंगा दीपदान* संकल्प लेने के लिए अभी बुक करें:\n\n🔗 https://onlinepuja.live/panditji-booking\n\nहर हर महादेव! 🔱';
                  },
                ),
                ListTile(
                  leading: const CircleAvatar(backgroundColor: ManagerTheme.brandGold, child: Icon(Icons.stars_rounded, color: Colors.black, size: 20)),
                  title: const Text('🪔 Send Puja & Dakshina Proposal', style: TextStyle(color: Colors.white, fontSize: 13.5, fontWeight: FontWeight.bold)),
                  subtitle: const Text('Rudrabhishek (₹1,501), Pitru Dosh (₹2,500), Mahamrityunjay (₹3,501)', style: TextStyle(color: Colors.white54, fontSize: 11)),
                  onTap: () {
                    Navigator.pop(ctx);
                    _showDakshinaProposalDialog();
                  },
                ),
                ListTile(
                  leading: const CircleAvatar(backgroundColor: Color(0xFF7C3AED), child: Icon(Icons.auto_awesome_rounded, color: Colors.white, size: 20)),
                  title: const Text('✨ Free Kundli, Horoscope & App Link', style: TextStyle(color: Colors.white, fontSize: 13.5, fontWeight: FontWeight.bold)),
                  subtitle: const Text('Share Free Janam Kundli, Matching, Rashifal & OnlinePuja App', style: TextStyle(color: Colors.white54, fontSize: 11)),
                  onTap: () {
                    Navigator.pop(ctx);
                    _messageController.text = '🕉️ *निःशुल्क वैदिक सेवाएं — OnlinePuja.live* 🙏\n\n• 🪔 ₹11 काशी दीपदान एवं पंडितजी बुकिंग: https://onlinepuja.live/panditji-booking\n• 📜 निःशुल्क जन्म कुंडली: https://onlinepuja.live/kundali\n• 💑 कुंडली मिलान: https://onlinepuja.live/kundali-matching\n• 🌟 दैनिक राशिफल (Horoscope): https://onlinepuja.live/horoscope';
                  },
                ),
                ListTile(
                  leading: const CircleAvatar(backgroundColor: Color(0xFF1D4ED8), child: Icon(Icons.videocam_rounded, color: Colors.white, size: 20)),
                  title: const Text('📹 Send Sankalp / Aarti Video (HD MP4)', style: TextStyle(color: Colors.white, fontSize: 13.5, fontWeight: FontWeight.bold)),
                  subtitle: const Text('Attach Kashi Ganga Aarti or Sankalp video proof via Evolution API', style: TextStyle(color: Colors.white54, fontSize: 11)),
                  onTap: () {
                    Navigator.pop(ctx);
                    _showSendMediaDialog('video');
                  },
                ),
                ListTile(
                  leading: const CircleAvatar(backgroundColor: Color(0xFF0F766E), child: Icon(Icons.add_photo_alternate_rounded, color: Colors.white, size: 20)),
                  title: const Text('📸 Send Sanctum Darshan Photo', style: TextStyle(color: Colors.white, fontSize: 13.5, fontWeight: FontWeight.bold)),
                  subtitle: const Text('Send darshan photo from Kashi Vishwanath / Puja altar', style: TextStyle(color: Colors.white54, fontSize: 11)),
                  onTap: () {
                    Navigator.pop(ctx);
                    _showSendMediaDialog('image');
                  },
                ),
                ListTile(
                  leading: const CircleAvatar(backgroundColor: Colors.redAccent, child: Icon(Icons.picture_as_pdf_rounded, color: Colors.white, size: 20)),
                  title: const Text('📜 Send Kundli / Puja Report PDF', style: TextStyle(color: Colors.white, fontSize: 13.5, fontWeight: FontWeight.bold)),
                  subtitle: const Text('Attach Janam Kundli PDF or Puja Sankalp certificate', style: TextStyle(color: Colors.white54, fontSize: 11)),
                  onTap: () {
                    Navigator.pop(ctx);
                    _showSendMediaDialog('document');
                  },
                ),
                ListTile(
                  leading: const CircleAvatar(backgroundColor: Color(0xFFB45309), child: Icon(Icons.local_shipping_rounded, color: Colors.white, size: 20)),
                  title: const Text('📦 Prasad Tracking Consignment AWB', style: TextStyle(color: Colors.white, fontSize: 13.5)),
                  subtitle: const Text('Send India Post Speed Post consignment tracking', style: TextStyle(color: Colors.white54, fontSize: 11)),
                  onTap: () {
                    Navigator.pop(ctx);
                    _messageController.text = '🕉️ *ॐ नमः शिवाय* 🙏\n\n$name जी, आपका सिद्ध महाप्रसाद भारतीय डाक (Speed Post) द्वारा प्रेषित कर दिया गया है। Consignment AWB: <ENTER_AWB_NUMBER>। ट्रैकिंग: https://www.indiapost.gov.in';
                  },
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  void _showDakshinaProposalDialog() {
    final t = _selectedThread!;
    final name = t['name']?.toString() ?? 'Devotee';
    final gotra = t['gotra']?.toString() ?? 'Kashyap';

    String selectedPuja = 'काशी विश्वनाथ रुद्राभिषेक पूजा';
    String bookingUrl = 'https://onlinepuja.live/puja/rudrabhishek-puja-in-varanasi';
    int selectedAmount = 1501;

    final pujas = [
      {'title': 'काशी गंगा ₹11 दीपदान संकल्प', 'url': 'https://onlinepuja.live/panditji-booking', 'defaultAmount': 11},
      {'title': 'ऑनलाइन / गृह पंडितजी बुकिंग', 'url': 'https://onlinepuja.live/panditji-booking', 'defaultAmount': 1100},
      {'title': 'काशी विश्वनाथ रुद्राभिषेक पूजा', 'url': 'https://onlinepuja.live/puja/rudrabhishek-puja-in-varanasi', 'defaultAmount': 1501},
      {'title': 'पितृ दोष निवारण पूजा (काशी)', 'url': 'https://onlinepuja.live/puja/pitru-dosh-nivaran-puja-in-varanasi', 'defaultAmount': 2500},
      {'title': 'महामृत्युंजय मंत्र जाप (1.25 लाख)', 'url': 'https://onlinepuja.live/puja/mahamrityunjay-jaap-in-varanasi', 'defaultAmount': 3501},
      {'title': 'नारायण नागबली पूजा (काशी)', 'url': 'https://onlinepuja.live/puja/narayan-nagbali-puja-in-varanasi', 'defaultAmount': 4500},
    ];

    final amounts = [11, 501, 1100, 1501, 2500, 3501, 4500, 5100];

    showDialog(
      context: context,
      builder: (dialogCtx) {
        return StatefulBuilder(
          builder: (context, setDialogState) {
            final proposalText = '🕉️ *ॐ नमः शिवाय* 🙏'
                '${(name.isNotEmpty && name != "Devotee") ? " $name जी!" : ""}\n\n'
                'काशी के विद्वान वेदपाठी पुरोहितों द्वारा आपके एवं आपके परिवार ($gotra गोत्र) के कल्याण हेतु विशेष संकल्प:\n\n'
                '🪔 सेवा/अनुष्ठान: $selectedPuja\n'
                '🔱 तीर्थ: काशी विश्वनाथ धाम एवं गंगा घाट\n'
                '💰 दक्षिणा: ₹${selectedAmount.toString().replaceAllMapped(RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'), (m) => '${m[1]},')}/-\n\n'
                '👇 अभी ऑनलाइन बुक करें:\n'
                '$bookingUrl\n\n'
                'हर हर महादेव! 🔱';

            return AlertDialog(
              backgroundColor: const Color(0xFF1E293B),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
              title: const Row(
                children: [
                  Icon(Icons.stars_rounded, color: ManagerTheme.brandGold, size: 22),
                  SizedBox(width: 8),
                  Text('Sacred Dakshina Proposal', style: TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.bold)),
                ],
              ),
              content: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text('Select Real Service / Puja', style: TextStyle(color: Colors.white70, fontSize: 12, fontWeight: FontWeight.bold)),
                    const SizedBox(height: 6),
                    ...pujas.map((p) {
                      final isSel = selectedPuja == p['title'];
                      return InkWell(
                        onTap: () {
                          setDialogState(() {
                            selectedPuja = p['title'] as String;
                            bookingUrl = p['url'] as String;
                            selectedAmount = p['defaultAmount'] as int;
                          });
                        },
                        child: Container(
                          margin: const EdgeInsets.only(bottom: 6),
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                          decoration: BoxDecoration(
                            color: isSel ? ManagerTheme.brandGold.withValues(alpha: 0.15) : Colors.white.withValues(alpha: 0.05),
                            borderRadius: BorderRadius.circular(8),
                            border: Border.all(color: isSel ? ManagerTheme.brandGold : Colors.white12),
                          ),
                          child: Text(
                            p['title'] as String,
                            style: TextStyle(color: isSel ? Colors.white : Colors.white70, fontSize: 12, fontWeight: FontWeight.bold),
                          ),
                        ),
                      );
                    }),
                    const SizedBox(height: 10),

                    const Text('Select Dakshina Amount (₹)', style: TextStyle(color: Colors.white70, fontSize: 12, fontWeight: FontWeight.bold)),
                    const SizedBox(height: 6),
                    Wrap(
                      spacing: 8,
                      runSpacing: 6,
                      children: amounts.map((amt) {
                        final isSel = selectedAmount == amt;
                        return ChoiceChip(
                          label: Text('₹$amt'),
                          selected: isSel,
                          selectedColor: ManagerTheme.brandGold,
                          labelStyle: TextStyle(color: isSel ? Colors.black : Colors.white, fontWeight: FontWeight.bold, fontSize: 11),
                          backgroundColor: const Color(0xFF0F172A),
                          onSelected: (_) => setDialogState(() => selectedAmount = amt),
                        );
                      }).toList(),
                    ),
                    const SizedBox(height: 12),

                    Container(
                      padding: const EdgeInsets.all(10),
                      decoration: BoxDecoration(
                        color: const Color(0xFF0F172A),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(proposalText, style: const TextStyle(color: Colors.white70, fontSize: 11, height: 1.4)),
                    ),
                  ],
                ),
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.pop(dialogCtx),
                  child: const Text('Cancel', style: TextStyle(color: Colors.white60)),
                ),
                ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: ManagerTheme.brandGold,
                    foregroundColor: Colors.black,
                  ),
                  onPressed: () {
                    Navigator.pop(dialogCtx);
                    _sendMessage(proposalText);
                  },
                  child: const Text('Send to WhatsApp', style: TextStyle(fontWeight: FontWeight.bold)),
                ),
              ],
            );
          },
        );
      },
    );
  }

  void _showSendMediaDialog(String mediaType) {
    final t = _selectedThread!;
    final jid = t['remote_jid']?.toString() ?? '';
    final phone = t['phone']?.toString() ?? '';
    final name = t['name']?.toString() ?? 'Devotee';

    String defaultUrl = 'https://onlinepuja.live/storage/reels/dev_diwali_cinematic_master_reel.mp4';
    String defaultCaption = 'हर हर महादेव $name जी! 🙏 दशाश्वमेध घाट, काशी से आपके परिवार के कल्याण हेतु पावन संकल्प दर्शन। 🪔';

    if (mediaType == 'image') {
      defaultUrl = 'https://onlinepuja.live/storage/images/onlinepuja-logo-web.png';
      defaultCaption = '🕉️ *ॐ नमः शिवाय* 🙏\n\n$name जी, काशी विश्वनाथ धाम से पावन दर्शन एवं बिल्वपत्र अर्पण। 🔱';
    } else if (mediaType == 'document') {
      defaultUrl = '';
      defaultCaption = '🕉️ *ॐ नमः शिवाय* 🙏\n\n$name जी, आपके परिवार की वैदिक जन्मपत्री एवं अनुष्ठान प्रमाण पत्र संलग्न है। 📜';
    }

    final urlCtrl = TextEditingController(text: defaultUrl);
    final captionCtrl = TextEditingController(text: defaultCaption);
    bool isSendingMedia = false;

    showDialog(
      context: context,
      builder: (dialogCtx) {
        return StatefulBuilder(
          builder: (context, setDialogState) {
            return AlertDialog(
              backgroundColor: const Color(0xFF1E293B),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
              title: Row(
                children: [
                  Icon(
                    mediaType == 'video' ? Icons.videocam_rounded : (mediaType == 'image' ? Icons.photo_rounded : Icons.picture_as_pdf_rounded),
                    color: ManagerTheme.brandGold,
                    size: 22,
                  ),
                  const SizedBox(width: 8),
                  Text('Dispatch ${mediaType.toUpperCase()} via WhatsApp', style: const TextStyle(color: Colors.white, fontSize: 15, fontWeight: FontWeight.bold)),
                ],
              ),
              content: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    TextField(
                      controller: urlCtrl,
                      style: const TextStyle(color: Colors.white, fontSize: 12),
                      decoration: InputDecoration(
                        labelText: '${mediaType.toUpperCase()} Media URL',
                        labelStyle: const TextStyle(color: ManagerTheme.brandGold, fontSize: 12),
                        filled: true,
                        fillColor: const Color(0xFF0F172A),
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
                      ),
                    ),
                    const SizedBox(height: 10),
                    TextField(
                      controller: captionCtrl,
                      maxLines: 3,
                      style: const TextStyle(color: Colors.white, fontSize: 12),
                      decoration: InputDecoration(
                        labelText: 'Devotional Caption',
                        labelStyle: const TextStyle(color: Colors.white70, fontSize: 12),
                        filled: true,
                        fillColor: const Color(0xFF0F172A),
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
                      ),
                    ),
                  ],
                ),
              ),
              actions: [
                TextButton(
                  onPressed: isSendingMedia ? null : () => Navigator.pop(dialogCtx),
                  child: const Text('Cancel', style: TextStyle(color: Colors.white60)),
                ),
                ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF25D366),
                    foregroundColor: Colors.black,
                  ),
                  onPressed: isSendingMedia
                      ? null
                      : () async {
                          setDialogState(() => isSendingMedia = true);
                          final messenger = ScaffoldMessenger.of(context);
                          final nav = Navigator.of(dialogCtx);
                          final ok = await _api.sendWhatsappMessage(
                            jid: jid,
                            phone: phone,
                            message: captionCtrl.text.trim(),
                            mediaUrl: urlCtrl.text.trim(),
                            mediaType: mediaType,
                          );
                          setDialogState(() => isSendingMedia = false);
                          if (mounted) {
                            nav.pop();
                            messenger.showSnackBar(
                              SnackBar(
                                content: Text(ok ? '✓ $mediaType dispatched via Evolution API!' : 'Failed to send media.'),
                                backgroundColor: ok ? ManagerTheme.brandEmerald : Colors.redAccent,
                              ),
                            );
                            if (ok) {
                              _pollCurrentThreadMessages();
                            }
                          }
                        },
                  child: isSendingMedia
                      ? const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.black))
                      : const Text('Dispatch Now', style: TextStyle(fontWeight: FontWeight.bold)),
                ),
              ],
            );
          },
        );
      },
    );
  }

  void _showDevoteeDossierSheet(BuildContext context) {
    if (_selectedThread == null) return;
    final t = _selectedThread!;
    final name = t['name']?.toString() ?? 'Devotee';
    final phone = t['phone']?.toString() ?? '';
    final gotra = t['gotra']?.toString() ?? 'Kashyap';
    final city = t['city']?.toString() ?? 'Varanasi';

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: const Color(0xFF111B21),
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) {
        return DraggableScrollableSheet(
          initialChildSize: 0.65,
          maxChildSize: 0.9,
          minChildSize: 0.4,
          expand: false,
          builder: (_, scrollController) {
            return SingleChildScrollView(
              controller: scrollController,
              padding: const EdgeInsets.all(20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Center(child: Container(width: 40, height: 4, decoration: BoxDecoration(color: Colors.white24, borderRadius: BorderRadius.circular(2)))),
                  const SizedBox(height: 16),

                  // Devotee Header
                  Center(
                    child: CircleAvatar(
                      radius: 32,
                      backgroundColor: ManagerTheme.brandGold.withValues(alpha: 0.2),
                      child: Text(
                        name.isNotEmpty ? name[0].toUpperCase() : 'D',
                        style: const TextStyle(fontSize: 26, fontWeight: FontWeight.bold, color: ManagerTheme.brandGold),
                      ),
                    ),
                  ),
                  const SizedBox(height: 10),
                  Center(
                    child: Text(name, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 18, color: Colors.white)),
                  ),
                  Center(
                    child: Text('+$phone', style: const TextStyle(fontSize: 13, color: Colors.white54)),
                  ),
                  const SizedBox(height: 16),

                  // Quick Action Buttons
                  Row(
                    children: [
                      Expanded(
                        child: ElevatedButton.icon(
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF25D366),
                            foregroundColor: Colors.black,
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                          ),
                          icon: const Icon(Icons.phone_rounded, size: 16),
                          label: const Text('Call Devotee'),
                          onPressed: () {
                            Navigator.pop(ctx);
                            final callProvider = Provider.of<CallProvider>(context, listen: false);
                            callProvider.startCall(
                              phoneNumber: phone,
                              customerName: name,
                              gotra: gotra,
                            );
                          },
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: OutlinedButton.icon(
                          style: OutlinedButton.styleFrom(
                            foregroundColor: ManagerTheme.brandGold,
                            side: const BorderSide(color: ManagerTheme.brandGold),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                          ),
                          icon: const Icon(Icons.copy_rounded, size: 16),
                          label: const Text('Copy Phone'),
                          onPressed: () {
                            Clipboard.setData(ClipboardData(text: phone));
                            Navigator.pop(ctx);
                            ScaffoldMessenger.of(context).showSnackBar(
                              const SnackBar(content: Text('Phone copied to clipboard')),
                            );
                          },
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 20),
                  const Divider(color: Color(0xFF222D34)),

                  // Sacred Kundali Details
                  const Text('Sacred Kundali & Gotra Record', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: ManagerTheme.brandGold)),
                  const SizedBox(height: 10),
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: const Color(0xFF202C33),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: const Color(0xFF2A3942)),
                    ),
                    child: Column(
                      children: [
                        _buildDossierRow('Gotra', gotra),
                        const Divider(height: 12, color: Color(0xFF2A3942)),
                        _buildDossierRow('City', city),
                        const Divider(height: 12, color: Color(0xFF2A3942)),
                        _buildDossierRow('Sankalp Status', 'Verified with Varanasi Sanctum'),
                      ],
                    ),
                  ),
                  const SizedBox(height: 20),

                  // Recommended Pujas
                  const Text('Recommended Festival Pujas', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: Colors.white)),
                  const SizedBox(height: 8),
                  _buildPujaRecommendationTile(
                    ctx,
                    title: '🪔 Dev Deepawali 108 Deepdaan',
                    pitch: 'Offer 108 sacred earthen lamps at Varanasi Dashashwamedh Ghat for ancestral blessings: https://onlinepuja.live/pujas',
                  ),
                  const SizedBox(height: 6),
                  _buildPujaRecommendationTile(
                    ctx,
                    title: '🔱 Kashi Vishwanath Rudrabhishek',
                    pitch: 'Perform sacred Maha Rudrabhishek at Kashi Vishwanath Dham by certified Vedic Pandits: https://onlinepuja.live/pujas',
                  ),
                ],
              ),
            );
          },
        );
      },
    );
  }

  Widget _buildDossierRow(String label, String value) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(label, style: const TextStyle(fontSize: 12, color: Colors.white54)),
        Text(value, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.bold, color: Colors.white)),
      ],
    );
  }

  Widget _buildPujaRecommendationTile(BuildContext sheetCtx, {required String title, required String pitch}) {
    return InkWell(
      onTap: () {
        Navigator.pop(sheetCtx);
        _messageController.text = pitch;
      },
      borderRadius: BorderRadius.circular(8),
      child: Container(
        width: double.infinity,
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        decoration: BoxDecoration(
          color: const Color(0xFF202C33),
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: const Color(0xFF2A3942)),
        ),
        child: Row(
          children: [
            Expanded(
              child: Text(title, style: const TextStyle(fontSize: 12, color: Colors.white, fontWeight: FontWeight.w500)),
            ),
            const Icon(Icons.arrow_forward_ios_rounded, size: 12, color: Colors.white38),
          ],
        ),
      ),
    );
  }

  Widget _buildDevoteeInspectorPane() {
    final t = _selectedThread!;
    final name = t['name']?.toString() ?? 'Devotee';
    final phone = t['phone']?.toString() ?? '';
    final gotra = t['gotra']?.toString() ?? 'Kashyap';
    final city = t['city']?.toString() ?? 'Varanasi';

    return Container(
      color: const Color(0xFF111B21),
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Center(
            child: CircleAvatar(
              radius: 28,
              backgroundColor: ManagerTheme.brandGold.withValues(alpha: 0.2),
              child: Text(
                name.isNotEmpty ? name[0].toUpperCase() : 'D',
                style: const TextStyle(fontSize: 22, fontWeight: FontWeight.bold, color: ManagerTheme.brandGold),
              ),
            ),
          ),
          const SizedBox(height: 10),
          Center(
            child: Text(name, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16, color: Colors.white)),
          ),
          Center(
            child: Text('+$phone', style: const TextStyle(fontSize: 12, color: Colors.white54)),
          ),
          const SizedBox(height: 16),
          const Divider(color: Color(0xFF222D34)),
          const SizedBox(height: 10),
          const Text('Devotee Kundali & Gotra', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: ManagerTheme.brandGold)),
          const SizedBox(height: 8),
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: const Color(0xFF202C33),
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: const Color(0xFF2A3942)),
            ),
            child: Column(
              children: [
                _buildDossierRow('Gotra', gotra),
                const SizedBox(height: 6),
                _buildDossierRow('City', city),
              ],
            ),
          ),
          const SizedBox(height: 16),
          const Text('Recommended Festival Pujas', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Colors.white70)),
          const SizedBox(height: 8),
          _buildQuickPujaChip('🪔 Dev Deepawali 108 Deepdaan', 'Offer 108 sacred earthen lamps at Varanasi Dashashwamedh Ghat: https://onlinepuja.live/pujas'),
          const SizedBox(height: 6),
          _buildQuickPujaChip('🔱 Kashi Rudrabhishek', 'Sacred Rudrabhishek at Kashi Vishwanath Dham by Vedic Pandits: https://onlinepuja.live/pujas'),
          const SizedBox(height: 6),
          _buildQuickPujaChip('🪐 Shani Shanti Daan', 'Navagraha Puja & Shani Dosha Nivaran Sankalp: https://onlinepuja.live/pujas'),
          const Spacer(),
          ElevatedButton.icon(
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF25D366),
              foregroundColor: Colors.black,
              minimumSize: const Size(double.infinity, 42),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            ),
            icon: const Icon(Icons.phone_rounded, size: 16),
            label: const Text('Voice Call Devotee', style: TextStyle(fontWeight: FontWeight.bold)),
            onPressed: () {
              final callProvider = Provider.of<CallProvider>(context, listen: false);
              callProvider.startCall(phoneNumber: phone, customerName: name, gotra: gotra);
            },
          ),
        ],
      ),
    );
  }

  Widget _buildQuickPujaChip(String label, String message) {
    return InkWell(
      onTap: () {
        _messageController.text = message;
      },
      borderRadius: BorderRadius.circular(6),
      child: Container(
        width: double.infinity,
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
        decoration: BoxDecoration(
          color: const Color(0xFF202C33),
          borderRadius: BorderRadius.circular(6),
          border: Border.all(color: const Color(0xFF2A3942)),
        ),
        child: Text(
          label,
          style: const TextStyle(fontSize: 11, color: Colors.white70),
        ),
      ),
    );
  }

  void _showDeviceConnectionModal() async {
    showDialog(
      context: context,
      builder: (ctx) {
        bool isLoading = false;
        String? qrBase64 = _gatewayStatus['qr_code'];
        String? pairingCode = _gatewayStatus['pairing_code'];
        String connectionState = _gatewayStatus['connection_state'] ?? 'unknown';

        return StatefulBuilder(
          builder: (dialogCtx, setDialogState) {
            final isConnected = connectionState.toLowerCase() == 'open';

            Future<void> refreshQr() async {
              setDialogState(() => isLoading = true);
              final status = await _api.fetchWhatsappStatus(requestQr: true);
              if (mounted) {
                setState(() => _gatewayStatus = status);
              }
              setDialogState(() {
                isLoading = false;
                qrBase64 = status['qr_code'];
                pairingCode = status['pairing_code'];
                connectionState = status['connection_state'] ?? 'unknown';
              });
            }

            Future<void> requestPairCode() async {
              setDialogState(() => isLoading = true);
              final res = await _api.fetchWhatsappPairingCode(phone: '917007158014');
              setDialogState(() {
                isLoading = false;
                if (res['pairingCode'] != null) {
                  pairingCode = res['pairingCode'].toString();
                }
              });
            }

            Widget qrWidget;
            if (qrBase64 != null && qrBase64!.isNotEmpty) {
              try {
                final cleanB64 = qrBase64!.contains(',') ? qrBase64!.split(',').last : qrBase64!;
                final bytes = base64Decode(cleanB64.trim());
                qrWidget = Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Image.memory(bytes, width: 200, height: 200, fit: BoxFit.contain),
                );
              } catch (_) {
                qrWidget = const Text('Error rendering QR Code. Please refresh.', style: TextStyle(color: Colors.redAccent));
              }
            } else if (isLoading) {
              qrWidget = const Padding(
                padding: EdgeInsets.all(32),
                child: CircularProgressIndicator(color: ManagerTheme.brandGold),
              );
            } else {
              qrWidget = Container(
                width: 200,
                height: 200,
                decoration: BoxDecoration(
                  color: Colors.black26,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: Colors.white12),
                ),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    const Icon(Icons.qr_code_2_rounded, size: 48, color: Colors.white38),
                    const SizedBox(height: 8),
                    const Text('No QR Code cached', style: TextStyle(color: Colors.white54, fontSize: 12)),
                    const SizedBox(height: 8),
                    TextButton(
                      onPressed: refreshQr,
                      child: const Text('Fetch Live QR', style: TextStyle(color: ManagerTheme.brandGold)),
                    ),
                  ],
                ),
              );
            }

            return AlertDialog(
              backgroundColor: const Color(0xFF1E293B),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
              title: const Row(
                children: [
                  Icon(Icons.phone_android_rounded, color: Color(0xFF25D366), size: 20),
                  SizedBox(width: 8),
                  Text('WhatsApp Evolution Gateway', style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold, color: Colors.white)),
                ],
              ),
              content: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    if (isConnected) ...[
                      const Icon(Icons.check_circle_rounded, color: Color(0xFF10B981), size: 56),
                      const SizedBox(height: 8),
                      const Text('Connected & Live!', style: TextStyle(fontWeight: FontWeight.bold, color: Color(0xFF10B981), fontSize: 16)),
                      const SizedBox(height: 4),
                      const Text(
                        'Device +91 7007158014 is receiving devotee inquiries with full AI Co-pilot support.',
                        textAlign: TextAlign.center,
                        style: TextStyle(color: Colors.white70, fontSize: 12),
                      ),
                    ] else ...[
                      qrWidget,
                      const SizedBox(height: 12),
                      const Text(
                        '1. Open WhatsApp on phone (+91 7007158014)\n2. Tap Linked Devices > Link a Device\n3. Scan the QR code above',
                        style: TextStyle(color: Colors.white70, fontSize: 12, height: 1.4),
                      ),
                      if (pairingCode != null && pairingCode!.isNotEmpty) ...[
                        const SizedBox(height: 12),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                          decoration: BoxDecoration(color: Colors.black45, borderRadius: BorderRadius.circular(8)),
                          child: SelectableText(
                            'Pairing Code: $pairingCode',
                            style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16, color: ManagerTheme.brandGold, letterSpacing: 2),
                          ),
                        ),
                      ],
                    ],
                  ],
                ),
              ),
              actions: [
                if (!isConnected)
                  TextButton.icon(
                    icon: const Icon(Icons.dialpad_rounded, size: 16),
                    label: const Text('Pairing Code'),
                    onPressed: isLoading ? null : requestPairCode,
                  ),
                ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(backgroundColor: ManagerTheme.brandGold, foregroundColor: Colors.black),
                  icon: const Icon(Icons.refresh_rounded, size: 16),
                  label: Text(isConnected ? 'Refresh' : 'Refresh QR'),
                  onPressed: isLoading ? null : refreshQr,
                ),
                TextButton(
                  onPressed: () => Navigator.pop(ctx),
                  child: const Text('Close', style: TextStyle(color: Colors.white54)),
                ),
              ],
            );
          },
        );
      },
    );
  }

  String _formatTime(dynamic val) {
    if (val == null) return '';
    try {
      final dt = DateTime.parse(val.toString());
      final hour = dt.hour.toString().padLeft(2, '0');
      final minute = dt.minute.toString().padLeft(2, '0');
      return '$hour:$minute';
    } catch (_) {
      return val.toString();
    }
  }
}
