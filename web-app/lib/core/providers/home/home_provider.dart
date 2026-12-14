import 'dart:async';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:on_hrm/core/models/dashboard/dashboard_response.dart';
import 'package:on_hrm/core/models/dashboard/system_configuration_response.dart';
import 'package:on_hrm/core/models/offline/offline_break_record.dart';
import 'package:on_hrm/core/providers/offline/offline_break_provider.dart';
import 'package:on_hrm/core/providers/notification_settings/notification_settings_provider.dart';
import 'package:on_hrm/core/services/connectivity_service.dart';
import 'package:on_hrm/core/services/attendance_notification_service.dart';
import 'package:on_hrm/data/repositories/home/home_repository.dart';
import 'package:on_hrm/data/repositories/home/system_configuration_repository.dart';
import 'package:on_hrm/data/repositories/check_in_check_out/check_in_check_out_repository.dart';
import 'package:on_hrm/data/repositories/break_start_end/break_start_end_repository.dart';
import 'package:on_hrm/data/local/shared_pref.dart';
import 'package:on_hrm/core/utils/attendance_timestamp_helper.dart';

class HomeProvider extends ChangeNotifier {
  HomeProvider({
    OfflineBreakProvider? offlineBreakProvider,
    ConnectivityService? connectivityService,
    NotificationSettingsProvider? notificationSettingsProvider,
  }) : _offlineBreakProvider = offlineBreakProvider,
       _connectivityService = connectivityService ?? ConnectivityService(),
       _notificationSettingsProvider = notificationSettingsProvider;

  final OfflineBreakProvider? _offlineBreakProvider;
  final ConnectivityService _connectivityService;
  final NotificationSettingsProvider? _notificationSettingsProvider;
  final AttendanceNotificationService _notificationService = AttendanceNotificationService();
  bool _isChecked = false;
  bool get isChecked => _isChecked;
  bool get isCheckedIn => _isChecked;

  DateTime? _checkInTime;
  Duration _workingTime = Duration.zero;

  // Dashboard data
  HomeResponse? _homeResponse;
  bool _isLoading = false;
  String? _errorMessage;

  // System Configuration data
  SystemConfigurationResponse? _systemConfigResponse;
  bool _isConfigLoading = false;
  String? _configErrorMessage;

  // Check-in/Check-out data
  bool _isCheckInOutLoading = false;
  String? _checkInOutErrorMessage;
  String? _lastCheckInOutMessage;

  // Break data
  bool _isBreakLoading = false;
  String? _breakErrorMessage;
  String? _lastBreakMessage;

  /// A break end that is saved locally but not yet confirmed by the server.
  ///
  /// The break lock is driven by `is_in_break` from the dashboard, which only
  /// changes when the SERVER closes the break. So an end that was queued
  /// offline left the employee sitting behind a full-screen lock that told them
  /// nothing, having just been shown a success message. Treat a queued end as
  /// unlocked - the punch is recorded either way, and the alternative is a
  /// device the employee cannot use at all.
  bool _breakEndPendingSync = false;

  /// Manual escape from the break lock.
  ///
  /// Last resort, and deliberately not persisted: if the lock is up for any
  /// reason the employee cannot clear - a break the server will not close, an
  /// account that can no longer authenticate - the app must not be a dead end.
  /// Cleared on every successful break start, so it can never mask a real break.
  bool _breakLockDismissed = false;

  // Real-time working time
  Timer? _workingTimeTimer;
  DateTime? _checkInStartTime;
  Duration _currentWorkingTime = Duration.zero;

  // User data
  String? _userAvatarUrl;

  DateTime? get checkInTime => _checkInTime;
  Duration get workingTime => _workingTime;
  HomeResponse? get homeResponse => _homeResponse;
  bool get isLoading => _isLoading;
  String? get errorMessage => _errorMessage;

  // System Configuration getters
  SystemConfigurationResponse? get systemConfigResponse =>
      _systemConfigResponse;
  bool get isConfigLoading => _isConfigLoading;
  String? get configErrorMessage => _configErrorMessage;

  // Check-in/Check-out getters
  bool get isCheckInOutLoading => _isCheckInOutLoading;
  String? get checkInOutErrorMessage => _checkInOutErrorMessage;
  String? get lastCheckInOutMessage => _lastCheckInOutMessage;

  // Break getters
  bool get isBreakLoading => _isBreakLoading;
  String? get breakErrorMessage => _breakErrorMessage;
  String? get lastBreakMessage => _lastBreakMessage;

