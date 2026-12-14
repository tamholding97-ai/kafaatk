import 'package:flutter/material.dart';

class EmployeeInformationWidget extends StatelessWidget {
  final String imagePath;
  final String? title;
  final String? subtitle;
  final Color? subtitleColor;

  const EmployeeInformationWidget({
    super.key,
    required this.imagePath,
    this.title,
    this.subtitle,
    this.subtitleColor,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Row(
      spacing: 8,
      children: [
        isDarkMode
            ? ColorFiltered(
              colorFilter: const ColorFilter.mode(
                Colors.white,
                BlendMode.srcIn,
              ),
              child: Image.asset(imagePath, width: 14, height: 14),
            )
            : Image.asset(imagePath, width: 14, height: 14),
        Text(
          title ?? "N/A",
          style: TextStyle(
            fontSize: 12,
            fontWeight: FontWeight.w500,
            color: theme.textTheme.bodyMedium?.color,
          ),
        ),
        Text(
          subtitle ?? 'N/A',
          style: TextStyle(
            fontWeight: FontWeight.w400,
            fontSize: 12,
            color: subtitleColor ?? theme.textTheme.bodySmall?.color,
          ),
        ),
      ],
    );
  }
}
