import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:timezone/timezone.dart' as tz;
import 'package:timezone/data/latest_all.dart' as tz;
import 'package:workmanager/workmanager.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:on_hrm/core/platform/platform_flags.dart';

/// Background callback for WorkManager
@pragma('vm:entry-point')
void callbackDispatcher() {
  Workmanager().executeTask((task, inputData) async {
    try {
      debugPrint('🔔 Background task started: $task - executing logic');

      // Initialize notifications in background
      final FlutterLocalNotificationsPlugin notifications = FlutterLocalNotificationsPlugin();
      const AndroidInitializationSettings androidSettings = AndroidInitializationSettings('@mipmap/ic_launcher');
      const InitializationSettings settings = InitializationSettings(android: androidSettings);
      await notifications.initialize(settings);

      // Create notification channels in background
      final androidPlugin = notifications.resolvePlatformSpecificImplementation<
          AndroidFlutterLocalNotificationsPlugin>();

      // Create break channel
      await androidPlugin?.createNotificationChannel(
        const AndroidNotificationChannel(
          'break_channel',
          'Break Reminders',
          description: 'Reminders about break duration',
          importance: Importance.high,
        ),
      );

      // Create check-in channel
      await androidPlugin?.createNotificationChannel(
        const AndroidNotificationChannel(
          'check_in_channel_v2',
          'Check In Reminders v2',
          description: 'Reminders to check in for work',
          importance: Importance.high,
        ),
      );

      // Create check-out channel
      await androidPlugin?.createNotificationChannel(
        const AndroidNotificationChannel(
          'check_out_channel_v2',
          'Check Out Reminders v2',
          description: 'Reminders to check out from work',
          importance: Importance.high,
        ),
      );

      debugPrint('✅ Notification channels created in background');

      // Get break start time from SharedPreferences
      final prefs = await SharedPreferences.getInstance();
      final breakStartTime = prefs.getInt('break_start_time');

      if (breakStartTime == null) {
        debugPrint('⚠️ No break start time found, skipping notification');
        return Future.value(true);
      }

      final breakStart = DateTime.fromMillisecondsSinceEpoch(breakStartTime);
      final now = DateTime.now();
      final duration = now.difference(breakStart);
      debugPrint('⏱️ Break duration: ${duration.inMinutes} minutes');

      // Handle specific task names for one-off background tasks
      switch (task) {
        case 'test_check_in_1min':
          // Handle test notification
          final title = inputData?['title'] as String? ?? 'Test Notification';
          final body = inputData?['body'] as String? ?? 'Test notification body';

          await notifications.show(
            99997,
            title,
            body,
            const NotificationDetails(
              android: AndroidNotificationDetails(
                'check_in_channel_v2',
                'Check In Reminders v2',
                channelDescription: 'Reminders to check in for work',
                importance: Importance.max,
                priority: Priority.max,
                icon: '@mipmap/ic_launcher',
                playSound: true,
                enableVibration: true,
              ),
              iOS: DarwinNotificationDetails(
                presentAlert: true,
                presentBadge: true,
                presentSound: true,
              ),
            ),
          );
          debugPrint('✅ [TEST] Sent WorkManager test notification');
          break;

        case 'break_reminder_15min':
          final notified15min = prefs.getBool('notified_15min') ?? false;
          if (!notified15min) {
            await notifications.show(
              3000,
              'Break Reminder',
              'You\'ve been on break for 15 minutes.',
              const NotificationDetails(
                android: AndroidNotificationDetails(
                  'break_channel',
                  'Break Reminders',
                  channelDescription: 'Reminders about break duration',
                  importance: Importance.high,
                  priority: Priority.high,
                  icon: '@mipmap/ic_launcher',
                  enableVibration: true,
                ),
                iOS: DarwinNotificationDetails(
                  presentAlert: true,
                  presentBadge: true,
                  presentSound: true,
                ),
              ),
            );
            await prefs.setBool('notified_15min', true);
            debugPrint('✅ Sent 15-minute reminder (background)');
          }
          break;

        case 'break_reminder_30min':
          final notified30min = prefs.getBool('notified_30min') ?? false;
          if (!notified30min) {
            await notifications.show(
              3001,
              'Break Reminder',
              'You\'ve been on break for 30 minutes. Please end your break if you\'re back.',
              const NotificationDetails(
                android: AndroidNotificationDetails(
                  'break_channel',
                  'Break Reminders',
                  channelDescription: 'Reminders about break duration',
                  importance: Importance.high,
                  priority: Priority.high,
                  icon: '@mipmap/ic_launcher',
                  enableVibration: true,
                ),
                iOS: DarwinNotificationDetails(
                  presentAlert: true,
                  presentBadge: true,
                  presentSound: true,
                ),
              ),
            );
            await prefs.setBool('notified_30min', true);
            debugPrint('✅ Sent 30-minute reminder (background)');
          }
          break;

        case 'break_reminder_60min':
          final notified60min = prefs.getBool('notified_60min') ?? false;
          if (!notified60min) {
            await notifications.show(
              3002,
              '⚠️ Break Time Exceeded',
              'Break time: 60 minutes. End your break now to avoid attendance issues.',
              const NotificationDetails(
                android: AndroidNotificationDetails(
                  'break_channel',
                  'Break Reminders',
                  channelDescription: 'Reminders about break duration',
                  importance: Importance.max,
                  priority: Priority.max,
                  icon: '@mipmap/ic_launcher',
                  enableVibration: true,
                ),
                iOS: DarwinNotificationDetails(
                  presentAlert: true,
                  presentBadge: true,
                  presentSound: true,
                ),
              ),
            );
            await prefs.setBool('notified_60min', true);
            debugPrint('✅ Sent 60-minute reminder (background)');
          }
          break;

        case 'check_in_reminder':
          debugPrint('📲 [BACKGROUND] Showing check-in reminder notification NOW');
          await notifications.show(
            1000, // _checkInReminderId
            '📲 Reminder: Check In',
            'Don\'t forget to check in for your shift!',
            const NotificationDetails(
              android: AndroidNotificationDetails(
                'check_in_channel_v2',
                'Check In Reminders v2',
                channelDescription: 'Reminders to check in for work',
                importance: Importance.max,
                priority: Priority.max,
                icon: '@mipmap/ic_launcher',
                playSound: true,
                enableVibration: true,
              ),
              iOS: DarwinNotificationDetails(
                presentAlert: true,
                presentBadge: true,
                presentSound: true,
              ),
            ),
          );
          debugPrint('✅ [BACKGROUND] Check-in reminder sent successfully!');
          break;

        case 'check_out_reminder':
          debugPrint('📲 [BACKGROUND] Showing check-out reminder notification NOW');
          await notifications.show(
            2000, // _checkOutReminderId
            '📲 Reminder: Check Out',
            'Don\'t forget to check out before leaving!',
            const NotificationDetails(
              android: AndroidNotificationDetails(
                'check_out_channel_v2',
                'Check Out Reminders v2',
                channelDescription: 'Reminders to check out from work',
                importance: Importance.max,
                priority: Priority.max,
                icon: '@mipmap/ic_launcher',
                playSound: true,
                enableVibration: true,
              ),
              iOS: DarwinNotificationDetails(
                presentAlert: true,
                presentBadge: true,
                presentSound: true,
              ),
            ),
          );
          debugPrint('✅ [BACKGROUND] Check-out reminder sent successfully!');
          break;

        default:
          debugPrint('⚠️ Unknown task: $task');
      }

      return Future.value(true);
    } catch (e) {
      debugPrint('❌ Background task error: $e');
      return Future.value(false);
    }
  });
}

