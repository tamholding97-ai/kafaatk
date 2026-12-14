import 'package:easy_localization/easy_localization.dart';
import 'package:flutter/material.dart';
import 'package:on_hrm/core/common_widgets/background_image.dart';
import 'package:on_hrm/core/providers/splash/splash_provider.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/responsive/adaptive_scaffold.dart';
import 'package:on_hrm/core/responsive/breakpoints.dart';

class SplashPage extends StatefulWidget {
  const SplashPage({super.key});

  @override
  State<SplashPage> createState() => _SplashPageState();
}

class _SplashPageState extends State<SplashPage> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      context.read<SplashProvider>().initialize(context);
    });
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;
    final imagePath =
        isDarkMode
            ? "assets/app_logo/icon_app_dark.gif"
            : "assets/app_logo/app_icon.gif";

    return ChangeNotifierProvider(
      create: (context) => SplashProvider(),
      child: Stack(
        children: [
          BackgroundImage(),
          AdaptiveScaffold(
      contentWidth: ContentWidth.form,
            backgroundColor: Colors.transparent,
            body: Center(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                mainAxisSize: MainAxisSize.min,
                children: [
                  Padding(
                    padding: const EdgeInsets.only(left: 0.0),
                    child: Semantics(
                      image: true,
                      label: 'hrmAppLogo'.tr(),
                      child: Image.asset(
                        imagePath,
                        height: 350,
                        fit: BoxFit.contain,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
