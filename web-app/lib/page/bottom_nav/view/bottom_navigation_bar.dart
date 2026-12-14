import 'dart:ui';
import 'package:flutter/cupertino.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/common_widgets/background_image.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/page/home/view/widget/break_lock_overlay.dart';
import 'package:on_hrm/core/providers/offline/offline_mode_provider.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/responsive/adaptive_nav_rail.dart';
import 'package:on_hrm/core/responsive/breakpoints.dart';
import 'package:go_router/go_router.dart';

class TabNavigationController extends InheritedWidget {
  final void Function(int index) navigateToTab;

  const TabNavigationController({
    super.key,
    required this.navigateToTab,
    required super.child,
  });

  static TabNavigationController? of(BuildContext context) {
    return context.dependOnInheritedWidgetOfExactType<TabNavigationController>();
  }

  @override
  bool updateShouldNotify(TabNavigationController oldWidget) => false;
}

/// The four-destination shell: content plus a bottom bar (compact) or a side
/// rail (wide).
///
/// Driven by go_router's StatefulNavigationShell rather than a TabController,
/// so each destination has a real URL and keeps its own navigation stack.
class AppNavigationShell extends StatefulWidget {
  const AppNavigationShell({super.key, required this.navigationShell});

  final StatefulNavigationShell navigationShell;

  @override
  State<AppNavigationShell> createState() =>
      _AppNavigationShellState();
}

class TabData {
  final String pageLabel;
  final IconData icon;
  const TabData({required this.pageLabel, required this.icon});
}

class _RingClipper extends CustomClipper<Path> {
  final double strokeWidth;

  const _RingClipper({required this.strokeWidth});

  @override
  Path getClip(Size size) {
    final center = Offset(size.width / 2, size.height / 2);
    final radius = size.width / 2;

    return Path()
      ..addOval(Rect.fromCircle(center: center, radius: radius))
      ..addOval(Rect.fromCircle(center: center, radius: radius - strokeWidth))
      ..fillType = PathFillType.evenOdd;
  }

  @override
  bool shouldReclip(_RingClipper oldClipper) => strokeWidth != oldClipper.strokeWidth;
}

class _AppNavigationShellState extends State<AppNavigationShell> {
  /// Selection lives in the router now, not here.
  int get _selectedTabIndex => widget.navigationShell.currentIndex;

  // Get tabs with translated labels
  List<TabData> _getTabs(BuildContext context) {
    return [
      TabData(pageLabel: 'home'.tr(), icon: CupertinoIcons.home),
      TabData(pageLabel: 'directory'.tr(), icon: CupertinoIcons.person_crop_square),
      TabData(pageLabel: 'settings'.tr(), icon: CupertinoIcons.settings),
      TabData(pageLabel: 'profile'.tr(), icon: CupertinoIcons.profile_circled),
    ];
  }

  late final List<GlobalKey> _tabKeys;
  final _rowKey = GlobalKey();
  double _indicatorLeft = 0.0;
  bool _isDragging = false;

  static const double _magnifierWidth = 80.0;
  static const double _barHeight = 60.0;
  static const double _barBorderRadius = 45.0;
  static const double _magnifierBorderRadius = 40.0;
  static const int _tabCount = 4; // Number of tabs (Home, Directory, Settings, Profile)

  @override
  void initState() {
    super.initState();
    _tabKeys = List.generate(_tabCount, (_) => GlobalKey());

    WidgetsBinding.instance.addPostFrameCallback((_) {
      _updateIndicatorPosition(_selectedTabIndex, animate: false);
    });
  }

  @override
  void dispose() {
    super.dispose();
  }

  int _getCurrentDragIndex() {
    final dragCenter = _indicatorLeft + (_magnifierWidth / 2);
    return _findNearestTabIndex(dragCenter);
  }

