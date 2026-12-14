import 'dart:io';
import 'dart:math' as math;
import 'package:easy_localization/easy_localization.dart';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

/// Professional selfie capture screen for attendance
/// Opens camera directly and allows user to capture/retake selfie
class SelfieCaptureScreen {
  SelfieCaptureScreen._(); // Private constructor to prevent instantiation

  static Future<String?> captureSelfie(BuildContext context) async {
    final ImagePicker picker = ImagePicker();

    try {
      // Directly open camera (front camera if available)
      final XFile? image = await picker.pickImage(
        source: ImageSource.camera,
        preferredCameraDevice: CameraDevice.front,
        imageQuality: 85,
        maxWidth: 1920,
        maxHeight: 1920,
      );

      if (image == null) {
        // User cancelled
        return null;
      }

      // Show preview dialog with confirm/retake options
      if (!context.mounted) return null;
      return await _showPreviewDialog(context, image.path, picker);
    } catch (e) {
      if (context.mounted) {
        final theme = Theme.of(context);
        final isDarkMode = theme.brightness == Brightness.dark;
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('camera_error'.tr()),
            backgroundColor: isDarkMode ? Colors.red[300] : Colors.red,
            duration: const Duration(seconds: 3),
          ),
        );
      }
      return null;
    }
  }

  static Future<String?> _showPreviewDialog(
    BuildContext context,
    String imagePath,
    ImagePicker picker,
  ) async {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;
    return await showDialog<String>(
      context: context,
      barrierDismissible: false,
      barrierColor:
          isDarkMode ? Colors.black.withValues(alpha: 0.8) : Colors.black87,
      builder: (BuildContext context) {
        return _SelfiePreviewDialog(imagePath: imagePath, picker: picker);
      },
    );
  }
}

class _SelfiePreviewDialog extends StatefulWidget {
  final String imagePath;
  final ImagePicker picker;

  const _SelfiePreviewDialog({required this.imagePath, required this.picker});

  @override
  State<_SelfiePreviewDialog> createState() => _SelfiePreviewDialogState();
}

