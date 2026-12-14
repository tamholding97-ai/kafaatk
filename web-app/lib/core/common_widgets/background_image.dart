import 'package:flutter/material.dart';
import '../constants/app_images.dart';

class BackgroundImage extends StatelessWidget {
  final String? backgroundImage;

  const BackgroundImage({super.key, this.backgroundImage});

  @override
  Widget build(BuildContext context) {
    // Get current theme brightness
    final brightness = Theme.of(context).brightness;
    final isDarkMode = brightness == Brightness.dark;

    // Use dark background image if in dark mode, otherwise use light
    final defaultImage =
        isDarkMode ? AppImages.backgroundImageDark : AppImages.backgroundImage;

    return Positioned.fill(
      child: Image.asset(backgroundImage ?? defaultImage, fit: BoxFit.cover),
    );
  }
}
