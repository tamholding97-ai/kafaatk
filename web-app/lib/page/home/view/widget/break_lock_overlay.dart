import 'dart:ui';
import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_spacing.dart';
import 'package:on_hrm/core/providers/home/home_provider.dart';
import 'package:on_hrm/page/home/view/widget/universal_action_button.dart';
import 'package:on_hrm/core/responsive/adaptive_scaffold.dart';
import 'package:on_hrm/core/responsive/breakpoints.dart';

class BreakLockOverlay extends StatefulWidget {
  final Widget child;

  const BreakLockOverlay({super.key, required this.child});

  @override
  State<BreakLockOverlay> createState() => _BreakLockOverlayState();
}

class _BreakLockOverlayState extends State<BreakLockOverlay>
    with SingleTickerProviderStateMixin {
  late AnimationController _animationController;
  late Animation<double> _fadeAnimation;
  late Animation<double> _scaleAnimation;

  @override
  void initState() {
    super.initState();
    _animationController = AnimationController(
      duration: const Duration(milliseconds: 600),
      vsync: this,
    );

    _fadeAnimation = Tween<double>(begin: 0.0, end: 1.0).animate(
      CurvedAnimation(parent: _animationController, curve: Curves.easeOut),
    );

    _scaleAnimation = Tween<double>(begin: 0.8, end: 1.0).animate(
      CurvedAnimation(parent: _animationController, curve: Curves.easeOutBack),
    );

    _animationController.forward();
  }

  @override
  void dispose() {
    _animationController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Consumer<HomeProvider>(
      builder: (context, homeProvider, child) {
        // Not `breakInfo.isInBreak` directly - see HomeProvider.isLockedOnBreak.
        // This overlay covers the entire app, so whatever drives it has to
        // account for a break the server will not close.
        final isOnBreak = homeProvider.isLockedOnBreak;

        // Handle animation
        if (isOnBreak &&
            _animationController.status != AnimationStatus.completed) {
          _animationController.forward();
        } else if (!isOnBreak &&
            _animationController.status != AnimationStatus.dismissed) {
          _animationController.reverse();
        }

        return AdaptiveScaffold(
      contentWidth: ContentWidth.fill,
          body: Stack(
            children: [
              widget.child,
              if (isOnBreak)
                Positioned.fill(
                  child: FadeTransition(
                    opacity: _fadeAnimation,
                    child: Container(
                      decoration: BoxDecoration(
                        gradient: LinearGradient(
                          begin: Alignment.topCenter,
                          end: Alignment.bottomCenter,
                          colors: [
                            Colors.black.withValues(alpha: 0.85),
                            Colors.black.withValues(alpha: 0.90),
                            Colors.black.withValues(alpha: 0.95),
                          ],
                        ),
                      ),
                      child: SafeArea(
                        child: SingleChildScrollView(
                          child: Padding(
                            padding: const EdgeInsets.symmetric(
                              horizontal: AppSpacing.xl,
                            ),
                            child: Column(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                SizedBox(
                                  height:
                                      MediaQuery.of(context).size.height * 0.04,
                                ),

                                // Animated Icon Container with Glow Effect
                                ScaleTransition(
                                  scale: _scaleAnimation,
                                  child: Container(
                                    decoration: BoxDecoration(
                                      shape: BoxShape.circle,
                                      gradient: RadialGradient(
                                        colors: [
                                          AppColors.breakEndColor.withValues(
                                            alpha: 0.3,
                                          ),
                                          AppColors.breakEndColor.withValues(
                                            alpha: 0.1,
                                          ),
                                          Colors.transparent,
                                        ],
                                      ),
                                    ),
                                    child: Container(
                                      padding: const EdgeInsets.all(
                                        AppSpacing.xl,
                                      ),
                                      decoration: BoxDecoration(
                                        color: AppColors.breakEndColor
                                            .withValues(alpha: 0.15),
                                        shape: BoxShape.circle,
                                        border: Border.all(
                                          color: AppColors.breakEndColor
                                              .withValues(alpha: 0.3),
                                          width: 2,
                                        ),
                                      ),
                                      child: Image.asset("assets/icons/coffee_break.gif",height: 72,)
                                    ),
                                  ),
                                ),

                                const SizedBox(height: AppSpacing.xxl),

                                // Break Title with Better Typography
                                FadeTransition(
                                  opacity: _fadeAnimation,
                                  child: Text(
                                    "youre_on_break".tr(),
                                    style: const TextStyle(
                                      fontSize: 30,
                                      fontWeight: FontWeight.w700,
                                      color: Colors.white,
                                      letterSpacing: 0.5,
                                    ),
                                  ),
                                ),

                                const SizedBox(height: AppSpacing.lg),

                                // Break Time Info Cards with Glass Morphism
                                FadeTransition(
                                  opacity: _fadeAnimation,
                                  child: Container(
                                    margin: const EdgeInsets.symmetric(
                                      horizontal: AppSpacing.md,
                                    ),
                                    decoration: BoxDecoration(
                                      borderRadius: BorderRadius.circular(
                                        AppSpacing.radiusLg,
                                      ),
                                      boxShadow: [
                                        BoxShadow(
                                          color: Colors.black.withValues(
                                            alpha: 0.3,
                                          ),
                                          blurRadius: 20,
                                          offset: const Offset(0, 10),
                                        ),
                                      ],
                                    ),
                                    child: ClipRRect(
                                      borderRadius: BorderRadius.circular(
                                        AppSpacing.radiusLg,
                                      ),
                                      child: BackdropFilter(
                                        filter: ImageFilter.blur(
                                          sigmaX: 10,
                                          sigmaY: 10,
                                        ),
                                        child: Container(
                                          padding: const EdgeInsets.all(
                                            AppSpacing.xl,
                                          ),
                                          decoration: BoxDecoration(
                                            gradient: LinearGradient(
                                              begin: Alignment.topLeft,
                                              end: Alignment.bottomRight,
                                              colors: [
                                                Colors.white.withValues(
                                                  alpha: 0.2,
                                                ),
                                                Colors.white.withValues(
                                                  alpha: 0.1,
                                                ),
                                              ],
                                            ),
                                            borderRadius: BorderRadius.circular(
                                              AppSpacing.radiusLg,
                                            ),
                                            border: Border.all(
                                              color: Colors.white.withValues(
                                                alpha: 0.2,
                                              ),
                                              width: 1.5,
                                            ),
                                          ),
                                          child: Column(
                                            children: [
                                              // Break Started Time
                                              _buildTimeCard(
                                                label: "break_started".tr(),
                                                time:
                                                    homeProvider.breakInfo?.startTime ??
                                                    '--:--',
                                                icon: Icons.access_time_rounded,
                                                color: AppColors.breakEndColor,
                                              ),

                                            ],
                                          ),
                                        ),
                                      ),
                                    ),
                                  ),
                                ),

                                // End Break Button with Animation
                                ScaleTransition(
                                  scale: _scaleAnimation,
                                  child: SizedBox(
                                    width: 200,
                                    height: 200,
                                    child: UniversalActionButton(
                                      selectedTab: "break",
                                    ),
                                  ),
                                ),

                                // Help Text with Better Styling
                                FadeTransition(
                                  opacity: _fadeAnimation,
                                  child: Container(
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: AppSpacing.xl,
                                      vertical: AppSpacing.md,
                                    ),
                                    decoration: BoxDecoration(
                                      color: Colors.white.withValues(
                                        alpha: 0.08,
                                      ),
                                      borderRadius: BorderRadius.circular(
                                        AppSpacing.radiusMd,
                                      ),
                                      border: Border.all(
                                        color: Colors.white.withValues(
                                          alpha: 0.15,
                                        ),
                                        width: 1,
                                      ),
                                    ),
                                    child: Text(
                                      "break_end_instruction".tr(),
                                      textAlign: TextAlign.center,
                                      style: TextStyle(
                                        fontSize: 13,
                                        color: Colors.white.withValues(
                                          alpha: 0.8,
                                        ),
                                        height: 1.4,
                                        letterSpacing: 0.2,
                                      ),
                                    ),
                                  ),
                                ),

                                // Why End Break did not work, and a way out.
                                //
                                // Previously a failed End Break produced no
                                // visible feedback at all: the overlay covers
                                // every tab, so an employee whose break the
                                // server would not close had a dead app and no
                                // explanation. Two of them did.
                                if (homeProvider.breakErrorMessage != null) ...[
                                  const SizedBox(height: AppSpacing.lg),
                                  _buildFailureNotice(
                                    context,
                                    homeProvider,
                                    homeProvider.breakErrorMessage!,
                                  ),
                                ],

                                SizedBox(
                                  height:
                                      MediaQuery.of(context).size.height * 0.08,
                                ),
                              ],
                            ),
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
            ],
          ),
        );
      },
    );
  }

  /// Shown only after an End Break attempt has actually failed.
  ///
  /// Two ways forward, in order of preference: re-ask the server (the break may
  /// already have been closed by the hourly sweep or by HR), or leave the lock
  /// without ending the break, so the app is usable and they can reach someone.
  Widget _buildFailureNotice(
    BuildContext context,
    HomeProvider homeProvider,
    String message,
  ) {
    return Container(
      padding: const EdgeInsets.all(AppSpacing.lg),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(AppSpacing.radiusMd),
        border: Border.all(
          color: AppColors.breakEndColor.withValues(alpha: 0.4),
        ),
      ),
      child: Column(
        children: [
          Text(
            message,
            textAlign: TextAlign.center,
            style: TextStyle(
              fontSize: 13,
              height: 1.4,
              color: Colors.white.withValues(alpha: 0.9),
            ),
          ),
          const SizedBox(height: AppSpacing.md),
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              TextButton.icon(
                onPressed: homeProvider.isBreakLoading
                    ? null
                    : () => homeProvider.refreshBreakStatus(),
                icon: const Icon(Icons.refresh, size: 18),
                label: Text("break_check_again".tr()),
                style: TextButton.styleFrom(foregroundColor: Colors.white),
              ),
              const SizedBox(width: AppSpacing.sm),
              TextButton.icon(
                onPressed: () => homeProvider.dismissBreakLock(),
                icon: const Icon(Icons.logout, size: 18),
                label: Text("break_continue_anyway".tr()),
                style: TextButton.styleFrom(
                  foregroundColor: Colors.white.withValues(alpha: 0.75),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildTimeCard({
    required String label,
    required String time,
    required IconData icon,
    required Color color,
  }) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        Icon(icon, size: 20, color: color.withValues(alpha: 0.8)),
        const SizedBox(width: AppSpacing.sm),
        Expanded(
          child: Column(
            children: [
              Text(
                label,
                style: TextStyle(
                  fontSize: 13,
                  color: Colors.white.withValues(alpha: 0.7),
                  fontWeight: FontWeight.w500,
                  letterSpacing: 0.3,
                ),
              ),
              const SizedBox(height: AppSpacing.xs),
              Text(
                time,
                style: TextStyle(
                  fontSize: 28,
                  fontWeight: FontWeight.w700,
                  color: color,
                  letterSpacing: 1,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}
