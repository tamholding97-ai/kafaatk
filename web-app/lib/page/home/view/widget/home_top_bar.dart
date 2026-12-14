import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_images.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/utils/responsive_utils.dart';

class HomeTopBar extends StatelessWidget {
  final String? title;
  final String? subtitle;
  final String? greetingIcon;
  final int? notificationCount;
  final VoidCallback? onNotificationTap;
  final VoidCallback? onAvatarTap;
  final String? avatarUrl;

  const HomeTopBar({
    super.key,
    this.title,
    this.subtitle,
    this.greetingIcon,
    this.notificationCount,
    this.onNotificationTap,
    this.onAvatarTap,
    this.avatarUrl,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Column(
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Expanded(
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  // Professional Avatar with Border and Shadow
                  GestureDetector(
                    onTap: onAvatarTap,
                    child: Container(
                      key: ValueKey(avatarUrl),
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        border: Border.all(
                          color:
                              isDarkMode
                                  ? Colors.white.withValues(alpha: 0.3)
                                  : Colors.white,
                          width: 2,
                        ),
                        boxShadow: [
                          BoxShadow(
                            color:
                                isDarkMode
                                    ? Colors.black.withValues(alpha: 0.5)
                                    : Colors.black.withValues(alpha: 0.1),
                            blurRadius: 8,
                            offset: const Offset(0, 2),
                          ),
                        ],
                      ),
                      child: ClipOval(
                        child: SizedBox(
                          width: ResponsiveUtils.avatarSize(
                            context,
                            AvatarSizeType.large,
                          ),
                          height: ResponsiveUtils.avatarSize(
                            context,
                            AvatarSizeType.large,
                          ),
                          child:
                              avatarUrl != null && avatarUrl!.isNotEmpty
                                  ? CachedNetworkImage(
                                    imageUrl: avatarUrl!,
                                    fit: BoxFit.cover,
                                    placeholder:
                                        (context, url) => Container(
                                          color:
                                              isDarkMode
                                                  ? Colors.grey.shade700
                                                  : Colors.grey.shade200,
                                          child: Center(
                                            child: SizedBox(
                                              width: ResponsiveUtils.width(
                                                context,
                                                16,
                                              ),
                                              height: ResponsiveUtils.height(
                                                context,
                                                16,
                                              ),
                                              child: CircularProgressIndicator(
                                                strokeWidth: 2,
                                                valueColor:
                                                    AlwaysStoppedAnimation<Color>(
                                                      AppColors.blue,
                                                    ),
                                              ),
                                            ),
                                          ),
                                        ),
                                    errorWidget:
                                        (context, url, error) => Container(
                                          color:
                                              isDarkMode
                                                  ? Colors.grey.shade700
                                                  : Colors.grey.shade300,
                                          child: Icon(
                                            Icons.person,
                                            color:
                                                isDarkMode
                                                    ? Colors.grey.shade400
                                                    : Colors.grey.shade600,
                                            size: ResponsiveUtils.iconSize(
                                              context,
                                              IconSizeType.medium,
                                            ),
                                          ),
                                        ),
                                  )
                                  : Container(
                                    color:
                                        isDarkMode
                                            ? Colors.grey.shade700
                                            : Colors.grey.shade300,
                                    child: Image.asset(
                                      'assets/background_image/man.webp',
                                      fit: BoxFit.cover,
                                      errorBuilder:
                                          (context, error, stackTrace) => Icon(
                                            Icons.person,
                                            color:
                                                isDarkMode
                                                    ? Colors.grey.shade400
                                                    : Colors.grey.shade600,
                                            size: ResponsiveUtils.iconSize(
                                              context,
                                              IconSizeType.medium,
                                            ),
                                          ),
                                    ),
                                  ),
                        ),
                      ),
                    ),
                  ),
                  SizedBox(
                    width: ResponsiveUtils.spacing(context, SpacingSize.xs),
                  ),
                  Flexible(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(
                          title ?? "",
                          style: AppTextStyles.caption.copyWith(
                            color: theme.textTheme.bodySmall?.color,
                          ),
                          overflow: TextOverflow.ellipsis,
                          maxLines: 1,
                        ),
                        Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Flexible(
                              child: Text(
                                subtitle ?? "",
                                style: TextStyle(
                                  fontWeight: FontWeight.w600,
                                  fontSize: 18,
                                  color: theme.textTheme.titleLarge?.color,
                                ),
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                            SizedBox(
                              width: ResponsiveUtils.spacing(
                                context,
                                SpacingSize.xxs,
                              ),
                            ),
                            // Use dynamic greeting icon or fallback to sun.
                            // Bounded size + errorBuilder: unlike the avatar
                            // above, this had neither, so a failed load (e.g.
                            // CORS blocking /assets/images/* on web) rendered
                            // the raw NetworkImageLoadException as unbounded
                            // text right here and overflowed the row by
                            // hundreds of pixels.
                            greetingIcon != null && greetingIcon!.isNotEmpty
                                ? Image.network(
                                  greetingIcon!,
                                  width: ResponsiveUtils.width(context, 27),
                                  height: ResponsiveUtils.height(context, 20),
                                  errorBuilder:
                                      (context, error, stackTrace) =>
                                          Image.asset(
                                            'assets/background_image/sun.webp',
                                            width: ResponsiveUtils.width(
                                              context,
                                              27,
                                            ),
                                            height: ResponsiveUtils.height(
                                              context,
                                              20,
                                            ),
                                          ),
                                )
                                : Image.asset(
                                  'assets/background_image/sun.webp',
                                  width: ResponsiveUtils.width(context, 27),
                                  height: ResponsiveUtils.height(context, 20),
                                ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            SizedBox(
              width: ResponsiveUtils.spacing(context, SpacingSize.xs),
            ),
            GestureDetector(
              onTap: onNotificationTap,
              child: Stack(
                clipBehavior: Clip.none,
                children: [
                  AppCard(
                    padding: EdgeInsets.all(
                      ResponsiveUtils.spacing(context, SpacingSize.xxs),
                    ),
                    radiuss: BorderRadius.circular(
                      ResponsiveUtils.borderRadius(context, 8),
                    ),
                    child:
                        isDarkMode
                            ? ColorFiltered(
                              colorFilter: const ColorFilter.mode(
                                Colors.white,
                                BlendMode.srcIn,
                              ),
                              child: Image.asset(
                                AppImages.bellIcon,
                                height: ResponsiveUtils.iconSize(
                                  context,
                                  IconSizeType.large,
                                ),
                                width: ResponsiveUtils.iconSize(
                                  context,
                                  IconSizeType.large,
                                ),
                              ),
                            )
                            : Image.asset(
                              AppImages.bellIcon,
                              height: ResponsiveUtils.iconSize(
                                context,
                                IconSizeType.large,
                              ),
                              width: ResponsiveUtils.iconSize(
                                context,
                                IconSizeType.large,
                              ),
                            ),
                  ),

                  if (notificationCount != null && notificationCount! > 0)
                    Positioned(
                      right: 0,
                      top: 0,
                      child: Container(
                        padding: EdgeInsets.symmetric(
                          horizontal: ResponsiveUtils.spacing(
                            context,
                            SpacingSize.xxs,
                          ) * 1.5,
                          vertical: ResponsiveUtils.spacing(
                            context,
                            SpacingSize.xxs,
                          ) * 0.5,
                        ),
                        decoration: BoxDecoration(
                          color: Colors.red,
                          borderRadius: BorderRadius.circular(
                            ResponsiveUtils.borderRadius(context, 10),
                          ),
                          boxShadow: [
                            BoxShadow(
                              color: Colors.red.withValues(alpha: 0.3),
                              blurRadius: 4,
                              offset: const Offset(0, 2),
                            ),
                          ],
                        ),
                        constraints: BoxConstraints(
                          minWidth: ResponsiveUtils.width(context, 18),
                          minHeight: ResponsiveUtils.height(context, 18),
                        ),
                        child: Text(
                          notificationCount! > 99
                              ? '99+'
                              : notificationCount.toString(),
                          style: TextStyle(
                            color: Colors.white,
                            fontSize: 10,
                            fontWeight: FontWeight.bold,
                          ),
                          textAlign: TextAlign.center,
                        ),
                      ),
                    ),
                ],
              ),
            ),
          ],
        ),
      ],
    );
  }
}
