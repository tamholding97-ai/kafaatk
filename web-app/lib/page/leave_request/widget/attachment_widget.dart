import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:on_hrm/core/providers/leave/leave_provider.dart';
import 'package:provider/provider.dart';
import 'package:image_picker/image_picker.dart';
import 'package:on_hrm/core/platform/local_image.dart';

class AttachmentWidget extends StatelessWidget {
  const AttachmentWidget({super.key});

  Future<void> _showImageSourceDialog(
    BuildContext context,
    LeaveProvider leaveProvider,
  ) async {
    final ImagePicker picker = ImagePicker();

    await showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
      ),
      builder: (BuildContext context) {
        return SafeArea(
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 20),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text('select_image_source'.tr(), style: AppTextStyles.heading3),
                const SizedBox(height: 20),
                ListTile(
                  leading: Icon(Icons.camera_alt, color: AppColors.blue),
                  title: Text('camera'.tr(), style: AppTextStyles.body1),
                  onTap: () async {
                    Navigator.pop(context);
                    final XFile? image = await picker.pickImage(
                      source: ImageSource.camera,
                      imageQuality: 85,
                      maxWidth: 1920,
                      maxHeight: 1920,
                    );
                    if (image != null) {
                      leaveProvider.setAttachmentPath(image.path);
                    }
                  },
                ),

                ListTile(
                  leading: Icon(Icons.photo_library, color: AppColors.blue),
                  title: Text('gallery'.tr(), style: AppTextStyles.body1),
                  onTap: () async {
                    Navigator.pop(context);
                    final XFile? image = await picker.pickImage(
                      source: ImageSource.gallery,
                      imageQuality: 70,
                    );
                    if (image != null) {
                      leaveProvider.setAttachmentPath(image.path);
                    }
                  },
                ),
                const SizedBox(height: 8),
              ],
            ),
          ),
        );
      },
    );
  }

  void _showImagePreview(BuildContext context, String imagePath) {
    showDialog(
      context: context,
      builder:
          (context) => Dialog(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Stack(
                  children: [
                    ClipRRect(
                      borderRadius: BorderRadius.circular(8),
                      child: localImage(imagePath, fit: BoxFit.contain),
                    ),
                    Positioned(
                      top: 8,
                      right: 8,
                      child: IconButton(
                        onPressed: () => Navigator.pop(context),
                        icon: const Icon(Icons.close),
                        style: IconButton.styleFrom(
                          backgroundColor: Colors.black54,
                          foregroundColor: Colors.white,
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final leaveProvider = Provider.of<LeaveProvider>(context);
    final hasAttachment = leaveProvider.attachmentPath != null;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      spacing: 12,
      children: [
        Row(
          children: [
            Text("attachment".tr(), style: AppTextStyles.heading3),
            const SizedBox(width: 8),
            Text(
              'optional'.tr(),
              style: AppTextStyles.caption.copyWith(
                color: AppColors.grey,
                fontSize: 12,
              ),
            ),
          ],
        ),
        AppCard(
          radiuss: BorderRadius.circular(8),
          padding: const EdgeInsets.all(16),
          child: Column(
            spacing: 12,
            children: [
              // Action buttons
              Row(
                children: [
                  Expanded(
                    flex: hasAttachment ? 3 : 1,
                    child: _ActionButton(
                      icon: Icons.add_photo_alternate,
                      label:
                          hasAttachment
                              ? 'change_image'.tr()
                              : 'add_image'.tr(),
                      onTap:
                          () => _showImageSourceDialog(context, leaveProvider),
                    ),
                  ),
                  if (hasAttachment) ...[
                    const SizedBox(width: 12),
                    Expanded(
                      flex: 2,
                      child: _ActionButton(
                        icon: Icons.delete_outline,
                        label: 'remove'.tr(),
                        isDestructive: true,
                        onTap: () => leaveProvider.setAttachmentPath(null),
                      ),
                    ),
                  ],
                ],
              ),

              // Image preview
              if (hasAttachment)
                _ImagePreviewCard(
                  imagePath: leaveProvider.attachmentPath!,
                  onTap:
                      () => _showImagePreview(
                        context,
                        leaveProvider.attachmentPath!,
                      ),
                ),
            ],
          ),
        ),
      ],
    );
  }
}

class _ActionButton extends StatelessWidget {
  final IconData icon;
  final String label;
  final VoidCallback onTap;
  final bool isDestructive;

  const _ActionButton({
    required this.icon,
    required this.label,
    required this.onTap,
    this.isDestructive = false,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(6),
      child: Container(
        decoration: BoxDecoration(
          color:
              isDestructive
                  ? Colors.red.withValues(alpha: 0.1)
                  : AppColors.blue.withValues(alpha: 0.1),
          borderRadius: BorderRadius.circular(6),
          border: Border.all(
            color: isDestructive ? Colors.red : AppColors.blue,
            width: 1,
          ),
        ),
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          spacing: 8,
          children: [
            Icon(
              icon,
              size: 20,
              color: isDestructive ? Colors.red : AppColors.blue,
            ),
            Flexible(
              child: Text(
                label,
                style: AppTextStyles.body2.copyWith(
                  color: isDestructive ? Colors.red : AppColors.blue,
                  fontWeight: FontWeight.w600,
                ),
                overflow: TextOverflow.ellipsis,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _ImagePreviewCard extends StatelessWidget {
  final String imagePath;
  final VoidCallback onTap;

  const _ImagePreviewCard({required this.imagePath, required this.onTap});

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(8),
      child: Container(
        decoration: BoxDecoration(
          border: Border.all(color: AppColors.grey.withValues(alpha: 0.3)),
          borderRadius: BorderRadius.circular(8),
        ),
        child: Column(
          children: [
            ClipRRect(
              borderRadius: const BorderRadius.vertical(
                top: Radius.circular(8),
              ),
              child: Stack(
                children: [
                  // localImage, not Image.file: on web `imagePath` is a
                  // blob: URL and there is no filesystem to read.
                  localImage(
                    imagePath,
                    height: 200,
                    width: double.infinity,
                    fit: BoxFit.cover,
                    errorBuilder: (context, error, stackTrace) {
                      return Container(
                        height: 200,
                        color: AppColors.grey.withValues(alpha: 0.2),
                        child: Center(
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Icon(
                                Icons.broken_image_outlined,
                                size: 48,
                                color: AppColors.grey,
                              ),
                              const SizedBox(height: 8),
                              Text(
                                'unable_to_load_image'.tr(),
                                style: AppTextStyles.caption,
                              ),
                            ],
                          ),
                        ),
                      );
                    },
                  ),
                  Positioned(
                    top: 8,
                    right: 8,
                    child: Container(
                      decoration: BoxDecoration(
                        color: Colors.black54,
                        borderRadius: BorderRadius.circular(4),
                      ),
                      padding: const EdgeInsets.symmetric(
                        horizontal: 8,
                        vertical: 4,
                      ),
                      child: Row(
                        spacing: 4,
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(Icons.zoom_in, size: 16, color: Colors.white),
                          Text(
                            'tap_to_view'.tr(),
                            style: AppTextStyles.caption.copyWith(
                              color: Colors.white,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.all(12),
              child: Row(
                children: [
                  Icon(Icons.check_circle, size: 18, color: Colors.green),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'image_attached_successfully'.tr(),
                      style: AppTextStyles.body2.copyWith(
                        color: Colors.green,
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
