import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:on_hrm/core/services/attendance_notification_service.dart';

/// Provider to manage notification settings and preferences
class NotificationSettingsProvider with ChangeNotifier {
  // SharedPreferences keys
  static const String _keyBreakRemindersEnabled = 'break_reminders_enabled';
  static const String _keyCheckInReminderEnabled = 'check_in_reminder_enabled';
  static const String _keyCheckOutReminderEnabled = 'check_out_reminder_enabled';

  // Settings
  bool _breakRemindersEnabled = true;
  bool _checkInReminderEnabled = true;
  bool _checkOutReminderEnabled = true;

  bool get breakRemindersEnabled => _breakRemindersEnabled;
  bool get checkInReminderEnabled => _checkInReminderEnabled;
  bool get checkOutReminderEnabled => _checkOutReminderEnabled;

  final AttendanceNotificationService _notificationService = AttendanceNotificationService();

  /// Initialize the provider and load settings
  Future<void> initialize() async {
    await _loadSettings();
    await _notificationService.initialize();
    notifyListeners();
  }

  /// Load settings from SharedPreferences
  Future<void> _loadSettings() async {
    final prefs = await SharedPreferences.getInstance();
    _breakRemindersEnabled = prefs.getBool(_keyBreakRemindersEnabled) ?? true;
    _checkInReminderEnabled = prefs.getBool(_keyCheckInReminderEnabled) ?? true;
    _checkOutReminderEnabled = prefs.getBool(_keyCheckOutReminderEnabled) ?? true;
  }

  /// Toggle break reminders
  Future<void> toggleBreakReminders(bool enabled) async {
    _breakRemindersEnabled = enabled;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_keyBreakRemindersEnabled, enabled);

    // Cancel break reminders if disabled
    if (!enabled) {
      await _notificationService.cancelBreakReminders();
    }

    notifyListeners();
  }

  /// Toggle check-in reminder
  Future<void> toggleCheckInReminder(bool enabled) async {
    _checkInReminderEnabled = enabled;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_keyCheckInReminderEnabled, enabled);

    // Cancel check-in reminder if disabled
    if (!enabled) {
      await _notificationService.cancelCheckInReminder();
    }

    notifyListeners();
  }

  /// Toggle check-out reminder
  Future<void> toggleCheckOutReminder(bool enabled) async {
    _checkOutReminderEnabled = enabled;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_keyCheckOutReminderEnabled, enabled);

    // Cancel check-out reminder if disabled
    if (!enabled) {
      await _notificationService.cancelCheckOutReminder();
    }

    notifyListeners();
  }

  /// Disable all notifications
  Future<void> disableAllNotifications() async {
    await toggleBreakReminders(false);
    await toggleCheckInReminder(false);
    await toggleCheckOutReminder(false);
    await _notificationService.cancelAllNotifications();
    notifyListeners();
  }

  /// Enable all notifications
  Future<void> enableAllNotifications() async {
    await toggleBreakReminders(true);
    await toggleCheckInReminder(true);
    await toggleCheckOutReminder(true);
    notifyListeners();
  }
}