  int _findNearestTabIndex(double dragX) {
    final rowBox = _rowKey.currentContext?.findRenderObject() as RenderBox?;
    if (rowBox == null) return 0;

    double minDistance = double.infinity;
    int minIndex = 0;
    final rowGlobalX = rowBox.localToGlobal(Offset.zero).dx;

    for (int i = 0; i < _tabKeys.length; i++) {
      final tabContext = _tabKeys[i].currentContext;
      if (tabContext == null) continue;

      final tabBox = tabContext.findRenderObject() as RenderBox;
      final tabLeft = tabBox.localToGlobal(Offset.zero).dx - rowGlobalX;
      final tabCenter = tabLeft + tabBox.size.width / 2;
      final distance = (tabCenter - dragX).abs();

      if (distance < minDistance) {
        minDistance = distance;
        minIndex = i;
      }
    }
    return minIndex;
  }

  /// Where the glass magnifier should sit for [index], or null if the bottom
  /// bar is not currently laid out.
  double? _indicatorLeftFor(int index) {
    final tabContext = _tabKeys[index].currentContext;
    final rowContext = _rowKey.currentContext;

    if (tabContext == null || rowContext == null) return null;

    final tabBox = tabContext.findRenderObject() as RenderBox;
    final rowBox = rowContext.findRenderObject() as RenderBox;

    final tabLeft = tabBox.localToGlobal(Offset.zero).dx -
        rowBox.localToGlobal(Offset.zero).dx;
    final tabCenter = tabLeft + (tabBox.size.width / 2);

    return tabCenter - (_magnifierWidth / 2);
  }

  /// Selects a tab.
  ///
  /// This used to bail out entirely when the bottom bar's render objects were
  /// unavailable, which meant the tab did not change at all. Two ways that
  /// bites: on a wide viewport the bottom bar is replaced by the rail and is
  /// never laid out, so nothing could switch tabs; and even on a phone,
  /// anything calling TabNavigationController.navigateToTab before the first
  /// layout was silently ignored.
  ///
  /// The selection is now unconditional and only the cosmetic indicator
  /// position is conditional.
  void _updateIndicatorPosition(int index, {bool animate = true}) {
    final left = _indicatorLeftFor(index);

    setState(() {
      if (left != null) _indicatorLeft = left;
    });

    if (animate) {
      // goBranch, not a local index: this is what puts /home, /directory,
      // /settings or /profile in the address bar and preserves each branch's
      // own stack. initialLocation resets a branch when its tab is re-tapped,
      // which is the conventional "tap the current tab to go back to its root".
      widget.navigationShell.goBranch(
        index,
        initialLocation: index == widget.navigationShell.currentIndex,
      );
    }
  }

  Future<bool> _onWillPop() async {
    if (_selectedTabIndex != 0) {
      _updateIndicatorPosition(0);
      return false;
    }

    return await _showExitDialog() ?? false;
  }

