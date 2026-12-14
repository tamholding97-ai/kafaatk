import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_images.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

class Special {
  String subTitle;
  String images;

  Special({required this.subTitle, required this.images});
}

class SpecialAttendance extends StatelessWidget {
  final String title;
  final String? subTitle;
  final String? trailTitle;

  const SpecialAttendance({
    super.key,
    required this.title,
    this.subTitle,
    this.trailTitle,
  });

  @override
  Widget build(BuildContext context) {
    final List<Special> infos = [
      Special(subTitle: "Face", images: AppImages.face),
      Special(subTitle: "QR Code", images: AppImages.qr),
      Special(subTitle: "NFC", images: AppImages.nfc),
    ];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Column(
              spacing: 1,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, style: AppTextStyles.heading3),
                if (subTitle?.isNotEmpty ?? false)
                  Text(subTitle!, style: AppTextStyles.body3),
              ],
            ),
            Text(trailTitle ?? "", style: AppTextStyles.body3),
          ],
        ),
        SizedBox(height: 12),
        AppCard(
          padding: EdgeInsets.all(20),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceEvenly,
            children: [
              for (int i = 0; i < infos.length; i++)
                Flexible(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.center,
                    children: [
                      AppCard(
                        shape: BoxShape.circle,
                        width: 48,
                        height: 48,
                        padding: EdgeInsets.symmetric(
                          horizontal: 12,
                          vertical: 12,
                        ),
                        child: Image.asset(
                          infos[i].images,
                          height: 24,
                          width: 24,
                          fit: BoxFit.contain,
                        ),
                      ),
                      SizedBox(height: 8),
                      Text(
                        infos[i].subTitle,
                        textAlign: TextAlign.center,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                  ),
                ),
            ],
          ),
        ),
        SizedBox(height: 12),
      ],
    );
  }
}
