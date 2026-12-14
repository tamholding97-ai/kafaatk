import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:easy_localization/easy_localization.dart';

class LocaleProvider extends ChangeNotifier {
  Locale _locale = const Locale('en');
  static const String _localeKey = 'app_locale';

  Locale get locale => _locale;

  // Initialize locale from saved preference
  Future<void> initializeLocale() async {
    final prefs = await SharedPreferences.getInstance();
    final savedLocaleCode = prefs.getString(_localeKey);
    if (savedLocaleCode != null) {
      _locale = Locale(savedLocaleCode);
      notifyListeners();
    }
  }

  Future<void> setLocale(Locale locale, BuildContext context) async {
    if (_locale != locale) {
      _locale = locale;

      // Save to preferences first
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(_localeKey, locale.languageCode);

      // Update EasyLocalization context only if still mounted
      if (context.mounted) {
        await context.setLocale(locale);
      }

      // Notify listeners to trigger rebuilds
      notifyListeners();
    }
  }

  void setEnglish(BuildContext context) {
    setLocale(const Locale('en'), context);
  }

  void setArabic(BuildContext context) {
    setLocale(const Locale('ar'), context);
  }

  void setSpanish(BuildContext context) {
    setLocale(const Locale('es'), context);
  }

  void setHindi(BuildContext context) {
    setLocale(const Locale('hi'), context);
  }

  void setChinese(BuildContext context) {
    setLocale(const Locale('zh'), context);
  }

  bool get isEnglish => _locale.languageCode == 'en';
  bool get isArabic => _locale.languageCode == 'ar';
  bool get isSpanish => _locale.languageCode == 'es';
  bool get isHindi => _locale.languageCode == 'hi';
  bool get isChinese => _locale.languageCode == 'zh';

  @override
  void dispose() {
    // Clean up any resources if needed in the future
    super.dispose();
  }
}
