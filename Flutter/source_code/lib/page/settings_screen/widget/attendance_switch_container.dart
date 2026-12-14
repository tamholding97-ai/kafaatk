import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/page/settings_screen/widget/switch_button_widget.dart';

class AttendanceSwitchContainer extends StatelessWidget {
  const AttendanceSwitchContainer({super.key});

  @override
  Widget build(BuildContext context) {
    return AppCard(
      child: Row(
        children: [
          Text('Default'),
          SizedBox(width: 8),
          SwitchButtonWidget(onToggled: (bool isToggled) {}),
        ],
      ),
    );
  }
}