  Future<bool?> _showExitDialog() {
    final theme = Theme.of(context);

    return showDialog<bool>(
      context: context,
      barrierDismissible: true,
      builder: (context) => Dialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        elevation: 0,
        backgroundColor: Colors.transparent,
        child: Container(
          padding: const EdgeInsets.all(24),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(20),
            color: theme.dialogTheme.backgroundColor ?? theme.cardColor,
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.1),
                blurRadius: 20,
                offset: const Offset(0, 10),
              ),
            ],
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: AppColors.errorColor.withValues(alpha: 0.1),
                  shape: BoxShape.circle,
                ),
                child: Icon(
                  Icons.exit_to_app_rounded,
                  size: 48,
                  color: AppColors.errorColor,
                ),
              ),
              const SizedBox(height: 20),
              Text(
                'exit_app'.tr(),
                style: TextStyle(
                  fontSize: 20,
                  fontWeight: FontWeight.w700,
                  color: theme.textTheme.titleLarge?.color,
                ),
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 12),
              Text(
                'exit_confirmation'.tr(),
                style: TextStyle(
                  fontSize: 14,
                  color: theme.textTheme.bodySmall?.color,
                  height: 1.5,
                ),
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 24),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton(
                      onPressed: () => Navigator.pop(context, false),
                      style: OutlinedButton.styleFrom(
                        padding: const EdgeInsets.symmetric(vertical: 14),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(10),
                        ),
                        side: BorderSide(color: theme.dividerColor, width: 1.5),
                      ),
                      child: Text(
                        'cancel'.tr(),
                        style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                          color: theme.textTheme.titleMedium?.color,
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: ElevatedButton(
                      onPressed: () => Navigator.pop(context, true),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppColors.errorColor,
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(vertical: 14),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(10),
                        ),
                        elevation: 0,
                      ),
                      child: Text(
                        'exit'.tr(),
                        style: const TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _handleTapUp(TapUpDetails details) {
    final index = _findNearestTabIndex(details.localPosition.dx);
    _updateIndicatorPosition(index);
    if (_isDragging) {
      setState(() => _isDragging = false);
    }
  }

  void _handleDragStart(DragStartDetails details) {
    setState(() => _isDragging = true);
  }

  void _handleDragUpdate(DragUpdateDetails details) {
    final rowBox = _rowKey.currentContext?.findRenderObject() as RenderBox?;
    if (rowBox == null) return;

    final newLeft = (details.localPosition.dx - (_magnifierWidth / 2))
        .clamp(0.0, rowBox.size.width - _magnifierWidth);

    setState(() {
      _indicatorLeft = newLeft;
    });
  }

  void _handleDragEnd(DragEndDetails details) {
    final index = _findNearestTabIndex(_indicatorLeft + (_magnifierWidth / 2));
    _updateIndicatorPosition(index);
    setState(() => _isDragging = false);
  }

  @override
  Widget build(BuildContext context) {
    return TabNavigationController(
      navigateToTab: _updateIndicatorPosition,
      child: BreakLockOverlay(
        child: PopScope(
          canPop: false,
          onPopInvokedWithResult: (didPop, result) async {
            if (didPop) return;
            final shouldPop = await _onWillPop();
            if (shouldPop && context.mounted) {
              SystemNavigator.pop();
            }
          },
          child: Consumer<OfflineModeProvider>(
            builder: (context, offlineProvider, child) {
              // When offline, ensure we're on the home screen (index 0)
              if (!offlineProvider.isOnline && _selectedTabIndex != 0) {
                WidgetsBinding.instance.addPostFrameCallback((_) {
                  if (mounted) {
                    _updateIndicatorPosition(0);
                  }
                });
              }

              final tabs = _getTabs(context);

              /*
               * Wide viewport: a vertical rail beside the content.
               *
               * The glass bottom bar is a phone affordance - it floats over
               * the content and is driven by a horizontal drag, neither of
               * which works with a mouse in a 1400px-tall window. The rail
               * also stops the content column being pushed down by a bar it
               * does not need.
               */
              if (context.isWide) {
                return Stack(
                  children: [
                    const BackgroundImage(),
                    Positioned.fill(
                      child: Row(
                        children: [
                          if (offlineProvider.isOnline)
                            AdaptiveNavRail(
                              items: [
                                for (final t in tabs)
                                  AdaptiveNavItem(
                                    label: t.pageLabel,
                                    icon: t.icon,
                                  ),
                              ],
                              selectedIndex: _selectedTabIndex,
                              onSelect: _updateIndicatorPosition,
                            ),
                          Expanded(child: widget.navigationShell),
                        ],
                      ),
                    ),
                  ],
                );
              }

              return Stack(
                children: [
                  const BackgroundImage(),
                  Positioned.fill(child: widget.navigationShell),
                  // Hide bottom navigation bar when offline
                  if (offlineProvider.isOnline)
                    Align(
                      alignment: Alignment.bottomCenter,
                      child: Padding(
                        padding: const EdgeInsets.only(bottom: 35.0, left: 15, right: 15),
                        child: _GlassNavigationBar(
                          rowKey: _rowKey,
                          tabKeys: _tabKeys,
                          tabs: tabs,
                          selectedTabIndex: _selectedTabIndex,
                          isDragging: _isDragging,
                          indicatorLeft: _indicatorLeft,
                          getCurrentDragIndex: _getCurrentDragIndex,
                          onTapUp: _handleTapUp,
                          onDragStart: _handleDragStart,
                          onDragUpdate: _handleDragUpdate,
                          onDragEnd: _handleDragEnd,
                        ),
                      ),
                    ),
                ],
              );
            },
          ),
        ),
      ),
    );
  }
}