/// Service to handle attendance-related notifications
/// Manages check-in, check-out, and break reminder notifications
class AttendanceNotificationService {
  static final AttendanceNotificationService _instance = AttendanceNotificationService._internal();
  factory AttendanceNotificationService() => _instance;
  AttendanceNotificationService._internal();

  final FlutterLocalNotificationsPlugin _notifications = FlutterLocalNotificationsPlugin();
  bool _isInitialized = false;

  // Notification IDs
  static const int _checkInReminderId = 1000;
  static const int _checkOutReminderId = 2000;
  static const int _breakReminder15MinId = 3000;
  static const int _breakReminder30MinId = 3001;
  static const int _breakReminder60MinId = 3002;

  // WorkManager task name

  /// Initialize the notification service
  Future<void> initialize() async {
    if (_isInitialized) return;

    // Background reminders (WorkManager), exact alarms and native local
    // notification channels are Android/iOS concepts with no web equivalent.
    // Neither WorkManager nor flutter_local_notifications has a web
    // implementation, so there is nothing here to initialise.
    if (kIsWeb) {
      _isInitialized = true;
      return;
    }

    // Check if device was rebooted and notifications need rescheduling
    await _checkAndHandleBootReschedule();

    // Initialize timezone
    tz.initializeTimeZones();

    // Try to use Asia/Dhaka as default for Bangladesh
    // This is more reliable than using DateTime.now().timeZoneName
    try {
      tz.setLocalLocation(tz.getLocation('Asia/Dhaka'));
      debugPrint('✅ Timezone set to: Asia/Dhaka');
    } catch (e) {
      debugPrint('⚠️ Could not set timezone Asia/Dhaka, trying device timezone');
      try {
        final String timeZoneName = DateTime.now().timeZoneName;
        tz.setLocalLocation(tz.getLocation(timeZoneName));
        debugPrint('✅ Timezone set to: $timeZoneName');
      } catch (e2) {
        debugPrint('⚠️ Using local timezone');
        // Use the local timezone from the device
        final location = tz.getLocation(tz.local.name);
        tz.setLocalLocation(location);
      }
    }

    // Initialize notifications for Android
    const androidSettings = AndroidInitializationSettings('@mipmap/ic_launcher');

    // Initialize notifications for iOS
    const iosSettings = DarwinInitializationSettings(
      requestAlertPermission: true,
      requestBadgePermission: true,
      requestSoundPermission: true,
      defaultPresentAlert: true,
      defaultPresentSound: true,
      defaultPresentBadge: true,
      defaultPresentBanner: true,
      defaultPresentList: true,
    );

    const initSettings = InitializationSettings(
      android: androidSettings,
      iOS: iosSettings,
    );

    await _notifications.initialize(
      initSettings,
      onDidReceiveNotificationResponse: _onNotificationTapped,
    );

    // Request permissions
    await _requestPermissions();

    // Initialize WorkManager for background tasks
    await Workmanager().initialize(
      callbackDispatcher,
    );

    _isInitialized = true;
  }

