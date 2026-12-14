import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_spacing.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:on_hrm/core/models/profile_info/profile_info_model.dart';

class AwardWidget extends StatelessWidget {
  final List<Award> awards;

  const AwardWidget({super.key, required this.awards});

  @override
  Widget build(BuildContext context) {
    return Column(
      spacing: AppSpacing.gapXl,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text("award".tr(), style: AppTextStyles.heading3),
        AppCard(
          padding: EdgeInsets.all(AppSpacing.lg),
          child:
              awards.isEmpty
                  ? Center(
                    child: Text(
                      'no_awards_yet'.tr(),
                      style: AppTextStyles.body2.copyWith(color: Colors.grey),
                    ),
                  )
                  : Row(
                    children:
                        awards.asMap().entries.map((entry) {
                          final index = entry.key;
                          final award = entry.value;
                          final isLast = index == awards.length - 1;

                          return Padding(
                            padding: EdgeInsetsDirectional.only(
                              end: isLast ? 0.0 : 24.0,
                            ),
                            child:
                                award.badge != null && award.badge!.isNotEmpty
                                    ? CachedNetworkImage(
                                      imageUrl: award.badge!,
                                      height: 32,
                                      width: 32,
                                      fit: BoxFit.contain,
                                      placeholder:
                                          (context, url) => SizedBox(
                                            height: 32,
                                            width: 32,
                                            child: Center(
                                              child: CircularProgressIndicator(
                                                strokeWidth: 2,
                                              ),
                                            ),
                                          ),
                                      errorWidget:
                                          (context, url, error) => Icon(
                                            Icons.emoji_events,
                                            size: 32,
                                            color: Colors.amber,
                                          ),
                                    )
                                    : Icon(
                                      Icons.emoji_events,
                                      size: 32,
                                      color: Colors.amber,
                                    ),
                          );
                        }).toList(),
                  ),
        ),
      ],
    );
  }
}
