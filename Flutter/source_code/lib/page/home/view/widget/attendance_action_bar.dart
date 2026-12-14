import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:on_hrm/core/constants/app_images.dart';
import 'package:on_hrm/core/utils/logger.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/page/home/view/widget/time_widget.dart';

import 'fingerprint_widget.dart';

class AttendanceActionBar extends StatefulWidget {
  final String? checkInTime;
  final String? workingTime;
  final bool isLoading;
  final String? liveWorkingTime;
  final String? breakStartTime;
  final String? totalBreakTime;
  final Function(String)? onTabChanged;
  final String? initialTab;
  final int? totalLeaves;
  final int? leavesUsed;
  final GlobalKey? buttonKey;

  const AttendanceActionBar({
    super.key,
    this.checkInTime,
    this.workingTime,
    this.isLoading = false,
    this.liveWorkingTime,
    this.breakStartTime,
    this.totalBreakTime,
    this.onTabChanged,
    this.initialTab,
    this.totalLeaves,
    this.leavesUsed,
    this.buttonKey,
  });

  @override
  State<AttendanceActionBar> createState() => _AttendanceActionBarState();
}

class _AttendanceActionBarState extends State<AttendanceActionBar>
    with TickerProviderStateMixin {
  late TabController _tabController;
  late AnimationController _scaleController;
  late AnimationController _fadeController;
  late Animation<double> _scaleAnimation;
  late Animation<double> _fadeAnimation;
  int _currentIndex = 0;

  @override
  void initState() {
    super.initState();

    // Set initial tab if provided
    if (widget.initialTab != null) {
      final tabNames = ["check", "break", "leave"];
      final initialIndex = tabNames.indexOf(widget.initialTab!);
      if (initialIndex != -1) {
        _currentIndex = initialIndex;
      }
    }

    _tabController = TabController(
      length: 3,
      vsync: this,
      initialIndex: _currentIndex,
    );
    _tabController.addListener(_onTabChanged);

    // Initialize animation controllers with spring physics for iOS effect
    _scaleController = AnimationController(
      duration: const Duration(milliseconds: 300),
      vsync: this,
    );

    _fadeController = AnimationController(
      duration: const Duration(milliseconds: 300),
      vsync: this,
    );

    // Spring animation for scale
    _scaleAnimation = CurvedAnimation(
      parent: _scaleController,
      curve: Curves.easeOutBack,
    );

    // Fade animation
    _fadeAnimation = CurvedAnimation(
      parent: _fadeController,
      curve: Curves.easeInOut,
    );

    // Start initial animation
    _scaleController.forward();
    _fadeController.forward();

    Logger.d(
      '🎯 AttendanceActionBar initialized with tab: ${widget.initialTab} (index: $_currentIndex)',
    );
  }

  @override
  void didUpdateWidget(AttendanceActionBar oldWidget) {
    super.didUpdateWidget(oldWidget);

    // Update tab if initialTab changed
    if (widget.initialTab != oldWidget.initialTab &&
        widget.initialTab != null) {
      final tabNames = ["check", "break", "leave"];
      final newIndex = tabNames.indexOf(widget.initialTab!);
      if (newIndex != -1 && newIndex != _currentIndex) {
        Logger.d(
          '🔄 Updating tab from ${oldWidget.initialTab} to ${widget.initialTab} (index: $newIndex)',
        );
        setTab(newIndex);
      }
    }
  }

  @override
  void dispose() {
    _tabController.removeListener(_onTabChanged);
    _tabController.dispose();
    _scaleController.dispose();
    _fadeController.dispose();
    super.dispose();
  }

  void _onTabChanged() {
    if (_tabController.indexIsChanging) return;

    final newIndex = _tabController.index;
    if (newIndex != _currentIndex) {
      // Trigger haptic feedback for iOS-like feel
      HapticFeedback.selectionClick();

      // Animate content transition
      _fadeController.reset();
      _scaleController.reset();
      _fadeController.forward();
      _scaleController.forward();

      setState(() {
        _currentIndex = newIndex;
      });

      // Notify parent about tab change
      final tabNames = ["check", "break", "leave"];
      final selectedTab = tabNames[_currentIndex];
      Logger.d(
        '📱 AttendanceActionBar tab changed to: $selectedTab (index: $_currentIndex)',
      );
      widget.onTabChanged?.call(selectedTab);
    }
  }

  // Method to programmatically set tab without triggering callback
  void setTab(int index) {
    if (index >= 0 && index < 3 && index != _currentIndex) {
      _tabController.removeListener(_onTabChanged);
      _tabController.animateTo(index);
      setState(() {
        _currentIndex = index;
      });
      _tabController.addListener(_onTabChanged);
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Column(
      children: [
        // iOS-style glassmorphism tab bar with shadow
        AppCard(
          radiuss: BorderRadius.circular(30),
          child: AnimatedContainer(
            duration: const Duration(milliseconds: 300),
            curve: Curves.easeOutCubic,
            child: ClipRRect(
              borderRadius: BorderRadius.circular(30),
              child: Container(
                padding: const EdgeInsets.all(5),
                child: TabBar(
                  controller: _tabController,
                  padding: EdgeInsets.zero,
                  indicatorSize: TabBarIndicatorSize.tab,
                  labelColor: Colors.white,
                  unselectedLabelColor: isDarkMode ? Colors.white70 : Colors.black87,
                  labelStyle: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    letterSpacing: 0.3,
                  ),
                  unselectedLabelStyle: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w500,
                  ),
                  dividerColor: Colors.transparent,
                  indicator: BoxDecoration(
                    borderRadius: BorderRadius.circular(25),
                    gradient: LinearGradient(
                      colors: [
                        AppColors.containerColor,
                        AppColors.containerColor.withValues(alpha: 0.9),
                      ],
                      begin: Alignment.topLeft,
                      end: Alignment.bottomRight,
                    ),
                    boxShadow: [
                      BoxShadow(
                        color: AppColors.containerColor.withValues(alpha: 0.4),
                        blurRadius: 12,
                        offset: const Offset(0, 0),
                      ),
                    ],
                  ),
                  tabs: [
                    _buildAnimatedTab(0, AppImages.checkBar, "check".tr()),
                    _buildAnimatedTab(1, AppImages.breakBar, "breakTime".tr()),
                    _buildAnimatedTab(2, AppImages.leaveBar, "leave".tr()),
                  ],
                ),
              ),
            ),
          ),
        ),
        const SizedBox(height: 16),
        // Animated content with fade and scale
        FadeTransition(
          opacity: _fadeAnimation,
          child: ScaleTransition(
            scale: Tween<double>(begin: 0.95, end: 1.0).animate(_scaleAnimation),
            child: IntrinsicHeight(
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Expanded(child: _buildTimeWidget()),
                  const SizedBox(width: 10),
                  Expanded(child: _buildFingerprintWidget()),
                ],
              ),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildAnimatedTab(int index, String iconPath, String label) {
    final isSelected = _currentIndex == index;
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return AnimatedContainer(
      duration: const Duration(milliseconds: 300),
      curve: Curves.easeOutCubic,
      child: Tab(
        height: 44,
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          mainAxisSize: MainAxisSize.min,
          children: [
            // Animated icon with scale effect
            AnimatedScale(
              scale: isSelected ? 1.1 : 1.0,
              duration: const Duration(milliseconds: 300),
              curve: Curves.easeOutBack,
              child: AnimatedContainer(
                duration: const Duration(milliseconds: 300),
                padding: EdgeInsets.all(isSelected ? 2 : 0),
                child: isSelected
                    ? ImageIcon(
                        AssetImage(iconPath),
                        size: 18,
                        color: Colors.white,
                      )
                    : isDarkMode
                        ? ColorFiltered(
                            colorFilter: const ColorFilter.mode(
                              Colors.white70,
                              BlendMode.srcIn,
                            ),
                            child: Image.asset(
                              iconPath,
                              width: 16,
                              height: 16,
                            ),
                          )
                        : ImageIcon(
                            AssetImage(iconPath),
                            size: 16,
                            color: Colors.black87,
                          ),
              ),
            ),
            const SizedBox(width: 6),
            // Animated text
            Flexible(
              child: AnimatedDefaultTextStyle(
                duration: const Duration(milliseconds: 300),
                style: TextStyle(
                  fontSize: isSelected ? 13 : 12,
                  fontWeight: isSelected ? FontWeight.w600 : FontWeight.w500,
                  color: isSelected
                      ? Colors.white
                      : isDarkMode
                          ? Colors.white70
                          : Colors.black87,
                  letterSpacing: 0.3,
                ),
                child: Text(
                  label,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildTimeWidget() {
    switch (_currentIndex) {
      case 0: // Check tab
        return TimeWidget(
          checkInTime: widget.checkInTime,
          workingTime: widget.workingTime,
          isLoading: widget.isLoading,
          liveWorkingTime: widget.liveWorkingTime,
          firstLabel: "checkInTime".tr(),
          secondLabel: "workingTime".tr(),
          firstIcon: AppImages.checkInTime,
          secondIcon: AppImages.workingTime,
        );
      case 1: // Break tab
        return TimeWidget(
          checkInTime: widget.breakStartTime,
          workingTime: widget.totalBreakTime,
          isLoading: widget.isLoading,
          liveWorkingTime: null,
          firstLabel: "startTime".tr(),
          secondLabel: "totalTime".tr(),
          firstIcon: AppImages.startingTime,
          secondIcon: AppImages.totalTIme,
        );
      case 2: // Leave tab
        return TimeWidget(
          checkInTime: widget.totalLeaves?.toString(),
          workingTime: widget.leavesUsed?.toString(),
          isLoading: widget.isLoading,
          liveWorkingTime: null,
          firstLabel: "totalLeaves".tr(),
          secondLabel: "leavesUsed".tr(),
          firstIcon: AppImages.totalLeave,
          secondIcon: AppImages.leaveUsed,
          isTimeFormat: false,
        );
      default:
        return TimeWidget(
          checkInTime: widget.checkInTime,
          workingTime: widget.workingTime,
          isLoading: widget.isLoading,
          liveWorkingTime: widget.liveWorkingTime,
          firstLabel: "checkInTime".tr(),
          secondLabel: "workingTime".tr(),
          firstIcon: AppImages.checkInTime,
          secondIcon: AppImages.leaveUsed,
        );
    }
  }

  Widget _buildFingerprintWidget() {
    final tabNames = ["check", "break", "leave"];
    return FingerprintWidget(
      selectedTab: tabNames[_currentIndex],
      buttonKey: widget.buttonKey,
    );
  }
}