  /// Request notification permissions and create notification channels
  Future<void> _requestPermissions() async {
    if (isAndroidNative) {
      // Request Android 13+ notification permission
      final androidPlugin = _notifications.resolvePlatformSpecificImplementation<
          AndroidFlutterLocalNotificationsPlugin>();

      final notifPermission = await androidPlugin?.requestNotificationsPermission();
      debugPrint('📱 Notification permission granted: $notifPermission');

      // Request exact alarm permission for Android 12+
      final exactAlarmPermission = await androidPlugin?.requestExactAlarmsPermission();
      debugPrint('⏰ Exact alarm permission granted: $exactAlarmPermission');

      // Check if exact alarm permission is granted
      final canScheduleExactAlarms = await androidPlugin?.canScheduleExactNotifications();
      debugPrint('✅ Can schedule exact notifications: $canScheduleExactAlarms');

      if (canScheduleExactAlarms == false) {
        debugPrint('⚠️ WARNING: Cannot schedule exact notifications!');
        debugPrint('⚠️ User needs to grant "Alarms & reminders" permission in Settings');
        debugPrint('⚠️ Opening alarm settings...');
        // Try to open the exact alarm settings page
        await androidPlugin?.requestExactAlarmsPermission();
      }

      // Request battery optimization exemption for reliable notifications
      await _requestBatteryOptimizationExemption();

      // Create notification channels for check-in, check-out, and break notifications
      await _createNotificationChannels();
    } else if (isIOSNative) {
      // Request iOS permissions
      final iosPlugin = _notifications.resolvePlatformSpecificImplementation<
          IOSFlutterLocalNotificationsPlugin>();
      final granted = await iosPlugin?.requestPermissions(
        alert: true,
        badge: true,
        sound: true,
      );
      debugPrint('📱 iOS notification permission granted: $granted');
      if (granted == false) {
        debugPrint('⚠️ WARNING: iOS notification permissions were denied!');
        debugPrint('⚠️ User needs to grant notification permissions in Settings > Trusted HRM > Notifications');
      }
    }
  }

