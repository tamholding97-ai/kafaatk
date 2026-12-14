import 'dart:convert';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:on_hrm/configs/api_configs.dart';
import 'package:on_hrm/data/local/shared_pref.dart';
import 'package:on_hrm/page/notification/view/notification_page.dart';

/// Push notifications, via Firebase Cloud Messaging.
///
/// FCM ONLY. No Analytics, Crashlytics or any other Firebase product -
/// `firebase_core` is present because it is the plugin that reads the config
/// file and creates the app handle `firebase_messaging` attaches to, not
/// because any other service is in use.
///
/// TENANCY. The platform shares one Firebase project, because there is a single
/// published app build with a single bundle id. A device token is therefore a
/// bearer capability to reach this handset, with no notion of which workspace it
/// belongs to. Separation comes from WHERE the token is stored: registration
/// posts to the tenant-scoped API, so the row lands in that workspace's own
/// database, and the server only ever sends to tokens it read from the workspace
/// raising the notification.
///
/// The consequence, and the reason [unregister] exists: a device that logs out
/// or switches company MUST delete its token server-side first. Leave it behind
/// and the handset keeps receiving the previous employee's - or the previous
/// workspace's - notifications.
class PushNotificationService {
  PushNotificationService._();

  static bool _initialised = false;
  static String? _lastRegisteredToken;

  /// Set by MyApp, matching AuthErrorHandler and WorkspaceSuspendedHandler.
  static GlobalKey<NavigatorState>? navigatorKey;

  /// A route a notification asked us to open, not yet acted on.
  ///
  /// Needed because a notification can LAUNCH the app: initialise() runs before
  /// runApp(), when there is no navigator to push onto. The route is parked
  /// here and consumed once the first frame is up.
  static String? _pendingRoute;

  /// Foreground notifications are drawn locally; FCM does not display them
  /// itself while the app is open. Reuses the plugin already in the project for
  /// attendance reminders.
  static final FlutterLocalNotificationsPlugin _local =
      FlutterLocalNotificationsPlugin();

  static const AndroidNotificationChannel _channel = AndroidNotificationChannel(
    'kafaat_push',
    'Notifications',
    description: 'Approvals, notices and other workspace updates.',
    importance: Importance.high,
  );

  /// Called once, after Firebase is available.
  ///
  /// Deliberately does NOT register the token: at app start there may be no
  /// workspace bound and nobody signed in, and posting a token to the API then
  /// would either fail or - worse, if a previous session's base URL were still
  /// in place - register this device against the wrong workspace.
  /// [registerForCurrentUser] is called after sign-in instead.
  static Future<void> initialise({
    void Function(String route)? onOpened,
  }) async {
    if (_initialised) return;

    try {
      // No Firebase Web App has been registered for this project yet (no
      // firebase_options.dart web entry, no config in web/index.html) -
      // Firebase.initializeApp() has nothing to read on web and throws deep
      // in firebase_core_web rather than failing cleanly. Skip Firebase (and
      // therefore push, entirely) on web until that configuration exists.
      // TODO(web-push): run `flutterfire configure` for a Web app (or add
      // the config manually), get a VAPID key, add
      // web/firebase-messaging-sw.js, then drop this guard and the two below.
      if (kIsWeb) {
        _initialised = true;
        return;
      }

      await Firebase.initializeApp();

      // flutter_local_notifications draws the foreground banner.
      await _local.initialize(
        const InitializationSettings(
          android: AndroidInitializationSettings('@mipmap/ic_launcher'),
          iOS: DarwinInitializationSettings(),
        ),
        onDidReceiveNotificationResponse: (response) {
          final route = response.payload;
          if (route != null && route.isNotEmpty) onOpened?.call(route);
        },
      );

      await _local
          .resolvePlatformSpecificImplementation<
            AndroidFlutterLocalNotificationsPlugin
          >()
          ?.createNotificationChannel(_channel);

      // iOS shows nothing without explicit permission; Android 13+ needs the
      // runtime POST_NOTIFICATIONS grant, which this also triggers.
      await FirebaseMessaging.instance.requestPermission();

      FirebaseMessaging.onMessage.listen(_showForeground);

      // Tapped while the app was backgrounded.
      FirebaseMessaging.onMessageOpenedApp.listen((message) {
        final route = message.data['redirect'];
        if (route is String && route.isNotEmpty) onOpened?.call(route);
      });

      // Tapped while the app was terminated - the message that launched it.
      final initial = await FirebaseMessaging.instance.getInitialMessage();
      final initialRoute = initial?.data['redirect'];
      if (initialRoute is String && initialRoute.isNotEmpty) {
        onOpened?.call(initialRoute);
      }

      // A refreshed token is useless until the server knows it.
      FirebaseMessaging.instance.onTokenRefresh.listen((token) {
        _lastRegisteredToken = null;
        registerForCurrentUser();
      });

      _initialised = true;
    } catch (e) {
      // Push is an enhancement. A device with no Play Services, a missing
      // config file, or a denied permission must still get a working app.
      debugPrint('Push initialise failed (continuing without push): $e');
    }
  }

