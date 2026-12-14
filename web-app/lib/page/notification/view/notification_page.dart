import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/page/notification_details/notification_details.dart';
import 'package:on_hrm/page/notification/view/widgets/notification_shimmer.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/common_widgets/background_image.dart';
import 'package:on_hrm/core/common_widgets/professional_header.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/providers/notification/notification_provider.dart';
import 'package:on_hrm/page/notification/view/widgets/professional_notification_card.dart';
import 'package:on_hrm/core/responsive/adaptive_scaffold.dart';
import 'package:on_hrm/core/responsive/breakpoints.dart';

/// Professional notification page with modern UI
class NotificationPage extends StatefulWidget {
  const NotificationPage({super.key});

  @override
  State<NotificationPage> createState() => _NotificationPageState();
}

class _NotificationPageState extends State<NotificationPage>
    with TickerProviderStateMixin {
  late AnimationController _headerAnimationController;
  late Animation<double> _headerFadeAnimation;
  late Animation<Offset> _headerSlideAnimation;
  late ScrollController _scrollController;

  @override
  void initState() {
    super.initState();
    _initializeAnimations();
    _initializeScrollController();
    _loadNotifications();
  }

  @override
  void dispose() {
    _headerAnimationController.dispose();
    _scrollController.dispose();
    super.dispose();
  }

  /// Initialize animations
  void _initializeAnimations() {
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
      begin: const Offset(0, -0.3),
      end: Offset.zero,
    ).animate(
      CurvedAnimation(
        parent: _headerAnimationController,
        curve: Curves.easeOutCubic,
      ),
    );

    _headerAnimationController.forward();
  }

  /// Initialize scroll controller for auto-pagination
  void _initializeScrollController() {
    _scrollController = ScrollController();
    _scrollController.addListener(_onScroll);
  }

  /// Handle scroll events for auto-pagination
  void _onScroll() {
    if (_scrollController.position.pixels >=
        _scrollController.position.maxScrollExtent - 200) {
      // Load more when user is 200px from the bottom
      final provider = context.read<NotificationProvider>();
      if (provider.hasMoreData && !provider.isLoadingMore) {
        provider.loadMoreNotifications();
      }
    }
  }

  /// Load notifications
  void _loadNotifications() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      context.read<NotificationProvider>().fetchNotifications();
    });
  }

  @override
  Widget build(BuildContext context) {
    return Stack(
      children: [
        BackgroundImage(),
        AdaptiveScaffold(
      contentWidth: ContentWidth.fill,
          backgroundColor: Colors.transparent,
          body: SlideTransition(
            position: _headerSlideAnimation,
            child: FadeTransition(
              opacity: _headerFadeAnimation,
              child: Padding(
                padding: const EdgeInsets.fromLTRB(20, 20, 20, 0),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    SizedBox(height: 20),
                    // Professional Header
                    ProfessionalHeader(title: 'notifications'.tr()),
                    const SizedBox(height: 16),

                    // Statistics Cards
                    _buildStatisticsCards(),
                    const SizedBox(height: 20),

                    // Notifications List
                    Expanded(child: _buildNotificationsList()),
                  ],
                ),
              ),
            ),
          ),
        ),
      ],
    );
  }

  /// Builds statistics cards
  Widget _buildStatisticsCards() {
    return Consumer<NotificationProvider>(
      builder: (context, provider, child) {
        final stats = provider.getNotificationStatistics();

        return Row(
          children: [
            Expanded(
              child: _buildStatCard(
                'total'.tr(),
                stats['total'] ?? 0,
                Icons.notifications,
                AppColors.containerColor,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: _buildStatCard(
                'unread'.tr(),
                stats['unread'] ?? 0,
                Icons.mark_email_unread,
                Colors.orange,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: _buildStatCard(
                'read'.tr(),
                stats['read'] ?? 0,
                Icons.mark_email_read,
                Colors.green,
              ),
            ),
          ],
        );
      },
    );
  }

  /// Builds individual stat card
  Widget _buildStatCard(String title, int count, IconData icon, Color color) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return AppCard(
      child: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: Colors.transparent,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color:
                isDarkMode
                    ? Colors.grey.shade700
                    : AppColors.lightGrey.withValues(alpha: 0.3),
            width: 1,
          ),
        ),
        child: Column(
          children: [
            Icon(icon, size: 24, color: color),
            const SizedBox(height: 8),
            Text(
              count.toString(),
              style: TextStyle(
                fontSize: 20,
                fontWeight: FontWeight.bold,
                color: theme.textTheme.titleLarge?.color,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              title,
              style: TextStyle(
                fontSize: 12,
                color: theme.textTheme.bodySmall?.color,
                fontWeight: FontWeight.w500,
              ),
            ),
          ],
        ),
      ),
    );
  }

  /// Builds notifications list
  Widget _buildNotificationsList() {
    return Consumer<NotificationProvider>(
      builder: (context, provider, child) {
        if (provider.isLoading && provider.notifications.isEmpty) {
          return const NotificationListShimmer(itemCount: 6);
        }

        if (provider.errorMessage != null) {
          return _buildErrorState(provider.errorMessage!);
        }

        if (provider.notifications.isEmpty) {
          return _buildEmptyState();
        }

        return RefreshIndicator(
          onRefresh: () => provider.refreshNotifications(),
          color: AppColors.containerColor,
          backgroundColor: Theme.of(context).cardColor,
          child: ListView.builder(
            controller: _scrollController,
            padding: const EdgeInsets.only(bottom: 20),
            itemCount:
                provider.notifications.length +
                (provider.isLoadingMore ? 1 : 0),
            itemBuilder: (context, index) {
              if (index == provider.notifications.length) {
                // Show shimmer while loading more
                return const NotificationShimmer();
              }

              final notification = provider.notifications[index];
              return ProfessionalNotificationCard(
                notification: notification,
                onTap: () {
                  // Navigate to notification details if needed
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder:
                          (context) =>
                              NotificationDetails(notification: notification),
                    ),
                  );
                },
                onMarkAsSeen: () => provider.markAsSeen(notification.id),
              );
            },
          ),
        );
      },
    );
  }

  /// Builds error state
  Widget _buildErrorState(String error) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(
            Icons.error_outline,
            size: 64,
            color:
                isDarkMode
                    ? Colors.red[300]!.withValues(alpha: 0.7)
                    : Colors.red.withValues(alpha: 0.7),
          ),
          const SizedBox(height: 16),
          Text(
            'failed_to_load_notifications'.tr(),
            style: TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.w600,
              color: theme.textTheme.titleLarge?.color,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            error,
            style: TextStyle(
              fontSize: 14,
              color: theme.textTheme.bodySmall?.color,
            ),
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: 24),
          ElevatedButton(
            onPressed: () {
              context.read<NotificationProvider>().clearError();
              context.read<NotificationProvider>().fetchNotifications();
            },
            style: ElevatedButton.styleFrom(
              backgroundColor: AppColors.containerColor,
              foregroundColor: Colors.white,
              padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 12),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(8),
              ),
            ),
            child: Text('retry'.tr()),
          ),
        ],
      ),
    );
  }

  /// Builds empty state
  Widget _buildEmptyState() {
    final theme = Theme.of(context);

    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(
            Icons.notifications_none,
            size: 64,
            color: theme.textTheme.bodySmall?.color?.withValues(alpha: 0.5),
          ),
          const SizedBox(height: 16),
          Text(
            'no_notifications_yet'.tr(),
            style: TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.w600,
              color: theme.textTheme.titleLarge?.color,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            'notifications_will_appear_here'.tr(),
            style: TextStyle(
              fontSize: 14,
              color: theme.textTheme.bodySmall?.color,
            ),
            textAlign: TextAlign.center,
          ),
        ],
      ),
    );
  }
}
