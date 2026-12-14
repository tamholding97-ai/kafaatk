import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_card.dart';

class SettingsRedirectCardWidget extends StatelessWidget {
  final String? title;
  final String imagePath;
  final Function() onTap;

  const SettingsRedirectCardWidget({
    super.key,
    this.title,
    required this.imagePath,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        AppCard(
          child: ListTile(
            onTap: onTap,
            shape: Border(),
            title: Text(
              title ?? '',
              style: TextStyle(
                fontWeight: FontWeight.w500,
                fontSize: 14,
                color: Theme.of(context).textTheme.titleMedium?.color,
              ),
            ),
            leading: Image.asset(
              imagePath,
              width: 24,
              height: 24,
              color: Theme.of(context).iconTheme.color,
            ),
            trailing: Icon(
              Icons.arrow_forward_ios_outlined,
              size: 16,
              color: Theme.of(context).iconTheme.color,
            ),
          ),
        ),
      ],
    );
  }
}