  /// Should the full-screen break lock be shown?
  ///
  /// This is the single source of truth for the lock, and it is deliberately
  /// NOT just `breakInfo.isInBreak`. Two employees were left permanently locked
  /// out of the app by a break the server never closed - their duty schedule
  /// was 'pending', so no auto-checkout path covered it, and the account of one
  /// was deleted mid-break so it could not even authenticate to end it.
  ///
  /// A screen that can only be dismissed by a request that cannot succeed is a
  /// brick. The server-side fixes stop the break being stranded in the first
  /// place; this stops the app being unusable when something else does.
  bool get isLockedOnBreak {
    if (_breakEndPendingSync || _breakLockDismissed) return false;
    return breakInfo?.isInBreak ?? false;
  }

  /// Let the employee out of the lock without ending the break.
  ///
  /// The break stays open server-side - this only stops the overlay covering
  /// the app, so they can reach their profile, contact HR, or check out.
  void dismissBreakLock() {
    _breakLockDismissed = true;
    notifyListeners();
  }

  /// Re-ask the server whether the break is still open.
  ///
  /// The lock lifts by itself if something else closed it - the hourly
  /// `app:close-stale-attendance` sweep, or HR.
  Future<void> refreshBreakStatus() async {
    await fetchDashboardData();

    if (!(breakInfo?.isInBreak ?? false)) {
      _breakEndPendingSync = false;
      _breakLockDismissed = false;
    }

    notifyListeners();
  }

  // Real-time working time getters
  String get currentWorkingTimeFormatted {
    final hours = _currentWorkingTime.inHours;
    final minutes = _currentWorkingTime.inMinutes.remainder(60);
    final seconds = _currentWorkingTime.inSeconds.remainder(60);
    return '${hours}h ${minutes}m ${seconds}s';
  }

  bool get isCurrentlyWorking => _checkInStartTime != null;

  // Getters for dashboard data
  DutyScheduleInfo? get dutyScheduleInfo => _homeResponse?.data?.dutyScheduleInfo;
  CheckInInfo? get checkInInfo => _homeResponse?.data?.checkInInfo;
  TodayTimeLog? get todayTimeLog => _homeResponse?.data?.todayTimeLog;
  CurrentMonthReport? get currentMonthReport =>
      _homeResponse?.data?.currentMonthReport;
  BreakInfo? get breakInfo => _homeResponse?.data?.breakInfo;
  LeaveInfo? get leaveInfo => _homeResponse?.data?.leaveInfo;
  int? get unreadNotificationCount =>
      _homeResponse?.data?.unreadNotificationCount;
  bool? get selfieBasedAttendance => _homeResponse?.data?.selfieBasedAttendance;

  // Getters for system configuration data
  String? get currentDate => _systemConfigResponse?.data?.date;
  String? get greetingMessage =>
      _systemConfigResponse?.data?.greetingMessage?.greeting;
  String? get greetingIcon =>
      _systemConfigResponse?.data?.greetingMessage?.icon;
  String? get timeOfDay =>
      _systemConfigResponse?.data?.greetingMessage?.timeOfDay;
  String? get timeZone => _systemConfigResponse?.data?.timeZone;

  // User data getters
  String? get userAvatarUrl => _userAvatarUrl;

  Future<void> checkIn() async {
    _checkInTime = DateTime.now();
    _workingTime = Duration.zero;
    _isChecked = true;
    notifyListeners();
  }

  void checkOut() {
    _isChecked = false;
    _checkInTime = null;
    _workingTime = Duration.zero;
    notifyListeners();
  }

  void reset() {
    _isChecked = false;
    notifyListeners();
  }

  void updateWorkingTime() {
    if (_checkInTime != null) {
      _workingTime = DateTime.now().difference(_checkInTime!);
      notifyListeners();
    }
  }

  Future<void> fetchDashboardData() async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final response = await HomeRepository.getHomeData();

