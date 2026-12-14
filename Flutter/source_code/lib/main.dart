import 'dart:async';
import 'package:on_hrm/core/services/workspace_suspended_handler.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/providers/attendance_report/attendance_report_provider.dart';
import 'package:on_hrm/core/providers/change_password/change_password_provider.dart';
import 'package:on_hrm/core/providers/content_pages_provider/support_provider.dart';
import 'package:on_hrm/core/providers/content_pages_provider/terms_and_condition_provider.dart';
import 'package:on_hrm/core/providers/employee_directory/employee_directory_provider.dart';
import 'package:on_hrm/core/providers/users/users_provider.dart';
import 'package:on_hrm/core/providers/language/locale_provider.dart';
import 'package:on_hrm/core/providers/auth/auth_provider.dart';
import 'package:on_hrm/core/providers/home/home_provider.dart';
import 'package:on_hrm/core/providers/splash/splash_provider.dart';
import 'package:on_hrm/core/providers/settings/settings_provider.dart';
import 'package:on_hrm/core/providers/profile/profile_provider.dart';
import 'package:on_hrm/core/providers/content_pages_provider/privacy_policy_provider.dart';
import 'package:on_hrm/core/providers/notification/notification_provider.dart';
import 'package:on_hrm/core/providers/leave/leave_provider.dart';
import 'package:on_hrm/core/providers/leave_summary/leave_summary_provider.dart';
import 'package:on_hrm/core/providers/theme/theme_provider.dart';
import 'package:on_hrm/core/providers/notification_settings/notification_settings_provider.dart';
import 'package:on_hrm/core/constants/app_themes.dart';
import 'package:on_hrm/core/services/auth_error_handler.dart';
import 'package:on_hrm/page/splash/view/splash.dart';
import 'package:on_hrm/core/providers/offline/offline_mode_provider.dart';
import 'package:on_hrm/core/providers/offline/offline_break_provider.dart';
import 'package:on_hrm/core/services/push_notification_service.dart';
import 'package:on_hrm/core/providers/notification_settings/push_category_provider.dart';

void main() async {
  runZonedGuarded(
    () async {
      WidgetsFlutterBinding.ensureInitialized();

      try {
        await EasyLocalization.ensureInitialized();
      } catch (e) {
        debugPrint("❌ EasyLocalization init failed: $e");
      }

      final localeProvider = LocaleProvider();
      await localeProvider.initializeLocale();
      final themeProvider = ThemeProvider();
      await themeProvider.initializeThemeMode();

      final offlineModeProvider = OfflineModeProvider();
      final offlineBreakProvider = OfflineBreakProvider();
      final notificationSettingsProvider = NotificationSettingsProvider();

      /*
       * Push, before the first frame.
       *
       * Registers listeners and handles the case where a notification LAUNCHED
       * the app - getInitialMessage() only returns that message once, so it has
       * to be read before anything else consumes it.
       *
       * Deliberately does not register the device token: at this point there
       * may be no workspace bound and nobody signed in. That happens after
       * login, in AuthProvider.
       *
       * Failure is swallowed inside the service - a handset with no Play
       * Services, a missing config file or a denied permission still gets a
       * fully working app, just without push.
       */
      await PushNotificationService.initialise(
        onOpened: PushNotificationService.handleRoute,
      );

      await SystemChrome.setPreferredOrientations([
        DeviceOrientation.portraitUp,
      ]);
      runApp(
        EasyLocalization(
          supportedLocales: const [
            Locale('en'),
            Locale('ar'),
            Locale('es'),
            Locale('hi'),
            Locale('zh'),
          ],
          path: 'assets/translations',
          fallbackLocale: const Locale('en'),
          child: MultiProvider(
            providers: [
              ChangeNotifierProvider.value(value: localeProvider),
              ChangeNotifierProvider.value(value: themeProvider),
              ChangeNotifierProvider.value(value: notificationSettingsProvider),
              ChangeNotifierProvider(create: (_) => PushCategoryProvider()),
              ChangeNotifierProvider(create: (_) => SplashProvider()),
              ChangeNotifierProvider(create: (_) => AuthProvider()),
              ChangeNotifierProvider(
                create:
                    (context) => HomeProvider(
                      offlineBreakProvider: offlineBreakProvider,
                      notificationSettingsProvider:
                          notificationSettingsProvider,
                    ),
              ),
              ChangeNotifierProvider.value(value: offlineModeProvider),
              ChangeNotifierProvider.value(value: offlineBreakProvider),
              ChangeNotifierProvider(create: (_) => SettingsProvider()),
              ChangeNotifierProvider(create: (_) => LeaveProvider()),
              ChangeNotifierProvider(create: (_) => UsersProvider()),
              ChangeNotifierProvider(
                create: (_) => EmployeeDirectoryProvider(),
              ),
              ChangeNotifierProvider(create: (_) => ProfileProvider()),
              ChangeNotifierProvider(create: (_) => PrivacyPolicyProvider()),
              ChangeNotifierProvider(create: (_) => SupportProvider()),
              ChangeNotifierProvider(
                create: (_) => TermsAndConditionProvider(),
              ),
              ChangeNotifierProvider(create: (_) => ChangePasswordProvider()),
              ChangeNotifierProvider(create: (_) => AttendanceReportProvider()),
              ChangeNotifierProvider(create: (_) => NotificationProvider()),
              ChangeNotifierProvider(create: (_) => LeaveSummaryProvider()),
            ],
            child: const MyApp(),
          ),
        ),
      );
    },
    (error, stack) {
      debugPrint("🔥 Uncaught Error in runZonedGuarded: $error");
      debugPrint(stack.toString());
    },
  );
}

class MyApp extends StatelessWidget {
  const MyApp({super.key});

  // Global navigator key for handling authentication errors
  static final GlobalKey<NavigatorState> navigatorKey =
      GlobalKey<NavigatorState>();

  @override
  Widget build(BuildContext context) {
    // Set the navigator key for AuthErrorHandler
    AuthErrorHandler.navigatorKey = navigatorKey;
    WorkspaceSuspendedHandler.navigatorKey = navigatorKey;
    PushNotificationService.navigatorKey = navigatorKey;

    // A notification may have LAUNCHED the app, in which case its route was
    // parked before any navigator existed. Act on it once we have drawn.
    WidgetsBinding.instance.addPostFrameCallback(
      (_) => PushNotificationService.consumePendingRoute(),
    );

    return Consumer2<LocaleProvider, ThemeProvider>(
      builder: (context, localeProvider, themeProvider, child) {
        return MaterialApp(
          navigatorKey: navigatorKey,
          debugShowCheckedModeBanner: false,
          title: "Kafaat",
          localizationsDelegates: context.localizationDelegates,
          supportedLocales: context.supportedLocales,
          locale: localeProvider.locale,
          theme: AppThemes.lightTheme,
          darkTheme: AppThemes.darkTheme,
          themeMode: themeProvider.themeMode,
          builder: (context, child) {
            return ScrollConfiguration(
              behavior: const ScrollBehavior().copyWith(overscroll: false),
              child: child!,
            );
          },
          home: SplashPage(),
        );
      },
    );
  }
}