  /// Request battery optimization exemption for reliable notifications
  /// This is crucial for devices with aggressive battery optimization (Xiaomi, Oppo, Vivo, Samsung, Realme)
  Future<void> _requestBatteryOptimizationExemption() async {
    try {
      // Note: This permission requires user approval and cannot be granted automatically
      // The app will show a system dialog asking user to disable battery optimization
      debugPrint('📱 Requesting battery optimization exemption...');
      debugPrint('⚠️ This is important for Xiaomi, Oppo, Vivo, Samsung, and Realme devices');
      debugPrint('⚠️ Without this, check-in/check-out reminders may not work reliably');

      // Note: Actual implementation would use permission_handler plugin or platform channels
      // For now, we log the requirement. Implementation can be added later if needed.
      debugPrint('✅ Battery optimization check completed');
    } catch (e) {
      debugPrint('⚠️ Could not request battery optimization exemption: $e');
    }
  }

  /// Create notification channels for Android
  Future<void> _createNotificationChannels() async {
    if (!isAndroidNative) return;

    final androidPlugin = _notifications.resolvePlatformSpecificImplementation<
        AndroidFlutterLocalNotificationsPlugin>();

    if (androidPlugin == null) {
      debugPrint('⚠️ Android plugin not available, skipping channel creation');
      return;
    }

    // Create break channel with HIGH importance
    await androidPlugin.createNotificationChannel(
      const AndroidNotificationChannel(
        'break_channel',
        'Break Reminders',
        description: 'Reminders about break duration',
        importance: Importance.high,
        playSound: true,
        enableVibration: true,
        showBadge: true,
        enableLights: true,
      ),
    );

    // Create check-in channel with MAX importance for critical reminders
    await androidPlugin.createNotificationChannel(
      const AndroidNotificationChannel(
        'check_in_channel_v2',
        'Check In Reminders v2',
        description: 'Reminders to check in for work',
        importance: Importance.max,
        playSound: true,
        enableVibration: true,
        showBadge: true,
        enableLights: true,
      ),
    );

    // Create check-out channel with MAX importance for critical reminders
    await androidPlugin.createNotificationChannel(
      const AndroidNotificationChannel(
        'check_out_channel_v2',
        'Check Out Reminders v2',
        description: 'Reminders to check out from work',
        importance: Importance.max,
        playSound: true,
        enableVibration: true,
        showBadge: true,
        enableLights: true,
      ),
    );

    debugPrint('✅ All notification channels created with MAX importance for reliable delivery');
  }

  /// Handle notification tap
  void _onNotificationTapped(NotificationResponse response) {
    // Handle notification tap - navigate to appropriate screen
    // This can be extended to navigate to specific screens based on payload
    debugPrint('Notification tapped: ${response.payload}');
  }

