import 'package:flutter/foundation.dart';
import '../models/paperclip_model.dart';
import '../services/manager_api_service.dart';

class PaperclipProvider extends ChangeNotifier {
  final ManagerApiService _apiService;

  PaperclipProvider({ManagerApiService? apiService})
      : _apiService = apiService ?? ManagerApiService();

  PaperclipOverviewModel? _overview;
  List<PaperclipAgentModel> _agents = [];
  List<PaperclipIssueModel> _issues = [];
  List<Map<String, dynamic>> _companies = [];
  List<Map<String, dynamic>> _activities = [];
  List<Map<String, dynamic>> _reports = [];
  List<Map<String, dynamic>> _routines = [];
  List<Map<String, dynamic>> _heartbeatRuns = [];

  String _selectedCompanyId = 'fcb854e2-4cff-4d8f-a0e3-587e5f1cfc8d';
  String _selectedCompanyName = 'OnlinePuja.live';

  bool _isLoading = false;
  bool _isLoadingActivities = false;
  bool _isLoadingReports = false;
  bool _isDispatching = false;
  DateTime? _lastSyncedAt;
  String? _errorMessage;
  String _statusFilter = 'all';
  bool _hasFetched = false;
  bool _hasAttemptedInitialLoad = false;

  PaperclipOverviewModel? get overview => _overview;
  List<PaperclipAgentModel> get agents => _agents;
  List<Map<String, dynamic>> get companies => _companies;
  List<Map<String, dynamic>> get activities => _activities;
  List<Map<String, dynamic>> get reports => _reports;
  List<Map<String, dynamic>> get routines => _routines;
  List<Map<String, dynamic>> get heartbeatRuns => _heartbeatRuns;
  String get selectedCompanyId => _selectedCompanyId;
  String get selectedCompanyName => _selectedCompanyName;

  List<PaperclipIssueModel> get issues {
    if (_statusFilter == 'all') {
      return _issues;
    }
    return _issues.where((i) {
      if (_statusFilter == 'active') {
        return i.isTodo || i.isInProgress;
      } else if (_statusFilter == 'done') {
        return i.isDone;
      } else if (_statusFilter == 'blocked') {
        return i.isBlocked;
      }
      return i.status == _statusFilter;
    }).toList();
  }

  bool get isLoading => _isLoading;
  bool get isLoadingActivities => _isLoadingActivities;
  bool get isLoadingReports => _isLoadingReports;
  bool get isDispatching => _isDispatching;
  DateTime? get lastSyncedAt => _lastSyncedAt;
  String? get errorMessage => _errorMessage;
  String get statusFilter => _statusFilter;

  Future<void> ensureLoaded() async {
    if (_hasAttemptedInitialLoad || _isLoading) return;
    _hasAttemptedInitialLoad = true;
    await fetchAll();
    if (_hasFetched) {
      await Future.wait(
          [fetchActivities(), fetchReports(), fetchRoutines(), fetchHeartbeatRuns()]);
    }
  }

  PaperclipAgentModel? get chiefOfStaff {
    if (_overview?.chiefOfStaff != null) {
      return _overview!.chiefOfStaff;
    }
    try {
      return _agents.firstWhere((a) => a.isChiefOfStaff);
    } catch (_) {
      return null;
    }
  }

  void setStatusFilter(String filter) {
    if (_statusFilter != filter) {
      _statusFilter = filter;
      notifyListeners();
    }
  }

  Future<void> switchCompany(String companyId, String companyName) async {
    if (_selectedCompanyId == companyId) return;
    _selectedCompanyId = companyId;
    _selectedCompanyName = companyName;
    notifyListeners();
    await fetchAll();
    await fetchActivities();
    await fetchReports();
  }

  Future<void> fetchCompanies() async {
    try {
      final list = await _apiService.fetchPaperclipCompanies();
      if (list.isNotEmpty) {
        // Enforce strictly OnlinePuja company only
        final onlinePujaOnly = list.where((c) {
          final id = c['id']?.toString() ?? '';
          final name = c['name']?.toString().toLowerCase() ?? '';
          final prefix = c['issuePrefix']?.toString().toUpperCase() ?? '';
          return id == 'fcb854e2-4cff-4d8f-a0e3-587e5f1cfc8d' ||
              prefix == 'ONL' ||
              name.contains('onlinepuja');
        }).toList();

        if (onlinePujaOnly.isNotEmpty) {
          _companies = onlinePujaOnly;
          _selectedCompanyId =
              _companies.first['id']?.toString() ?? _selectedCompanyId;
          _selectedCompanyName =
              _companies.first['name']?.toString() ?? 'OnlinePuja.live';
        } else {
          _errorMessage =
              'Paperclip returned no OnlinePuja company. Check the company configuration.';
        }
        notifyListeners();
      } else {
        _errorMessage =
            'Paperclip is unavailable or returned no companies. Live agent data was not loaded.';
        notifyListeners();
      }
    } catch (e) {
      _errorMessage = 'Paperclip connection failed: $e';
      notifyListeners();
    }
  }

