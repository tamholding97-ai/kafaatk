import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/common_widgets/app_button.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:on_hrm/core/constants/app_spacing.dart';
import 'package:go_router/go_router.dart';
import 'package:on_hrm/core/router/routes.dart';

class WelcomeBottomContainer extends StatelessWidget {
  const WelcomeBottomContainer({super.key});

  @override
  Widget build(BuildContext context) {
    return AppCard(
      margin: EdgeInsets.only(bottom: 20),
      padding: const EdgeInsets.symmetric(
        horizontal: AppSpacing.lg,
        vertical: AppSpacing.lg,
      ),
      child: Column(
        children: [
          Text(
            'welcomeTitle'.tr(),
            textScaler:
                MediaQuery.of(context).size.height < 900
                    ? const TextScaler.linear(0.8)
                    : const TextScaler.linear(1.0),
            style: AppTextStyles.heading6.copyWith(fontWeight: FontWeight.bold),
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: AppSpacing.xl),
          AppButton(
            title: 'getStarted'.tr(),
            onTap: () => context.push(AppRoute.login),
            spacing: 8,
            icon: const Icon(
              color: AppColors.white,
              size: AppSpacing.icon3xl,
              Icons.arrow_forward,
            ),
          ),
        ],
      ),
    );
  }
}