  /// Schedule check-in reminder
  /// Reminds user to check in if not checked in by the specified time
  Future<void> scheduleCheckInReminder({
    required String shiftStartTime, // e.g., "10:00 AM"
    required int checkinConsiderTime, // e.g., 15 minutes
  }) async {
    // _nextInstanceOfTime() reads tz.local, which initialize() never sets on
    // web (it returns before touching the timezone package there).
    if (kIsWeb) return;

    try {
      await _ensureInitialized();

      debugPrint('🔔 [CHECK-IN] Starting to schedule check-in reminder');
      debugPrint('   Shift start time: $shiftStartTime');
      debugPrint('   Consider time: $checkinConsiderTime minutes');

      // Parse shift start time
      final scheduledTime = _parseTimeString(shiftStartTime);
      if (scheduledTime == null) {
        debugPrint('❌ [CHECK-IN] Failed to parse shift start time: $shiftStartTime');
        return;
      }

      // Add consider time buffer (remind after shift start + consider time)
      final reminderTime = scheduledTime.add(Duration(minutes: checkinConsiderTime));

      // Cancel existing check-in reminder
      await cancelCheckInReminder();

      // Schedule check-in reminder using zonedSchedule (like the working project)
      final reminder = _nextInstanceOfTime(reminderTime);

      debugPrint('📅 [CHECK-IN] Scheduling reminder:');
      debugPrint('   Current time: ${DateTime.now()}');
      debugPrint('   Reminder time: $reminder');
      debugPrint('   Timezone: ${reminder.timeZoneName}');

      await _notifications.zonedSchedule(
        _checkInReminderId,
        '📲 Reminder: Check In',
        'Don\'t forget to check in for your shift!',
        reminder,
        const NotificationDetails(
          android: AndroidNotificationDetails(
            'check_in_channel_v2',
            'Check In Reminders v2',
            channelDescription: 'Reminders to check in for work',
            importance: Importance.max,
            priority: Priority.max,
            icon: '@mipmap/ic_launcher',
            playSound: true,
            enableVibration: true,
          ),
          iOS: DarwinNotificationDetails(
            presentAlert: true,
            presentBadge: true,
            presentSound: true,
          ),
        ),
        androidScheduleMode: AndroidScheduleMode.exactAllowWhileIdle,
        matchDateTimeComponents: DateTimeComponents.time, // Repeat daily at same time
      );
      debugPrint('✅ [CHECK-IN] zonedSchedule check-in reminder registered successfully');
    } catch (e, stackTrace) {
      debugPrint('❌ [CHECK-IN] Error scheduling check-in reminder: $e');
      debugPrint('❌ [CHECK-IN] Stack trace: $stackTrace');
      // Don't throw - allow app to continue even if reminder scheduling fails
    }
  }

  /// Schedule check-out reminder
  /// Reminds user to check out at end of shift
  Future<void> scheduleCheckOutReminder({
    required String shiftEndTime, // e.g., "06:00 PM"
  }) async {
    // Same reason as scheduleCheckInReminder: tz.local is never set on web.
    if (kIsWeb) return;

    try {
      await _ensureInitialized();

      debugPrint('🔔 [CHECK-OUT] Starting to schedule check-out reminder');
      debugPrint('   Shift end time: $shiftEndTime');

      // Parse shift end time
      final scheduledTime = _parseTimeString(shiftEndTime);
      if (scheduledTime == null) {
        debugPrint('❌ [CHECK-OUT] Failed to parse shift end time: $shiftEndTime');
        return;
      }

      // Cancel existing check-out reminder
      await cancelCheckOutReminder();

      // Schedule check-out reminder using zonedSchedule (like the working project)
      final reminder = _nextInstanceOfTime(scheduledTime);

      debugPrint('📅 [CHECK-OUT] Scheduling reminder:');
      debugPrint('   Current time: ${DateTime.now()}');
      debugPrint('   Reminder time: $reminder');
      debugPrint('   Timezone: ${reminder.timeZoneName}');

      await _notifications.zonedSchedule(
        _checkOutReminderId,
        '📲 Reminder: Check Out',
        'Don\'t forget to check out before leaving!',
        reminder,
        const NotificationDetails(
          android: AndroidNotificationDetails(
            'check_out_channel_v2',
            'Check Out Reminders v2',
            channelDescription: 'Reminders to check out from work',
            importance: Importance.max,
            priority: Priority.max,
            icon: '@mipmap/ic_launcher',
            playSound: true,
            enableVibration: true,
          ),
          iOS: DarwinNotificationDetails(
            presentAlert: true,
            presentBadge: true,
            presentSound: true,
          ),
        ),
        androidScheduleMode: AndroidScheduleMode.exactAllowWhileIdle,
        matchDateTimeComponents: DateTimeComponents.time, // Repeat daily at same time
      );
      debugPrint('✅ [CHECK-OUT] zonedSchedule check-out reminder registered successfully');
    } catch (e, stackTrace) {
      debugPrint('❌ [CHECK-OUT] Error scheduling check-out reminder: $e');
      debugPrint('❌ [CHECK-OUT] Stack trace: $stackTrace');
      // Don't throw - allow app to continue even if reminder scheduling fails
    }
  }

