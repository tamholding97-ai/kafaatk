import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/common_widgets/error_screen.dart';
import 'package:on_hrm/core/common_widgets/background_image.dart';
import 'package:on_hrm/core/core.dart';
import 'package:on_hrm/core/providers/profile/profile_provider.dart';
import 'package:on_hrm/page/profile/view/widgets/awardwidget.dart';
import 'package:on_hrm/page/profile/view/widgets/otherinfowidget.dart';
import 'package:on_hrm/page/profile/view/widgets/professional_info_widget.dart';
import 'package:on_hrm/page/profile/view/widgets/profiletopbar.dart';
import 'package:on_hrm/page/profile/view/widgets/top_profile_card.dart';
import 'package:on_hrm/page/profile/view/widgets/profile_shimmer.dart';
import 'package:on_hrm/core/common_widgets/animated_section.dart';
import 'package:on_hrm/core/responsive/adaptive_scaffold.dart';
import 'package:on_hrm/core/responsive/breakpoints.dart';

class ProfilePage extends StatefulWidget {
  const ProfilePage({super.key});

  @override
  State<ProfilePage> createState() => _ProfilePageState();
}

class _ProfilePageState extends State<ProfilePage> {
  bool _hasAnimated = false;

  @override
  void initState() {
    super.initState();
    // Initialize profile data when screen loads
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final provider = Provider.of<ProfileProvider>(context, listen: false);
      provider.fetchProfileInfo();
    });
  }

  @override
  Widget build(BuildContext context) {
    return AdaptiveScaffold(
      contentWidth: ContentWidth.fill,
      extendBodyBehindAppBar: true,
      body: SizedBox.expand(
        child: Stack(
          children: [
            // Background image fills the entire screen
            BackgroundImage(),
            SafeArea(
              child: Consumer<ProfileProvider>(
                builder: (context, provider, child) {
                  return RefreshIndicator(
                    onRefresh: () => provider.refreshProfileInfo(),
                    child: SingleChildScrollView(
                      physics: const AlwaysScrollableScrollPhysics(),
                      child: Padding(
                        padding: const EdgeInsets.symmetric(
                          horizontal: AppSpacing.radiusX,
                        ),
                        child: Column(
                          spacing: AppSpacing.md,
                          children: [
                            SizedBox(height: 2),
                            // Animated Top Bar
                            AnimatedHomeTopBar(
                              delay: _hasAnimated ? 0 : 0,
                              skipAnimation: _hasAnimated,
                              child: ProfileTopbar(
                                awardCount: provider.awardCount,
                              ),
                            ),

                            // Show shimmer while loading
                            if (provider.isLoading)
                              const ProfileShimmer()
                            // Show error state
                            else if (provider.errorMessage != null)
                              ErrorScreen(
                                technicalError: provider.errorMessage,
                                onRetry: () => provider.refreshProfileInfo(),
                              )
                            // Show profile data with animations
                            else if (provider.profileInfo != null) ...[
                              // Mark animations as complete after data loads
                              Builder(
                                builder: (context) {
                                  if (!_hasAnimated) {
                                    // Last animation: 400ms delay + 650ms duration = 1050ms, add buffer
                                    Future.delayed(
                                      const Duration(milliseconds: 1200),
                                      () {
                                        if (mounted) {
                                          setState(() {
                                            _hasAnimated = true;
                                          });
                                        }
                                      },
                                    );
                                  }
                                  return const SizedBox.shrink();
                                },
                              ),
                              AnimatedSection(
                                delay: _hasAnimated ? 0 : 100,
                                skipAnimation: _hasAnimated,
                                duration: const Duration(milliseconds: 700),
                                curve: Curves.easeOutCubic,
                                slideOffset: 40.0,
                                child: TopProfileCard(
                                  profileInfo: provider.profileInfo!,
                                ),
                              ),
                              AnimatedSection(
                                delay: _hasAnimated ? 0 : 200,
                                skipAnimation: _hasAnimated,
                                duration: const Duration(milliseconds: 650),
                                curve: Curves.easeOutCubic,
                                slideOffset: 35.0,
                                child: ProfessionalInfoWidget(
                                  backgroundColor: Theme.of(
                                    context,
                                  ).cardColor.withValues(alpha: 0.3),
                                  profileInfo: provider.profileInfo!,
                                ),
                              ),
                              AnimatedSection(
                                delay: _hasAnimated ? 0 : 300,
                                skipAnimation: _hasAnimated,
                                duration: const Duration(milliseconds: 650),
                                curve: Curves.easeOutCubic,
                                slideOffset: 35.0,
                                child: OtherInfoWidget(
                                  backgroundColor: Theme.of(
                                    context,
                                  ).cardColor.withValues(alpha: 0.3),
                                  profileInfo: provider.profileInfo!,
                                ),
                              ),
                              AnimatedSection(
                                delay: _hasAnimated ? 0 : 400,
                                skipAnimation: _hasAnimated,
                                duration: const Duration(milliseconds: 650),
                                curve: Curves.easeOutCubic,
                                slideOffset: 35.0,
                                child: AwardWidget(
                                  awards: provider.awards ?? [],
                                ),
                              ),
                            ],
                            const SizedBox(height: 100),
                          ],
                        ),
                      ),
                    ),
                  );
                },
              ),
            ),
          ],
        ),
      ),
    );
  }
}
