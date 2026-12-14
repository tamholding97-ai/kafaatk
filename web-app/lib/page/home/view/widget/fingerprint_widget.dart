import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/page/home/view/widget/universal_action_button.dart';

class FingerprintWidget extends StatelessWidget {
  final String selectedTab;
  final GlobalKey? buttonKey;

  const FingerprintWidget({
    super.key,
    required this.selectedTab,
    this.buttonKey,
  });

  @override
  Widget build(BuildContext context) {
    return AppCard(
      key: buttonKey,
      radiuss: BorderRadius.circular(8),
      padding: EdgeInsets.all(14),
      child: AspectRatio(
        aspectRatio: 1.0,
        child: UniversalActionButton(selectedTab: selectedTab),
      ),
    );
  }
}
