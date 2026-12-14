import 'package:flutter/material.dart';

class ItemsWidget extends StatelessWidget {
  final String imagePath;

  const ItemsWidget({super.key, required this.imagePath});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Container(
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(30),
        border: Border.all(
          color:
              isDarkMode ? Colors.white.withValues(alpha: 0.2) : Colors.white,
        ),
      ),
      child: Image.asset(imagePath, height: 32, width: 32),
    );
  }
}