  /// Register this device against the CURRENT workspace and user.
  ///
  /// Call after sign-in, and after a workspace switch. Safe to call repeatedly:
  /// the server upserts on the token, and a token already sent this session is
  /// skipped.
  static Future<void> registerForCurrentUser() async {
    // On web, getToken() requires a VAPID key (Firebase console -> Cloud
    // Messaging -> Web configuration) or it throws rather than returning
    // null. None is wired up yet, so skip rather than fail on every call.
    // TODO(web-push): pass vapidKey: '<key>' here once one exists, and drop
    // this early return.
    if (kIsWeb) return;

    try {
      final token = await FirebaseMessaging.instance.getToken();
      if (token == null || token.isEmpty) return;

      // Nothing to register against yet.
      final authToken = await SharedPref.getValue(SharedPref.keyAuthToken);
      if (authToken == null || authToken.isEmpty) return;

      if (_lastRegisteredToken == token) return;

      final dio = ApiConfig.getDio();
      await dio?.post(
        '/device-token',
        data: {
          'token': token,
          'platform':
              defaultTargetPlatform == TargetPlatform.iOS ? 'ios' : 'android',
        },
      );

      _lastRegisteredToken = token;
    } catch (e) {
      debugPrint('Push registration failed: $e');
    }
  }

  /// Tell the server to stop sending to this device.
  ///
  /// MUST run BEFORE the session is cleared, because the request needs the
  /// bearer token and the workspace base URL that are about to be wiped. On a
  /// shared handset, skipping this leaves one employee receiving another's
  /// notifications.
  static Future<void> unregister() async {
    // See the matching guard in registerForCurrentUser(): no VAPID key wired
    // up for web yet, so there is no token to unregister.
    if (kIsWeb) {
      _lastRegisteredToken = null;
      return;
    }

    try {
      final token = await FirebaseMessaging.instance.getToken();
      if (token == null || token.isEmpty) return;

      final dio = ApiConfig.getDio();
      await dio?.delete('/device-token', data: {'token': token});
    } catch (e) {
      // Best effort. The server also prunes tokens FCM reports as dead, so a
      // failure here degrades rather than breaks - but it is why that pruning
      // exists.
      debugPrint('Push unregister failed: $e');
    } finally {
      _lastRegisteredToken = null;
    }
  }

  /// Open whatever a tapped notification pointed at.
  ///
  /// Every destination is the in-app notification list rather than a per-type
  /// deep link. That is deliberate and honest about what exists: the app has no
  /// route table to resolve `leave_request` or `payslip` against, and sending
  /// someone to a screen that cannot render their record is worse than sending
  /// them to the list that definitely can. The server already stores a specific
  /// `mobile_redirect_url` per notification, so per-type routing is a matter of
  /// mapping these strings once a route table exists.
  static void handleRoute(String route) {
    final context = navigatorKey?.currentContext;

    if (context == null) {
      // Launched by the notification: no navigator yet. Park it.
      _pendingRoute = route;

      return;
    }

    Navigator.of(
      context,
    ).push(MaterialPageRoute(builder: (_) => const NotificationPage()));
  }

  /// Act on a route parked before the navigator existed. Called once the app
  /// has drawn its first frame.
  static void consumePendingRoute() {
    final route = _pendingRoute;
    _pendingRoute = null;

    if (route != null && route.isNotEmpty) handleRoute(route);
  }

  /// Draw a foreground message locally.
  ///
  /// Runs off a stream listener, outside initialise()'s try/catch, so it must
  /// guard itself - an uncaught throw here would otherwise be unhandled.
  static Future<void> _showForeground(RemoteMessage message) async {
    if (kIsWeb) return; // _local was never initialised on web; see initialise().

    final notification = message.notification;
    if (notification == null) return;

    try {
      await _local.show(
        message.hashCode,
        notification.title,
        notification.body,
        NotificationDetails(
          android: AndroidNotificationDetails(
            _channel.id,
            _channel.name,
            channelDescription: _channel.description,
            importance: Importance.high,
            priority: Priority.high,
          ),
          iOS: const DarwinNotificationDetails(),
        ),
        payload: message.data['redirect'] as String? ?? '',
      );
    } catch (e) {
      debugPrint('Foreground notification display failed: $e');
    }
  }

  /// Diagnostics only - never logged in release.
  static Future<String> debugState() async {
    final token = kIsWeb ? null : await FirebaseMessaging.instance.getToken();

    return jsonEncode({
      'initialised': _initialised,
      'has_token': token != null && token.isNotEmpty,
      'registered': _lastRegisteredToken != null,
    });
  }
}
