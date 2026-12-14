import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/common_widgets/background_image.dart';
import 'package:on_hrm/core/common_widgets/professional_header.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/models/notification/notification_response.dart';
import 'package:on_hrm/core/responsive/adaptive_scaffold.dart';
import 'package:on_hrm/core/responsive/breakpoints.dart';

/// Professional notification details page
class NotificationDetails extends StatefulWidget {
  final NotificationItem notification;

  const NotificationDetails({super.key, required this.notification});

  @override
  State<NotificationDetails> createState() => _NotificationDetailsState();
}

class _NotificationDetailsState extends State<NotificationDetails>
    with TickerProviderStateMixin {
  late AnimationController _animationController;
  late Animation<double> _fadeAnimation;
  late Animation<Offset> _slideAnimation;

  @override
  void initState() {
    super.initState();
    _initializeAnimations();
  }

  @override
  void dispose() {
    _animationController.dispose();
    super.dispose();
  }

  /// Initialize animations
  void _initializeAnimations() {
    _animationController = AnimationController(
      duration: const Duration(milliseconds: 600),
      vsync: this,
    );

    _fadeAnimation = Tween<double>(begin: 0.0, end: 1.0).animate(
      CurvedAnimation(parent: _animationController, curve: Curves.easeOut),
    );

    _slideAnimation = Tween<Offset>(
      begin: const Offset(0, 0.3),
      end: Offset.zero,
    ).animate(
      CurvedAnimation(parent: _animationController, curve: Curves.easeOutCubic),
    );

    _animationController.forward();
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
            child: SlideTransition(
              position: _slideAnimation,
              child: FadeTransition(
                opacity: _fadeAnimation,
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(20, 20, 20, 0),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      // Professional Header
                      ProfessionalHeader(title: 'notification_details'.tr()),
                      const SizedBox(height: 24),

                      // Notification Card
                      Expanded(child: _buildNotificationCard()),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ),
      ],
    );
  }

  /// Builds the main notification card
  Widget _buildNotificationCard() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Title Section
        _buildTitleSection(),
        const SizedBox(height: 20),

        // Message Section
        _buildMessageSection(),
        const SizedBox(height: 24),

        // Metadata Section
        _buildMetadataSection(),
        const SizedBox(height: 32),
      ],
    );
  }

  /// Builds title section
  Widget _buildTitleSection() {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'title'.tr(),
          style: TextStyle(
            fontSize: 14,
            color: theme.textTheme.bodySmall?.color,
            fontWeight: FontWeight.w600,
          ),
        ),
        const SizedBox(height: 8),
        AppCard(
          child: Container(
            width: double.infinity,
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
            child: Text(
              widget.notification.title,
              style: TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.bold,
                color: theme.textTheme.titleLarge?.color,
                height: 1.3,
              ),
            ),
          ),
        ),
      ],
    );
  }

  /// Builds message section
  Widget _buildMessageSection() {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'message'.tr(),
          style: TextStyle(
            fontSize: 14,
            color: theme.textTheme.bodySmall?.color,
            fontWeight: FontWeight.w600,
          ),
        ),
        const SizedBox(height: 12),
        AppCard(
          child: Container(
            width: double.infinity,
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
            child: Text(
              widget.notification.message,
              style: TextStyle(
                fontSize: 14,
                color: theme.textTheme.bodyLarge?.color,
                height: 1.5,
              ),
            ),
          ),
        ),
      ],
    );
  }

  /// Builds metadata section
  Widget _buildMetadataSection() {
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
            _buildMetadataRow('created_at'.tr(), widget.notification.createdAt),
            const SizedBox(height: 12),
            _buildMetadataRow(
              'status'.tr(),
              widget.notification.isSeen ? 'read'.tr() : 'unread'.tr(),
            ),
          ],
        ),
      ),
    );
  }

  /// Builds individual metadata row
  Widget _buildMetadataRow(String label, String value) {
    final theme = Theme.of(context);

    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SizedBox(
          width: 100,
          child: Text(
            label,
            style: TextStyle(
              fontSize: 14,
              color: theme.textTheme.bodySmall?.color,
              fontWeight: FontWeight.w500,
            ),
          ),
        ),
        Expanded(
          child: Text(
            value,
            style: TextStyle(
              fontSize: 14,
              color: theme.textTheme.titleMedium?.color,
              fontWeight: FontWeight.w600,
            ),
          ),
        ),
      ],
    );
  }
}
