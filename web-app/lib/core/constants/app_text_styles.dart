import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_colors.dart';

class AppTextStyles {
  // Heading styles - color removed to use theme
  static const TextStyle heading1 = TextStyle(
    fontSize: 26,
    fontWeight: FontWeight.w700,
  );

  static const TextStyle headingLarge = TextStyle(
    fontSize: 32,
    fontWeight: FontWeight.w700,
  );

  static const TextStyle heading2 = TextStyle(
    fontSize: 20,
    fontWeight: FontWeight.w600,
  );

  static const TextStyle heading3 = TextStyle(
    fontSize: 16,
    fontWeight: FontWeight.w600,
  );

  static const TextStyle heading4 = TextStyle(
    fontSize: 26,
    fontWeight: FontWeight.w600,
  );

  static const TextStyle heading5 = TextStyle(
    fontSize: 16,
    fontWeight: FontWeight.w600,
  );

  static const TextStyle heading6 = TextStyle(
    fontSize: 30,
    fontWeight: FontWeight.w600,
  );

  // Body styles - color removed to use theme
  static const TextStyle body1 = TextStyle(
    fontSize: 16,
    fontWeight: FontWeight.w400,
  );

  static const TextStyle body2 = TextStyle(
    fontSize: 14,
    fontWeight: FontWeight.w500,
  );

  // Secondary text styles - will use theme's secondary text color
  static const TextStyle body3 = TextStyle(
    fontSize: 12,
    fontWeight: FontWeight.w400,
  );

  static const TextStyle body100 = TextStyle(
    fontSize: 12,
    fontWeight: FontWeight.w500,
  );

  // Button styles - white color kept for buttons on colored backgrounds
  static const TextStyle buttonText = TextStyle(
    fontSize: 16,
    fontWeight: FontWeight.w500,
    color: AppColors.white,
  );

  static const TextStyle buttonText2 = TextStyle(
    fontSize: 16,
    fontWeight: FontWeight.w600,
  );

  // Caption style - will use theme's secondary text color
  static const TextStyle caption = TextStyle(
    fontSize: 12,
    fontWeight: FontWeight.w400,
  );

  // Link styles - primary color kept for links
  static const TextStyle linkText = TextStyle(
    fontSize: 14,
    fontWeight: FontWeight.w500,
    color: AppColors.primaryColor,
  );

  static const TextStyle titleSm = TextStyle(
    fontSize: 12,
    fontWeight: FontWeight.w500,
  );

  // Icon titles - white kept for text on colored backgrounds
  static const TextStyle iconTitleSm = TextStyle(
    fontSize: 12,
    fontWeight: FontWeight.w600,
    color: AppColors.white,
  );

  static const TextStyle iconTitleS = TextStyle(
    fontSize: 10,
    fontWeight: FontWeight.w500,
    color: AppColors.white,
  );
}