class _GlassNavigationBar extends StatelessWidget {
  final GlobalKey rowKey;
  final List<GlobalKey> tabKeys;
  final List<TabData> tabs;
  final int selectedTabIndex;
  final bool isDragging;
  final double indicatorLeft;
  final int Function() getCurrentDragIndex;
  final void Function(TapUpDetails) onTapUp;
  final void Function(DragStartDetails) onDragStart;
  final void Function(DragUpdateDetails) onDragUpdate;
  final void Function(DragEndDetails) onDragEnd;

  const _GlassNavigationBar({
    required this.rowKey,
    required this.tabKeys,
    required this.tabs,
    required this.selectedTabIndex,
    required this.isDragging,
    required this.indicatorLeft,
    required this.getCurrentDragIndex,
    required this.onTapUp,
    required this.onDragStart,
    required this.onDragUpdate,
    required this.onDragEnd,
  });

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTapUp: onTapUp,
      onHorizontalDragStart: onDragStart,
      onHorizontalDragUpdate: onDragUpdate,
      onHorizontalDragEnd: onDragEnd,
      child: Stack(
        alignment: Alignment.center,
        clipBehavior: Clip.none,
        children: [
          _buildGlassBackground(context),
          if (isDragging) _buildMagnifierIndicator(),
        ],
      ),
    );
  }

  Widget _buildGlassBackground(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;
    return ClipRRect(
      borderRadius: BorderRadius.circular(_AppNavigationShellState._barBorderRadius),
      child: BackdropFilter(
        filter: ImageFilter.blur(sigmaX: 20, sigmaY: 20),
        child: Container(
          height: _AppNavigationShellState._barHeight,
          width: MediaQuery.of(context).size.width * 0.95,
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(_AppNavigationShellState._barBorderRadius),
            border: Border.all(
              color: isDarkMode
                  ? Colors.white.withValues(alpha: 0.12)
                  : Colors.grey.withValues(alpha: 0.12),
              width: 2,
            ),
          ),
          child: Stack(
            children: [
              // Selected index grey background indicator
              if (!isDragging) _buildSelectedIndicator(),
              // Tab items
              Row(
                key: rowKey,
                mainAxisAlignment: MainAxisAlignment.spaceAround,
                children: List.generate(tabs.length, (index) {
                  final tab = tabs[index];
                  final isUnderMagnifier = isDragging && index == getCurrentDragIndex();

                  return _NavBarItem(
                    key: tabKeys[index],
                    icon: tab.icon,
                    label: tab.pageLabel,
                    isSelected: selectedTabIndex == index,
                    isUnderMagnifier: isUnderMagnifier,
                    isDragging: isDragging,
                  );
                }),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildSelectedIndicator() {
    final tabContext = tabKeys[selectedTabIndex].currentContext;
    final rowContext = rowKey.currentContext;

    if (tabContext == null || rowContext == null) return const SizedBox.shrink();

    final tabBox = tabContext.findRenderObject() as RenderBox;
    final rowBox = rowContext.findRenderObject() as RenderBox;

    final tabLeft = tabBox.localToGlobal(Offset.zero).dx -
        rowBox.localToGlobal(Offset.zero).dx;

    final tabWidth = tabBox.size.width;
    final tabCenter = tabLeft + (tabWidth / 2);

    const indicatorWidth = 80.0;

    return AnimatedPositioned(
      duration: const Duration(milliseconds: 300),
      curve: Curves.easeInOut,
      left: tabCenter - (indicatorWidth / 2),   // <— FIXED
      width: indicatorWidth,
      top: 4,
      height: tabBox.size.height - 10,
      child: Container(
        decoration: BoxDecoration(
          color: Colors.grey.withValues(alpha: 0.4), // selected index background color
          borderRadius: BorderRadius.circular(30),
        ),
      ),
    );
  }


  Widget _buildMagnifierIndicator() {
    return AnimatedPositioned(
      duration: const Duration(milliseconds: 150),
      curve: Curves.easeOut,
      left: indicatorLeft,
      width: _AppNavigationShellState._magnifierWidth,
      top: 0,
      bottom: 0,
      child: AnimatedScale(
        scale: 1.3,
        duration: const Duration(milliseconds: 200),
        child: Container(
          clipBehavior: Clip.hardEdge,
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(_AppNavigationShellState._magnifierBorderRadius),
          ),
          child: Stack(
            children: [
              _buildGlowRing(),
              _buildMagnifierContent(),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildGlowRing() {
    return Positioned.fill(
      child: ClipPath(
        clipper: const _RingClipper(strokeWidth: 1.0),
        child: BackdropFilter(
          filter: ImageFilter.blur(sigmaX: 8, sigmaY: 8),
          child: Container(
            decoration: BoxDecoration(
              gradient: RadialGradient(
                center: Alignment.center,
                radius: 0.5,
                colors: [
                  Colors.transparent,
                  Colors.white.withValues(alpha: 0.4),
                  Colors.white.withValues(alpha: 0.6),
                ],
                stops: const [0.7, 0.9, 1.0],
              ),
              borderRadius: BorderRadius.circular(90),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildMagnifierContent() {
    return Positioned.fill(
      child: ClipRRect(
        borderRadius: BorderRadius.circular(_AppNavigationShellState._magnifierBorderRadius),
        child: BackdropFilter(
          filter: ImageFilter.matrix(
            (Matrix4.identity()
              ..translateByDouble(1.0, -10.0, 0.0, 1.0)
              ..scaleByDouble(1.3, 1.3, 1.0, 1.0))
                .storage,
          ),
          child: Container(
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(_AppNavigationShellState._magnifierBorderRadius),
              border: Border.all(
                color: Colors.white.withValues(alpha: 0.25),
                width: 1.0,
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _NavBarItem extends StatelessWidget {
  final IconData icon;
  final String label;
  final bool isSelected;
  final bool isUnderMagnifier;
  final bool isDragging;

  const _NavBarItem({
    super.key,
    required this.icon,
    required this.label,
    required this.isSelected,
    required this.isUnderMagnifier,
    required this.isDragging,
  });

  @override
  Widget build(BuildContext context) {

    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    // NEW REALTIME HOVER LOGIC
    final isActive = isDragging
        ? isUnderMagnifier        // dynamic hover color
        : isSelected;             // normal selection color

    final iconColor = isActive
        ? (isDarkMode ? Color(0xFFFF6600) :AppColors.containerColor )
        : (isDarkMode ? Colors.white : Colors.black);

    return Container(
      alignment: Alignment.center,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(icon, color: iconColor, size: 20),
          const SizedBox(height: 2),
          AnimatedDefaultTextStyle(
            duration: const Duration(milliseconds: 150),
            style: TextStyle(
              color: iconColor,
              fontSize: 10,
              fontWeight: isActive ? FontWeight.w600 : FontWeight.normal,
            ),
            child: Text(label),
          ),
        ],
      ),
    );
  }
}
