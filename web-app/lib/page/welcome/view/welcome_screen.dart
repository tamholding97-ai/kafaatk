import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/common_widgets/background_image.dart';
import 'package:on_hrm/core/constants/app_spacing.dart';
import 'package:on_hrm/core/constants/app_images.dart';
import 'package:on_hrm/page/welcome/view/widget/welcome_bottom_container.dart';
import 'package:on_hrm/core/responsive/adaptive_scaffold.dart';
import 'package:on_hrm/core/responsive/breakpoints.dart';

class WelcomeScreen extends StatelessWidget {
  const WelcomeScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final size = MediaQuery.of(context).size;
    final isVerySmall = size.height < 600 || size.width < 360;
    final isSmall = size.height < 700;

    final double logoSize = isVerySmall ? 120 : (isSmall ? 160 : 200);
    final double illustrationHeight = isVerySmall ? 200 : (isSmall ? 240 : 293);
    final double horizontalPadding =
        size.width < 360 ? AppSpacing.md : AppSpacing.lg;
    final double bottomPadding = size.height < 700 ? 12 : 16;

    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return AdaptiveScaffold(
      contentWidth: ContentWidth.form,
      body: Stack(
        children: [
          BackgroundImage(),
          SafeArea(
            child: Align(
              alignment: Alignment.bottomCenter,
              child: Padding(
                padding: EdgeInsets.fromLTRB(
                  horizontalPadding,
                  0,
                  horizontalPadding,
                  bottomPadding,
                ),
                child: SingleChildScrollView(
                  physics: const ClampingScrollPhysics(),
                  child: ConstrainedBox(
                    constraints: BoxConstraints(maxWidth: 600),
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Semantics(
                          image: true,
                          label: 'hrmAppLogo'.tr(),
                          child: Image.asset(
                            AppImages.appLogo,
                            height: logoSize,
                            width: logoSize,
                            fit: BoxFit.cover,
                          ),
                        ),
                        Semantics(
                          image: true,
                          label: 'hrmAppLogo'.tr(),
                          child: Image.asset(
                            !isDarkMode
                                ? AppImages.welcomeImage
                                : AppImages.welcomeImageDarkTheme,
                            height: illustrationHeight,
                            fit: BoxFit.contain,
                          ),
                        ),
                        SizedBox(height: isVerySmall ? 16 : 24),
                        const WelcomeBottomContainer(),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
