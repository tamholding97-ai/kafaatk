import 'package:cached_network_image/cached_network_image.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:flutter/material.dart';
import 'package:fluttertoast/fluttertoast.dart';
import 'package:image_picker/image_picker.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/models/profile_info/profile_info_model.dart';
import 'package:on_hrm/core/providers/profile/profile_provider.dart';
import 'package:percent_indicator/circular_percent_indicator.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../core/constants/app_images.dart';
import '../../../../core/constants/app_spacing.dart';
import '../../../../core/constants/app_text_styles.dart';

class TopProfileCard extends StatelessWidget {
  final ProfileInfo profileInfo;

  const TopProfileCard({super.key, required this.profileInfo});

  void _showFullImage(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    showDialog(
      context: context,
      barrierColor:
          isDarkMode ? Colors.black.withValues(alpha: 0.8) : Colors.black87,
      builder: (BuildContext context) {
        return Dialog(
          backgroundColor: Colors.transparent,
          insetPadding: EdgeInsets.all(20),
          child: Stack(
            children: [
              Center(
                child: InteractiveViewer(
                  minScale: 0.5,
                  maxScale: 4.0,
                  child: Container(
                    decoration: BoxDecoration(
                      borderRadius: BorderRadius.circular(12),
                      color: theme.cardColor,
                    ),
                    child: ClipRRect(
                      borderRadius: BorderRadius.circular(12),
                      child:
                          profileInfo.avatar != null &&
                                  profileInfo.avatar!.isNotEmpty
                              ? CachedNetworkImage(
                                imageUrl: profileInfo.avatar!,
                                fit: BoxFit.contain,
                                placeholder:
                                    (context, url) => Container(
                                      padding: EdgeInsets.all(60),
                                      child: CircularProgressIndicator(
                                        valueColor:
                                            AlwaysStoppedAnimation<Color>(
                                              AppColors.primaryColor,
                                            ),
                                      ),
                                    ),
                                errorWidget:
                                    (context, url, error) => Container(
                                      padding: EdgeInsets.all(60),
                                      child: Icon(
                                        Icons.person,
                                        size: 100,
                                        color:
                                            isDarkMode
                                                ? Colors.grey.shade400
                                                : Colors.grey,
                                      ),
                                    ),
                              )
                              : Container(
                                padding: EdgeInsets.all(60),
                                child: Icon(
                                  Icons.person,
                                  size: 100,
                                  color:
                                      isDarkMode
                                          ? Colors.grey.shade400
                                          : Colors.grey,
                                ),
                              ),
                    ),
                  ),
                ),
              ),
              Positioned(
                top: 10,
                right: 10,
                child: IconButton(
                  icon: Container(
                    padding: EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: Colors.black.withValues(alpha: 0.5),
                      shape: BoxShape.circle,
                    ),
                    child: Icon(Icons.close, color: Colors.white, size: 24),
                  ),
                  onPressed: () => Navigator.pop(context),
                ),
              ),
            ],
          ),
        );
      },
    );
  }

  Future<void> _pickAndUploadImage(BuildContext context) async {
    final ImagePicker picker = ImagePicker();

    // Show bottom sheet to choose between camera and gallery
    final theme = Theme.of(context);
    final source = await showModalBottomSheet<ImageSource>(
      context: context,
      backgroundColor:
          theme.bottomSheetTheme.backgroundColor ?? theme.cardColor,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (BuildContext context) {
        return SafeArea(
          child: Wrap(
            children: [
              Column(
                children: [
                  SizedBox(height: 10),
                  Text(
                    "select_image_source".tr(),
                    style: TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.bold,
                      color: theme.textTheme.titleLarge?.color,
                    ),
                  ),
                  ListTile(
                    leading: Icon(
                      Icons.photo_library,
                      color: AppColors.containerColor,
                    ),
                    title: Text(
                      'choose_from_gallery'.tr(),
                      style: TextStyle(color: theme.textTheme.bodyLarge?.color),
                    ),
                    onTap: () => Navigator.pop(context, ImageSource.gallery),
                  ),
                  ListTile(
                    leading: Icon(
                      Icons.photo_camera,
                      color: AppColors.containerColor,
                    ),
                    title: Text(
                      'take_photo'.tr(),
                      style: TextStyle(color: theme.textTheme.bodyLarge?.color),
                    ),
                    onTap: () => Navigator.pop(context, ImageSource.camera),
                  ),
                  SizedBox(height: 10),
                ],
              ),
            ],
          ),
        );
      },
    );

    if (source == null) return;

    try {
      final XFile? image = await picker.pickImage(
        source: source,
        maxWidth: 1024,
        maxHeight: 1024,
        imageQuality: 85,
      );

      if (image == null || !context.mounted) return;

      // Upload image using provider
      final provider = Provider.of<ProfileProvider>(context, listen: false);
      final success = await provider.updateProfileImage(image.path, context);

      if (!context.mounted) return;

      final isDarkModeToast = Theme.of(context).brightness == Brightness.dark;

      if (success) {
        Fluttertoast.showToast(
          msg: 'profile_image_updated_successfully'.tr(),
          toastLength: Toast.LENGTH_LONG,
          gravity: ToastGravity.BOTTOM,
          backgroundColor: isDarkModeToast ? Colors.green[700] : Colors.green,
          textColor: Colors.white,
        );
      } else {
        Fluttertoast.showToast(
          msg: provider.uploadErrorMessage ?? 'failed_to_upload_image'.tr(),
          toastLength: Toast.LENGTH_LONG,
          gravity: ToastGravity.BOTTOM,
          backgroundColor: isDarkModeToast ? Colors.red[300] : Colors.red,
          textColor: Colors.white,
        );
      }
    } catch (e) {
      if (!context.mounted) return;
      final isDarkModeToast = Theme.of(context).brightness == Brightness.dark;
      Fluttertoast.showToast(
        msg: '${'error_picking_image'.tr()}: ${e.toString()}',
        toastLength: Toast.LENGTH_LONG,
        gravity: ToastGravity.BOTTOM,
        backgroundColor: isDarkModeToast ? Colors.red[300] : Colors.red,
        textColor: Colors.white,
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return AppCard(
      padding: EdgeInsets.all(AppSpacing.lg),
      child: Column(
        children: [
          Row(
            spacing: 16,
            children: [
              Stack(
                children: [
                  GestureDetector(
                    onTap: () => _showFullImage(context),
                    child: Container(
                      margin: EdgeInsets.only(bottom: 5),
                      child: CircularPercentIndicator(
                        backgroundColor:
                            isDarkMode ? Colors.grey.shade800 : Colors.white,
                        radius: 45,
                        animation: true,
                        startAngle: 330,
                        animationDuration: 1200,
                        lineWidth: 50.0,
                        percent: (profileInfo.profilePercentage ?? 0) / 100,
                        progressColor:
                            isDarkMode
                                ? AppColors.containerColor
                                : Color(0xFF161F2B),
                        center: Container(
                          width: 80,
                          height: 80,
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            color:
                                isDarkMode
                                    ? Colors.grey.shade700
                                    : Colors.grey.shade200,
                          ),
                          child: ClipOval(
                            child:
                                profileInfo.avatar != null &&
                                        profileInfo.avatar!.isNotEmpty
                                    ? CachedNetworkImage(
                                      height: 80,
                                      width: 80,
                                      fit: BoxFit.cover,
                                      imageUrl: profileInfo.avatar!,
                                      placeholder:
                                          (context, url) => Container(
                                            color:
                                                isDarkMode
                                                    ? Colors.grey.shade700
                                                    : Colors.grey.shade200,
                                            child: Center(
                                              child: CircularProgressIndicator(
                                                strokeWidth: 2,
                                                valueColor:
                                                    AlwaysStoppedAnimation<
                                                      Color
                                                    >(AppColors.primaryColor),
                                              ),
                                            ),
                                          ),
                                      errorWidget:
                                          (context, url, error) => Container(
                                            color:
                                                isDarkMode
                                                    ? Colors.grey.shade700
                                                    : Colors.grey.shade200,
                                            child: Image.asset(
                                              AppImages.getPlaceholderImage(),
                                              fit: BoxFit.cover,
                                            ),
                                          ),
                                    )
                                    : Container(
                                      color:
                                          isDarkMode
                                              ? Colors.grey.shade700
                                              : Colors.grey.shade200,
                                      child: Image.asset(
                                        AppImages.getPlaceholderImage(),
                                        fit: BoxFit.cover,
                                      ),
                                    ),
                          ),
                        ),
                      ),
                    ),
                  ),
                  Positioned(
                    bottom: 0,
                    left: 18,
                    child: Container(
                      padding: EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                      decoration: BoxDecoration(
                        color: Color(0xFF161F2B),
                        borderRadius: BorderRadius.circular(48),
                      ),
                      child: Row(
                        spacing: 2,
                        children: [
                          Image.asset(AppImages.starProgress, height: 10),
                          Text(
                            "${profileInfo.profilePercentage ?? 0}%",
                            style: TextStyle(color: Colors.white, fontSize: 10),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      profileInfo.name ?? 'N/A',
                      style: AppTextStyles.buttonText.copyWith(
                        color: theme.textTheme.titleLarge?.color,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                    Row(
                      children: [
                        Text(
                          'employee_id',
                          style: AppTextStyles.titleSm.copyWith(
                            color: theme.textTheme.bodySmall?.color,
                          ),
                        ).tr(),
                        Text(
                          profileInfo.employeeId ?? 'N/A',
                          style: AppTextStyles.body3.copyWith(
                            color: theme.textTheme.bodyMedium?.color,
                          ),
                        ),
                      ],
                    ),
                    SizedBox(height: AppSpacing.md),
                    Consumer<ProfileProvider>(
                      builder: (context, provider, child) {
                        return InkWell(
                          onTap:
                              provider.isUploadingImage
                                  ? null
                                  : () => _pickAndUploadImage(context),
                          child: Container(
                            padding: EdgeInsets.symmetric(
                              horizontal: AppSpacing.xl,
                              vertical: AppSpacing.sm,
                            ),
                            decoration: BoxDecoration(
                              color: AppColors.containerColor,
                              borderRadius: BorderRadius.circular(30),
                            ),
                            child: Row(
                              spacing: 5,
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                if (provider.isUploadingImage)
                                  SizedBox(
                                    width: 16,
                                    height: 16,
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2,
                                      valueColor: AlwaysStoppedAnimation<Color>(
                                        AppColors.primaryColor,
                                      ),
                                    ),
                                  )
                                else
                                  Image.asset(AppImages.cameraIcon, height: 16),
                                Flexible(
                                  child: Text(
                                    provider.isUploadingImage
                                        ? "uploading".tr()
                                        : "image_change".tr(),
                                    style: AppTextStyles.iconTitleSm,
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        );
                      },
                    ),
                  ],
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
