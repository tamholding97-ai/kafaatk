import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_spacing.dart';
import 'attendance_switch_container.dart';
import 'items_widget.dart';

class ExpandAttendanceWidget extends StatelessWidget {
  const ExpandAttendanceWidget({super.key});

  @override
  Widget build(BuildContext context) {
    return Column(
      spacing: AppSpacing.md,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          spacing: AppSpacing.sm,
          children: [
            Row(
              children: [
                ItemsWidget(imagePath: 'assets/app_icons/normal.webp'),
                SizedBox(width: 8),
                Text('Normal'),
              ],
            ),
            Row(children: [AttendanceSwitchContainer()]),
          ],
        ),
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          spacing: AppSpacing.sm,
          children: [
            Row(
              children: [
                ItemsWidget(imagePath: 'assets/app_icons/biometric.webp'),
                SizedBox(width: 8),
                Text('Biometric'),
              ],
            ),

            Row(children: [AttendanceSwitchContainer()]),
          ],
        ),
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          spacing: AppSpacing.sm,
          children: [
            Row(
              children: [
                ItemsWidget(imagePath: 'assets/app_icons/qr.webp'),
                SizedBox(width: 8),
                Text('QR attendance'),
              ],
            ),
            Row(children: [AttendanceSwitchContainer()]),
          ],
        ),
      ],
    );
  }
}
