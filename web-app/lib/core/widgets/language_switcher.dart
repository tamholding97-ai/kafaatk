import 'package:flutter/material.dart';
import 'package:on_hrm/core/providers/language/locale_provider.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:on_hrm/core/constants/app_spacing.dart';
import 'package:easy_localization/easy_localization.dart';

class LanguageSwitcher extends StatelessWidget {
  const LanguageSwitcher({super.key});

  @override
  Widget build(BuildContext context) {
    final localeProvider = Provider.of<LocaleProvider>(context);
    final currentLocale = localeProvider.locale;

    return PopupMenuButton<Locale>(
      icon: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(
            currentLocale.languageCode == 'en' ? '🇺🇸' : '🇸🇦',
            style: const TextStyle(fontSize: 16),
          ),
          const SizedBox(width: 4),
          const Icon(
            Icons.language,
            color: AppColors.black,
            size: AppSpacing.iconMd,
          ),
        ],
      ),
      tooltip: 'changeLanguage'.tr(),
      onSelected: (Locale locale) {
        localeProvider.setLocale(locale, context);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              '${'languageChangedTo'.tr()} ${locale.languageCode == 'en' ? 'english'.tr() : 'arabic'.tr()}',
            ),
            duration: const Duration(seconds: 2),
          ),
        );
      },
      itemBuilder:
          (BuildContext context) => [
            PopupMenuItem<Locale>(
              value: const Locale('en'),
              child: Row(
                children: [
                  const Text('🇺🇸', style: TextStyle(fontSize: 20)),
                  const SizedBox(width: AppSpacing.sm),
                  Text(
                    'english'.tr(),
                    style: AppTextStyles.body2.copyWith(
                      color:
                          currentLocale.languageCode == 'en'
                              ? AppColors.primaryColor
                              : AppColors.black,
                      fontWeight:
                          currentLocale.languageCode == 'en'
                              ? FontWeight.w600
                              : FontWeight.normal,
                    ),
                  ),
                ],
              ),
            ),
            PopupMenuItem<Locale>(
              value: const Locale('ar'),
              child: Row(
                children: [
                  const Text('🇸🇦', style: TextStyle(fontSize: 20)),
                  const SizedBox(width: AppSpacing.sm),
                  Text(
                    'arabic'.tr(),
                    style: AppTextStyles.body2.copyWith(
                      color:
                          currentLocale.languageCode == 'ar'
                              ? AppColors.primaryColor
                              : AppColors.black,
                      fontWeight:
                          currentLocale.languageCode == 'ar'
                              ? FontWeight.w600
                              : FontWeight.normal,
                    ),
                  ),
                ],
              ),
            ),
          ],
    );
  }
}
