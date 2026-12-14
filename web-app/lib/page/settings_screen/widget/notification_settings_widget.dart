import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/providers/notification_settings/notification_settings_provider.dart';
import 'package:on_hrm/core/providers/notification_settings/push_category_provider.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:easy_localization/easy_localization.dart';

class NotificationSettingsWidget extends StatefulWidget {
  const NotificationSettingsWidget({super.key});

  @override
  State<NotificationSettingsWidget> createState() =>
      _NotificationSettingsWidgetState();
}

class _NotificationSettingsWidgetState extends State<NotificationSettingsWidget>
    with SingleTickerProviderStateMixin {
  late AnimationController _animationController;
  late List<Animation<double>> _itemAnimations;

  @override
  void initState() {
    super.initState();

    // Load the server-side push categories when the screen opens. Deferred to
    // after the first frame because it notifies listeners, and doing that
    // during build throws.
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) context.read<PushCategoryProvider>().load();
    });
    _animationController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 500),
    );

    // Create staggered animations for each notification option
    _itemAnimations = List.generate(3, (index) {
      return Tween<double>(begin: 0.0, end: 1.0).animate(
        CurvedAnimation(
          parent: _animationController,
          curve: Interval(
            index * 0.2,
            (index * 0.2) + 0.4,
            curve: Curves.easeOutCubic,
          ),
        ),
      );
    });

    // Start animations when widget is built
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _animationController.forward();
    });
  }

  @override
  void dispose() {
    _animationController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Consumer<NotificationSettingsProvider>(
      builder: (context, notificationSettings, _) {
        return AnimatedBuilder(
          animation: _animationController,
          builder: (context, child) {
            return Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _buildAnimatedItem(
                  animation: _itemAnimations[0],
                  child: _notificationOption(
                    context,
                    'Break Reminders',
                    'Notified at 15, 30, 60 minutes',
                    notificationSettings.breakRemindersEnabled,
                    (value) => notificationSettings.toggleBreakReminders(value),
                  ),
                ),
                const SizedBox(height: 22),
                _buildAnimatedItem(
                  animation: _itemAnimations[1],
                  child: _notificationOption(
                    context,
                    'Check-In Reminder',
                    'Reminder at shift start time',
                    notificationSettings.checkInReminderEnabled,
                    (value) =>
                        notificationSettings.toggleCheckInReminder(value),
                  ),
                ),
                const SizedBox(height: 22),
                _buildAnimatedItem(
                  animation: _itemAnimations[2],
                  child: _notificationOption(
                    context,
                    'Check-Out Reminder',
                    'Reminder at shift end time',
                    notificationSettings.checkOutReminderEnabled,
                    (value) =>
                        notificationSettings.toggleCheckOutReminder(value),
                  ),
                ),

                /*
                 * Push categories, below the local reminders.
                 *
                 * Separate section because they are a different kind of thing:
                 * everything above is an alarm this phone schedules for itself,
                 * everything below is something the SERVER decides to send. A
                 * user muting a category here stops the push at the source; the
                 * notification still appears in the in-app list, because muting
                 * a buzz is not the same as refusing the record.
                 */
                Consumer<PushCategoryProvider>(
                  builder: (context, push, _) {
                    if (push.isLoading && !push.isLoaded) {
                      return const Padding(
                        padding: EdgeInsets.only(top: 26),
                        child: Center(child: CircularProgressIndicator()),
                      );
                    }

                    if (!push.isLoaded) {
                      return const SizedBox.shrink();
                    }

                    return Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const SizedBox(height: 26),
                        Text(
                          'push_notifications'.tr(),
                          style: const TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          'push_notifications_hint'.tr(),
                          style: const TextStyle(
                            fontSize: 12.5,
                            color: AppColors.textSecondary,
                          ),
                        ),
                        const SizedBox(height: 18),
                        ...push.categories.entries.map(
                          (entry) => Padding(
                            padding: const EdgeInsets.only(bottom: 22),
                            child: _notificationOption(
                              context,
                              PushCategoryProvider.labels[entry.key] ??
                                  entry.key,
                              PushCategoryProvider.descriptions[entry.key] ??
                                  '',
                              entry.value,
                              (value) => push.toggle(entry.key, value),
                            ),
                          ),
                        ),
                      ],
                    );
                  },
                ),
              ],
            );
          },
        );
      },
    );
  }

  Widget _buildAnimatedItem({
    required Animation<double> animation,
    required Widget child,
  }) {
    return FadeTransition(
      opacity: animation,
      child: SlideTransition(
        position: Tween<Offset>(
          begin: const Offset(0, 0.15),
          end: Offset.zero,
        ).animate(
          CurvedAnimation(parent: animation, curve: Curves.easeOutCubic),
        ),
        child: child,
      ),
    );
  }

  Widget _notificationOption(
    BuildContext context,
    String title,
    String subtitle,
    bool isEnabled,
    Function(bool) onToggle,
  ) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Container(
      padding: const EdgeInsets.only(right: 20),
      decoration: BoxDecoration(borderRadius: BorderRadius.circular(8)),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w500,
                    color: theme.textTheme.bodyMedium?.color,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  subtitle,
                  style: TextStyle(
                    fontSize: 12,
                    color: theme.textTheme.bodySmall?.color?.withValues(
                      alpha: 0.7,
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: 12),
          GestureDetector(
            onTap: () => onToggle(!isEnabled),
            child: AnimatedContainer(
              height: 18,
              width: 35,
              padding: const EdgeInsets.all(1),
              alignment:
                  isEnabled ? Alignment.centerRight : Alignment.centerLeft,
              duration: const Duration(milliseconds: 300),
              curve: Curves.easeOut,
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(9),
                color:
                    isEnabled
                        ? const Color(0xFF7A63FF)
                        : (isDarkMode
                            ? Colors.grey.shade700
                            : const Color(0xFFD6E2EF)),
              ),
              child: Container(
                width: 16,
                height: 16,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: Colors.white,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