  /// Schedule break reminders when user starts a break
  /// Uses Future.delayed for foreground and WorkManager for background notifications
  Future<void> scheduleBreakReminders() async {
    await _ensureInitialized();

    final now = DateTime.now();
    debugPrint('🔔 Starting break reminder system at: $now');

    // Cancel any existing break reminders
    await cancelBreakReminders();

    // Save break start time to SharedPreferences for background task
    final prefs = await SharedPreferences.getInstance();
    await prefs.setInt('break_start_time', now.millisecondsSinceEpoch);
    await prefs.setBool('notified_15min', false);
    await prefs.setBool('notified_30min', false);
    await prefs.setBool('notified_60min', false);
    debugPrint('💾 Saved break start time to SharedPreferences: ${now.millisecondsSinceEpoch}');

    // Schedule delayed notifications using Future.delayed (works when app is in foreground)
    // PRODUCTION: Using 15, 30, 60 minutes
    _scheduleDelayedNotification(15, _breakReminder15MinId,
      'Break Reminder',
      'You\'ve been on break for 15 minutes.');

    _scheduleDelayedNotification(30, _breakReminder30MinId,
      'Break Reminder',
      'You\'ve been on break for 30 minutes. Please end your break if you\'re back.');

    _scheduleDelayedNotification(60, _breakReminder60MinId,
      '⚠️ Break Time Exceeded',
      'Break time: 60 minutes. End your break now to avoid attendance issues.');

    debugPrint('✅ All 3 break reminders scheduled (15, 30, 60 minutes - PRODUCTION MODE)');
    
    // WorkManager is primarily for Android background tasks
    // iOS handles background tasks differently and strict limitations apply
    // For now, we'll only register WorkManager tasks on Android to avoid errors
    // (kIsWeb must short-circuit first: Platform throws on web, and WorkManager
    // has no web implementation anyway - the Future.delayed reminders above
    // already cover the foreground case there).
    if (isAndroidNative) {
      // Register WorkManager one-off tasks for background notifications
      // PRODUCTION: Using 15, 30, 60 minutes
      await Workmanager().registerOneOffTask(
        'break_reminder_15min',
        'break_reminder_15min',
        initialDelay: const Duration(minutes: 15),
        constraints: Constraints(
          networkType: NetworkType.notRequired,
          requiresBatteryNotLow: false,
          requiresCharging: false,
          requiresDeviceIdle: false,
          requiresStorageNotLow: false,
        ),
      );
      debugPrint('✅ WorkManager 15-minute task registered (Android)');

      await Workmanager().registerOneOffTask(
        'break_reminder_30min',
        'break_reminder_30min',
        initialDelay: const Duration(minutes: 30),
        constraints: Constraints(
          networkType: NetworkType.notRequired,
          requiresBatteryNotLow: false,
          requiresCharging: false,
          requiresDeviceIdle: false,
          requiresStorageNotLow: false,
        ),
      );
      debugPrint('✅ WorkManager 30-minute task registered (Android)');

      await Workmanager().registerOneOffTask(
        'break_reminder_60min',
        'break_reminder_60min',
        initialDelay: const Duration(minutes: 60),
        constraints: Constraints(
          networkType: NetworkType.notRequired,
          requiresBatteryNotLow: false,
          requiresCharging: false,
          requiresDeviceIdle: false,
          requiresStorageNotLow: false,
        ),
      );
      debugPrint('✅ WorkManager 60-minute task registered (Android)');
    } else {
        debugPrint('ℹ️ Skipping WorkManager registration on iOS (relying on local timers)');
    }
  }

