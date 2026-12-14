import 'package:easy_localization/easy_localization.dart';
import 'package:flutter/foundation.dart';
import 'package:on_hrm/core/utils/logger.dart';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/providers/home/home_provider.dart';
import 'package:on_hrm/page/attendance/widget/selfie_capture_screen.dart';
import 'package:on_hrm/core/services/gps_spoofing_detection_service.dart';
import 'package:on_hrm/core/services/location_service.dart';
import 'package:on_hrm/core/widgets/fake_gps_dialog.dart';
import 'package:on_hrm/page/home/view/widget/attendance_reason_dialog.dart';

class CheckInCheckOutButton extends StatefulWidget {
  const CheckInCheckOutButton({super.key});

  @override
  State<CheckInCheckOutButton> createState() => _CheckInCheckOutButtonState();
}

class _CheckInCheckOutButtonState extends State<CheckInCheckOutButton>
    with TickerProviderStateMixin {
  late AnimationController controller;
  late Animation<double> scaleAnimation;
  bool _userInitiatedAction = false;

  @override
  void initState() {
    controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 2000),
      // Slightly longer for smoother feel
      animationBehavior: AnimationBehavior.preserve,
    );

    // Add scale animation for better visual feedback
    scaleAnimation = Tween<double>(begin: 1.0, end: 1.05).animate(
      CurvedAnimation(parent: controller, curve: Curves.easeInOutCubic),
    );

    controller.addStatusListener((AnimationStatus status) {
      if (kDebugMode) {
        Logger.d(
          '🎬 AnimationStatus: ${status.name} | Value: ${controller.value}',
        );
      }

      // When animation completes (value = 1), trigger API call ONLY if user initiated
      if (status == AnimationStatus.completed && _userInitiatedAction) {
        Logger.d('✅ Animation completed - Triggering API call');
        _userInitiatedAction = false; // Reset flag
        _handleCheckInOut();
      }

      setState(() {});
    });
    super.initState();
  }

  @override
  void dispose() {
    controller.dispose();
    super.dispose();
  }

  void _resetButtonState() {
    Logger.d('🔄 Resetting button state');
    _userInitiatedAction = false; // Reset flag when resetting
    controller.reset();
    setState(() {});
  }

  Future<void> _handleCheckInOut() async {
    Logger.d('🚀 _handleCheckInOut called');

    final homeProvider = context.read<HomeProvider>();

    // Perform real-time GPS spoofing detection with retry mechanism
    Logger.d('📍 Getting real-time location with spoofing detection...');
    final gpsDetectionResult =
        await GpsSpoofingDetectionService.performRealTimeDetection();
    if (!mounted) return;

    // Handle fake GPS detection
    if (gpsDetectionResult.isFake) {
      Logger.d('⚠️ Fake GPS detected - Blocking check-in/check-out');
      if (mounted) {
        await FakeGpsDialog.show(context, reason: gpsDetectionResult.reason);
      }
      _resetButtonState();
      return;
    }

    // Handle different error types
    Logger.d('🔍 Checking error state: hasError=${gpsDetectionResult.hasError}, errorType=${gpsDetectionResult.errorType}');
    Logger.d('   isFake=${gpsDetectionResult.isFake}, position=${gpsDetectionResult.position != null}');
    Logger.d('   isPermissionError=${gpsDetectionResult.isPermissionError}');
    Logger.d('   isServiceDisabled=${gpsDetectionResult.isServiceDisabled}');
    Logger.d('   isTimeout=${gpsDetectionResult.isTimeout}');
    
    if (gpsDetectionResult.hasError) {
      if (!mounted) return;
      
      if (gpsDetectionResult.isPermissionError) {
        Logger.d('📱 Showing permission dialog...');
        await _showLocationPermissionDialog();
        _resetButtonState();
        return;
      } else if (gpsDetectionResult.isServiceDisabled) {
        Logger.d('📱 Showing location service disabled dialog...');
        await _showLocationServiceDisabledDialog();
        _resetButtonState();
        return;
      } else if (gpsDetectionResult.isTimeout) {
        Logger.d('📱 Showing timeout dialog...');
        final shouldRetry = await _showLocationTimeoutDialog();
        if (shouldRetry == true) {
          await _handleCheckInOut(); // Retry
        } else {
          _resetButtonState();
        }
        return;
      } else {
        Logger.d('❌ hasError is true but no specific error type matched!');
      }
    } else {
      Logger.d('✅ No error detected, proceeding with coordinates extraction');
    }

    // Extract coordinates
    final coords = gpsDetectionResult.coordinates;
    if (coords == null) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('failed_to_get_location'.tr()),
            backgroundColor: Colors.red,
            duration: const Duration(seconds: 2),
          ),
        );
      }
      _resetButtonState();
      return;
    }
    final latitude = coords['latitude']!;
    final longitude = coords['longitude']!;

    // Determine if user is checked in or not based on status
    final isCurrentlyCheckedIn =
        homeProvider.checkInInfo?.status == "check_in" ||
        homeProvider.checkInInfo?.status == "checked_in";
    Logger.d('📊 Current status: ${homeProvider.checkInInfo?.status}');
    Logger.d(
      '🔄 Will perform: ${isCurrentlyCheckedIn ? "Check Out" : "Check In"}',
    );

    bool success;
    String? selfieImagePath;

    if (isCurrentlyCheckedIn) {
      // Perform check-out (mirror selfie flow when enabled)
      Logger.d('📤 Performing check-out...');

      final isSelfieRequired = homeProvider.selfieBasedAttendance == true;
      Logger.d('📸 Selfie required for checkout: $isSelfieRequired');

      if (isSelfieRequired) {
        Logger.d('📷 Opening selfie capture for checkout...');
        final capturedImagePath = await SelfieCaptureScreen.captureSelfie(
          context,
        );
        if (!mounted) return;
        if (capturedImagePath == null) {
          Logger.d('❌ Selfie capture cancelled by user');
          if (mounted) {
            ScaffoldMessenger.of(context).showSnackBar(
              SnackBar(
                content: Text('selfie_required_for_checkin'.tr()),
                backgroundColor: Colors.orange,
                duration: const Duration(seconds: 2),
              ),
            );
            _resetButtonState();
          }
          return;
        }
        selfieImagePath = capturedImagePath;
        Logger.d('✅ Selfie captured for checkout: $selfieImagePath');
      }

      // Try check-out without reason first
      success = await homeProvider.performCheckOut(
        latitude: latitude,
        longitude: longitude,
        reason: null,
        selfieImagePath: selfieImagePath,
      );
    } else {
      // Perform check-in
      Logger.d('📥 Performing check-in...');

      // Check if selfie-based attendance is enabled
      final isSelfieRequired = homeProvider.selfieBasedAttendance == true;
      Logger.d('📸 Selfie required: $isSelfieRequired');

      // If selfie is required, capture selfie first
      if (isSelfieRequired) {
        Logger.d('📷 Opening selfie capture...');
        final capturedImagePath = await SelfieCaptureScreen.captureSelfie(
          context,
        );
        if (!mounted) return;

        // If user cancelled selfie capture, abort check-in
        if (capturedImagePath == null) {
          Logger.d('❌ Selfie capture cancelled by user');
          if (mounted) {
            ScaffoldMessenger.of(context).showSnackBar(
              SnackBar(
                content: Text('selfie_required_for_checkin'.tr()),
                backgroundColor: Colors.orange,
                duration: const Duration(seconds: 2),
              ),
            );
            _resetButtonState();
          }
          return;
        }

        selfieImagePath = capturedImagePath;
        Logger.d('✅ Selfie captured: $selfieImagePath');
      }

      // Try check-in without reason first
      success = await homeProvider.performCheckIn(
        latitude: latitude,
        longitude: longitude,
        reason: null,
        selfieImagePath: selfieImagePath,
      );
    }

    if (success) {
      // Show success message
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              homeProvider.lastCheckInOutMessage ?? 'operation_successful'.tr(),
            ),
            backgroundColor: Colors.green,
            duration: const Duration(seconds: 2),
          ),
        );

        // Clear messages after showing success and reset button state
        Future.delayed(const Duration(seconds: 2), () {
          if (mounted) {
            homeProvider.clearCheckInOutMessages();
            _resetButtonState();
          }
        });
      }
    } else {
      // Handle "reason required" 422 error specifically
      final errorMessage =
          homeProvider.checkInOutErrorMessage?.toLowerCase() ?? '';
      Logger.d('❌ Error Message in Widget: "$errorMessage"');

      if (errorMessage.contains('reason field is required') ||
          (errorMessage.contains('reason') && errorMessage.contains('required'))) {
        Logger.d('🚨 Server requires reason (422) - Prompting user for reason...');

        if (mounted) {
          // Determine if this is check-in or check-out based on current state
          final isCheckOut = isCurrentlyCheckedIn;

          // Show dialog to get reason
          final reason = await AttendanceReasonDialog.show(
            context,
            isLate: !isCheckOut, // true for late check-in, false for early check-out
          );

          if (!mounted) return;

          if (reason != null && reason.isNotEmpty) {
            Logger.d('✅ User provided reason on retry: $reason');

            bool retrySuccess = false;

            if (isCheckOut) {
               // Retry check-out with reason
               retrySuccess = await homeProvider.performCheckOut(
                  latitude: latitude,
                  longitude: longitude,
                  reason: reason,
                  selfieImagePath: selfieImagePath,
               );
            } else {
               // Retry check-in with reason
               retrySuccess = await homeProvider.performCheckIn(
                  latitude: latitude,
                  longitude: longitude,
                  reason: reason,
                  selfieImagePath: selfieImagePath,
                );
            }

            if (retrySuccess) {
              if (mounted) {
                 ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(
                    content: Text(
                      homeProvider.lastCheckInOutMessage ?? 'operation_successful'.tr(),
                    ),
                    backgroundColor: Colors.green,
                    duration: const Duration(seconds: 2),
                  ),
                );
                Future.delayed(const Duration(seconds: 2), () {
                  if (mounted) {
                    homeProvider.clearCheckInOutMessages();
                    _resetButtonState();
                  }
                });
              }
              return; // Exit after successful retry
            }
          } else {
             // User cancelled retry
             Logger.d('❌ User cancelled retry reason input');
          }
        }
      }

      // Show error message (if retry failed or wasn't attempted)
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              homeProvider.checkInOutErrorMessage ?? 'operation_failed'.tr(),
            ),
            backgroundColor: Colors.red,
            duration: const Duration(seconds: 3),
          ),
        );

        // Clear error messages after showing them and reset button state
        Future.delayed(const Duration(seconds: 3), () {
          if (mounted) {
            homeProvider.clearCheckInOutMessages();
            _resetButtonState();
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
        content: const Text(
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
    return Consumer<HomeProvider>(
      builder: (context, homeProvider, child) {
        // Determine button text and icon based on current status
        final isCurrentlyCheckedIn =
            homeProvider.checkInInfo?.status == "check_in" ||
            homeProvider.checkInInfo?.status == "checked_in";
        final buttonText =
            isCurrentlyCheckedIn ? "Check Out".tr() : "Check In".tr();
        final isLoading = homeProvider.isCheckInOutLoading;

        Logger.d(
          '🔍 Button State - isLoading: $isLoading, error: ${homeProvider.checkInOutErrorMessage}, success: ${homeProvider.lastCheckInOutMessage}',
        );

        return Center(
          child: Listener(
            onPointerDown: (_) {
              if (!isLoading) {
                Logger.d('🎯 Pointer Down - Starting animation');
                _userInitiatedAction = true; // Set flag when user starts action
                controller.forward();
              } else {
                Logger.d('⚠️ Button disabled - isLoading: $isLoading');
              }
            },
            onPointerCancel: (_) {
              // Ensure button is reset if pointer is cancelled
              if (!isLoading) {
                Logger.d('🔄 Pointer Cancel - Resetting animation');
                _userInitiatedAction = false; // Reset flag on cancel
                controller.reset();
              }
            },
            onPointerUp: (_) {
              if (!isLoading && controller.status == AnimationStatus.forward) {
                Logger.d('🔄 Pointer Up - Reversing animation');
                _userInitiatedAction =
                    false; // Reset flag if user releases early
                controller.reverse();
              }
            },
            child: GestureDetector(
              behavior: HitTestBehavior.opaque,
              child: AnimatedBuilder(
                animation: scaleAnimation,
                builder: (context, child) {
                  return Transform.scale(
                    scale: scaleAnimation.value,
                    child: Stack(
                      alignment: Alignment.center,
                      children: <Widget>[
                        SizedBox(
                          height: 135,
                          width: 135,
                          child: CircularProgressIndicator(
                            strokeWidth: 0,
                            value: 1.0,
                            valueColor: AlwaysStoppedAnimation<Color>(
                              Colors.grey.withValues(alpha: 0.3),
                            ),
                          ),
                        ),
                        Container(
                          height: 130,
                          width: 130,
                          decoration: BoxDecoration(
                            borderRadius: const BorderRadius.all(
                              Radius.circular(100.0),
                            ),
                          ),
                          child: CircularProgressIndicator(
                            strokeWidth: 6,
                            value:
                                isLoading
                                    ? null
                                    : Curves.easeInOutCubic.transform(
                                      controller.value,
                                    ),
                            valueColor: AlwaysStoppedAnimation<Color>(
                              AppColors.containerColor,
                            ),
                            backgroundColor: AppColors.containerColor
                                .withValues(alpha: 0.1),
                          ),
                        ),
                        ClipOval(
                          child: Material(
                            child: Container(
                              height: 120,
                              width: 120,
                              decoration: BoxDecoration(
                                color: AppColors.containerColor,
                              ),
                              child: Center(
                                child: Column(
                                  mainAxisAlignment: MainAxisAlignment.center,
                                  crossAxisAlignment: CrossAxisAlignment.center,
                                  children: [
                                    if (isLoading)
                                      const SizedBox(
                                        height: 20,
                                        width: 20,
                                        child: CircularProgressIndicator(
                                          strokeWidth: 2,
                                          valueColor:
                                              AlwaysStoppedAnimation<Color>(
                                                Colors.white,
                                              ),
                                        ),
                                      )
                                    else
                                      Padding(
                                        padding: const EdgeInsets.only(
                                          left: 0.0,
                                        ),
                                        child: Image.asset(
                                          "assets/icons/ic_fingure.webp",
                                          height: 40,
                                          width: 40,
                                        ),
                                      ),
                                    const SizedBox(height: 8),
                                    Padding(
                                      padding: const EdgeInsets.only(left: 0.0),
                                      child: Text(
                                        isLoading
                                            ? "Processing...".tr()
                                            : buttonText,
                                        style: const TextStyle(
                                          color: Colors.white,
                                          fontSize: 12,
                                          fontWeight: FontWeight.bold,
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  );
                },
              ),
            ),
          ),
        );
      },
    );
  }
}
