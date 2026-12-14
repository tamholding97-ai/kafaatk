import 'dart:ui';
import 'package:flutter/material.dart';
import 'app_spacing.dart';

class AppCard extends StatelessWidget {
  final Widget child;
  final double? height;
  final double? width;
  final EdgeInsetsGeometry? padding;
  final EdgeInsetsGeometry? margin;
  final bool showBorder;
  final BorderRadius? radiuss;
  final BoxShape? shape;
  final double blur;

  const AppCard({
    super.key,
    required this.child,
    this.padding,
    this.radiuss,
    this.margin,
    this.height,
    this.width,
    this.showBorder = true,
    this.shape,
    this.blur = 6,
  });

  @override
  Widget build(BuildContext context) {
    final borderRadius = radiuss ?? BorderRadius.circular(AppSpacing.radiusLg);
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    // Light mode: Keep original glass morphism effect
    if (!isDarkMode) {
      return Container(
        margin: margin ?? EdgeInsets.zero,
        height: height,
        width: width,
        child: ClipRRect(
          borderRadius: borderRadius,
          child: RepaintBoundary(
            child: BackdropFilter(
              filter: ImageFilter.compose(
                outer: ImageFilter.blur(sigmaX: blur, sigmaY: blur),
                inner: ImageFilter.matrix(
                  Matrix4.translationValues(20, 10, 15).storage,
                ),
              ),
              child: Container(
                padding: padding ?? EdgeInsets.zero,
                decoration: BoxDecoration(
                  border: Border.all(
                    color: Colors.white.withAlpha(70),
                    width: 2,
                  ),
                  borderRadius: borderRadius,
                  image: const DecorationImage(
                    image: AssetImage(
                      "assets/background_image/container_background.webp",
                    ),
                    fit: BoxFit.fill,
                    opacity: 0.9,
                  ),
                ),
                child: child,
              ),
            ),
          ),
        ),
      );
    }
    // Dark mode: Enhanced glass morphism with dark theme
    return Container(
      margin: margin ?? EdgeInsets.zero,
      height: height,
      width: width,
      child: ClipRRect(
        borderRadius: borderRadius,
        child: RepaintBoundary(
          child: BackdropFilter(
            filter: ImageFilter.compose(
              outer: ImageFilter.blur(sigmaX: blur, sigmaY: blur),
              inner: ImageFilter.matrix(
                Matrix4.translationValues(20, 10, 15).storage,
              ),
            ),
            child: Container(
              padding: padding ?? EdgeInsets.zero,
              decoration: BoxDecoration(
                color: Colors.white.withAlpha(0),
                border: Border.all(color: Colors.white.withAlpha(15), width: 1),
                borderRadius: borderRadius,
                image: const DecorationImage(
                  image: AssetImage(
                    "assets/background_image/container_background_dark_theme.webp",
                  ),
                  fit: BoxFit.cover,
                  opacity: 1,
                ),
              ),
              child: child,
            ),
          ),
        ),
      ),
    );
  }
}
