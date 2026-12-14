import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/providers/language/locale_provider.dart';

class LanguageChangeWidget extends StatefulWidget {
  const LanguageChangeWidget({super.key});

  @override
  State<LanguageChangeWidget> createState() => _LanguageChangeWidgetState();
}

class _LanguageChangeWidgetState extends State<LanguageChangeWidget>
    with SingleTickerProviderStateMixin {
  // Language mapping with codes and translation keys
  final Map<String, String> languages = {
    'en': 'english',
    'ar': 'arabic',
    'es': 'spanish',
    'hi': 'hindi',
    'zh': 'chinese',
  };
  late AnimationController _animationController;
  late List<Animation<double>> _itemAnimations;

  @override
  void initState() {
    super.initState();
    _animationController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 600),
    );

    // Create staggered animations for each language option
    _itemAnimations = List.generate(languages.length, (index) {
      return Tween<double>(begin: 0.0, end: 1.0).animate(
        CurvedAnimation(
          parent: _animationController,
          curve: Interval(
            index * 0.15,
            (index * 0.15) + 0.3,
            curve: Curves.easeOutCubic,
          ),
        ),
      );
    });

    // Start animations when widget is built
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _animationController.forward();
    });
  }

  @override
  void dispose() {
    _animationController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Consumer<LocaleProvider>(
      builder: (context, localeProvider, _) {
        return AnimatedBuilder(
          animation: _animationController,
          builder: (context, child) {
            return Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children:
                  languages.entries.toList().asMap().entries.map((mapEntry) {
                    final index = mapEntry.key;
                    final entry = mapEntry.value;
                    return _buildAnimatedItem(
                      animation: _itemAnimations[index],
                      child: Column(
                        children: [
                          _languageOption(
                            entry.value.tr(),
                            entry.key,
                            localeProvider,
                          ),
                          SizedBox(height: 22),
                        ],
                      ),
                    );
                  }).toList(),
            );
          },
        );
      },
    );
  }

  Widget _buildAnimatedItem({
    required Animation<double> animation,
    required Widget child,
  }) {
    return FadeTransition(
      opacity: animation,
      child: SlideTransition(
        position: Tween<Offset>(
          begin: const Offset(0, 0.15),
          end: Offset.zero,
        ).animate(
          CurvedAnimation(parent: animation, curve: Curves.easeOutCubic),
        ),
        child: child,
      ),
    );
  }

  Widget _languageOption(
    String language,
    String languageCode,
    LocaleProvider localeProvider,
  ) {
    bool isSelected = localeProvider.locale.languageCode == languageCode;
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return GestureDetector(
      onTap: () async {
        // Change language using LocaleProvider
        switch (languageCode) {
          case 'en':
            await localeProvider.setLocale(const Locale('en'), context);
            break;
          case 'ar':
            await localeProvider.setLocale(const Locale('ar'), context);
            break;
          case 'es':
            await localeProvider.setLocale(const Locale('es'), context);
            break;
          case 'hi':
            await localeProvider.setLocale(const Locale('hi'), context);
            break;
          case 'zh':
            await localeProvider.setLocale(const Locale('zh'), context);
            break;
        }
      },
      child: Container(
        padding: EdgeInsets.only(right: 20),
        decoration: BoxDecoration(borderRadius: BorderRadius.circular(8)),
        child: Row(
          children: [
            Container(
              width: 20,
              height: 20,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                border: Border.all(
                  color:
                      isSelected
                          ? Color(0xFF7A63FF)
                          : (isDarkMode
                              ? Colors.grey.shade700
                              : Color(0xFFD6E2EF)),
                  width: 1,
                ),
                color:
                    isSelected
                        ? Color(0xFF7A63FF)
                        : (isDarkMode ? Colors.grey.shade800 : Colors.white),
              ),
              child:
                  isSelected
                      ? Icon(Icons.check, size: 16, color: Colors.white)
                      : null,
            ),
            SizedBox(width: 8.0),
            Text(
              language,
              style: TextStyle(
                fontSize: 14,
                color: theme.textTheme.bodyMedium?.color,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
