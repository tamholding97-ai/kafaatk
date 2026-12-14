import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/common_widgets/background_image.dart';
import 'package:on_hrm/core/common_widgets/professional_header.dart';
import 'package:on_hrm/core/constants/app_images.dart';
import 'package:on_hrm/core/providers/attendance_report/attendance_report_provider.dart';
import 'package:on_hrm/page/attendance_report/widget/attendance_report_daily_card_widget.dart';
import 'package:on_hrm/page/attendance_report/widget/monthly_report_log_widget.dart';
import 'package:on_hrm/page/attendance_report/widget/daily_date_picker_dialog.dart';
import 'package:on_hrm/page/attendance_report/widget/monthly_date_picker_dialog.dart';
import 'package:shimmer/shimmer.dart';
import 'package:on_hrm/core/responsive/adaptive_scaffold.dart';
import 'package:on_hrm/core/responsive/breakpoints.dart';

class AttendanceReport extends StatefulWidget {
  const AttendanceReport({super.key});

  @override
  State<AttendanceReport> createState() => _AttendanceReportState();
}

class _AttendanceReportState extends State<AttendanceReport>
    with TickerProviderStateMixin {
  late TabController _tabController;
  late AnimationController _headerAnimationController;
  late Animation<double> _headerFadeAnimation;
  late Animation<Offset> _headerSlideAnimation;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 2, vsync: this);
    _tabController.addListener(_onTabChanged);

    // Initialize header animations
    _headerAnimationController = AnimationController(
      duration: const Duration(milliseconds: 800),
      vsync: this,
    );

    _headerFadeAnimation = Tween<double>(begin: 0.0, end: 1.0).animate(
      CurvedAnimation(
        parent: _headerAnimationController,
        curve: Curves.easeOut,
      ),
    );

    _headerSlideAnimation = Tween<Offset>(
      begin: const Offset(0, -0.5),
      end: Offset.zero,
    ).animate(
      CurvedAnimation(
        parent: _headerAnimationController,
        curve: Curves.easeOutCubic,
      ),
    );

    // Fetch initial data when the page loads
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _headerAnimationController.forward();
      _fetchData();
    });
  }

  @override
  void dispose() {
    _tabController.removeListener(_onTabChanged);
    _tabController.dispose();
    _headerAnimationController.dispose();
    super.dispose();
  }

  /// Handle tab changes and fetch appropriate data
  void _onTabChanged() {
    if (_tabController.indexIsChanging) {
      _fetchData();
    }
  }

  /// Fetch data based on current tab
  void _fetchData() {
    final provider = context.read<AttendanceReportProvider>();
    final isMonthly = _tabController.index == 1;
    provider.fetchReportData(isMonthly: isMonthly);
  }

  @override
  Widget build(BuildContext context) {
    return Stack(
      children: [
        BackgroundImage(),
        AdaptiveScaffold(
      contentWidth: ContentWidth.fill,
          backgroundColor: Colors.transparent,
          body: SafeArea(
            child: Column(
              children: [
                // Animated Header Section
                SlideTransition(
                  position: _headerSlideAnimation,
                  child: FadeTransition(
                    opacity: _headerFadeAnimation,
                    child: LayoutBuilder(
                      builder: (context, constraints) {
                        final screenWidth = MediaQuery.of(context).size.width;
                        final horizontalPadding =
                            screenWidth < 360 ? 12.0 : 20.0;
                        return Padding(
                          padding: EdgeInsets.fromLTRB(
                            horizontalPadding,
                            20,
                            horizontalPadding,
                            0,
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              // Professional Header with back button
                              ProfessionalHeader(
                                title: 'attendance_report'.tr(),
                                trailing: _buildCalendarButton(),
                              ),
                              const SizedBox(height: 16),

                              // Date Range Display
                              _buildDateRangeDisplay(),
                              const SizedBox(height: 16),

                              // Statistics Cards
                              _buildStatisticsCards(),
                              const SizedBox(height: 16),

                              // Enhanced Tab Bar
                              _buildEnhancedTabBar(),
                            ],
                          ),
                        );
                      },
                    ),
                  ),
                ),

                // Tab Content
                Expanded(
                  child: LayoutBuilder(
                    builder: (context, constraints) {
                      // Calculate responsive padding based on screen width
                      final screenWidth = MediaQuery.of(context).size.width;
                      final padding = screenWidth < 360 ? 12.0 : 20.0;

                      return Padding(
                        padding: EdgeInsets.symmetric(horizontal: padding),
                        child: TabBarView(
                          controller: _tabController,
                          children: [
                            _buildDailyReportTab(),
                            _buildMonthlyReportTab(),
                          ],
                        ),
                      );
                    },
                  ),
                ),
              ],
            ),
          ),

          // Floating Action Button for quick date selection
          floatingActionButton: _buildFloatingDateButton(),
        ),
      ],
    );
  }

  /// Builds calendar button for date picker
  Widget _buildCalendarButton() {
    return InkWell(
      onTap: _showDatePicker,
      borderRadius: BorderRadius.circular(8),
      child: Container(
        padding: const EdgeInsets.all(8),
        decoration: BoxDecoration(
          color: AppColors.containerColor,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(
            color:
                Theme.of(context).brightness == Brightness.dark
                    ? Colors.grey.shade700.withValues(alpha: 0.3)
                    : AppColors.lightGrey.withValues(alpha: 0.3),
            width: 1,
          ),
        ),
        child: Image.asset(
          AppImages.calender,
          height: 20,
          width: 20,
          color: Colors.white,
        ),
      ),
    );
  }

  /// Builds date range display
  Widget _buildDateRangeDisplay() {
    return Consumer<AttendanceReportProvider>(
      builder: (context, provider, child) {
        return AppCard(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 12),
            child: Row(
              children: [
                Icon(
                  _tabController.index == 0
                      ? Icons.date_range
                      : Icons.calendar_month,
                  size: 18,
                  color: AppColors.containerColor,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Text(
                    _tabController.index == 0
                        ? '${provider.formatDisplayDate(provider.startDate)} - ${provider.formatDisplayDate(provider.endDate)}'
                        : provider.formatMonthYear(provider.selectedMonth),
                    style: TextStyle(
                      fontSize: 14,
                      color: Theme.of(context).textTheme.bodyLarge?.color,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  /// Builds statistics cards
  Widget _buildStatisticsCards() {
    return Consumer<AttendanceReportProvider>(
      builder: (context, provider, child) {
        final isMonthly = _tabController.index == 1;
        final stats = provider.getAttendanceStatistics(isMonthly: isMonthly);

        if (stats.isEmpty) return const SizedBox.shrink();

        return SizedBox(
          height: 100,
          child: ListView(
            scrollDirection: Axis.horizontal,
            children: [
              if (isMonthly) ...[
                _buildStatCard(
                  'workingDays'.tr(),
                  '${stats['workingDays'] ?? 0}',
                  Icons.work_outline,
                  AppColors.containerColor,
                ),
                _buildStatCard(
                  'onTime'.tr(),
                  '${stats['onTime'] ?? 0}',
                  Icons.check_circle_outline,
                  const Color(0xFF4CAF50),
                ),
                _buildStatCard(
                  'late'.tr(),
                  '${stats['late'] ?? 0}',
                  Icons.schedule,
                  const Color(0xFFFF9800),
                ),
                _buildStatCard(
                  'absent'.tr(),
                  '${stats['absent'] ?? 0}',
                  Icons.cancel_outlined,
                  const Color(0xFFF44336),
                ),
              ] else ...[
                _buildStatCard(
                  'totalDays'.tr(),
                  '${stats['totalDays'] ?? 0}',
                  Icons.calendar_today,
                  AppColors.containerColor,
                ),
                _buildStatCard(
                  'fullDays'.tr(),
                  '${stats['fullDays'] ?? 0}',
                  Icons.check_circle,
                  const Color(0xFF4CAF50),
                ),
                _buildStatCard(
                  'partial'.tr(),
                  '${stats['partialDays'] ?? 0}',
                  Icons.access_time,
                  const Color(0xFFFF9800),
                ),
                _buildStatCard(
                  'absent'.tr(),
                  '${stats['absentDays'] ?? 0}',
                  Icons.cancel,
                  const Color(0xFFF44336),
                ),
              ],
            ],
          ),
        );
      },
    );
  }

  /// Builds individual statistics card
  Widget _buildStatCard(
    String title,
    String value,
    IconData icon,
    Color color,
  ) {
    return Builder(
      builder: (context) {
        final screenWidth = MediaQuery.of(context).size.width;
        final cardWidth = screenWidth < 360 ? 110.0 : 140.0;
        final padding = screenWidth < 360 ? 12.0 : 16.0;

        return Padding(
          padding: const EdgeInsets.only(right: 8.0),
          child: AppCard(
            child: Container(
              width: cardWidth,
              margin: const EdgeInsets.only(right: 12),
              padding: EdgeInsets.all(padding),
              decoration: BoxDecoration(
                color: Colors.transparent,
                borderRadius: BorderRadius.circular(16),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Container(
                        padding: const EdgeInsets.all(8),
                        decoration: BoxDecoration(
                          color: color.withValues(alpha: 0.1),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Icon(icon, color: color, size: 20),
                      ),
                      Text(
                        value,
                        style: TextStyle(
                          fontSize: 24,
                          fontWeight: FontWeight.bold,
                          color: color,
                        ),
                      ),
                    ],
                  ),
                  Text(
                    title,
                    style: TextStyle(
                      fontSize: 12,
                      color: Theme.of(context).textTheme.bodySmall?.color,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ],
              ),
            ),
          ),
        );
      },
    );
  }

  /// Builds enhanced tab bar with smooth animations
  Widget _buildEnhancedTabBar() {
    return AppCard(
      radiuss: BorderRadius.circular(30),
      child: TabBar(
        controller: _tabController,
        padding: EdgeInsets.zero,
        indicatorSize: TabBarIndicatorSize.tab,
        labelColor: Colors.white,
        unselectedLabelColor:
            Theme.of(context).brightness == Brightness.dark
                ? Colors.grey[400]
                : Colors.grey[700],
        labelStyle: const TextStyle(fontWeight: FontWeight.w600, fontSize: 14),
        unselectedLabelStyle: const TextStyle(
          fontWeight: FontWeight.w500,
          fontSize: 14,
        ),
        dividerColor: Colors.transparent,
        indicator: BoxDecoration(
          borderRadius: BorderRadius.circular(30),
          gradient: const LinearGradient(
            colors: [AppColors.containerColor, Color(0xFF7B68EE)],
          ),
          boxShadow: [
            BoxShadow(
              color: AppColors.containerColor.withValues(alpha: 0.3),
              blurRadius: 8,
              offset: const Offset(0, 4),
            ),
          ],
        ),
        tabs: [
          Tab(
            child: FittedBox(
              fit: BoxFit.scaleDown,
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.calendar_view_day, size: 16),
                  SizedBox(width: 6),
                  Text(
                    "daily_report".tr(),
                    overflow: TextOverflow.ellipsis,
                    softWrap: false,
                  ),
                ],
              ),
            ),
          ),
          Tab(
            child: FittedBox(
              fit: BoxFit.scaleDown,
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.calendar_month, size: 16),
                  SizedBox(width: 6),
                  Text(
                    "monthly_report".tr(),
                    overflow: TextOverflow.ellipsis,
                    softWrap: false,
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  /// Builds floating action button for quick date access
  Widget _buildFloatingDateButton() {
    return Consumer<AttendanceReportProvider>(
      builder: (context, provider, child) {
        if (provider.isLoading) return const SizedBox.shrink();

        return FloatingActionButton.extended(
          onPressed: _showDatePicker,
          backgroundColor: AppColors.containerColor,
          elevation: 4,
          icon: const Icon(Icons.filter_alt, color: Colors.white),
          label: Text(
            'filter'.tr(),
            style: TextStyle(color: Colors.white, fontWeight: FontWeight.w600),
          ),
        );
      },
    );
  }

  /// Shows appropriate date picker based on current tab
  void _showDatePicker() {
    final provider = context.read<AttendanceReportProvider>();

    if (_tabController.index == 0) {
      _showDailyDateRangePicker(provider);
    } else {
      _showMonthlyDatePicker(provider);
    }
  }

  /// Shows date range picker for daily report
  void _showDailyDateRangePicker(AttendanceReportProvider provider) {
    showDialog(
      context: context,
      barrierDismissible: false,
      builder:
          (BuildContext dialogContext) => DailyDatePickerDialog(
            initialStartDate: provider.startDate,
            initialEndDate: provider.endDate,
            onApply: (startDate, endDate) {
              provider.applyDailyDateFilter(
                startDate: startDate,
                endDate: endDate,
              );
            },
          ),
    );
  }

  /// Shows month/year picker for monthly report
  void _showMonthlyDatePicker(AttendanceReportProvider provider) {
    showDialog(
      context: context,
      barrierDismissible: false,
      builder:
          (BuildContext dialogContext) => MonthlyDatePickerDialog(
            initialSelectedMonth: provider.selectedMonth,
            formatMonthYear: provider.formatMonthYear,
            onApply: (selectedMonth) {
              provider.applyMonthlyDateFilter(month: selectedMonth);
            },
          ),
    );
  }

  /// Builds daily report tab with dynamic data
  Widget _buildDailyReportTab() {
    return Consumer<AttendanceReportProvider>(
      builder: (context, provider, child) {
        // Show shimmer loading
        if (provider.isLoading && provider.dailyAttendanceItems.isEmpty) {
          return _buildEnhancedShimmerLoading();
        }

        // Show error state
        if (provider.errorMessage != null &&
            provider.dailyAttendanceItems.isEmpty) {
          return _buildEnhancedErrorState(provider);
        }

        // Show empty state
        if (provider.dailyAttendanceItems.isEmpty) {
          return _buildEnhancedEmptyState();
        }

        // Show data with refresh indicator
        return RefreshIndicator(
          onRefresh: () => provider.refreshData(isMonthly: false),
          color: AppColors.containerColor,
          backgroundColor: Theme.of(context).cardColor,
          child: NotificationListener<ScrollNotification>(
            onNotification: (ScrollNotification scrollInfo) {
              if (!provider.isLoading &&
                  provider.hasMoreData &&
                  scrollInfo.metrics.pixels ==
                      scrollInfo.metrics.maxScrollExtent) {
                provider.loadMoreData(isMonthly: false);
              }
              return false;
            },
            child: ListView.builder(
              padding: const EdgeInsets.only(top: 16, bottom: 100),
              physics: const BouncingScrollPhysics(),
              itemCount:
                  provider.dailyAttendanceItems.length +
                  (provider.hasMoreData ? 1 : 0),
              itemBuilder: (context, index) {
                if (index >= provider.dailyAttendanceItems.length) {
                  return _buildLoadingIndicator();
                }

                // Reverse order: show latest items first
                final reversedIndex =
                    provider.dailyAttendanceItems.length - 1 - index;
                final item = provider.dailyAttendanceItems[reversedIndex];

                // Add animation for each item
                return TweenAnimationBuilder<double>(
                  duration: Duration(milliseconds: 300 + (index * 50)),
                  tween: Tween(begin: 0.0, end: 1.0),
                  curve: Curves.easeOutCubic,
                  builder: (context, value, child) {
                    return Opacity(
                      opacity: value,
                      child: Transform.translate(
                        offset: Offset(0, 20 * (1 - value)),
                        child: child,
                      ),
                    );
                  },
                  child: Padding(
                    padding: const EdgeInsets.only(bottom: 16),
                    child: AttendanceReportDailyCardWidget(
                      workingTimeFontColor: provider.getStatusColor(
                        item.status,
                      ),
                      monthDate: item.date,
                      startDateTimes: item.startTime,
                      endDateTimes: item.endTime,
                      workingTime: item.workedTime,
                    ),
                  ),
                );
              },
            ),
          ),
        );
      },
    );
  }

  /// Builds monthly report tab with dynamic data
  Widget _buildMonthlyReportTab() {
    return Consumer<AttendanceReportProvider>(
      builder: (context, provider, child) {
        // Show shimmer loading
        if (provider.isLoading && provider.monthlyAttendanceData == null) {
          return _buildEnhancedShimmerLoading();
        }

        // Show error state
        if (provider.errorMessage != null &&
            provider.monthlyAttendanceData == null) {
          return _buildEnhancedErrorState(provider);
        }

        // Show empty state
        if (provider.monthlyAttendanceData == null) {
          return _buildEnhancedEmptyState();
        }

        // Show monthly report widget
        return RefreshIndicator(
          onRefresh: () => provider.refreshData(isMonthly: true),
          color: AppColors.containerColor,
          backgroundColor: Theme.of(context).cardColor,
          child: SingleChildScrollView(
            physics: const BouncingScrollPhysics(),
            padding: const EdgeInsets.only(top: 16, bottom: 100),
            child: TweenAnimationBuilder<double>(
              duration: const Duration(milliseconds: 600),
              tween: Tween(begin: 0.0, end: 1.0),
              curve: Curves.easeOutCubic,
              builder: (context, value, child) {
                return Opacity(
                  opacity: value,
                  child: Transform.translate(
                    offset: Offset(0, 30 * (1 - value)),
                    child: child,
                  ),
                );
              },
              child: Column(
                children: [
                  MonthlyReportLogWidget(
                    title: "monthly_report".tr(),
                    monthlyData: provider.monthlyAttendanceData,
                  ),
                ],
              ),
            ),
          ),
        );
      },
    );
  }

  /// Builds enhanced shimmer loading effect
  Widget _buildEnhancedShimmerLoading() {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Shimmer.fromColors(
      baseColor: isDarkMode ? Colors.grey[800]! : Colors.grey[300]!,
      highlightColor: isDarkMode ? Colors.grey[600]! : Colors.grey[100]!,
      child: ListView.builder(
        padding: const EdgeInsets.only(top: 16, bottom: 20),
        physics: const NeverScrollableScrollPhysics(),
        itemCount: 6,
        itemBuilder:
            (context, index) => Padding(
              padding: const EdgeInsets.only(bottom: 16),
              child: Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: isDarkMode ? theme.cardColor : Colors.white,
                  borderRadius: BorderRadius.circular(16),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(
                        alpha: isDarkMode ? 0.3 : 0.05,
                      ),
                      blurRadius: 10,
                      offset: const Offset(0, 4),
                    ),
                  ],
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Container(
                          width: 120,
                          height: 20,
                          decoration: BoxDecoration(
                            color:
                                isDarkMode
                                    ? Colors.grey[700]!
                                    : Colors.grey[200]!,
                            borderRadius: BorderRadius.circular(4),
                          ),
                        ),
                        Container(
                          width: 80,
                          height: 28,
                          decoration: BoxDecoration(
                            color:
                                isDarkMode
                                    ? Colors.grey[700]!
                                    : Colors.grey[200]!,
                            borderRadius: BorderRadius.circular(14),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Container(
                                width: 60,
                                height: 12,
                                decoration: BoxDecoration(
                                  color:
                                      isDarkMode
                                          ? Colors.grey[700]!
                                          : Colors.grey[200]!,
                                  borderRadius: BorderRadius.circular(4),
                                ),
                              ),
                              const SizedBox(height: 6),
                              Container(
                                width: 80,
                                height: 16,
                                decoration: BoxDecoration(
                                  color:
                                      isDarkMode
                                          ? Colors.grey[700]!
                                          : Colors.grey[200]!,
                                  borderRadius: BorderRadius.circular(4),
                                ),
                              ),
                            ],
                          ),
                        ),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Container(
                                width: 60,
                                height: 12,
                                decoration: BoxDecoration(
                                  color:
                                      isDarkMode
                                          ? Colors.grey[700]!
                                          : Colors.grey[200]!,
                                  borderRadius: BorderRadius.circular(4),
                                ),
                              ),
                              const SizedBox(height: 6),
                              Container(
                                width: 80,
                                height: 16,
                                decoration: BoxDecoration(
                                  color:
                                      isDarkMode
                                          ? Colors.grey[700]!
                                          : Colors.grey[200]!,
                                  borderRadius: BorderRadius.circular(4),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
      ),
    );
  }

  /// Builds enhanced error state
  Widget _buildEnhancedErrorState(AttendanceReportProvider provider) {
    return Center(
      child: TweenAnimationBuilder<double>(
        duration: const Duration(milliseconds: 600),
        tween: Tween(begin: 0.0, end: 1.0),
        curve: Curves.elasticOut,
        builder: (context, value, child) {
          return Transform.scale(scale: value, child: child);
        },
        child: Builder(
          builder: (context) {
            final theme = Theme.of(context);
            final isDarkMode = theme.brightness == Brightness.dark;
            final errorColor = isDarkMode ? Colors.red[300]! : Colors.red[400]!;
            return Padding(
              padding: const EdgeInsets.all(40),
              child: SingleChildScrollView(
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Container(
                      padding: const EdgeInsets.all(24),
                      decoration: BoxDecoration(
                        color:
                            isDarkMode
                                ? Colors.red[900]!.withValues(alpha: 0.2)
                                : Colors.red[50],
                        shape: BoxShape.circle,
                      ),
                      child: Icon(
                        Icons.error_outline_rounded,
                        size: 64,
                        color: errorColor,
                      ),
                    ),
                    const SizedBox(height: 24),
                    Text(
                      'something_went_wrong'.tr(),
                      style: TextStyle(
                        fontSize: 20,
                        fontWeight: FontWeight.bold,
                        color: theme.textTheme.titleLarge?.color,
                      ),
                      textAlign: TextAlign.center,
                    ),
                    const SizedBox(height: 12),
                    Text(
                      provider.errorMessage ??
                          'unable_to_load_attendance_data'.tr(),
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        fontSize: 14,
                        color: theme.textTheme.bodyMedium?.color,
                        height: 1.5,
                      ),
                    ),
                    const SizedBox(height: 32),
                    ElevatedButton.icon(
                      onPressed: () {
                        provider.clearError();
                        provider.refreshData();
                      },
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppColors.containerColor,
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(
                          horizontal: 32,
                          vertical: 16,
                        ),
                        elevation: 2,
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                      ),
                      icon: const Icon(Icons.refresh_rounded),
                      label: Text(
                        'try_again'.tr(),
                        style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            );
          },
        ),
      ),
    );
  }

  /// Builds enhanced empty state
  Widget _buildEnhancedEmptyState() {
    return Center(
      child: TweenAnimationBuilder<double>(
        duration: const Duration(milliseconds: 800),
        tween: Tween(begin: 0.0, end: 1.0),
        curve: Curves.easeOut,
        builder: (context, value, child) {
          return Opacity(
            opacity: value,
            child: Transform.translate(
              offset: Offset(0, 50 * (1 - value)),
              child: child,
            ),
          );
        },
        child: Padding(
          padding: const EdgeInsets.all(40),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Container(
                padding: const EdgeInsets.all(32),
                decoration: BoxDecoration(
                  color: AppColors.containerColor.withValues(alpha: 0.1),
                  shape: BoxShape.circle,
                ),
                child: Icon(
                  Icons.calendar_today_rounded,
                  size: 80,
                  color: AppColors.containerColor.withValues(alpha: 0.7),
                ),
              ),
              const SizedBox(height: 32),
              Builder(
                builder: (context) {
                  final theme = Theme.of(context);
                  return Column(
                    children: [
                      Text(
                        'no_records_found'.tr(),
                        style: TextStyle(
                          fontSize: 24,
                          fontWeight: FontWeight.bold,
                          color: theme.textTheme.titleLarge?.color,
                        ),
                      ),
                      const SizedBox(height: 12),
                      Text(
                        'no_attendance_data_available'.tr(),
                        textAlign: TextAlign.center,
                        style: TextStyle(
                          fontSize: 15,
                          color: theme.textTheme.bodyMedium?.color,
                          height: 1.6,
                        ),
                      ),
                    ],
                  );
                },
              ),
              const SizedBox(height: 32),
              OutlinedButton.icon(
                onPressed: () => _showDatePicker(),
                style: OutlinedButton.styleFrom(
                  foregroundColor: AppColors.containerColor,
                  side: const BorderSide(
                    color: AppColors.containerColor,
                    width: 2,
                  ),
                  padding: const EdgeInsets.symmetric(
                    horizontal: 32,
                    vertical: 16,
                  ),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
                icon: const Icon(Icons.date_range_rounded),
                label: Text(
                  'change_date_range'.tr(),
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.w600),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  /// Builds loading indicator for pagination
  Widget _buildLoadingIndicator() {
    return const Padding(
      padding: EdgeInsets.all(16),
      child: Center(
        child: CircularProgressIndicator(
          valueColor: AlwaysStoppedAnimation<Color>(AppColors.containerColor),
        ),
      ),
    );
  }
}
