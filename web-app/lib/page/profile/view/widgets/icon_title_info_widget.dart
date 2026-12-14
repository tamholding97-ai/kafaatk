import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

class IconTitleInfoWidget extends StatelessWidget {
  final String? icon;
  final String? title;
  final String? info;
  final String? titleTrail;
  const IconTitleInfoWidget({
    super.key,
    this.title,
    this.titleTrail,
    required this.icon,
    this.info,
  });

  @override
  Widget build(BuildContext context) {
    final textTheme = Theme.of(context).textTheme;
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Row(
      //spacing: AppSpacing.sm,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          spacing: 4,
          crossAxisAlignment: CrossAxisAlignment.center,
          children: [
            isDarkMode
                ? ColorFiltered(
                  colorFilter: const ColorFilter.mode(
                    Colors.white,
                    BlendMode.srcIn,
                  ),
                  child: Image.asset(icon ?? "", width: 16),
                )
                : Image.asset(icon ?? "", width: 15),
            SizedBox(width: 2),
            Text(title ?? '', style: AppTextStyles.titleSm),
            Text('colon'.tr()),
          ],
        ),
        Flexible(
          child: Text(
            info ?? "",
            style: AppTextStyles.body100,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
          ),
        ),
        if (titleTrail != null && titleTrail!.isNotEmpty) ...[
          SizedBox(width: 3),
          Text(titleTrail ?? "", style: textTheme.bodySmall),
        ],
      ],
    );
  }
}
