import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/common_widgets/error_screen.dart';
import 'package:on_hrm/core/common_widgets/animated_grid_item.dart';
import 'package:on_hrm/core/common_widgets/animated_section.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/providers/employee_directory/employee_directory_provider.dart';
import 'package:on_hrm/page/employee_directory/employee_directory_list/view/widgets/employee_attendance_widget.dart';
import 'package:on_hrm/page/employee_directory/employee_directory_list/view/widgets/employee_directory_shimmer.dart';
import 'package:on_hrm/core/responsive/directory_grid_metrics.dart';
import 'package:go_router/go_router.dart';
import 'package:on_hrm/core/router/routes.dart';

class EmployeeDirectoryCard extends StatefulWidget {
  final double? ratio;
  final int selectedTabIndex;
  final VoidCallback? onClearFilters;

  const EmployeeDirectoryCard({
    super.key,
    this.ratio,
    required this.selectedTabIndex,
    this.onClearFilters,
  });

  @override
  State<EmployeeDirectoryCard> createState() => _EmployeeDirectoryCardState();
}

class _EmployeeDirectoryCardState extends State<EmployeeDirectoryCard> {
  final ScrollController _scrollController = ScrollController();
  bool _hasAnimated = false;
  int _lastEmployeeCount = 0;
  int _animationStartIndex = 0;

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
  }

  @override
  void dispose() {
    _scrollController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (_scrollController.position.pixels >=
        _scrollController.position.maxScrollExtent - 200) {
      // Load more when user is near the bottom
      final provider = Provider.of<EmployeeDirectoryProvider>(
        context,
        listen: false,
      );
      provider.loadMoreEmployees();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Consumer<EmployeeDirectoryProvider>(
      builder: (context, provider, child) {
        // Reset animation state if employee list changed significantly (filter/search)
        final currentCount = provider.employeeList?.length ?? 0;
        
        // Handle animation state logic
        if (currentCount != _lastEmployeeCount) {
          if (_lastEmployeeCount > 0 && currentCount > 0 && _hasAnimated) {
            // If count increased, it's likely pagination
            if (currentCount > _lastEmployeeCount) {
               // Pagination: Keep _hasAnimated = true, but set start index for new items
               _animationStartIndex = _lastEmployeeCount;
               _lastEmployeeCount = currentCount;
            } else {
               // Count decreased or significant change (filter/search)
               // Reset animation for fresh feel
               _lastEmployeeCount = currentCount;
               _hasAnimated = false;
               _animationStartIndex = 0;
            }
          } else if (_lastEmployeeCount == 0 && currentCount > 0) {
             // Initial load or load after clear
             _lastEmployeeCount = currentCount;
             _animationStartIndex = 0;
          } else if (currentCount == 0 && _lastEmployeeCount > 0) {
             // List cleared (filter/search reset)
             _lastEmployeeCount = 0;
             _hasAnimated = false;
             _animationStartIndex = 0;
          }
        }

        // Track when data is ready for animations
        if (!provider.shouldShowShimmer &&
            provider.employeeList != null &&
            provider.employeeList!.isNotEmpty &&
            !_hasAnimated) {
          WidgetsBinding.instance.addPostFrameCallback((_) {
            if (mounted) {
              setState(() {
                _hasAnimated = true;
              });
            }
          });
        }

        // Shimmer for initial load - show if loading OR first load without data
        if (provider.shouldShowShimmer &&
            (provider.employeeList == null || provider.employeeList!.isEmpty)) {
          return EmployeeDirectoryShimmerGrid(ratio: widget.ratio);
        }

        // Show error state (only after we've tried to load)
        if (provider.errorMessage != null &&
            !provider.shouldShowShimmer &&
            (provider.employeeList == null || provider.employeeList!.isEmpty)) {
          return ErrorScreen(
            technicalError: provider.errorMessage,
            onRetry: () => provider.refreshData(),
          );
        }

        // Show empty state (only after loading is complete and we have no data)
        if (!provider.shouldShowShimmer &&
            (provider.employeeList == null || provider.employeeList!.isEmpty)) {
          return Center(
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(Icons.people_outline, size: 64, color: Colors.grey),
                SizedBox(height: 16),
                Text(
                  'no_employees_found'.tr(),
                  style: TextStyle(fontSize: 18, color: Colors.grey),
                ),
                if (provider.hasActiveFilters) ...[
                  SizedBox(height: 8),
                  Text(
                    'try_adjusting_search_filters'.tr(),
                    style: TextStyle(color: Colors.grey),
                  ),
                  SizedBox(height: 16),
                  ElevatedButton(
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColors.containerColor,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(8),
                      ),
                    ),
                    onPressed: () async {
                      widget.onClearFilters?.call();
                      await provider.clearFilters();
                    },
                    child: Text(
                      'clear_filters'.tr(),
                      style: TextStyle(color: Colors.white),
                    ),
                  ),
                ],
              ],
            ),
          );
        }

        return RefreshIndicator(
          onRefresh: () => provider.refreshData(),
          child: SingleChildScrollView(
            controller: _scrollController,
            child: Column(
              children: [
                // Animated Employee count info
                if (provider.hasActiveFilters) ...[
                  AnimatedSection(
                    delay: _hasAnimated ? 0 : 300,
                    skipAnimation: !_hasAnimated,
                    duration: const Duration(milliseconds: 500),
                    slideOffset: 20.0,
                    child: AppCard(
                      child: Container(
                        width: double.infinity,
                        padding: const EdgeInsets.all(12),
                        child: Text(
                          'Showing ${provider.filteredEmployeeCount} of ${provider.totalEmployeeCount} employees',
                          style: TextStyle(
                            fontSize: 14,
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                      ),
                    ),
                  ),
                ],

                // Animated Employee grid
                GridView.builder(
                  itemCount:
                      provider.employeeList!.length +
                      (provider.hasMoreData && provider.isLoading ? 2 : 0),
                  shrinkWrap: true,
                  physics: const NeverScrollableScrollPhysics(),
                  /*
                   * Columns come from the available width, not a fixed 2.
                   * A directory is the one screen that genuinely wants a wide
                   * viewport - two very wide cards with a gulf between them was
                   * the worst-looking thing on desktop.
                   *
                   * ceil(width / extent), so a phone still gets 2 across.
                   * Keep in step with EmployeeDirectoryShimmer.
                   */
                  gridDelegate: SliverGridDelegateWithMaxCrossAxisExtent(
                    maxCrossAxisExtent: directoryCardExtent,
                    crossAxisSpacing: 12,
                    mainAxisSpacing: 12,
                    childAspectRatio:
                        widget.ratio ??
                        0.78, // Reduced from 0.84 to give more height
                  ),
                  itemBuilder: (context, index) {
                    // Pagination loader (Shimmer effect)
                    if (index >= provider.employeeList!.length) {
                      return const EmployeeDirectoryShimmerCard();
                    }

                    final employee = provider.employeeList![index];
                    final employeeStatus = _mapApiStatusToUiStatus(
                      employee.statusTitle,
                    );

                    // Calculate relative index for animation
                    // If it's a new item from pagination, it should animate as if it's the start of a list
                    final animationIndex = index >= _animationStartIndex 
                        ? index - _animationStartIndex 
                        : index;

                    return AnimatedGridItem(
                      key: ValueKey(
                        'employee_${employee.employeeId ?? index}_$_hasAnimated',
                      ),
                      index: animationIndex,
                      baseDelay:
                          _hasAnimated
                              ? const Duration(milliseconds: 0)
                              : const Duration(milliseconds: 400),
                      duration: const Duration(milliseconds: 500),
                      curve: Curves.easeOutCubic,
                      slideOffset: 30.0,
                      child: InkWell(
                        onTap:
                            // The employee object rides in `extra`; the
                            // route falls back to the directory when it is
                            // absent, which is what a reload or a shared link
                            // looks like.
                            () => context.push(
                              AppRoute.directoryDetails,
                              extra: employee,
                            ),
                        child: EmployeeAttendanceWidget(
                          status: employeeStatus,
                          name: employee.name ?? '',
                          designation: employee.designation ?? '',
                          imageUrl: employee.avatar,
                          showStatusBadge: true,
                          time: employee.statusTitle ?? '',
                          statusPrimaryColorOverride: _parseColor(
                            employee.statusColor,
                          ),
                          phone: employee.phone,
                          email: employee.email,
                        ),
                      ),
                    );
                  },
                ),
                SizedBox(height: 100),
              ],
            ),
          ),
        );
      },
    );
  }

  EmployeeStatus _mapApiStatusToUiStatus(String? statusTitle) {
    final s = (statusTitle ?? '').toLowerCase();
    if (s.contains('check in') || s.contains('check-in')) {
      return EmployeeStatus.checkIn;
    }
    if (s.contains('check out') || s.contains('check-out')) {
      return EmployeeStatus.breakTime; // orange scheme
    }
    if (s.contains('leave')) {
      return EmployeeStatus.leave;
    }
    if (s.contains('late')) {
      return EmployeeStatus.late;
    }
    return EmployeeStatus.checkIn;
  }

  Color? _parseColor(String? apiColor) {
    if (apiColor == null) return null;
    final input = apiColor.trim();

    // Handle formats: "0xffRRGGBB", "#RRGGBB", "RRGGBB", "AARRGGBB"
    String value = input.toLowerCase();
    if (value.startsWith('0x')) {
      value = value.substring(2);
    }
    value = value.replaceAll('#', '');

    if (value.length == 6) {
      value = 'ff$value';
    }
    if (value.length != 8) return null;

    try {
      return Color(int.parse(value, radix: 16));
    } catch (_) {
      return null;
    }
  }
}