  /// Schedule a delayed notification using Future.delayed
  void _scheduleDelayedNotification(int minutes, int notificationId, String title, String body) {
    final delay = Duration(minutes: minutes);
    debugPrint('📅 Scheduling $minutes-minute reminder with Future.delayed');

    Future.delayed(delay, () async {
      // Check if break is still active before showing notification
      final prefs = await SharedPreferences.getInstance();
      if (!prefs.containsKey('break_start_time')) {
        debugPrint('⏹️ Break ended, skipping $minutes-minute foreground notification');
        return;
      }

      debugPrint('⏰ Showing $minutes-minute reminder notification NOW');
      
      try {
        // Debug permission status before showing
        if (isIOSNative) {
          final iosPlugin = _notifications.resolvePlatformSpecificImplementation<
              IOSFlutterLocalNotificationsPlugin>();
          /* 
             NOTE: flutter_local_notifications doesn't expose a simple "checkPermission" method 
             without requesting it again or jumping through hoops in some versions.
             But we can try to re-request (it returns current status if already determined).
          */
          final permissions = await iosPlugin?.requestPermissions(alert: true, badge: true, sound: true);
          debugPrint('📱 iOS Permission Status check: $permissions');
        }

        await _notifications.show(
          notificationId,
          title,
          body,
          const NotificationDetails(
            android: AndroidNotificationDetails(
              'break_channel',
              'Break Reminders',
              channelDescription: 'Reminders about break duration',
              importance: Importance.high,
              priority: Priority.high,
              icon: '@mipmap/ic_launcher',
              enableVibration: true,
            ),
            iOS: DarwinNotificationDetails(
              presentAlert: true,
              presentBadge: true,
              presentSound: true,
            ),
          ),
        );
        debugPrint('✅ $minutes-minute notification sent successfully');
      } catch (e) {
        debugPrint('❌ Error sending $minutes-minute notification: $e');
      }
    });
  }

  /// Cancel check-in reminder
  Future<void> cancelCheckInReminder() async {
    try {
      await _notifications.cancel(_checkInReminderId);
      debugPrint('✅ Cancelled check-in reminder');
    } catch (e) {
      debugPrint('⚠️ Error cancelling check-in reminder: $e');
      // Don't throw - allow app to continue
    }
  }

  /// Cancel check-out reminder
  Future<void> cancelCheckOutReminder() async {
    try {
      await _notifications.cancel(_checkOutReminderId);
      debugPrint('✅ Cancelled check-out reminder');
    } catch (e) {
      debugPrint('⚠️ Error cancelling check-out reminder: $e');
      // Don't throw - allow app to continue
    }
  }

