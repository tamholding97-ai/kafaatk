import 'package:flutter/material.dart';
import 'package:flutter_quick_nav/flutter_quick_nav.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_images.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:on_hrm/page/bottom_nav/view/bottom_navigation_bar.dart';

class ProfessionalHeader extends StatelessWidget {
  final String title;
  final Widget? trailing;
  final VoidCallback? onBackPressed;
  final bool showBackButton;
  final Widget? backIcon;
  final TextStyle? titleStyle;
  final EdgeInsets? padding;
  final double spacing;

  const ProfessionalHeader({
    super.key,
    required this.title,
    this.trailing,
    this.onBackPressed,
    this.showBackButton = true,
    this.backIcon,
    this.titleStyle,
    this.padding,
    this.spacing = 16,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding:
          padding ?? const EdgeInsets.symmetric(horizontal: 4, vertical: 8),
      child: Row(
        children: [
          if (showBackButton) ...[
            _buildBackButton(context),
            SizedBox(width: spacing),
          ],

          Expanded(
            child: Text(
              title,
              style: titleStyle ?? _getDefaultTitleStyle(context),
            ),
          ),

          if (trailing != null) ...[SizedBox(width: spacing), trailing!],
        ],
      ),
    );
  }

  Widget _buildBackButton(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return InkWell(
      onTap: () => _handleBackNavigation(context),
      borderRadius: BorderRadius.circular(8),
      child: AppCard(
        padding: const EdgeInsets.all(8),
        radiuss: BorderRadius.circular(4),
        child: backIcon ?? _getDefaultBackIcon(isDarkMode),
      ),
    );
  }

  Widget _getDefaultBackIcon(bool isDarkMode) {
    return isDarkMode
        ? ColorFiltered(
          colorFilter: const ColorFilter.mode(Colors.white, BlendMode.srcIn),
          child: Image.asset(AppImages.backArrow, height: 20, width: 20),
        )
        : Image.asset(
          AppImages.backArrow,
          height: 20,
          width: 20,
          color: AppColors.textPrimary,
        );
  }

  TextStyle _getDefaultTitleStyle(BuildContext context) {
    final theme = Theme.of(context);
    return AppTextStyles.buttonText2.copyWith(
      fontSize: 18,
      fontWeight: FontWeight.w600,
      color: theme.textTheme.titleLarge?.color,
    );
  }

  void _handleBackNavigation(BuildContext context) {
    if (onBackPressed != null) {
      onBackPressed!();
      return;
    }

    if (context.mounted) {
      if (Navigator.of(context).canPop()) {
        Navigator.of(context).pop();
      } else {
        FlutterQuickNav.pushAndRemoveUntil(
          context,
          const CustomBottomNavigationBar(),
        );
      }
    }
  }
}

extension ProfessionalHeaderExtensions on ProfessionalHeader {
  static ProfessionalHeader withSearch({
    required String title,
    required VoidCallback onSearchPressed,
    VoidCallback? onBackPressed,
    bool showBackButton = true,
  }) {
    return ProfessionalHeader(
      title: title,
      showBackButton: showBackButton,
      onBackPressed: onBackPressed,
      trailing: Builder(
        builder: (context) {
          final theme = Theme.of(context);
          final isDarkMode = theme.brightness == Brightness.dark;

          return InkWell(
            onTap: onSearchPressed,
            borderRadius: BorderRadius.circular(8),
            child: Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color:
                    isDarkMode
                        ? theme.cardColor.withValues(alpha: 0.5)
                        : AppColors.containerBackground,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(
                  color:
                      isDarkMode
                          ? Colors.grey.shade700
                          : AppColors.lightGrey.withValues(alpha: 0.3),
                  width: 1,
                ),
              ),
              child:
                  isDarkMode
                      ? ColorFiltered(
                        colorFilter: const ColorFilter.mode(
                          Colors.white,
                          BlendMode.srcIn,
                        ),
                        child: Image.asset(
                          AppImages.searchIcon,
                          height: 20,
                          width: 20,
                        ),
                      )
                      : Image.asset(
                        AppImages.searchIcon,
                        height: 20,
                        width: 20,
                        color: theme.textTheme.titleMedium?.color,
                      ),
            ),
          );
        },
      ),
    );
  }

  static ProfessionalHeader withMenu({
    required String title,
    required VoidCallback onMenuPressed,
    VoidCallback? onBackPressed,
    bool showBackButton = true,
  }) {
    return ProfessionalHeader(
      title: title,
      showBackButton: showBackButton,
      onBackPressed: onBackPressed,
      trailing: Builder(
        builder: (context) {
          final theme = Theme.of(context);
          final isDarkMode = theme.brightness == Brightness.dark;

          return InkWell(
            onTap: onMenuPressed,
            borderRadius: BorderRadius.circular(8),
            child: Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color:
                    isDarkMode
                        ? theme.cardColor.withValues(alpha: 0.5)
                        : AppColors.containerBackground,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(
                  color:
                      isDarkMode
                          ? Colors.grey.shade700
                          : AppColors.lightGrey.withValues(alpha: 0.3),
                  width: 1,
                ),
              ),
              child: Icon(
                Icons.more_vert,
                size: 20,
                color: theme.iconTheme.color,
              ),
            ),
          );
        },
      ),
    );
  }
}