  Future<void> fetchActivities() async {
    _isLoadingActivities = true;
    notifyListeners();
    try {
      _activities = await _apiService.fetchPaperclipActivity(
          companyId: _selectedCompanyId);
    } catch (_) {
      _activities = [];
    } finally {
      _isLoadingActivities = false;
      notifyListeners();
    }
  }

  Future<void> fetchReports() async {
    _isLoadingReports = true;
    notifyListeners();
    try {
      _reports = await _apiService.fetchPaperclipReports(
          companyId: _selectedCompanyId);
    } catch (_) {
      _reports = [];
    } finally {
      _isLoadingReports = false;
      notifyListeners();
    }
  }

  Future<void> fetchAll({bool silent = false}) async {
    if (!silent) {
      _isLoading = true;
      _errorMessage = null;
      notifyListeners();
    }

    try {
      // 1. Fetch companies list if empty
      if (_companies.isEmpty) {
        await fetchCompanies();
      }

      // 2. Fetch overview for selected company
      final overviewRes = await _apiService.fetchPaperclipOverview(
          companyId: _selectedCompanyId);
      if (overviewRes != null && overviewRes['ok'] == true) {
        _overview = PaperclipOverviewModel.fromJson(overviewRes);
        _agents = _overview!.agents;
        _issues = _overview!.recentIssues;
      } else {
        final agentsRaw = await _apiService.fetchPaperclipAgents(
            companyId: _selectedCompanyId);
        var loadedAgents = false;
        if (agentsRaw != null) {
          _agents = agentsRaw
              .whereType<Map<String, dynamic>>()
              .map((a) => PaperclipAgentModel.fromJson(a))
              .toList();
          loadedAgents = true;
        }

        final issuesRaw = await _apiService.fetchPaperclipIssues(
            companyId: _selectedCompanyId);
        var loadedIssues = false;
        if (issuesRaw != null) {
          _issues = issuesRaw
              .whereType<Map<String, dynamic>>()
              .map((i) => PaperclipIssueModel.fromJson(i))
              .toList();
          loadedIssues = true;
        }
        if (!loadedAgents || !loadedIssues) {
          _errorMessage = overviewRes?['message']?.toString() ??
              'Paperclip agent or mission data is unavailable. Live status is not confirmed.';
          return;
        }
      }
      _errorMessage = null;
      _hasFetched = true;
      _lastSyncedAt = DateTime.now();
    } catch (e) {
      _hasFetched = false;
      _errorMessage =
          'Could not sync Paperclip right now. Check the connection and retry.';
    } finally {
      if (!silent) {
        _isLoading = false;
      }
      notifyListeners();
    }
  }

  Future<void> refreshAll() async {
    _hasAttemptedInitialLoad = true;
    await Future.wait([
      fetchAll(),
      fetchActivities(),
      fetchReports(),
      fetchRoutines(),
      fetchHeartbeatRuns()
    ]);
  }

  Future<void> fetchRoutines() async {
    try {
      _routines = await _apiService.fetchPaperclipRoutines();
    } catch (_) {
      _routines = [];
    }
    notifyListeners();
  }

  Future<void> fetchHeartbeatRuns() async {
    try {
      _heartbeatRuns = await _apiService.fetchPaperclipHeartbeatRuns(limit: 50);
    } catch (_) {
      _heartbeatRuns = [];
    }
    notifyListeners();
  }

  Future<bool> dispatchMission({
    required String title,
    String description = '',
    String priority = 'high',
    String? assigneeId,
  }) async {
    _isDispatching = true;
    notifyListeners();

    try {
      final res = await _apiService.dispatchPaperclipMission(
        title: title,
        description: description,
        priority: priority,
        assigneeId: assigneeId,
      );

      if (res != null && res['ok'] == true) {
        await fetchAll(silent: true);
        await fetchActivities();
        _isDispatching = false;
        notifyListeners();
        return true;
      }
    } catch (_) {
      _errorMessage = 'Mission dispatch failed. Please retry.';
    }

    _isDispatching = false;
    notifyListeners();
    return false;
  }

  Future<bool> toggleAgentPause(String agentId, bool pause,
      {String? reason}) async {
    try {
      final success = await _apiService.togglePaperclipAgentPause(
        agentId: agentId,
        pause: pause,
        reason: reason,
      );
      if (success) {
        await fetchAll(silent: true);
        return true;
      }
    } catch (_) {
      _errorMessage = 'Could not update the agent state. Please retry.';
      notifyListeners();
    }
    return false;
  }

  Future<bool> unblockMission(String issueId) async {
    try {
      final success = await _apiService.unblockPaperclipIssue(issueId);
      if (success) {
        await fetchAll(silent: true);
        await fetchActivities();
        return true;
      }
    } catch (_) {
      _errorMessage = 'Could not unblock the mission. Please retry.';
      notifyListeners();
    }
    return false;
  }
}