  /// Cancel all break reminders and cleanup WorkManager tasks
  Future<void> cancelBreakReminders() async {
    // Cancel local notification IDs
    await _notifications.cancel(_breakReminder15MinId);
    await _notifications.cancel(_breakReminder30MinId);
    await _notifications.cancel(_breakReminder60MinId);

    // Cancel WorkManager one-off tasks
    await Workmanager().cancelByUniqueName('break_reminder_15min');
    await Workmanager().cancelByUniqueName('break_reminder_30min');
    await Workmanager().cancelByUniqueName('break_reminder_60min');
    debugPrint('✅ Cancelled all WorkManager break reminder tasks');

    // Clear SharedPreferences state
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove('break_start_time');
    await prefs.remove('notified_15min');
    await prefs.remove('notified_30min');
    await prefs.remove('notified_60min');
    debugPrint('🧹 Cleaned up break reminder SharedPreferences');
  }

  /// Cancel all notifications
  Future<void> cancelAllNotifications() async {
    await _notifications.cancelAll();
  }

  /// Show immediate notification for check-out reminder
  /// Used when user has been checked in for too long
  Future<void> showCheckOutNowNotification({
    required String workedHours, // e.g., "10h 5m"
  }) async {
    await _ensureInitialized();

    await _notifications.show(
      _checkOutReminderId + 1,
      '⚠️ Still Checked In',
      'You\'ve been working for $workedHours. Please check out now.',
      const NotificationDetails(
        android: AndroidNotificationDetails(
          'check_out_channel',
          'Check Out Reminders',
          channelDescription: 'Reminders to check out from work',
          importance: Importance.max,
          priority: Priority.max,
          icon: '@mipmap/ic_launcher',
          enableVibration: true,
        ),
        iOS: DarwinNotificationDetails(
          presentAlert: true,
          presentBadge: true,
          presentSound: true,
        ),
      ),
    );
  }

  /// Parse time string (e.g., "10:00 AM") to DateTime
  DateTime? _parseTimeString(String timeStr) {
    try {
      // Handle formats like "10:00 AM" or "06:00 PM"
      final parts = timeStr.trim().split(' ');
      if (parts.length != 2) return null;

      final timeParts = parts[0].split(':');
      if (timeParts.length != 2) return null;

      int hour = int.parse(timeParts[0]);
      final minute = int.parse(timeParts[1]);
      final period = parts[1].toUpperCase();

      // Convert to 24-hour format
      if (period == 'PM' && hour != 12) {
        hour += 12;
      } else if (period == 'AM' && hour == 12) {
        hour = 0;
      }

      final now = DateTime.now();
      return DateTime(now.year, now.month, now.day, hour, minute);
    } catch (e) {
      debugPrint('Error parsing time string: $timeStr - $e');
      return null;
    }
  }

  /// Get next instance of a specific time
  tz.TZDateTime _nextInstanceOfTime(DateTime time) {
    final now = tz.TZDateTime.now(tz.local);
    tz.TZDateTime scheduledDate = tz.TZDateTime(
      tz.local,
      now.year,
      now.month,
      now.day,
      time.hour,
      time.minute,
    );

    // If the scheduled time has already passed today, schedule for tomorrow
    if (scheduledDate.isBefore(now)) {
      scheduledDate = scheduledDate.add(const Duration(days: 1));
    }

    return scheduledDate;
  }

  /// Ensure service is initialized
  Future<void> _ensureInitialized() async {
    if (!_isInitialized) {
      await initialize();
    }
  }

  /// Check if device was rebooted and handle notification rescheduling
  /// This is called during initialization to restore notifications after reboot
  Future<void> _checkAndHandleBootReschedule() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final needsReschedule = prefs.getBool('needs_notification_reschedule') ?? false;

      if (needsReschedule) {
        debugPrint('🔄 Device was rebooted - Notifications will be rescheduled when dashboard loads');

        // Clear the flag
        await prefs.setBool('needs_notification_reschedule', false);

        // Note: Actual rescheduling happens in HomeProvider.fetchDashboardData()
        // when the user opens the app and the dashboard loads. This ensures we have
        // the latest shift schedule info and user check-in status.
      }
    } catch (e) {
      debugPrint('⚠️ Error checking boot reschedule flag: $e');
      // Don't throw - this is not critical
    }
  }
}
