import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/common_widgets/background_image.dart';
import 'package:on_hrm/core/common_widgets/animated_section.dart';
import 'package:on_hrm/core/constants/app_images.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:on_hrm/core/providers/employee_directory/employee_directory_provider.dart';
import 'package:on_hrm/page/employee_directory/employee_directory_details/view/widgets/employee_directory_card.dart';
import 'package:shimmer/shimmer.dart';
import 'package:on_hrm/core/responsive/adaptive_scaffold.dart';
import 'package:on_hrm/core/responsive/breakpoints.dart';

class EmployeeDirectory extends StatefulWidget {
  const EmployeeDirectory({super.key});

  @override
  State<EmployeeDirectory> createState() => _EmployeeDirectoryState();
}

class _EmployeeDirectoryState extends State<EmployeeDirectory> {
  bool isSearchVisible = false;
  final TextEditingController _searchController = TextEditingController();
  int selectedTabIndex = 0;
  bool _hasDataLoaded = false;
  bool _shouldAnimateSearch = false;

  @override
  void initState() {
    super.initState();
    // Initialize data when screen loads
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final provider = Provider.of<EmployeeDirectoryProvider>(
        context,
        listen: false,
      );
      // Reset filters to ensure fresh state on entry
      provider.searchQuery = '';
      provider.selectedDesignationId = null;
      provider.selectedDepartment = '';
      provider.selectedStatus = '';
      
      provider.refreshData(); // This will fetch both employee directory and designation list
    });
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Stack(
      children: [
        BackgroundImage(),
        AdaptiveScaffold(
      contentWidth: ContentWidth.fill,
          backgroundColor: Colors.transparent,
          body: Consumer<EmployeeDirectoryProvider>(
            builder: (context, provider, child) {
              // Track when data has loaded for animation control
              if (!provider.shouldShowShimmer && !_hasDataLoaded) {
                WidgetsBinding.instance.addPostFrameCallback((_) {
                  if (mounted) {
                    setState(() {
                      _hasDataLoaded = true;
                    });
                  }
                });
              }

              return SafeArea(
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 20),
                  child: Column(
                    children: [
                      SizedBox(height: 24),
                      // Header - Always visible
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(
                            "employee_directory".tr(),
                            style: AppTextStyles.buttonText2.copyWith(
                              color: theme.textTheme.titleLarge?.color,
                              fontSize: 20,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                          IconButton(
                            onPressed: () {
                              setState(() {
                                final wasVisible = isSearchVisible;
                                isSearchVisible = !isSearchVisible;
                                if (!isSearchVisible) {
                                  _searchController.clear();
                                  provider.searchEmployees('');
                                  // Reset animation flag when hiding
                                  _shouldAnimateSearch = false;
                                } else if (!wasVisible) {
                                  // Trigger animation when search bar becomes visible
                                  _shouldAnimateSearch = true;
                                  // Reset flag after animation completes
                                  Future.delayed(
                                    const Duration(milliseconds: 500),
                                    () {
                                      if (mounted) {
                                        setState(() {
                                          _shouldAnimateSearch = false;
                                        });
                                      }
                                    },
                                  );
                                }
                              });
                            },
                            padding: EdgeInsets.all(8),
                            constraints: BoxConstraints(
                              minWidth: 48,
                              minHeight: 48,
                            ),
                            splashRadius: 24,
                            icon:
                                isDarkMode
                                    ? ColorFiltered(
                                      colorFilter: const ColorFilter.mode(
                                        Colors.white,
                                        BlendMode.srcIn,
                                      ),
                                      child: Image.asset(
                                        AppImages.searchIcon,
                                        height: 20,
                                      ),
                                    )
                                    : Image.asset(
                                      AppImages.searchIcon,
                                      height: 20,
                                    ),
                          ),
                        ],
                      ),
                      SizedBox(height: 8),

                      // Animated Search Bar
                      if (isSearchVisible) ...[
                        SizedBox(height: 16),
                        AnimatedSection(
                          key: ValueKey(
                            'search_bar_${isSearchVisible}_$_shouldAnimateSearch',
                          ),
                          delay: _shouldAnimateSearch ? 0 : 0,
                          skipAnimation: !_shouldAnimateSearch,
                          duration: const Duration(milliseconds: 400),
                          slideOffset: -20.0,
                          child: TextField(
                            controller: _searchController,
                            style: TextStyle(
                              color: theme.textTheme.bodyLarge?.color,
                            ),
                            decoration: InputDecoration(
                              hintText: 'Search employees...',
                              hintStyle: TextStyle(
                                color: theme.textTheme.bodySmall?.color,
                              ),
                              prefixIcon: Icon(
                                Icons.search,
                                color: theme.iconTheme.color,
                              ),
                              suffixIcon: IconButton(
                                icon: Icon(
                                  Icons.clear,
                                  color: theme.iconTheme.color,
                                ),
                                onPressed: () {
                                  _searchController.clear();
                                  provider.searchEmployees('');
                                },
                              ),
                              border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(8),
                                borderSide: BorderSide(
                                  color:
                                      isDarkMode
                                          ? Colors.grey.shade700
                                          : Colors.grey.shade300,
                                ),
                              ),
                              enabledBorder: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(8),
                                borderSide: BorderSide(
                                  color:
                                      isDarkMode
                                          ? Colors.grey.shade700
                                          : Colors.grey.shade300,
                                ),
                              ),
                              filled: true,
                              fillColor:
                                  isDarkMode
                                      ? theme.cardColor.withValues(alpha: 0.8)
                                      : Colors.white.withValues(alpha: 0.9),
                            ),
                            onChanged: (value) {
                              provider.searchEmployees(value);
                            },
                          ),
                        ),
                      ],

                      SizedBox(height: 16),

                      // Dynamic TabBar based on API data - Always visible with animation
                      if (provider.designationList != null &&
                          provider.designationList!.isNotEmpty) ...[
                        AnimatedSection(
                          key: ValueKey(
                            'tabs_${provider.designationList?.length}_$_hasDataLoaded',
                          ),
                          delay: _hasDataLoaded ? 0 : 200,
                          skipAnimation: _hasDataLoaded,
                          duration: const Duration(milliseconds: 500),
                          slideOffset: 25.0,
                          child: SizedBox(
                            height: 35,
                            child: ListView.builder(
                              scrollDirection: Axis.horizontal,
                              itemCount:
                                  (provider.designationList?.length ?? 0) + 1,
                              itemBuilder: (context, index) {
                                final isAllTab = index == 0;
                                final isSelected = selectedTabIndex == index;
                                final designation =
                                    isAllTab
                                        ? null
                                        : provider.designationList![index - 1];
                                return GestureDetector(
                                  onTap: () async {
                                    if (isAllTab) {
                                      // Reset UI state and reload the whole page
                                      setState(() {
                                        selectedTabIndex = 0;
                                        _hasDataLoaded = false;
                                        _searchController.clear();
                                        isSearchVisible = false;
                                      });
                                      await provider.clearFilters();
                                    } else {
                                      setState(() {
                                        selectedTabIndex = index;
                                      });
                                      provider.filterByDesignationId(
                                        designation?.id,
                                      );
                                    }
                                  },
                                  child: Container(
                                    margin: EdgeInsets.only(right: 8),
                                    padding: EdgeInsets.symmetric(
                                      horizontal: 16,
                                      vertical: 6,
                                    ),
                                    decoration: BoxDecoration(
                                      borderRadius: BorderRadius.circular(4),
                                      color:
                                          isSelected
                                              ? Color(0xFF7A63FF)
                                              : Colors.transparent,
                                      border: Border.all(
                                        color:
                                            isSelected
                                                ? Color(0xFF7A63FF)
                                                : (isDarkMode
                                                    ? Colors.grey.shade700
                                                    : Colors.grey.withValues(
                                                      alpha: 0.3,
                                                    )),
                                      ),
                                    ),
                                    child: Text(
                                      isAllTab
                                          ? "All"
                                          : (designation?.title ?? ''),
                                      style: TextStyle(
                                        fontSize: 14,
                                        fontWeight: FontWeight.w500,
                                        color:
                                            isSelected
                                                ? Colors.white
                                                : theme
                                                    .textTheme
                                                    .bodyLarge
                                                    ?.color,
                                      ),
                                    ),
                                  ),
                                );
                              },
                            ),
                          ),
                        ),
                      ] else if (provider.isDesignationLoading) ...[
                        SizedBox(
                          height: 40,
                          child: Center(
                            child: SizedBox(
                              height: 20,
                              child: Shimmer.fromColors(
                                baseColor:
                                    isDarkMode
                                        ? Colors.grey.shade800
                                        : Colors.grey.shade300,
                                highlightColor:
                                    isDarkMode
                                        ? Colors.grey.shade700
                                        : Colors.grey.shade100,
                                child: ListView.separated(
                                  scrollDirection: Axis.horizontal,
                                  itemCount: 10,
                                  separatorBuilder:
                                      (_, _) => const SizedBox(width: 20),
                                  itemBuilder:
                                      (context, index) => Container(
                                        width: 60,
                                        height: 40,
                                        decoration: BoxDecoration(
                                          color:
                                              isDarkMode
                                                  ? Colors.grey.shade700
                                                  : Colors.grey.shade300,
                                          borderRadius: BorderRadius.circular(
                                            8,
                                          ),
                                        ),
                                      ),
                                ),
                              ),
                            ),
                          ),
                        ),
                      ],

                      SizedBox(height: 18),

                      // Employee List
                      Expanded(
                        child: EmployeeDirectoryCard(
                          selectedTabIndex: selectedTabIndex,
                          onClearFilters: () {
                            setState(() {
                              selectedTabIndex = 0;
                              _hasDataLoaded = false;
                              _searchController.clear();
                              isSearchVisible = false;
                            });
                          },
                        ),
                      ),
                      // const SizedBox(height: 100),
                    ],
                  ),
                ),
              );
            },
          ),
        ),
      ],
    );
  }
}