class _SelfiePreviewDialogState extends State<_SelfiePreviewDialog>
    with SingleTickerProviderStateMixin {
  String? _currentImagePath;
  bool _isCapturing = false;
  late AnimationController _animationController;
  late Animation<double> _fadeAnimation;
  late Animation<double> _scaleAnimation;

  @override
  void initState() {
    super.initState();
    _currentImagePath = widget.imagePath;

    // Initialize animations
    _animationController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 400),
    );

    _fadeAnimation = Tween<double>(begin: 0.0, end: 1.0).animate(
      CurvedAnimation(parent: _animationController, curve: Curves.easeIn),
    );

    _scaleAnimation = Tween<double>(begin: 0.8, end: 1.0).animate(
      CurvedAnimation(parent: _animationController, curve: Curves.easeOutCubic),
    );

    _animationController.forward();
  }

  @override
  void dispose() {
    _animationController.dispose();
    super.dispose();
  }

  Future<void> _retakeSelfie() async {
    setState(() {
      _isCapturing = true;
    });

    try {
      final XFile? image = await widget.picker.pickImage(
        source: ImageSource.camera,
        preferredCameraDevice: CameraDevice.front,
        imageQuality: 85,
        maxWidth: 1920,
        maxHeight: 1920,
      );

      if (image != null && mounted) {
        setState(() {
          _currentImagePath = image.path;
          _isCapturing = false;
        });
        // Restart animation for new image
        _animationController.reset();
        _animationController.forward();
      } else {
        setState(() {
          _isCapturing = false;
        });
      }
    } catch (e) {
      setState(() {
        _isCapturing = false;
      });
      if (mounted) {
        final theme = Theme.of(context);
        final isDarkMode = theme.brightness == Brightness.dark;
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('camera_error'.tr()),
            backgroundColor: isDarkMode ? Colors.red[300] : Colors.red,
            duration: const Duration(seconds: 2),
          ),
        );
      }
    }
  }

  void _confirmSelfie() {
    if (_currentImagePath != null && !_isCapturing) {
      Navigator.pop(context, _currentImagePath);
    }
  }

  void _cancel() {
    Navigator.pop(context);
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return FadeTransition(
      opacity: _fadeAnimation,
      child: ScaleTransition(
        scale: _scaleAnimation,
        child: Dialog(
          backgroundColor: Colors.transparent,
          insetPadding: const EdgeInsets.all(20),
          elevation: 0,
          child: Container(
            constraints: BoxConstraints(
              // Prevent overflow on small screens; allow content to scroll
              maxHeight: MediaQuery.of(context).size.height * 0.9,
            ),
            decoration: BoxDecoration(
              color: isDarkMode ? theme.cardColor : Colors.white,
              borderRadius: BorderRadius.circular(24),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: isDarkMode ? 0.5 : 0.2),
                  blurRadius: 20,
                  offset: const Offset(0, 10),
                ),
              ],
            ),
            child: SingleChildScrollView(
              padding: const EdgeInsets.only(bottom: 8),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  // Professional Header with Gradient
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 20,
                      vertical: 20,
                    ),
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        begin: Alignment.topLeft,
                        end: Alignment.bottomRight,
                        colors: [
                          AppColors.containerColor,
                          AppColors.containerColor.withValues(alpha: 0.8),
                        ],
                      ),
                      borderRadius: const BorderRadius.vertical(
                        top: Radius.circular(24),
                      ),
                    ),
                    child: Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(10),
                          decoration: BoxDecoration(
                            color: Colors.white.withValues(alpha: 0.2),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: const Icon(
                            Icons.face_retouching_natural,
                            color: Colors.white,
                            size: 24,
                          ),
                        ),
                        const SizedBox(width: 16),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'selfie_preview'.tr(),
                                style: AppTextStyles.heading2.copyWith(
                                  color: Colors.white,
                                  fontSize: 20,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                'review_selfie_before_confirming'.tr(),
                                style: AppTextStyles.caption.copyWith(
                                  color: Colors.white.withValues(alpha: 0.9),
                                  fontSize: 12,
                                ),
                              ),
                            ],
                          ),
                        ),
                        Material(
                          color: Colors.transparent,
                          child: InkWell(
                            onTap: _cancel,
                            borderRadius: BorderRadius.circular(8),
                            child: Container(
                              padding: const EdgeInsets.all(8),
                              child: const Icon(
                                Icons.close_rounded,
                                color: Colors.white,
                                size: 24,
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),

                  // Preview Image with Professional Border
                  Container(
                    constraints: BoxConstraints(
                      maxHeight: math.min(
                        MediaQuery.of(context).size.height * 0.5,
                        450,
                      ),
                      maxWidth: double.infinity,
                    ),
                    margin: const EdgeInsets.all(20),
                    decoration: BoxDecoration(
                      borderRadius: BorderRadius.circular(20),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withValues(
                            alpha: isDarkMode ? 0.4 : 0.1,
                          ),
                          blurRadius: 15,
                          offset: const Offset(0, 5),
                        ),
                      ],
                    ),
                    child: ClipRRect(
                      borderRadius: BorderRadius.circular(20),
                      child:
                          _isCapturing
                              ? Container(
                                height: 450,
                                decoration: BoxDecoration(
                                  gradient: LinearGradient(
                                    begin: Alignment.topLeft,
                                    end: Alignment.bottomRight,
                                    colors:
                                        isDarkMode
                                            ? [
                                              Colors.grey[800]!,
                                              Colors.grey[700]!,
                                            ]
                                            : [
                                              Colors.grey[200]!,
                                              Colors.grey[100]!,
                                            ],
                                  ),
                                ),
                                child: Column(
                                  mainAxisAlignment: MainAxisAlignment.center,
                                  children: [
                                    const CircularProgressIndicator(
                                      valueColor: AlwaysStoppedAnimation<Color>(
                                        AppColors.containerColor,
                                      ),
                                      strokeWidth: 3,
                                    ),
                                    const SizedBox(height: 20),
                                    Text(
                                      'capturing_image'.tr(),
                                      style: AppTextStyles.body2.copyWith(
                                        color:
                                            theme.textTheme.bodyMedium?.color,
                                      ),
                                    ),
                                  ],
                                ),
                              )
                              : Hero(
                                tag: 'selfie_preview',
                                child: Image.file(
                                  File(_currentImagePath!),
                                  fit: BoxFit.cover,
                                  errorBuilder: (context, error, stackTrace) {
                                    final errorColor =
                                        isDarkMode
                                            ? Colors.red[300]!
                                            : Colors.red[700]!;
                                    return Container(
                                      decoration: BoxDecoration(
                                        gradient: LinearGradient(
                                          begin: Alignment.topLeft,
                                          end: Alignment.bottomRight,
                                          colors:
                                              isDarkMode
                                                  ? [
                                                    Colors.red[900]!.withValues(
                                                      alpha: 0.3,
                                                    ),
                                                    Colors.red[800]!.withValues(
                                                      alpha: 0.2,
                                                    ),
                                                  ]
                                                  : [
                                                    Colors.red[50]!,
                                                    Colors.red[100]!,
                                                  ],
                                        ),
                                      ),
                                      child: Column(
                                        mainAxisAlignment:
                                            MainAxisAlignment.center,
                                        children: [
                                          Icon(
                                            Icons.error_outline_rounded,
                                            size: 56,
                                            color: errorColor,
                                          ),
                                          const SizedBox(height: 16),
                                          Text(
                                            'unable_to_load_image'.tr(),
                                            style: AppTextStyles.body2.copyWith(
                                              color: errorColor,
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

                  // Action Buttons with Professional Styling (Responsive)
                  SafeArea(
                    top: false,
                    child: Padding(
                      padding: const EdgeInsets.fromLTRB(20, 0, 20, 24),
                      child: LayoutBuilder(
                        builder: (context, constraints) {
                          final bool isNarrow = constraints.maxWidth < 360;

                          Widget retakeButton({EdgeInsetsGeometry? margin}) {
                            final Color baseColor = AppColors.containerColor;
                            final Color borderColor = baseColor.withValues(
                              alpha: 0.5,
                            );
                            final double opacity = _isCapturing ? 0.5 : 1.0;

                            return Semantics(
                              button: true,
                              label: 'retake'.tr(),
                              enabled: !_isCapturing,
                              child: Opacity(
                                opacity: opacity,
                                child: Material(
                                  color: Colors.transparent,
                                  child: InkWell(
                                    onTap: _isCapturing ? null : _retakeSelfie,
                                    borderRadius: BorderRadius.circular(16),
                                    child: Container(
                                      margin: margin,
                                      padding: const EdgeInsets.symmetric(
                                        vertical: 18,
                                      ),
                                      decoration: BoxDecoration(
                                        border: Border.all(
                                          color: borderColor,
                                          width: 2,
                                        ),
                                        borderRadius: BorderRadius.circular(16),
                                        color: baseColor.withValues(
                                          alpha: isDarkMode ? 0.15 : 0.05,
                                        ),
                                      ),
                                      child: Row(
                                        mainAxisAlignment:
                                            MainAxisAlignment.center,
                                        mainAxisSize: MainAxisSize.min,
                                        children: [
                                          Icon(
                                            Icons.refresh_rounded,
                                            color: baseColor,
                                            size: 22,
                                          ),
                                          const SizedBox(width: 10),
                                          Flexible(
                                            child: Text(
                                              'retake'.tr(),
                                              overflow: TextOverflow.ellipsis,
                                              maxLines: 1,
                                              style: AppTextStyles.buttonText
                                                  .copyWith(
                                                    color: baseColor,
                                                    fontSize: 16,
                                                    fontWeight: FontWeight.w600,
                                                  ),
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                  ),
                                ),
                              ),
                            );
                          }

                          Widget confirmButton({EdgeInsetsGeometry? margin}) {
                            final Color baseColor = AppColors.containerColor;
                            final double opacity = _isCapturing ? 0.7 : 1.0;

                            return Semantics(
                              button: true,
                              label: 'use_this_photo'.tr(),
                              enabled: !_isCapturing,
                              child: Opacity(
                                opacity: opacity,
                                child: Material(
                                  color: Colors.transparent,
                                  child: InkWell(
                                    onTap: _isCapturing ? null : _confirmSelfie,
                                    borderRadius: BorderRadius.circular(16),
                                    child: Container(
                                      margin: margin,
                                      padding: const EdgeInsets.symmetric(
                                        vertical: 18,
                                      ),
                                      decoration: BoxDecoration(
                                        gradient: LinearGradient(
                                          begin: Alignment.topLeft,
                                          end: Alignment.bottomRight,
                                          colors: [
                                            baseColor,
                                            baseColor.withValues(alpha: 0.9),
                                          ],
                                        ),
                                        borderRadius: BorderRadius.circular(16),
                                        boxShadow: [
                                          BoxShadow(
                                            color: baseColor.withValues(
                                              alpha: 0.4,
                                            ),
                                            blurRadius: 12,
                                            offset: const Offset(0, 6),
                                          ),
                                        ],
                                      ),
                                      child: Row(
                                        mainAxisAlignment:
                                            MainAxisAlignment.center,
                                        mainAxisSize: MainAxisSize.min,
                                        children: [
                                          const Icon(
                                            Icons.check_circle_rounded,
                                            color: Colors.white,
                                            size: 24,
                                          ),
                                          const SizedBox(width: 10),
                                          Flexible(
                                            child: Text(
                                              'use_this_photo'.tr(),
                                              overflow: TextOverflow.ellipsis,
                                              maxLines: 1,
                                              style: AppTextStyles.buttonText
                                                  .copyWith(
                                                    color: Colors.white,
                                                    fontSize: 16,
                                                    fontWeight: FontWeight.w700,
                                                  ),
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                  ),
                                ),
                              ),
                            );
                          }

                          if (isNarrow) {
                            // Stack vertically for small widths
                            return Column(
                              crossAxisAlignment: CrossAxisAlignment.stretch,
                              children: [
                                retakeButton(),
                                const SizedBox(height: 12),
                                confirmButton(),
                              ],
                            );
                          }

                          // Horizontal layout with equal widths
                          return Row(
                            children: [
                              Expanded(child: retakeButton()),
                              const SizedBox(width: 16),
                              Expanded(child: confirmButton()),
                            ],
                          );
                        },
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
