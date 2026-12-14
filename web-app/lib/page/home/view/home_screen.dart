import 'package:flutter/material.dart';
import 'package:on_hrm/core/utils/logger.dart';
import 'package:on_hrm/core/utils/responsive_utils.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/common_widgets/background_image.dart';
import 'package:on_hrm/core/common_widgets/error_screen.dart';
import 'package:on_hrm/core/common_widgets/shimmer_loading.dart';
import 'package:on_hrm/core/common_widgets/animated_section.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/providers/home/home_provider.dart';
import 'package:on_hrm/core/providers/offline/offline_mode_provider.dart';
import 'package:on_hrm/page/home/view/widget/attendance_action_bar.dart';
import 'package:on_hrm/page/home/view/widget/home_top_bar.dart';
import 'package:on_hrm/page/home/view/widget/time_log_widget.dart';
import 'package:on_hrm/page/offline/offline_attendance_screen.dart';
import 'package:on_hrm/page/bottom_nav/view/bottom_navigation_bar.dart';
import 'package:on_hrm/core/widgets/check_in_tooltip_overlay.dart';
import 'package:on_hrm/data/local/shared_pref.dart';
import 'package:on_hrm/core/responsive/adaptive_scaffold.dart';
import 'package:on_hrm/core/responsive/breakpoints.dart';
import 'package:on_hrm/core/responsive/adaptive_columns.dart';
import 'package:go_router/go_router.dart';
import 'package:on_hrm/core/router/routes.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  String selectedTab = "check";
  int _lastHandledSyncToken = 0;
  bool _hasAnimated = false;
  final GlobalKey _checkInButtonKey = GlobalKey();

  @override
  void initState() {
    super.initState();
    // Fetch both dashboard and system configuration data when screen loads
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final offlineProvider = context.read<OfflineModeProvider>();
      offlineProvider.initialize().then((_) {
        _lastHandledSyncToken = offlineProvider.syncToken;
      });
      context.read<HomeProvider>().fetchAllData();
      _checkFirstTimeLogin();
    });
  }

  Future<void> _checkFirstTimeLogin() async {
    final hasSeenTooltip = await SharedPref.getBoolValue(
      SharedPref.keyHasSeenCheckInTooltip,
    );
    
    if (!hasSeenTooltip && mounted) {
      // Wait a bit for the UI to render
      await Future.delayed(const Duration(milliseconds: 1500));
      if (mounted) {
        // Show tooltip overlay
        CheckInTooltipOverlay.show(
          context: context,
          targetKey: _checkInButtonKey,
        );
      }
    }
  }

  void _onTabChanged(String tab) {
    setState(() {
      selectedTab = tab;
    });
    Logger.d('🔄 Tab changed to: $tab');
  }

  @override
  Widget build(BuildContext context) {
    return Consumer<OfflineModeProvider>(
      builder: (context, offlineProvider, child) {
        if (offlineProvider.isOnline &&
            offlineProvider.lastSyncSuccessCount > 0 &&
            offlineProvider.syncToken != _lastHandledSyncToken) {
          _lastHandledSyncToken = offlineProvider.syncToken;
          WidgetsBinding.instance.addPostFrameCallback((_) {
            if (!mounted) return;
            context.read<HomeProvider>().fetchAllData();
          });
        }

        if (!offlineProvider.isOnline) {
          return const OfflineAttendanceScreen();
        }

        return _buildOnlineHome(context);
      },
    );
  }

  Widget _buildOnlineHome(BuildContext context) {
    return Stack(
      children: [
        BackgroundImage(),
        AdaptiveScaffold(
      contentWidth: ContentWidth.fill,
          backgroundColor: Colors.transparent,
          body: SafeArea(
            child: Consumer<HomeProvider>(
              builder: (context, homeProvider, child) {
                // Show loading state if BOTH are loading
                // Show shimmer on every load (first time or subsequent) when both APIs are loading
                final bool bothLoading =
                    homeProvider.isLoading && homeProvider.isConfigLoading;
                final bool hasAnyData =
                    homeProvider.homeResponse != null ||
                    homeProvider.systemConfigResponse != null;

                // Show shimmer when both are loading (regardless of existing data)
                if (bothLoading) {
                  return const HomeScreenShimmer();
                }

                // Show error state only if BOTH failed AND we have no data
                // If we have partial data, show it with a warning
                final bool bothFailed =
                    homeProvider.errorMessage != null &&
                    homeProvider.configErrorMessage != null;
                final bool shouldShowError = bothFailed && !hasAnyData;

                if (shouldShowError) {
                  return ErrorScreen(
                    title: 'unable_to_load_data'.tr(),
                    message:
                        homeProvider.errorMessage ??
                        homeProvider.configErrorMessage!,
                    buttonText: 'tryAgain'.tr(),
                    onRetry: () => homeProvider.fetchAllData(),
                    icon: Icons.wifi_off_outlined,
                    iconColor: Colors.orange,
                  );
                }

                // Data is ready - check if we should animate
                // Consider data ready if we have at least one successful response
                // and neither API is currently loading
                final bool dataReady =
                    !homeProvider.isLoading &&
                    !homeProvider.isConfigLoading &&
                    hasAnyData;

                // Mark that we've animated after all animations have had time to start
                // Last animation: 450ms delay + 650ms duration = 1100ms, add buffer
                if (dataReady && !_hasAnimated) {
                  Logger.d('🎬 Starting animations - data is ready');
                  Future.delayed(const Duration(milliseconds: 1500), () {
                    if (mounted) {
                      setState(() {
                        _hasAnimated = true;
                        Logger.d('✅ Animations completed, marking as animated');
                      });
                    }
                  });
                }

                // Only animate on first successful data load (before _hasAnimated is set)
                final bool shouldAnimate = dataReady && !_hasAnimated;

                Logger.d(
                  '📊 Animation state - shouldAnimate: $shouldAnimate, hasAnimated: $_hasAnimated, dataReady: $dataReady',
                );

                final todayLog = homeProvider.todayTimeLog;
                final lateInParsed = TimeLogWidget.parseTimeString(
                  todayLog?.lateInTime,
                );
                final earlyOutParsed = TimeLogWidget.parseTimeString(
                  todayLog?.earlyInTime,
                );
                final breakTimeParsed = TimeLogWidget.parseTimeString(
                  todayLog?.breakTime,
                );
                final workedTimeParsed = TimeLogWidget.parseTimeString(
                  todayLog?.totalWorkingTime,
                );

                final todayTimeInfoLog = [
                  TimeInfo(
                    minute: lateInParsed['minute']!,
                    hour: lateInParsed['hour']!,
                    timeSubTitle: "lateInTime".tr(),
                  ),
                  TimeInfo(
                    minute: earlyOutParsed['minute']!,
                    hour: earlyOutParsed['hour']!,
                    timeSubTitle: "early_in_time".tr(),
                  ),
                  TimeInfo(
                    minute: breakTimeParsed['minute']!,
                    hour: breakTimeParsed['hour']!,
                    timeSubTitle: "breakTime".tr(),
                  ),
                  TimeInfo(
                    minute: workedTimeParsed['minute']!,
                    hour: workedTimeParsed['hour']!,
                    timeSubTitle: "workedTime".tr(),
                  ),
                  TimeInfo(minute: 0, hour: 0, timeSubTitle: "overTime".tr()),
                ];

                final monthReport = homeProvider.currentMonthReport;
                final workedMonthParsed = TimeLogWidget.parseTimeString(
                  monthReport?.totalWorkedTime,
                );
                final overtimeParsed = TimeLogWidget.parseTimeString(
                  monthReport?.totalOvertime,
                );
                final breakMonthParsed = TimeLogWidget.parseTimeString(
                  monthReport?.totalBreakTime,
                );
                final lateTimeParsed = TimeLogWidget.parseTimeString(
                  monthReport?.totalLateTime,
                );
                final earlyExitTimeParsed = TimeLogWidget.parseTimeString(
                  monthReport?.totalEarlyExitTime,
                );

                final monthTimeInfoLog = [
                  TimeInfo(
                    minute: 0,
                    hour: monthReport?.totalPresent ?? 0,
                    timeSubTitle: "workingDays".tr(),
                    isDays: true,
                  ),
                  TimeInfo(
                    minute: workedMonthParsed['minute']!,
                    hour: workedMonthParsed['hour']!,
                    timeSubTitle: "workedTime".tr(),
                  ),
                  TimeInfo(
                    minute: overtimeParsed['minute']!,
                    hour: overtimeParsed['hour']!,
                    timeSubTitle: "overTime".tr(),
                  ),
                  TimeInfo(
                    minute: breakMonthParsed['minute']!,
                    hour: breakMonthParsed['hour']!,
                    timeSubTitle: "breakTime".tr(),
                  ),
                  TimeInfo(
                    minute: lateTimeParsed['minute']!,
                    hour: lateTimeParsed['hour']!,
                    timeSubTitle: "lateTime".tr(),
                  ),
                  TimeInfo(
                    minute: earlyExitTimeParsed['minute']!,
                    hour: earlyExitTimeParsed['hour']!,
                    timeSubTitle: "earlyExit".tr(),
                  ),
                  TimeInfo(
                    minute: 0,
                    hour: monthReport?.totalLeaves ?? 0,
                    timeSubTitle: "totalLeaves".tr(),
                    isDays: true,
                  ),
                ];

                return RefreshIndicator(
                  onRefresh: () async {
                    await homeProvider.refreshData();
                  },
                  color: AppColors.containerColor,
                  backgroundColor: Theme.of(context).cardColor,
                  child: SingleChildScrollView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    // No Center/maxWidth here any more: the dashboard fills
                    // the viewport and spends the extra width on more content
                    // per row (see AdaptiveColumns below), not on wider rows.
                    child: Padding(
                        padding: context.contentPadding,
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            SizedBox(
                              height: ResponsiveUtils.spacing(
                                context,
                                SpacingSize.lg,
                              ),
                            ),
                            // Show warning banner if one API failed but we have partial data
                            if (hasAnyData &&
                                (homeProvider.errorMessage != null ||
                                    homeProvider.configErrorMessage != null))
                              Container(
                                margin: EdgeInsets.only(
                                  bottom: ResponsiveUtils.spacing(
                                    context,
                                    SpacingSize.md,
                                  ),
                                ),
                                padding: EdgeInsets.symmetric(
                                  horizontal: ResponsiveUtils.spacing(
                                    context,
                                    SpacingSize.md,
                                  ),
                                  vertical: ResponsiveUtils.spacing(
                                    context,
                                    SpacingSize.sm,
                                  ),
                                ),
                                decoration: BoxDecoration(
                                  color: Colors.orange.withValues(alpha: 0.1),
                                  borderRadius: BorderRadius.circular(
                                    ResponsiveUtils.borderRadius(context, 8),
                                  ),
                                border: Border.all(
                                  color: Colors.orange.withValues(alpha: 0.3),
                                  width: 1,
                                ),
                                ),
                                child: Row(
                                  children: [
                                    Icon(
                                      Icons.warning_amber_rounded,
                                      color: Colors.orange.shade700,
                                      size: ResponsiveUtils.iconSize(
                                        context,
                                        IconSizeType.small,
                                      ),
                                    ),
                                    SizedBox(
                                      width: ResponsiveUtils.spacing(
                                        context,
                                        SpacingSize.sm,
                                      ),
                                    ),
                                  Expanded(
                                    child: Text(
                                      homeProvider.errorMessage != null
                                          ? 'Some data may be outdated. Pull to refresh.'
                                          : 'Some features may not work correctly. Pull to refresh.',
                                      style: TextStyle(
                                        fontSize: 12,
                                        color: Colors.orange.shade700,
                                        fontWeight: FontWeight.w500,
                                      ),
                                    ),
                                  ),
                                  ],
                                ),
                              ),
                            // Animated Top Bar with special animation
                            AnimatedHomeTopBar(
                            key: ValueKey('top_bar_$shouldAnimate'),
                            delay: shouldAnimate ? 0 : 0,
                            skipAnimation: !shouldAnimate,
                            child: HomeTopBar(
                              title: homeProvider.currentDate ?? 'loading'.tr(),
                              subtitle:
                                  homeProvider.greetingMessage ??
                                  'good_morning'.tr(),
                              greetingIcon: homeProvider.greetingIcon,
                              notificationCount:
                                  homeProvider.unreadNotificationCount,
                              avatarUrl: homeProvider.userAvatarUrl,
                              onNotificationTap: () {
                                Logger.d(
                                  'Notification tapped - Count: ${homeProvider.unreadNotificationCount}',
                                );
                                context.push(AppRoute.notifications);
                              },
                              onAvatarTap: () {
                                Logger.d('Avatar tapped - Navigating to profile tab');
                                // Navigate to profile tab (index 3) using TabNavigationController
                                final tabNavController = TabNavigationController.of(context);
                                if (tabNavController != null) {
                                  tabNavController.navigateToTab(3);
                                } else {
                                  Logger.d('⚠️ TabNavigationController not found');
                                }
                                },
                              ),
                            ),
                            SizedBox(
                              height: ResponsiveUtils.spacing(
                                context,
                                SpacingSize.xl,
                              ),
                            ),
                            // Animated Attendance Action Bar
                            AnimatedSection(
                            key: ValueKey('action_bar_$shouldAnimate'),
                            delay: shouldAnimate ? 150 : 0,
                            duration: const Duration(milliseconds: 700),
                            curve: Curves.easeOutCubic,
                            slideOffset: 40.0,
                            skipAnimation: !shouldAnimate,
                            child: AttendanceActionBar(
                              key: const ValueKey('attendance_action_bar'),
                              checkInTime:
                                  homeProvider.checkInInfo?.checkInTime,
                              workingTime:
                                  homeProvider.checkInInfo?.workingTime,
                              // Only show loading if dashboard is loading AND we don't have check-in data yet
                              // This allows data to display immediately when available
                              isLoading:
                                  homeProvider.isLoading &&
                                  homeProvider.checkInInfo == null,
                              liveWorkingTime:
                                  homeProvider.isCurrentlyWorking
                                      ? homeProvider.currentWorkingTimeFormatted
                                      : null,
                              breakStartTime: homeProvider.breakInfo?.startTime,
                              totalBreakTime:
                                  homeProvider.breakInfo?.totalBreak,
                              totalLeaves: homeProvider.leaveInfo?.totalLeave,
                              leavesUsed:
                                  homeProvider.leaveInfo?.totalLeaveTaken,
                              onTabChanged: _onTabChanged,
                              initialTab: selectedTab,
                                buttonKey: _checkInButtonKey,
                              ),
                            ),
                            SizedBox(
                              height: ResponsiveUtils.spacing(
                                context,
                                SpacingSize.xl,
                              ),
                            ),
                            /*
                             * Today and This Month sit side by side once there
                             * is room, and stack on a phone. Two summary cards
                             * are exactly the content that made a full-width
                             * single column look empty.
                             */
                            AdaptiveColumns(
                              spacing: ResponsiveUtils.spacing(
                                context,
                                SpacingSize.xl,
                              ),
                              minColumnWidth: 420,
                              maxColumns: 2,
                              children: [
                                AnimatedSection(
                                  key: ValueKey('today_log_$shouldAnimate'),
                                  delay: shouldAnimate ? 300 : 0,
                                  duration: const Duration(milliseconds: 650),
                                  curve: Curves.easeOutCubic,
                                  slideOffset: 35.0,
                                  skipAnimation: !shouldAnimate,
                                  child: TimeLogWidget(
                                    title: "todayTimeLog".tr(),
                                    subTitle: "overviewOfYourProgress".tr(),
                                    timeInfoLog: todayTimeInfoLog,
                                  ),
                                ),
                                AnimatedSection(
                                  key: ValueKey('month_log_$shouldAnimate'),
                                  delay: shouldAnimate ? 450 : 0,
                                  duration: const Duration(milliseconds: 650),
                                  curve: Curves.easeOutCubic,
                                  slideOffset: 35.0,
                                  skipAnimation: !shouldAnimate,
                                  child: TimeLogWidget(
                                    title: "thisMonth".tr(),
                                    subTitle:
                                        "${"workingDays".tr()} : ${monthReport?.totalPresent ?? 0} ${((monthReport?.totalPresent ?? 0) == 1) ? 'Day' : 'Days'}",
                                    timeInfoLog: monthTimeInfoLog,
                                  ),
                                ),
                              ],
                            ),
                            SizedBox(
                              height: ResponsiveUtils.spacing(
                                context,
                                SpacingSize.xxxl,
                              ) * 2.5, // Extra spacing for bottom nav bar
                            ),
                          ],
                        ),
                    ),
                  ),
                );
              },
            ),
          ),
        ),
      ],
    );
  }
}
