// ignore_for_file: unused_element

import 'package:easy_localization/easy_localization.dart';
import 'package:flutter/material.dart';
import 'package:on_hrm/core/common_widgets/background_image.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/models/offline/offline_attendance_record.dart';
import 'package:on_hrm/core/models/offline/offline_break_record.dart';
import 'package:on_hrm/core/providers/offline/offline_mode_provider.dart';
import 'package:on_hrm/core/providers/offline/offline_break_provider.dart';
import 'package:on_hrm/core/providers/home/home_provider.dart';
import 'package:on_hrm/core/services/gps_spoofing_detection_service.dart';
import 'package:on_hrm/core/services/location_service.dart';
import 'package:on_hrm/core/widgets/fake_gps_dialog.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/responsive/adaptive_scaffold.dart';
import 'package:on_hrm/core/responsive/breakpoints.dart';

class OfflineAttendanceScreen extends StatefulWidget {
  const OfflineAttendanceScreen({super.key});

  @override
  State<OfflineAttendanceScreen> createState() =>
      _OfflineAttendanceScreenState();
}

class _OfflineAttendanceScreenState extends State<OfflineAttendanceScreen> {
  final TextEditingController _noteController = TextEditingController();
  bool _isProcessingCheckIn = false;
  bool _isProcessingCheckOut = false;
  bool _isProcessingBreakIn = false;
  bool _isProcessingBreakEnd = false;
  bool _showStatusMessage = false;

  @override
  void dispose() {
    _noteController.dispose();
    super.dispose();
  }

  // Show status message and keep it visible
  void _showStatus() {
    if (mounted) {
      setState(() {
        _showStatusMessage = true;
      });
    }
  }

  // Helper method to determine current attendance/break state
  Map<String, dynamic> _getCurrentState(
    List<OfflineAttendanceRecord> pendingAttendanceRecords,
    List<OfflineBreakRecord> pendingBreakRecords,
    bool isOnlineCheckedIn,
  ) {
    // Only consider PENDING (unsynced) records
    // Synced records are already reflected in the online system status
    final pendingAttendance = [...pendingAttendanceRecords]
      ..sort((a, b) => b.createdAt.compareTo(a.createdAt));
    final pendingBreaks = [...pendingBreakRecords]
      ..sort((a, b) => b.createdAt.compareTo(a.createdAt));

    // Get most recent PENDING attendance action
    final lastPendingAttendance = pendingAttendance.isNotEmpty ? pendingAttendance.first : null;

    // Determine check-in status for display purposes only
    // - If there's a pending offline record, use it (it's more recent than online status)
    // - Otherwise, use the online check-in status
    bool isCheckedIn;
    bool isCheckedOut;

    if (lastPendingAttendance != null) {
      // There's a pending offline record that hasn't been synced yet
      isCheckedIn = lastPendingAttendance.action == OfflineAttendanceAction.checkIn;
      isCheckedOut = lastPendingAttendance.action == OfflineAttendanceAction.checkOut;
    } else {
      // No pending offline records, use online check-in status
      isCheckedIn = isOnlineCheckedIn;
      isCheckedOut = !isOnlineCheckedIn;
    }

    // Get most recent PENDING break action for display purposes only
    final lastPendingBreak = pendingBreaks.isNotEmpty ? pendingBreaks.first : null;
    final isOnBreak = lastPendingBreak?.action == OfflineBreakAction.breakIn;
    final isBreakEnded =
        lastPendingBreak?.action == OfflineBreakAction.breakEnd || lastPendingBreak == null;

    // ALWAYS enable all buttons - let the employee decide which action to take
    // Determine status message - prioritize break status
    String statusMessage;
    if (isOnBreak) {
      statusMessage = 'You are on break';
    } else if (isCheckedIn) {
      statusMessage = 'You are checked in';
    } else {
      statusMessage = 'You are checked out';
    }

    return {
      'isCheckedIn': isCheckedIn,
      'isCheckedOut': isCheckedOut,
      'isOnBreak': isOnBreak,
      'isBreakEnded': isBreakEnded,
      'canCheckIn': true,  // Always enabled
      'canCheckOut': true, // Always enabled
      'canStartBreak': true, // Always enabled
      'canEndBreak': true,   // Always enabled
      'statusMessage': statusMessage,
    };
  }

