import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:flutter_quick_nav/flutter_quick_nav.dart';
import 'package:on_hrm/core/providers/leave/leave_provider.dart';
import 'package:on_hrm/core/providers/users/users_provider.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/common_widgets/app_button.dart';
import 'package:on_hrm/core/common_widgets/background_image.dart';
import 'package:on_hrm/core/common_widgets/professional_header.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/page/bottom_nav/view/bottom_navigation_bar.dart';
import 'package:on_hrm/page/leave_request/widget/attachment_widget.dart';
import 'package:on_hrm/page/leave_request/widget/reason_widget.dart';
import 'package:on_hrm/page/leave_request/widget/select_date.dart';
import 'package:on_hrm/page/leave_request/widget/leave_request_radio_button.dart';
import 'package:on_hrm/page/leave_request/widget/substitute_widget.dart';
import 'package:on_hrm/page/leave_request/widget/total_leave_info.dart';
import 'package:shimmer/shimmer.dart';

class LeaveRequest extends StatelessWidget {
  const LeaveRequest({super.key});

  @override
  Widget build(BuildContext context) {
    return Stack(
      children: [
        BackgroundImage(),
        Scaffold(
          backgroundColor: Colors.transparent,
          body: SafeArea(
            child: RefreshIndicator(
              onRefresh: () async {
                final leaveProvider = Provider.of<LeaveProvider>(
                  context,
                  listen: false,
                );
                final usersProvider = Provider.of<UsersProvider>(
                  context,
                  listen: false,
                );
                await Future.wait([
                  leaveProvider.refreshLeaveData(),
                  usersProvider.refreshUsers(),
                ]);
              },
              child: SingleChildScrollView(
                physics: const AlwaysScrollableScrollPhysics(),
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 20),
                  child: Consumer<LeaveProvider>(
                    builder: (context, leaveProvider, child) {
                      final leaveInfoLog =
                          leaveProvider.leaveData
                              ?.map(
                                (datum) => LeaveInfo(
                                  count: datum.remainingDays ?? 0,
                                  leaveSubTitle: datum.type ?? "unknown".tr(),
                                  assignsDays: datum.assignsDays ?? 0,
                                ),
                              )
                              .toList() ??
                          [];

                      return Column(
                        children: [
                          SizedBox(height: 20),
                          ProfessionalHeader(title: 'leave_request'.tr()),
                          SizedBox(height: 20),
                          if (leaveProvider.isLoading)
                            Column(
                              children: [
                                _buildIndividualShimmer(context, height: 180),
                                SizedBox(height: 16),
                                _buildIndividualShimmer(context, height: 100),
                                SizedBox(height: 24),
                                _buildIndividualShimmer(context, height: 140),
                                SizedBox(height: 24),
                                _buildIndividualShimmer(context, height: 120),
                                SizedBox(height: 16),
                                _buildIndividualShimmer(context, height: 100),
                                SizedBox(height: 24),
                                _buildIndividualShimmer(context, height: 120),
                                SizedBox(height: 32),
                                _buildIndividualShimmer(context, height: 70),
                                SizedBox(height: 12),
                              ],
                            )
                          else if (leaveProvider.errorMessage != null)
                            Builder(
                              builder: (context) {
                                final theme = Theme.of(context);
                                final isDarkMode =
                                    theme.brightness == Brightness.dark;
                                return Padding(
                                  padding: const EdgeInsets.all(20),
                                  child: Column(
                                    children: [
                                      Text(
                                        leaveProvider.errorMessage!,
                                        style: TextStyle(
                                          color:
                                              isDarkMode
                                                  ? Colors.red[300]
                                                  : Colors.red,
                                        ),
                                        textAlign: TextAlign.center,
                                      ),
                                      SizedBox(height: 10),
                                      AppButton(
                                        title: 'retry'.tr(),
                                        textColor: Colors.white,
                                        backgroundColor: AppColors.blue,
                                        borderRadius: 8,
                                        onTap:
                                            () =>
                                                leaveProvider
                                                    .refreshLeaveData(),
                                      ),
                                    ],
                                  ),
                                );
                              },
                            )
                          else
                            TotalLeaveWidget(
                              title: "total_leave".tr(),
                              leaveInfoLog: leaveInfoLog,
                            ),

                          SizedBox(height: 16),

                          // Leave Request Type (Required)
                          LeaveRequestRadioButton(),
                          SizedBox(height: 24),

                          // Select Date (Required)
                          SelectDate(),
                          SizedBox(height: 24),

                          // Reason (Required)
                          ReasonWidget(),

                          SizedBox(height: 16),

                          // Substitute (Optional)
                          SubstituteWidget(),
                          SizedBox(height: 24),

                          // Attachment (Optional)
                          AttachmentWidget(),
                          SizedBox(height: 32),

                          // Show submission error if any
                          if (leaveProvider.submissionError != null)
                            Builder(
                              builder: (context) {
                                final theme = Theme.of(context);
                                final isDarkMode =
                                    theme.brightness == Brightness.dark;
                                final errorColor =
                                    isDarkMode
                                        ? Colors.red[300]!
                                        : AppColors.errorColor;
                                return Padding(
                                  padding: const EdgeInsets.only(bottom: 16),
                                  child: Container(
                                    padding: const EdgeInsets.all(12),
                                    decoration: BoxDecoration(
                                      color: errorColor.withValues(
                                        alpha: isDarkMode ? 0.2 : 0.1,
                                      ),
                                      borderRadius: BorderRadius.circular(8),
                                      border: Border.all(
                                        color: errorColor.withValues(
                                          alpha: isDarkMode ? 0.5 : 0.3,
                                        ),
                                        width: 1,
                                      ),
                                    ),
                                    child: Row(
                                      children: [
                                        Icon(
                                          Icons.error_outline,
                                          color: errorColor,
                                          size: 20,
                                        ),
                                        const SizedBox(width: 8),
                                        Expanded(
                                          child: Text(
                                            leaveProvider.submissionError!,
                                            style: TextStyle(
                                              color: errorColor,
                                              fontSize: 14,
                                            ),
                                          ),
                                        ),
                                        IconButton(
                                          icon: Icon(
                                            Icons.close,
                                            color: errorColor,
                                            size: 18,
                                          ),
                                          onPressed: () {
                                            leaveProvider
                                                .clearSubmissionError();
                                          },
                                        ),
                                      ],
                                    ),
                                  ),
                                );
                              },
                            ),

                          // Submit Button
                          AppButton(
                            title:
                                leaveProvider.isSubmitting
                                    ? 'submitting'.tr()
                                    : 'submit_now'.tr(),
                            textColor: Colors.white,
                            backgroundColor:
                                leaveProvider.isSubmitting
                                    ? AppColors.grey
                                    : AppColors.blue,
                            borderRadius: 8,
                            onTap:
                                leaveProvider.isSubmitting
                                    ? null
                                    : () =>
                                        _handleSubmit(context, leaveProvider),
                          ),
                          SizedBox(height: 12),
                        ],
                      );
                    },
                  ),
                ),
              ),
            ),
          ),
        ),
      ],
    );
  }

  /// Builds individual shimmer for each widget
  Widget _buildIndividualShimmer(BuildContext context, {double height = 150}) {
    // Calculate content height, ensuring it's always positive
    final double contentHeight = (height - 60).clamp(20, double.infinity);
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Shimmer.fromColors(
      baseColor: isDarkMode ? Colors.grey[800]! : Colors.grey[300]!,
      highlightColor: isDarkMode ? Colors.grey[600]! : Colors.grey[100]!,
      child: Container(
        width: double.infinity,
        height: height,
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: isDarkMode ? theme.cardColor : Colors.white,
          borderRadius: BorderRadius.circular(12),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: isDarkMode ? 0.3 : 0.05),
              blurRadius: 10,
              offset: const Offset(0, 4),
            ),
          ],
        ),
        child: SingleChildScrollView(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.max,
            children: [
              // Title shimmer
              Container(
                width: 120,
                height: 16,
                decoration: BoxDecoration(
                  color: isDarkMode ? Colors.grey[700] : Colors.white,
                  borderRadius: BorderRadius.circular(4),
                ),
              ),
              const SizedBox(height: 12),
              // Content shimmer - safe calculated height
              Container(
                width: double.infinity,
                height: contentHeight,
                decoration: BoxDecoration(
                  color: isDarkMode ? Colors.grey[700] : Colors.white,
                  borderRadius: BorderRadius.circular(8),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  /// Handles leave request submission with proper validation
  Future<void> _handleSubmit(
    BuildContext context,
    LeaveProvider leaveProvider,
  ) async {
    // Validate required fields
    final validationResult = _validateRequiredFields(leaveProvider);
    if (validationResult != null) {
      _showErrorDialog(context, 'validation_error'.tr(), validationResult);
      return;
    }

    // Get substitute ID from UsersProvider (optional)
    final usersProvider = Provider.of<UsersProvider>(context, listen: false);
    final substituteId = usersProvider.selectedSubstituteId;

    // Get dates from provider
    final startDate = leaveProvider.leaveFrom;
    final endDate = leaveProvider.leaveTo;
    final reason = leaveProvider.reason;
    final attachmentPath = leaveProvider.attachmentPath;

    // Show confirmation dialog
    final confirmed = await _showConfirmationDialog(
      context,
      leaveProvider.selectedLeaveTypeName ?? 'leave'.tr(),
      startDate ?? 'not_selected'.tr(),
      endDate ?? 'not_selected'.tr(),
      usersProvider.selectedSubstitute?.displayName,
      reason,
      attachmentPath != null,
    );

    if (!confirmed) return;

    // Submit leave request
    final success = await leaveProvider.submitLeaveRequest(
      startDate: startDate ?? '',
      endDate: endDate ?? '',
      substituteId: substituteId,
      reason: reason,
      attachmentPath: attachmentPath,
    );

    if (success && context.mounted) {
      _showSuccessDialog(context);
    }
  }

  /// Validates required fields with detailed error messages
  String? _validateRequiredFields(LeaveProvider leaveProvider) {
    if (leaveProvider.selectedLeaveTypeId == null) {
      return 'please_select_leave_type'.tr();
    }

    if (leaveProvider.leaveFrom == null) {
      return 'please_select_start_date'.tr();
    }

    if (leaveProvider.leaveTo == null) {
      return 'please_select_end_date'.tr();
    }

    // Validate date logic
    if (leaveProvider.leaveFrom != null && leaveProvider.leaveTo != null) {
      final fromDate = DateTime.tryParse(leaveProvider.leaveFrom!);
      final toDate = DateTime.tryParse(leaveProvider.leaveTo!);

      if (fromDate != null && toDate != null) {
        if (toDate.isBefore(fromDate)) {
          return 'end_date_before_start_date'.tr();
        }

        final difference = toDate.difference(fromDate).inDays;
        if (difference > 365) {
          return 'leave_duration_exceeded'.tr();
        }
      }
    }

    if (leaveProvider.reason == null || leaveProvider.reason!.trim().isEmpty) {
      return 'please_provide_reason'.tr();
    }

    if (leaveProvider.reason!.trim().length < 10) {
      return 'please_provide_detailed_reason'.tr();
    }

    return null; // All validations passed
  }

  /// Shows professional error dialog
  Future<void> _showErrorDialog(
    BuildContext context,
    String title,
    String message,
  ) async {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;
    final errorColor = isDarkMode ? Colors.red[300]! : Colors.red;

    return showDialog(
      context: context,
      barrierDismissible: true,
      builder:
          (context) => Dialog(
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(16),
            ),
            elevation: 8,
            backgroundColor: isDarkMode ? theme.cardColor : Colors.white,
            child: Container(
              padding: const EdgeInsets.all(24),
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(16),
                color: isDarkMode ? theme.cardColor : Colors.white,
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  // Error Icon with Animation
                  Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: errorColor.withValues(
                        alpha: isDarkMode ? 0.2 : 0.1,
                      ),
                      shape: BoxShape.circle,
                    ),
                    child: Icon(
                      Icons.error_outline_rounded,
                      size: 48,
                      color: errorColor,
                    ),
                  ),

                  const SizedBox(height: 20),

                  // Title
                  Text(
                    title,
                    style: TextStyle(
                      fontSize: 20,
                      fontWeight: FontWeight.w700,
                      color: theme.textTheme.titleLarge?.color,
                    ),
                    textAlign: TextAlign.center,
                  ),

                  const SizedBox(height: 12),

                  // Message
                  Text(
                    message,
                    style: TextStyle(
                      fontSize: 14,
                      color: theme.textTheme.bodyMedium?.color?.withValues(
                        alpha: 0.8,
                      ),
                      height: 1.4,
                    ),
                    textAlign: TextAlign.center,
                  ),

                  const SizedBox(height: 24),

                  // Action Button
                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton(
                      onPressed: () => Navigator.pop(context),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: errorColor,
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(vertical: 14),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(8),
                        ),
                        elevation: 2,
                      ),
                      child: Text(
                        'got_it'.tr(),
                        style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
    );
  }

  /// Shows confirmation dialog
  Future<bool> _showConfirmationDialog(
    BuildContext context,
    String leaveType,
    String startDate,
    String endDate,
    String? substituteName,
    String? reason,
    bool hasAttachment,
  ) async {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    final result = await showDialog<bool>(
      context: context,
      builder:
          (context) => AlertDialog(
            backgroundColor: isDarkMode ? theme.cardColor : Colors.white,
            title: Text(
              'confirm_leave_request'.tr(),
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.w600,
                color: theme.textTheme.titleLarge?.color,
              ),
            ),
            content: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'please_review_leave_request'.tr(),
                  style: TextStyle(color: theme.textTheme.bodyMedium?.color),
                ),
                const SizedBox(height: 16),
                _buildInfoRow(context, 'leave_type'.tr(), leaveType),
                _buildInfoRow(context, 'from'.tr(), startDate),
                _buildInfoRow(context, 'to'.tr(), endDate),
                _buildInfoRow(
                  context,
                  'reason'.tr(),
                  reason ?? 'not_provided'.tr(),
                ),
                if (substituteName != null)
                  _buildInfoRow(context, 'substitute'.tr(), substituteName),
                if (hasAttachment)
                  _buildInfoRow(context, 'attachment'.tr(), 'included'.tr()),
                const SizedBox(height: 8),
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: AppColors.blue.withValues(
                      alpha: isDarkMode ? 0.2 : 0.05,
                    ),
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(
                      color: AppColors.blue.withValues(
                        alpha: isDarkMode ? 0.5 : 0.2,
                      ),
                      width: 1,
                    ),
                  ),
                  child: Row(
                    children: [
                      Icon(Icons.info_outline, size: 16, color: AppColors.blue),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          'request_sent_to_manager'.tr(),
                          style: TextStyle(
                            fontSize: 12,
                            color: AppColors.blue,
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(context, false),
                child: Text(
                  'cancel'.tr(),
                  style: TextStyle(color: theme.textTheme.bodyLarge?.color),
                ),
              ),
              ElevatedButton(
                onPressed: () => Navigator.pop(context, true),
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppColors.blue,
                  foregroundColor: Colors.white,
                ),
                child: Text('confirm'.tr()),
              ),
            ],
          ),
    );

    return result ?? false;
  }

  /// Shows professional success dialog and navigates back
  Future<void> _showSuccessDialog(BuildContext context) async {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;
    final successColor = isDarkMode ? Colors.green[300]! : Colors.green;

    return showDialog(
      context: context,
      barrierDismissible: false,
      builder:
          (context) => Dialog(
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(16),
            ),
            elevation: 8,
            backgroundColor: isDarkMode ? theme.cardColor : Colors.white,
            child: Container(
              padding: const EdgeInsets.all(24),
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(16),
                color: isDarkMode ? theme.cardColor : Colors.white,
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  // Success Icon with Animation
                  Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: successColor.withValues(
                        alpha: isDarkMode ? 0.2 : 0.1,
                      ),
                      shape: BoxShape.circle,
                    ),
                    child: Icon(
                      Icons.check_circle_outline_rounded,
                      size: 48,
                      color: successColor,
                    ),
                  ),

                  const SizedBox(height: 20),

                  // Title
                  Text(
                    'request_submitted'.tr(),
                    style: TextStyle(
                      fontSize: 20,
                      fontWeight: FontWeight.w700,
                      color: theme.textTheme.titleLarge?.color,
                    ),
                    textAlign: TextAlign.center,
                  ),

                  const SizedBox(height: 12),

                  // Message
                  Text(
                    'leave_request_submitted_successfully'.tr(),
                    style: TextStyle(
                      fontSize: 14,
                      color: theme.textTheme.bodyMedium?.color?.withValues(
                        alpha: 0.8,
                      ),
                      height: 1.4,
                    ),
                    textAlign: TextAlign.center,
                  ),

                  const SizedBox(height: 16),

                  // Info Box
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: AppColors.blue.withValues(
                        alpha: isDarkMode ? 0.2 : 0.05,
                      ),
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(
                        color: AppColors.blue.withValues(
                          alpha: isDarkMode ? 0.5 : 0.2,
                        ),
                        width: 1,
                      ),
                    ),
                    child: Row(
                      children: [
                        Icon(
                          Icons.info_outline,
                          size: 16,
                          color: AppColors.blue,
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            'notification_when_reviewed'.tr(),
                            style: TextStyle(
                              fontSize: 12,
                              color: AppColors.blue,
                              fontWeight: FontWeight.w500,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),

                  const SizedBox(height: 24),

                  // Action Button
                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton(
                      onPressed: () {
                        // Clear substitute selection from UsersProvider
                        final usersProvider = Provider.of<UsersProvider>(
                          context,
                          listen: false,
                        );
                        usersProvider.clearSelectedSubstitute();

                        Navigator.pop(context); // Close dialog
                        FlutterQuickNav.pushAndRemoveUntil(
                          context,
                          const CustomBottomNavigationBar(),
                        );
                      },
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppColors.blue,
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(vertical: 14),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(8),
                        ),
                        elevation: 2,
                      ),
                      child: Text(
                        'return_to_dashboard'.tr(),
                        style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
    );
  }

  /// Builds info row for confirmation dialog
  Widget _buildInfoRow(BuildContext context, String label, String value) {
    final theme = Theme.of(context);
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        children: [
          SizedBox(
            width: 90,
            child: Text(
              label,
              style: TextStyle(
                fontWeight: FontWeight.w600,
                fontSize: 14,
                color: theme.textTheme.titleMedium?.color,
              ),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: TextStyle(
                fontSize: 14,
                color: theme.textTheme.bodyMedium?.color,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
