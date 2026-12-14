import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/common_widgets/background_image.dart';
import 'package:on_hrm/core/common_widgets/common_widgets.dart';
import 'package:on_hrm/core/providers/leave_summary/leave_summary_provider.dart';
import 'package:on_hrm/page/leave_summary/widget/leave_request_list_card.dart';
import 'package:on_hrm/page/leave_summary/widget/leave_summary_shimmer.dart';
import 'package:on_hrm/core/responsive/adaptive_scaffold.dart';
import 'package:on_hrm/core/responsive/breakpoints.dart';

class LeaveSummary extends StatefulWidget {
  const LeaveSummary({super.key});

  @override
  State<LeaveSummary> createState() => _LeaveSummaryState();
}

class _LeaveSummaryState extends State<LeaveSummary> {
  late ScrollController _scrollController;

  @override
  void initState() {
    super.initState();
    _scrollController = ScrollController();
    _scrollController.addListener(_onScroll);

    // Fetch leave history when screen loads
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final provider = Provider.of<LeaveSummaryProvider>(
        context,
        listen: false,
      );
      provider.fetchLeaveHistory(isRefresh: true);
    });
  }

  @override
  void dispose() {
    _scrollController.removeListener(_onScroll);
    _scrollController.dispose();
    super.dispose();
  }

  /// Handle scroll events for automatic pagination
  void _onScroll() {
    if (_scrollController.position.pixels >=
        _scrollController.position.maxScrollExtent - 200) {
      // Load more when user is 200px from the bottom
      final provider = Provider.of<LeaveSummaryProvider>(
        context,
        listen: false,
      );
      if (provider.hasMoreData && !provider.isLoading) {
        provider.loadMoreLeaveItems();
      }
    }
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
            child: Consumer<LeaveSummaryProvider>(
              builder: (context, provider, child) {
                // Show shimmer loading for initial load or refresh
                final isEmptyOrNull =
                    provider.leaveItems == null ||
                    (provider.leaveItems != null &&
                        provider.leaveItems!.isEmpty);

                if (provider.isLoading && isEmptyOrNull) {
                  return RefreshIndicator(
                    onRefresh: () => provider.refreshData(),
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 20),
                      child: SingleChildScrollView(
                        physics: const AlwaysScrollableScrollPhysics(),
                        child: Column(
                          spacing: 12,
                          children: [
                            const SizedBox(height: 8),
                            ProfessionalHeader(title: "Leave Summary"),
                            const LeaveSummaryListShimmer(itemCount: 5),
                            const SizedBox(height: 20),
                          ],
                        ),
                      ),
                    ),
                  );
                }

                // Show error message
                if (provider.errorMessage != null &&
                    (provider.leaveItems == null ||
                        provider.leaveItems!.isEmpty)) {
                  return Padding(
                    padding: const EdgeInsets.all(20.0),
                    child: Center(
                      child: Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(
                            Icons.error_outline,
                            size: 48,
                            color: Theme.of(context).colorScheme.error,
                          ),
                          const SizedBox(height: 16),
                          Text(
                            provider.errorMessage ??
                                'Failed to load leave history',
                            textAlign: TextAlign.center,
                            style: TextStyle(
                              fontSize: 16,
                              color:
                                  Theme.of(context).textTheme.bodyLarge?.color,
                            ),
                          ),
                          const SizedBox(height: 24),
                          ElevatedButton.icon(
                            onPressed: () {
                              provider.fetchLeaveHistory(isRefresh: true);
                            },
                            icon: const Icon(Icons.refresh),
                            label: const Text('Retry'),
                            style: ElevatedButton.styleFrom(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 24,
                                vertical: 12,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  );
                }

                // Show empty state
                if (provider.leaveItems == null ||
                    provider.leaveItems!.isEmpty) {
                  return RefreshIndicator(
                    onRefresh: () => provider.refreshData(),
                    child: SingleChildScrollView(
                      physics: const AlwaysScrollableScrollPhysics(),
                      child: Padding(
                        padding: const EdgeInsets.all(20.0),
                        child: Column(
                          children: [
                            const SizedBox(height: 8),
                            ProfessionalHeader(title: "Leave Summary"),
                            const SizedBox(height: 100),
                            Icon(
                              Icons.inbox_outlined,
                              size: 80,
                              color: Theme.of(
                                context,
                              ).colorScheme.onSurface.withValues(alpha: 0.3),
                            ),
                            const SizedBox(height: 24),
                            Text(
                              'No leave requests found',
                              style: TextStyle(
                                fontSize: 18,
                                fontWeight: FontWeight.w500,
                                color:
                                    Theme.of(
                                      context,
                                    ).textTheme.bodyLarge?.color,
                              ),
                            ),
                            const SizedBox(height: 8),
                            Text(
                              'Your leave request history will appear here',
                              textAlign: TextAlign.center,
                              style: TextStyle(
                                fontSize: 14,
                                color:
                                    Theme.of(
                                      context,
                                    ).textTheme.bodySmall?.color,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  );
                }

                // Show leave items list with automatic pagination
                return RefreshIndicator(
                  onRefresh: () => provider.refreshData(),
                  child: Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 20),
                    child: ListView.builder(
                      controller: _scrollController,
                      physics: const AlwaysScrollableScrollPhysics(),
                      padding: const EdgeInsets.only(bottom: 20),
                      itemCount:
                          provider.leaveItems!.length +
                          (provider.hasMoreData ? 1 : 0) +
                          1, // +1 for header
                      itemBuilder: (context, index) {
                        // Header
                        if (index == 0) {
                          return const Padding(
                            padding: EdgeInsets.only(bottom: 8),
                            child: ProfessionalHeader(title: "Leave Summary"),
                          );
                        }

                        // Loading indicator at the bottom for pagination
                        if (index == provider.leaveItems!.length + 1) {
                          if (provider.isLoading) {
                            return const Padding(
                              padding: EdgeInsets.symmetric(vertical: 16),
                              child: LeaveSummaryShimmer(),
                            );
                          }
                          return const SizedBox.shrink();
                        }

                        // Leave items
                        final itemIndex = index - 1;
                        final item = provider.leaveItems![itemIndex];

                        return Padding(
                          padding: const EdgeInsets.only(bottom: 12),
                          child: LeaveRequestListCard(
                            applyDate: provider.formatApplyDate(item.applyDate),
                            leaveType: item.type ?? '',
                            leaveDuration: provider.formatLeaveDuration(
                              item.leaveFrom,
                              item.leaveTo,
                            ),
                            days: item.days?.toString() ?? '0',
                            status: item.status ?? 'pending',
                          ),
                        );
                      },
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