  Future<void> _handleOfflineAction(OfflineAttendanceAction action) async {
    final offlineProvider = context.read<OfflineModeProvider>();
    final bool isCheckIn = action == OfflineAttendanceAction.checkIn;

    // Validate that note/reason is provided
    final note = _noteController.text.trim();
    if (note.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('offline_mode_note_required'.tr()),
          behavior: SnackBarBehavior.floating,
          backgroundColor: AppColors.errorColor,
        ),
      );
      return;
    }

    if (note.length < 5) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('offline_mode_note_min_length'.tr()),
          behavior: SnackBarBehavior.floating,
          backgroundColor: AppColors.errorColor,
        ),
      );
      return;
    }

    // Start the 2-second minimum loading timer
    final minimumLoadingTimer = Future.delayed(const Duration(seconds: 2));

    setState(() {
      if (isCheckIn) {
        _isProcessingCheckIn = true;
      } else {
        _isProcessingCheckOut = true;
      }
    });

    try {
      // Show loading dialog
      if (!mounted) return;
      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (context) => const Center(
          child: Card(
            child: Padding(
              padding: EdgeInsets.all(24.0),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  CircularProgressIndicator(),
                  SizedBox(height: 16),
                  Text('Getting your location...'),
                ],
              ),
            ),
          ),
        ),
      );

      // Perform GPS detection with retry mechanism
      final gpsDetectionResult =
          await GpsSpoofingDetectionService.performRealTimeDetection();

      // Dismiss loading dialog
      if (!mounted) return;
      Navigator.of(context).pop();

      // Handle fake GPS detection
      if (gpsDetectionResult.isFake) {
        if (!mounted) return;
        await FakeGpsDialog.show(context, reason: gpsDetectionResult.reason);
        return;
      }

      // Handle different error types
      if (gpsDetectionResult.hasError) {
        if (!mounted) return;
        
        if (gpsDetectionResult.isPermissionError) {
          // Permission denied
          await _showLocationPermissionDialog();
          return;
        } else if (gpsDetectionResult.isServiceDisabled) {
          // Location service disabled
          await _showLocationServiceDisabledDialog();
          return;
        } else if (gpsDetectionResult.isTimeout) {
          // Timeout - offer retry
          final shouldRetry = await _showLocationTimeoutDialog();
          if (shouldRetry == true) {
            // Retry the action
            await _handleOfflineAction(action);
          }
          return;
        } else {
          // Generic error
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text('offline_mode_location_unavailable'.tr()),
              behavior: SnackBarBehavior.floating,
              backgroundColor: AppColors.errorColor,
            ),
          );
          return;
        }
      }

      // Extract coordinates
      double? latitude;
      double? longitude;

      if (gpsDetectionResult.position != null) {
        latitude = gpsDetectionResult.position!.latitude;
        longitude = gpsDetectionResult.position!.longitude;
      }

      // Final validation
      if (latitude == null || longitude == null) {
        if (!mounted) return;
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('offline_mode_location_unavailable'.tr()),
            behavior: SnackBarBehavior.floating,
            backgroundColor: AppColors.errorColor,
          ),
        );
        return;
      }

      // Note is already validated at the start of this method
      final note = _noteController.text.trim();

      await offlineProvider.saveOfflineAttendance(
        action: action,
        latitude: latitude,
        longitude: longitude,
        reason: note,
      );

      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            isCheckIn
                ? 'offline_mode_checkin_saved'.tr()
                : 'offline_mode_checkout_saved'.tr(),
          ),
          behavior: SnackBarBehavior.floating,
          backgroundColor: AppColors.containerColor,
        ),
      );

      _noteController.clear();

      // Show status message and keep it visible
      _showStatus();
    } catch (error) {
      // Dismiss loading dialog if still showing
      if (mounted && Navigator.of(context).canPop()) {
        Navigator.of(context).pop();
      }
      
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('offline_mode_save_failed'.tr()),
          behavior: SnackBarBehavior.floating,
          backgroundColor: AppColors.errorColor,
        ),
      );
    } finally {
      // Ensure minimum 2-second loading time before hiding indicator
      await minimumLoadingTimer;

      if (mounted) {
        setState(() {
          if (isCheckIn) {
            _isProcessingCheckIn = false;
          } else {
            _isProcessingCheckOut = false;
          }
        });
      }
    }
  }

  Future<void> _handleOfflineBreak(OfflineBreakAction action) async {
    final offlineBreakProvider = context.read<OfflineBreakProvider>();
    final bool isBreakIn = action == OfflineBreakAction.breakIn;

    // Get remark from note field (optional for breaks)
    final remark = _noteController.text.trim();

    // Start the 2-second minimum loading timer
    final minimumLoadingTimer = Future.delayed(const Duration(seconds: 2));

    setState(() {
      if (isBreakIn) {
        _isProcessingBreakIn = true;
      } else {
        _isProcessingBreakEnd = true;
      }
    });

    try {
      // Save offline break (NO GPS NEEDED!)
      await offlineBreakProvider.saveOfflineBreak(
        action: action,
        remark: remark.isEmpty ? null : remark,
      );

      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            isBreakIn
                ? 'Break start saved offline'
                : 'Break end saved offline',
          ),
          behavior: SnackBarBehavior.floating,
          backgroundColor: AppColors.containerColor,
        ),
      );

      _noteController.clear();

      // Show status message and keep it visible
      _showStatus();
    } catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: const Text('Failed to save break offline'),
          behavior: SnackBarBehavior.floating,
          backgroundColor: AppColors.errorColor,
        ),
      );
    } finally {
      // Ensure minimum 2-second loading time before hiding indicator
      await minimumLoadingTimer;

      if (mounted) {
        setState(() {
          if (isBreakIn) {
            _isProcessingBreakIn = false;
          } else {
            _isProcessingBreakEnd = false;
          }
        });
      }
    }
  }

  Future<void> _showLocationPermissionDialog() async {
    return showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text('location_permission_required'.tr()),
        content: Text(
          'Please grant location permission to record attendance. This is required to verify your location.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: Text('cancel'.tr()),
          ),
          TextButton(
            onPressed: () async {
              Navigator.pop(context);
              await LocationService.openLocationSettings();
            },
            child: Text('open_settings'.tr()),
          ),
        ],
      ),
    );
  }

  Future<void> _showLocationServiceDisabledDialog() async {
    return showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Location Service Disabled'),
        content: const Text(
          'Please enable location services in your device settings to record attendance.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: Text('cancel'.tr()),
          ),
          TextButton(
            onPressed: () async {
              Navigator.pop(context);
              await LocationService.openLocationSettings();
            },
            child: const Text('Open Settings'),
          ),
        ],
      ),
    );
  }

  Future<bool?> _showLocationTimeoutDialog() async {
    return showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Location Timeout'),
        content: const Text(
          'We couldn\'t get your location. This might be due to:\n\n'
          '• Weak GPS signal\n'
          '• Being indoors\n'
          '• GPS not initialized yet\n\n'
          'Please try again or move to a location with better GPS signal.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: Text('cancel'.tr()),
          ),
          TextButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Retry'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;
    final dateFormatter = DateFormat('MMM d, yyyy • h:mm a');

    return Stack(
      children: [
        const BackgroundImage(),
        AdaptiveScaffold(
      contentWidth: ContentWidth.fill,
          backgroundColor: Colors.transparent,
          body: SafeArea(
            child: Consumer3<OfflineModeProvider, OfflineBreakProvider, HomeProvider>(
              builder: (context, offlineProvider, breakProvider, homeProvider, child) {
                final pending = offlineProvider.pendingRecords;
                final synced = offlineProvider.syncedRecords;
                final pendingBreaks = breakProvider.pendingRecords;
                final syncedBreaks = breakProvider.syncedRecords;

                // Check if user is checked in from online system
                // Use both isCurrentlyWorking AND check if checkInInfo has a checkInTime
                final isOnlineCheckedIn = homeProvider.isCurrentlyWorking ||
                    (homeProvider.checkInInfo?.checkInTime != null &&
                     homeProvider.checkInInfo?.checkInTime?.isNotEmpty == true);

                // Calculate current state to determine which buttons to enable
                // Only pass PENDING records - synced records are already in online status
                final currentState =
                    _getCurrentState(pending, pendingBreaks, isOnlineCheckedIn);

                return RefreshIndicator(
                  onRefresh: () async {
                    if (offlineProvider.isOnline) {
                      await Future.wait([
                        offlineProvider.syncPendingRecords(),
                        breakProvider.syncPendingRecords(),
                      ]);
                    }
                  },
                  child: SingleChildScrollView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    padding: const EdgeInsets.symmetric(
                      horizontal: 20,
                      vertical: 24,
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        // // Enhanced Header Section
                        // _buildHeader(
                        //   context,
                        //   theme,
                        //   isDarkMode,
                        //   offlineProvider,
                        // ),
                        // const SizedBox(height: 28),
                        // Enhanced Action Card
                        _buildActionCard(
                          context,
                          theme,
                          isDarkMode,
                          offlineProvider,
                          breakProvider,
                          currentState,
                        ),
                        const SizedBox(height: 28),
                        // Pending Records Section
                        _buildSectionHeader(
                          context,
                          theme,
                          'offline_mode_pending_header'.tr(),
                          pending.length,
                          AppColors.pendingTextColor,
                        ),
                        const SizedBox(height: 16),
                        if (pending.isEmpty)
                          _buildEmptyState(
                            context,
                            icon: Icons.pending_actions_rounded,
                            message: 'offline_mode_no_pending'.tr(),
                            color: AppColors.pendingTextColor,
                          )
                        else
                          ListView.separated(
                            shrinkWrap: true,
                            physics: const NeverScrollableScrollPhysics(),
                            itemBuilder: (context, index) {
                              final record = pending[index];
                              return _OfflineRecordTile(
                                record: record,
                                dateFormatter: dateFormatter,
                                isPending: true,
                              );
                            },
                            separatorBuilder:
                                (context, index) => const SizedBox(height: 12),
                            itemCount: pending.length,
                          ),
                        const SizedBox(height: 28),
                        // Pending Break Records Section
                        _buildSectionHeader(
                          context,
                          theme,
                          'Pending Breaks',
                          pendingBreaks.length,
                          AppColors.pendingTextColor,
                        ),
                        const SizedBox(height: 16),
                        if (pendingBreaks.isEmpty)
                          _buildEmptyState(
                            context,
                            icon: Icons.coffee_outlined,
                            message: 'No pending break records',
                            color: AppColors.pendingTextColor,
                          )
                        else
                          ListView.separated(
                            shrinkWrap: true,
                            physics: const NeverScrollableScrollPhysics(),
                            itemBuilder: (context, index) {
                              final record = pendingBreaks[index];
                              return _OfflineBreakRecordTile(
                                record: record,
                                dateFormatter: dateFormatter,
                                isPending: true,
                              );
                            },
                            separatorBuilder:
                                (context, index) => const SizedBox(height: 12),
                            itemCount: pendingBreaks.length,
                          ),
                        const SizedBox(height: 28),
                        // Synced Attendance Records Section
                        _buildSectionHeader(
                          context,
                          theme,
                          'offline_mode_recently_synced_header'.tr(),
                          synced.length,
                          AppColors.approvedTextColor,
                        ),
                        const SizedBox(height: 16),
                        if (synced.isEmpty)
                          _buildEmptyState(
                            context,
                            icon: Icons.cloud_done_rounded,
                            message: 'offline_mode_no_synced'.tr(),
                            color: AppColors.approvedTextColor,
                          )
                        else
                          ListView.separated(
                            shrinkWrap: true,
                            physics: const NeverScrollableScrollPhysics(),
                            itemBuilder: (context, index) {
                              final record = synced[index];
                              return _OfflineRecordTile(
                                record: record,
                                dateFormatter: dateFormatter,
                                isPending: false,
                              );
                            },
                            separatorBuilder:
                                (context, index) => const SizedBox(height: 12),
                            itemCount: synced.length,
                          ),
                        const SizedBox(height: 32),

                        // Synced Break Records Section
                        _buildSectionHeader(
                          context,
                          theme,
                          'Synced Breaks',
                          syncedBreaks.length,
                          AppColors.approvedTextColor,
                        ),
                        const SizedBox(height: 16),
                        if (syncedBreaks.isEmpty)
                          _buildEmptyState(
                            context,
                            icon: Icons.coffee_outlined,
                            message: 'No synced break records',
                            color: AppColors.approvedTextColor,
                          )
                        else
                          ListView.separated(
                            shrinkWrap: true,
                            physics: const NeverScrollableScrollPhysics(),
                            itemBuilder: (context, index) {
                              final record = syncedBreaks[index];
                              return _OfflineBreakRecordTile(
                                record: record,
                                dateFormatter: dateFormatter,
                                isPending: false,
                              );
                            },
                            separatorBuilder:
                                (context, index) => const SizedBox(height: 12),
                            itemCount: syncedBreaks.length,
                          ),
                        const SizedBox(height: 80),
                      ],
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

  Widget _buildHeader(
    BuildContext context,
    ThemeData theme,
    bool isDarkMode,
    OfflineModeProvider offlineProvider,
  ) {
    return AppCard(
      padding: const EdgeInsets.all(20),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              gradient: LinearGradient(
                colors: [
                  AppColors.checkOutColor.withValues(alpha: 0.2),
                  AppColors.checkOutColor.withValues(alpha: 0.1),
                ],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              shape: BoxShape.circle,
              boxShadow: [
                BoxShadow(
                  color: AppColors.checkOutColor.withValues(alpha: 0.2),
                  blurRadius: 8,
                  offset: const Offset(0, 2),
                ),
              ],
            ),
            child: const Icon(
              Icons.wifi_off_rounded,
              color: AppColors.checkOutColor,
              size: 28,
            ),
          ),
          const SizedBox(width: 16),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        'offline_mode_title'.tr(),
                        style: theme.textTheme.headlineSmall?.copyWith(
                          fontWeight: FontWeight.w700,
                          letterSpacing: -0.5,
                        ),
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 6,
                      ),
                      decoration: BoxDecoration(
                        color:
                            offlineProvider.isOnline
                                ? AppColors.approvedTextColor.withValues(
                                  alpha: 0.15,
                                )
                                : AppColors.pendingTextColor.withValues(
                                  alpha: 0.15,
                                ),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Container(
                            width: 6,
                            height: 6,
                            decoration: BoxDecoration(
                              color:
                                  offlineProvider.isOnline
                                      ? AppColors.approvedTextColor
                                      : AppColors.pendingTextColor,
                              shape: BoxShape.circle,
                            ),
                          ),
                          const SizedBox(width: 6),
                          Text(
                            offlineProvider.isOnline
                                ? 'online'.tr()
                                : 'offline'.tr(),
                            style: theme.textTheme.labelSmall?.copyWith(
                              color:
                                  offlineProvider.isOnline
                                      ? AppColors.approvedTextColor
                                      : AppColors.pendingTextColor,
                              fontWeight: FontWeight.w600,
                              fontSize: 11,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 6),
                Text(
                  "You're offline. You can still record attendance and breaks, and we'll sync everything automatically once you're back online.",
                  style: theme.textTheme.bodyMedium?.copyWith(
                    height: 1.4,
                    color: theme.textTheme.bodySmall?.color,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildActionCard(
    BuildContext context,
    ThemeData theme,
    bool isDarkMode,
    OfflineModeProvider offlineProvider,
    OfflineBreakProvider breakProvider,
    Map<String, dynamic> currentState,
  ) {
    // Extract state flags
    final canCheckIn = currentState['canCheckIn'] as bool;
    final canCheckOut = currentState['canCheckOut'] as bool;
    final canStartBreak = currentState['canStartBreak'] as bool;
    final canEndBreak = currentState['canEndBreak'] as bool;
    final statusMessage = currentState['statusMessage'] as String;
    final isCheckedIn = currentState['isCheckedIn'] as bool;
    final isOnBreak = currentState['isOnBreak'] as bool;

    return AppCard(
      padding: const EdgeInsets.all(24),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                    colors: [
                      AppColors.containerColor.withValues(alpha: 0.15),
                      AppColors.containerColor.withValues(alpha: 0.08),
                    ],
                  ),
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(
                    color: AppColors.containerColor.withValues(alpha: 0.2),
                    width: 1,
                  ),
                ),
                child: Icon(
                  Icons.touch_app_rounded,
                  color: AppColors.containerColor,
                  size: 24,
                ),
              ),
              const SizedBox(width: 16),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Record Attendance & Breaks',
                      style: theme.textTheme.titleLarge?.copyWith(
                        fontWeight: FontWeight.w800,
                        letterSpacing: -0.5,
                        fontSize: 19,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      'Track your attendance and breaks while offline',
                      style: theme.textTheme.bodyMedium?.copyWith(
                        height: 1.4,
                        color: theme.textTheme.bodySmall?.color
                            ?.withValues(alpha: 0.75),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 24),

          // Current Status Indicator - Professional design with animation
          if (_showStatusMessage)
            Padding(
              padding: const EdgeInsets.only(bottom: 24),
              child: AnimatedScale(
                scale: _showStatusMessage ? 1.0 : 0.95,
                duration: const Duration(milliseconds: 300),
                curve: Curves.easeOutCubic,
                child: AnimatedOpacity(
                  opacity: _showStatusMessage ? 1.0 : 0.0,
                  duration: const Duration(milliseconds: 300),
                  child: Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        begin: Alignment.topLeft,
                        end: Alignment.bottomRight,
                        colors: [
                          (isOnBreak
                                  ? AppColors.breakEndColor
                                  : isCheckedIn
                                      ? AppColors.approvedTextColor
                                      : AppColors.pendingTextColor)
                              .withValues(alpha: 0.12),
                          (isOnBreak
                                  ? AppColors.breakEndColor
                                  : isCheckedIn
                                      ? AppColors.approvedTextColor
                                      : AppColors.pendingTextColor)
                              .withValues(alpha: 0.06),
                        ],
                      ),
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(
                        color: (isOnBreak
                                ? AppColors.breakEndColor
                                : isCheckedIn
                                    ? AppColors.approvedTextColor
                                    : AppColors.pendingTextColor)
                            .withValues(alpha: 0.25),
                        width: 1.5,
                      ),
                      boxShadow: [
                        BoxShadow(
                          color: (isOnBreak
                                  ? AppColors.breakEndColor
                                  : isCheckedIn
                                      ? AppColors.approvedTextColor
                                      : AppColors.pendingTextColor)
                              .withValues(alpha: 0.1),
                          blurRadius: 12,
                          offset: const Offset(0, 4),
                        ),
                      ],
                    ),
                    child: Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(10),
                          decoration: BoxDecoration(
                            color: (isOnBreak
                                    ? AppColors.breakEndColor
                                    : isCheckedIn
                                        ? AppColors.approvedTextColor
                                        : AppColors.pendingTextColor)
                                .withValues(alpha: 0.15),
                            shape: BoxShape.circle,
                          ),
                          child: Icon(
                            isOnBreak
                                ? Icons.coffee_rounded
                                : isCheckedIn
                                    ? Icons.check_circle_rounded
                                    : Icons.door_front_door_rounded,
                            size: 22,
                            color: isOnBreak
                                ? AppColors.breakEndColor
                                : isCheckedIn
                                    ? AppColors.approvedTextColor
                                    : AppColors.pendingTextColor,
                          ),
                        ),
                        const SizedBox(width: 14),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'Current Status',
                                style: theme.textTheme.bodySmall?.copyWith(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w500,
                                  letterSpacing: 0.5,
                                  color: theme.textTheme.bodySmall?.color
                                      ?.withValues(alpha: 0.7),
                                ),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                statusMessage,
                                style: theme.textTheme.bodyLarge?.copyWith(
                                  fontWeight: FontWeight.w700,
                                  letterSpacing: -0.2,
                                  color: isOnBreak
                                      ? AppColors.breakEndColor
                                      : isCheckedIn
                                          ? AppColors.approvedTextColor
                                          : AppColors.pendingTextColor,
                                ),
                              ),
                            ],
                          ),
                        ),
                        Container(
                          width: 12,
                          height: 12,
                          decoration: BoxDecoration(
                            color: isOnBreak
                                ? AppColors.breakEndColor
                                : isCheckedIn
                                    ? AppColors.approvedTextColor
                                    : AppColors.pendingTextColor,
                            shape: BoxShape.circle,
                            boxShadow: [
                              BoxShadow(
                                color: (isOnBreak
                                        ? AppColors.breakEndColor
                                        : isCheckedIn
                                            ? AppColors.approvedTextColor
                                            : AppColors.pendingTextColor)
                                    .withValues(alpha: 0.4),
                                blurRadius: 8,
                                spreadRadius: 2,
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          Container(
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(16),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.04),
                  blurRadius: 12,
                  offset: const Offset(0, 4),
                  spreadRadius: -2,
                ),
              ],
            ),
            child: TextField(
              controller: _noteController,
              maxLines: 3,
              maxLength: 200,
              style: theme.textTheme.bodyMedium?.copyWith(
                fontSize: 15,
                height: 1.5,
              ),
              decoration: InputDecoration(
                labelText: 'offline_mode_note_label'.tr(),
                labelStyle: TextStyle(
                  fontWeight: FontWeight.w500,
                  color: theme.textTheme.bodyMedium?.color?.withValues(alpha: 0.7),
                ),
                hintText: 'offline_mode_note_hint'.tr(),
                hintStyle: TextStyle(
                  color: theme.textTheme.bodySmall?.color?.withValues(alpha: 0.4),
                ),
                helperText: 'Required for attendance (min 5 chars). Optional for breaks.',
                helperMaxLines: 2,
                helperStyle: TextStyle(
                  fontSize: 12,
                  color: theme.textTheme.bodySmall?.color?.withValues(alpha: 0.65),
                  height: 1.4,
                ),
                prefixIcon: Padding(
                  padding: const EdgeInsets.only(left: 4, right: 8),
                  child: Icon(
                    Icons.edit_note_rounded,
                    color: theme.iconTheme.color?.withValues(alpha: 0.5),
                    size: 24,
                  ),
                ),
                filled: true,
                fillColor: isDarkMode
                    ? Colors.white.withValues(alpha: 0.05)
                    : Colors.white.withValues(alpha: 0.7),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(16),
                  borderSide: BorderSide(
                    color: theme.dividerColor.withValues(alpha: 0.2),
                  ),
                ),
                enabledBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(16),
                  borderSide: BorderSide(
                    color: theme.dividerColor.withValues(alpha: 0.2),
                    width: 1.5,
                  ),
                ),
                focusedBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(16),
                  borderSide: BorderSide(
                    color: AppColors.containerColor,
                    width: 2.5,
                  ),
                ),
                errorBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(16),
                  borderSide: BorderSide(
                    color: AppColors.errorColor,
                    width: 1.5,
                  ),
                ),
                focusedErrorBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(16),
                  borderSide: BorderSide(
                    color: AppColors.errorColor,
                    width: 2.5,
                  ),
                ),
                contentPadding: const EdgeInsets.symmetric(
                  horizontal: 16,
                  vertical: 18,
                ),
              ),
            ),
          ),
          const SizedBox(height: 24),
          Row(
            children: [
              Expanded(
                child: _buildActionButton(
                  context,
                  theme,
                  label: 'checkIn'.tr(),
                  icon: Icons.login_rounded,
                  color: AppColors.containerColor,
                  isLoading: _isProcessingCheckIn,
                  onPressed:
                      _isProcessingCheckIn || !canCheckIn
                          ? null
                          : () => _handleOfflineAction(
                            OfflineAttendanceAction.checkIn,
                          ),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: _buildActionButton(
                  context,
                  theme,
                  label: 'checkOut'.tr(),
                  icon: Icons.logout_rounded,
                  color: AppColors.checkOutColor,
                  isLoading: _isProcessingCheckOut,
                  onPressed:
                      _isProcessingCheckOut || !canCheckOut
                          ? null
                          : () => _handleOfflineAction(
                            OfflineAttendanceAction.checkOut,
                          ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: _buildActionButton(
                  context,
                  theme,
                  label: 'startBreak'.tr(),
                  icon: Icons.play_circle_outline_rounded,
                  color: AppColors.approvedTextColor,
                  isLoading: _isProcessingBreakIn,
                  onPressed:
                      _isProcessingBreakIn || !canStartBreak
                          ? null
                          : () => _handleOfflineBreak(
                            OfflineBreakAction.breakIn,
                          ),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: _buildActionButton(
                  context,
                  theme,
                  label: 'endBreak'.tr(),
                  icon: Icons.stop_circle_outlined,
                  color: AppColors.breakEndColor,
                  isLoading: _isProcessingBreakEnd,
                  onPressed:
                      _isProcessingBreakEnd || !canEndBreak
                          ? null
                          : () => _handleOfflineBreak(
                            OfflineBreakAction.breakEnd,
                          ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          _buildSyncStatus(context, theme, offlineProvider, breakProvider),
        ],
      ),
    );
  }

  Widget _buildActionButton(
    BuildContext context,
    ThemeData theme, {
    required String label,
    required IconData icon,
    required Color color,
    required bool isLoading,
    required VoidCallback? onPressed,
  }) {
    final isEnabled = onPressed != null;

    return AnimatedContainer(
      duration: const Duration(milliseconds: 200),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(16),
        boxShadow: isEnabled
            ? [
                BoxShadow(
                  color: color.withValues(alpha: 0.35),
                  blurRadius: 12,
                  offset: const Offset(0, 6),
                  spreadRadius: -2,
                ),
                BoxShadow(
                  color: color.withValues(alpha: 0.15),
                  blurRadius: 6,
                  offset: const Offset(0, 2),
                ),
              ]
            : [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.08),
                  blurRadius: 4,
                  offset: const Offset(0, 2),
                ),
              ],
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: onPressed,
          borderRadius: BorderRadius.circular(16),
          splashColor: Colors.white.withValues(alpha: 0.2),
          highlightColor: Colors.white.withValues(alpha: 0.1),
          child: Container(
            padding: const EdgeInsets.symmetric(vertical: 18),
            decoration: BoxDecoration(
              gradient: LinearGradient(
                begin: Alignment.topCenter,
                end: Alignment.bottomCenter,
                colors: isEnabled
                    ? [
                        color,
                        color.withValues(alpha: 0.9),
                      ]
                    : [
                        color.withValues(alpha: 0.5),
                        color.withValues(alpha: 0.4),
                      ],
              ),
              borderRadius: BorderRadius.circular(16),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                if (isLoading)
                  const SizedBox(
                    width: 20,
                    height: 20,
                    child: CircularProgressIndicator(
                      strokeWidth: 2.5,
                      valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                    ),
                  )
                else
                  Icon(icon, size: 22, color: Colors.white),
                const SizedBox(width: 10),
                Text(
                  label,
                  style: theme.textTheme.labelLarge?.copyWith(
                    color: Colors.white,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 0.8,
                    fontSize: 15,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildSyncStatus(
    BuildContext context,
    ThemeData theme,
    OfflineModeProvider offlineProvider,
    OfflineBreakProvider breakProvider,
  ) {
    final totalPending =
        offlineProvider.pendingRecords.length +
        breakProvider.pendingRecords.length;
    final isSyncing =
        offlineProvider.isSyncing || breakProvider.isSyncing;
    final hasPendingRecords =
        offlineProvider.hasPendingRecords || breakProvider.hasPendingRecords;

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color:
            offlineProvider.isOnline
                ? AppColors.approvedContainerColor.withValues(alpha: 0.3)
                : AppColors.pendingContainerColor.withValues(alpha: 0.3),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: (offlineProvider.isOnline
                  ? AppColors.approvedTextColor
                  : AppColors.pendingTextColor)
              .withValues(alpha: 0.2),
          width: 1,
        ),
      ),
      child: Row(
        children: [
          if (isSyncing)
            const SizedBox(
              width: 16,
              height: 16,
              child: CircularProgressIndicator(
                strokeWidth: 2,
                valueColor: AlwaysStoppedAnimation<Color>(
                  AppColors.approvedTextColor,
                ),
              ),
            )
          else
            Icon(
              offlineProvider.isOnline
                  ? Icons.wifi_rounded
                  : Icons.sync_problem_rounded,
              size: 18,
              color:
                  offlineProvider.isOnline
                      ? AppColors.approvedTextColor
                      : AppColors.pendingTextColor,
            ),
          const SizedBox(width: 12),
          Expanded(
            child: Text(
              offlineProvider.isOnline
                  ? (isSyncing
                      ? 'Syncing attendance and break records...'
                      : hasPendingRecords
                      ? '$totalPending record(s) ready to sync'
                      : 'All records synced')
                  : '$totalPending attendance & break record(s) pending',
              style: theme.textTheme.bodySmall?.copyWith(
                color:
                    offlineProvider.isOnline
                        ? AppColors.approvedTextColor
                        : AppColors.pendingTextColor,
                fontWeight: FontWeight.w500,
                height: 1.3,
              ),
            ),
          ),
          if (!isSyncing &&
              hasPendingRecords &&
              offlineProvider.isOnline)
            TextButton(
              onPressed: () async {
                await Future.wait([
                  offlineProvider.syncPendingRecords(),
                  breakProvider.syncPendingRecords(),
                ]);
              },
              style: TextButton.styleFrom(
                padding: const EdgeInsets.symmetric(
                  horizontal: 12,
                  vertical: 6,
                ),
                minimumSize: Size.zero,
                tapTargetSize: MaterialTapTargetSize.shrinkWrap,
              ),
              child: Text(
                'offline_mode_sync_now'.tr(),
                style: theme.textTheme.labelSmall?.copyWith(
                  color: AppColors.approvedTextColor,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _buildSectionHeader(
    BuildContext context,
    ThemeData theme,
    String title,
    int count,
    Color accentColor,
  ) {
    return Row(
      children: [
        Container(
          width: 4,
          height: 20,
          decoration: BoxDecoration(
            color: accentColor,
            borderRadius: BorderRadius.circular(2),
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Text(
            title,
            style: theme.textTheme.titleLarge?.copyWith(
              fontWeight: FontWeight.w700,
              letterSpacing: -0.3,
            ),
          ),
        ),
        if (count > 0)
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
            decoration: BoxDecoration(
              color: accentColor.withValues(alpha: 0.15),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Text(
              '$count',
              style: theme.textTheme.labelSmall?.copyWith(
                color: accentColor,
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
      ],
    );
  }

  Widget _buildEmptyState(
    BuildContext context, {
    required IconData icon,
    required String message,
    required Color color,
  }) {
    final theme = Theme.of(context);

    return AppCard(
      child: Container(
        width: double.infinity,
        padding: const EdgeInsets.symmetric(vertical: 32, horizontal: 20),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: color.withValues(alpha: 0.1),
                shape: BoxShape.circle,
              ),
              child: Icon(icon, color: color, size: 32),
            ),
            const SizedBox(height: 16),
            Text(
              message,
              style: theme.textTheme.bodyMedium?.copyWith(
                color: theme.textTheme.bodySmall?.color,
                height: 1.4,
              ),
              textAlign: TextAlign.center,
            ),
          ],
        ),
      ),
    );
  }
}

class _OfflineRecordTile extends StatelessWidget {
  const _OfflineRecordTile({
    required this.record,
    required this.dateFormatter,
    required this.isPending,
  });

  final OfflineAttendanceRecord record;
  final DateFormat dateFormatter;
  final bool isPending;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;
    final actionLabel =
        record.action == OfflineAttendanceAction.checkIn
            ? 'checkIn'.tr()
            : 'checkOut'.tr();
    final timestamp =
        isPending ? record.createdAt : (record.syncedAt ?? record.createdAt);

    final statusLabel =
        isPending
            ? 'offline_mode_status_pending'.tr()
            : 'offline_mode_status_synced'.tr();
    final statusColor =
        isPending ? AppColors.pendingTextColor : AppColors.approvedTextColor;

    final failureMessage = record.failureReason;
    final actionColor =
        record.action == OfflineAttendanceAction.checkIn
            ? AppColors.containerColor
            : AppColors.checkOutColor;

    return AppCard(
      child: Container(
        padding: const EdgeInsets.all(18),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(16),
          border: Border.all(
            color: statusColor.withValues(alpha: 0.2),
            width: 1,
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    gradient: LinearGradient(
                      colors: [
                        actionColor.withValues(alpha: 0.2),
                        actionColor.withValues(alpha: 0.1),
                      ],
                      begin: Alignment.topLeft,
                      end: Alignment.bottomRight,
                    ),
                    borderRadius: BorderRadius.circular(12),
                    boxShadow: [
                      BoxShadow(
                        color: actionColor.withValues(alpha: 0.15),
                        blurRadius: 4,
                        offset: const Offset(0, 2),
                      ),
                    ],
                  ),
                  child: Icon(
                    record.action == OfflineAttendanceAction.checkIn
                        ? Icons.login_rounded
                        : Icons.logout_rounded,
                    color: actionColor,
                    size: 22,
                  ),
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        actionLabel,
                        style: theme.textTheme.titleMedium?.copyWith(
                          fontWeight: FontWeight.w700,
                          letterSpacing: -0.2,
                        ),
                      ),
                      const SizedBox(height: 6),
                      Row(
                        children: [
                          Icon(
                            Icons.access_time_rounded,
                            size: 14,
                            color: theme.textTheme.bodySmall?.color,
                          ),
                          const SizedBox(width: 4),
                          Flexible(
                            child: Text(
                              dateFormatter.format(timestamp.toLocal()),
                              style: theme.textTheme.bodySmall?.copyWith(
                                height: 1.3,
                              ),
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 12,
                    vertical: 7,
                  ),
                  decoration: BoxDecoration(
                    color: statusColor.withValues(alpha: 0.15),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(
                      color: statusColor.withValues(alpha: 0.3),
                      width: 1,
                    ),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Container(
                        width: 6,
                        height: 6,
                        decoration: BoxDecoration(
                          color: statusColor,
                          shape: BoxShape.circle,
                        ),
                      ),
                      const SizedBox(width: 6),
                      Text(
                        statusLabel,
                        style: theme.textTheme.labelSmall?.copyWith(
                          color: statusColor,
                          fontWeight: FontWeight.w600,
                          fontSize: 11,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color:
                    isDarkMode
                        ? Colors.white.withValues(alpha: 0.03)
                        : Colors.black.withValues(alpha: 0.02),
                borderRadius: BorderRadius.circular(12),
              ),
              child: Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(6),
                    decoration: BoxDecoration(
                      color: AppColors.containerColor.withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Icon(
                      Icons.location_on_rounded,
                      size: 16,
                      color: AppColors.containerColor,
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'location'.tr(),
                          style: theme.textTheme.labelSmall?.copyWith(
                            color: theme.textTheme.bodySmall?.color,
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          '${record.latitude.toStringAsFixed(5)}, ${record.longitude.toStringAsFixed(5)}',
                          style: theme.textTheme.bodySmall?.copyWith(
                            fontSize: 12,
                            height: 1.3,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            if (record.reason != null && record.reason!.isNotEmpty) ...[
              const SizedBox(height: 12),
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color:
                      isDarkMode
                          ? Colors.white.withValues(alpha: 0.03)
                          : Colors.black.withValues(alpha: 0.02),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Container(
                      padding: const EdgeInsets.all(6),
                      decoration: BoxDecoration(
                        color: AppColors.secondary.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Icon(
                        Icons.note_rounded,
                        size: 16,
                        color: AppColors.secondary,
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'note'.tr(),
                            style: theme.textTheme.labelSmall?.copyWith(
                              color: theme.textTheme.bodySmall?.color,
                              fontWeight: FontWeight.w500,
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            record.reason!,
                            style: theme.textTheme.bodySmall?.copyWith(
                              fontSize: 13,
                              height: 1.4,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ],
            if (failureMessage != null && failureMessage.isNotEmpty) ...[
              const SizedBox(height: 12),
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: AppColors.errorColor.withValues(alpha: 0.08),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: AppColors.errorColor.withValues(alpha: 0.2),
                    width: 1,
                  ),
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Container(
                      padding: const EdgeInsets.all(6),
                      decoration: BoxDecoration(
                        color: AppColors.errorColor.withValues(alpha: 0.15),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: const Icon(
                        Icons.error_outline_rounded,
                        size: 16,
                        color: AppColors.errorColor,
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'error'.tr(),
                            style: theme.textTheme.labelSmall?.copyWith(
                              color: AppColors.errorColor,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            failureMessage,
                            style: theme.textTheme.bodySmall?.copyWith(
                              color: AppColors.errorColor,
                              fontWeight: FontWeight.w500,
                              fontSize: 12,
                              height: 1.4,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _OfflineBreakRecordTile extends StatelessWidget {
  const _OfflineBreakRecordTile({
    required this.record,
    required this.dateFormatter,
    required this.isPending,
  });

  final OfflineBreakRecord record;
  final DateFormat dateFormatter;
  final bool isPending;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;
    final actionLabel =
        record.action == OfflineBreakAction.breakIn
            ? 'startBreak'.tr()
            : 'endBreak'.tr();
    final timestamp =
        isPending ? record.createdAt : (record.syncedAt ?? record.createdAt);

    final statusLabel =
        isPending
            ? 'offline_mode_status_pending'.tr()
            : 'offline_mode_status_synced'.tr();
    final statusColor =
        isPending ? AppColors.pendingTextColor : AppColors.approvedTextColor;

    final failureMessage = record.failureReason;
    final actionColor =
        record.action == OfflineBreakAction.breakIn
            ? AppColors.approvedTextColor
            : AppColors.breakEndColor;

    return AppCard(
      child: Container(
        padding: const EdgeInsets.all(18),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(16),
          border: Border.all(
            color: statusColor.withValues(alpha: 0.2),
            width: 1,
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    gradient: LinearGradient(
                      colors: [
                        actionColor.withValues(alpha: 0.2),
                        actionColor.withValues(alpha: 0.1),
                      ],
                      begin: Alignment.topLeft,
                      end: Alignment.bottomRight,
                    ),
                    borderRadius: BorderRadius.circular(12),
                    boxShadow: [
                      BoxShadow(
                        color: actionColor.withValues(alpha: 0.15),
                        blurRadius: 4,
                        offset: const Offset(0, 2),
                      ),
                    ],
                  ),
                  child: Icon(
                    record.action == OfflineBreakAction.breakIn
                        ? Icons.play_circle_outline_rounded
                        : Icons.stop_circle_outlined,
                    color: actionColor,
                    size: 22,
                  ),
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        actionLabel,
                        style: theme.textTheme.titleMedium?.copyWith(
                          fontWeight: FontWeight.w700,
                          letterSpacing: -0.2,
                        ),
                      ),
                      const SizedBox(height: 6),
                      Row(
                        children: [
                          Icon(
                            Icons.access_time_rounded,
                            size: 14,
                            color: theme.textTheme.bodySmall?.color,
                          ),
                          const SizedBox(width: 4),
                          Flexible(
                            child: Text(
                              dateFormatter.format(timestamp.toLocal()),
                              style: theme.textTheme.bodySmall?.copyWith(
                                height: 1.3,
                              ),
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 12,
                    vertical: 7,
                  ),
                  decoration: BoxDecoration(
                    color: statusColor.withValues(alpha: 0.15),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(
                      color: statusColor.withValues(alpha: 0.3),
                      width: 1,
                    ),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Container(
                        width: 6,
                        height: 6,
                        decoration: BoxDecoration(
                          color: statusColor,
                          shape: BoxShape.circle,
                        ),
                      ),
                      const SizedBox(width: 6),
                      Text(
                        statusLabel,
                        style: theme.textTheme.labelSmall?.copyWith(
                          color: statusColor,
                          fontWeight: FontWeight.w600,
                          fontSize: 11,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            if (record.remark != null && record.remark!.isNotEmpty) ...[
              const SizedBox(height: 16),
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color:
                      isDarkMode
                          ? Colors.white.withValues(alpha: 0.03)
                          : Colors.black.withValues(alpha: 0.02),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Container(
                      padding: const EdgeInsets.all(6),
                      decoration: BoxDecoration(
                        color: AppColors.secondary.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Icon(
                        Icons.note_rounded,
                        size: 16,
                        color: AppColors.secondary,
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'note'.tr(),
                            style: theme.textTheme.labelSmall?.copyWith(
                              color: theme.textTheme.bodySmall?.color,
                              fontWeight: FontWeight.w500,
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            record.remark!,
                            style: theme.textTheme.bodySmall?.copyWith(
                              fontSize: 13,
                              height: 1.4,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ],
            if (failureMessage != null && failureMessage.isNotEmpty) ...[
              const SizedBox(height: 12),
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: AppColors.errorColor.withValues(alpha: 0.08),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: AppColors.errorColor.withValues(alpha: 0.2),
                    width: 1,
                  ),
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Container(
                      padding: const EdgeInsets.all(6),
                      decoration: BoxDecoration(
                        color: AppColors.errorColor.withValues(alpha: 0.15),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: const Icon(
                        Icons.error_outline_rounded,
                        size: 16,
                        color: AppColors.errorColor,
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'error'.tr(),
                            style: theme.textTheme.labelSmall?.copyWith(
                              color: AppColors.errorColor,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            failureMessage,
                            style: theme.textTheme.bodySmall?.copyWith(
                              color: AppColors.errorColor,
                              fontWeight: FontWeight.w500,
                              fontSize: 12,
                              height: 1.4,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