      if (response.result ?? false) {
        if (response.data != null) {
          _homeResponse = response.data;
          _errorMessage = null;

          // Notify listeners immediately when data is available
          // This ensures UI updates as soon as data arrives
          notifyListeners();

          // Update working time from API
          _updateWorkingTimeFromAPI();

          // Start/stop timer based on check-in status
          final isCheckedIn =
              _homeResponse?.data?.checkInInfo?.status == "check_in" ||
              _homeResponse?.data?.checkInInfo?.status == "checked_in";

          if (isCheckedIn && !isCurrentlyWorking) {
            _startWorkingTimeTimer();
          } else if (!isCheckedIn && isCurrentlyWorking) {
            _stopWorkingTimeTimer();
          }

          // Schedule check-in reminder if not checked in and duty schedule info is available
          final scheduleInfo = dutyScheduleInfo;
          debugPrint('🔍 [SCHEDULE CHECK] Checking if check-in reminder should be scheduled...');
          debugPrint('   isCheckedIn: $isCheckedIn');
          debugPrint('   checkInReminderEnabled: ${_notificationSettingsProvider?.checkInReminderEnabled}');
          debugPrint('   scheduleInfo available: ${scheduleInfo != null}');
          debugPrint('   startTime: ${scheduleInfo?.startTime}');
          debugPrint('   checkinConsiderTime: ${scheduleInfo?.checkinConsiderTime}');

          if (!isCheckedIn &&
              _notificationSettingsProvider?.checkInReminderEnabled == true &&
              scheduleInfo?.startTime != null &&
              scheduleInfo?.checkinConsiderTime != null) {
            final considerTime = int.tryParse(scheduleInfo!.checkinConsiderTime!) ?? 15;
            await _notificationService.scheduleCheckInReminder(
              shiftStartTime: scheduleInfo.startTime!,
              checkinConsiderTime: considerTime,
            );
            debugPrint('✅ Check-in reminder scheduled for ${scheduleInfo.startTime} + $considerTime min');
          } else {
            debugPrint('⚠️ Check-in reminder NOT scheduled - conditions not met');
          }

          // Debug log
          debugPrint('Dashboard data loaded successfully');
          debugPrint(
            'Check-in time: ${_homeResponse?.data?.checkInInfo?.checkInTime}',
          );
          debugPrint(
            'Working time: ${_homeResponse?.data?.checkInInfo?.workingTime}',
          );
          debugPrint(
            'Check-in status: ${_homeResponse?.data?.checkInInfo?.status}',
          );
          debugPrint(
            'Break status: ${_homeResponse?.data?.breakInfo?.isInBreak}',
          );
          debugPrint(
            'Break start time: ${_homeResponse?.data?.breakInfo?.startTime}',
          );
          debugPrint(
            'Break total time: ${_homeResponse?.data?.breakInfo?.totalBreak}',
          );
          debugPrint(
            'Unread notifications: ${_homeResponse?.data?.unreadNotificationCount}',
          );
        } else {
          _errorMessage = 'No data received from server';
          debugPrint('Response success but no data');
        }
      } else {
        _errorMessage = response.message ?? 'Failed to load dashboard data';
        debugPrint('Request failed: $_errorMessage');
      }
    } catch (e, stackTrace) {
      _errorMessage = 'An error occurred: ${e.toString()}';
      debugPrint('Exception in fetchDashboardData: $e');
      debugPrint('Stack trace: $stackTrace');
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> fetchSystemConfiguration() async {
    _isConfigLoading = true;
    _configErrorMessage = null;
    notifyListeners();

    try {
      final response =
          await SystemConfigurationRepository.getSystemConfigurationAPI();

      if (response.result ?? false) {
        if (response.data != null) {
          _systemConfigResponse = response.data;
          _configErrorMessage = null;

          final serverTimeZone = _systemConfigResponse?.data?.timeZone;
          if (serverTimeZone != null && serverTimeZone.isNotEmpty) {
            await SharedPref.setValue(
              SharedPref.keyUserTimeZone,
              serverTimeZone,
            );
          }

          final offsetMinutes = DateTime.now().timeZoneOffset.inMinutes;
          await SharedPref.setIntValue(
            SharedPref.keyUserTimeZoneOffsetMinutes,
            offsetMinutes,
          );

          // Debug log
          debugPrint('System configuration loaded successfully');
          debugPrint('Date: ${_systemConfigResponse?.data?.date}');
          debugPrint(
            'Greeting: ${_systemConfigResponse?.data?.greetingMessage?.greeting}',
          );
        } else {
          _configErrorMessage = 'No configuration data received from server';
          debugPrint('Response success but no config data');
        }
      } else {
        _configErrorMessage =
            response.message ?? 'Failed to load system configuration';
        debugPrint('System config request failed: $_configErrorMessage');
      }
    } catch (e, stackTrace) {
      _configErrorMessage = 'An error occurred: ${e.toString()}';
      debugPrint('Exception in fetchSystemConfiguration: $e');
      debugPrint('Stack trace: $stackTrace');
    } finally {
      _isConfigLoading = false;
      notifyListeners();
    }
  }

  Future<void> fetchAllData() async {
    // Set loading states first to show shimmer immediately
    _isLoading = true;
    _isConfigLoading = true;
    notifyListeners();

    // Load user avatar from shared preferences
    await _loadUserAvatar();

    // Fetch both dashboard and system configuration data with timeout
    // Use timeout to prevent indefinite loading
    try {
      await Future.wait([
        fetchDashboardData(),
        fetchSystemConfiguration(),
      ]).timeout(
        const Duration(seconds: 25),
        onTimeout: () {
          debugPrint(
            '⚠️ fetchAllData timeout - one or both requests took too long',
          );
          // Ensure loading states are cleared
          _isLoading = false;
          _isConfigLoading = false;
          if (_errorMessage == null && _homeResponse == null) {
            _errorMessage =
                'Request timeout. Please check your connection and try again.';
          }
          if (_configErrorMessage == null && _systemConfigResponse == null) {
            _configErrorMessage =
                'Configuration request timeout. Some features may not work correctly.';
          }
          notifyListeners();
          // Return empty list to match Future.wait return type
          return <void>[];
        },
      );
    } on TimeoutException {
      debugPrint(
        '⚠️ fetchAllData timeout - one or both requests took too long',
      );
      // Ensure loading states are cleared
      _isLoading = false;
      _isConfigLoading = false;
      if (_errorMessage == null && _homeResponse == null) {
        _errorMessage =
            'Request timeout. Please check your connection and try again.';
      }
      if (_configErrorMessage == null && _systemConfigResponse == null) {
        _configErrorMessage =
            'Configuration request timeout. Some features may not work correctly.';
      }
      notifyListeners();
    } catch (e) {
      debugPrint('❌ Error in fetchAllData: $e');
      _isLoading = false;
      _isConfigLoading = false;
      if (_errorMessage == null && _homeResponse == null) {
        _errorMessage = 'Failed to load data. Please try again.';
      }
      notifyListeners();
    }
  }

  Future<void> _loadUserAvatar() async {
    try {
      _userAvatarUrl = await SharedPref.getValue(SharedPref.keyUserAvatar);
      debugPrint(
        '📥 Loaded avatar URL from SharedPreferences: $_userAvatarUrl',
      );
    } catch (e) {
      debugPrint('❌ Error loading avatar: $e');
    }
  }

  /// Reload user avatar from SharedPreferences
  Future<void> reloadUserAvatar() async {
    await _loadUserAvatar();
    notifyListeners();
  }

  Future<void> refreshData() async {
    // Refresh data without showing loading states (for pull-to-refresh)

    // Reload avatar in case it was updated
    await _loadUserAvatar();

    try {
      final response = await HomeRepository.getHomeData();
      if (response.result ?? false) {
        _homeResponse = response.data;
        _errorMessage = null;

        // Update working time from API
        _updateWorkingTimeFromAPI();

        // Start/stop timer based on check-in status
        final isCheckedIn =
            _homeResponse?.data?.checkInInfo?.status == "check_in" ||
            _homeResponse?.data?.checkInInfo?.status == "checked_in";

        if (isCheckedIn && !isCurrentlyWorking) {
          _startWorkingTimeTimer();
        } else if (!isCheckedIn && isCurrentlyWorking) {
          _stopWorkingTimeTimer();
        }

        debugPrint('Data refreshed successfully');
      }
    } catch (e) {
      debugPrint('Refresh failed: $e');
    }

    try {
      final configResponse =
          await SystemConfigurationRepository.getSystemConfigurationAPI();
      if (configResponse.result ?? false) {
        _systemConfigResponse = configResponse.data;
        _configErrorMessage = null;
        debugPrint('Config refreshed successfully');
      }
    } catch (e) {
      debugPrint('Config refresh failed: $e');
    }

    notifyListeners();
  }

  Future<bool> performCheckIn({
    required String latitude,
    required String longitude,
    String? reason,
    String? selfieImagePath,
  }) async {
    _isCheckInOutLoading = true;
    _checkInOutErrorMessage = null;
    _lastCheckInOutMessage = null;
    notifyListeners();

    try {
      final timestampPayload = await AttendanceTimestampHelper.generate();

      final response = await CheckInCheckOutRepository.checkInAPI(
        latitude: latitude,
        longitude: longitude,
        reason: reason,
        selfieImagePath: selfieImagePath,
        // Omitted deliberately for an ONLINE punch. With no client
        // timestamp, LogAttendance falls through to the server clock - the
        // one value a device cannot forge. A client timestamp is sent only
        // for a punch the server could not witness, i.e. one queued while
        // offline. See AttendanceTimestampHelper.
        utcDate: null,
        utcTime: null,
        timeZone: timestampPayload.timeZone,
        timeZoneOffset: timestampPayload.timeZoneOffset,
        timeZoneOffsetMinutes: timestampPayload.timeZoneOffsetMinutes,
      );

      if (response.result ?? false) {
        _lastCheckInOutMessage = response.message ?? 'Check-in successful';
        _checkInOutErrorMessage = null;

        // Cancel check-in reminder when user checks in
        await _notificationService.cancelCheckInReminder();
        debugPrint('✅ Check-in reminder cancelled');

        // Refresh dashboard data after successful check-in
        await fetchDashboardData();

        // Schedule check-out reminder if enabled and duty schedule info is available
        final scheduleInfo = dutyScheduleInfo;
        debugPrint('🔍 [SCHEDULE CHECK] Checking if check-out reminder should be scheduled...');
        debugPrint('   checkOutReminderEnabled: ${_notificationSettingsProvider?.checkOutReminderEnabled}');
        debugPrint('   scheduleInfo available: ${scheduleInfo != null}');
        debugPrint('   endTime: ${scheduleInfo?.endTime}');

        if (_notificationSettingsProvider?.checkOutReminderEnabled == true &&
            scheduleInfo?.endTime != null) {
          await _notificationService.scheduleCheckOutReminder(
            shiftEndTime: scheduleInfo!.endTime!,
          );
          debugPrint('✅ Check-out reminder scheduled for ${scheduleInfo.endTime}');
        } else {
          debugPrint('⚠️ Check-out reminder NOT scheduled - conditions not met');
        }

        debugPrint('Check-in successful: $_lastCheckInOutMessage');
        return true;
      } else {
        _checkInOutErrorMessage = response.message ?? 'Check-in failed';
        _lastCheckInOutMessage = null;
        debugPrint('Check-in failed: $_checkInOutErrorMessage');
        return false;
      }
    } catch (e, stackTrace) {
      final extractedMessage = _extractServerMessage(e);
      _checkInOutErrorMessage =
          extractedMessage ??
          'Unable to check in. Please check your connection and try again.';
      _lastCheckInOutMessage = null;
      debugPrint('Exception in performCheckIn: $e');
      debugPrint('Stack trace: $stackTrace');
      return false;
    } finally {
      _isCheckInOutLoading = false;
      notifyListeners();
    }
  }

  Future<bool> performCheckOut({
    required String latitude,
    required String longitude,
    String? reason,
    String? selfieImagePath,
  }) async {
    _isCheckInOutLoading = true;
    _checkInOutErrorMessage = null;
    _lastCheckInOutMessage = null;
    notifyListeners();

    try {
      final timestampPayload = await AttendanceTimestampHelper.generate();

      final response = await CheckInCheckOutRepository.checkOutAPI(
        latitude: latitude,
        longitude: longitude,
        reason: reason,
        selfieImagePath: selfieImagePath,
        // Omitted deliberately for an ONLINE punch. With no client
        // timestamp, LogAttendance falls through to the server clock - the
        // one value a device cannot forge. A client timestamp is sent only
        // for a punch the server could not witness, i.e. one queued while
        // offline. See AttendanceTimestampHelper.
        utcDate: null,
        utcTime: null,
        timeZone: timestampPayload.timeZone,
        timeZoneOffset: timestampPayload.timeZoneOffset,
        timeZoneOffsetMinutes: timestampPayload.timeZoneOffsetMinutes,
      );

      if (response.result ?? false) {
        _lastCheckInOutMessage = response.message ?? 'Check-out successful';
        _checkInOutErrorMessage = null;

        // Cancel check-out reminder when user checks out
        await _notificationService.cancelCheckOutReminder();
        debugPrint('✅ Check-out reminder cancelled');

        // Refresh dashboard data after successful check-out
        await fetchDashboardData();
        
        // Note: Check-in reminder will be scheduled automatically by fetchDashboardData()
        // since the user is now checked out (not checked in)

        debugPrint('Check-out successful: $_lastCheckInOutMessage');
        return true;
      } else {
        _checkInOutErrorMessage = response.message ?? 'Check-out failed';
        _lastCheckInOutMessage = null;
        debugPrint('Check-out failed: $_checkInOutErrorMessage');
        return false;
      }
    } catch (e, stackTrace) {
      final extractedMessage = _extractServerMessage(e);
      _checkInOutErrorMessage =
          extractedMessage ??
          'Unable to check out. Please check your connection and try again.';
      _lastCheckInOutMessage = null;
      debugPrint('Exception in performCheckOut: $e');
      debugPrint('Stack trace: $stackTrace');
      return false;
    } finally {
      _isCheckInOutLoading = false;
      notifyListeners();
    }
  }

  void clearCheckInOutMessages() {
    _checkInOutErrorMessage = null;
    _lastCheckInOutMessage = null;
    notifyListeners();
  }

  String? _extractServerMessage(dynamic error) {
    if (error is DioException) {
      final responseData = error.response?.data;
      if (responseData is Map<String, dynamic>) {
        final message = responseData['message'];
        if (message is String && message.trim().isNotEmpty) {
          return message;
        }
      } else if (responseData is String && responseData.trim().isNotEmpty) {
        return responseData;
      }
    }
    return null;
  }

  Future<bool> performBreakStart({String? remark}) async {
    _isBreakLoading = true;
    _breakErrorMessage = null;
    _lastBreakMessage = null;
    notifyListeners();

    try {
      // Check connectivity
      final networkStatus = await _connectivityService.initialize();
      final isOnline = networkStatus == NetworkStatus.online;

      // If offline and offline break provider is available, save locally
      if (!isOnline && _offlineBreakProvider != null) {
        debugPrint('📴 Device offline - Saving break start locally');
        await _offlineBreakProvider.saveOfflineBreak(
          action: OfflineBreakAction.breakIn,
          remark: remark,
        );

        _lastBreakMessage =
            'Break start saved offline. Will sync when online.';
        _breakErrorMessage = null;

        debugPrint('✅ Break start saved offline successfully');
        return true;
      }

      // Online - proceed with normal API call
      final timestampPayload = await AttendanceTimestampHelper.generate();

      final response = await BreakStartEndRepository.breakStartAPI(
        remark: remark,
        // Omitted deliberately for an ONLINE punch. With no client
        // timestamp, LogAttendance falls through to the server clock - the
        // one value a device cannot forge. A client timestamp is sent only
        // for a punch the server could not witness, i.e. one queued while
        // offline. See AttendanceTimestampHelper.
        utcDate: null,
        utcTime: null,
        timeZone: timestampPayload.timeZone,
        timeZoneOffset: timestampPayload.timeZoneOffset,
        timeZoneOffsetMinutes: timestampPayload.timeZoneOffsetMinutes,
      );

      if (response.result ?? false) {
        _lastBreakMessage = response.message ?? 'Break started successfully';
        _breakErrorMessage = null;

        // A new break is a real one: neither a queued end nor a previous
        // manual dismissal may suppress the lock for it.
        _breakEndPendingSync = false;
        _breakLockDismissed = false;

        debugPrint('Break start successful: $_lastBreakMessage');
        debugPrint('Refreshing dashboard data after break start...');

        // Refresh dashboard data after successful break start
        await fetchDashboardData();

        // Schedule break reminders if enabled
        if (_notificationSettingsProvider?.breakRemindersEnabled == true) {
          await _notificationService.scheduleBreakReminders();
          debugPrint('✅ Break reminders scheduled (15, 30, 60 minutes)');
        }

        return true;
      } else {
        // Handle specific error messages with user-friendly text
        String userFriendlyMessage = _getUserFriendlyBreakErrorMessage(
          response.message,
        );
        _breakErrorMessage = userFriendlyMessage;
        _lastBreakMessage = null;
        debugPrint('Break start failed: ${response.message}');
        debugPrint('User-friendly message: $userFriendlyMessage');
        return false;
      }
    } catch (e, stackTrace) {
      // If network error and offline provider is available, save locally
      final isNetworkError = e is DioException &&
          (e.type == DioExceptionType.connectionError ||
              e.type == DioExceptionType.connectionTimeout);

      if (isNetworkError && _offlineBreakProvider != null) {
        debugPrint('📴 Network error - Saving break start offline');
        try {
          await _offlineBreakProvider.saveOfflineBreak(
            action: OfflineBreakAction.breakIn,
            remark: remark,
          );

          _lastBreakMessage =
              'Break start saved offline. Will sync when online.';
          _breakErrorMessage = null;

          debugPrint('✅ Break start saved offline after network error');
          return true;
        } catch (offlineError) {
          debugPrint('❌ Failed to save offline: $offlineError');
        }
      }

      _breakErrorMessage =
          'Unable to start break. Please check your connection and try again.';
      _lastBreakMessage = null;
      debugPrint('Exception in performBreakStart: $e');
      debugPrint('Stack trace: $stackTrace');
      return false;
    } finally {
      _isBreakLoading = false;
      notifyListeners();
    }
  }

  Future<bool> performBreakEnd({String? remark}) async {
    _isBreakLoading = true;
    _breakErrorMessage = null;
    _lastBreakMessage = null;
    notifyListeners();

    try {
      // Check connectivity
      final networkStatus = await _connectivityService.initialize();
      final isOnline = networkStatus == NetworkStatus.online;

      // If offline and offline break provider is available, save locally
      if (!isOnline && _offlineBreakProvider != null) {
        debugPrint('📴 Device offline - Saving break end locally');
        await _offlineBreakProvider.saveOfflineBreak(
          action: OfflineBreakAction.breakEnd,
          remark: remark,
        );

        _lastBreakMessage = 'Break end saved offline. Will sync when online.';
        _breakErrorMessage = null;

        // Lift the lock now.
        //
        // `is_in_break` will keep saying true until the queued end reaches the
        // server, so without this the employee is shown "break ended" and then
        // left staring at the same full-screen lock with no way past it.
        _breakEndPendingSync = true;

        debugPrint('✅ Break end saved offline successfully');
        return true;
      }

      // Online - proceed with normal API call
      final timestampPayload = await AttendanceTimestampHelper.generate();

      final response = await BreakStartEndRepository.breakEndAPI(
        remark: remark,
        // Omitted deliberately for an ONLINE punch. With no client
        // timestamp, LogAttendance falls through to the server clock - the
        // one value a device cannot forge. A client timestamp is sent only
        // for a punch the server could not witness, i.e. one queued while
        // offline. See AttendanceTimestampHelper.
        utcDate: null,
        utcTime: null,
        timeZone: timestampPayload.timeZone,
        timeZoneOffset: timestampPayload.timeZoneOffset,
        timeZoneOffsetMinutes: timestampPayload.timeZoneOffsetMinutes,
      );

      if (response.result ?? false) {
        _lastBreakMessage = response.message ?? 'Break ended successfully';
        _breakErrorMessage = null;

        debugPrint('Break end successful: $_lastBreakMessage');
        debugPrint('Refreshing dashboard data after break end...');

        // Refresh dashboard data after successful break end
        await fetchDashboardData();

        // Cancel break reminders when break ends
        await _notificationService.cancelBreakReminders();
        debugPrint('✅ Break reminders cancelled');

        return true;
      } else {
        // Handle specific error messages with user-friendly text
        String userFriendlyMessage = _getUserFriendlyBreakErrorMessage(
          response.message,
        );
        _breakErrorMessage = userFriendlyMessage;
        _lastBreakMessage = null;
        debugPrint('Break end failed: ${response.message}');
        debugPrint('User-friendly message: $userFriendlyMessage');
        return false;
      }
    } catch (e, stackTrace) {
      // If network error and offline provider is available, save locally
      final isNetworkError = e is DioException &&
          (e.type == DioExceptionType.connectionError ||
              e.type == DioExceptionType.connectionTimeout);

      if (isNetworkError && _offlineBreakProvider != null) {
        debugPrint('📴 Network error - Saving break end offline');
        try {
          await _offlineBreakProvider.saveOfflineBreak(
            action: OfflineBreakAction.breakEnd,
            remark: remark,
          );

          _lastBreakMessage =
              'Break end saved offline. Will sync when online.';
          _breakErrorMessage = null;

          // Same reason as the offline branch above: the lock is driven by the
          // server's `is_in_break`, so a queued end must lift it locally or the
          // employee is told it worked and remains locked out regardless.
          _breakEndPendingSync = true;

          debugPrint('✅ Break end saved offline after network error');
          return true;
        } catch (offlineError) {
          debugPrint('❌ Failed to save offline: $offlineError');
        }
      }

      _breakErrorMessage =
          'Unable to end break. Please check your connection and try again.';
      _lastBreakMessage = null;
      debugPrint('Exception in performBreakEnd: $e');
      debugPrint('Stack trace: $stackTrace');
      return false;
    } finally {
      _isBreakLoading = false;
      notifyListeners();
    }
  }

  void clearBreakMessages() {
    _breakErrorMessage = null;
    _lastBreakMessage = null;
    notifyListeners();
  }

  /// Convert API error messages to user-friendly messages
  String _getUserFriendlyBreakErrorMessage(String? apiMessage) {
    if (apiMessage == null) return 'Break operation failed. Please try again.';

    // Convert API error messages to user-friendly messages
    switch (apiMessage.toLowerCase()) {
      case 'attendance required before taking a break.':
        return 'Please check in first before taking a break.';
      case 'attendance not found!':
        return 'Please check in first before taking a break.';
      case 'break not found':
        return 'No active break found. Please start a break first.';
      case 'break already started':
        return 'You are already on a break.';
      case 'break already ended':
        return 'Break has already been ended.';
      case 'unauthorized':
        return 'You are not authorized to perform this action. Please login again.';
      case 'forbidden':
        return 'You do not have permission to perform this action.';
      case 'not found':
        return 'Service not found. Please check your connection.';
      case 'server error':
      case 'internal server error':
        return 'Server error. Please try again later or contact support.';
      case 'network error':
        return 'Network error. Please check your internet connection.';
      case 'timeout':
        return 'Request timeout. Please try again.';
      default:
        // For any other error, show a generic but helpful message
        if (apiMessage.contains('attendance')) {
          return 'Please check in first before taking a break.';
        } else if (apiMessage.contains('break')) {
          return 'Break operation failed. Please try again.';
        } else if (apiMessage.toLowerCase().contains('attendance required')) {
          return 'Please check in first before taking a break.';
        } else if (apiMessage.toLowerCase().contains('Attendance not found!')) {
          return 'Please check in first before taking a break.';
        } else {
          return 'Unable to perform break action. Please try again.';
        }
    }
  }

  void _startWorkingTimeTimer() {
    _stopWorkingTimeTimer(); // Stop any existing timer

    // Get the current working time from API and use it as the base
    final apiWorkingTime = checkInInfo?.workingTime;
    if (apiWorkingTime != null && apiWorkingTime.isNotEmpty) {
      _updateWorkingTimeFromAPI(); // This sets _currentWorkingTime from API
    } else {
      _currentWorkingTime = Duration.zero;
    }

    _checkInStartTime = DateTime.now();

    _workingTimeTimer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (_checkInStartTime != null) {
        // Add 1 second to the current working time instead of calculating from start
        _currentWorkingTime = Duration(
          seconds: _currentWorkingTime.inSeconds + 1,
        );
        notifyListeners();
      }
    });

    debugPrint('🕐 Started working time timer from: $_currentWorkingTime');
  }

  void _stopWorkingTimeTimer() {
    _workingTimeTimer?.cancel();
    _workingTimeTimer = null;
    _checkInStartTime = null;
    _currentWorkingTime = Duration.zero;

    debugPrint('⏹️ Stopped working time timer');
  }

  void _updateWorkingTimeFromAPI() {
    // Parse working time from API response
    final apiWorkingTime = checkInInfo?.workingTime;
    if (apiWorkingTime != null && apiWorkingTime.isNotEmpty) {
      try {
        // Parse format like "2h 31m" or "1h 46m" or "2h 31m 45s"
        final parts = apiWorkingTime.split(' ');
        int hours = 0;
        int minutes = 0;
        int seconds = 0;

        for (String part in parts) {
          if (part.endsWith('h')) {
            hours = int.tryParse(part.replaceAll('h', '')) ?? 0;
          } else if (part.endsWith('m')) {
            minutes = int.tryParse(part.replaceAll('m', '')) ?? 0;
          } else if (part.endsWith('s')) {
            seconds = int.tryParse(part.replaceAll('s', '')) ?? 0;
          }
        }

        _currentWorkingTime = Duration(
          hours: hours,
          minutes: minutes,
          seconds: seconds,
        );
        debugPrint('📊 Updated working time from API: $apiWorkingTime');
      } catch (e) {
        debugPrint('❌ Error parsing working time: $e');
      }
    }
  }

  @override
  void dispose() {
    _stopWorkingTimeTimer();
    super.dispose();
  }
}
