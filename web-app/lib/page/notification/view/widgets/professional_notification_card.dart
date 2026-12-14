import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/models/notification/notification_response.dart';

/// Professional notification card widget
class ProfessionalNotificationCard extends StatelessWidget {
  final NotificationItem notification;
  final VoidCallback? onTap;
  final VoidCallback? onMarkAsSeen;

  const ProfessionalNotificationCard({
    super.key,
    required this.notification,
    this.onTap,
    this.onMarkAsSeen,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: () {
            onTap?.call();
            // Auto-mark as seen when tapped
            if (!notification.isSeen) {
              onMarkAsSeen?.call();
            }
          },
          borderRadius: BorderRadius.circular(16),
          child: AppCard(
            child: Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color:
                    notification.isSeen
                        ? (isDarkMode
                            ? Colors.white.withValues(alpha: 0.05)
                            : AppColors.containerBackground)
                        : AppColors.containerColor.withValues(alpha: 0.05),
                borderRadius: BorderRadius.circular(16),
                border: Border.all(
                  color:
                      notification.isSeen
                          ? (isDarkMode
                              ? Colors.grey.shade700
                              : AppColors.lightGrey.withValues(alpha: 0.3))
                          : AppColors.containerColor.withValues(alpha: 0.3),
                  width: 1.5,
                ),
                boxShadow: [
                  BoxShadow(
                    color:
                        isDarkMode
                            ? Colors.black.withValues(alpha: 0.3)
                            : Colors.black.withValues(alpha: 0.05),
                    blurRadius: 8,
                    offset: const Offset(0, 2),
                  ),
                ],
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Notification Icon
                  _buildNotificationIcon(context),
                  const SizedBox(width: 12),

                  // Content
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        // Title and Time
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                notification.title,
                                style: TextStyle(
                                  fontSize: 16,
                                  fontWeight:
                                      notification.isSeen
                                          ? FontWeight.w500
                                          : FontWeight.bold,
                                  color: theme.textTheme.titleMedium?.color,
                                ),
                              ),
                            ),
                            const SizedBox(width: 8),
                            Text(
                              notification.createdAt,
                              style: TextStyle(
                                fontSize: 12,
                                color: theme.textTheme.bodySmall?.color,
                                fontWeight: FontWeight.w500,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 8),

                        // Message
                        Text(
                          notification.message,
                          style: TextStyle(
                            fontSize: 14,
                            color: theme.textTheme.bodySmall?.color,
                            height: 1.4,
                          ),
                          maxLines: 3,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ],
                    ),
                  ),

                  // Unread Indicator
                  if (!notification.isSeen) ...[
                    const SizedBox(width: 8),
                    _buildUnreadIndicator(),
                  ],
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  /// Builds notification icon
  Widget _buildNotificationIcon(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Container(
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color:
            notification.isSeen
                ? (isDarkMode
                    ? Colors.grey.shade800
                    : AppColors.lightGrey.withValues(alpha: 0.3))
                : AppColors.containerColor.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Icon(
        _getNotificationIcon(),
        size: 20,
        color:
            notification.isSeen
                ? (isDarkMode ? Colors.white : theme.textTheme.bodySmall?.color)
                : AppColors.containerColor,
      ),
    );
  }

  /// Builds unread indicator
  Widget _buildUnreadIndicator() {
    return Container(
      width: 8,
      height: 8,
      decoration: BoxDecoration(
        color: AppColors.containerColor,
        shape: BoxShape.circle,
      ),
    );
  }

  /// Gets appropriate icon based on notification type
  IconData _getNotificationIcon() {
    final title = notification.title.toLowerCase();

    if (title.contains('attendance')) {
      return Icons.access_time;
    } else if (title.contains('leave')) {
      return Icons.event_available;
    } else if (title.contains('salary')) {
      return Icons.account_balance_wallet;
    } else if (title.contains('meeting')) {
      return Icons.event;
    } else if (title.contains('holiday')) {
      return Icons.celebration;
    } else {
      return Icons.notifications;
    }
  }
}
