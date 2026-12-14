import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/providers/theme/theme_provider.dart';

class ThemeModeWidget extends StatefulWidget {
  const ThemeModeWidget({super.key});

  @override
  State<ThemeModeWidget> createState() => _ThemeModeWidgetState();
}

class _ThemeModeWidgetState extends State<ThemeModeWidget>
    with SingleTickerProviderStateMixin {
  late AnimationController _animationController;
  late List<Animation<double>> _itemAnimations;

  @override
  void initState() {
    super.initState();
    _animationController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 500),
    );

    // Create staggered animations for each theme option
    _itemAnimations = List.generate(3, (index) {
      return Tween<double>(begin: 0.0, end: 1.0).animate(
        CurvedAnimation(
          parent: _animationController,
          curve: Interval(
            index * 0.2,
            (index * 0.2) + 0.4,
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
    return Consumer<ThemeProvider>(
      builder: (context, themeProvider, _) {
        return AnimatedBuilder(
          animation: _animationController,
          builder: (context, child) {
            return Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _buildAnimatedItem(
                  animation: _itemAnimations[0],
                  child: _themeOption(
                    context,
                    'light_theme'.tr(),
                    ThemeMode.light,
                    themeProvider,
                  ),
                ),
                const SizedBox(height: 22),
                _buildAnimatedItem(
                  animation: _itemAnimations[1],
                  child: _themeOption(
                    context,
                    'dark_theme'.tr(),
                    ThemeMode.dark,
                    themeProvider,
                  ),
                ),
                const SizedBox(height: 22),
                _buildAnimatedItem(
                  animation: _itemAnimations[2],
                  child: _themeOption(
                    context,
                    'system_theme'.tr(),
                    ThemeMode.system,
                    themeProvider,
                  ),
                ),
              ],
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

  Widget _themeOption(
    BuildContext context,
    String themeName,
    ThemeMode themeMode,
    ThemeProvider themeProvider,
  ) {
    bool isSelected = themeProvider.themeMode == themeMode;
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return GestureDetector(
      onTap: () {
        themeProvider.setThemeMode(themeMode);
      },
      child: Container(
        padding: const EdgeInsets.only(right: 20),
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
                          ? const Color(0xFF7A63FF)
                          : (isDarkMode
                              ? Colors.grey.shade700
                              : const Color(0xFFD6E2EF)),
                  width: 1,
                ),
                color:
                    isSelected
                        ? const Color(0xFF7A63FF)
                        : (isDarkMode ? Colors.grey.shade800 : Colors.white),
              ),
              child:
                  isSelected
                      ? const Icon(Icons.check, size: 16, color: Colors.white)
                      : null,
            ),
            const SizedBox(width: 8.0),
            Text(
              themeName,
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
