import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_images.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

class ProfileAvatarWidget extends StatelessWidget {
  final String name;
  final String designation;
  final String? imageUrl;
  const ProfileAvatarWidget({
    super.key,
    required this.name,
    required this.designation,
    this.imageUrl,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Column(
      children: [
        (imageUrl != null && imageUrl!.isNotEmpty)
            ? CircleAvatar(
                maxRadius: 50,
                backgroundColor:
                    isDarkMode ? Colors.grey.shade700 : Colors.grey.shade200,
                child: ClipOval(
                  child: Image.network(
                    imageUrl!,
                    fit: BoxFit.cover,
                    width: 100,
                    height: 100,
                    errorBuilder: (context, error, stackTrace) {
                      // Fallback to default image on 404 or any network error
                      return Image.asset(
                        'assets/background_image/man.webp',
                        fit: BoxFit.cover,
                        width: 100,
                        height: 100,
                      );
                    },
                    loadingBuilder: (context, child, loadingProgress) {
                      if (loadingProgress == null) return child;
                      return Center(
                        child: CircularProgressIndicator(
                          value: loadingProgress.expectedTotalBytes != null
                              ? loadingProgress.cumulativeBytesLoaded /
                                  loadingProgress.expectedTotalBytes!
                              : null,
                          strokeWidth: 2,
                        ),
                      );
                    },
                  ),
                ),
              )
            : CircleAvatar(
                maxRadius: 50,
                backgroundColor:
                    isDarkMode ? Colors.grey.shade700 : Colors.grey.shade200,
                child: isDarkMode
                    ? ColorFiltered(
                        colorFilter: const ColorFilter.mode(
                          Colors.white,
                          BlendMode.srcIn,
                        ),
                        child: Image.asset(AppImages.logo),
                      )
                    : Image.asset(AppImages.logo),
              ),
        SizedBox(height: 12),
        Text(
          name,
          style: AppTextStyles.buttonText.copyWith(
            color: theme.textTheme.titleLarge?.color,
          ),
        ),
        SizedBox(height: 4),
        Text(
          designation,
          style: AppTextStyles.body3.copyWith(
            color: theme.textTheme.bodyMedium?.color,
          ),
        ),
      ],
    );
  }
}
