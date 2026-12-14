import 'package:easy_localization/easy_localization.dart';
import 'package:flutter/foundation.dart';
import 'package:on_hrm/core/utils/logger.dart';
import 'package:flutter/material.dart';
import 'package:flutter_quick_nav/flutter_quick_nav.dart';
import 'package:on_hrm/page/leave_request/leave_request.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/providers/home/home_provider.dart';
import 'package:on_hrm/core/services/location_service.dart';
import 'package:on_hrm/core/services/gps_spoofing_detection_service.dart';
import 'package:on_hrm/core/widgets/fake_gps_dialog.dart';
import 'package:on_hrm/page/attendance/widget/selfie_capture_screen.dart';
import 'package:on_hrm/page/home/view/widget/attendance_reason_dialog.dart';

class UniversalActionButton extends StatefulWidget {
  final String selectedTab;

  const UniversalActionButton({super.key, required this.selectedTab});

  @override
  State<UniversalActionButton> createState() => _UniversalActionButtonState();
}

class _UniversalActionButtonState extends State<UniversalActionButton>
    with TickerProviderStateMixin {
  late AnimationController controller;
  late Animation<double> scaleAnimation;
  bool _isGettingLocation = false;
  bool _userInitiatedAction = false;

  @override
  void initState() {
    controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 2000),
      animationBehavior: AnimationBehavior.preserve,
    );

    scaleAnimation = Tween<double>(begin: 1.0, end: 1.05).animate(
      CurvedAnimation(parent: controller, curve: Curves.easeInOutCubic),
    );

    controller.addStatusListener((AnimationStatus status) {
      if (kDebugMode) {
        Logger.d(
          '🎬 AnimationStatus: ${status.name} | Value: ${controller.value}',
        );
      }

      if (status == AnimationStatus.completed && _userInitiatedAction) {
        Logger.d('✅ Animation completed - Triggering API call');
        _userInitiatedAction = false; // Reset flag
        _handleAction();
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

  Future<void> _handleAction() async {
    Logger.d('🚀 _handleAction called for tab: ${widget.selectedTab}');
    Logger.d('🔒 Tab will remain on: ${widget.selectedTab} after action');
    final homeProvider = context.read<HomeProvider>();

    bool success = false;
    String? successMessage;
    String? errorMessage;

    switch (widget.selectedTab) {
      case "check":
        // Handle check-in/check-out with real-time location and GPS spoofing detection
        Logger.d('📍 Getting real-time location...');

        // Show location loading state
        if (mounted) {
          setState(() {
            _isGettingLocation = true;
          });
        }

        // Perform real-time GPS spoofing detection with retry mechanism
        Logger.d('🔍 Starting GPS spoofing detection...');
        final gpsDetectionResult =
            await GpsSpoofingDetectionService.performRealTimeDetection();
        
        Logger.d('✅ GPS detection completed - isFake: ${gpsDetectionResult.isFake}, position: ${gpsDetectionResult.position != null}, errorType: ${gpsDetectionResult.errorType}');

        // Hide location loading state
        if (mounted) {
          setState(() {
            _isGettingLocation = false;
          });
        } else {
          Logger.d('❌ Widget not mounted after GPS detection!');
        }

        // Handle fake GPS detection
        if (gpsDetectionResult.isFake) {
          Logger.d('⚠️ Fake GPS detected - Blocking check-in/check-out');
          await Future.delayed(const Duration(milliseconds: 100));

          if (mounted) {
            await FakeGpsDialog.show(
              context,
              reason: gpsDetectionResult.reason,
            );
          }

          errorMessage =
              'Cannot mark attendance with fake GPS location. Please disable mock location apps and use your real location.';
          success = false;
          _resetButtonState();
          break;
        }

        // Handle different error types
        if (gpsDetectionResult.hasError) {
          Logger.d('❌ GPS detection has error, errorType: ${gpsDetectionResult.errorType}');
          Logger.d('   isPermissionError: ${gpsDetectionResult.isPermissionError}');
          Logger.d('   isServiceDisabled: ${gpsDetectionResult.isServiceDisabled}');
          Logger.d('   isTimeout: ${gpsDetectionResult.isTimeout}');
          
          if (!mounted) {
            _resetButtonState();
            break;
          }
          
          if (gpsDetectionResult.isPermissionError) {
            Logger.d('📱 Showing permission dialog...');
            await _showLocationPermissionDialog();
            _resetButtonState();
            break;
          } else if (gpsDetectionResult.isServiceDisabled) {
            Logger.d('📱 Showing location service disabled dialog...');
            await _showLocationServiceDisabledDialog();
            _resetButtonState();
            break;
          } else if (gpsDetectionResult.isTimeout) {
            Logger.d('📱 Showing timeout dialog...');
            final shouldRetry = await _showLocationTimeoutDialog();
            if (shouldRetry == true) {
              await _handleAction(); // Retry
            } else {
              _resetButtonState();
            }
            break;
          } else {
            Logger.d('❌ Unknown error type, no dialog shown');
          }
        }

        // Extract coordinates
        final coordinates = gpsDetectionResult.coordinates;

        if (coordinates == null) {
          errorMessage =
              'Failed to get your location. Please enable location services and try again.';
          success = false;
          _resetButtonState();
          break;
        }

        final latitude = coordinates['latitude']!;
        final longitude = coordinates['longitude']!;

        Logger.d('✅ Real GPS location verified: $latitude, $longitude');

        final isCurrentlyCheckedIn =
            homeProvider.checkInInfo?.status == "check_in" ||
            homeProvider.checkInInfo?.status == "checked_in";

        if (isCurrentlyCheckedIn) {
          // Mirror selfie requirement for checkout when enabled
          final isSelfieRequired = homeProvider.selfieBasedAttendance == true;
          Logger.d('📸 Selfie required (checkout): $isSelfieRequired');

          String? selfieImagePath;

          if (isSelfieRequired && mounted) {
            Logger.d('📷 Opening selfie capture for checkout...');
            final capturedImagePath = await SelfieCaptureScreen.captureSelfie(
              context,
            );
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

          success = await homeProvider.performCheckOut(
            latitude: latitude,
            longitude: longitude,
            reason: null,
            selfieImagePath: selfieImagePath,
          );
          successMessage = homeProvider.lastCheckInOutMessage;
          errorMessage = homeProvider.checkInOutErrorMessage;

          // Handle 422 reason required error for check-out
          if (!success && errorMessage != null) {
            final lowerError = errorMessage.toLowerCase();
            if (lowerError.contains('reason field is required') ||
                (lowerError.contains('reason') && lowerError.contains('required'))) {
              Logger.d('🚨 Server requires reason for early check-out - Prompting user...');

              if (mounted) {
                final reason = await AttendanceReasonDialog.show(context, isLate: false);

                if (reason != null && reason.isNotEmpty && mounted) {
                  Logger.d('✅ User provided reason: $reason');
                  success = await homeProvider.performCheckOut(
                    latitude: latitude,
                    longitude: longitude,
                    reason: reason,
                    selfieImagePath: selfieImagePath,
                  );
                  successMessage = homeProvider.lastCheckInOutMessage;
                  errorMessage = homeProvider.checkInOutErrorMessage;
                } else {
                  Logger.d('❌ User cancelled reason input');
                }
              }
            }
          }
        } else {
          // Check if selfie-based attendance is enabled
          final isSelfieRequired = homeProvider.selfieBasedAttendance == true;
          Logger.d('📸 Selfie required: $isSelfieRequired');

          String? selfieImagePath;

          // If selfie is required, capture selfie first
          if (isSelfieRequired && mounted) {
            Logger.d('📷 Opening selfie capture...');
            final capturedImagePath = await SelfieCaptureScreen.captureSelfie(
              context,
            );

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

          success = await homeProvider.performCheckIn(
            latitude: latitude,
            longitude: longitude,
            reason: null,
            selfieImagePath: selfieImagePath,
          );
          successMessage = homeProvider.lastCheckInOutMessage;
          errorMessage = homeProvider.checkInOutErrorMessage;

          // Handle 422 reason required error for check-in
          if (!success && errorMessage != null) {
            final lowerError = errorMessage.toLowerCase();
            if (lowerError.contains('reason field is required') ||
                (lowerError.contains('reason') && lowerError.contains('required'))) {
              Logger.d('🚨 Server requires reason for late check-in - Prompting user...');

              if (mounted) {
                final reason = await AttendanceReasonDialog.show(context, isLate: true);

                if (reason != null && reason.isNotEmpty && mounted) {
                  Logger.d('✅ User provided reason: $reason');
                  success = await homeProvider.performCheckIn(
                    latitude: latitude,
                    longitude: longitude,
                    reason: reason,
                    selfieImagePath: selfieImagePath,
                  );
                  successMessage = homeProvider.lastCheckInOutMessage;
                  errorMessage = homeProvider.checkInOutErrorMessage;
                } else {
                  Logger.d('❌ User cancelled reason input');
                }
              }
            }
          }
        }
        break;

      case "break":
        // Handle break start/end based on is_in_break status
        final isInBreak = homeProvider.breakInfo?.isInBreak ?? false;

        if (isInBreak) {
          // Employee is currently on break, so end the break
          success = await homeProvider.performBreakEnd(remark: "");
          successMessage = homeProvider.lastBreakMessage;
          errorMessage = homeProvider.breakErrorMessage;
        } else {
          // Employee is not on break, so start the break
          success = await homeProvider.performBreakStart(remark: "");
          successMessage = homeProvider.lastBreakMessage;
          errorMessage = homeProvider.breakErrorMessage;
        }
        break;

      case "leave":
        // Handle leave request - navigate to leave screen
        if (mounted) {
          FlutterQuickNav.push(context, LeaveRequest());
          _resetButtonState();
          return;
        }
        break;

      default:
        Logger.d('❌ Unknown tab: ${widget.selectedTab}');
        _resetButtonState();
        return;
    }

    if (success) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(successMessage ?? 'operation_successful'.tr()),
            backgroundColor: Colors.green,
            duration: const Duration(seconds: 2),
          ),
        );

        Future.delayed(const Duration(seconds: 2), () {
          if (mounted) {
            if (widget.selectedTab == "check") {
              homeProvider.clearCheckInOutMessages();
            } else if (widget.selectedTab == "break") {
              homeProvider.clearBreakMessages();
            }
            _resetButtonState();
          }
        });
      }
    } else {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(errorMessage ?? 'operation_failed'.tr()),
            backgroundColor: Colors.red,
            duration: const Duration(seconds: 3),
          ),
        );

        Future.delayed(const Duration(seconds: 3), () {
          if (mounted) {
            if (widget.selectedTab == "check") {
              homeProvider.clearCheckInOutMessages();
            } else if (widget.selectedTab == "break") {
              homeProvider.clearBreakMessages();
            }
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

  String _getButtonText() {
    final homeProvider = context.read<HomeProvider>();

    switch (widget.selectedTab) {
      case "check":
        final isCurrentlyCheckedIn =
            homeProvider.checkInInfo?.status == "check_in" ||
            homeProvider.checkInInfo?.status == "checked_in";
        return isCurrentlyCheckedIn ? "checkOut".tr() : "checkIn".tr();

      case "break":
        final isInBreak = homeProvider.breakInfo?.isInBreak ?? false;
        return isInBreak ? "endBreak".tr() : "startBreak".tr();

      case "leave":
        return "requestLeave".tr();

      default:
        return "Action".tr();
    }
  }

  bool _isLoading() {
    final homeProvider = context.read<HomeProvider>();

    // Show loading if getting location or processing API
    if (_isGettingLocation) return true;

    switch (widget.selectedTab) {
      case "check":
        return homeProvider.isCheckInOutLoading;
      case "break":
        return homeProvider.isBreakLoading;
      case "leave":
        return false;
      default:
        return false;
    }
  }

  Color _getButtonColor(HomeProvider homeProvider) {
    switch (widget.selectedTab) {
      case "check":
        // Use checkOutColor (red) when checked in, containerColor (purple) when checked out
        final isCurrentlyCheckedIn =
            homeProvider.checkInInfo?.status == "check_in" ||
            homeProvider.checkInInfo?.status == "checked_in";
        return isCurrentlyCheckedIn
            ? AppColors.checkOutColor
            : AppColors.containerColor;

      case "break":
        // Use breakEndColor (orange) when on break, containerColor (purple) when not on break
        final isInBreak = homeProvider.breakInfo?.isInBreak ?? false;
        return isInBreak ? AppColors.breakEndColor : AppColors.containerColor;

      case "leave":
        return AppColors.containerColor;

      default:
        return AppColors.containerColor;
    }
  }

  @override
  Widget build(BuildContext context) {
    return Consumer<HomeProvider>(
      builder: (context, homeProvider, child) {
        final buttonText = _getButtonText();
        final isLoading = _isLoading();
        final buttonColor = _getButtonColor(homeProvider);

        Logger.d(
          '🔍 Button State - Tab: ${widget.selectedTab}, isLoading: $isLoading, text: $buttonText, color: $buttonColor',
        );

        return LayoutBuilder(
          builder: (context, constraints) {
            // Calculate responsive button size based on available width
            // Leave some padding (28px total for AppCard + margins)
            final availableWidth = constraints.maxWidth - 28;
            // Use 85% of available width, clamped between 120px (min) and 170px (max) for bigger button
            final buttonSize = (availableWidth * 0.85).clamp(120.0, 170.0);

            // Calculate proportional sizes for the layers
            final outerSize = buttonSize;
            final middleSize = buttonSize - 5;
            final innerSize = buttonSize - 15;

            return Center(
              child: SizedBox(
                width: outerSize,
                height: outerSize,
                child: Listener(
                  onPointerDown: (_) {
                    if (!isLoading) {
                      Logger.d('🎯 Pointer Down - Starting animation');
                      _userInitiatedAction =
                          true; // Set flag when user starts action
                      controller.forward();
                    } else {
                      Logger.d('⚠️ Button disabled - isLoading: $isLoading');
                    }
                  },
                  onPointerCancel: (_) {
                    if (!isLoading) {
                      Logger.d('🔄 Pointer Cancel - Resetting animation');
                      _userInitiatedAction = false; // Reset flag on cancel
                      controller.reset();
                    }
                  },
                  onPointerUp: (_) {
                    if (!isLoading &&
                        controller.status == AnimationStatus.forward) {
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
                                height: outerSize,
                                width: outerSize,
                                child: CircularProgressIndicator(
                                  strokeWidth: 0,
                                  value: 1.0,
                                  valueColor: AlwaysStoppedAnimation<Color>(
                                    Colors.grey.withValues(alpha: 0.3),
                                  ),
                                ),
                              ),
                              Container(
                                height: middleSize,
                                width: middleSize,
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
                                    buttonColor,
                                  ),
                                  backgroundColor: buttonColor.withValues(
                                    alpha: 0.1,
                                  ),
                                ),
                              ),
                              ClipOval(
                                child: Material(
                                  child: Container(
                                    height: innerSize,
                                    width: innerSize,
                                    decoration: BoxDecoration(
                                      color: buttonColor,
                                    ),
                                    child: Center(
                                      child: Column(
                                        mainAxisAlignment:
                                            MainAxisAlignment.center,
                                        crossAxisAlignment:
                                            CrossAxisAlignment.center,
                                        children: [
                                          if (_isGettingLocation)
                                            Column(
                                              mainAxisAlignment:
                                                  MainAxisAlignment.center,
                                              children: [
                                                SizedBox(
                                                  height: innerSize * 0.167,
                                                  width: innerSize * 0.167,
                                                  child: CircularProgressIndicator(
                                                    strokeWidth: 2.5,
                                                    valueColor:
                                                        AlwaysStoppedAnimation<
                                                          Color
                                                        >(Colors.white),
                                                  ),
                                                ),
                                                SizedBox(
                                                  height: innerSize * 0.05,
                                                ),
                                                Text(
                                                  "verifying_gps".tr(),
                                                  style: TextStyle(
                                                    color: Colors.white,
                                                    fontSize: innerSize * 0.075,
                                                    fontWeight: FontWeight.w600,
                                                  ),
                                                ),
                                              ],
                                            )
                                          else if (isLoading)
                                            SizedBox(
                                              height: innerSize * 0.167,
                                              width: innerSize * 0.167,
                                              child: CircularProgressIndicator(
                                                strokeWidth: 2,
                                                valueColor:
                                                    AlwaysStoppedAnimation<
                                                      Color
                                                    >(Colors.white),
                                              ),
                                            )
                                          else
                                            Padding(
                                              padding: const EdgeInsets.only(
                                                left: 0.0,
                                              ),
                                              child: Image.asset(
                                                "assets/icons/ic_fingure.webp",
                                                height: innerSize * 0.33,
                                                width: innerSize * 0.33,
                                              ),
                                            ),
                                          SizedBox(height: innerSize * 0.067),
                                          Padding(
                                            padding: const EdgeInsets.only(
                                              left: 0.0,
                                            ),
                                            child: Text(
                                              _isGettingLocation
                                                  ? "verifying_location".tr()
                                                  : (isLoading
                                                      ? "processing".tr()
                                                      : buttonText),
                                              style: TextStyle(
                                                color: Colors.white,
                                                fontSize: innerSize * 0.1,
                                                fontWeight: FontWeight.bold,
                                              ),
                                              textAlign: TextAlign.center,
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
              ),
            );
          },
        );
      },
    );
  }
}
