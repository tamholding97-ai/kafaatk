import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

class LeaveRequestDetailsButton extends StatelessWidget {
  const LeaveRequestDetailsButton({super.key});

  @override
  Widget build(BuildContext context) {
    return Row(
      spacing: 8,
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Expanded(
          child: InkWell(
            onTap: () {},
            child: Container(
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(4),
                color: Color(0xFF16B274),
              ),
              padding: EdgeInsets.symmetric(horizontal: 18, vertical: 12),
              child: Center(
                child: Text("approved".tr(), style: AppTextStyles.buttonText),
              ),
            ),
          ),
        ),
        Expanded(
          child: InkWell(
            onTap: () {},
            child: Container(
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(4),
                color: Color(0xFF7A63FF),
              ),
              padding: EdgeInsets.symmetric(horizontal: 18, vertical: 12),
              child: Center(
                child: Text("referred".tr(), style: AppTextStyles.buttonText),
              ),
            ),
          ),
        ),
        Expanded(
          child: InkWell(
            onTap: () {},
            child: Container(
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(4),
                color: Color(0xFFCD4040),
              ),
              padding: EdgeInsets.symmetric(horizontal: 18, vertical: 12),
              child: Center(
                child: Text("rejected".tr(), style: AppTextStyles.buttonText),
              ),
            ),
          ),
        ),
      ],
    );
  }
}
