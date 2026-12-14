import 'package:flutter/material.dart';

/// Responsive utilities for consistent sizing across all devices
/// Provides methods and constants for responsive UI design
class ResponsiveUtils {
  /// Design reference dimensions (base design screen size)
  static const double _designWidth = 375.0; // iPhone 11 Pro width
  static const double _designHeight = 812.0; // iPhone 11 Pro height

  /// Maximum content width for larger screens (tablets/desktop)
  /// Retained for callers that genuinely want a reading-width column (a form,
  /// a paragraph of prose). It is NOT the page width - see [contentPadding].
  static const double maxContentWidth = 600.0;

  /// Breakpoints for different device sizes
  static const double mobileBreakpoint = 600.0;
  static const double tabletBreakpoint = 900.0;
  static const double desktopBreakpoint = 1200.0;

  /// Get screen width
  static double screenWidth(BuildContext context) {
    return MediaQuery.of(context).size.width;
  }

  /// Get screen height
  static double screenHeight(BuildContext context) {
    return MediaQuery.of(context).size.height;
  }

  /// Check if device is mobile
  static bool isMobile(BuildContext context) {
    return screenWidth(context) < mobileBreakpoint;
  }

  /// Check if device is tablet
  static bool isTablet(BuildContext context) {
    final width = screenWidth(context);
    return width >= mobileBreakpoint && width < tabletBreakpoint;
  }

  /// Check if device is desktop
  static bool isDesktop(BuildContext context) {
    return screenWidth(context) >= desktopBreakpoint;
  }

  /// Get responsive width based on design width
  /// Example: width(20) returns proportional width for 20px on design
  static double width(BuildContext context, double designWidth) {
    final screenWidth = MediaQuery.of(context).size.width;
    return (designWidth / _designWidth) * screenWidth;
  }

  /// Get responsive height based on design height
  /// Example: height(20) returns proportional height for 20px on design
  static double height(BuildContext context, double designHeight) {
    final screenHeight = MediaQuery.of(context).size.height;
    return (designHeight / _designHeight) * screenHeight;
  }

  /// Get responsive font size
  static double fontSize(BuildContext context, double designSize) {
    final screenWidth = MediaQuery.of(context).size.width;
    return (designSize / _designWidth) * screenWidth;
  }

  /// Get responsive horizontal padding
  /// Returns larger padding on larger screens
  static double horizontalPadding(BuildContext context) {
    final width = screenWidth(context);
    if (width >= desktopBreakpoint) {
      return 48.0;
    } else if (width >= tabletBreakpoint) {
      return 32.0;
    } else if (width >= mobileBreakpoint) {
      return 24.0;
    } else {
      return 20.0;
    }
  }

  /// Get responsive vertical spacing
  static double verticalSpacing(BuildContext context, double baseSpacing) {
    return height(context, baseSpacing);
  }

  /// Horizontal gutters for page content.
  ///
  /// This used to CENTRE content inside a 600px column on anything wider,
  /// which is why the app still looked like a phone pasted into the middle of
  /// a browser no matter what the outer layout did - the cap was applied here,
  /// several layers below it.
  ///
  /// Pages now fill the width and get scaled gutters instead. Density on wide
  /// viewports is handled by reflowing content into columns (AdaptiveColumns),
  /// which is what actually uses the extra room; a wider single column would
  /// only make each card a longer strip.
  static EdgeInsets contentPadding(BuildContext context) {
    return EdgeInsets.symmetric(horizontal: horizontalPadding(context));
  }

  /// Get responsive spacing value
  /// Automatically scales spacing based on screen size
  static double spacing(BuildContext context, SpacingSize size) {
    final double baseValue;
    switch (size) {
      case SpacingSize.xxs:
        baseValue = 4.0;
        break;
      case SpacingSize.xs:
        baseValue = 8.0;
        break;
      case SpacingSize.sm:
        baseValue = 12.0;
        break;
      case SpacingSize.md:
        baseValue = 16.0;
        break;
      case SpacingSize.lg:
        baseValue = 20.0;
        break;
      case SpacingSize.xl:
        baseValue = 24.0;
        break;
      case SpacingSize.xxl:
        baseValue = 32.0;
        break;
      case SpacingSize.xxxl:
        baseValue = 40.0;
        break;
    }

    return height(context, baseValue);
  }

  /// Get responsive border radius
  static double borderRadius(BuildContext context, double designRadius) {
    return width(context, designRadius);
  }

  /// Get responsive icon size
  static double iconSize(BuildContext context, IconSizeType type) {
    final double baseSize;
    switch (type) {
      case IconSizeType.small:
        baseSize = 16.0;
        break;
      case IconSizeType.medium:
        baseSize = 24.0;
        break;
      case IconSizeType.large:
        baseSize = 32.0;
        break;
      case IconSizeType.xlarge:
        baseSize = 48.0;
        break;
    }

    return width(context, baseSize);
  }

  /// Get responsive avatar size
  static double avatarSize(BuildContext context, AvatarSizeType type) {
    final double baseSize;
    switch (type) {
      case AvatarSizeType.small:
        baseSize = 32.0;
        break;
      case AvatarSizeType.medium:
        baseSize = 40.0;
        break;
      case AvatarSizeType.large:
        baseSize = 50.0;
        break;
      case AvatarSizeType.xlarge:
        baseSize = 64.0;
        break;
    }

    return width(context, baseSize);
  }
}

/// Spacing size enum for consistent spacing
enum SpacingSize {
  xxs, // 4px
  xs, // 8px
  sm, // 12px
  md, // 16px
  lg, // 20px
  xl, // 24px
  xxl, // 32px
  xxxl, // 40px
}

/// Icon size types
enum IconSizeType {
  small, // 16px
  medium, // 24px
  large, // 32px
  xlarge, // 48px
}

/// Avatar size types
enum AvatarSizeType {
  small, // 32px
  medium, // 40px
  large, // 50px
  xlarge, // 64px
}

/// Extension on BuildContext for easy access to responsive utils
extension ResponsiveContext on BuildContext {
  ResponsiveUtils get responsive => ResponsiveUtils();

  double get screenWidth => MediaQuery.of(this).size.width;
  double get screenHeight => MediaQuery.of(this).size.height;

  bool get isMobile => ResponsiveUtils.isMobile(this);
  bool get isTablet => ResponsiveUtils.isTablet(this);
  bool get isDesktop => ResponsiveUtils.isDesktop(this);

  EdgeInsets get contentPadding => ResponsiveUtils.contentPadding(this);
  double get horizontalPadding => ResponsiveUtils.horizontalPadding(this);
}
